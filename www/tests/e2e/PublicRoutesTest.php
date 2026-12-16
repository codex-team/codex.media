<?php
/**
 * End-to-end smoke tests against a running instance of the application.
 *
 * The suite is skipped unless E2E_BASE_URL is set (e.g. http://127.0.0.1:8880).
 * Locally the stack is started with `docker compose up`; in CI it is started
 * by the e2e job in .github/workflows/tests.yml.
 *
 * These tests only assert HTTP-level behavior (status codes, headers,
 * absence of stack traces) so they stay stable while the app evolves.
 */
class PublicRoutesTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    private static $baseUrl;

    public static function setUpBeforeClass(): void
    {
        $baseUrl = getenv('E2E_BASE_URL');
        if (!$baseUrl) {
            static::markTestSkipped('Set E2E_BASE_URL to run e2e tests');
        }
        self::$baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * @param string $path
     * @return array [status, body, headers]
     */
    private function get(string $path): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'follow_location' => 0,
                'ignore_errors' => true,
                'timeout' => 15,
                'header' => "User-Agent: codex-media-e2e-tests\r\n",
            ],
        ]);

        $body = @file_get_contents(self::$baseUrl . $path, false, $context);
        if ($body === false) {
            $this->fail('Request to ' . self::$baseUrl . $path . ' failed');
        }

        $status = 0;
        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $m)) {
                $status = (int) $m[1];
            }
        }

        return [$status, $body, $http_response_header ?? []];
    }

    public function testHomepageResponds()
    {
        [$status, $body] = $this->get('/');

        $this->assertSame(200, $status);
        $this->assertNotSame('', $body);
    }

    public function testHomepageDoesNotLeakStackTrace()
    {
        [$status, $body] = $this->get('/');

        $this->assertStringNotContainsString('Fatal error', $body);
        $this->assertStringNotContainsString('Stack trace', $body);
        $this->assertStringNotContainsString('Kohana_Exception', $body);
    }

    public function testAdminRouteIsDisabled()
    {
        // The /admin route was disabled as a security hardening step;
        // it must not serve the admin panel anymore.
        [$status, $body] = $this->get('/admin');

        $this->assertContains($status, [403, 404], '/admin must be blocked, got ' . $status);
    }

    public function testSecurityHeadersPresent()
    {
        [, , $headers] = $this->get('/');

        $headerList = implode("\n", $headers);
        $this->assertStringContainsString('X-Frame-Options', $headerList);
    }

    public function testUnknownRouteReturns404()
    {
        [$status] = $this->get('/definitely-not-a-page-' . bin2hex(random_bytes(8)));

        $this->assertSame(404, $status);
    }
}