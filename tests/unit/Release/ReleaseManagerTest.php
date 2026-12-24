<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Release;

use DateTimeInterface;
use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Archiver;
use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\Exception\InvalidReleaseSource;
use TheFrosty\SatisPress\Exception\InvalidReleaseVersion;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageType\BasePackage;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Storage\Storage;
use TheFrosty\Tests\SatisPress\Storage\MemoryStorage;
use TheFrosty\Tests\SatisPress\TestCase;
use const SATISPRESS_TESTS_DIR;

class ReleaseManagerTest extends TestCase
{
    const MODIFIED_TIME = 1735689600;

    public function testPublishedTimeIsArtifactModifiedTimeInUtc(): void
    {
        $package = $this->createMock(Package::class);
        $package->method('getSlug')->willReturn('basic');

        $storage = $this->createMock(Storage::class);
        $storage
            ->expects($this->once())
            ->method('modifiedTime')
            ->with('basic/basic-1.0.zip')
            ->willReturn(self::MODIFIED_TIME);

        $archiver = $this->getMockBuilder(Archiver::class)
            ->disableOriginalConstructor()
            ->getMock();

        $manager = new ReleaseManager($storage, $archiver);
        $time = $manager->publishedTime(new Release($package, '1.0'));

        $this->assertSame(self::MODIFIED_TIME, $time->getTimestamp());
        $this->assertSame('2025-01-01T00:00:00+00:00', $time->format(DateTimeInterface::RFC3339));
    }

    public function testLastModifiedIsNewestOfDirectoryAndArtifacts(): void
    {
        $package = $this->createMock(Package::class);
        $package->method('getSlug')->willReturn('basic');
        $package->method('getReleases')->willReturn([
            new Release($package, '1.0'),
            new Release($package, '2.0'),
        ]);

        $times = [
            'basic' => self::MODIFIED_TIME + 20, // A release was deleted.
            'basic/basic-1.0.zip' => self::MODIFIED_TIME,
            'basic/basic-2.0.zip' => self::MODIFIED_TIME + 10,
        ];

        $storage = $this->createMock(Storage::class);
        $storage->method('modifiedTime')->willReturnCallback(static fn(string $path) => $times[ $path ]);

        $time = $this->getManager($storage)->lastModified($package);

        $this->assertSame(self::MODIFIED_TIME + 20, $time->getTimestamp());
    }

    public function testLastModifiedSkipsMissingArtifacts(): void
    {
        $package = $this->createMock(Package::class);
        $package->method('getSlug')->willReturn('basic');
        $package->method('getReleases')->willReturn([new Release($package, '1.0')]);

        $storage = $this->createMock(Storage::class);
        $storage->method('modifiedTime')->willReturnCallback(
            static function (string $path) {
                if ($path === 'basic') {
                    return self::MODIFIED_TIME;
                }

                throw new FileNotFound($path);
            }
        );

        $this->assertSame(self::MODIFIED_TIME, $this->getManager($storage)->lastModified($package)->getTimestamp());
    }

    public function testLastModifiedIsNullWhenNothingIsStored(): void
    {
        $package = $this->createMock(Package::class);
        $package->method('getSlug')->willReturn('basic');
        $package->method('getReleases')->willReturn([]);

        $storage = $this->createMock(Storage::class);
        $storage->method('modifiedTime')->willThrowException(new FileNotFound('basic'));

        $this->assertNull($this->getManager($storage)->lastModified($package));
    }

    public function testArchivesAFileOnce(): void
    {
        $source = SATISPRESS_TESTS_DIR . '/fixtures/wp-content/uploads/satispress/packages/validate/valid-zip.zip';
        $storage = new MemoryStorage();
        $release = new Release(new BasePackage(name: 'Basic', slug: 'basic'), '1.0');
        $manager = $this->getManager($storage);

        $this->assertSame($release, $manager->archiveFile($release, $source));
        $this->assertStringEqualsFile($source, $storage->files['basic/basic-1.0.zip']);

        // The release is archived, so it doesn't need the file.
        $this->assertSame($release, $manager->archiveFile($release, '/missing.zip'));
    }

    public function testReleaseWithoutAVersionIsNotArchived(): void
    {
        $this->expectException(InvalidReleaseVersion::class);
        $this->getManager(new MemoryStorage())->archive(new Release(new BasePackage(name: 'Basic', slug: 'basic'), ''));
    }

    public function testReleaseWithoutASourceIsNotArchived(): void
    {
        $this->expectException(InvalidReleaseSource::class);
        $this->getManager(new MemoryStorage())->archive(new Release(new BasePackage(name: 'Basic', slug: 'basic'), '1.0'));
    }

    private function getManager(Storage $storage): ReleaseManager
    {
        return new ReleaseManager($storage, new Archiver(new NullLogger()));
    }
}
