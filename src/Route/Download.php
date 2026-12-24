<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Route;

use Override;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\Exception\InvalidReleaseVersion;
use TheFrosty\SatisPress\Exception\SatispressException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use function current_user_can;
use function preg_replace;

/**
 * Downloads a release, and archives it first if that's still needed.
 * @package TheFrosty\SatisPress\Route
 */
final readonly class Download implements Route
{
    /**
     * Matches characters that aren't allowed in a slug.
     */
    private const string SLUG_REGEX = '/[^A-Za-z0-9._\-]+/';

    /**
     * Matches characters that aren't allowed in a version.
     */
    private const string VERSION_REGEX = '/[^A-Za-z0-9.\-]+/';

    /**
     * Download constructor.
     * @param PackageRepository $repository Managed packages.
     * @param ReleaseManager $release_manager Release manager.
     */
    public function __construct(
        private PackageRepository $repository,
        private ReleaseManager $release_manager
    ) {
    }

    #[Override]
    public function handle(Request $request): Response
    {
        if (!current_user_can(Capabilities::DOWNLOAD_PACKAGES)) {
            throw HttpException::forForbiddenResource();
        }

        $slug = (string)preg_replace(self::SLUG_REGEX, '', (string)$request['slug']);
        $version = (string)preg_replace(self::VERSION_REGEX, '', (string)$request['version']);
        $package = $slug === '' ? null : $this->repository->firstWhere(['slug' => $slug]);

        if ($package === null) {
            throw HttpException::forUnknownPackage($slug);
        }

        $release = $this->getRelease($package, $version);

        if (!current_user_can(Capabilities::DOWNLOAD_PACKAGE, $package, $release)) {
            throw HttpException::forForbiddenPackage($package);
        }

        try {
            return $this->release_manager->send($this->release_manager->archive($release));
        } catch (SatispressException $exception) {
            throw HttpException::forMissingRelease($release, $exception);
        }
    }

    /**
     * Get the requested release.
     * @param Package $package Package.
     * @param string $version Version, or `latest`.
     * @return Release
     * @throws HttpException If the package has no such release.
     */
    private function getRelease(Package $package, string $version): Release
    {
        try {
            return $version === Release::VERSION_LATEST ?
                $package->getLatestRelease() : $package->getRelease($version);
        } catch (InvalidReleaseVersion $exception) {
            throw HttpException::forInvalidRelease($package, $version, $exception);
        }
    }
}
