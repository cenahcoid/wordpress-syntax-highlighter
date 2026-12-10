<?php
if ( !defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit();
}

require_once __DIR__ . '/includes/aphph-config.php';

/**
 * Remove the options and the compiled files of the current site.
 */
function aphph_uninstall_site()
{
	delete_option(APHPH_OPTION);
	delete_option(APHPH_OPTION_PHDATA);
	delete_option(APHPH_OPTION_VERSION);
	delete_option(APHPH_OPTION_NOTICE);

	$upload_dir = wp_upload_dir();
	$build_path = $upload_dir['basedir'] . APHPH_DS . 'aphph';

	if (is_dir($build_path)) {
		$files = scandir($build_path);
		foreach ((array) $files as $file) {
			if ($file == '.' || $file == '..')
				continue;
			unlink ($build_path . APHPH_DS . $file);
		}
		rmdir ($build_path);
	}
}

if ( is_multisite() ) {
	// Options and uploads are per site
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $aphph_blog_id ) {
		switch_to_blog( $aphph_blog_id );
		aphph_uninstall_site();
		restore_current_blog();
	}
} else {
	aphph_uninstall_site();
}
