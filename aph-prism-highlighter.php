<?php
/**
 * Plugin Name: APH Prism Syntax Highlighter
 * Description: Bringing Prism Syntax Highlighter (Prismjs.com) into Wordpress easily, please go to <a href="options-general.php?page=aph-prism-highlighter" target="_blank">Settings &raquo; Prism Highlighter</a> to change some options, or you can leave it as is.
 * Version: 2026.12.10
 * Requires PHP: 8.3
 * Author: Agus Prawoto Hadi
 * Author URI: http://www.webdevzoom.com
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Direct access not allowed.
}

require_once __DIR__ . '/includes/aphph-config.php';

/**
 * Activation hook lives in the main file so it works whatever the plugin folder is called.
 */
function aphph_activate_plugin()
{
	require_once __DIR__ . '/includes/aphph-admin-notices.php';
	require_once __DIR__ . '/includes/aphph-build.php';
	require_once __DIR__ . '/includes/aphph-admin.php';
	$admin = new Aphph_Admin();
	$admin->activate_plugin();
}
register_activation_hook( __FILE__, 'aphph_activate_plugin' );

if (is_admin())
{
	/* Show admin plugin page options */
	require_once 'includes/aphph-admin-notices.php';
	require_once 'includes/aphph-build.php';
	require_once 'includes/aphph-admin.php';
	new Aphph_Admin();
	
	/* Show the editor within tinyMCE and QuickTags typically in the 
	  add/edit post, page and admin's edit-comments 
	*/
	require_once 'includes/aphph-admin-editor.php';
	new Aphph_Admin_Editor();
	
} else {
	require_once __DIR__ . '/includes/aphph-front.php';
	new Aphph_Front();
}