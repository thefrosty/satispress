<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\REST;

use Override;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Repository\PackageRepository;
use WP_Error;
use WP_REST_Response;
use WP_REST_Server;
use function __;
use function current_user_can;
use function register_rest_route;

// WP_REST_Controller names these methods.
// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

/**
 * REST API route that lists the installed plugins or themes.
 * @package TheFrosty\SatisPress\REST
 */
class InstalledPackagesController extends AbstractPackagesController
{
    /**
     * InstalledPackagesController constructor.
     * @param string $namespace REST API namespace.
     * @param string $rest_base Base of the routes.
     * @param PackageRepository $repository Installed plugins or themes.
     */
    public function __construct(string $namespace, string $rest_base, private readonly PackageRepository $repository)
    {
        parent::__construct($namespace, $rest_base);
    }

    /**
     * Register the route.
     */
    #[Override]
    public function register_routes(): void
    {
        register_rest_route($this->namespace, "/{$this->rest_base}", [
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'get_items'],
                'permission_callback' => [$this, 'get_items_permissions_check'],
                'show_in_index' => false,
                'args' => $this->get_collection_params(),
            ],
            'schema' => [$this, 'get_public_item_schema'],
        ]);
    }

    /**
     * Check whether the current user can list installed packages.
     * @param \WP_REST_Request $request Request.
     * @return bool|WP_Error
     */
    #[Override]
    public function get_items_permissions_check($request): bool|WP_Error
    {
        return current_user_can(Capabilities::MANAGE_OPTIONS) ? true : $this->createPermissionError(
            'rest_cannot_read',
            __('Sorry, you are not allowed to view installed packages.', 'satispress')
        );
    }

    /**
     * List the installed packages.
     * @param \WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    #[Override]
    public function get_items($request): WP_REST_Response
    {
        return $this->createCollectionResponse($this->repository->all(), $request);
    }
}
