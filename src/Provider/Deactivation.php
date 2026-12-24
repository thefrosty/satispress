<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function delete_option;
use function delete_transient;
use function register_deactivation_hook;

/**
 * Cleans up when SatisPress is deactivated.
 * @package TheFrosty\SatisPress\Provider
 */
class Deactivation extends AbstractHookProvider
{
    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        register_deactivation_hook($this->getPlugin()->getFile(), $this->deactivate(...));
    }

    /**
     * Delete the rewrite rules, so WordPress generates them again without SatisPress' rules.
     */
    public function deactivate(): void
    {
        delete_option('rewrite_rules');
        delete_option(RewriteRules::FLUSH_OPTION_NAME);
        delete_transient(RewriteRules::MISSING_RULES_TRANSIENT);
    }
}
