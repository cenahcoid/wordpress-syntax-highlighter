<?php
/**
 * PHPUnit bootstrap: loads the WordPress test suite (wp-phpunit) and the plugin.
 */
$aphph_tests_dir = getenv( 'WP_PHPUNIT__DIR' ) ?: dirname( __DIR__ ) . '/vendor/wp-phpunit/wp-phpunit';

if ( ! is_file( $aphph_tests_dir . '/includes/functions.php' ) ) {
	fwrite( STDERR, "wp-phpunit not found in $aphph_tests_dir. Run tests/run.sh phpunit (it runs composer install first).\n" );
	exit( 1 );
}

putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );
define( 'WP_TESTS_CONFIG_FILE_PATH', __DIR__ . '/wp-tests-config.php' );
define( 'APHPH_TESTS_PLUGIN_DIR', dirname( __DIR__, 2 ) );

require_once dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php';
require_once $aphph_tests_dir . '/includes/functions.php';

// Load the plugin like WordPress does. Not in the admin, so the front-end branch of the main file runs;
// tests load the admin classes explicitly when they need them.
tests_add_filter(
	'muplugins_loaded',
	static function () {
		require APHPH_TESTS_PLUGIN_DIR . '/aph-prism-highlighter.php';
	}
);

require $aphph_tests_dir . '/includes/bootstrap.php';
// The front-end branch loads these lazily; the tests use them directly
require_once APHPH_TESTS_PLUGIN_DIR . '/includes/aphph-prism.php';
require_once APHPH_TESTS_PLUGIN_DIR . '/includes/aphph-build.php';
require_once __DIR__ . '/Aphph_TestCase.php';
