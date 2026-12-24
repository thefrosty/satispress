<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress;

use PHPUnit\Framework\Attributes\DataProvider;
use TheFrosty\SatisPress\UrlRedactor;

class UrlRedactorTest extends TestCase
{
    public static function urlProvider(): array
    {
        return [
            'query string license key' => [
                'https://example.com/edd-sl/package_download/abc?license=SECRET&url=site',
                'https://example.com/edd-sl/package_download/abc',
            ],
            'user info credentials' => [
                'https://user:pass@example.com/plugin.zip',
                'https://example.com/plugin.zip',
            ],
            'fragment' => [
                'https://example.com/plugin.zip#token=SECRET',
                'https://example.com/plugin.zip',
            ],
            'port is kept' => [
                'http://example.com:8080/plugin.zip?sig=SECRET',
                'http://example.com:8080/plugin.zip',
            ],
            'no path' => [ 'https://example.com', 'https://example.com' ],
            'not a URL' => [ 'not a url', '' ],
            'empty' => [ '', '' ],
        ];
    }

    #[DataProvider('urlProvider')]
    public function testRedactsSecrets(string $url, string $expected): void
    {
        $this->assertSame($expected, UrlRedactor::redact($url));
    }
}
