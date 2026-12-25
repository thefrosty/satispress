<?php
/**
 * SatisPress
 *
 * @package TheFrosty\SatisPress
 * @copyright 2012 - 2026 Brady Vercher, Gary Jones and Austin Passy
 * @license GPL-2.0-or-later
 *
 * @wordpress-plugin
 * Plugin Name: SatisPress
 * Plugin URI: https://github.com/thefrosty/satispress
 * Description: Generate a Composer repository from installed WordPress plugins and themes.
 * Version: 5.0.0
 * Author: Austin Passy
 * Author URI: https://austin.passy.co/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: satispress
 * Domain Path: /languages
 * Requires at least: 7.0
 * Tested up to: 7.2
 * Requires PHP: 8.4
 * Network: true
 * Update URI: https://github.com/thefrosty/satispress
 * GitHub Plugin URI: thefrosty/satispress
 * Primary Branch: develop
 * Release Asset: true
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use function __;
use function add_action;
use function class_exists;
use function current_user_can;
use function defined;
use function is_readable;
use function sprintf;
use function wp_admin_notice;

defined('ABSPATH') || exit;

/**
 * Plugin version.
 */
const VERSION = '5.0.0';

// Release zips have their own autoloader. Composer installs use the site's.
if (is_readable(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

if (!class_exists(Bootstrap::class)) {
    add_action('all_admin_notices', static function (): void {
        if (!current_user_can('activate_plugins')) {
            return;
        }

        wp_admin_notice(
            sprintf(
                /* translators: %s: documentation URL */
                __('SatisPress is missing required dependencies. <a href="%s">Learn how to install SatisPress</a>.', 'satispress'),
                'https://github.com/thefrosty/satispress/blob/develop/docs/installation.md'
            ),
            ['type' => 'error']
        );
    });

    return;
}

Bootstrap::init(__FILE__);
