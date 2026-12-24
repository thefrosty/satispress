<?php
/**
 * Plugin deactivation routines.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function delete_option;
use function delete_transient;
use function register_deactivation_hook;

/**
 * Class to deactivate the plugin.
 *
 * @since 0.3.0
 */
class Deactivation extends AbstractHookProvider
{
    /**
     * Register hooks.
     *
     * @since 0.3.0
     */
    public function addHooks(): void
    {
        register_deactivation_hook($this->getPlugin()->getFile(), [$this, 'deactivate']);
    }

    /**
     * Deactivation routine.
     *
     * Deleting the rewrite rules option should force WordPress to regenerate
     * them next time they're needed.
     *
     * @since 0.3.0
     */
    public function deactivate(): void
    {
        delete_option('rewrite_rules');
        delete_option('satispress_flush_rewrite_rules');
        delete_transient(RewriteRules::MISSING_RULES_TRANSIENT);
    }
}
