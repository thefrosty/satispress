<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\HTTP;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request as HttpFoundationRequest;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\Tests\SatisPress\TestCase;
use function base64_encode;
use function update_option;

/**
 * Tests the request SatisPress' routes and authentication servers read.
 * @package TheFrosty\Tests\SatisPress\HTTP
 */
class RequestTest extends TestCase
{
    private const string API_KEY = 'abcdefghijklmnopqrstuvwxyz012345';

    public static function credentialsProvider(): array
    {
        $header = 'Basic ' . base64_encode(self::API_KEY . ':satispress');

        return [
            // Apache's PHP module.
            'PHP_AUTH variables' => [['PHP_AUTH_USER' => self::API_KEY, 'PHP_AUTH_PW' => 'satispress']],
            // PHP-FPM.
            'authorization header' => [['HTTP_AUTHORIZATION' => $header]],
            // Apache with a rewrite rule that passes the header on.
            'redirected authorization header' => [['REDIRECT_HTTP_AUTHORIZATION' => $header]],
        ];
    }

    public static function pathProvider(): array
    {
        return [
            'site root' => ['http://example.org', '/satispress/packages.json?a=1', '/satispress/packages.json'],
            'site in a subdirectory' => ['http://example.org/wp', '/wp/satispress/packages.json', '/satispress/packages.json'],
            'outside the site' => ['http://example.org/wp', '/satispress/packages.json', '/satispress/packages.json'],
            'home page' => ['http://example.org', '/', '/'],
            'command line' => ['http://example.org', '', ''],
        ];
    }

    #[DataProvider('credentialsProvider')]
    public function testReadsBasicCredentials(array $server): void
    {
        $request = $this->createRequest('/', $server);

        $this->assertSame(self::API_KEY, $request->get_header('PHP_AUTH_USER'));
        $this->assertSame('satispress', $request->get_header('PHP_AUTH_PW'));
        $this->assertStringStartsWith('Basic ', $request->get_header('authorization'));
    }

    #[DataProvider('pathProvider')]
    public function testPathIsRelativeToTheHomeUrl(string $home, string $uri, string $expected): void
    {
        update_option('home', $home);

        $this->assertSame($expected, $this->createRequest($uri)->getPath());
    }

    public function testKeepsQueryParametersAndConditionalHeaders(): void
    {
        $http_request = HttpFoundationRequest::create(
            '/?satispress_route=metadata',
            server: ['HTTP_IF_MODIFIED_SINCE' => 'Wed, 01 Jan 2025 00:00:00 GMT']
        );
        $request = Request::fromHttpFoundation($http_request);

        $this->assertSame('GET', $request->get_method());
        $this->assertSame('metadata', $request['satispress_route']);
        $this->assertSame('Wed, 01 Jan 2025 00:00:00 GMT', $request->get_header('if_modified_since'));
    }

    private function createRequest(string $uri, array $server = []): Request
    {
        return Request::fromHttpFoundation(
            new HttpFoundationRequest(server: ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri] + $server)
        );
    }
}
