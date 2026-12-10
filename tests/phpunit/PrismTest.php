<?php
/**
 * Aphph_Prism: language list, dependencies, load order and migration of ids from older versions.
 */
class PrismTest extends Aphph_TestCase {

	public function test_version_comes_from_the_version_file() {
		$this->assertMatchesRegularExpression( '/^\d+\.\d+\.\d+$/', Aphph_Prism::version() );
		$this->assertSame( trim( file_get_contents( APHPH_PLUGIN_PATH . '/includes/prism/VERSION' ) ), Aphph_Prism::version() );
	}

	public function test_languages_lists_core_first_prism_languages_and_the_custom_plain_ones_last() {
		$languages = Aphph_Prism::languages();
		$ids       = array_keys( $languages );

		$this->assertSame( 'core', $ids[0] );
		$this->assertSame( array( 'adddarkplain', 'addlightplain' ), array_slice( $ids, -2 ) );
		$this->assertGreaterThan( 250, count( $ids ) );
		$this->assertSame( 'PHP', $languages['php'] );
		$this->assertSame( 'Dark Plain', $languages['adddarkplain'] );
	}

	public function test_every_listed_language_has_its_prism_file() {
		foreach ( Aphph_Prism::languages() as $id => $title ) {
			if ( Aphph_Prism::is_custom( $id ) ) {
				continue; // CSS only, no Prism file
			}
			$this->assertFileExists( Aphph_Prism::dir() . "components/prism-$id.min.js", "language $id" );
			$this->assertNotSame( '', $title, "language $id has a title" );
		}
	}

	public function test_title_falls_back_to_the_id_for_unknown_languages() {
		$this->assertSame( 'PHP', Aphph_Prism::title( 'php' ) );
		$this->assertSame( 'no-such-lang', Aphph_Prism::title( 'no-such-lang' ) );
	}

	public function test_is_builtin_and_is_custom() {
		$this->assertTrue( Aphph_Prism::is_builtin( 'php' ) );
		$this->assertFalse( Aphph_Prism::is_builtin( 'core' ) );
		$this->assertFalse( Aphph_Prism::is_builtin( 'adddarkplain' ) );
		$this->assertFalse( Aphph_Prism::is_builtin( array( 'php' ) ) );
		$this->assertTrue( Aphph_Prism::is_custom( 'addlightplain' ) );
		$this->assertFalse( Aphph_Prism::is_custom( 'php' ) );
	}

	public function test_themes_have_a_css_file() {
		$themes = Aphph_Prism::themes();
		$this->assertCount( 8, $themes );
		foreach ( array_keys( $themes ) as $id ) {
			$file = 'default' === $id ? 'prism.css' : "prism-$id.css";
			$this->assertFileExists( Aphph_Prism::dir() . "themes/$file", "theme $id" );
		}
	}

	public function test_php_pulls_in_markup_and_markup_templating_in_order() {
		$resolved = Aphph_Prism::resolve( array( 'php' ) );

		$this->assertContains( 'markup', $resolved );
		$this->assertContains( 'markup-templating', $resolved );
		$this->assertLessThan( array_search( 'markup-templating', $resolved, true ), array_search( 'markup', $resolved, true ) );
		$this->assertLessThan( array_search( 'php', $resolved, true ), array_search( 'markup-templating', $resolved, true ) );
	}

	public function test_resolve_does_not_duplicate_and_ignores_unknown_and_non_string_ids() {
		$resolved = Aphph_Prism::resolve( array( 'php', 'php', 'markup', 'nope', 'core', 'adddarkplain', 42, array( 'x' ) ) );

		$this->assertSame( $resolved, array_values( array_unique( $resolved ) ) );
		$this->assertNotContains( 'nope', $resolved );
		$this->assertNotContains( 'core', $resolved );
		$this->assertNotContains( 'adddarkplain', $resolved );
	}

	public function test_resolve_with_nothing_selected_is_empty() {
		$this->assertSame( array(), Aphph_Prism::resolve( array() ) );
		$this->assertSame( array(), Aphph_Prism::resolve( 'not-an-array-of-languages-but-a-string' ) );
	}

	/**
	 * The property the build relies on: for EVERY language, everything it requires is loaded before it,
	 * and what it extends ("modify") or optionally uses is loaded before it when present.
	 */
	public function test_every_language_resolves_with_its_dependencies_first() {
		$data = json_decode( file_get_contents( Aphph_Prism::dir() . 'components.json' ), true );
		$this->assertIsArray( $data['languages'] );

		foreach ( $data['languages'] as $id => $def ) {
			if ( 'meta' === $id ) {
				continue;
			}
			$resolved = Aphph_Prism::resolve( array( $id ) );
			$position = array_flip( $resolved );

			$this->assertArrayHasKey( $id, $position, "$id is in its own result" );
			foreach ( (array) ( $def['require'] ?? array() ) as $dep ) {
				$this->assertArrayHasKey( $dep, $position, "$id requires $dep" );
				$this->assertLessThan( $position[ $id ], $position[ $dep ], "$dep must load before $id" );
			}
		}
	}

	/** Selecting all languages together must keep every pairwise requirement in order. */
	public function test_all_languages_together_keep_every_requirement_in_order() {
		$ids      = array_values( array_filter( array_keys( Aphph_Prism::languages() ), array( 'Aphph_Prism', 'is_builtin' ) ) );
		$resolved = Aphph_Prism::resolve( $ids );
		$position = array_flip( $resolved );
		$data     = json_decode( file_get_contents( Aphph_Prism::dir() . 'components.json' ), true );

		$this->assertCount( count( $ids ), $resolved );
		foreach ( $data['languages'] as $id => $def ) {
			if ( 'meta' === $id ) {
				continue;
			}
			foreach ( array_merge( (array) ( $def['require'] ?? array() ), (array) ( $def['optional'] ?? array() ), (array) ( $def['modify'] ?? array() ) ) as $dep ) {
				if ( isset( $position[ $dep ] ) ) {
					$this->assertLessThan( $position[ $id ], $position[ $dep ], "$dep must load before $id" );
				}
			}
		}
	}

	public function test_requirements_lists_the_direct_requires_for_the_settings_page() {
		$requirements = Aphph_Prism::requirements();

		$this->assertSame( array( 'require' => array( 'markup-templating' ) ), $requirements['php'] );
		$this->assertSame( array( 'require' => array() ), $requirements['markup'] );
		$this->assertArrayNotHasKey( 'meta', $requirements );
	}

	public function test_migrate_renames_drops_unknown_and_keeps_core_first() {
		$this->assertSame(
			array( 'core', 'pug', 'php', 'adddarkplain' ),
			Aphph_Prism::migrate( array( 'core', 'jade', 'php', 'nope', 'adddarkplain', 'php' ) )
		);
		$this->assertSame( array( 'core' ), Aphph_Prism::migrate( array() ) );
		$this->assertSame( array( 'core', 'css' ), Aphph_Prism::migrate( array( 'css', 7, null, array( 'x' ) ) ) );
		$this->assertSame( array( 'core' ), Aphph_Prism::migrate( null ) );
	}
}
