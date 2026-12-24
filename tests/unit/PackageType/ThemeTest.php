<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\PackageType;

use TheFrosty\SatisPress\PackageFactory;
use TheFrosty\SatisPress\PackageType\Theme;
use TheFrosty\SatisPress\ServiceProvider;
use TheFrosty\Tests\SatisPress\TestCase;
use function delete_site_transient;
use function register_theme_directory;
use const SATISPRESS_TESTS_DIR;

class ThemeTest extends TestCase
{
    protected array $original_theme_directories;

    protected PackageFactory $package_factory;

    public function setUp(): void
    {
        parent::setUp();

        $this->original_theme_directories = $GLOBALS['wp_theme_directories'];
        register_theme_directory(SATISPRESS_TESTS_DIR . '/fixtures/wp-content/themes');
        delete_site_transient('theme_roots');

        $this->package_factory = $this->getContainer()->get(ServiceProvider::PACKAGE_FACTORY);
    }

    public function teardDown(): void
    {
        delete_site_transient('theme_roots');
        $GLOBALS['wp_theme_directories'] = $this->original_theme_directories;
    }

    public function testGetThemeFromSource(): void
    {
        $package = $this->package_factory->create('theme')
            ->fromSource('ovation')
            ->build();

        $this->assertInstanceOf(Theme::class, $package);

        $this->assertSame('AudioTheme', $package->getAuthor());
        $this->assertSame('https://audiotheme.com/', $package->getAuthorUrl());
        $this->assertSame(SATISPRESS_TESTS_DIR . '/fixtures/wp-content/themes/ovation/', $package->getDirectory());
        $this->assertSame('https://audiotheme.com/view/ovation/', $package->getHomepage());
        $this->assertSame('Ovation', $package->getName());
        $this->assertSame('1.1.1', $package->getInstalledVersion());
        $this->assertSame('ovation', $package->getSlug());
        $this->assertSame('theme', $package->getType());
        $this->assertTrue($package->isInstalled());
    }
}
