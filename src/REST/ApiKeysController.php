<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\REST;

use Override;
use TheFrosty\SatisPress\Authentication\ApiKey\ApiKey;
use TheFrosty\SatisPress\Authentication\ApiKey\ApiKeyRepository;
use TheFrosty\SatisPress\Authentication\ApiKey\Factory;
use TheFrosty\SatisPress\Capabilities;
use WP_Error;
use WP_Http;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use WP_User;
use function __;
use function array_map;
use function current_user_can;
use function get_current_user_id;
use function get_user_by;
use function register_rest_route;
use function rest_authorization_required_code;
use function rest_ensure_response;
use function trim;

// WP_REST_Controller names these methods.
// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

/**
 * REST API routes for users' API keys.
 *
 * Only the response that creates or replaces a key has the key itself. The others have an ID and its last four
 * characters.
 * @package TheFrosty\SatisPress\REST
 */
class ApiKeysController extends WP_REST_Controller
{
    /**
     * ApiKeysController constructor.
     * @param string $namespace REST API namespace.
     * @param string $rest_base Base of the routes.
     * @param Factory $factory Creates API keys.
     * @param ApiKeyRepository $repository API key repository.
     */
    public function __construct(
        string $namespace,
        string $rest_base,
        private readonly Factory $factory,
        private readonly ApiKeyRepository $repository
    ) {
        $this->namespace = $namespace;
        $this->rest_base = $rest_base;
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
                'show_in_index' => false,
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

        $item_route = "/{$this->rest_base}/(?P<id>" . ApiKey::ID_PATTERN . ')';
        $item_args = [
            'id' => [
                'description' => __('The API key ID.', 'satispress'),
                'type' => 'string',
                'pattern' => '^' . ApiKey::ID_PATTERN . '$',
                'required' => true,
            ],
            'user' => [
                'description' => __('The ID of the user the API key belongs to.', 'satispress'),
                'type' => 'integer',
                'required' => true,
            ],
        ];

        register_rest_route($this->namespace, $item_route, [
            [
                'methods' => WP_REST_Server::DELETABLE,
                'callback' => [$this, 'delete_item'],
                'permission_callback' => [$this, 'delete_item_permissions_check'],
                'show_in_index' => false,
            ],
            'args' => $item_args,
            'schema' => [$this, 'get_public_item_schema'],
        ]);

        register_rest_route($this->namespace, $item_route . '/replace', [
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [$this, 'replaceItem'],
                'permission_callback' => [$this, 'checkReplacePermission'],
                'show_in_index' => false,
            ],
            'args' => $item_args,
            'schema' => [$this, 'get_public_item_schema'],
        ]);
    }

    /**
     * Check whether the current user can list API keys.
     * @param WP_REST_Request $request Request.
     * @return bool|WP_Error
     */
    #[Override]
    public function get_items_permissions_check($request): bool|WP_Error
    {
        return $this->checkPermission(
            $request,
            'rest_cannot_read',
            __('Sorry, you are not allowed to view API keys for this user.', 'satispress')
        );
    }

    /**
     * List a user's API keys.
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    #[Override]
    public function get_items($request): WP_REST_Response
    {
        $api_keys = $this->repository->findForUser($this->getUser($request));

        return rest_ensure_response(
            array_map(
                fn(ApiKey $api_key): array => $this->prepare_response_for_collection(
                    $this->prepare_item_for_response($api_key, $request)
                ),
                $api_keys
            )
        );
    }

    /**
     * Check whether the current user can create an API key.
     * @param WP_REST_Request $request Request.
     * @return bool|WP_Error
     */
    #[Override]
    public function create_item_permissions_check($request): bool|WP_Error
    {
        return $this->checkPermission(
            $request,
            'rest_cannot_create',
            __('Sorry, you are not allowed to create API keys for this user.', 'satispress')
        );
    }

    /**
     * Create an API key.
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response|WP_Error
     */
    #[Override]
    public function create_item($request): WP_REST_Response|WP_Error
    {
        $name = trim((string)$request['name']);

        if ($name === '') {
            return new WP_Error(
                'rest_missing_name',
                __('Give the API key a name.', 'satispress'),
                ['status' => WP_Http::BAD_REQUEST]
            );
        }

        $api_key = $this->repository->save(
            $this->factory->create($this->getUser($request), [
                ApiKey::DATA_NAME => $name,
                ApiKey::DATA_CREATED_BY => get_current_user_id(),
            ])
        );

        return $this->createCreatedResponse($api_key, $request);
    }

    /**
     * Check whether the current user can delete an API key.
     * @param WP_REST_Request $request Request.
     * @return bool|WP_Error
     */
    #[Override]
    public function delete_item_permissions_check($request): bool|WP_Error
    {
        return $this->checkPermission(
            $request,
            'rest_cannot_delete',
            __('Sorry, you are not allowed to delete API keys for this user.', 'satispress')
        );
    }

    /**
     * Delete an API key.
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response|WP_Error
     */
    #[Override]
    public function delete_item($request): WP_REST_Response|WP_Error
    {
        $api_key = $this->repository->findForUserById($this->getUser($request), $request['id']);

        if ($api_key === null) {
            return $this->createNotFoundError();
        }

        $this->repository->revoke($api_key);
        $request->set_param('context', 'edit');

        return new WP_REST_Response([
            'deleted' => true,
            'previous' => $this->prepare_item_for_response($api_key, $request)->get_data(),
        ]);
    }

    /**
     * Check whether the current user can replace an API key.
     * @param WP_REST_Request $request Request.
     * @return bool|WP_Error
     */
    public function checkReplacePermission(WP_REST_Request $request): bool|WP_Error
    {
        return $this->checkPermission(
            $request,
            'rest_cannot_edit',
            __('Sorry, you are not allowed to replace API keys for this user.', 'satispress')
        );
    }

    /**
     * Replace an API key with a new one that has the same name.
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response|WP_Error
     */
    public function replaceItem(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $user = $this->getUser($request);
        $api_key = $this->repository->findForUserById($user, $request['id']);
        $replacement = $api_key === null ? null : $this->repository->replace(
            $api_key,
            $this->factory->create($user, [
                ApiKey::DATA_NAME => $api_key->getName(),
                ApiKey::DATA_CREATED_BY => get_current_user_id(),
            ])
        );

        return $replacement === null
            ? $this->createNotFoundError()
            : $this->createCreatedResponse($replacement, $request);
    }

    /**
     * Prepare an API key for a response.
     * @param ApiKey $item API key.
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    #[Override]
    public function prepare_item_for_response($item, $request): WP_REST_Response
    {
        return new WP_REST_Response(
            $this->filter_response_by_context($item->toArray(), $request['context'] ?? 'view')
        );
    }

    /**
     * Get the parameters for listing API keys.
     * @return array
     */
    #[Override]
    public function get_collection_params(): array
    {
        return [
            'context' => $this->get_context_param(['default' => 'view']),
            'user' => [
                'description' => __('The ID of the user the API keys belong to.', 'satispress'),
                'type' => 'integer',
                'required' => true,
            ],
        ];
    }

    /**
     * Get the schema of an API key.
     * @return array
     */
    #[Override]
    public function get_item_schema(): array
    {
        return [
            '$schema' => 'http://json-schema.org/draft-04/schema#',
            'title' => 'apikey',
            'type' => 'object',
            'properties' => [
                'created' => [
                    'description' => __('The date the API key was created.', 'satispress'),
                    'type' => 'string',
                    'context' => ['view', 'edit'],
                    'readonly' => true,
                ],
                'id' => [
                    'description' => __('The API key ID.', 'satispress'),
                    'type' => 'string',
                    'context' => ['view', 'edit', 'embed'],
                    'readonly' => true,
                ],
                'last_four' => [
                    'description' => __('The last four characters of the API key.', 'satispress'),
                    'type' => 'string',
                    'context' => ['view', 'edit', 'embed'],
                    'readonly' => true,
                ],
                'last_used' => [
                    'description' => __('The date the API key was last used.', 'satispress'),
                    'type' => 'string',
                    'context' => ['view', 'edit'],
                    'readonly' => true,
                ],
                'name' => [
                    'description' => __('A name that describes what uses the API key.', 'satispress'),
                    'type' => 'string',
                    'context' => ['view', 'edit', 'embed'],
                    'required' => true,
                    'arg_options' => [
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                ],
                'token' => [
                    'description' => __('The API key. Only the response that creates it has this.', 'satispress'),
                    'type' => 'string',
                    'context' => ['edit'],
                    'readonly' => true,
                ],
                'user' => [
                    'description' => __('The ID of the user the API key belongs to.', 'satispress'),
                    'type' => 'integer',
                    'context' => ['view', 'edit', 'embed'],
                    'required' => true,
                ],
                'user_login' => [
                    'description' => __('The username of the user the API key belongs to.', 'satispress'),
                    'type' => 'string',
                    'context' => ['view', 'edit'],
                    'readonly' => true,
                ],
            ],
        ];
    }

    /**
     * Check whether the current user can manage the API keys of the requested user.
     * @param WP_REST_Request $request Request.
     * @param string $code Error code.
     * @param string $message Error message.
     * @return bool|WP_Error
     */
    private function checkPermission(WP_REST_Request $request, string $code, string $message): bool|WP_Error
    {
        $forbidden = new WP_Error($code, $message, ['status' => rest_authorization_required_code()]);

        // Check this first, so the response doesn't tell other users which users exist.
        if (!current_user_can(Capabilities::MANAGE_OPTIONS)) {
            return $forbidden;
        }

        $user = $this->getUser($request);

        if ($user === null) {
            return new WP_Error(
                'rest_user_invalid_id',
                __('Invalid user ID.', 'satispress'),
                ['status' => WP_Http::NOT_FOUND]
            );
        }

        return current_user_can('edit_user', $user->ID) ? true : $forbidden;
    }

    /**
     * Create the response for a new API key, which is the only one that has the key itself.
     * @param ApiKey $api_key API key.
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    private function createCreatedResponse(ApiKey $api_key, WP_REST_Request $request): WP_REST_Response
    {
        $request->set_param('context', 'edit');
        $response = $this->prepare_item_for_response($api_key, $request);
        $response->set_status(WP_Http::CREATED);

        return $response;
    }

    /**
     * Create the error for an API key that doesn't exist.
     * @return WP_Error
     */
    private function createNotFoundError(): WP_Error
    {
        return new WP_Error(
            'rest_resource_invalid_id',
            __('Invalid API key ID.', 'satispress'),
            ['status' => WP_Http::NOT_FOUND]
        );
    }

    /**
     * Get the user a request is about.
     * @param WP_REST_Request $request Request.
     * @return WP_User|null
     */
    private function getUser(WP_REST_Request $request): ?WP_User
    {
        return get_user_by('id', (int)$request['user']) ?: null;
    }
}
