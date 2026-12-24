<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Screen;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function array_reduce;
use function sprintf;
use function wp_add_inline_script;
use function wp_json_encode;

/**
 * Base class for SatisPress' admin screens.
 * @package TheFrosty\SatisPress\Screen
 */
abstract class AbstractScreen extends AbstractHookProvider
{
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
