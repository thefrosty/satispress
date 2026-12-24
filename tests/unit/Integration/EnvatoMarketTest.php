<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use TheFrosty\SatisPress\Archiver;
use TheFrosty\SatisPress\Integration\EnvatoMarket;
use TheFrosty\Tests\SatisPress\TestCase;
use function apply_filters;
use function dirname;

/**
 * @package TheFrosty\Tests\SatisPress\Integration
 */
class EnvatoMarketTest extends TestCase
{
    private const string PLACEHOLDER = 'https://example.org/wp-admin/admin.php?page=envato-market&deferred_download=1';

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        // A stand-in for the Envato Market plugin.
        require_once dirname(__DIR__, 2) . '/stubs/envato-market.php';
    }

    public static function dataUrls(): array
    {
        return [
            'another URL' => ['https://example.org/plugin.zip', 'https://example.org/plugin.zip'],
            'item' => ['https://envato.test/1.zip', self::PLACEHOLDER . '&item_id=1'],
            'item with its own token' => ['https://envato.test/2.zip?token=secret', self::PLACEHOLDER . '&item_id=2'],
            'item that is gone' => ['', self::PLACEHOLDER . '&item_id=404'],
            'no item' => ['', self::PLACEHOLDER],
            'invalid item' => ['', self::PLACEHOLDER . '&item_id[]=1'],
            'no URL' => [null, null],
        ];
    }

    #[DataProvider('dataUrls')]
    public function testReplacesPlaceholders(mixed $expected, mixed $url): void
    {
        new EnvatoMarket()->addHooks();

        $this->assertSame($expected, apply_filters(Archiver::FILTER_DOWNLOAD_URL, $url));
    }
}
