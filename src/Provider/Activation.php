<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function register_activation_hook;
use function update_option;

/**
 * Prepares the site when SatisPress is activated.
 * @package TheFrosty\SatisPress\Provider
 */
class Activation extends AbstractHookProvider
{
    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        register_activation_hook($this->getPlugin()->getFile(), $this->activate(...));
    }

    /**
     * Have the rewrite rules flushed on the next request, when SatisPress' rules are registered.
     */
    public function activate(): void
    {
        update_option(RewriteRules::FLUSH_OPTION_NAME, RewriteRules::FLUSH_YES);
    }
}
