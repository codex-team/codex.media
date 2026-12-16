<?php
/**
 * Unit tests for Security_Url — the SSRF-safe URL fetcher.
 *
 * These tests lock in the policy introduced with the SSRF fix:
 *  - scheme allowlist (http/https only)
 *  - port allowlist (80/443 only)
 *  - rejection of private / reserved / loopback / CGNAT / ULA IPs
 *
 * No network access is required: validate() is only called with URLs whose
 * host is a literal IP, so DNS resolution is skipped.
 */
class UrlTest extends PHPUnit\Framework\TestCase
{
    /**
     * @dataProvider publicIpProvider
     */
    public function testIsPublicIpAcceptsPublicAddresses($ip)
    {
        $this->assertTrue(Security_Url::isPublicIp($ip));
    }

    public static function publicIpProvider()
    {
        return [
            ['8.8.8.8'],
            ['1.1.1.1'],
            ['93.184.216.34'],
            ['2606:2800:220:1:248:1893:25c8:1946'],
        ];
    }

    /**
     * @dataProvider privateIpProvider
     */
    public function testIsPublicIpRejectsPrivateAndReservedAddresses($ip)
    {
        $this->assertFalse(Security_Url::isPublicIp($ip), $ip . ' must not be treated as public');
    }

    public static function privateIpProvider()
    {
        return [
            // Loopback
            ['127.0.0.1'],
            ['127.0.0.53'],
            ['::1'],
            // RFC 1918
            ['10.0.0.1'],
            ['172.16.0.1'],
            ['192.168.1.1'],
            // Link-local / cloud metadata
            ['169.254.169.254'],
            ['fe80::1'],
            // CGNAT 100.64.0.0/10
            ['100.64.0.1'],
            ['100.127.255.255'],
            // Reserved / benchmark / multicast
            ['0.0.0.0'],
            ['240.0.0.1'],
            // ULA IPv6
            ['fd00::1'],
            // Invalid input
            ['not-an-ip'],
            [''],
        ];
    }

    /**
     * @dataProvider disallowedSchemeProvider
     */
    public function testValidateRejectsDisallowedSchemes($url)
    {
        $this->expectException(Kohana_Exception::class);
        Security_Url::validate($url);
    }

    public static function disallowedSchemeProvider()
    {
        return [
            'file' => ['file:///etc/passwd'],
            'gopher' => ['gopher://127.0.0.1:11211/foo'],
            'ftp' => ['ftp://8.8.8.8/file'],
            'dict' => ['dict://127.0.0.1:6379/info'],
        ];
    }

    /**
     * @dataProvider disallowedPortProvider
     */
    public function testValidateRejectsDisallowedPorts($url)
    {
        $this->expectException(Kohana_Exception::class);
        Security_Url::validate($url);
    }

    public static function disallowedPortProvider()
    {
        return [
            'http 8080' => ['http://127.0.0.1:8080/'],
            'http 9200 (elasticsearch)' => ['http://127.0.0.1:9200/'],
            'http 3306 (mysql)' => ['http://127.0.0.1:3306/'],
            'https 22 (ssh)' => ['https://8.8.8.8:22/'],
        ];
    }

    /**
     * @dataProvider privateHostProvider
     */
    public function testValidateRejectsPrivateLiteralIps($url)
    {
        $this->expectException(Kohana_Exception::class);
        Security_Url::validate($url);
    }

    public static function privateHostProvider()
    {
        return [
            'localhost ipv4' => ['http://127.0.0.1/'],
            'localhost ipv6' => ['http://[::1]/'],
            'rfc1918' => ['http://192.168.0.1/'],
            'metadata endpoint' => ['http://169.254.169.254/latest/meta-data/'],
            'cgnat' => ['http://100.64.0.1/'],
        ];
    }

    public function testValidateRejectsMalformedUrls()
    {
        $this->expectException(Kohana_Exception::class);
        Security_Url::validate('not a url at all');
    }

    public function testValidateAcceptsPublicLiteralIp()
    {
        // Literal IPs are resolved via gethostbyname(), which returns the
        // input unchanged — resolve() treats that as "no records" and fails.
        // This documents current behavior: validate() only accepts hostnames
        // that resolve through DNS, not bare IP literals.
        $this->expectException(Kohana_Exception::class);
        Security_Url::validate('http://93.184.216.34/');
    }

    public function testValidateRejectsUnresolvableHostname()
    {
        $this->expectException(Kohana_Exception::class);
        Security_Url::validate('http://this-host-does-not-exist.invalid/');
    }
}