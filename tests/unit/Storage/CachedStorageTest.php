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

    private const int MODIFIED_TIME = 1735689600;

    public function testChecksumIsComputedAndCachedOnCacheMiss(): void
    {
        $inner = $this->createMock(Storage::class);
        $inner
            ->method('modifiedTime')
            ->willReturn(self::MODIFIED_TIME);
        $inner
            ->expects($this->once())
            ->method('checksum')
            ->with('sha1', self::FILE)
            ->willReturn('abc123');

        $storage = new CachedStorage($inner, self::CACHE_TTL);

        $this->assertSame('abc123', $storage->checksum('sha1', self::FILE));
        $this->assertSame(['sha1' => 'abc123'], get_transient($this->getTransientName())['checksums']);
    }

    public function testCachedChecksumSkipsInnerStorage(): void
    {
        $inner = $this->createMock(Storage::class);
        $inner
            ->method('modifiedTime')
            ->willReturn(self::MODIFIED_TIME);
        $inner
            ->expects($this->never())
            ->method('checksum');

        $this->cacheChecksums(['sha1' => 'abc123']);

        $storage = new CachedStorage($inner, self::CACHE_TTL);

        $this->assertSame('abc123', $storage->checksum('sha1', self::FILE));
    }

    public function testChecksumIsComputedAgainWhenTheFileChanges(): void
    {
        // The file was replaced outside SatisPress, so nothing deleted the cached checksum.
        $this->cacheChecksums(['sha1' => 'abc123', 'md5' => 'def456'], self::MODIFIED_TIME - 1);

        $inner = $this->createMock(Storage::class);
        $inner->method('modifiedTime')->willReturn(self::MODIFIED_TIME);
        $inner->expects($this->once())->method('checksum')->willReturn('new789');

        $storage = new CachedStorage($inner, self::CACHE_TTL);

        $this->assertSame('new789', $storage->checksum('sha1', self::FILE));
        $this->assertSame('new789', $storage->checksum('sha1', self::FILE));
        $this->assertSame(['sha1' => 'new789'], get_transient($this->getTransientName())['checksums']);
    }

    public function testChecksumsCachedByVersion4AreComputedAgain(): void
    {
        set_transient($this->getTransientName(), ['sha1' => 'abc123']);

        $inner = $this->createMock(Storage::class);
        $inner->method('modifiedTime')->willReturn(self::MODIFIED_TIME);
        $inner->expects($this->once())->method('checksum')->willReturn('new789');

        $this->assertSame('new789', new CachedStorage($inner, self::CACHE_TTL)->checksum('sha1', self::FILE));
    }

    public function testChecksumsForMultipleAlgorithmsAreCachedTogether(): void
    {
        $inner = $this->createMock(Storage::class);
        $inner
            ->method('modifiedTime')
            ->willReturn(self::MODIFIED_TIME);
        $inner
            ->expects($this->once())
            ->method('checksum')
            ->with('md5', self::FILE)
            ->willReturn('def456');

        $this->cacheChecksums(['sha1' => 'abc123']);
        $storage = new CachedStorage($inner, self::CACHE_TTL);

        $this->assertSame('def456', $storage->checksum('md5', self::FILE));
        $this->assertSame(['sha1' => 'abc123', 'md5' => 'def456'], get_transient($this->getTransientName())['checksums']);
    }

    public function testChecksumForMissingFileInvalidatesCache(): void
    {
        $inner = $this->createMock(Storage::class);
        $inner
            ->method('modifiedTime')
            ->willThrowException(FileNotFound::forInvalidModifiedTime(self::FILE));

        $this->cacheChecksums(['sha1' => 'abc123']);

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

        $this->cacheChecksums(['sha1' => 'abc123']);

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

        $this->cacheChecksums(['sha1' => 'abc123']);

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
            ->willReturn(self::MODIFIED_TIME);

        $storage = new CachedStorage($inner, self::CACHE_TTL);

        $this->assertSame(self::MODIFIED_TIME, $storage->modifiedTime(self::FILE));
    }

    private function cacheChecksums(array $checksums, int $modified_time = self::MODIFIED_TIME): void
    {
        set_transient(
            $this->getTransientName(),
            ['checksums' => $checksums, 'modified_time' => $modified_time]
        );
    }

    private function getTransientName(): string
    {
        return CachedStorage::TRANSIENT_PREFIX . md5(self::FILE);
    }
}
