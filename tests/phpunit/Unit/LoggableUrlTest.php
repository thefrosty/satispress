<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;
use function TheFrosty\SatisPress\get_loggable_url;

class LoggableUrlTest extends TestCase
{
    public static function url_provider(): array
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

    public function setUp(): void
    {
        parent::setUp();
        Functions\when('wp_parse_url')->alias('parse_url');
    }

    #[DataProvider('url_provider')]
    public function test_loggable_url(string $url, string $expected): void
    {
        $this->assertSame($expected, get_loggable_url($url));
    }
}
