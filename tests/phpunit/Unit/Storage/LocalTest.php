<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\Storage;

use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\Storage\Local;
use TheFrosty\Tests\SatisPress\Unit\TestCase;
use function clearstatcache;
use function file_put_contents;
use function filemtime;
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

    public function test_modified_time_returns_file_modified_time(): void
    {
        $filename = $this->directory . '/' . self::FILE;
        file_put_contents($filename, 'zip');
        touch($filename, self::MODIFIED_TIME);
        clearstatcache();

        $storage = new Local($this->directory);

        // Compare against filemtime() rather than MODIFIED_TIME: Brain Monkey
        // loads Patchwork, whose file:// stream wrapper can shift touch() times.
        $this->assertSame(filemtime($filename), $storage->modified_time(self::FILE));
    }

    public function test_modified_time_for_missing_file_throws_exception(): void
    {
        $this->expectException(FileNotFound::class);

        $storage = new Local($this->directory);
        $storage->modified_time(self::FILE);
    }
}
