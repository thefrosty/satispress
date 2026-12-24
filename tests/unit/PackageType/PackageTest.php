<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\PackageType;

use Closure;
use TheFrosty\SatisPress\Exception\InvalidReleaseVersion;
use TheFrosty\SatisPress\Exception\PackageNotInstalled;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageType\BasePackage;
use TheFrosty\Tests\SatisPress\TestCase;
use function array_keys;
use function array_map;
use function strval;

/**
 * Tests a package's details and how it loads its releases.
 * @package TheFrosty\Tests\SatisPress\PackageType
 */
class PackageTest extends TestCase
{
    public function testDetails(): void
    {
        $package = $this->getPackage();

        $this->assertSame('Basic', $package->getName());
        $this->assertSame('basic', $package->getSlug());
        $this->assertSame(Package::TYPE_PLUGIN, $package->getType());
        $this->assertSame('Cedaro', $package->getAuthor());
        $this->assertSame('https://www.cedaro.com/', $package->getAuthorUrl());
        $this->assertSame('A package description.', $package->getDescription());
        $this->assertSame('https://example.com/basic/', $package->getHomepage());
        $this->assertSame('/plugins/basic/', $package->getDirectory());
        $this->assertSame('/plugins/basic/basic.php', $package->getPath('/basic.php'));
        $this->assertTrue($package->isInstalled());
        $this->assertSame('1.0', $package->getInstalledVersion());
    }

    public function testReleasesAreLoadedOnceAndOnlyWhenNeeded(): void
    {
        $loaded = 0;
        $package = $this->getPackage(static function () use (&$loaded): array {
            ++$loaded;

            return ['1.0' => ''];
        });

        $package->getSlug();
        $package->isInstalled();
        $this->assertSame(0, $loaded);

        $this->assertTrue($package->hasReleases());
        $this->assertSame('1.0', $package->getLatestVersion());
        $this->assertSame(1, $loaded);
    }

    public function testReleasesAreSortedNewestFirst(): void
    {
        // PHP turns the "2" key into an integer.
        $package = $this->getPackage(static fn(): array => ['1.9' => '', '2' => '', '1.10' => '', '2.1' => '', '2.1-beta1' => '']);

        $this->assertSame(['2.1', '2.1-beta1', '2', '1.10', '1.9'], array_map(strval(...), array_keys($package->getReleases())));
        $this->assertSame('2', $package->getRelease('2')->getVersion());
        $this->assertTrue($package->isUpdateAvailable());
    }

    public function testLatestDownloadUrl(): void
    {
        $this->assertSame('http://example.org/satispress/basic/latest', $this->getPackage()->getLatestDownloadUrl());
    }

    public function testUnknownReleaseThrowsException(): void
    {
        $this->expectException(InvalidReleaseVersion::class);
        $this->getPackage()->getRelease('9.0');
    }

    public function testPackageWithoutReleasesHasNoLatestRelease(): void
    {
        $this->expectException(InvalidReleaseVersion::class);
        $this->getPackage()->getLatestRelease();
    }

    public function testInstalledVersionOfAPackageThatIsNotInstalledThrowsException(): void
    {
        $this->expectException(PackageNotInstalled::class);
        new BasePackage(name: 'Basic')->getInstalledVersion();
    }

    private function getPackage(?Closure $load_releases = null): BasePackage
    {
        return new BasePackage(
            name: 'Basic',
            slug: 'basic',
            type: Package::TYPE_PLUGIN,
            author: 'Cedaro',
            author_url: 'https://www.cedaro.com/',
            description: 'A package description.',
            homepage: 'https://example.com/basic/',
            directory: '/plugins/basic/',
            is_installed: true,
            installed_version: '1.0',
            load_releases: $load_releases
        );
    }
}
