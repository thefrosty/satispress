<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\PackageType;

use Closure;
use Override;
use TheFrosty\SatisPress\Exception\InvalidReleaseVersion;
use TheFrosty\SatisPress\Exception\PackageNotInstalled;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Release;
use function array_diff;
use function array_map;
use function array_values;
use function ltrim;
use function scandir;
use function uksort;
use function version_compare;
use const SCANDIR_SORT_NONE;

/**
 * An immutable package. Create one with a builder from the package factory.
 * @package TheFrosty\SatisPress\PackageType
 */
class BasePackage implements Package
{
    /**
     * Releases, newest first, once they've been loaded.
     * @var array<int|string, Release>|null
     */
    private ?array $releases = null;

    /**
     * BasePackage constructor.
     * @param string $name Name.
     * @param string $slug Slug.
     * @param string $type Type.
     * @param string $author Author's name.
     * @param string $author_url Author's URL.
     * @param string $description Description.
     * @param string $homepage Package URL.
     * @param string $directory Absolute path of the installed package, with a trailing slash.
     * @param bool $is_installed Whether the package is installed.
     * @param string $installed_version Installed version.
     * @param Closure|null $load_releases Returns the releases' source URLs keyed by version. It's called when the
     *                                    releases are first needed, because finding them can mean reading storage.
     */
    public function __construct(
        private readonly string $name = '',
        private readonly string $slug = '',
        private readonly string $type = '',
        private readonly string $author = '',
        private readonly string $author_url = '',
        private readonly string $description = '',
        private readonly string $homepage = '',
        private readonly string $directory = '',
        private readonly bool $is_installed = false,
        private readonly string $installed_version = '',
        private readonly ?Closure $load_releases = null
    ) {
    }

    #[Override]
    public function getAuthor(): string
    {
        return $this->author;
    }

    #[Override]
    public function getAuthorUrl(): string
    {
        return $this->author_url;
    }

    #[Override]
    public function getDescription(): string
    {
        return $this->description;
    }

    #[Override]
    public function getDirectory(): string
    {
        return $this->directory;
    }

    #[Override]
    public function getFiles(array $excludes = []): array
    {
        $this->assertInstalled(__FUNCTION__);

        $files = (array)scandir($this->getDirectory(), SCANDIR_SORT_NONE);

        return array_map($this->getPath(...), array_values(array_diff($files, $excludes, ['.', '..'])));
    }

    #[Override]
    public function getHomepage(): string
    {
        return $this->homepage;
    }

    #[Override]
    public function getName(): string
    {
        return $this->name;
    }

    #[Override]
    public function getPath(string $path = ''): string
    {
        return $this->directory . ltrim($path, '/');
    }

    #[Override]
    public function getSlug(): string
    {
        return $this->slug;
    }

    #[Override]
    public function getType(): string
    {
        return $this->type;
    }

    #[Override]
    public function isInstalled(): bool
    {
        return $this->is_installed;
    }

    #[Override]
    public function hasReleases(): bool
    {
        return $this->getReleases() !== [];
    }

    #[Override]
    public function getRelease(string $version): Release
    {
        return $this->getReleases()[$version] ??
            throw InvalidReleaseVersion::fromVersion($version, $this->getName());
    }

    #[Override]
    public function getReleases(): array
    {
        return $this->releases ??= $this->createReleases();
    }

    #[Override]
    public function getInstalledVersion(): string
    {
        $this->assertInstalled(__FUNCTION__);

        return $this->installed_version;
    }

    #[Override]
    public function getInstalledRelease(): Release
    {
        $this->assertInstalled(__FUNCTION__);

        return $this->getRelease($this->installed_version);
    }

    #[Override]
    public function isInstalledRelease(Release $release): bool
    {
        return $this->is_installed && version_compare($release->getVersion(), $this->installed_version, '=');
    }

    #[Override]
    public function getLatestVersion(): string
    {
        return $this->getLatestRelease()->getVersion();
    }

    #[Override]
    public function getLatestRelease(): Release
    {
        foreach ($this->getReleases() as $release) {
            return $release;
        }

        throw InvalidReleaseVersion::hasNoReleases($this->getName());
    }

    #[Override]
    public function getLatestDownloadUrl(): string
    {
        return Release::createDownloadUrl($this->getSlug(), Release::VERSION_LATEST);
    }

    #[Override]
    public function isUpdateAvailable(): bool
    {
        return $this->is_installed && version_compare($this->installed_version, $this->getLatestVersion(), '<');
    }

    /**
     * Load the releases and sort them from newest to oldest.
     * @return array<int|string, Release>
     */
    private function createReleases(): array
    {
        $source_urls = $this->load_releases === null ? [] : ($this->load_releases)($this);

        // PHP turns keys such as "2" into integers.
        uksort(
            $source_urls,
            static fn(int|string $a, int|string $b): int => version_compare((string)$b, (string)$a)
        );

        $releases = [];

        foreach ($source_urls as $version => $source_url) {
            $releases[$version] = new Release($this, (string)$version, $source_url);
        }

        return $releases;
    }

    /**
     * Make sure the package is installed.
     * @param string $method Method that needs an installed package.
     * @throws PackageNotInstalled If it isn't.
     */
    private function assertInstalled(string $method): void
    {
        if (!$this->is_installed) {
            throw PackageNotInstalled::forInvalidMethodCall($method, $this);
        }
    }
}
