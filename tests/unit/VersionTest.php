<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress;

use function dirname;
use function file_get_contents;
use function get_file_data;
use function json_decode;
use const JSON_THROW_ON_ERROR;
use const TheFrosty\SatisPress\VERSION;

/**
 * A release sets the version in three places. The publish workflow only checks the plugin's header.
 * @package TheFrosty\Tests\SatisPress
 */
class VersionTest extends TestCase
{
    public function testVersionIsTheSameEverywhere(): void
    {
        $directory = dirname(__DIR__, 2);
        $header = get_file_data($directory . '/satispress.php', ['version' => 'Version']);
        $package = json_decode((string)file_get_contents($directory . '/package.json'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(VERSION, $header['version']);
        $this->assertSame(VERSION, $package['version']);
    }
}
