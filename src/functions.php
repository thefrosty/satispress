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

use function add_query_arg;
use function array_reduce;
use function get_current_user_id;
use function get_option;
use function home_url;
use function is_string;
use function network_home_url;
use function random_int;
use function sprintf;
use function str_ends_with;
use function strlen;
use function wp_add_inline_script;
use function wp_json_encode;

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
 * Classes should call Route\Metadata::getUrlTemplate(); see sanitize_version().
 *
 * @since 4.0.0
 *
 * @return string
 */
function get_package_metadata_url(): string
{
    return Route\Metadata::getUrlTemplate();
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
 * Classes should call VersionSanitizer::isValid(); see sanitize_version().
 *
 * @since 4.0.0
 *
 * @param string $version Version string.
 * @return bool
 */
function is_valid_composer_version(string $version): bool
{
    return VersionSanitizer::isValid($version);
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
