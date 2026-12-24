<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Route;

use Override;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Transformer\PackageRepositoryTransformer;
use function add_query_arg;
use function current_user_can;
use function get_option;
use function home_url;
use function network_home_url;

/**
 * Serves `packages.json`, which tells Composer the available packages and where to find their metadata.
 * @package TheFrosty\SatisPress\Route
 */
final readonly class Composer implements Route
{
    /**
     * Composer constructor.
     * @param PackageRepository $repository Managed packages.
     * @param PackageRepositoryTransformer $transformer Turns the packages into Composer's format.
     */
    public function __construct(
        private PackageRepository $repository,
        private PackageRepositoryTransformer $transformer
    ) {
    }

    /**
     * Get the URL of the repository, as used in a project's `composer.json`.
     * @return string
     */
    public static function getRepositoryUrl(): string
    {
        return empty(get_option('permalink_structure')) ? self::getUrl() : network_home_url('/satispress/');
    }

    /**
     * Get the URL of `packages.json`.
     * @return string
     */
    public static function getUrl(): string
    {
        return empty(get_option('permalink_structure')) ?
            add_query_arg('satispress_route', 'composer', home_url('/')) :
            network_home_url('/satispress/packages.json');
    }

    #[Override]
    public function handle(Request $request): Response
    {
        if (!current_user_can(Capabilities::VIEW_PACKAGES)) {
            throw HttpException::forForbiddenResource();
        }

        // Only list the packages this user can view, so integrations can limit a user to some packages.
        $repository = $this->repository->withFilter(
            static fn(Package $package): bool => current_user_can(Capabilities::VIEW_PACKAGE, $package)
        );

        return Response::forJson($this->transformer->transform($repository));
    }
}
