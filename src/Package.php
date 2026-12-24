<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

/**
 * A plugin or theme that SatisPress can serve, and its releases.
 * @package TheFrosty\SatisPress
 */
interface Package
{
    public const string TYPE_PLUGIN = 'plugin';

    public const string TYPE_THEME = 'theme';

    /**
     * Get the author's name.
     * @return string
     */
    public function getAuthor(): string;

    /**
     * Get the author's URL.
     * @return string
     */
    public function getAuthorUrl(): string;

    /**
     * Get the description.
     * @return string
     */
    public function getDescription(): string;

    /**
     * Get the absolute path of the directory the package is installed in.
     * @return string Path with a trailing slash.
     */
    public function getDirectory(): string;

    /**
     * Get the absolute paths of the installed files and directories to archive.
     * @param string[] $excludes Names of top-level files and directories to leave out.
     * @return string[]
     * @throws \TheFrosty\SatisPress\Exception\PackageNotInstalled If the package isn't installed.
     */
    public function getFiles(array $excludes = []): array;

    /**
     * Get the package's URL.
     * @return string
     */
    public function getHomepage(): string;

    /**
     * Get the name.
     * @return string
     */
    public function getName(): string;

    /**
     * Get the absolute path of a file in the package's directory.
     * @param string $path Optional relative path.
     * @return string
     */
    public function getPath(string $path = ''): string;

    /**
     * Get the slug.
     * @return string
     */
    public function getSlug(): string;

    /**
     * Get the type, usually one of this interface's `TYPE_*` constants.
     * @return string
     */
    public function getType(): string;

    /**
     * Whether the package is installed.
     * @return bool
     */
    public function isInstalled(): bool;

    /**
     * Whether the package has any releases.
     * @return bool
     */
    public function hasReleases(): bool;

    /**
     * Get a release by its version.
     * @param string $version Version.
     * @return Release
     * @throws \TheFrosty\SatisPress\Exception\InvalidReleaseVersion If the package has no such release.
     */
    public function getRelease(string $version): Release;

    /**
     * Get the releases, newest first.
     * @return array<int|string, Release> Releases keyed by version.
     */
    public function getReleases(): array;

    /**
     * Get the installed version.
     * @return string
     * @throws \TheFrosty\SatisPress\Exception\PackageNotInstalled If the package isn't installed.
     */
    public function getInstalledVersion(): string;

    /**
     * Get the installed release.
     * @return Release
     * @throws \TheFrosty\SatisPress\Exception\PackageNotInstalled If the package isn't installed.
     * @throws \TheFrosty\SatisPress\Exception\InvalidReleaseVersion If the installed version isn't one of the package's releases.
     */
    public function getInstalledRelease(): Release;

    /**
     * Whether a release is the installed one.
     * @param Release $release Release.
     * @return bool
     */
    public function isInstalledRelease(Release $release): bool;

    /**
     * Get the latest version.
     * @return string
     * @throws \TheFrosty\SatisPress\Exception\InvalidReleaseVersion If the package has no releases.
     */
    public function getLatestVersion(): string;

    /**
     * Get the latest release.
     * @return Release
     * @throws \TheFrosty\SatisPress\Exception\InvalidReleaseVersion If the package has no releases.
     */
    public function getLatestRelease(): Release;

    /**
     * Get the URL that always downloads the latest release.
     * @return string
     */
    public function getLatestDownloadUrl(): string;

    /**
     * Whether a newer release than the installed one is available.
     * @return bool
     */
    public function isUpdateAvailable(): bool;
}
