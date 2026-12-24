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

    public function test_implements_package_interface(): void
    {
        $this->assertInstanceOf(Package::class, $this->package);
    }

    public function test_author(): void
    {
        $expected = 'Cedaro';
        $this->package->author = $expected;

        $this->assertSame($expected, $this->package->get_author());
    }

    public function test_author_url(): void
    {
        $expected = 'https://www.cedaro.com/';
        $this->package->author_url = $expected;

        $this->assertSame($expected, $this->package->get_author_url());
    }

    public function test_description(): void
    {
        $expected = 'A package description.';
        $this->package->description = $expected;

        $this->assertSame($expected, $this->package->get_description());
    }

    public function test_directory(): void
    {
        $expected = __DIR__ . '/';
        $this->package->directory = $expected;

        $this->assertSame($expected, $this->package->get_directory());
    }

    public function test_homepage(): void
    {
        $expected = 'https://www.cedaro.com/';
        $this->package->homepage = $expected;

        $this->assertSame($expected, $this->package->get_homepage());
    }

    public function test_is_installed(): void
    {
        $this->assertFalse($this->package->is_installed());

        $this->package->is_installed = true;
        $this->assertTrue($this->package->is_installed());
    }

    public function test_installed_version(): void
    {
        $expected = '1.0.0';
        $this->package->is_installed = true;
        $this->package->installed_version = $expected;

        $this->assertSame($expected, $this->package->get_installed_version());
    }

    public function test_get_installed_version_throws_exception_when_plugin_not_installed(): void
    {
        $this->expectException(PackageNotInstalled::class);

        $this->package->installed_version = '1.0.0';
        $this->package->get_installed_version();
    }

    public function test_name(): void
    {
        $expected = 'SatisPress';
        $this->package->name = $expected;

        $this->assertSame($expected, $this->package->get_name());
    }

    public function test_slug(): void
    {
        $expected = 'satispress';
        $this->package->slug = $expected;

        $this->assertSame($expected, $this->package->get_slug());
    }

    public function test_type(): void
    {
        $expected = 'plugin';
        $this->package->type = $expected;

        $this->assertSame($expected, $this->package->get_type());
    }
}
