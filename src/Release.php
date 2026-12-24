<?php
/**
 * Package release.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use function add_query_arg;
use function network_home_url;
use function sprintf;

/**
 * Package release class.
 *
 * @since 0.3.0
 */
class Release
{
    /**
     * Package.
     *
     * @var Package
     */
    protected Package $package;

    /**
     * Source URL.
     *
     * @var string
     */
    protected string $source_url;

    /**
     * Version.
     *
     * @var string
     */
    protected string $version;

    /**
     * Create a release.
     *
     * @since 0.3.0
     *
     * @param Package $package Package.
     * @param string $version Version.
     * @param string $source_url Optional. Release source URL.
     */
    public function __construct(Package $package, string $version, string $source_url = '')
    {
        $this->package = $package;
        $this->version = $version;
        $this->source_url = $source_url;
    }

    /**
     * Retrieve the URL to download the release.
     *
     * @since 0.3.0
     *
     * @param array $args Query parameters to add to the URL.
     * @return string
     */
    public function getDownloadUrl(array $args = []): string
    {
        $url = sprintf(
            '/satispress/%s/%s',
            $this->getPackage()->getSlug(),
            $this->getVersion()
        );

        return add_query_arg($args, network_home_url($url));
    }

    /**
     * Retrieve the relative path to a release artifact.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getFilePath(): string
    {
        return sprintf(
            '%1$s/%2$s',
            $this->getPackage()->getSlug(),
            $this->getFile()
        );
    }

    /**
     * Retrieve the name of the file.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getFile(): string
    {
        return sprintf(
            '%1$s-%2$s.zip',
            $this->getPackage()->getSlug(),
            $this->getVersion()
        );
    }

    /**
     * Retrieve the package.
     *
     * @since 0.3.0
     *
     * @return Package
     */
    public function getPackage(): Package
    {
        return $this->package;
    }

    /**
     * Retrieve the source URL for a release.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getSourceUrl(): string
    {
        return $this->source_url;
    }

    /**
     * Retrieve the version number for the release.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getVersion(): string
    {
        return $this->version;
    }
}
