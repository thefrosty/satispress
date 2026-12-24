<?php
/**
 * Composer packages.json endpoint.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Route;

use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\SatisPress\HTTP\ResponseBody\JsonBody;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Transformer\PackageRepositoryTransformer;
use WP_Http as HTTP;
use function current_user_can;
use function get_option;

/**
 * Class for rendering packages.json for Composer.
 *
 * Serves the Composer v2 root index. Package versions are served by the
 * metadata route.
 *
 * @since 0.3.0
 */
class Composer implements Route
{
    /**
     * Package repository.
     *
     * @var PackageRepository
     */
    protected PackageRepository $repository;

    /**
     * Repository transformer.
     *
     * @var PackageRepositoryTransformer
     */
    protected PackageRepositoryTransformer $transformer;

    /**
     * Constructor.
     *
     * @since 0.3.0
     *
     * @param PackageRepository $repository Package repository.
     * @param PackageRepositoryTransformer $transformer Package repository transformer.
     */
    public function __construct(PackageRepository $repository, PackageRepositoryTransformer $transformer)
    {
        $this->repository = $repository;
        $this->transformer = $transformer;
    }

    /**
     * Handle a request to the packages.json endpoint.
     *
     * @since 0.3.0
     *
     * @param Request $request HTTP request instance.
     * @throws HttpException If the user doesn't have permission to view packages.
     * @return Response
     */
    public function handle(Request $request): Response
    {
        if (!current_user_can(Capabilities::VIEW_PACKAGES)) {
            throw HttpException::forForbiddenResource();
        }

        // Only list the packages this user may view, so integrations can
        // limit a user to some packages with the view_package capability.
        $repository = $this->repository->with_filter(
            static fn(Package $package): bool => current_user_can(Capabilities::VIEW_PACKAGE, $package)
        );

        return new Response(
            new JsonBody($this->transformer->transform($repository)),
            HTTP::OK,
            ['Content-Type' => 'application/json; charset=' . get_option('blog_charset')]
        );
    }
}
