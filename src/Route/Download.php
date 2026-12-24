<?php
/**
 * Download request handler.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Route;

use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\Exception\InvalidReleaseVersion;
use TheFrosty\SatisPress\Exception\SatispressException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use function current_user_can;
use function preg_replace;

/**
 * Class to handle download requests.
 *
 * @since 0.3.0
 */
class Download implements Route
{
    /**
     * Latest version.
     */
    final public const string LATEST_VERSION = 'latest';

    /**
     * Regex for sanitizing package slugs.
     */
    final public const string PACKAGE_SLUG_REGEX = '/[^A-Za-z0-9._\-]+/i';

    /**
     * Regex for sanitizing package versions.
     */
    final public const string PACKAGE_VERSION_REGEX = '/[^0-9a-z.-]+/i';

    /**
     * Release manager.
     *
     * @var ReleaseManager
     */
    protected ReleaseManager $release_manager;

    /**
     * Package repository.
     *
     * @var PackageRepository
     */
    protected PackageRepository $repository;

    /**
     * Constructor.
     *
     * @since 0.3.0
     *
     * @param PackageRepository $repository Package repository.
     * @param ReleaseManager $release_manager Release manager.
     */
    public function __construct(PackageRepository $repository, ReleaseManager $release_manager)
    {
        $this->repository = $repository;
        $this->release_manager = $release_manager;
    }

    /**
     * Process a download request.
     *
     * Determines if the current request is for packages.json or a managed
     * package and routes it to the appropriate method.
     *
     * @since 0.3.0
     *
     * @param Request $request HTTP request instance.
     * @throws HttpException For invalid parameters or the user doesn't have
     *                       permission to download the requested file.
     * @return Response
     */
    public function handle(Request $request): Response
    {
        if (!current_user_can(Capabilities::DOWNLOAD_PACKAGES)) {
            throw HttpException::forForbiddenResource();
        }

        $slug = preg_replace(self::PACKAGE_SLUG_REGEX, '', (string)$request['slug']);
        if (empty($slug)) {
            throw HttpException::forUnknownPackage($slug);
        }

        $version = '';
        if (!empty($request['version'])) {
            $version = preg_replace(self::PACKAGE_VERSION_REGEX, '', (string)$request['version']);
        }

        $package = $this->repository->first_where(['slug' => $slug]);

        // Send a 404 response if the package doesn't exist.
        if (!$package instanceof Package) {
            throw HttpException::forUnknownPackage($slug);
        }

        return $this->send_package($package, $version);
    }

    /**
     * Send a package zip.
     *
     * Sends a 404 header if the specified version isn't available.
     *
     * @since 0.3.0
     *
     * @param Package $package Package object.
     * @param string $version Version of the package to send.
     * @throws HttpException For invalid or missing releases.
     * @return Response
     */
    protected function send_package(Package $package, string $version): Response
    {
        try {
            if ($version === self::LATEST_VERSION) {
                $version = $package->get_latest_release()->get_version();
            }

            $release = $package->get_release($version);
        } catch (InvalidReleaseVersion) {
            throw HttpException::forInvalidRelease($package, $version);
        }

        // Ensure the user has access to download the release.
        if (!current_user_can(Capabilities::DOWNLOAD_PACKAGE, $package, $release)) {
            throw HttpException::forForbiddenPackage($package);
        }

        try {
            // Cache the release if an artifact doesn't already exist.
            $release = $this->release_manager->archive($release);
        } catch (SatispressException) {
            // Send a 404 if the release isn't available.
            throw HttpException::forMissingRelease($release);
        }

        return $this->release_manager->send($release);
    }
}
