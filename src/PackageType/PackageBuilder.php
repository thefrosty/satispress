<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\PackageType;

use Closure;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\VersionSanitizer;
use function array_filter;
use function array_replace;
use function get_site_transient;
use function is_array;
use function is_object;
use function is_scalar;
use function rtrim;

/**
 * Builds a package.
 * @package TheFrosty\SatisPress\PackageType
 */
class PackageBuilder
{
    /**
     * Arguments for the package's constructor, by name.
     * @var array<string, bool|string>
     */
    protected array $arguments = [];

    /**
     * Where the package's releases come from. Each returns source URLs keyed by version, and later ones win.
     * @var Closure[]
     */
    private array $release_loaders = [];

    /**
     * PackageBuilder constructor.
     * @param ReleaseManager $release_manager Release manager.
     */
    public function __construct(protected readonly ReleaseManager $release_manager)
    {
    }

    /**
     * Create the package.
     * @return Package
     */
    public function build(): Package
    {
        return new BasePackage(...$this->arguments, load_releases: $this->getReleaseLoader());
    }

    /**
     * Set the author's name.
     * @param string $author Name.
     * @return static
     */
    public function setAuthor(string $author): static
    {
        return $this->set('author', $author);
    }

    /**
     * Set the author's URL.
     * @param string $author_url URL.
     * @return static
     */
    public function setAuthorUrl(string $author_url): static
    {
        return $this->set('author_url', $author_url);
    }

    /**
     * Set the description.
     * @param string $description Description.
     * @return static
     */
    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }

    /**
     * Set the directory the package is installed in.
     * @param string $directory Absolute path.
     * @return static
     */
    public function setDirectory(string $directory): static
    {
        return $this->set('directory', rtrim($directory, '/') . '/');
    }

    /**
     * Set the package's URL.
     * @param string $url URL.
     * @return static
     */
    public function setHomepage(string $url): static
    {
        return $this->set('homepage', $url);
    }

    /**
     * Set whether the package is installed.
     * @param bool $is_installed Whether the package is installed.
     * @return static
     */
    public function setInstalled(bool $is_installed): static
    {
        return $this->set('is_installed', $is_installed);
    }

    /**
     * Set the installed version.
     * @param string $version Version.
     * @return static
     */
    public function setInstalledVersion(string $version): static
    {
        return $this->set('installed_version', VersionSanitizer::sanitize($version));
    }

    /**
     * Set the name.
     * @param string $name Name.
     * @return static
     */
    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }

    /**
     * Set the slug.
     * @param string $slug Slug.
     * @return static
     */
    public function setSlug(string $slug): static
    {
        return $this->set('slug', $slug);
    }

    /**
     * Set the type.
     * @param string $type Type.
     * @return static
     */
    public function setType(string $type): static
    {
        return $this->set('type', $type);
    }

    /**
     * Add a release.
     * @param string $version Version.
     * @param string $source_url URL to download the release from, when it isn't archived yet.
     * @return static
     */
    public function addRelease(string $version, string $source_url = ''): static
    {
        return $this->addReleases(static fn(): array => [$version => $source_url]);
    }

    /**
     * Copy another package's details and releases.
     * @param Package $package Package.
     * @return static
     */
    public function withPackage(Package $package): static
    {
        $this
            ->setAuthor($package->getAuthor())
            ->setAuthorUrl($package->getAuthorUrl())
            ->setDescription($package->getDescription())
            ->setName($package->getName())
            ->setHomepage($package->getHomepage())
            ->setSlug($package->getSlug())
            ->setType($package->getType());

        if ($package->isInstalled()) {
            $this
                ->setDirectory($package->getDirectory())
                ->setInstalledVersion($package->getInstalledVersion())
                ->setInstalled(true);
        }

        return $this->addReleases(static fn(): array => self::getSourceUrls($package->getReleases()));
    }

    /**
     * Add the installed release, which may not be archived yet, and the pending update.
     * @return static
     */
    public function addInitialReleases(): static
    {
        return $this->addReleases(function (Package $package): array {
            if (!$package->isInstalled()) {
                return [];
            }

            $releases = [new Release($package, $package->getInstalledVersion()), $this->getPackageUpdate($package)];

            return self::getSourceUrls(array_filter($releases));
        });
    }

    /**
     * Add the archived releases. Storage is read when the package's releases are first needed.
     * @return static
     */
    public function addCachedReleases(): static
    {
        return $this->addReleases(
            fn(Package $package): array => self::getSourceUrls($this->release_manager->all($package))
        );
    }

    /**
     * Get the closure that loads the package's releases.
     * @return Closure
     */
    protected function getReleaseLoader(): Closure
    {
        $loaders = $this->release_loaders;

        return static function (Package $package) use ($loaders): array {
            $source_urls = [];

            foreach ($loaders as $loader) {
                $source_urls = array_replace($source_urls, $loader($package));
            }

            return $source_urls;
        };
    }

    /**
     * Get the update WordPress has found for a package.
     *
     * Other plugins can add incomplete rows to the update transients, so this checks everything it reads.
     * @param Package $package Package.
     * @return Release|null
     */
    protected function getPackageUpdate(Package $package): ?Release
    {
        [$transient, $key] = match (true) {
            $package instanceof Plugin => ['update_plugins', $package->getBasename()],
            $package instanceof Theme => ['update_themes', $package->getSlug()],
            default => [null, null],
        };

        if ($transient === null) {
            return null;
        }

        $updates = get_site_transient($transient);
        $update = is_object($updates) ? ($updates->response[$key] ?? null) : null;

        if (!is_array($update) && !is_object($update)) {
            return null;
        }

        $update = (array)$update;
        $version = $update['new_version'] ?? null;
        $source_url = $update['package'] ?? null;

        if (!is_scalar($version) || !is_scalar($source_url) || (string)$source_url === '') {
            return null;
        }

        $version = VersionSanitizer::sanitize((string)$version);

        return $version === '' ? null : new Release($package, $version, (string)$source_url);
    }

    /**
     * Set a constructor argument.
     * @param string $name Argument name.
     * @param bool|string $value Value.
     * @return static
     */
    protected function set(string $name, bool|string $value): static
    {
        $this->arguments[$name] = $value;

        return $this;
    }

    /**
     * Get releases' source URLs, keyed by version.
     * @param Release[] $releases Releases.
     * @return array<int|string, string>
     */
    private static function getSourceUrls(array $releases): array
    {
        $source_urls = [];

        foreach ($releases as $release) {
            $source_urls[$release->getVersion()] = $release->getSourceUrl();
        }

        return $source_urls;
    }

    /**
     * Add releases that are loaded when they're needed.
     * @param Closure $loader Receives the package, and returns source URLs keyed by version.
     * @return static
     */
    private function addReleases(Closure $loader): static
    {
        $this->release_loaders[] = $loader;

        return $this;
    }
}
