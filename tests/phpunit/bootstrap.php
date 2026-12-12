<?php
declare ( strict_types = 1 );

use Cedaro\WP\Tests\TestSuite;
use Psr\Log\NullLogger;

require dirname( __DIR__, 2 ) . '/vendor/autoload.php';

define( 'SATISPRESS_TESTS_DIR', __DIR__ );
define( 'WP_PLUGIN_DIR', __DIR__ . '/Fixture/wp-content/plugins' );

/**
 * Whether PHPUnit is running the Unit suite.
 *
 * Replaces Cedaro\WP\Tests\get_current_suite(), which relies on
 * PHPUnit\TextUI\Command and fails in the bootstrap on PHPUnit 10+.
 *
 * @param array $argv Command line arguments.
 * @return bool
 */
function satispress_is_unit_suite( array $argv ): bool {
	foreach ( $argv as $index => $arg ) {
		if ( '--testsuite=Unit' === $arg || ( '--testsuite' === $arg && 'Unit' === ( $argv[ $index + 1 ] ?? '' ) ) ) {
			return true;
		}

		// A file or directory under tests/phpunit/Unit.
		if ( str_contains( str_replace( '\\', '/', (string) $arg ), 'tests/phpunit/Unit' ) ) {
			return true;
		}
	}

	return false;
}

if ( satispress_is_unit_suite( $GLOBALS['argv'] ?? [] ) ) {
	return;
}

require_once dirname( __DIR__, 2 ) . '/vendor/antecedent/patchwork/Patchwork.php';

$suite = new TestSuite();

$GLOBALS['wp_tests_options'] = [
	'active_plugins'  => [ 'satispress/satispress.php' ],
	'timezone_string' => 'America/Los_Angeles',
];

$suite->addFilter( 'muplugins_loaded', function() {
	require dirname( __DIR__, 2 ) . '/satispress.php';
} );

$suite->addFilter( 'satispress_compose', function( $plugin, $container ) {
	$container['logger'] = new NullLogger();
	$container['storage.working_directory'] = SATISPRESS_TESTS_DIR . '/Fixture/wp-content/uploads/satispress/';
}, 10, 2 );

$suite->bootstrap();
