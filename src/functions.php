<?php
/**
 * Helper functions.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.1.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use function __;
use function add_query_arg;
use function array_change_key_case;
use function array_reduce;
use function function_exists;
use function get_current_user_id;
use function get_option;
use function getallheaders;
use function home_url;
use function is_string;
use function network_home_url;
use function printf;
use function random_int;
use function sprintf;
use function str_ends_with;
use function stripslashes;
use function strlen;
use function wp_add_inline_script;
use function wp_json_encode;
use function wp_kses;
use const ABSPATH;
use const CASE_LOWER;

/**
 * Retrieve the main plugin instance.
 *
 * @since 0.3.0
 *
 * @return Plugin
 */
function plugin(): Plugin
{
    static $instance;
    $instance = $instance ?: new Plugin();
    return $instance;
}

/**
 * Autoload mapped classes.
 *
 * @since 0.3.0
 *
 * @param string $class_name Class name.
 */
function autoloader_classmap(string $class_name): void
{
    $class_map = [
        'PclZip' => ABSPATH . 'wp-admin/includes/class-pclzip.php',
    ];

    if (isset($class_map[ $class_name ])) {
        require_once $class_map[ $class_name ];
    }
}

/**
 * Generate a random string.
 *
 * @since 0.3.0
 *
 * @param int $length Length of the string to generate.
 * @return string
 */
function generate_random_string(int $length = 12): string
{
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    $str = '';
    $max = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $str .= $chars[ random_int(0, $max) ];
    }

    return $str;
}

/**
 * Retrieve the authorization header.
 *
 * On certain systems and configurations, the Authorization header will be
 * stripped out by the server or PHP. Typically this is then used to
 * generate `PHP_AUTH_USER`/`PHP_AUTH_PASS` but not passed on. We use
 * `getallheaders` here to try and grab it out instead.
 *
 * From https://github.com/WP-API/OAuth1
 *
 * @return string|null Authorization header if set, null otherwise
 */
function get_authorization_header(): ?string
{
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        return stripslashes((string)$_SERVER['HTTP_AUTHORIZATION']);
    }

    if (function_exists('getallheaders')) {
        // Check for the authorization header case-insensitively.
        $headers = array_change_key_case(getallheaders(), CASE_LOWER);

        foreach ($headers as $name => $value) {
            if ($name === 'authorization') {
                return $value;
            }
        }
    }

    return null;
}

/**
 * Retrieve the permalink for packages.json.
 *
 * @since 0.2.0
 *
 * @param array $args Optional. Query string parameters. Default is an empty array.
 * @return string
 */
function get_packages_permalink(?array $args = null): string
{
    if ($args === null) {
        $args = [];
    }

    $permalink = get_option('permalink_structure');
    if (empty($permalink)) {
        $url = add_query_arg('satispress_route', 'composer', home_url('/'));
    } else {
        // Leave off the packages.json if 'base' arg is true.
        $suffix = isset($args['base']) && $args['base'] ? '' : 'packages.json';
        $url = sprintf(network_home_url('/satispress/%s'), $suffix);
    }

    return $url;
}

/**
 * Retrieve the Composer v2 metadata URL template.
 *
 * Composer replaces the %package% placeholder with a package name (and
 * appends "~dev" when it looks for dev versions).
 *
 * Classes should call Route\Metadata::get_url_template(); see sanitize_version().
 *
 * @since 4.0.0
 *
 * @return string
 */
function get_package_metadata_url(): string
{
    return Route\Metadata::get_url_template();
}

/**
 * Sanitize a plugin or theme version for use as a Composer version.
 *
 * Some vendors put extra text in the version header, like
 * "2.7 | built on 11.12.2020 11:47". Composer can't parse those, so the
 * release would be left out of packages.json. Versions Composer accepts are
 * returned unchanged (trimmed); otherwise the leading version number is used.
 *
 * Classes should call VersionSanitizer::sanitize(). Functions added to this
 * file aren't defined while an upgrade is still running the previous
 * version's code, but classes are loaded from the new files.
 *
 * @since 4.0.0
 *
 * @param string $version Version string.
 * @return string
 */
function sanitize_version(string $version): string
{
    return VersionSanitizer::sanitize($version);
}

/**
 * Whether Composer can parse a version string.
 *
 * Classes should call VersionSanitizer::is_valid(); see sanitize_version().
 *
 * @since 4.0.0
 *
 * @param string $version Version string.
 * @return bool
 */
function is_valid_composer_version(string $version): bool
{
    return VersionSanitizer::is_valid($version);
}

/**
 * Retrieve a version of a URL that's safe to write to logs.
 *
 * Package download URLs often carry license keys, signed tokens or
 * credentials in the query string or user info, so only the scheme, host,
 * port and path are kept.
 *
 * Classes should call UrlRedactor::redact(); see sanitize_version().
 *
 * @since 4.0.0
 *
 * @param string $url URL.
 * @return string
 */
function get_loggable_url(string $url): string
{
    return UrlRedactor::redact($url);
}

/**
 * Retrieve ID for the user being edited.
 *
 * @since 0.3.0
 *
 * @return int
 */
function get_edited_user_id(): int
{
    return empty($_GET['user_id']) ? get_current_user_id() : (int)$_GET['user_id'];
}

/**
 * Whether a plugin identifier is the main plugin file.
 *
 * Plugins can be identified by their plugin file (relative path to the main
 * plugin file from the root plugin directory) or their slug.
 *
 * This doesn't validate whether the plugin actually exists.
 *
 * @since 0.3.0
 *
 * @param string $plugin_file Plugin slug or relative path to the main plugin file.
 * @return bool
 */
function is_plugin_file($plugin_file): bool
{
    return is_string($plugin_file) && str_ends_with($plugin_file, '.php');
}

/**
 * Display a notice about missing dependencies.
 *
 * @since 0.3.1
 */
function display_missing_dependencies_notice(): void
{
    $message = sprintf(
        /* translators: %s: documentation URL */
        __('SatisPress is missing required dependencies. <a href="%s" target="_blank" rel="noopener noreferrer">Learn more.</a>', 'satispress'),
        'https://github.com/thefrosty/satispress/blob/develop/docs/installation.md'
    );

    printf(
        '<div class="satispress-compatibility-notice notice notice-error"><p>%s</p></div>',
        wp_kses(
            $message,
            [
                'a' => [
                    'href' => true,
                    'rel' => true,
                    'target' => true,
                ],
            ]
        )
    );
}

/**
 * Preload REST API data.
 *
 * @since 1.0.0
 *
 * @param array $paths Array of REST paths.
 */
function preload_rest_data($paths): void
{
    $preload_data = array_reduce(
        $paths,
        'rest_preload_api_request',
        []
    );

    wp_add_inline_script(
        'wp-api-fetch',
        sprintf('wp.apiFetch.use( wp.apiFetch.createPreloadingMiddleware( %s ) );', wp_json_encode($preload_data)),
        'after'
    );
}
