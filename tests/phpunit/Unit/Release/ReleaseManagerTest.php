<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\Release;

use DateTimeInterface;
use TheFrosty\SatisPress\Archiver;
use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Storage\Storage;
use TheFrosty\Tests\SatisPress\Unit\TestCase;

class ReleaseManagerTest extends TestCase
{
    const MODIFIED_TIME = 1735689600;

    public function test_published_time_is_artifact_modified_time_in_utc(): void
    {
        $package = $this->createMock(Package::class);
        $package->method('get_slug')->willReturn('basic');

        $storage = $this->createMock(Storage::class);
        $storage
            ->expects($this->once())
            ->method('modified_time')
            ->with('basic/basic-1.0.zip')
            ->willReturn(self::MODIFIED_TIME);

        $archiver = $this->getMockBuilder(Archiver::class)
            ->disableOriginalConstructor()
            ->getMock();

        $manager = new ReleaseManager($storage, $archiver);
        $time = $manager->published_time(new Release($package, '1.0'));

        $this->assertSame(self::MODIFIED_TIME, $time->getTimestamp());
        $this->assertSame('2025-01-01T00:00:00+00:00', $time->format(DateTimeInterface::RFC3339));
    }

    public function test_last_modified_is_newest_of_directory_and_artifacts(): void
    {
        $package = $this->createMock(Package::class);
        $package->method('get_slug')->willReturn('basic');
        $package->method('get_releases')->willReturn([
            new Release($package, '1.0'),
            new Release($package, '2.0'),
        ]);

        $times = [
            'basic' => self::MODIFIED_TIME + 20, // A release was deleted.
            'basic/basic-1.0.zip' => self::MODIFIED_TIME,
            'basic/basic-2.0.zip' => self::MODIFIED_TIME + 10,
        ];

        $storage = $this->createMock(Storage::class);
        $storage->method('modified_time')->willReturnCallback(static fn(string $path) => $times[ $path ]);

        $time = $this->get_manager($storage)->last_modified($package);

        $this->assertSame(self::MODIFIED_TIME + 20, $time->getTimestamp());
    }

    public function test_last_modified_skips_missing_artifacts(): void
    {
        $package = $this->createMock(Package::class);
        $package->method('get_slug')->willReturn('basic');
        $package->method('get_releases')->willReturn([new Release($package, '1.0')]);

        $storage = $this->createMock(Storage::class);
        $storage->method('modified_time')->willReturnCallback(
            static function (string $path) {
                if ($path === 'basic') {
                    return self::MODIFIED_TIME;
                }

                throw new FileNotFound($path);
            }
        );

        $this->assertSame(self::MODIFIED_TIME, $this->get_manager($storage)->last_modified($package)->getTimestamp());
    }

    public function test_last_modified_is_null_when_nothing_is_stored(): void
    {
        $package = $this->createMock(Package::class);
        $package->method('get_slug')->willReturn('basic');
        $package->method('get_releases')->willReturn([]);

        $storage = $this->createMock(Storage::class);
        $storage->method('modified_time')->willThrowException(new FileNotFound('basic'));

        $this->assertNull($this->get_manager($storage)->last_modified($package));
    }

    protected function get_manager(Storage $storage): ReleaseManager
    {
        $archiver = $this->getMockBuilder(Archiver::class)
            ->disableOriginalConstructor()
            ->getMock();

        return new ReleaseManager($storage, $archiver);
    }
}
