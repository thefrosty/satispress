<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Storage;

use PHPUnit\Framework\Attributes\DataProvider;
use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\Exception\InvalidFileName;
use TheFrosty\SatisPress\Storage\Local;
use TheFrosty\Tests\SatisPress\TestCase;
use function array_diff;
use function array_values;
use function clearstatcache;
use function file_put_contents;
use function mkdir;
use function scandir;
use function sha1;
use function touch;

/**
 * Tests storing archives in a directory.
 * @package TheFrosty\Tests\SatisPress\Storage
 */
class LocalTest extends TestCase
{
    private const string FILE = 'basic/basic-1.0.zip';

    private const int MODIFIED_TIME = 1735689600;

    private string $directory;

    private Local $storage;

    public static function unsafePathProvider(): array
    {
        return [
            'parent directory' => ['../wp-config.php'],
            'parent of a package' => ['basic/../../wp-config.php'],
        ];
    }

    public function setUp(): void
    {
        parent::setUp();

        $this->directory = $this->createDirectory();
        $this->storage = new Local($this->directory);
    }

    public function testMoveStoresACompleteFile(): void
    {
        $source = $this->directory . '/source.tmp';
        file_put_contents($source, 'zip');
        touch($source, self::MODIFIED_TIME);

        $this->assertTrue($this->storage->move($source, self::FILE));

        $this->assertFileDoesNotExist($source);
        $this->assertStringEqualsFile($this->directory . '/' . self::FILE, 'zip');
        $this->assertSame(['basic-1.0.zip'], array_values(array_diff(scandir($this->directory . '/basic'), ['.', '..'])));
        $this->assertGreaterThan(self::MODIFIED_TIME, $this->storage->modifiedTime(self::FILE), 'The time it was stored.');
    }

    public function testReadsStoredFiles(): void
    {
        $this->store();

        $this->assertTrue($this->storage->exists(self::FILE));
        $this->assertSame(self::MODIFIED_TIME, $this->storage->modifiedTime(self::FILE));
        $this->assertSame(sha1('zip'), $this->storage->checksum('sha1', self::FILE));
    }

    public function testListsOnlyArchives(): void
    {
        $this->store();
        touch($this->directory . '/basic/index.php');

        $this->assertSame(['basic-1.0.zip'], $this->storage->listFiles('basic'));
        $this->assertSame([], $this->storage->listFiles('missing'));
    }

    public function testListsDirectories(): void
    {
        $this->assertSame([], $this->storage->listDirectories());
        $this->assertSame([], new Local($this->directory . '/missing')->listDirectories());

        $this->store();
        touch($this->directory . '/index.php');

        $this->assertSame(['basic'], $this->storage->listDirectories());
    }

    public function testDelete(): void
    {
        $this->store();

        $this->assertTrue($this->storage->delete(self::FILE));
        $this->assertFalse($this->storage->exists(self::FILE));
        $this->assertFalse($this->storage->delete(self::FILE));
        // The empty directory is gone too.
        $this->assertSame([], $this->storage->listDirectories());
    }

    public function testDeleteKeepsADirectoryWithOtherFiles(): void
    {
        $this->store();
        touch($this->directory . '/basic/index.php');

        $this->assertTrue($this->storage->delete(self::FILE));
        $this->assertFileExists($this->directory . '/basic/index.php');
    }

    public function testDeleteKeepsTheRoot(): void
    {
        touch($this->directory . '/file.zip');

        $this->assertTrue($this->storage->delete('file.zip'));
        $this->assertDirectoryExists($this->directory);
    }

    public function testModifiedTimeOfAMissingFileThrowsException(): void
    {
        $this->expectException(FileNotFound::class);
        $this->storage->modifiedTime(self::FILE);
    }

    public function testChecksumOfAMissingFileThrowsException(): void
    {
        $this->expectException(FileNotFound::class);
        $this->storage->checksum('sha1', self::FILE);
    }

    #[DataProvider('unsafePathProvider')]
    public function testPathsCannotLeaveTheDirectory(string $path): void
    {
        $this->expectException(InvalidFileName::class);
        $this->storage->exists($path);
    }

    private function store(): void
    {
        mkdir($this->directory . '/basic');
        file_put_contents($this->directory . '/' . self::FILE, 'zip');
        touch($this->directory . '/' . self::FILE, self::MODIFIED_TIME);
        clearstatcache();
    }
}
