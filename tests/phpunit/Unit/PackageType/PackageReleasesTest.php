<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\PackageType;

use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Archiver;
use TheFrosty\SatisPress\Exception\InvalidReleaseVersion;
use TheFrosty\SatisPress\Exception\PackageNotInstalled;
use TheFrosty\SatisPress\PackageType\BasePackage;
use TheFrosty\SatisPress\PackageType\PackageBuilder;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Storage\Local as LocalStorage;
use TheFrosty\Tests\SatisPress\Unit\TestCase;
use function count;
use const SATISPRESS_TESTS_DIR;

class PackageReleasesTest extends TestCase
{
    protected PackageBuilder $builder;

    public function setUp(): void
    {
        parent::setUp();

        $archiver = new Archiver(new NullLogger());
        $storage = new LocalStorage(SATISPRESS_TESTS_DIR . '/Fixture/wp-content/uploads/satispress/packages');
        $manager = new ReleaseManager($storage, $archiver);
        $package = new BasePackage();

        $this->builder = new PackageBuilder($package, $manager);
    }

    public function test_package_has_no_releases(): void
    {
        $package = $this->builder->build();
        $this->assertFalse($package->has_releases());
    }

    public function test_package_has_releases(): void
    {
        $package = $this->builder->add_release('1.0.0')->build();
        $this->assertTrue($package->has_releases());
    }

    public function test_get_release_by_version(): void
    {
        $version = '1.0.0';
        $package = $this->builder->add_release($version)->build();

        $this->assertSame(1, count($package->get_releases()));

        $release = $package->get_release($version);
        $this->assertInstanceOf(Release::class, $release);
        $this->assertSame($version, $release->get_version());
    }

    public function test_get_installed_release(): void
    {
        $installed_version = '0.4.0';
        $latest_version = '1.0.0';

        $package = $this->builder
            ->set_installed(true)
            ->set_installed_version($installed_version)
            ->add_release($installed_version)
            ->add_release($latest_version)
            ->build();

        $release = $package->get_installed_release();
        $this->assertInstanceOf(Release::class, $release);
        $this->assertTrue($package->is_installed_release($release));

        $release = $package->get_release($latest_version);
        $this->assertFalse($package->is_installed_release($release));
    }

    public function test_get_latest_release(): void
    {
        $version = '0.4.0';
        $package = $this->builder
            ->add_release('0.3.2')
            ->add_release($version)
            ->add_release('0.3.0')
            ->build();

        $release = $package->get_latest_release();

        $this->assertInstanceOf(Release::class, $release);
        $this->assertSame($version, $release->get_version());
    }

    public function test_is_update_available(): void
    {
        $installed_version = '0.4.0';
        $latest_version = '1.0.0';

        $package = $this->builder
            ->set_installed(true)
            ->set_installed_version($installed_version)
            ->add_release($installed_version)
            ->add_release($latest_version)
            ->build();

        $this->assertSame($installed_version, $package->get_installed_version());
        $this->assertSame($latest_version, $package->get_latest_version());
        $this->assertTrue($package->is_update_available());
    }

    public function test_get_latest_release_throws_exception_when_there_are_no_releases(): void
    {
        $this->expectException(InvalidReleaseVersion::class);

        $package = $this->builder->build();
        $package->get_latest_release();
    }

    public function test_get_unknown_release_throws_exception(): void
    {
        $this->expectException(InvalidReleaseVersion::class);

        $package = $this->builder->build();
        $package->get_release('0.4.0');
    }

    public function test_get_not_installed_release_throws_exception(): void
    {
        $this->expectException(PackageNotInstalled::class);

        $package = $this->builder->build();
        $package->get_installed_release();
    }
}
