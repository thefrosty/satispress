<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Storage;

use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\Storage\Local;
use TheFrosty\Tests\SatisPress\TestCase;
use function clearstatcache;
use function file_put_contents;
use function mkdir;
use function rmdir;
use function sys_get_temp_dir;
use function touch;
use function uniqid;
use function unlink;

class LocalTest extends TestCase
{
    const FILE = 'basic/basic-1.0.zip';

    const MODIFIED_TIME = 1735689600;

    protected string $directory;

    public function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/satispress-' . uniqid();
        mkdir($this->directory . '/basic', 0777, true);
    }

    public function tearDown(): void
    {
        @unlink($this->directory . '/' . self::FILE);
        @rmdir($this->directory . '/basic');
        @rmdir($this->directory);

        parent::tearDown();
    }

    public function testModifiedTimeReturnsFileModifiedTime(): void
    {
        $filename = $this->directory . '/' . self::FILE;
        file_put_contents($filename, 'zip');
        touch($filename, self::MODIFIED_TIME);
        clearstatcache();

        $storage = new Local($this->directory);

        $this->assertSame(self::MODIFIED_TIME, $storage->modifiedTime(self::FILE));
    }

    public function testModifiedTimeForMissingFileThrowsException(): void
    {
        $this->expectException(FileNotFound::class);

        $storage = new Local($this->directory);
        $storage->modifiedTime(self::FILE);
    }
}
