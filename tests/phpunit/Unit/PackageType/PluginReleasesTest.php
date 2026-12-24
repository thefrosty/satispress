<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\PackageType;

use Brain\Monkey\Functions;
use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Archiver;
use TheFrosty\SatisPress\PackageType\PackageBuilder;
use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\SatisPress\PackageType\PluginBuilder;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Storage\Local as LocalStorage;
use TheFrosty\Tests\SatisPress\Unit\TestCase;
use const SATISPRESS_TESTS_DIR;

class PluginReleasesTest extends TestCase
{
    protected PackageBuilder $builder;

    public function setUp(): void
    {
        parent::setUp();

        Functions\when('get_site_transient')->justReturn($this->get_update_transient());

        $archiver = new Archiver(new NullLogger());
        $storage = new LocalStorage(SATISPRESS_TESTS_DIR . '/Fixture/wp-content/uploads/satispress/packages');
        $manager = new ReleaseManager($storage, $archiver);
        $package = new Plugin();

        $this->builder = new PluginBuilder($package, $manager)
            ->set_basename('basic/basic.php')
            ->set_slug('basic');
    }

    public function test_get_cached_releases_from_storage(): void
    {
        $package = $this->builder
            ->add_cached_releases()
            ->build();

        $this->assertInstanceOf(Release::class, $package->get_release('1.0.0'));
    }

    public function test_get_cached_releases_includes_installed_version(): void
    {
        $package = $this->builder
            ->set_installed(true)
            ->set_installed_version('1.3.1')
            ->add_initial_releases()
            ->add_cached_releases()
            ->build();

        $this->assertSame('1.3.1', $package->get_installed_release()->get_version());
    }

    public function test_get_cached_releases_includes_pending_update(): void
    {
        $package = $this->builder
            ->set_installed(true)
            ->set_installed_version('1.3.1')
            ->add_initial_releases()
            ->add_cached_releases()
            ->build();

        $this->assertSame('2.0.0', $package->get_latest_release()->get_version());
    }

    protected function get_update_transient()
    {
        return (object)[
            'response' => [
                'basic/basic.php' => (object)[
                    'slug' => 'basic',
                    'plugin' => 'basic/basic.php',
                    'new_version' => '2.0.0',
                    'package' => 'https://example.org/download/basic/2.0.0.zip',
                ],
            ],
        ];
    }
}
