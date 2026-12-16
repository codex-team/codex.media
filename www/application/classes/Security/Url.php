<?php defined('SYSPATH') or die('No direct script access.');

/**
 * SSRF-safe fetching of external URLs.
 *
 * Policy:
 *  - scheme allowlist: http/https only
 *  - port allowlist: 80/443 only
 *  - DNS is resolved before the request and every resolved IP must be public
 *    (no loopback, RFC 1918, link-local, CGNAT, ULA, reserved ranges)
 *  - the verified IP is pinned via CURLOPT_RESOLVE to prevent DNS rebinding
 *  - automatic redirects are disabled; each Location hop is re-validated
 *    against the same policy (max MAX_REDIRECTS hops)
 *  - connect/response timeouts and a response size limit are enforced
 *
 * @package Security
 */
class Security_Url
{
    /** Maximum number of redirect hops to follow */
    const MAX_REDIRECTS = 3;

    /** Maximum response body size in bytes */
    const MAX_BYTES = 2000000;

    /** Connection timeout in seconds */
    const CONNECT_TIMEOUT = 5;

    /** Total request timeout in seconds */
    const TIMEOUT = 10;

    /** Redirect status codes handled manually */
    private static $redirectStatuses = [201, 301, 302, 303, 307, 308];

    /**
     * Check that an IP address is publicly routable.
     *
     * @param  string $ip
     * @return bool
     */
    public static function isPublicIp($ip)
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        // Reject private, reserved, loopback, link-local (IPv4 and IPv6)
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $long = ip2long($ip);

            if ($long === false) {
                return false;
            }

            // CGNAT 100.64.0.0/10
            if (($long & 0xFFC00000) === 0x64400000) {
                return false;
            }
        }

        return true;
    }

    /**
     * Resolve a hostname to a list of IPs.
     *
     * @param  string $host
     * @return array  list of IP strings, empty on failure
     */
    private static function resolve($host)
    {
        $ips = [];

        $records = @dns_get_record($host, DNS_A | DNS_AAAA);

        if (!empty($records)) {
            foreach ($records as $record) {
                $ip = isset($record['ip']) ? $record['ip'] : (isset($record['ipv6']) ? $record['ipv6'] : '');

                if ($ip !== '' && !in_array($ip, $ips, true)) {
                    $ips[] = $ip;
                }
            }
        }

        if (empty($ips)) {
            // Fallback for resolvers where dns_get_record is unavailable
            $ip = gethostbyname($host);

            if ($ip !== $host) {
                $ips[] = $ip;
            }
        }

        return $ips;
    }

    /**
     * Validate a URL against the SSRF policy and resolve it.
     *
     * @param  string $url
     * @return array  ['host' => string, 'port' => int, 'ip' => string]
     * @throws Kohana_Exception when the URL violates the policy
     */
    public static function validate($url)
    {
        $parts = parse_url($url);

        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            throw new Kohana_Exception('Security_Url: invalid URL structure');
        }

        $scheme = strtolower($parts['scheme']);

        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new Kohana_Exception('Security_Url: disallowed scheme :scheme', [':scheme' => $scheme]);
        }

        $host = strtolower(trim($parts['host'], '[]'));
        $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);

        if (!in_array($port, [80, 443], true)) {
            throw new Kohana_Exception('Security_Url: disallowed port :port', [':port' => $port]);
        }

        $ips = self::resolve($host);

        if (empty($ips)) {
            throw new Kohana_Exception('Security_Url: DNS resolution failed for :host', [':host' => $host]);
        }

        foreach ($ips as $ip) {
            if (!self::isPublicIp($ip)) {
                throw new Kohana_Exception('Security_Url: non-public IP blocked for :host (:ip)', [
                    ':host' => $host,
                    ':ip' => $ip,
                ]);
            }
        }

        return ['host' => $host, 'port' => $port, 'ip' => $ips[0]];
    }

    /**
     * Fetch a URL safely, following redirects manually with re-validation.
     *
     * @param  string $url
     * @return array  ['status' => int, 'body' => string]
     * @throws Kohana_Exception when the URL violates the policy or the request fails
     */
    public static function fetch($url)
    {
        $currentUrl = $url;

        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $target = self::validate($currentUrl);
            $result = self::fetchOnce($currentUrl, $target);

            $status = $result['status'];

            if (!in_array($status, self::$redirectStatuses, true)) {
                return $result;
            }

            $location = $result['location'];

            if (empty($location)) {
                return $result;
            }

            // Resolve relative Location values against the current URL
            $currentUrl = self::absoluteUrl($currentUrl, $location);
        }

        throw new Kohana_Exception('Security_Url: too many redirects');
    }

    /**
     * Perform a single request with a pinned IP and no automatic redirects.
     *
     * @param  string $url
     * @param  array  $target validated target from validate()
     * @return array  ['status' => int, 'body' => string, 'location' => string|null]
     * @throws Kohana_Exception on transport failure
     */
    private static function fetchOnce($url, array $target)
    {
        $resolveEntry = sprintf('%s:%d:%s', $target['host'], $target['port'], $target['ip']);

        $location = null;

        $headerCallback = function ($ch, $header) use (&$location) {
            if (stripos($header, 'Location:') === 0) {
                $location = trim(substr($header, 9));
            }

            return strlen($header);
        };

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_RESOLVE => [$resolveEntry],
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_MAXFILESIZE => self::MAX_BYTES,
            CURLOPT_HEADERFUNCTION => $headerCallback,
            CURLOPT_USERAGENT => 'codex.media link preview',
        ]);

        $body = curl_exec($ch);

        if ($body === false) {
            $error = curl_error($ch);
            curl_close($ch);

            throw new Kohana_Exception('Security_Url: HTTP request failed: :error', [':error' => $error]);
        }

        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (strlen($body) > self::MAX_BYTES) {
            throw new Kohana_Exception('Security_Url: response too large');
        }

        return ['status' => $status, 'body' => $body, 'location' => $location];
    }

    /**
     * Resolve a possibly relative Location header against the current URL.
     *
     * @param  string $currentUrl
     * @param  string $location
     * @return string
     */
    private static function absoluteUrl($currentUrl, $location)
    {
        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $location)) {
            return $location;
        }

        $parts = parse_url($currentUrl);

        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            throw new Kohana_Exception('Security_Url: cannot resolve redirect Location');
        }

        $base = $parts['scheme'] . '://' . $parts['host'];

        if (isset($parts['port'])) {
            $base .= ':' . $parts['port'];
        }

        if ($location[0] === '/') {
            return $base . $location;
        }

        $path = isset($parts['path']) ? $parts['path'] : '/';
        $dir = rtrim(substr($path, 0, strrpos($path, '/') + 1), '/');

        return $base . $dir . '/' . ltrim($location, '/');
    }
}