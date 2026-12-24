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

        Functions\when('get_site_transient')->justReturn($this->getUpdateTransient());

        $archiver = new Archiver(new NullLogger());
        $storage = new LocalStorage(SATISPRESS_TESTS_DIR . '/Fixture/wp-content/uploads/satispress/packages');
        $manager = new ReleaseManager($storage, $archiver);
        $package = new Plugin();

        $this->builder = new PluginBuilder($package, $manager)
            ->setBasename('basic/basic.php')
            ->setSlug('basic');
    }

    public function testGetCachedReleasesFromStorage(): void
    {
        $package = $this->builder
            ->addCachedReleases()
            ->build();

        $this->assertInstanceOf(Release::class, $package->getRelease('1.0.0'));
    }

    public function testGetCachedReleasesIncludesInstalledVersion(): void
    {
        $package = $this->builder
            ->setInstalled(true)
            ->setInstalledVersion('1.3.1')
            ->addInitialReleases()
            ->addCachedReleases()
            ->build();

        $this->assertSame('1.3.1', $package->getInstalledRelease()->getVersion());
    }

    public function testGetCachedReleasesIncludesPendingUpdate(): void
    {
        $package = $this->builder
            ->setInstalled(true)
            ->setInstalledVersion('1.3.1')
            ->addInitialReleases()
            ->addCachedReleases()
            ->build();

        $this->assertSame('2.0.0', $package->getLatestRelease()->getVersion());
    }

    protected function getUpdateTransient()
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
