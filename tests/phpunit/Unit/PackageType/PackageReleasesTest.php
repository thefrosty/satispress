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

    public function testPackageHasNoReleases(): void
    {
        $package = $this->builder->build();
        $this->assertFalse($package->hasReleases());
    }

    public function testPackageHasReleases(): void
    {
        $package = $this->builder->addRelease('1.0.0')->build();
        $this->assertTrue($package->hasReleases());
    }

    public function testGetReleaseByVersion(): void
    {
        $version = '1.0.0';
        $package = $this->builder->addRelease($version)->build();

        $this->assertSame(1, count($package->getReleases()));

        $release = $package->getRelease($version);
        $this->assertInstanceOf(Release::class, $release);
        $this->assertSame($version, $release->getVersion());
    }

    public function testGetInstalledRelease(): void
    {
        $installed_version = '0.4.0';
        $latest_version = '1.0.0';

        $package = $this->builder
            ->setInstalled(true)
            ->setInstalledVersion($installed_version)
            ->addRelease($installed_version)
            ->addRelease($latest_version)
            ->build();

        $release = $package->getInstalledRelease();
        $this->assertInstanceOf(Release::class, $release);
        $this->assertTrue($package->isInstalledRelease($release));

        $release = $package->getRelease($latest_version);
        $this->assertFalse($package->isInstalledRelease($release));
    }

    public function testGetLatestRelease(): void
    {
        $version = '0.4.0';
        $package = $this->builder
            ->addRelease('0.3.2')
            ->addRelease($version)
            ->addRelease('0.3.0')
            ->build();

        $release = $package->getLatestRelease();

        $this->assertInstanceOf(Release::class, $release);
        $this->assertSame($version, $release->getVersion());
    }

    public function testIsUpdateAvailable(): void
    {
        $installed_version = '0.4.0';
        $latest_version = '1.0.0';

        $package = $this->builder
            ->setInstalled(true)
            ->setInstalledVersion($installed_version)
            ->addRelease($installed_version)
            ->addRelease($latest_version)
            ->build();

        $this->assertSame($installed_version, $package->getInstalledVersion());
        $this->assertSame($latest_version, $package->getLatestVersion());
        $this->assertTrue($package->isUpdateAvailable());
    }

    public function testGetLatestReleaseThrowsExceptionWhenThereAreNoReleases(): void
    {
        $this->expectException(InvalidReleaseVersion::class);

        $package = $this->builder->build();
        $package->getLatestRelease();
    }

    public function testGetUnknownReleaseThrowsException(): void
    {
        $this->expectException(InvalidReleaseVersion::class);

        $package = $this->builder->build();
        $package->getRelease('0.4.0');
    }

    public function testGetNotInstalledReleaseThrowsException(): void
    {
        $this->expectException(PackageNotInstalled::class);

        $package = $this->builder->build();
        $package->getInstalledRelease();
    }
}
