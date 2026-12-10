<?php
/**
 * Aphph_Build: the compiled uploads/aphph/aphph-prism-<token>.{js,css}.
 *
 * The output is minified, so the tests compare against the exact bytes of the vendored source files
 * (and their order) instead of searching for identifiers.
 */
class BuildTest extends Aphph_TestCase {

	private function build( array $override = array() ) {
		update_option( APHPH_OPTION, $this->default_options( $override ) );
		( new Aphph_Build() )->build_files();
	}

	private function js( $token = '1700000000' ) {
		return (string) file_get_contents( $this->build_dir() . "/aphph-prism-$token.js" );
	}

	private function css( $token = '1700000000' ) {
		return (string) file_get_contents( $this->build_dir() . "/aphph-prism-$token.css" );
	}

	private function component( $id ) {
		return (string) file_get_contents( APHPH_PLUGIN_PATH . "/includes/prism/components/prism-$id.min.js" );
	}

	private function plugin_js( $name ) {
		return (string) file_get_contents( APHPH_PLUGIN_PATH . "/includes/prism/plugins/$name/prism-$name.min.js" );
	}

	private function plugin_css( $name ) {
		return (string) file_get_contents( APHPH_PLUGIN_PATH . "/includes/prism/plugins/$name/prism-$name.css" );
	}

	/** Position of $needle in $haystack, failing the test with a short message (never dumping the bundle). */
	private function pos( $haystack, $needle, $what ) {
		$this->assertNotSame( '', $needle, "$what: source file is empty or missing" );
		$pos = strpos( $haystack, $needle );
		$this->assertNotFalse( $pos, "$what is not in the build" );
		return $pos;
	}

	private function assertAbsent( $haystack, $needle, $what ) {
		$this->assertNotSame( '', $needle, "$what: source file is empty or missing" );
		$this->assertFalse( strpos( $haystack, $needle ), "$what must not be in the build" );
	}

	public function test_it_writes_js_css_and_an_index_guard_named_after_the_token() {
		$this->build();

		$this->assertFileExists( $this->build_dir() . '/aphph-prism-1700000000.js' );
		$this->assertFileExists( $this->build_dir() . '/aphph-prism-1700000000.css' );
		$this->assertFileExists( $this->build_dir() . '/index.php' );
		$this->assertStringContainsString( 'Silence is golden', file_get_contents( $this->build_dir() . '/index.php' ) );
	}

	public function test_the_bundle_starts_with_prism_core() {
		$this->build();

		$this->assertSame( 0, $this->pos( $this->js(), $this->component( 'core' ), 'prism core' ) );
	}

	public function test_the_selected_languages_and_their_dependencies_are_concatenated_in_resolved_order() {
		$this->build( array( 'lang-used' => array( 'core', 'php', 'sass', 'cpp' ) ) );
		$js = $this->js();

		$last = $this->pos( $js, $this->component( 'core' ), 'core' );
		foreach ( Aphph_Prism::resolve( array( 'php', 'sass', 'cpp' ) ) as $id ) {
			$pos = $this->pos( $js, $this->component( $id ), "language $id" );
			$this->assertGreaterThan( $last, $pos, "$id must come after the previous file" );
			$last = $pos;
		}
		// php needs markup + markup-templating even though only php was selected
		$this->assertGreaterThan( $this->pos( $js, $this->component( 'markup-templating' ), 'markup-templating' ), $this->pos( $js, $this->component( 'php' ), 'php' ) );
		$this->assertGreaterThan( $this->pos( $js, $this->component( 'markup' ), 'markup' ), $this->pos( $js, $this->component( 'markup-templating' ), 'markup-templating' ) );
	}

	public function test_languages_that_were_not_selected_are_not_in_the_bundle() {
		$this->build( array( 'lang-used' => array( 'core', 'css' ) ) );

		$this->assertAbsent( $this->js(), $this->component( 'python' ), 'python' );
		$this->assertAbsent( $this->js(), $this->component( 'php' ), 'php' );
	}

	public function test_core_is_added_even_when_missing_from_the_selection() {
		$this->build( array( 'lang-used' => array( 'css' ) ) );
		$js = $this->js();

		$this->assertSame( 0, $this->pos( $js, $this->component( 'core' ), 'core' ) );
		$this->pos( $js, $this->component( 'css' ), 'css' );
	}

	public function test_hostile_language_ids_are_ignored() {
		$this->build( array( 'lang-used' => array( 'core', '../../../wp-config', '../includes/aphph-config', 'php/../../x', 'css' ) ) );
		$js = $this->js();

		$this->assertStringNotContainsString( 'DB_PASSWORD', $js );
		$this->assertStringNotContainsString( 'APHPH_PLUGIN_VERSION', $js );
		$this->pos( $js, $this->component( 'css' ), 'css' );
	}

	public function test_theme_css_comes_first_and_follows_the_option() {
		$this->build( array( 'theme' => 'okaidia' ) );
		$okaidia = file_get_contents( APHPH_PLUGIN_PATH . '/includes/prism/themes/prism-okaidia.css' );
		$this->assertTrue( 0 === strpos( $this->css(), $okaidia ), 'build starts with the okaidia theme' );

		$this->build( array( 'theme' => 'default' ) );
		$default = file_get_contents( APHPH_PLUGIN_PATH . '/includes/prism/themes/prism.css' );
		$this->assertTrue( 0 === strpos( $this->css(), $default ), 'build starts with the default theme' );
	}

	public function test_an_invalid_theme_falls_back_to_default() {
		$this->build( array( 'theme' => '../../wp-config' ) );
		$default = file_get_contents( APHPH_PLUGIN_PATH . '/includes/prism/themes/prism.css' );

		$this->assertTrue( 0 === strpos( $this->css(), $default ) );
	}

	public function test_every_theme_builds_from_its_own_file() {
		foreach ( array_keys( Aphph_Prism::themes() ) as $theme ) {
			$this->build( array( 'theme' => $theme ) );
			$file = 'default' === $theme ? 'prism.css' : "prism-$theme.css";
			$this->assertTrue( 0 === strpos( $this->css(), file_get_contents( APHPH_PLUGIN_PATH . "/includes/prism/themes/$file" ) ), "theme $theme" );
		}
	}

	public function test_optional_plugins_follow_the_options() {
		$this->build( array( 'gutter' => 1, 'auto-links' => 1, 'show-lang' => 1, 'show-hidden-char' => 1 ) );
		foreach ( array( 'line-numbers', 'autolinker', 'show-invisibles', 'toolbar', 'show-language', 'file-highlight', 'line-highlight' ) as $plugin ) {
			$this->pos( $this->js(), $this->plugin_js( $plugin ), "plugin $plugin" );
		}
		$this->pos( $this->css(), $this->plugin_css( 'line-numbers' ), 'line-numbers css' );
		$this->pos( $this->css(), $this->plugin_css( 'toolbar' ), 'toolbar css' );

		$this->build( array( 'gutter' => 0, 'auto-links' => 0, 'show-lang' => 0, 'show-hidden-char' => 0 ) );
		foreach ( array( 'line-numbers', 'autolinker', 'show-invisibles', 'toolbar', 'show-language' ) as $plugin ) {
			$this->assertAbsent( $this->js(), $this->plugin_js( $plugin ), "plugin $plugin" );
		}
		$this->assertAbsent( $this->css(), $this->plugin_css( 'line-numbers' ), 'line-numbers css' );
		// always on
		$this->pos( $this->js(), $this->plugin_js( 'file-highlight' ), 'file-highlight' );
		$this->pos( $this->js(), $this->plugin_js( 'line-highlight' ), 'line-highlight' );
	}

	public function test_plugin_order_toolbar_before_show_language_and_autolinker_before_show_invisibles() {
		$this->build( array( 'show-lang' => 1, 'show-hidden-char' => 1, 'auto-links' => 1 ) );
		$js = $this->js();

		$this->assertLessThan( $this->pos( $js, $this->plugin_js( 'show-language' ), 'show-language' ), $this->pos( $js, $this->plugin_js( 'toolbar' ), 'toolbar' ) );
		$this->assertLessThan( $this->pos( $js, $this->plugin_js( 'show-invisibles' ), 'show-invisibles' ), $this->pos( $js, $this->plugin_js( 'autolinker' ), 'autolinker' ) );
	}

	public function test_plugins_come_after_all_languages() {
		$this->build( array( 'lang-used' => array( 'core', 'php', 'css' ), 'gutter' => 1 ) );
		$js = $this->js();

		$this->assertGreaterThan( $this->pos( $js, $this->component( 'php' ), 'php' ), $this->pos( $js, $this->plugin_js( 'line-numbers' ), 'line-numbers' ) );
		$this->assertGreaterThan( $this->pos( $js, $this->component( 'css' ), 'css' ), $this->pos( $js, $this->plugin_js( 'line-numbers' ), 'line-numbers' ) );
	}

	public function test_plain_text_blocks_add_their_css_only_when_selected() {
		$this->build( array( 'lang-used' => array( 'core', 'php', 'adddarkplain' ) ) );
		$this->assertStringContainsString( 'pre.aphph-adddarkplain', $this->css() );

		$this->build( array( 'lang-used' => array( 'core', 'php' ) ) );
		$this->assertStringNotContainsString( 'pre.aphph-adddarkplain', $this->css() );
	}

	public function test_max_height_and_additional_css_are_appended() {
		$this->build( array( 'max-height' => 321, 'add-css' => 1, 'add-css-value' => '.my-extra{color:red}' ) );
		$css = $this->css();

		$this->assertStringContainsString( 'max-height: 321px', $css );
		$this->assertStringContainsString( '.my-extra{color:red}', $css );

		$this->build( array( 'max-height' => 0, 'add-css' => 0, 'add-css-value' => '.my-extra{color:red}' ) );
		$css = $this->css();
		$this->assertStringNotContainsString( 'pre.aphph-container {', $css );
		$this->assertStringNotContainsString( '.my-extra', $css );
	}

	public function test_a_rebuild_with_a_new_token_removes_the_old_files_but_keeps_index_php() {
		$this->build( array( 'token' => '1700000001' ) );
		$this->build( array( 'token' => '1700000002' ) );

		$this->assertFileDoesNotExist( $this->build_dir() . '/aphph-prism-1700000001.js' );
		$this->assertFileDoesNotExist( $this->build_dir() . '/aphph-prism-1700000001.css' );
		$this->assertFileExists( $this->build_dir() . '/aphph-prism-1700000002.js' );
		$this->assertFileExists( $this->build_dir() . '/index.php' );
	}

	public function test_a_token_is_reduced_to_digits_so_it_cannot_shape_a_path() {
		$this->build( array( 'token' => '../../evil123' ) );

		$this->assertFileExists( $this->build_dir() . '/aphph-prism-123.js' );
		$this->assertSame( array( '.', '..', 'aphph-prism-123.css', 'aphph-prism-123.js', 'index.php' ), scandir( $this->build_dir() ) );
	}

	public function test_it_does_nothing_when_there_are_no_options() {
		delete_option( APHPH_OPTION );
		( new Aphph_Build() )->build_files();

		$this->assertSame( array(), glob( $this->build_dir() . '/aphph-prism-*' ) ?: array(), 'no bundle is written without options' );
	}

	public function test_saving_the_option_triggers_a_rebuild_but_other_options_do_not() {
		$this->load_admin_classes();
		new Aphph_Admin(); // registers the update_option_aphph_options hook

		update_option( APHPH_OPTION, $this->default_options( array( 'token' => '1700000003' ) ) );
		update_option( APHPH_OPTION, $this->default_options( array( 'token' => '1700000004' ) ) );
		$this->assertFileExists( $this->build_dir() . '/aphph-prism-1700000004.js' );
		$this->assertFileDoesNotExist( $this->build_dir() . '/aphph-prism-1700000003.js' );

		$before = scandir( $this->build_dir() );
		update_option( 'some_other_option', 'x' );
		update_option( 'some_other_option', 'y' );
		$this->assertSame( $before, scandir( $this->build_dir() ), 'unrelated options do not rebuild' );
	}
}
