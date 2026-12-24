<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\PackageType;

use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageType\PackageBuilder;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\Tests\SatisPress\TestCase;

class PackageBuilderTest extends TestCase
{
    protected PackageBuilder $builder;

    public function setUp(): void
    {
        parent::setUp();

        $manager = $this->getMockBuilder(ReleaseManager::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->builder = new PackageBuilder($manager);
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

        $this->assertSame($expected, $package->getAuthor());
    }

    public function testAuthorUrl(): void
    {
        $expected = 'https://www.cedaro.com/';
        $package = $this->builder->setAuthorUrl($expected)->build();

        $this->assertSame($expected, $package->getAuthorUrl());
    }

    public function testDescription(): void
    {
        $expected = 'A package description.';
        $package = $this->builder->setDescription($expected)->build();

        $this->assertSame($expected, $package->getDescription());
    }

    public function testDirectory(): void
    {
        $expected = 'directory';
        $package = $this->builder->setDirectory($expected)->build();

        $this->assertSame($expected . '/', $package->getDirectory());
    }

    public function testHomepage(): void
    {
        $expected = 'https://www.cedaro.com/';
        $package = $this->builder->setHomepage($expected)->build();

        $this->assertSame($expected, $package->getHomepage());
    }

    public function testIsInstalled(): void
    {
        $package = $this->builder->build();
        $this->assertFalse($package->isInstalled());

        $package = $this->builder->setInstalled(true)->build();
        $this->assertTrue($package->isInstalled());
    }

    public function testInstalledVersion(): void
    {
        $expected = '1.0.0';
        $package = $this->builder->setInstalled(true)->setInstalledVersion($expected)->build();

        $this->assertSame($expected, $package->getInstalledVersion());
    }

    public function testName(): void
    {
        $expected = 'SatisPress';
        $package = $this->builder->setName($expected)->build();

        $this->assertSame($expected, $package->getName());
    }

    public function testSlug(): void
    {
        $expected = 'satispress';
        $package = $this->builder->setSlug($expected)->build();

        $this->assertSame($expected, $package->getSlug());
    }

    public function testType(): void
    {
        $expected = 'plugin';
        $package = $this->builder->setType($expected)->build();

        $this->assertSame($expected, $package->getType());
    }
}
