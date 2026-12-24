<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\REST;

use Override;
use TheFrosty\SatisPress\Package;
use WP_Error;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use function __;
use function array_map;
use function rest_authorization_required_code;
use function rest_ensure_response;
use function sanitize_url;

// WP_REST_Controller names these methods.
// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

/**
 * What the REST API routes for packages have in common.
 * @package TheFrosty\SatisPress\REST
 */
abstract class AbstractPackagesController extends WP_REST_Controller
{
    /**
     * Matches a package's slug, which is the name of its directory.
     */
    final public const string SLUG_PATTERN = '[^\/]+(?:\/[^\/]+)?';

    /**
     * AbstractPackagesController constructor.
     * @param string $namespace REST API namespace.
     * @param string $rest_base Base of the routes.
     */
    public function __construct(string $namespace, string $rest_base)
    {
        $this->namespace = $namespace;
        $this->rest_base = $rest_base;
    }

    /**
     * Prepare a package for a response.
     * @param Package $item Package.
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    #[Override]
    public function prepare_item_for_response($item, $request): WP_REST_Response
    {
        return new WP_REST_Response(
            $this->filter_response_by_context($this->getPackageData($item), $request['context'] ?? 'view')
        );
    }

    /**
     * Get the parameters for listing packages.
     * @return array
     */
    #[Override]
    public function get_collection_params(): array
    {
        return ['context' => $this->get_context_param(['default' => 'view'])];
    }

    /**
     * Get the schema of a package.
     * @return array
     */
    #[Override]
    public function get_item_schema(): array
    {
        return [
            '$schema' => 'http://json-schema.org/draft-04/schema#',
            'title' => 'package',
            'type' => 'object',
            'properties' => $this->getProperties(),
        ];
    }

    /**
     * Create a response with a list of packages.
     * @param Package[] $packages Packages.
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    protected function createCollectionResponse(array $packages, WP_REST_Request $request): WP_REST_Response
    {
        return rest_ensure_response(
            array_map(
                fn(Package $package): array => $this->prepare_response_for_collection(
                    $this->prepare_item_for_response($package, $request)
                ),
                $packages
            )
        );
    }

    /**
     * Create the error for users who don't have the capability.
     * @param string $code Error code.
     * @param string $message Error message.
     * @return WP_Error
     */
    protected function createPermissionError(string $code, string $message): WP_Error
    {
        return new WP_Error($code, $message, ['status' => rest_authorization_required_code()]);
    }

    /**
     * Get a package's details.
     * @param Package $package Package.
     * @return array<string, mixed>
     */
    protected function getPackageData(Package $package): array
    {
        return [
            'slug' => $package->getSlug(),
            'name' => $package->getName(),
            'description' => $package->getDescription(),
            'homepage' => $package->getHomepage(),
            'author' => $package->getAuthor(),
            'author_url' => sanitize_url($package->getAuthorUrl()),
            'type' => $package->getType(),
        ];
    }

    /**
     * Get the schema of the details.
     * @return array<string, array>
     */
    protected function getProperties(): array
    {
        return [
            'author' => [
                'description' => __('The name of the package author.', 'satispress'),
                'type' => 'string',
                'context' => ['view', 'edit'],
                'readonly' => true,
            ],
            'author_url' => [
                'description' => __('The package author URL.', 'satispress'),
                'type' => 'string',
                'format' => 'uri',
                'context' => ['view', 'edit'],
                'readonly' => true,
            ],
            'description' => [
                'description' => __('The package description.', 'satispress'),
                'type' => 'string',
                'context' => ['view', 'edit', 'embed'],
                'readonly' => true,
            ],
            'homepage' => [
                'description' => __('The package URL.', 'satispress'),
                'type' => 'string',
                'format' => 'uri',
                'context' => ['view', 'edit'],
                'readonly' => true,
            ],
            'name' => [
                'description' => __('The name of the package.', 'satispress'),
                'type' => 'string',
                'context' => ['view', 'edit', 'embed'],
                'readonly' => true,
            ],
            'slug' => [
                'description' => __('The package slug.', 'satispress'),
                'type' => 'string',
                'pattern' => '^' . self::SLUG_PATTERN . '$',
                'context' => ['view', 'edit', 'embed'],
                'required' => true,
            ],
            'type' => [
                'description' => __('Type of package.', 'satispress'),
                'type' => 'string',
                'enum' => [Package::TYPE_PLUGIN, Package::TYPE_THEME],
                'context' => ['view', 'edit', 'embed'],
                'required' => true,
            ],
        ];
    }
}
