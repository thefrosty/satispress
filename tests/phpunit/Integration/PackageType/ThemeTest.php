<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Integration\PackageType;

use TheFrosty\SatisPress\PackageFactory;
use TheFrosty\SatisPress\PackageType\Theme;
use TheFrosty\Tests\SatisPress\Unit\TestCase;
use function delete_site_transient;
use function get_theme_root;
use function register_theme_directory;
use function TheFrosty\SatisPress\plugin;
use const SATISPRESS_TESTS_DIR;

class ThemeTest extends TestCase
{
    protected array $original_theme_directories;

    protected PackageFactory $factory;

    public function setUp(): void
    {
        parent::setUp();

        $this->original_theme_directories = $GLOBALS['wp_theme_directories'];
        register_theme_directory(SATISPRESS_TESTS_DIR . '/Fixture/wp-content/themes');
        delete_site_transient('theme_roots');

        $this->factory = plugin()->get_container()->get('package.factory');
    }

    public function teardDown(): void
    {
        delete_site_transient('theme_roots');
        $GLOBALS['wp_theme_directories'] = $this->original_theme_directories;
    }

    public function test_get_theme_from_source(): void
    {
        $package = $this->factory->create('theme')
            ->from_source('ovation')
            ->build();

        $this->assertInstanceOf(Theme::class, $package);

        $this->assertSame('AudioTheme', $package->get_author());
        $this->assertSame('https://audiotheme.com/', $package->get_author_url());
        $this->assertSame(get_theme_root() . '/ovation/', $package->get_directory());
        $this->assertSame('https://audiotheme.com/view/ovation/', $package->get_homepage());
        $this->assertSame('Ovation', $package->get_name());
        $this->assertSame('1.1.1', $package->get_installed_version());
        $this->assertSame('ovation', $package->get_slug());
        $this->assertSame('theme', $package->get_type());
        $this->assertTrue($package->is_installed());
    }
}
