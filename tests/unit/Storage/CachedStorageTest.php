<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Storage;

use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\Storage\CachedStorage;
use TheFrosty\SatisPress\Storage\Storage;
use TheFrosty\Tests\SatisPress\TestCase;
use function get_transient;
use function md5;
use function set_transient;

class CachedStorageTest extends TestCase
{
    private const int CACHE_TTL = 3600;

    private const string FILE = 'basic/basic-1.0.zip';

    public function testChecksumIsComputedAndCachedOnCacheMiss(): void
    {
        $inner = $this->createMock(Storage::class);
        $inner
            ->method('exists')
            ->willReturn(true);
        $inner
            ->expects($this->once())
            ->method('checksum')
            ->with('sha1', self::FILE)
            ->willReturn('abc123');

        $storage = new CachedStorage($inner, self::CACHE_TTL);

        $this->assertSame('abc123', $storage->checksum('sha1', self::FILE));
        $this->assertSame(['sha1' => 'abc123'], get_transient($this->getTransientName()));
    }

    public function testCachedChecksumSkipsInnerStorage(): void
    {
        $inner = $this->createMock(Storage::class);
        $inner
            ->method('exists')
            ->willReturn(true);
        $inner
            ->expects($this->never())
            ->method('checksum');

        set_transient($this->getTransientName(), ['sha1' => 'abc123']);

        $storage = new CachedStorage($inner, self::CACHE_TTL);

        $this->assertSame('abc123', $storage->checksum('sha1', self::FILE));
    }

    public function testChecksumsForMultipleAlgorithmsAreCachedTogether(): void
    {
        $inner = $this->createMock(Storage::class);
        $inner
            ->method('exists')
            ->willReturn(true);
        $inner
            ->expects($this->once())
            ->method('checksum')
            ->with('md5', self::FILE)
            ->willReturn('def456');

        set_transient($this->getTransientName(), ['sha1' => 'abc123']);
        $storage = new CachedStorage($inner, self::CACHE_TTL);

        $this->assertSame('def456', $storage->checksum('md5', self::FILE));
        $this->assertSame(['sha1' => 'abc123', 'md5' => 'def456'], get_transient($this->getTransientName()));
    }

    public function testChecksumForMissingFileInvalidatesCache(): void
    {
        $inner = $this->createMock(Storage::class);
        $inner
            ->method('exists')
            ->willReturn(false);
        $inner
            ->expects($this->once())
            ->method('checksum')
            ->willThrowException(FileNotFound::forInvalidChecksum(self::FILE));

        set_transient($this->getTransientName(), ['sha1' => 'abc123']);

        $storage = new CachedStorage($inner, self::CACHE_TTL);

        try {
            $storage->checksum('sha1', self::FILE);
            $this->fail('Expected a FileNotFound exception.');
        } catch (FileNotFound) {
            $this->assertFalse(get_transient($this->getTransientName()));
        }
    }

    public function testMoveInvalidatesCachedChecksumsForDestination(): void
    {
        $inner = $this->createMock(Storage::class);
        $inner
            ->expects($this->once())
            ->method('move')
            ->with('/tmp/source.zip', self::FILE)
            ->willReturn(true);

        set_transient($this->getTransientName(), ['sha1' => 'abc123']);

        $storage = new CachedStorage($inner, self::CACHE_TTL);

        $this->assertTrue($storage->move('/tmp/source.zip', self::FILE));
        $this->assertFalse(get_transient($this->getTransientName()));
    }

    public function testDeleteInvalidatesCachedChecksums(): void
    {
        $inner = $this->createMock(Storage::class);
        $inner
            ->expects($this->once())
            ->method('delete')
            ->with(self::FILE)
            ->willReturn(true);

        set_transient($this->getTransientName(), ['sha1' => 'abc123']);

        $storage = new CachedStorage($inner, self::CACHE_TTL);

        $this->assertTrue($storage->delete(self::FILE));
        $this->assertFalse(get_transient($this->getTransientName()));
    }

    public function testModifiedTimeIsDelegatedToInnerStorage(): void
    {
        $inner = $this->createMock(Storage::class);
        $inner
            ->expects($this->once())
            ->method('modifiedTime')
            ->with(self::FILE)
            ->willReturn(1735689600);

        $storage = new CachedStorage($inner, self::CACHE_TTL);

        $this->assertSame(1735689600, $storage->modifiedTime(self::FILE));
    }

    private function getTransientName(): string
    {
        return CachedStorage::TRANSIENT_PREFIX . md5(self::FILE);
    }
}
