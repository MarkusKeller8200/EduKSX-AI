<#
  EduKSX-AI im lokalen Docker (Windows, PowerShell). Braucht nur Git und Docker Desktop.
  Holt den Stand aus GitHub, führt den gewählten Branch mit main zusammen, baut das Abbild und startet den Container
  «eduksx-ai» mit seiner Datenbank «eduksx-ai-db». Jeder weitere Aufruf aktualisiert, die Daten bleiben.

    .\docker-lokal.ps1                      zeigt offene Branches zur Auswahl, Enter nimmt nur main
    .\docker-lokal.ps1 -Branch mein-zweig   main und dieser Branch zusammen (mehrere mit Komma)
    .\docker-lokal.ps1 -Branch main         nur main
    .\docker-lokal.ps1 -Port 8092           anderer Port, wenn 8090 belegt ist; gilt auch für die nächsten Aufrufe
    .\docker-lokal.ps1 -OhneDemo            ohne erfundene Konten und simuliertes Modell
    .\docker-lokal.ps1 -OhneBrowser
    .\docker-lokal.ps1 -Branch main -NeuerLink   neuer Einmal-Link für das eigene Konto der Administration

  Eigenes Konto: Beim ersten Aufruf entsteht ein Konto der Administration. Der Link zum Setzen des Passworts gilt
  72 Stunden und einmal; er steht in der Datei einmal-link.url im Ordner unten (Doppelklick öffnet ihn). Ein Passwort
  wird nie gespeichert. Andere Kennung: -AdminMail name@schule.ch

  Zusammengeführt wird nur in einer eigenen Kopie unter %LOCALAPPDATA%\eduksx-ai-docker. Das Skript ändert weder den
  Arbeitsordner noch GitHub. Erreichbar ist die Anwendung nur auf diesem Rechner.
  Eigene Einstellungen (zum Beispiel AI_SECRET_INFOMANIAK) gehören in die Datei einstellungen.env in diesem Ordner.
#>
param(
    [string[]]$Branch,
    [ValidateRange(1024, 65535)][int]$Port = 8090,
    [ValidatePattern('^[A-Za-z0-9._+-]+@[A-Za-z0-9.-]+$')][string]$AdminMail = 'administration@schule.example',
    [switch]$NeuerLink,
    [switch]$OhneDemo,
    [switch]$OhneBrowser
)
$ErrorActionPreference = 'Stop'
$Quelle = 'https://github.com/MarkusKeller8200/EduKSX-AI.git'
$Ordner = Join-Path ([Environment]::GetFolderPath('LocalApplicationData')) 'eduksx-ai-docker'
$Kopie = Join-Path $Ordner 'quelle'
$Einstellungen = Join-Path $Ordner 'einstellungen.env'
$LinkDatei = Join-Path $Ordner 'einmal-link.url'
$PortDatei = Join-Path $Ordner 'port.txt'

function Schritt($Text) { Write-Host "`n» $Text" -ForegroundColor Cyan }
function Ausfuehren([string]$Befehl, [string[]]$Argumente) {
    # git und docker schreiben UTF-8; Windows PowerShell liest sonst mit der alten Codepage («Ô£ô» statt Häkchen)
    $bisher = $null
    try { $bisher = [Console]::OutputEncoding; [Console]::OutputEncoding = New-Object Text.UTF8Encoding $false } catch { $bisher = $null }
    try { & $Befehl @Argumente | Out-Host } finally { if ($bisher) { [Console]::OutputEncoding = $bisher } }
    if ($LASTEXITCODE -ne 0) { throw "Fehlgeschlagen: $Befehl $($Argumente -join ' ')" }
}
function Compose([string[]]$Argumente) {
    Ausfuehren 'docker' (@('compose', '--env-file', $Einstellungen, '--file', (Join-Path $Kopie 'docker/compose.lokal.yaml')) + $Argumente)
}

function PortFrei([int]$Nummer) {
    $probe = New-Object Net.Sockets.TcpListener ([Net.IPAddress]::Loopback), $Nummer
    # sonst gilt ein Port unter Windows als frei, den ein anderes Programm auf allen Adressen belegt
    $probe.ExclusiveAddressUse = $true
    try { $probe.Start(); return $true } catch { return $false } finally { $probe.Stop() }
}

Schritt 'Git und Docker prüfen'
if (-not (Get-Command git -ErrorAction SilentlyContinue)) { throw 'Git fehlt. Bitte installieren: https://git-scm.com/download/win' }
if (-not (Get-Command docker -ErrorAction SilentlyContinue)) { throw 'Docker fehlt. Bitte Docker Desktop installieren: https://www.docker.com/products/docker-desktop/' }
$system = & docker version --format '{{.Server.Os}}'
if ($LASTEXITCODE -ne 0) { throw 'Docker läuft nicht. Bitte Docker Desktop starten und das Skript nochmals aufrufen.' }
if ("$system".Trim() -ne 'linux') { throw 'Docker Desktop steht auf Windows-Container. Bitte auf Linux-Container umstellen.' }

New-Item -ItemType Directory -Force -Path $Ordner | Out-Null
# Port: Angabe beim Aufruf, sonst der zuletzt verwendete, sonst der des bestehenden Containers, sonst 8090
$eigenerPort = 0
$laeuft = $false
if (& docker ps --all --quiet --filter 'name=^/eduksx-ai$') {
    $angaben = "$(& docker inspect --format '{{.State.Running}} {{json .HostConfig.PortBindings}}' eduksx-ai)"
    $laeuft = $angaben -like 'true *'
    if ($angaben -match '"HostPort":"(\d+)"') { $eigenerPort = [int]$Matches[1] }
}
if (-not $PSBoundParameters.ContainsKey('Port')) {
    $gemerkt = if (Test-Path $PortDatei) { "$(Get-Content $PortDatei -TotalCount 1)".Trim() } else { '' }
    if ($gemerkt -match '^\d{4,5}$' -and [int]$gemerkt -ge 1024 -and [int]$gemerkt -le 65535) { $Port = [int]$gemerkt }
    elseif ($eigenerPort -ge 1024) { $Port = $eigenerPort }
}
if (-not ($laeuft -and $eigenerPort -eq $Port) -and -not (PortFrei $Port)) {
    $frei = 8090..8190 | Where-Object { PortFrei $_ } | Select-Object -First 1
    $rat = if ($frei) { "Frei ist zum Beispiel ${frei}: gleicher Aufruf mit -Port $frei" } else { 'Bitte mit -Port einen anderen wählen.' }
    throw "Port $Port ist schon belegt. $rat"
}

Schritt 'Stand aus GitHub holen'
if (-not (Test-Path (Join-Path $Kopie '.git'))) {
    Ausfuehren 'git' @('init', '--quiet', $Kopie)
    Ausfuehren 'git' @('-C', $Kopie, 'remote', 'add', 'origin', $Quelle)
}
# Zeilenenden wie im Repository: im Container läuft Linux
Ausfuehren 'git' @('-C', $Kopie, 'config', 'core.autocrlf', 'false')
Ausfuehren 'git' @('-C', $Kopie, 'fetch', '--quiet', '--prune', 'origin', '+refs/heads/*:refs/remotes/origin/*')

if (-not $Branch) {
    $offen = @(& git -C $Kopie for-each-ref --no-merged=origin/main --sort=-committerdate --format='%(refname:lstrip=3)' refs/remotes/origin |
            Where-Object { $_ -and $_ -notlike 'dependabot/*' } | Select-Object -First 9)
    if ($offen.Count -gt 0 -and -not [Console]::IsInputRedirected) {
        Write-Host 'Diese Branches sind noch nicht in main:'
        for ($i = 0; $i -lt $offen.Count; $i++) { Write-Host "  $($i + 1)  $($offen[$i])" }
        $wahl = (Read-Host 'Nummer zum Zusammenführen, Enter für nur main').Trim()
        if ($wahl) {
            if ($wahl -notmatch '^[1-9]$' -or [int]$wahl -gt $offen.Count) { throw "«$wahl» steht nicht zur Auswahl." }
            $Branch = @($offen[[int]$wahl - 1])
        }
    }
}
# Mit powershell -File kommt «a,b» als ein einziger Text an
$zusammen = @($Branch -split ',' | ForEach-Object { $_.Trim() } | Where-Object { $_ -and $_ -ne 'main' })

Schritt 'main auschecken'
Ausfuehren 'git' @('-C', $Kopie, 'checkout', '--quiet', '--force', '--detach', 'origin/main')
Ausfuehren 'git' @('-C', $Kopie, 'clean', '-fdxq')
foreach ($zweig in $zusammen) {
    Schritt "«$zweig» mit main zusammenführen"
    & git -C $Kopie rev-parse --quiet --verify "refs/remotes/origin/$zweig" | Out-Null
    if ($LASTEXITCODE -ne 0) { throw "Den Branch «$zweig» gibt es auf GitHub nicht." }
    & git -C $Kopie -c user.name=docker-lokal -c user.email=docker-lokal@localhost merge --no-edit "refs/remotes/origin/$zweig" | Out-Host
    if ($LASTEXITCODE -ne 0) {
        & git -C $Kopie merge --abort
        throw "«$zweig» und main ändern dieselben Stellen. Bitte zuerst im Branch lösen. Der bisherige Container läuft weiter."
    }
}
if (-not (Test-Path (Join-Path $Kopie 'docker/compose.lokal.yaml'))) {
    throw 'Dieser Stand enthält die Anwendung noch nicht. Bitte den Branch mit der Umsetzung wählen (-Branch).'
}
# Commit des Branches statt des lokalen Merge-Commits: Nur diesen findet man auf GitHub wieder
$stand = if ($zusammen.Count -gt 0) { "origin/$($zusammen[-1])" } else { 'origin/main' }
$commit = "$(& git -C $Kopie rev-parse --short=7 $stand)".Trim()

if (-not (Test-Path $Einstellungen)) {
    $bytes = New-Object byte[] 24
    $zufall = [Security.Cryptography.RandomNumberGenerator]::Create()
    $zufall.GetBytes($bytes)
    $zufall.Dispose()
    $text = @(
        '# Einstellungen von EduKSX-AI auf diesem Rechner. Diese Datei nie weitergeben.'
        "DB_PASSWORD=$(-join ($bytes | ForEach-Object { $_.ToString('x2') }))"
        ''
        '# Adressen im eigenen Netz, die EduKSX-AI aufrufen darf. Vorgabe: Ollama auf diesem Rechner.'
        'AI_INTERNAL_HOSTS=host.docker.internal:11434'
        ''
        '# Zugangsschlüssel eines Anbieters; in der Verwaltung steht nur der Verweis INFOMANIAK.'
        '# AI_SECRET_INFOMANIAK='
        ''
    ) -join "`n"
    [IO.File]::WriteAllText($Einstellungen, $text)
}
$kennwort = (Get-Content $Einstellungen | Where-Object { $_ -match '^DB_PASSWORD=([0-9a-f]+)$' } | Select-Object -First 1) -replace '^DB_PASSWORD=', ''
if (-not $kennwort) { throw "In $Einstellungen fehlt DB_PASSWORD (nur Ziffern und a bis f)." }
$env:AI_EINSTELLUNGEN = $Einstellungen
$env:AI_PORT = "$Port"
$env:AI_DEMO = if ($OhneDemo) { 'false' } else { 'true' }
$env:AI_BUILD = $commit

# Zuerst bauen: Schlägt der Bau fehl, läuft der bisherige Container weiter
Schritt "Abbild bauen (Commit $commit, beim ersten Mal einige Minuten)"
Compose @('build', 'app')

Schritt 'Datenbank «eduksx-ai-db» starten'
Compose @('up', '--detach', '--wait', 'db')
# Das Kennwort gilt sonst nur beim ersten Start; so passt es auch, wenn einstellungen.env neu entstanden ist
"alter user eduksx_ai password '$kennwort';" | & docker exec --interactive eduksx-ai-db psql --quiet --username eduksx_ai --dbname eduksx_ai --set ON_ERROR_STOP=1
if ($LASTEXITCODE -ne 0) { throw 'Das Kennwort der Datenbank liess sich nicht setzen.' }

Schritt 'Container «eduksx-ai» starten'
try {
    Compose @('up', '--detach', '--wait', '--wait-timeout', '180', 'app')
} catch {
    & docker logs --tail 40 eduksx-ai | Out-Host
    throw "EduKSX-AI startet nicht. Das Protokoll steht oben."
}
# erst jetzt merken: Ein Port, mit dem der Start scheitert, soll nicht zur Vorgabe werden
[IO.File]::WriteAllText($PortDatei, "$Port`n")
# Abbild des vorherigen Stands wegräumen, nur Abbilder dieses Skripts
& docker image prune --force --filter 'label=ch.eduksx.abbild=ai' | Out-Null

Schritt 'Eigenes Konto der Administration prüfen'
# abgelaufene Datei dieses Skripts wegräumen
if ((Test-Path $LinkDatei) -and (Get-Item $LinkDatei).LastWriteTime -lt (Get-Date).AddHours(-72)) { Remove-Item $LinkDatei }
$zusatz = if ($NeuerLink) { ' --zuruecksetzen' } else { '' }
# Protokollzeilen (stderr) im Container verwerfen: Windows PowerShell 5.1 hält sie sonst für Fehler
$ausgabe = @(& docker exec eduksx-ai sh -c "php artisan ai:erster-admin $AdminMail$zusatz --no-ansi 2>/dev/null")
$link = $ausgabe | Where-Object { $_ -match '^http://\S+$' } | Select-Object -First 1
if ($link) {
    [IO.File]::WriteAllText($LinkDatei, "[InternetShortcut]`r`nURL=$link`r`n")
} elseif ($NeuerLink) {
    throw "Für $AdminMail liess sich kein Link erstellen: $($ausgabe -join ' ')"
}

$adresse = "http://localhost:$Port/"
Write-Host ''
Write-Host "EduKSX-AI läuft: $adresse" -ForegroundColor Green
Write-Host "Stand: $(if ($zusammen.Count -gt 0) { 'main mit ' + ($zusammen -join ', ') } else { 'main' }), Commit $commit"
if (-not $OhneDemo) { Write-Host 'Vorführung: ein erfundenes Konto anklicken. Die Antworten sind simuliert.' }
if ($link) {
    Write-Host "Eigenes Konto: $AdminMail"
    Write-Host "Einmal-Link (72 Stunden gültig): $LinkDatei" -ForegroundColor Green
} else {
    Write-Host "Eigenes Konto: $AdminMail besteht schon. Neuer Einmal-Link: gleicher Aufruf mit -NeuerLink"
    if (Test-Path $LinkDatei) { Write-Host "Bisheriger Einmal-Link, falls noch nicht verwendet: $LinkDatei" }
}
Write-Host "Einstellungen: $Einstellungen"
Write-Host 'Anhalten: docker stop eduksx-ai eduksx-ai-db   Starten: docker start eduksx-ai-db eduksx-ai'
if (-not $OhneBrowser) { Start-Process $adresse }
