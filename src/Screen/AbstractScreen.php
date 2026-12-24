<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Screen;

use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Provider\AdminAssets;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function array_reduce;
use function sprintf;
use function wp_add_inline_script;
use function wp_enqueue_script;
use function wp_enqueue_script_module;
use function wp_json_encode;

/**
 * Base class for SatisPress' admin screens.
 * @package TheFrosty\SatisPress\Screen
 */
abstract class AbstractScreen extends AbstractHookProvider
{
    /**
     * Enqueue the API key manager.
     * @param int $user_id ID of the user whose API keys are shown first.
     * @param bool $can_select_user Whether to let the user choose whose API keys to manage.
     */
    protected function enqueueApiKeyManager(int $user_id, bool $can_select_user): void
    {
        wp_enqueue_script(AdminAssets::ACCESS_PACKAGES);
        wp_enqueue_script_module(AdminAssets::ACCESS_MODULE);

        $this->addFilter(
            'script_module_data_' . AdminAssets::ACCESS_MODULE,
            static fn(): array => [
                'canSelectUser' => $can_select_user,
                'capability' => Capabilities::DOWNLOAD_PACKAGES,
                'editedUserId' => $user_id,
            ]
        );
    }

    /**
     * Include REST API responses in the page, so its scripts don't have to request them.
     * @param string[] $paths REST API paths.
     */
    protected function preloadRestData(array $paths): void
    {
        wp_add_inline_script(
            'wp-api-fetch',
            sprintf(
                'wp.apiFetch.use( wp.apiFetch.createPreloadingMiddleware( %s ) );',
                wp_json_encode(array_reduce($paths, 'rest_preload_api_request', []))
            )
        );
    }
}
