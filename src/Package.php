<?php
/**
 * Package interface.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress;

/**
 * Package interface.
 *
 * @since 0.3.0
 */
interface Package
{
    /**
     * Retrieve the author.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getAuthor(): string;

    /**
     * Retrieve the author URL.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getAuthorUrl(): string;

    /**
     * Retrieve the description.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getDescription(): string;

    /**
     * Retrieve the package directory.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getDirectory(): string;

    /**
     * Retrieve the list of files in the package.
     *
     * @since 0.3.0
     *
     * @param array $excludes Optional. Array of file names to exclude.
     * @return array
     */
    public function getFiles(array $excludes = []): array;

    /**
     * Retrieve the homepage URL.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getHomepage(): string;

    /**
     * Retrieve the name.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Retrieve the path to a file in the package.
     *
     * @since 0.3.0
     *
     * @param string $path Optional. Path relative to the package root.
     * @return string
     */
    public function getPath(string $path = ''): string;

    /**
     * Retrieve the slug.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getSlug(): string;

    /**
     * Retrieve the package type.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getType(): string;

    /**
     * Whether the package is installed.
     *
     * @since 0.3.0
     *
     * @return bool
     */
    public function isInstalled(): bool;

    /**
     * Whether the package has any releases.
     *
     * @since 0.3.0
     *
     * @return bool
     */
    public function hasReleases(): bool;

    /**
     * Retrieve a release by version.
     *
     * @since 0.3.0
     *
     * @param string $version Version string.
     * @throws InvalidReleaseVersion If the version is invalid.
     * @return Release
     */
    public function getRelease(string $version): Release;

    /**
     * Retrieve releases.
     *
     * @since 0.3.0
     *
     * @return Release[]
     */
    public function getReleases(): array;

    /**
     * Retrieve the installed version.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getInstalledVersion(): string;

    /**
     * Retrieve the installed release.
     *
     * @since 0.3.0
     *
     * @return Release
     */
    public function getInstalledRelease(): Release;

    /**
     * Whether a given release is the currently installed version.
     *
     * @since 0.3.0
     *
     * @param Release $release Release.
     * @return bool
     */
    public function isInstalledRelease(Release $release): bool;

    /**
     * Retrieve the version for the latest release.
     *
     * @since 0.3.0
     *
     * @throws InvalidReleaseVersion If the package doesn't have any releases.
     * @return string
     */
    public function getLatestVersion(): string;

    /**
     * Retrieve the latest release.
     *
     * @since 0.3.0
     *
     * @throws InvalidReleaseVersion If the package doesn't have any releases.
     * @return Release
     */
    public function getLatestRelease(): Release;

    /**
     * Retrieve a link to download the latest release.
     *
     * @since 0.3.0
     *
     * @throws InvalidReleaseVersion If the package doesn't have any releases.
     * @return string
     */
    public function getLatestDownloadUrl(): string;

    /**
     * Whether an update is available.
     *
     * @since 0.3.0
     *
     * @return bool
     */
    public function isUpdateAvailable(): bool;
}
