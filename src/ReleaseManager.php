<?php
/**
 * Release manager.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use DateTimeImmutable;
use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\Exception\FileOperationFailed;
use TheFrosty\SatisPress\Exception\InvalidReleaseSource;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\SatisPress\Storage\Storage;
use function basename;
use function do_action;
use function max;
use function str_replace;

/**
 * Release manager class.
 *
 * @since 0.3.0
 */
class ReleaseManager
{
    /**
     * Archiver.
     *
     * @var Archiver
     */
    protected Archiver $archiver;

    /**
     * Storage.
     *
     * @var Storage
     */
    protected Storage $storage;

    /**
     * Constructor.
     *
     * @since 0.3.0
     *
     * @param Storage $storage Storage service.
     * @param Archiver $archiver Archiver.
     */
    public function __construct(Storage $storage, Archiver $archiver)
    {
        $this->archiver = $archiver;
        $this->storage = $storage;
    }

    /**
     * Retrieve all releases for a package.
     *
     * @since 0.3.0
     *
     * @param Package $package Package instance.
     * @return Release[]
     */
    public function all(Package $package): array
    {
        $releases = [];

        foreach ($this->storage->listFiles($package->getSlug()) as $filename) {
            $version = str_replace($package->getSlug() . '-', '', basename((string)$filename, '.zip'));
            $releases[ $version ] = new Release($package, $version);
        }

        return $releases;
    }

    /**
     * Archive a release.
     *
     * @since 0.3.0
     *
     * @param Release $release Release instance.
     * @throws InvalidReleaseSource If a source URL is not available or the
     *                              version doesn't match the currently installed version.
     * @throws FileOperationFailed If the release artifact can't be moved to storage.
     * @return Release
     */
    public function archive(Release $release): Release
    {
        if ($this->exists($release)) {
            return $release;
        }

        $package = $release->getPackage();
        $source_url = $release->getSourceUrl();

        if (!empty($source_url)) {
            $filename = $this->archiver->archiveFromUrl($release);
        } elseif ($package->isInstalled() && $package->isInstalledRelease($release)) {
            $filename = $this->archiver->archiveFromSource($package, $release->getVersion());
        } else {
            throw InvalidReleaseSource::forRelease($release);
        }

        if (!$this->storage->move($filename, $release->getFilePath())) {
            throw FileOperationFailed::unableToMoveReleaseArtifactToStorage($filename, $release->getFilePath());
        }

        return $release;
    }

    /**
     * Retrieve a checksum for a release.
     *
     * @since 0.3.0
     *
     * @param string $algorithm Algorithm.
     * @param Release $release Release instance.
     * @return string
     */
    public function checksum(string $algorithm, Release $release): string
    {
        return $this->storage->checksum($algorithm, $release->getFilePath());
    }

    /**
     * Retrieve the time a release was published to the repository.
     *
     * This is the time the release artifact was stored, which can't be
     * influenced by package authors. Composer uses it for the "published-time"
     * field that its cooldown policy relies on.
     *
     * @since 4.0.0
     *
     * @param Release $release Release instance.
     * @throws \TheFrosty\SatisPress\Exception\FileNotFound If the release artifact doesn't exist.
     * @return DateTimeImmutable Publication time in UTC.
     */
    public function publishedTime(Release $release): DateTimeImmutable
    {
        return new DateTimeImmutable('@' . $this->storage->modifiedTime($release->getFilePath()));
    }

    /**
     * Retrieve the time a package's release artifacts last changed.
     *
     * Includes the package's storage directory, whose modified time changes
     * when an artifact is added or removed, so deleting a release is detected
     * even when the newest remaining artifact is unchanged.
     *
     * @since 4.0.0
     *
     * @param Package $package Package instance.
     * @return DateTimeImmutable|null Time in UTC, or null if nothing is stored.
     */
    public function lastModified(Package $package): ?DateTimeImmutable
    {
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

        return $timestamp === null ? null : new DateTimeImmutable('@' . $timestamp);
    }

    /**
     * Whether an artifact exists for a given release.
     *
     * @param Release $release Release instance.
     * @return bool
     */
    public function exists(Release $release): bool
    {
        return $this->storage->exists($release->getFilePath());
    }

    /**
     * Send a download.
     *
     * @since 0.3.0
     *
     * @param Release $release Release instance.
     * @return Response
     */
    public function send(Release $release): Response
    {
        do_action('satispress_send_release', $release);
        return $this->storage->send($release->getFilePath());
    }
}
