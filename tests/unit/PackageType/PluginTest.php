<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\PackageType;

use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Archiver;
use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\SatisPress\PackageType\PluginBuilder;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Storage\Local as LocalStorage;
use TheFrosty\Tests\SatisPress\TestCase;
use const SATISPRESS_TESTS_DIR;
use const WP_PLUGIN_DIR;

class PluginTest extends TestCase
{
    private const array SINGLE_FILE_PLUGIN = [
        'AuthorName' => 'Basic, Inc.',
        'AuthorURI' => 'https://example.com/',
        'PluginURI' => 'https://example.com/plugin/hello/',
        'Name' => 'Hello',
        'Description' => '',
        'Version' => '1.0.0',
    ];

    protected PluginBuilder $builder;

    public function setUp(): void
    {
        parent::setUp();

        $archiver = new Archiver(new NullLogger());
        $storage = new LocalStorage(SATISPRESS_TESTS_DIR . '/fixtures/wp-content/uploads/satispress/packages');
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

        $package = $this->builder->fromSource('hello.php', self::SINGLE_FILE_PLUGIN)->build();
        $this->assertTrue($package->isSingleFile());
    }

    public function testGetFilesForSingleFilePlugin(): void
    {
        $package = $this->builder->fromSource('hello.php', self::SINGLE_FILE_PLUGIN)->build();
        $this->assertCount(1, $package->getFiles());
    }
}
