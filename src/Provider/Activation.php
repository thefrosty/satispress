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

use Cedaro\WP\Plugin\AbstractHookProvider;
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
    public function register_hooks(): void
    {
        register_activation_hook($this->plugin->get_file(), [$this, 'activate']);
    }

    /**
     * Activate the plugin.
     *
     * - Sets a flag to flush rewrite rules after plugin rewrite rules have been
     *   registered.
     * - Registers capabilities for the admin role.
     *
     * @see \TheFrosty\SatisPress\Provider\RewriteRules::maybe_flush_rewrite_rules()
     *
     * @since 0.3.0
     */
    public function activate(): void
    {
        update_option('satispress_flush_rewrite_rules', 'yes');
    }
}
