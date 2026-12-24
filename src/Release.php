<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use function add_query_arg;
use function network_home_url;
use function sprintf;

/**
 * A version of a package.
 * @package TheFrosty\SatisPress
 */
final readonly class Release
{
    /**
     * Version in the URL that always downloads the latest release.
     */
    public const string VERSION_LATEST = 'latest';

    /**
     * Release constructor.
     * @param Package $package Package.
     * @param string $version Version.
     * @param string $source_url URL to download the release from, when it isn't archived yet.
     */
    public function __construct(
        private Package $package,
        private string $version,
        private string $source_url = ''
    ) {
    }

    /**
     * Get the URL a package's version is downloaded from.
     * @param string $slug Package slug.
     * @param string $version Version.
     * @return string
     */
    public static function createDownloadUrl(string $slug, string $version): string
    {
        return network_home_url(sprintf('/satispress/%s/%s', $slug, $version));
    }

    /**
     * Get the URL Composer downloads the release from.
     * @param array $args Optional query parameters.
     * @return string
     */
    public function getDownloadUrl(array $args = []): string
    {
        return add_query_arg($args, self::createDownloadUrl($this->package->getSlug(), $this->version));
    }

    /**
     * Get the archive's path in storage.
     * @return string
     */
    public function getFilePath(): string
    {
        return sprintf('%s/%s', $this->package->getSlug(), $this->getFile());
    }

    /**
     * Get the archive's file name.
     * @return string
     */
    public function getFile(): string
    {
        return sprintf('%s-%s.zip', $this->package->getSlug(), $this->version);
    }

    /**
     * Get the package.
     * @return Package
     */
    public function getPackage(): Package
    {
        return $this->package;
    }

    /**
     * Get the URL to download the release from, when it isn't archived yet.
     * @return string URL, or an empty string if there's none.
     */
    public function getSourceUrl(): string
    {
        return $this->source_url;
    }

    /**
     * Get the version.
     * @return string
     */
    public function getVersion(): string
    {
        return $this->version;
    }
}
