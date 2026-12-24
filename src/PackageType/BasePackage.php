<?php
/**
 * Base package.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\PackageType;

use ArrayAccess;
use TheFrosty\SatisPress\Exception\InvalidReleaseVersion;
use TheFrosty\SatisPress\Exception\PackageNotInstalled;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Release;
use function array_diff;
use function array_map;
use function array_values;
use function ltrim;
use function method_exists;
use function reset;
use function scandir;
use function str_replace;
use function strrpos;
use function substr;
use function ucwords;
use function version_compare;
use const SCANDIR_SORT_NONE;

/**
 * Base package class.
 *
 * @since 0.3.0
 */
class BasePackage implements ArrayAccess, Package
{
    /**
     * Package name.
     *
     * @var string
     */
    protected string $name = '';

    /**
     * Author.
     *
     * @var string
     */
    protected string $author = '';

    /**
     * Author URL.
     *
     * @var string
     */
    protected string $author_url = '';

    /**
     * Description.
     *
     * @var string
     */
    protected string $description = '';

    /**
     * Absolute path to the package directory.
     *
     * @var string
     */
    protected string $directory = '';

    /**
     * Homepage URL.
     *
     * @var string
     */
    protected string $homepage = '';

    /**
     * Whether the package is installed.
     *
     * @var bool
     */
    protected bool $is_installed = false;

    /**
     * Installed version.
     *
     * @var string
     */
    protected string $installed_version = '';

    /**
     * Releases.
     *
     * @var Release[]
     */
    protected array $releases = [];

    /**
     * Package slug.
     *
     * @var string
     */
    protected string $slug = '';

    /**
     * Package type.
     *
     * @var string
     */
    protected string $type = '';

    /**
     * Retrieve the author.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getAuthor(): string
    {
        return $this->author;
    }

    /**
     * Retrieve the author URL.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getAuthorUrl(): string
    {
        return $this->author_url;
    }

    /**
     * Retrieve the description.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * Retrieve the package directory.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getDirectory(): string
    {
        return $this->directory;
    }

    /**
     * Retrieve the list of files in the package.
     *
     * @since 0.3.0
     *
     * @param array $excludes Optional. Array of file names to exclude.
     * @throws PackageNotInstalled If the package is not installed.
     * @return array
     */
    public function getFiles(array $excludes = []): array
    {
        if (!$this->isInstalled()) {
            throw PackageNotInstalled::forInvalidMethodCall(__FUNCTION__, $this);
        }

        $directory = $this->getDirectory();
        $files = scandir($directory, SCANDIR_SORT_NONE);
        $files = array_values(array_diff($files, $excludes, ['.', '..']));

        return array_map(
            fn($file) => $this->getPath($file),
            $files
        );
    }

    /**
     * Retrieve the homepage URL.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getHomepage(): string
    {
        return $this->homepage;
    }

    /**
     * Retrieve the name.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Retrieve the path to a file in the package.
     *
     * @since 0.3.0
     *
     * @param string $path Optional. Path relative to the package root.
     * @return string
     */
    public function getPath(string $path = ''): string
    {
        return $this->directory . ltrim($path, '/');
    }

    /**
     * Retrieve the slug.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getSlug(): string
    {
        return $this->slug;
    }

    /**
     * Retrieve the package type.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Whether the package is installed.
     *
     * @since 0.3.0
     *
     * @return bool
     */
    public function isInstalled(): bool
    {
        return $this->is_installed;
    }

    /**
     * Whether the package has any releases.
     *
     * @since 0.3.0
     *
     * @return bool
     */
    public function hasReleases(): bool
    {
        return !empty($this->releases);
    }

    /**
     * Retrieve a release by version.
     *
     * @since 0.3.0
     *
     * @param string $version Version string.
     * @throws InvalidReleaseVersion If the version is invalid.
     * @return Release
     */
    public function getRelease(string $version): Release
    {
        if (!isset($this->releases[ $version ])) {
            throw InvalidReleaseVersion::fromVersion($version, $this->getName());
        }

        return $this->releases[ $version ];
    }

    /**
     * Retrieve releases.
     *
     * @since 0.3.0
     *
     * @return Release[]
     */
    public function getReleases(): array
    {
        return $this->releases;
    }

    /**
     * Retrieve the installed version.
     *
     * @since 0.3.0
     *
     * @throws PackageNotInstalled If the package is not installed.
     * @return string
     */
    public function getInstalledVersion(): string
    {
        if (!$this->isInstalled()) {
            throw PackageNotInstalled::forInvalidMethodCall(__FUNCTION__, $this);
        }

        return $this->installed_version;
    }

    /**
     * Retrieve the installed release.
     *
     * @since 0.3.0
     *
     * @throws PackageNotInstalled If the package is not installed.
     * @return Release
     */
    public function getInstalledRelease(): Release
    {
        if (!$this->isInstalled()) {
            throw PackageNotInstalled::forInvalidMethodCall(__FUNCTION__, $this);
        }

        return $this->getRelease($this->getInstalledVersion());
    }

    /**
     * Whether a given release is the currently installed version.
     *
     * @since 0.3.0
     *
     * @param Release $release Release.
     * @return bool
     */
    public function isInstalledRelease(Release $release): bool
    {
        if (!$this->isInstalled()) {
            return false;
        }

        return version_compare($release->getVersion(), $this->getInstalledVersion(), '=');
    }

    /**
     * Retrieve the version for the latest release.
     *
     * @since 0.3.0
     *
     * @throws InvalidReleaseVersion If the package doesn't have any releases.
     * @return string
     */
    public function getLatestVersion(): string
    {
        return $this->getLatestRelease()->getVersion();
    }

    /**
     * Retrieve the latest release.
     *
     * @since 0.3.0
     *
     * @throws InvalidReleaseVersion If the package doesn't have any releases.
     * @return Release
     */
    public function getLatestRelease(): Release
    {
        if ($this->hasReleases()) {
            return reset($this->releases);
        }

        throw InvalidReleaseVersion::hasNoReleases($this->getName());
    }

    /**
     * Retrieve a link to download the latest release.
     *
     * @since 0.3.0
     *
     * @throws InvalidReleaseVersion If the package doesn't have any releases.
     * @return string
     */
    public function getLatestDownloadUrl(): string
    {
        $url = $this->getLatestRelease()->getDownloadUrl();
        $url = substr($url, 0, strrpos($url, '/'));
        return $url . '/latest';
    }

    /**
     * Whether an update is available.
     *
     * @since 0.3.0
     *
     * @return bool
     */
    public function isUpdateAvailable(): bool
    {
        return $this->isInstalled() && version_compare($this->getInstalledVersion(), $this->getLatestVersion(), '<');
    }

    /**
     * Whether a property exists.
     *
     * Checks for an accessor method rather than the actual property.
     *
     * @since 0.3.0
     *
     * @param string $name Property name.
     * @return bool
     */
    public function offsetExists($name): bool
    {
        return method_exists($this, $this->getMethodName($name));
    }

    /**
     * Retrieve a property value.
     *
     * @since 0.3.0
     *
     * @param string $name Property name.
     * @return mixed
     */
    public function offsetGet($name): mixed
    {
        $method = $this->getMethodName($name);

        if (!method_exists($this, $method)) {
            return null;
        }

        return $this->$method();
    }

    /**
     * Set a property value.
     *
     * @since 0.3.0
     *
     * @param string $name Property name.
     * @param array $value Property value.
     */
    public function offsetSet($name, $value): void
    {
        // Prevent properties from being modified.
    }

    /**
     * Unset a property.
     *
     * @since 0.3.0
     *
     * @param string $name Property name.
     */
    public function offsetUnset($name): void
    {
        // Prevent properties from being modified.
    }

    /**
     * Get the name of the getter for a field, such as `getAuthorUrl` for `author_url`.
     *
     * @param string $name Field name.
     * @return string
     */
    private function getMethodName(string $name): string
    {
        return 'get' . str_replace('_', '', ucwords($name, '_'));
    }

    /**
     * Magic setter.
     *
     * @since 0.3.0
     *
     * @param string $name Property name.
     * @param mixed $value Property value.
     */
    public function __set(string $name, mixed $value): void
    {
        // Don't allow undefined properties to be set.
    }
}
