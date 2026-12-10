<?php
/**
 * Test-only environment for the Docker e2e stack. Never ships: tests/ is export-ignored.
 *  - no outbound HTTP (hermetic, no dashboard/update noise)
 *  - the plain-text post editor (Text tab, Quicktags), which is what the plugin supports
 *  - ?e2e_theme=block shows the same site with a block theme
 */
add_filter( 'pre_http_request', static function () {
	return new WP_Error( 'aphph_e2e_offline', 'Outbound HTTP is disabled in the e2e stack.' );
} );

// Lets the specs prove which PHP and WordPress they ran against (the WP-CLI container has its own PHP)
add_action( 'send_headers', static function () {
	header( 'X-E2E-PHP-Version: ' . PHP_VERSION );
	header( 'X-E2E-WP-Version: ' . get_bloginfo( 'version' ) );
} );

add_filter( 'use_block_editor_for_post', '__return_false' );
add_filter( 'use_block_editor_for_post_type', '__return_false' );
add_filter( 'wp_default_editor', static function () {
	return 'html';
} );

if ( isset( $_GET['e2e_theme'] ) && 'block' === $_GET['e2e_theme'] && ! is_admin() ) { // phpcs:ignore WordPress.Security.NonceVerification
	add_filter( 'pre_option_template', static function () { return 'twentytwentyfive'; } );
	add_filter( 'pre_option_stylesheet', static function () { return 'twentytwentyfive'; } );
}
