<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use TheFrosty\WpUtilities\Api\TransientsTrait;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use WP_Rewrite;
use function add_rewrite_rule;
use function flush_rewrite_rules;
use function get_option;
use function is_array;
use function is_network_admin;
use function time;
use function update_option;
use const HOUR_IN_SECONDS;

/**
 * Sends SatisPress' URLs to its routes.
 * @package TheFrosty\SatisPress\Provider
 */
class RewriteRules extends AbstractHookProvider
{

    use TransientsTrait;

    /**
     * Matches the URLs of the archives.
     */
    final public const string DOWNLOAD_RULE = 'satispress/([^/]+)(/([^/]+))?$';

    /**
     * Value of the flag when there's nothing to flush.
     */
    final public const string FLUSH_NO = 'no';

    /**
     * Option with the flag to flush the rules.
     */
    final public const string FLUSH_OPTION_NAME = 'satispress_flush_rewrite_rules';

    /**
     * Value of the flag that flushes the rules.
     */
    final public const string FLUSH_YES = 'yes';

    /**
     * Matches the URLs of the packages' metadata.
     */
    final public const string METADATA_RULE = 'satispress/p2/([^/]+/[^/]+)\.json$';

    /**
     * Transient that's set after a flush because rules were missing.
     */
    final public const string MISSING_RULES_TRANSIENT = 'satispress_rewrite_rules_checked';

    /**
     * Matches the URL of packages.json.
     */
    final public const string PACKAGES_RULE = 'satispress/packages.json$';

    /**
     * Query variable with the route's parameters.
     */
    public const string QUERY_VAR_PARAMS = 'satispress_params';

    /**
     * Query variable with the name of the route.
     */
    public const string QUERY_VAR_ROUTE = 'satispress_route';

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addFilter('query_vars', [$this, 'registerQueryVars']);
        $this->addAction('init', [$this, 'registerRewriteRules']);
        $this->addAction('generate_rewrite_rules', [$this, 'registerExternalRewriteRules']);
        $this->addAction('wp_loaded', [$this, 'maybeFlushRewriteRules']);
    }

    /**
     * Register the rewrite rules.
     */
    public function registerRewriteRules(): void
    {
        add_rewrite_rule(self::PACKAGES_RULE, 'index.php?satispress_route=composer', 'top');

        // This has to come before the download rule. It matches "~dev" requests too, which get a 404 response.
        add_rewrite_rule(
            self::METADATA_RULE,
            'index.php?satispress_route=metadata&satispress_params[package]=$matches[1]',
            'top'
        );

        // There's no file extension, because some servers don't send URLs that have one to WordPress.
        add_rewrite_rule(
            self::DOWNLOAD_RULE,
            'index.php?satispress_route=download&satispress_params[slug]=$matches[1]&satispress_params[version]=$matches[3]',
            'top'
        );
    }

    /**
     * Flush the rewrite rules after SatisPress is activated or updated, or when its rules are missing.
     */
    public function maybeFlushRewriteRules(): void
    {
        if (is_network_admin()) {
            return;
        }

        if (get_option(self::FLUSH_OPTION_NAME) === self::FLUSH_NO && !$this->shouldRestoreMissingRules()) {
            return;
        }

        update_option(self::FLUSH_OPTION_NAME, self::FLUSH_NO);
        flush_rewrite_rules();
    }

    /**
     * Register the query variables.
     * @param mixed $vars Query variables.
     * @return mixed
     */
    protected function registerQueryVars(mixed $vars): mixed
    {
        if (!is_array($vars)) {
            return $vars;
        }

        return [...$vars, self::QUERY_VAR_PARAMS, self::QUERY_VAR_ROUTE];
    }

    /**
     * Add rules to Apache's `.htaccess` file, for servers that don't send URLs ending in `.json` to WordPress.
     * @param WP_Rewrite $wp_rewrite WordPress' rewrite rules.
     */
    protected function registerExternalRewriteRules(WP_Rewrite $wp_rewrite): void
    {
        $wp_rewrite->add_external_rule(self::PACKAGES_RULE, 'index.php?satispress_route=composer');
        $wp_rewrite->add_external_rule(
            self::METADATA_RULE,
            'index.php?satispress_route=metadata&satispress_params[package]=$1'
        );
    }

    /**
     * Whether SatisPress' rules are missing from the saved rewrite rules, checked at most once an hour. Otherwise a
     * plugin that removes the rules would cause a flush on every request.
     * @return bool
     */
    private function shouldRestoreMissingRules(): bool
    {
        $rules = get_option('rewrite_rules');

        // There are no rules with plain permalinks, and WordPress generates them itself when they're empty.
        if (empty($rules) || !is_array($rules) || isset($rules[self::METADATA_RULE])) {
            return false;
        }

        if ($this->getTransient(self::MISSING_RULES_TRANSIENT) !== false) {
            return false;
        }

        $this->setTransient(self::MISSING_RULES_TRANSIENT, time(), HOUR_IN_SECONDS);

        return true;
    }
}
