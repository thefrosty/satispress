<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\PackageType;

use Brain\Monkey\Functions;
use Psr\Log\NullLogger;
use stdClass;
use TheFrosty\SatisPress\Archiver;
use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\SatisPress\PackageType\PluginBuilder;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Storage\Local as LocalStorage;
use TheFrosty\Tests\SatisPress\Unit\TestCase;
use function count;
use const SATISPRESS_TESTS_DIR;
use const WP_PLUGIN_DIR;

class PluginTest extends TestCase
{
    protected PluginBuilder $builder;

    public function setUp(): void
    {
        parent::setUp();

        Functions\when('get_plugin_data')->justReturn($this->getPluginData());
        Functions\when('get_site_transient')->justReturn(new stdClass());

        $archiver = new Archiver(new NullLogger());
        $storage = new LocalStorage(SATISPRESS_TESTS_DIR . '/Fixture/wp-content/uploads/satispress/packages');
        $manager = new ReleaseManager($storage, $archiver);
        $package = new Plugin();

        $this->builder = new PluginBuilder($package, $manager);
    }

    public function testGetPluginFromSource(): void
    {
        $package = $this->builder
            ->fromSource('basic/basic.php')
            ->build();

        $this->assertInstanceOf(Plugin::class, $package);

        $this->assertSame('Basic, Inc.', $package->getAuthor());
        $this->assertSame('https://example.com/', $package->getAuthorUrl());
        $this->assertSame('basic/basic.php', $package->getBasename());
        $this->assertSame(WP_PLUGIN_DIR . '/basic/', $package->getDirectory());
        $this->assertSame('https://example.com/plugin/basic/', $package->getHomepage());
        $this->assertSame('Basic Plugin', $package->getName());
        $this->assertSame('1.3.1', $package->getInstalledVersion());
        $this->assertSame('basic', $package->getSlug());
        $this->assertSame('plugin', $package->getType());
        $this->assertTrue($package->isInstalled());
    }

    public function testIsSingleFilePlugin(): void
    {
        $package = $this->builder->fromSource('basic/basic.php')->build();
        $this->assertFalse($package->isSingleFile());

        $package = $this->builder->fromSource('hello.php')->build();
        $this->assertTrue($package->isSingleFile());
    }

    public function testGetFilesForSingleFilePlugin(): void
    {
        $package = $this->builder->fromSource('hello.php')->build();
        $this->assertSame(1, count($package->getFiles()));
    }

    protected function getPluginData()
    {
        return [
            'AuthorName' => 'Basic, Inc.',
            'AuthorURI' => 'https://example.com/',
            'PluginURI' => 'https://example.com/plugin/basic/',
            'Name' => 'Basic Plugin',
            'Description' => '',
            'Version' => '1.3.1',
        ];
    }
}
