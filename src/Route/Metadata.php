<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Route;

use Composer\MetadataMinifier\MetadataMinifier;
use DateTimeImmutable;
use Override;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\SatisPress\HTTP\ResponseBody\NullBody;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Transformer\ComposerRepositoryTransformer;
use WP_Http;
use function add_query_arg;
use function array_find;
use function current_user_can;
use function get_option;
use function home_url;
use function network_home_url;
use function str_ends_with;
use function strtolower;
use function strtotime;

/**
 * Serves the versions of one package, in Composer 2's metadata format.
 * @package TheFrosty\SatisPress\Route
 */
final readonly class Metadata implements Route
{
    /**
     * Suffix of the package name when Composer asks for dev versions.
     */
    public const string DEV_SUFFIX = '~dev';

    /**
     * Date format of the `Last-Modified` header.
     */
    public const string HTTP_DATE_FORMAT = 'D, d M Y H:i:s \G\M\T';

    /**
     * Format that `MetadataMinifier` creates.
     */
    public const string MINIFIED_FORMAT = 'composer/2.0';

    /**
     * Metadata constructor.
     * @param PackageRepository $repository Managed packages.
     * @param ComposerRepositoryTransformer $transformer Turns the packages into Composer's format.
     * @param ReleaseManager $release_manager Release manager.
     * @param int $minimum_modified_time Earliest time to report as the last change, as a Unix timestamp.
     */
    public function __construct(
        private PackageRepository $repository,
        private ComposerRepositoryTransformer $transformer,
        private ReleaseManager $release_manager,
        private int $minimum_modified_time = 0
    ) {
    }

    /**
     * Get the URL of a package's metadata. Composer replaces `%package%` with the package's name.
     * @return string
     */
    public static function getUrlTemplate(): string
    {
        if (empty(get_option('permalink_structure'))) {
            return add_query_arg(
                [
                    'satispress_route' => 'metadata',
                    'satispress_params[package]' => '%package%',
                ],
                home_url('/')
            );
        }

        return network_home_url('/satispress/p2/%package%.json');
    }

    #[Override]
    public function handle(Request $request): Response
    {
        if (!current_user_can(Capabilities::VIEW_PACKAGES)) {
            throw HttpException::forForbiddenResource();
        }

        $name = strtolower((string)$request['package']);
        $package = $this->findPackage($name);
        // Transform first, because it archives the installed release if that's still needed.
        $versions = $package === null ? [] : $this->transformer->transformPackage($package);

        if ($package === null || $versions === []) {
            throw HttpException::forUnknownPackage($name);
        }

        $last_modified = $this->getLastModified($package);
        $headers = $last_modified === null ?
            [] : ['Last-Modified' => $last_modified->format(self::HTTP_DATE_FORMAT)];

        if ($last_modified !== null && $this->isNotModified($request, $last_modified)) {
            return new Response(new NullBody(), WP_Http::NOT_MODIFIED, $headers);
        }

        // Versions are sorted newest first, and each one only lists what's different from the one before it.
        return Response::forJson(
            [
                'packages' => [$name => MetadataMinifier::minify($versions)],
                'minified' => self::MINIFIED_FORMAT,
            ],
            $headers
        );
    }

    /**
     * Find a package by its Composer name.
     *
     * A package the user can't view is treated as unknown, so the response doesn't reveal that it exists.
     * @param string $name Composer package name.
     * @return Package|null
     */
    private function findPackage(string $name): ?Package
    {
        // SatisPress doesn't serve dev versions.
        if ($name === '' || str_ends_with($name, self::DEV_SUFFIX)) {
            return null;
        }

        $package = array_find(
            $this->repository->all(),
            fn(Package $package): bool => $this->transformer->getPackageName($package) === $name
        );

        return $package !== null && current_user_can(Capabilities::VIEW_PACKAGE, $package) ? $package : null;
    }

    /**
     * Get the time a package's metadata last changed.
     * @param Package $package Package.
     * @return DateTimeImmutable|null
     */
    private function getLastModified(Package $package): ?DateTimeImmutable
    {
        $last_modified = $this->release_manager->lastModified($package);

        return $last_modified !== null && $last_modified->getTimestamp() < $this->minimum_modified_time ?
            new DateTimeImmutable("@{$this->minimum_modified_time}") : $last_modified;
    }

    /**
     * Whether the client's copy is still current.
     * @param Request $request Request.
     * @param DateTimeImmutable $last_modified Time the metadata last changed.
     * @return bool
     */
    private function isNotModified(Request $request, DateTimeImmutable $last_modified): bool
    {
        $since = strtotime((string)$request->get_header('if_modified_since'));

        return $since !== false && $since >= $last_modified->getTimestamp();
    }
}
