<?php
/**
 * uninstall.php removes the options and the compiled files (on every site of a network, when multisite).
 */
class UninstallTest extends Aphph_TestCase {

	private function seed() {
		update_option( APHPH_OPTION, $this->default_options() );
		update_option( APHPH_OPTION_VERSION, '1.3.0' );
		update_option( APHPH_OPTION_NOTICE, array( array( 'msg' => 'x' ) ) );
		update_option( APHPH_OPTION_PHDATA, array( 'old' => 1 ) );
		( new Aphph_Build() )->build_files();
		$this->assertFileExists( $this->build_dir() . '/aphph-prism-1700000000.js' );
	}

	private function assertCleaned() {
		foreach ( array( APHPH_OPTION, APHPH_OPTION_VERSION, APHPH_OPTION_NOTICE, APHPH_OPTION_PHDATA ) as $option ) {
			$this->assertFalse( get_option( $option ), "$option removed" );
		}
		$this->assertDirectoryDoesNotExist( $this->build_dir(), 'uploads/aphph removed' );
	}

	/**
	 * uninstall.php declares a function, so it can be included once per PHP process: everything is checked in one test.
	 *
	 * @group ms-excluded
	 */
	public function test_uninstall_removes_options_and_the_build_directory() {
		if ( is_multisite() ) {
			$this->markTestSkipped( 'See test_uninstall_cleans_every_site_of_a_network.' );
		}
		$this->seed();
		define( 'WP_UNINSTALL_PLUGIN', 'aph-prism-highlighter/aph-prism-highlighter.php' );
		include APHPH_TESTS_PLUGIN_DIR . '/uninstall.php';

		$this->assertCleaned();
	}

	/** @group ms-required */
	public function test_uninstall_cleans_every_site_of_a_network() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Run with WP_MULTISITE=1 (tests/run.sh phpunit-ms).' );
		}
		$second = self::factory()->blog->create();

		$this->seed();
		switch_to_blog( $second );
		update_option( APHPH_OPTION, $this->default_options( array( 'token' => '1700000020' ) ) );
		( new Aphph_Build() )->build_files();
		$second_dir = $this->build_dir();
		$this->assertFileExists( $second_dir . '/aphph-prism-1700000020.js' );
		restore_current_blog();

		defined( 'WP_UNINSTALL_PLUGIN' ) || define( 'WP_UNINSTALL_PLUGIN', 'aph-prism-highlighter/aph-prism-highlighter.php' );
		include APHPH_TESTS_PLUGIN_DIR . '/uninstall.php';

		$this->assertCleaned();
		switch_to_blog( $second );
		$this->assertFalse( get_option( APHPH_OPTION ), 'second site option removed' );
		$this->assertDirectoryDoesNotExist( $second_dir, 'second site uploads/aphph removed' );
		restore_current_blog();
	}
}
