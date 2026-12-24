<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\REST;

use Override;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\Repository\Allowlist;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Transformer\PackageTransformer;
use WP_Error;
use WP_Http;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use function __;
use function array_filter;
use function array_map;
use function array_values;
use function current_user_can;
use function in_array;
use function preg_replace;
use function register_rest_route;

// WP_REST_Controller names these methods.
// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

/**
 * REST API routes for the packages SatisPress serves.
 * @package TheFrosty\SatisPress\REST
 */
class PackagesController extends AbstractPackagesController
{
    /**
     * PackagesController constructor.
     * @param string $namespace REST API namespace.
     * @param string $rest_base Base of the routes.
     * @param PackageRepository $repository Managed packages.
     * @param PackageRepository $installed_packages Installed packages.
     * @param Allowlist $allowlist Managed plugins and themes.
     * @param PackageTransformer $composer_transformer Gets a package's Composer name and type.
     * @param PackageFactory $factory Package factory.
     */
    public function __construct(
        string $namespace,
        string $rest_base,
        private readonly PackageRepository $repository,
        private readonly PackageRepository $installed_packages,
        private readonly Allowlist $allowlist,
        private readonly PackageTransformer $composer_transformer,
        private readonly PackageFactory $factory
    ) {
        parent::__construct($namespace, $rest_base);
    }

    /**
     * Register the routes.
     */
    #[Override]
    public function register_routes(): void
    {
        register_rest_route($this->namespace, "/{$this->rest_base}", [
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'get_items'],
                'permission_callback' => [$this, 'get_items_permissions_check'],
                'args' => $this->get_collection_params(),
            ],
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [$this, 'create_item'],
                'permission_callback' => [$this, 'create_item_permissions_check'],
                'show_in_index' => false,
                'args' => $this->get_endpoint_args_for_item_schema(WP_REST_Server::CREATABLE),
            ],
            'schema' => [$this, 'get_public_item_schema'],
        ]);

        register_rest_route($this->namespace, "/{$this->rest_base}/(?P<slug>" . self::SLUG_PATTERN . ')', [
            [
                'methods' => WP_REST_Server::DELETABLE,
                'callback' => [$this, 'delete_item'],
                'permission_callback' => [$this, 'delete_item_permissions_check'],
                'show_in_index' => false,
            ],
            'args' => [
                'slug' => [
                    'description' => __('The package slug.', 'satispress'),
                    'type' => 'string',
                    'pattern' => '^' . self::SLUG_PATTERN . '$',
                ],
                'type' => [
                    'description' => __('Type of package.', 'satispress'),
                    'type' => 'string',
                    'enum' => [Package::TYPE_PLUGIN, Package::TYPE_THEME],
                    'required' => true,
                ],
            ],
            'schema' => [$this, 'get_public_item_schema'],
        ]);
    }

    /**
     * Check whether the current user can list packages.
     * @param WP_REST_Request $request Request.
     * @return bool|WP_Error
     */
    #[Override]
    public function get_items_permissions_check($request): bool|WP_Error
    {
        return current_user_can(Capabilities::VIEW_PACKAGES) ? true : $this->createPermissionError(
            'rest_cannot_read',
            __('Sorry, you are not allowed to view packages.', 'satispress')
        );
    }

    /**
     * List the managed packages.
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    #[Override]
    public function get_items($request): WP_REST_Response
    {
        $packages = $this->repository
            ->withFilter(static fn(Package $package): bool => in_array($package->getType(), $request['type'], true))
            ->all();

        return $this->createCollectionResponse($packages, $request);
    }

    /**
     * Check whether the current user can add a package.
     * @param WP_REST_Request $request Request.
     * @return bool|WP_Error
     */
    #[Override]
    public function create_item_permissions_check($request): bool|WP_Error
    {
        return current_user_can(Capabilities::MANAGE_OPTIONS) ? true : $this->createPermissionError(
            'rest_cannot_create',
            __('Sorry, you are not allowed to add packages to the repository.', 'satispress')
        );
    }

    /**
     * Add an installed plugin or theme to the managed packages.
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response|WP_Error
     */
    #[Override]
    public function create_item($request): WP_REST_Response|WP_Error
    {
        $package = $this->getPackage($this->installed_packages, $request);

        if ($package === null) {
            return $this->createInvalidPackageError();
        }

        // PackageArchiver archives the releases when the package is added.
        $this->allowlist->add($package);

        $managed_package = $this->factory
            ->create($package->getType())
            ->withPackage($package)
            ->addCachedReleases()
            ->build();

        $request->set_param('context', 'edit');
        $response = $this->prepare_item_for_response($managed_package, $request);
        $response->set_status(WP_Http::CREATED);

        return $response;
    }

    /**
     * Check whether the current user can remove a package.
     * @param WP_REST_Request $request Request.
     * @return bool|WP_Error
     */
    #[Override]
    public function delete_item_permissions_check($request): bool|WP_Error
    {
        return current_user_can(Capabilities::MANAGE_OPTIONS) ? true : $this->createPermissionError(
            'rest_cannot_delete',
            __('Sorry, you are not allowed to delete this package.', 'satispress')
        );
    }

    /**
     * Remove a plugin or theme from the managed packages. Its archives stay.
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response|WP_Error
     */
    #[Override]
    public function delete_item($request): WP_REST_Response|WP_Error
    {
        $package = $this->getPackage($this->repository, $request);

        if ($package === null) {
            return $this->createInvalidPackageError();
        }

        $request->set_param('context', 'edit');
        $previous = $this->prepare_item_for_response($package, $request)->get_data();
        $this->allowlist->remove($package);

        return new WP_REST_Response(['deleted' => true, 'previous' => $previous]);
    }

    /**
     * Get the parameters for listing packages.
     * @return array
     */
    #[Override]
    public function get_collection_params(): array
    {
        return parent::get_collection_params() + [
            'type' => [
                'description' => __('Limit results to packages of one or more types.', 'satispress'),
                'type' => 'array',
                'items' => ['type' => 'string'],
                'default' => [Package::TYPE_PLUGIN, Package::TYPE_THEME],
                'sanitize_callback' => 'wp_parse_slug_list',
            ],
        ];
    }

    #[Override]
    protected function getPackageData(Package $package): array
    {
        $composer_package = $this->composer_transformer->transform($package);

        return [
            // Plugins that aren't installed have no plugin file.
            'id' => $package instanceof Plugin && $package->isInstalled()
                ? preg_replace('/\.php$/', '', $package->getBasename())
                : $package->getSlug(),
            ...parent::getPackageData($package),
            'composer' => [
                'name' => $composer_package->getName(),
                'type' => $composer_package->getType(),
            ],
            'releases' => $this->getReleases($package),
        ];
    }

    #[Override]
    protected function getProperties(): array
    {
        return parent::getProperties() + [
            'composer' => [
                'description' => __('Package data formatted for Composer.', 'satispress'),
                'type' => 'object',
                'context' => ['view', 'edit'],
                'readonly' => true,
                'properties' => [
                    'name' => [
                        'description' => __('Composer package name.', 'satispress'),
                        'type' => 'string',
                        'context' => ['view', 'edit'],
                        'readonly' => true,
                    ],
                    'type' => [
                        'description' => __('Composer package type.', 'satispress'),
                        'type' => 'string',
                        'context' => ['view', 'edit'],
                        'readonly' => true,
                    ],
                ],
            ],
            'id' => [
                'description' => __('The plugin file without its extension, or the theme slug.', 'satispress'),
                'type' => 'string',
                'context' => ['view', 'edit', 'embed'],
                'readonly' => true,
            ],
            'releases' => [
                'description' => __('A list of package releases.', 'satispress'),
                'type' => 'array',
                'context' => ['view', 'edit'],
                'readonly' => true,
                'items' => [
                    'type' => 'object',
                    'readonly' => true,
                    'properties' => [
                        'url' => [
                            'description' => __('A URL to download the release.', 'satispress'),
                            'type' => 'string',
                            'format' => 'uri',
                            'readonly' => true,
                        ],
                        'version' => [
                            'description' => __('The release version.', 'satispress'),
                            'type' => 'string',
                            'readonly' => true,
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Get the releases the current user can see.
     * @param Package $package Package.
     * @return array<array<string, string>>
     */
    private function getReleases(Package $package): array
    {
        $releases = array_filter(
            $package->getReleases(),
            static fn(Release $release): bool => current_user_can(Capabilities::VIEW_PACKAGE, $package, $release)
        );

        return array_values(
            array_map(
                static fn(Release $release): array => [
                    'url' => $release->getDownloadUrl(),
                    'version' => $release->getVersion(),
                ],
                $releases
            )
        );
    }

    /**
     * Get the plugin or theme a request is about.
     * @param PackageRepository $repository Repository to look in.
     * @param WP_REST_Request $request Request.
     * @return Package|null
     */
    private function getPackage(PackageRepository $repository, WP_REST_Request $request): ?Package
    {
        $package = $repository->firstWhere(['slug' => $request['slug'], 'type' => $request['type']]);

        // Other plugins can add packages to the repository that aren't on the allowlist.
        return $package !== null && $this->allowlist->supports($package) ? $package : null;
    }

    /**
     * Create the error for a package that isn't there.
     * @return WP_Error
     */
    private function createInvalidPackageError(): WP_Error
    {
        return new WP_Error(
            'rest_resource_invalid_id',
            __('Invalid package.', 'satispress'),
            ['status' => WP_Http::BAD_REQUEST]
        );
    }
}
