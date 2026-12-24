<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Storage;

use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\Storage\CachedStorage;
use TheFrosty\Tests\SatisPress\TestCase;
use function file_put_contents;
use function md5;
use function set_transient;
use function sha1;
use function wp_cache_flush;
use function wp_load_alloptions;
use const HOUR_IN_SECONDS;

/**
 * @package TheFrosty\Tests\SatisPress\Storage
 */
class CachedStorageTest extends TestCase
{
    private const string FILE = 'basic/basic-1.0.zip';

    private const string OTHER_FILE = 'basic/basic-2.0.zip';

    private MemoryStorage $storage;

    public function setUp(): void
    {
        parent::setUp();
        $this->storage = new MemoryStorage([self::FILE => 'one', self::OTHER_FILE => 'two']);
    }

    public function testChecksumsAreRemembered(): void
    {
        $this->assertSame(sha1('one'), $this->createCache()->checksum('sha1', self::FILE));
        $this->assertSame(sha1('one'), $this->createCache()->checksum('sha1', self::FILE));
        $this->assertSame(1, $this->storage->checksums);

        $this->assertSame(md5('one'), $this->createCache()->checksum('md5', self::FILE));
        $this->assertSame(sha1('one'), $this->createCache()->checksum('sha1', self::FILE));
        $this->assertSame(2, $this->storage->checksums);
    }

    public function testAPackagesChecksumsAreReadTogether(): void
    {
        global $wpdb;

        $this->createCache()->checksum('sha1', self::FILE);
        $this->createCache()->checksum('sha1', self::OTHER_FILE);
        wp_cache_flush();
        // The options that WordPress loads together.
        wp_load_alloptions();

        $queries = $wpdb->num_queries;
        $this->createCache()->checksum('sha1', self::FILE);
        $queries_for_one = $wpdb->num_queries - $queries;
        $this->createCache()->checksum('sha1', self::OTHER_FILE);

        $this->assertSame($queries_for_one, $wpdb->num_queries - $queries);
        $this->assertSame(2, $this->storage->checksums);
    }

    public function testFileThatChangedOutsideSatisPressIsHashedAgain(): void
    {
        $this->createCache()->checksum('sha1', self::FILE);
        $this->storage->files[self::FILE] = 'changed';
        ++$this->storage->modified_time;

        $this->assertSame(sha1('changed'), $this->createCache()->checksum('sha1', self::FILE));
        $this->assertSame(sha1('changed'), $this->createCache()->checksum('sha1', self::FILE));
        $this->assertSame(2, $this->storage->checksums);
    }

    public function testMovedFileIsHashedAgain(): void
    {
        $this->createCache()->checksum('sha1', self::FILE);
        $this->createCache()->checksum('sha1', self::OTHER_FILE);

        $source = $this->createDirectory() . '/source.zip';
        file_put_contents($source, 'moved');

        // In the same second, so the modified time doesn't change.
        $this->assertTrue($this->createCache()->move($source, self::FILE));
        $this->assertSame(sha1('moved'), $this->createCache()->checksum('sha1', self::FILE));
        $this->assertSame(sha1('two'), $this->createCache()->checksum('sha1', self::OTHER_FILE));
        $this->assertSame(3, $this->storage->checksums);
    }

    public function testDeletedFileIsForgotten(): void
    {
        $this->createCache()->checksum('sha1', self::FILE);
        $this->assertTrue($this->createCache()->delete(self::FILE));
        $this->assertFalse($this->createCache()->exists(self::FILE));

        $this->storage->files[self::FILE] = 'new';
        $this->assertSame(sha1('new'), $this->createCache()->checksum('sha1', self::FILE));
    }

    public function testMissingFileThrowsAnException(): void
    {
        $this->createCache()->checksum('sha1', self::FILE);
        unset($this->storage->files[self::FILE]);

        $this->expectException(FileNotFound::class);
        $this->createCache()->checksum('sha1', self::FILE);
    }

    public function testUnexpectedCacheIsReplaced(): void
    {
        set_transient(CachedStorage::TRANSIENT_PREFIX . md5('basic'), 'invalid');

        $this->assertSame(sha1('one'), $this->createCache()->checksum('sha1', self::FILE));
    }

    public function testTheRestIsPassedOn(): void
    {
        $cache = $this->createCache();

        $this->assertSame(['basic'], $cache->listDirectories());
        $this->assertSame(['basic-1.0.zip', 'basic-2.0.zip'], $cache->listFiles('basic'));
        $this->assertSame($this->storage->modified_time, $cache->modifiedTime('basic'));
        $this->assertSame(MemoryStorage::URL . self::FILE, $cache->send(self::FILE)->getHeaders()['Location']);
    }

    private function createCache(): CachedStorage
    {
        return new CachedStorage($this->storage, HOUR_IN_SECONDS);
    }
}
