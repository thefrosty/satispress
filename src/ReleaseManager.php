<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use Closure;
use DateTimeImmutable;
use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\Exception\FileOperationFailed;
use TheFrosty\SatisPress\Exception\InvalidReleaseSource;
use TheFrosty\SatisPress\Exception\InvalidReleaseVersion;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\SatisPress\Storage\Storage;
use function basename;
use function do_action;
use function max;
use function str_starts_with;
use function strlen;
use function substr;
use function wp_delete_file;

/**
 * Archives releases and reads the archives.
 * @package TheFrosty\SatisPress
 */
class ReleaseManager
{
    /**
     * Action that runs before a release is downloaded. Receives the release.
     */
    public const string ACTION_SEND_RELEASE = 'satispress_send_release';

    /**
     * ReleaseManager constructor.
     * @param Storage $storage Where archives are stored.
     * @param Archiver $archiver Creates archives.
     */
    public function __construct(
        private readonly Storage $storage,
        private readonly Archiver $archiver
    ) {
    }

    /**
     * Get a package's archived releases.
     * @param Package $package Package.
     * @return array<int|string, Release> Releases keyed by version.
     */
    public function all(Package $package): array
    {
        $releases = [];
        $prefix = $package->getSlug() . '-';

        foreach ($this->storage->listFiles($package->getSlug()) as $filename) {
            if (!str_starts_with($filename, $prefix)) {
                continue;
            }

            $version = substr(basename($filename, '.zip'), strlen($prefix));
            $releases[$version] = new Release($package, $version);
        }

        return $releases;
    }

    /**
     * Archive a release, unless it already is.
     * @param Release $release Release.
     * @return Release
     * @throws InvalidReleaseSource If the release has no source URL and isn't the installed one.
     * @throws InvalidReleaseVersion If the release has no version, because the plugin or theme has no such header.
     * @throws FileOperationFailed If the archive can't be stored.
     */
    public function archive(Release $release): Release
    {
        $package = $release->getPackage();

        return $this->store($release, fn(): string => match (true) {
            $release->getSourceUrl() !== '' => $this->archiver->archiveFromUrl($release),
            $package->isInstalledRelease($release) => $this->archiver->archiveFromSource(
                $package,
                $release->getVersion()
            ),
            default => throw InvalidReleaseSource::forRelease($release),
        });
    }

    /**
     * Archive a release from a zip file on this server, unless it already is. The file stays where it is.
     * @param Release $release Release.
     * @param string $filename Absolute path of the zip file. SatisPress doesn't check whether the file may be shared.
     * @return Release
     * @throws InvalidReleaseVersion If the release has no version.
     * @throws FileOperationFailed If the archive can't be stored.
     */
    public function archiveFile(Release $release, string $filename): Release
    {
        return $this->store($release, fn(): string => $this->archiver->archiveFromFile($release, $filename));
    }

    /**
     * Get the hash of a release's archive.
     * @param string $algorithm Hash algorithm, such as `sha1`.
     * @param Release $release Release.
     * @return string
     * @throws FileNotFound If the release isn't archived.
     */
    public function checksum(string $algorithm, Release $release): string
    {
        return $this->storage->checksum($algorithm, $release->getFilePath());
    }

    /**
     * Get the time a release was archived.
     * @param Release $release Release.
     * @return DateTimeImmutable
     * @throws FileNotFound If the release isn't archived.
     */
    public function publishedTime(Release $release): DateTimeImmutable
    {
        return new DateTimeImmutable('@' . $this->storage->modifiedTime($release->getFilePath()));
    }

    /**
     * Get the time a package's archives last changed, including when one was deleted.
     * @param Package $package Package.
     * @return DateTimeImmutable|null Null if nothing is archived.
     */
    public function lastModified(Package $package): ?DateTimeImmutable
    {
        // The directory's time changes when an archive is added or deleted.
        $paths = [$package->getSlug()];

        foreach ($package->getReleases() as $release) {
            $paths[] = $release->getFilePath();
        }

        $timestamp = null;

        foreach ($paths as $path) {
            try {
                $timestamp = max($timestamp ?? 0, $this->storage->modifiedTime($path));
            } catch (FileNotFound) {
                continue;
            }
        }

        return $timestamp === null ? null : new DateTimeImmutable("@{$timestamp}");
    }

    /**
     * Whether a release is archived.
     * @param Release $release Release.
     * @return bool
     */
    public function exists(Release $release): bool
    {
        return $this->storage->exists($release->getFilePath());
    }

    /**
     * Create a response that downloads a release.
     * @param Release $release Release.
     * @return Response
     */
    public function send(Release $release): Response
    {
        do_action(self::ACTION_SEND_RELEASE, $release);

        return $this->storage->send($release->getFilePath());
    }

    /**
     * Move a new archive into storage, unless the release is already archived.
     * @param Release $release Release.
     * @param Closure $create_archive Creates the archive, and returns its absolute path.
     * @return Release
     * @throws InvalidReleaseVersion If the release has no version.
     * @throws FileOperationFailed If the archive can't be stored.
     */
    private function store(Release $release, Closure $create_archive): Release
    {
        if ($release->getVersion() === '') {
            throw InvalidReleaseVersion::fromVersion($release->getVersion(), $release->getPackage()->getName());
        }

        if ($this->exists($release)) {
            return $release;
        }

        $filename = $create_archive();

        if (!$this->storage->move($filename, $release->getFilePath())) {
            wp_delete_file($filename);

            throw FileOperationFailed::unableToMoveReleaseArtifactToStorage($filename, $release->getFilePath());
        }

        return $release;
    }
}
