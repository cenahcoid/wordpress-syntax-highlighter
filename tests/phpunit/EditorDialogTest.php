<?php
/**
 * Aphph_Admin_Editor: the Quicktags dialog markup (printed on edit_form_after_title and on the comments screen).
 */
class EditorDialogTest extends Aphph_TestCase {

	private function dialog( array $options ) {
		update_option( APHPH_OPTION, $options );
		$this->load_admin_classes();
		$editor = new Aphph_Admin_Editor();
		ob_start();
		$editor->add_modal_dialog();
		return ob_get_clean();
	}

	public function test_the_dialog_lists_the_selected_languages_without_core_and_preselects_the_default() {
		$html = $this->dialog( $this->default_options( array( 'lang-used' => array( 'core', 'php', 'css' ), 'default-lang' => 'css' ) ) );

		$this->assertStringContainsString( 'id="aphph-editor-body"', $html );
		$this->assertStringContainsString( 'id="aphph-language"', $html );
		$this->assertStringContainsString( '<option value="php">PHP</option>', $html );
		$this->assertStringContainsString( '<option value="css" selected="selected">CSS</option>', $html );
		$this->assertStringNotContainsString( 'value="core"', $html );
	}

	public function test_the_dialog_has_the_controls_the_script_binds_to() {
		$html = $this->dialog( $this->default_options() );

		foreach ( array( 'aphph-editor-code', 'aphph-submit', 'aphph-cancel', 'aphph-highlight-lines', 'aphph-editor-overlay', 'aphph-editor-wrap' ) as $id ) {
			$this->assertStringContainsString( 'id="' . $id . '"', $html, $id );
		}
	}

	public function test_language_titles_and_ids_are_escaped() {
		$html = $this->dialog( $this->default_options( array( 'lang-used' => array( 'core', '"><script>alert(1)</script>' ) ) ) );

		$this->assertStringNotContainsString( '<script>alert', $html );
	}

	public function test_the_dialog_is_printed_after_the_post_title() {
		$this->load_admin_classes();
		new Aphph_Admin_Editor();

		$this->assertNotFalse( has_action( 'edit_form_after_title' ) );
		ob_start();
		do_action( 'edit_form_after_title' );
		$html = ob_get_clean();

		$this->assertStringContainsString( 'aphph-editor-wrap', $html );
	}

	public function test_on_the_comments_screen_the_dialog_is_printed_from_admin_footer() {
		$this->load_admin_classes();
		new Aphph_Admin_Editor();
		set_current_screen( 'edit-comments' );

		ob_start();
		do_action( 'admin_footer' );
		$html = ob_get_clean();

		$this->assertStringContainsString( 'aphph-editor-wrap', $html );
	}
}
