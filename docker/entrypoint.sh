#!/bin/sh
# Start des Containers. Rolle in AI_ROLE:
#   web        Webserver, migriert die Datenbank (Vorgabe)
#   worker     Aufträge im Hintergrund (Suchindex)
#   scheduler  geplante Aufgaben (Löschfristen, Prüfung der Betriebsorte)
#   alles      alle drei in einem Container, für den eigenen Rechner und kleine Installationen
set -e
cd /var/www/html

ROLE="${AI_ROLE:-web}"
case "$ROLE" in web | worker | scheduler | alles) ;; *)
    echo "[ai] AI_ROLE=$ROLE gibt es nicht (web, worker, scheduler, alles)." >&2
    exit 2
    ;;
esac

mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions \
    storage/framework/views storage/logs

# Geheimnisse aus Dateien: NAME_FILE=/pfad setzt NAME. AI_SECRET_…_FILE liest die Anwendung selbst.
for name in APP_KEY DB_PASSWORD EDUKSX_FEDERATION_IDENT_SECRET; do
    file="$(printenv "${name}_FILE" || true)"
    if [ -n "$file" ]; then
        [ -r "$file" ] || { echo "[ai] ${name}_FILE ist nicht lesbar." >&2; exit 1; }
        export "$name=$(cat "$file")"
    fi
done

# APP_KEY verschlüsselt Unterhaltungen und Dateien. In Produktion kommt er immer von aussen, damit er getrennt von den
# Daten gesichert ist; sonst entsteht er einmal und bleibt im Volume.
if [ -z "${APP_KEY:-}" ]; then
    if [ "${APP_ENV:-production}" = "production" ]; then
        echo "[ai] APP_KEY fehlt. In Produktion als Secret setzen (docs/BETRIEB.md)." >&2
        exit 1
    fi
    key=storage/app/.app_key
    if [ ! -s "$key" ]; then
        case "$ROLE" in
            web | alles) (umask 077 && php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$key") ;;
            *) i=0; until [ -s "$key" ] || [ "$i" -ge 60 ]; do i=$((i + 1)); sleep 2; done ;;
        esac
    fi
    APP_KEY="$(cat "$key")"
    export APP_KEY
fi

# Auf die Datenbank warten, höchstens zwei Minuten
i=0
until php -r '
    $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", getenv("DB_HOST") ?: "127.0.0.1", getenv("DB_PORT") ?: "5432", getenv("DB_DATABASE") ?: "eduksx_ai");
    try { new PDO($dsn, getenv("DB_USERNAME") ?: "", getenv("DB_PASSWORD") ?: "", [PDO::ATTR_TIMEOUT => 3]); } catch (Throwable $e) { exit(1); }
' 2> /dev/null; do
    i=$((i + 1))
    [ "$i" -lt 60 ] || { echo "[ai] PostgreSQL ist nicht erreichbar oder lehnt die Anmeldung ab (${DB_HOST:-127.0.0.1}:${DB_PORT:-5432})." >&2; exit 1; }
    sleep 2
done

php artisan optimize --no-ansi

if [ "$ROLE" = "web" ] || [ "$ROLE" = "alles" ]; then
    php artisan migrate --force --no-ansi
    php artisan ai:einrichten --no-ansi
fi

chown -R www-data:www-data storage bootstrap/cache

als_www() { setpriv --reuid=www-data --regid=www-data --init-groups "$@"; }

arbeiten() { als_www php artisan queue:work --tries=3 --timeout=600 --max-time=3600 --memory=512; }
planen() { als_www php artisan schedule:work; }

case "$ROLE" in
    worker) while :; do arbeiten; sleep 1; done ;;
    scheduler) while :; do planen; sleep 1; done ;;
    alles)
        (while :; do arbeiten || true; sleep 2; done) &
        (while :; do planen || true; sleep 2; done) &
        ;;
esac

exec "$@"
