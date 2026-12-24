<?php

namespace App\Gateway;

use Closure;

/**
 * Welche Adressen der Server aufrufen darf (Schutz vor SSRF). Interne Hosts stehen in AI_INTERNAL_HOSTS, also in der Hand
 * des Betriebs; alle anderen brauchen HTTPS und eine öffentliche IP-Adresse. Die geprüfte Adresse wird für den Aufruf
 * festgehalten, damit der Name zwischen Prüfung und Aufruf nicht auf eine andere IP zeigen kann.
 */
final class UrlGuard
{
    /** @var (Closure(string): list<string>)|null */
    private static ?Closure $resolver = null;

    /** @param (Closure(string): list<string>)|null $resolver nur für Tests */
    public static function resolveUsing(?Closure $resolver): void
    {
        self::$resolver = $resolver;
    }

    /** @return array<string, mixed> Optionen für den HTTP-Client */
    public static function options(string $url): array
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || ! in_array($scheme, ['http', 'https'], true) || isset($parts['user']) || isset($parts['pass'])) {
            throw new GatewayException('Die Adresse ist ungültig.');
        }
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        $internal = self::isInternal($host, $port);
        if ($scheme !== 'https' && ! $internal) {
            throw new GatewayException('Ausserhalb der Schule ist HTTPS Pflicht.');
        }
        $addresses = self::resolve(trim($host, '[]'));
        if ($addresses === []) {
            throw new GatewayException('Der Name der Adresse ist nicht auflösbar.');
        }
        foreach ($addresses as $address) {
            if (self::isMetadata($address) || (! $internal && filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false)) {
                throw new GatewayException('Die Adresse zeigt auf ein internes Netz und steht nicht in AI_INTERNAL_HOSTS.');
            }
        }

        return [
            'allow_redirects' => false,
            'curl' => [CURLOPT_RESOLVE => [trim($host, '[]').':'.$port.':'.implode(',', $addresses)]],
        ];
    }

    public static function isInternal(string $host, int $port): bool
    {
        $allowed = array_map('strtolower', (array) config('ai.internal_hosts'));

        return in_array($host, $allowed, true) || in_array($host.':'.$port, $allowed, true);
    }

    /** Link-lokale Adressen (Metadaten von Cloud-Anbietern) und übersetzte IPv4-Adressen (NAT64) sind nie erlaubt. */
    private static function isMetadata(string $address): bool
    {
        return str_starts_with($address, '169.254.') || str_starts_with(strtolower($address), 'fe80:') || str_starts_with(strtolower($address), '64:ff9b:') || strtolower($address) === 'fd00:ec2::254';
    }

    /** @return list<string> */
    private static function resolve(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }
        if (self::$resolver !== null) {
            return (self::$resolver)($host);
        }
        $addresses = gethostbynamel($host) ?: [];   // auch Einträge aus /etc/hosts, z. B. host.docker.internal
        foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $record) {
            $addresses[] = (string) $record['ipv6'];
        }

        return array_values(array_unique($addresses));
    }
}
