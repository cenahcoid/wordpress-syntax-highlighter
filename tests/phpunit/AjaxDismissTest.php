<?php
/**
 * wp_ajax_aphph-dismiss-notice: nonce + capability + sanitised input.
 */
class AjaxDismissTest extends WP_Ajax_UnitTestCase {

	private $admin;

	public function set_up() {
		parent::set_up();
		require_once APHPH_TESTS_PLUGIN_DIR . '/includes/aphph-admin-notices.php';
		require_once APHPH_TESTS_PLUGIN_DIR . '/includes/aphph-admin.php';
		update_option( APHPH_OPTION_NOTICE, array( array( 'msg' => 'Hello notice', 'type' => 'success', 'display_once' => false, 'dismissible' => true ) ) );
		$this->admin = new Aphph_Admin();
	}

	public function tear_down() {
		delete_option( APHPH_OPTION_NOTICE );
		delete_option( APHPH_OPTION );
		parent::tear_down();
	}

	private function call( $nonce = true, $msg = 'Hello notice' ) {
		$_POST['action'] = 'aphph-dismiss-notice';
		$_POST['msg']    = $msg;
		if ( $nonce ) {
			$_POST['nonce'] = wp_create_nonce( 'aphph-admin-all' );
		}
		try {
			$this->_handleAjax( 'aphph-dismiss-notice' );
		} catch ( WPAjaxDieContinueException $e ) {
			unset( $e );
		}
		return json_decode( $this->_last_response, true );
	}

	public function test_an_administrator_with_a_nonce_dismisses_the_notice() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$response = $this->call();

		$this->assertTrue( $response['success'] );
		$this->assertSame( array(), array_values( (array) get_option( APHPH_OPTION_NOTICE ) ) );
	}

	public function test_a_missing_nonce_is_rejected_and_nothing_is_deleted() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->expectException( WPAjaxDieStopException::class );
		try {
			$this->call( false );
		} finally {
			$this->assertCount( 1, (array) get_option( APHPH_OPTION_NOTICE ) );
		}
	}

	public function test_a_user_without_manage_options_is_refused() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$response = $this->call();

		$this->assertFalse( $response['success'] );
		$this->assertCount( 1, (array) get_option( APHPH_OPTION_NOTICE ) );
	}

	public function test_there_is_no_handler_for_logged_out_visitors() {
		$this->assertFalse( has_action( 'wp_ajax_nopriv_aphph-dismiss-notice' ) );
	}
}
