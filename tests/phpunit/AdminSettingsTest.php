<?php
/**
 * Aphph_Admin: saving settings (the whitelist), activation, upgrade from 1.2 and rendering the settings page.
 */
class AdminSettingsTest extends Aphph_TestCase {

	private $admin;

	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	private function admin_with( ?array $options = null ) {
		if ( null !== $options ) {
			update_option( APHPH_OPTION, $options );
		}
		return $this->new_admin();
	}

	// ---- submit_validation ---------------------------------------------------------------------------------------

	public function test_validation_keeps_known_languages_core_first_unique() {
		$out = $this->admin_with( $this->default_options() )->submit_validation( array( 'lang-used' => array( 'php', 'core', 'css', 'php', 'markup' ) ) );

		$this->assertSame( array( 'core', 'php', 'css', 'markup' ), $out['lang-used'] );
	}

	public function test_validation_drops_unknown_traversal_and_non_string_languages() {
		$out = $this->admin_with( $this->default_options() )->submit_validation( array( 'lang-used' => array( '../../etc/passwd', 'nope', 'php/../x', array( 'php' ), 12, 'css' ) ) );

		$this->assertSame( array( 'core', 'css' ), $out['lang-used'] );
	}

	public function test_validation_accepts_the_plain_text_languages() {
		$out = $this->admin_with( $this->default_options() )->submit_validation( array( 'lang-used' => array( 'adddarkplain', 'addlightplain' ) ) );

		$this->assertSame( array( 'core', 'adddarkplain', 'addlightplain' ), $out['lang-used'] );
	}

	public function test_default_language_must_be_selected_and_never_core() {
		$admin = $this->admin_with( $this->default_options() );

		$this->assertSame( 'css', $admin->submit_validation( array( 'lang-used' => array( 'php', 'css' ), 'default-lang' => 'css' ) )['default-lang'] );
		$this->assertSame( 'php', $admin->submit_validation( array( 'lang-used' => array( 'php', 'css' ), 'default-lang' => 'python' ) )['default-lang'], 'not selected -> first selected' );
		$this->assertSame( 'php', $admin->submit_validation( array( 'lang-used' => array( 'php' ), 'default-lang' => 'core' ) )['default-lang'] );
		$this->assertSame( '', $admin->submit_validation( array( 'lang-used' => array() ) )['default-lang'] );
	}

	public function test_theme_must_be_known() {
		$admin = $this->admin_with( $this->default_options() );

		$this->assertSame( 'okaidia', $admin->submit_validation( array( 'theme' => 'okaidia' ) )['theme'] );
		$this->assertSame( 'default', $admin->submit_validation( array( 'theme' => '../../x' ) )['theme'] );
		$this->assertSame( 'default', $admin->submit_validation( array( 'theme' => array( 'okaidia' ) ) )['theme'] );
		$this->assertSame( 'default', $admin->submit_validation( array() )['theme'] );
	}

	public function test_numbers_flags_and_class_are_sanitized() {
		$out = $this->admin_with( $this->default_options() )->submit_validation(
			array(
				'start-number' => '-7',
				'max-height'   => '-300',
				'gutter'       => '1',
				'auto-links'   => '',
				'show-lang'    => 'yes',
				'class'        => 'my class"><script>alert(1)</script>',
			)
		);

		$this->assertSame( 7, $out['start-number'], 'absint of a negative number' );
		$this->assertSame( 300, $out['max-height'] );
		$this->assertSame( 1, $out['gutter'] );
		$this->assertSame( 0, $out['auto-links'] );
		$this->assertSame( 1, $out['show-lang'] );
		$this->assertSame( 0, $out['show-hidden-char'] );
		$this->assertSame( 'my classscriptalert1script', $out['class'] );
	}

	public function test_start_number_defaults_to_one() {
		$admin = $this->admin_with( $this->default_options() );

		$this->assertSame( 1, $admin->submit_validation( array() )['start-number'] );
		$this->assertSame( 1, $admin->submit_validation( array( 'start-number' => '0' ) )['start-number'] );
	}

	public function test_additional_css_has_its_tags_stripped() {
		$out = $this->admin_with( $this->default_options() )->submit_validation( array( 'add-css' => '1', 'add-css-value' => '</style><script>alert(1)</script>a{color:red}' ) );

		$this->assertStringNotContainsString( '<', $out['add-css-value'] );
		$this->assertStringNotContainsString( 'alert', $out['add-css-value'] );
		$this->assertStringContainsString( 'a{color:red}', $out['add-css-value'] );
	}

	public function test_every_save_gets_a_new_numeric_token() {
		$out = $this->admin_with( $this->default_options() )->submit_validation( array() );

		$this->assertIsInt( $out['token'] );
		$this->assertEqualsWithDelta( time(), $out['token'], 5 );
	}

	public function test_non_array_input_is_survivable() {
		$out = $this->admin_with( $this->default_options() )->submit_validation( 'garbage' );

		$this->assertSame( array( 'core' ), $out['lang-used'] );
	}

	public function test_users_without_manage_options_cannot_change_anything() {
		$existing = $this->default_options();
		$admin    = $this->admin_with( $existing );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->assertSame( $existing, $admin->submit_validation( array( 'lang-used' => array( 'php' ), 'theme' => 'okaidia' ) ) );
	}

	public function test_restore_defaults_returns_the_default_options_with_a_fresh_token() {
		$_POST['aphph-defaults'] = 'Restore Defaults';
		$out = $this->admin_with( $this->default_options( array( 'theme' => 'okaidia', 'token' => '1' ) ) )->submit_validation( array( 'theme' => 'twilight' ) );

		$this->assertSame( 'default', $out['theme'] );
		$this->assertContains( 'php', $out['lang-used'] );
		$this->assertNotSame( '1', (string) $out['token'] );
	}

	public function test_saving_through_the_settings_api_stores_the_whitelisted_values_and_rebuilds() {
		$admin = $this->admin_with( $this->default_options( array( 'token' => '1700000010' ) ) );
		$admin->page_init(); // register_setting with our sanitize callback
		$new = sanitize_option( APHPH_OPTION, array( 'lang-used' => array( 'php', 'bogus' ), 'theme' => 'okaidia' ) );
		update_option( APHPH_OPTION, $new );

		$stored = get_option( APHPH_OPTION );
		$this->assertSame( array( 'core', 'php' ), $stored['lang-used'] );
		$this->assertSame( 'okaidia', $stored['theme'] );
		$this->assertFileExists( $this->build_dir() . '/aphph-prism-' . $stored['token'] . '.js' );
	}

	// ---- activation ----------------------------------------------------------------------------------------------

	public function test_activation_writes_the_defaults_a_fresh_token_the_version_and_builds() {
		delete_option( APHPH_OPTION );
		$admin = $this->new_admin();
		$admin->activate_plugin();

		$options = get_option( APHPH_OPTION );
		$this->assertSame( 'php', $options['default-lang'] );
		$this->assertContains( 'adddarkplain', $options['lang-used'] );
		$this->assertEqualsWithDelta( time(), (int) $options['token'], 5 );
		$this->assertSame( APHPH_PLUGIN_VERSION, get_option( APHPH_OPTION_VERSION ) );
		$this->assertFileExists( $this->build_dir() . '/aphph-prism-' . $options['token'] . '.js' );
		$this->assertFileExists( $this->build_dir() . '/aphph-prism-' . $options['token'] . '.css' );
	}

	public function test_activation_keeps_existing_settings() {
		$existing = $this->default_options( array( 'theme' => 'twilight', 'token' => '1700000011' ) );
		$this->admin_with( $existing )->activate_plugin();

		$this->assertSame( $existing, get_option( APHPH_OPTION ) );
	}

	public function test_the_activation_hook_is_registered_from_the_main_file() {
		$basename = plugin_basename( APHPH_TESTS_PLUGIN_DIR . '/aph-prism-highlighter.php' );

		$this->assertNotFalse( has_action( 'activate_' . $basename, 'aphph_activate_plugin' ) );
	}

	// ---- upgrade from 1.2 ----------------------------------------------------------------------------------------

	public function test_upgrading_from_1_2_migrates_languages_theme_token_and_rebuilds() {
		update_option( APHPH_OPTION_VERSION, '1.2' );
		update_option( APHPH_OPTION_PHDATA, array( 'old' => 'data' ) );
		$old = $this->default_options(
			array(
				'lang-used'    => array( 'core', 'jade', 'nonexistent', 'php', 'css' ),
				'default-lang' => 'jade',
				'theme'        => 'gone',
				'token'        => '1470914799',
			)
		);
		$admin = $this->admin_with( $old );
		$admin->check_update();

		$options = get_option( APHPH_OPTION );
		$this->assertSame( array( 'core', 'pug', 'php', 'css' ), $options['lang-used'] );
		$this->assertSame( 'pug', $options['default-lang'] );
		$this->assertSame( 'default', $options['theme'] );
		$this->assertNotSame( '1470914799', (string) $options['token'] );
		$this->assertSame( APHPH_PLUGIN_VERSION, get_option( APHPH_OPTION_VERSION ) );
		$this->assertFalse( get_option( APHPH_OPTION_PHDATA ) );
		$this->assertFileExists( $this->build_dir() . '/aphph-prism-' . $options['token'] . '.js' );

		$notices = get_option( APHPH_OPTION_NOTICE );
		$this->assertStringContainsString( 'Prism updated to ' . Aphph_Prism::version(), wp_json_encode( $notices ) );
	}

	public function test_upgrading_keeps_a_default_language_that_still_exists() {
		update_option( APHPH_OPTION_VERSION, '1.2' );
		$this->admin_with( $this->default_options( array( 'lang-used' => array( 'core', 'php', 'css' ), 'default-lang' => 'css' ) ) )->check_update();

		$this->assertSame( 'css', get_option( APHPH_OPTION )['default-lang'] );
	}

	public function test_updating_from_1_3_0_only_stores_the_new_version() {
		update_option( APHPH_OPTION_VERSION, '1.3.0' );
		$options = $this->default_options( array( 'lang-used' => array( 'core', 'jade' ), 'token' => '1700000013' ) );
		$this->admin_with( $options )->check_update();

		$this->assertSame( $options, get_option( APHPH_OPTION ), 'the 1.3.0 migration does not run again' );
		$this->assertSame( APHPH_PLUGIN_VERSION, get_option( APHPH_OPTION_VERSION ) );
		$this->assertFileDoesNotExist( $this->build_dir() . '/aphph-prism-1700000013.js', 'no rebuild either' );
	}

	public function test_calendar_versions_sort_above_every_semver_release_and_in_date_order() {
		$this->assertSame( 1, version_compare( APHPH_PLUGIN_VERSION, '1.3.0' ) );
		$this->assertSame( 1, version_compare( APHPH_PLUGIN_VERSION, '1.2' ) );
		$this->assertSame( 1, version_compare( '2026.12.10', '2026.12.9' ), 'day 10 is after day 9' );
		$this->assertSame( 1, version_compare( '2027.1.5', '2026.12.31' ) );
	}

	public function test_a_fresh_install_does_not_run_the_upgrade() {
		delete_option( APHPH_OPTION_VERSION );
		$options = $this->default_options( array( 'token' => '1700000012', 'lang-used' => array( 'core', 'jade' ) ) );
		$this->admin_with( $options )->check_update();

		$this->assertSame( $options, get_option( APHPH_OPTION ), 'no migration without a stored previous version' );
		$this->assertSame( APHPH_PLUGIN_VERSION, get_option( APHPH_OPTION_VERSION ) );
	}

	public function test_check_update_is_a_no_op_on_the_current_version() {
		update_option( APHPH_OPTION_VERSION, APHPH_PLUGIN_VERSION );
		$options = $this->default_options( array( 'lang-used' => array( 'core', 'jade' ) ) );
		$this->admin_with( $options )->check_update();

		$this->assertSame( $options, get_option( APHPH_OPTION ) );
	}

	// ---- rendering -----------------------------------------------------------------------------------------------

	/** Regression: a typo in option_default_language() made the whole settings page fatal at runtime. */
	public function test_the_settings_page_renders_with_every_section() {
		$admin = $this->admin_with( $this->default_options() );
		$admin->page_init();

		ob_start();
		$admin->admin_setting_page();
		$html = ob_get_clean();

		$this->assertStringContainsString( '<h1', $html );
		$this->assertStringContainsString( 'id="opt-aphph-default-lang"', $html );
		$this->assertStringContainsString( '<option value="php" selected="selected">PHP</option>', $html );
		$this->assertStringContainsString( 'name="aphph_options[theme]"', $html );
		$this->assertStringContainsString( 'aphph-langlist-python', $html );
		$this->assertStringContainsString( 'name="aphph-defaults"', $html );
		$this->assertStringContainsString( '</form>', $html, 'the page was rendered to the end' );
	}

	public function test_the_settings_page_escapes_hostile_stored_values() {
		$admin = $this->admin_with( $this->default_options( array( 'class' => '"><script>alert(1)</script>', 'add-css-value' => '</textarea><script>alert(2)</script>', 'default-lang' => 'php' ) ) );
		$admin->page_init();

		ob_start();
		$admin->admin_setting_page();
		$html = ob_get_clean();

		$this->assertStringNotContainsString( '<script>alert', $html );
	}

	public function test_the_plugin_action_link_points_to_the_settings_page() {
		$links = $this->admin_with( $this->default_options() )->action_link( array( 'deactivate' => 'x' ) );

		$this->assertStringContainsString( 'options-general.php?page=aph-prism-highlighter', implode( '', $links ) );
	}

	public function test_the_admin_menu_page_is_registered_for_manage_options() {
		global $submenu;
		$admin = $this->admin_with( $this->default_options() );
		$admin->add_plugin_page();

		$slugs = wp_list_pluck( $submenu['options-general.php'], 2 );
		$this->assertContains( 'aph-prism-highlighter', $slugs );
	}
}
