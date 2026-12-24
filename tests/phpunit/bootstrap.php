<?php
declare(strict_types=1);

use Psr\Log\NullLogger;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

define('SATISPRESS_TESTS_DIR', __DIR__);
define('WP_PLUGIN_DIR', __DIR__ . '/Fixture/wp-content/plugins');

/**
 * Whether PHPUnit is running the Unit suite.
 *
 * The Unit suite uses Brain Monkey and must not load WordPress.
 *
 * @param array $argv Command line arguments.
 * @return bool
 */
function satispress_is_unit_suite(array $argv): bool
{
    foreach ($argv as $index => $arg) {
        if ($arg === '--testsuite=Unit' || ( $arg === '--testsuite' && ( $argv[ $index + 1 ] ?? '' ) === 'Unit' )) {
            return true;
        }

        // A file or directory under tests/phpunit/Unit.
        if (str_contains(str_replace('\\', '/', (string)$arg), 'tests/phpunit/Unit')) {
            return true;
        }
    }

    return false;
}

if (satispress_is_unit_suite($GLOBALS['argv'] ?? [])) {
    return;
}

// Patchwork must load before WordPress so internals listed in patchwork.json
// (e.g. header()) can be redefined in integration tests.
require_once dirname(__DIR__, 2) . '/vendor/antecedent/patchwork/Patchwork.php';

// wp-phpunit/wp-phpunit sets WP_PHPUNIT__DIR when the Composer autoloader loads.
$satispress_tests_dir = getenv('WP_TESTS_DIR') ?: getenv('WP_PHPUNIT__DIR');

if (!$satispress_tests_dir || !file_exists($satispress_tests_dir . '/includes/functions.php')) {
    echo 'Could not find the WordPress test library. Run `composer install` to install wp-phpunit/wp-phpunit, or set WP_TESTS_DIR.' . PHP_EOL;
    exit(1);
}

// Gives access to tests_add_filter().
require_once $satispress_tests_dir . '/includes/functions.php';

$GLOBALS['wp_tests_options'] = [
    'active_plugins' => [ 'satispress/satispress.php' ],
    'timezone_string' => 'America/Los_Angeles',
];

tests_add_filter(
    'muplugins_loaded',
    static function (): void {
        require dirname(__DIR__, 2) . '/satispress.php';
    }
);

tests_add_filter(
    'satispress_compose',
    static function ($plugin, $container): void {
        $container['logger'] = new NullLogger();
        $container['storage.working_directory'] = SATISPRESS_TESTS_DIR . '/Fixture/wp-content/uploads/satispress/';
    },
    10,
    2
);

// Start up the WordPress testing environment.
require $satispress_tests_dir . '/includes/bootstrap.php';
