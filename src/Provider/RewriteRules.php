<?php
/**
 * Register rewrite rules.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use Cedaro\WP\Plugin\AbstractHookProvider;
use WP_Rewrite;
use function add_action;
use function add_filter;
use function add_rewrite_rule;
use function flush_rewrite_rules;
use function get_option;
use function get_transient;
use function is_array;
use function is_network_admin;
use function set_transient;
use function time;
use function update_option;
use const HOUR_IN_SECONDS;

/**
 * Class to register rewrite rules.
 *
 * @since 0.3.0
 */
class RewriteRules extends AbstractHookProvider
{
    /**
     * Rewrite rule regex for package downloads.
     */
    final public const string DOWNLOAD_RULE = 'satispress/([^/]+)(/([^/]+))?$';

    /**
     * Rewrite rule regex for the Composer v2 per-package metadata route.
     */
    final public const string METADATA_RULE = 'satispress/p2/([^/]+/[^/]+)\.json$';

    /**
     * Transient that throttles flushes when rules are found missing.
     */
    final public const string MISSING_RULES_TRANSIENT = 'satispress_rewrite_rules_checked';

    /**
     * Rewrite rule regex for packages.json.
     */
    final public const string PACKAGES_RULE = 'satispress/packages.json$';

    /**
     * Register hooks.
     *
     * @since 0.3.0
     */
    public function register_hooks(): void
    {
        add_filter('query_vars', [$this, 'register_query_vars']);
        add_action('init', [$this, 'register_rewrite_rules']);
        add_action('generate_rewrite_rules', [$this, 'register_external_rewrite_rules']);
        add_action('wp_loaded', [$this, 'maybe_flush_rewrite_rules']);
    }

    /**
     * Register query variables.
     *
     * @since 0.3.0
     *
     * @param array $vars List of query variables.
     * @return array
     */
    public function register_query_vars(array $vars): array
    {
        $vars[] = 'satispress_params';
        $vars[] = 'satispress_route';
        return $vars;
    }

    /**
     * Register rewrite rules.
     *
     * @since 0.3.0
     */
    public function register_rewrite_rules(): void
    {
        add_rewrite_rule(
            self::PACKAGES_RULE,
            'index.php?satispress_route=composer',
            'top'
        );

        // Composer v2 metadata for a single package. Must precede the download
        // rule. Captures "~dev" requests too so they can be answered with a 404.
        add_rewrite_rule(
            self::METADATA_RULE,
            'index.php?satispress_route=metadata&satispress_params[package]=$matches[1]',
            'top'
        );

        // Don't add a file extension. Some servers don't route file extensions
        // through WordPress' front controller.
        add_rewrite_rule(
            self::DOWNLOAD_RULE,
            'index.php?satispress_route=download&satispress_params[slug]=$matches[1]&satispress_params[version]=$matches[3]',
            'top'
        );
    }

    /**
     * Register external rewrite rules.
     *
     * This added to .htaccess on Apache servers to account for cases where
     * WordPress doesn't handle the .json file extension.
     *
     * @since 0.3.0
     *
     * @param WP_Rewrite $wp_rewrite WP rewrite API.
     */
    public function register_external_rewrite_rules(WP_Rewrite $wp_rewrite): void
    {
        $wp_rewrite->add_external_rule(
            self::PACKAGES_RULE,
            'index.php?satispress_route=composer'
        );

        $wp_rewrite->add_external_rule(
            self::METADATA_RULE,
            'index.php?satispress_route=metadata&satispress_params[package]=$1'
        );
    }

    /**
     * Flush the rewrite rules if needed.
     *
     * Rules are flushed when the flag option is set (on activation and
     * upgrade), or when SatisPress' rules are missing from the stored rules.
     * The upgrade routine only runs in the admin, so the second check covers
     * sites updated via WP-CLI, auto-updates or deployments: otherwise the
     * Composer metadata route would 404 until someone visited the dashboard.
     *
     * @since 0.3.0
     * @since 4.0.0 Also flushes when SatisPress' rules are missing.
     */
    public function maybe_flush_rewrite_rules(): void
    {
        if (is_network_admin()) {
            return;
        }

        if (get_option('satispress_flush_rewrite_rules') === 'no' && !$this->should_restore_missing_rules()) {
            return;
        }

        update_option('satispress_flush_rewrite_rules', 'no');
        flush_rewrite_rules();
    }

    /**
     * Whether SatisPress' rules are missing from the stored rewrite rules.
     *
     * Throttled with a transient so a plugin that removes the rules can't
     * cause a flush on every request.
     *
     * @since 4.0.0
     *
     * @return bool
     */
    protected function should_restore_missing_rules(): bool
    {
        $rules = get_option('rewrite_rules');

        // Plain permalinks store no rules (SatisPress uses query arguments then),
        // and WordPress regenerates an empty rule set on its own.
        if (empty($rules) || !is_array($rules) || isset($rules[ self::METADATA_RULE ])) {
            return false;
        }

        if (get_transient(self::MISSING_RULES_TRANSIENT) !== false) {
            return false;
        }

        set_transient(self::MISSING_RULES_TRANSIENT, time(), HOUR_IN_SECONDS);

        return true;
    }
}
