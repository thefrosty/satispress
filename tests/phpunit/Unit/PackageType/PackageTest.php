<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\PackageType;

use TheFrosty\SatisPress\Exception\PackageNotInstalled;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageType\BasePackage;
use TheFrosty\Tests\SatisPress\Unit\TestCase;

class PackageTest extends TestCase
{
    protected BasePackage $package;

    public function setUp(): void
    {
        parent::setUp();

        $this->package = new class extends BasePackage {
            public function __set($name, $value): void
            {
                $this->$name = $value;
            }
        };
    }

    public function testImplementsPackageInterface(): void
    {
        $this->assertInstanceOf(Package::class, $this->package);
    }

    public function testAuthor(): void
    {
        $expected = 'Cedaro';
        $this->package->author = $expected;

        $this->assertSame($expected, $this->package->getAuthor());
    }

    public function testAuthorUrl(): void
    {
        $expected = 'https://www.cedaro.com/';
        $this->package->author_url = $expected;

        $this->assertSame($expected, $this->package->getAuthorUrl());
    }

    public function testDescription(): void
    {
        $expected = 'A package description.';
        $this->package->description = $expected;

        $this->assertSame($expected, $this->package->getDescription());
    }

    public function testDirectory(): void
    {
        $expected = __DIR__ . '/';
        $this->package->directory = $expected;

        $this->assertSame($expected, $this->package->getDirectory());
    }

    public function testHomepage(): void
    {
        $expected = 'https://www.cedaro.com/';
        $this->package->homepage = $expected;

        $this->assertSame($expected, $this->package->getHomepage());
    }

    public function testIsInstalled(): void
    {
        $this->assertFalse($this->package->isInstalled());

        $this->package->is_installed = true;
        $this->assertTrue($this->package->isInstalled());
    }

    public function testInstalledVersion(): void
    {
        $expected = '1.0.0';
        $this->package->is_installed = true;
        $this->package->installed_version = $expected;

        $this->assertSame($expected, $this->package->getInstalledVersion());
    }

    public function testGetInstalledVersionThrowsExceptionWhenPluginNotInstalled(): void
    {
        $this->expectException(PackageNotInstalled::class);

        $this->package->installed_version = '1.0.0';
        $this->package->getInstalledVersion();
    }

    public function testName(): void
    {
        $expected = 'SatisPress';
        $this->package->name = $expected;

        $this->assertSame($expected, $this->package->getName());
    }

    public function testSlug(): void
    {
        $expected = 'satispress';
        $this->package->slug = $expected;

        $this->assertSame($expected, $this->package->getSlug());
    }

    public function testType(): void
    {
        $expected = 'plugin';
        $this->package->type = $expected;

        $this->assertSame($expected, $this->package->getType());
    }
}
