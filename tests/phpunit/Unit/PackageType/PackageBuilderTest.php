<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\PackageType;

use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageType\BasePackage;
use TheFrosty\SatisPress\PackageType\PackageBuilder;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\Tests\SatisPress\Unit\TestCase;

class PackageBuilderTest extends TestCase
{
    protected PackageBuilder $builder;

    public function setUp(): void
    {
        parent::setUp();

        $manager = $this->getMockBuilder(ReleaseManager::class)
            ->disableOriginalConstructor()
            ->getMock();

        $package = new class extends BasePackage {
            public function __get($name)
            {
                return $this->$name;
            }
        };

        $this->builder = new PackageBuilder($package, $manager);
    }

    public function testImplementsPackageInterface(): void
    {
        $package = $this->builder->build();

        $this->assertInstanceOf(Package::class, $package);
    }

    public function testAuthor(): void
    {
        $expected = 'Cedaro';
        $package = $this->builder->setAuthor($expected)->build();

        $this->assertSame($expected, $package->author);
    }

    public function testAuthorUrl(): void
    {
        $expected = 'https://www.cedaro.com/';
        $package = $this->builder->setAuthorUrl($expected)->build();

        $this->assertSame($expected, $package->author_url);
    }

    public function testDescription(): void
    {
        $expected = 'A package description.';
        $package = $this->builder->setDescription($expected)->build();

        $this->assertSame($expected, $package->description);
    }

    public function testDirectory(): void
    {
        $expected = 'directory';
        $package = $this->builder->setDirectory($expected)->build();

        $this->assertSame($expected . '/', $package->directory);
    }

    public function testHomepage(): void
    {
        $expected = 'https://www.cedaro.com/';
        $package = $this->builder->setHomepage($expected)->build();

        $this->assertSame($expected, $package->homepage);
    }

    public function testIsInstalled(): void
    {
        $package = $this->builder->build();
        $this->assertFalse($package->is_installed);

        $package = $this->builder->setInstalled(true)->build();
        $this->assertTrue($package->is_installed);
    }

    public function testInstalledVersion(): void
    {
        $expected = '1.0.0';
        $package = $this->builder->setInstalled(true)->setInstalledVersion($expected)->build();

        $this->assertSame($expected, $package->installed_version);
    }

    public function testName(): void
    {
        $expected = 'SatisPress';
        $package = $this->builder->setName($expected)->build();

        $this->assertSame($expected, $package->name);
    }

    public function testSlug(): void
    {
        $expected = 'satispress';
        $package = $this->builder->setSlug($expected)->build();

        $this->assertSame($expected, $package->slug);
    }

    public function testType(): void
    {
        $expected = 'plugin';
        $package = $this->builder->setType($expected)->build();

        $this->assertSame($expected, $package->type);
    }
}
