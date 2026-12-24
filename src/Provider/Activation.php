<?php
/**
 * Plugin activation routines.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function register_activation_hook;
use function update_option;

/**
 * Class to activate the plugin.
 *
 * @since 0.3.0
 */
class Activation extends AbstractHookProvider
{
    /**
     * Register hooks.
     *
     * @since 0.3.0
     */
    public function addHooks(): void
    {
        register_activation_hook($this->getPlugin()->getFile(), [$this, 'activate']);
    }

    /**
     * Activate the plugin.
     *
     * - Sets a flag to flush rewrite rules after plugin rewrite rules have been
     *   registered.
     * - Registers capabilities for the admin role.
     *
     * @see \TheFrosty\SatisPress\Provider\RewriteRules::maybeFlushRewriteRules()
     *
     * @since 0.3.0
     */
    public function activate(): void
    {
        update_option('satispress_flush_rewrite_rules', 'yes');
    }
}
