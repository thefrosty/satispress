<?php

declare(strict_types=1);

use Psr\Log\NullLogger;
use TheFrosty\SatisPress\ServiceProvider;

require_once dirname(__DIR__) . '/vendor/autoload.php';

define('SATISPRESS_TESTS_DIR', __DIR__);
define('WP_PLUGIN_DIR', __DIR__ . '/fixtures/wp-content/plugins');

// wp-phpunit/wp-phpunit sets WP_PHPUNIT__DIR when the Composer autoloader loads.
$_tests_dir = getenv('WP_TESTS_DIR') ?: getenv('WP_PHPUNIT__DIR');

if (!$_tests_dir || !file_exists($_tests_dir . '/includes/functions.php')) {
    echo 'Could not find the WordPress test library. Run `composer install`, or set WP_TESTS_DIR.' . PHP_EOL;
    exit(1);
}

// Gives access to tests_add_filter().
require_once $_tests_dir . '/includes/functions.php';

$GLOBALS['wp_tests_options'] = [
    'active_plugins' => ['satispress/satispress.php'],
    'timezone_string' => 'America/Los_Angeles',
];

tests_add_filter('muplugins_loaded', static function (): void {
    require dirname(__DIR__) . '/satispress.php';
});

// SatisPress adds and deletes archives, so give it an empty directory instead of the fixtures.
$_working_directory = sys_get_temp_dir() . '/' . uniqid('satispress-working-directory-') . '/';

tests_add_filter('satispress_compose', static function ($plugin, $container) use ($_working_directory): void {
    $container->set(ServiceProvider::LOGGER, new NullLogger());
    $container->set(ServiceProvider::STORAGE_WORKING_DIRECTORY, $_working_directory);
}, 10, 2);

// Start up the WordPress testing environment.
require $_tests_dir . '/includes/bootstrap.php';
