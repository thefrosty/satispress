<?php
/**
 * Composer v2 package metadata endpoint.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 4.0.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Route;

use Composer\MetadataMinifier\MetadataMinifier;
use DateTimeImmutable;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\SatisPress\HTTP\ResponseBody\JsonBody;
use TheFrosty\SatisPress\HTTP\ResponseBody\NullBody;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Transformer\ComposerRepositoryTransformer;
use WP_Http as HTTP;
use function add_query_arg;
use function current_user_can;
use function get_option;
use function home_url;
use function network_home_url;
use function str_ends_with;
use function strtolower;
use function strtotime;

/**
 * Class for serving a single package's metadata to Composer.
 *
 * Handles requests to the metadata-url advertised in packages.json, such as
 * /satispress/p2/satispress/plugin-slug.json.
 *
 * @since 4.0.0
 */
class Metadata implements Route
{
    /**
     * Suffix Composer appends to a package name when looking for dev versions.
     */
    public const string DEV_SUFFIX = '~dev';

    /**
     * Format for HTTP date headers (IMF-fixdate).
     */
    public const string HTTP_DATE_FORMAT = 'D, d M Y H:i:s \G\M\T';

    /**
     * Value of the "minified" key that tells Composer to expand version data.
     */
    public const string MINIFIED_FORMAT = 'composer/2.0';

    /**
     * Constructor.
     *
     * @since 4.0.0
     *
     * @param PackageRepository $repository Package repository.
     * @param ComposerRepositoryTransformer $transformer Composer repository transformer.
     * @param ReleaseManager $release_manager Release manager.
     * @param int $minimum_modified_time Optional. Earliest Last-Modified time to report,
     *                                                             such as when SatisPress itself was last updated.
     */
    public function __construct(
        protected PackageRepository $repository,
        protected ComposerRepositoryTransformer $transformer,
        protected ReleaseManager $release_manager,
        protected int $minimum_modified_time = 0
    ) {
    }

    /**
     * Retrieve the Composer v2 metadata URL template.
     *
     * Composer replaces the %package% placeholder with a package name (and
     * appends "~dev" when it looks for dev versions).
     *
     * @since 4.0.1
     *
     * @return string
     */
    public static function get_url_template(): string
    {
        $permalink = get_option('permalink_structure');

        if (empty($permalink)) {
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

    /**
     * Handle a request for a package's metadata.
     *
     * @since 4.0.0
     *
     * @param Request $request HTTP request instance.
     * @throws HttpException For invalid or unknown packages.
     * @return Response
     */
    public function handle(Request $request): Response
    {
        if (!current_user_can(Capabilities::VIEW_PACKAGES)) {
            throw HttpException::forForbiddenResource();
        }

        $name = strtolower((string)$request['package']);

        // SatisPress doesn't serve dev versions. A 404 tells Composer there
        // aren't any without building the repository.
        if ($name === '' || str_ends_with($name, self::DEV_SUFFIX)) {
            throw HttpException::forUnknownPackage($name);
        }

        $package = $this->find_package($name);
        if ($package === null) {
            throw HttpException::forUnknownPackage($name);
        }

        // Transform first; it archives the installed release if needed.
        $versions = $this->transformer->transform_package($package);
        if (empty($versions)) {
            throw HttpException::forUnknownPackage($name);
        }

        $headers = [];
        $last_modified = $this->get_last_modified($package);

        if ($last_modified !== null) {
            $headers['Last-Modified'] = $last_modified->format(self::HTTP_DATE_FORMAT);

            if ($this->is_not_modified($request, $last_modified)) {
                return new Response(new NullBody(), HTTP::NOT_MODIFIED, $headers);
            }
        }

        $headers['Content-Type'] = 'application/json; charset=' . get_option('blog_charset');

        // Versions are sorted newest first, so each one only lists what
        // changed from the previous one.
        return new Response(
            new JsonBody(
                [
                    'packages' => [ $name => MetadataMinifier::minify($versions) ],
                    'minified' => self::MINIFIED_FORMAT,
                ]
            ),
            HTTP::OK,
            $headers
        );
    }

    /**
     * Find a package by its Composer package name.
     *
     * @since 4.0.0
     *
     * @param string $name Lowercase Composer package name.
     * @return Package|null
     */
    protected function find_package(string $name): ?Package
    {
        foreach ($this->repository->all() as $package) {
            if ($package->has_releases() && $this->transformer->get_package_name($package) === $name) {
                // A package the user can't view is reported as unknown, so its
                // existence isn't revealed and a cached copy isn't confirmed.
                return current_user_can(Capabilities::VIEW_PACKAGE, $package) ? $package : null;
            }
        }

        return null;
    }

    /**
     * Retrieve the time a package's metadata last changed.
     *
     * @since 4.0.0
     *
     * @param Package $package Package instance.
     * @return DateTimeImmutable|null
     */
    protected function get_last_modified(Package $package): ?DateTimeImmutable
    {
        $last_modified = $this->release_manager->last_modified($package);

        if ($last_modified === null) {
            return null;
        }

        if ($last_modified->getTimestamp() < $this->minimum_modified_time) {
            return new DateTimeImmutable('@' . $this->minimum_modified_time);
        }

        return $last_modified;
    }

    /**
     * Whether the client's cached copy is still current.
     *
     * @since 4.0.0
     *
     * @param Request $request HTTP request instance.
     * @param DateTimeImmutable $last_modified Time the metadata last changed.
     * @return bool
     */
    protected function is_not_modified(Request $request, DateTimeImmutable $last_modified): bool
    {
        $header = $request->get_header('if_modified_since');
        if (empty($header)) {
            return false;
        }

        $since = strtotime((string)$header);

        return $since !== false && $since >= $last_modified->getTimestamp();
    }
}
