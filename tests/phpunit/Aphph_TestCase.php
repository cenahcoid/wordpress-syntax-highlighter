<?php
/**
 * Shared helpers: a clean options/uploads state around every test, and access to the admin classes.
 */
abstract class Aphph_TestCase extends WP_UnitTestCase {

	/** Options as a fresh activation would write them (see Aphph_Admin::$data_options). */
	protected function default_options( array $override = array() ) {
		return array_merge(
			array(
				'lang-used'        => array( 'core', 'clike', 'php', 'markup', 'css', 'javascript', 'sass', 'sql', 'adddarkplain', 'addlightplain' ),
				'default-lang'     => 'php',
				'max-height'       => '480',
				'add-css'          => 0,
				'add-css-value'    => '',
				'theme'            => 'default',
				'gutter'           => 1,
				'start-number'     => 1,
				'auto-links'       => 1,
				'show-lang'        => 0,
				'show-hidden-char' => 0,
				'class'            => '',
				'token'            => '1700000000',
			),
			$override
		);
	}

	protected function build_dir() {
		$upload = wp_upload_dir();
		return $upload['basedir'] . '/aphph';
	}

	protected function remove_build_dir() {
		$dir = $this->build_dir();
		if ( is_dir( $dir ) ) {
			foreach ( scandir( $dir ) as $file ) {
				if ( '.' !== $file && '..' !== $file ) {
					unlink( $dir . '/' . $file );
				}
			}
			rmdir( $dir );
		}
	}

	protected function load_admin_classes() {
		require_once APHPH_TESTS_PLUGIN_DIR . '/includes/aphph-admin-notices.php';
		require_once APHPH_TESTS_PLUGIN_DIR . '/includes/aphph-build.php';
		require_once APHPH_TESTS_PLUGIN_DIR . '/includes/aphph-admin.php';
		require_once APHPH_TESTS_PLUGIN_DIR . '/includes/aphph-admin-editor.php';
	}

	/** An Aphph_Admin built without its hooks running twice: remove what the constructor added. */
	protected function new_admin() {
		$this->load_admin_classes();
		$admin = new Aphph_Admin();
		return $admin;
	}

	public function tear_down() {
		$this->remove_build_dir();
		delete_option( APHPH_OPTION );
		delete_option( APHPH_OPTION_VERSION );
		delete_option( APHPH_OPTION_NOTICE );
		delete_option( APHPH_OPTION_PHDATA );
		unset( $_POST['aphph-defaults'] );
		parent::tear_down();
	}
}
