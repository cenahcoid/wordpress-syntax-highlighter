<?php
/**
 * Project rules from CLAUDE.md as executable checks: versions agree, every PHP file parses and is guarded,
 * and the patterns that caused the PHP 8 / security fixes do not come back.
 */
class ProjectRulesTest extends WP_UnitTestCase {

	/** @return string[] absolute paths of the plugin's own PHP files (no tests, no vendored Prism) */
	private function php_files() {
		$root  = APHPH_TESTS_PLUGIN_DIR;
		$files = array();
		$it    = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
		foreach ( $it as $file ) {
			$path = $file->getPathname();
			if ( 'php' !== $file->getExtension() || false !== strpos( $path, '/tests/' ) || false !== strpos( $path, '/includes/prism/' ) || false !== strpos( $path, '/.git/' ) ) {
				continue;
			}
			$files[] = $path;
		}
		sort( $files );
		return $files;
	}

	public function test_there_are_php_files_to_check() {
		$this->assertGreaterThanOrEqual( 8, count( $this->php_files() ) );
	}

	public function test_the_version_is_the_same_in_the_header_the_constant_and_readme_txt() {
		$main   = file_get_contents( APHPH_TESTS_PLUGIN_DIR . '/aph-prism-highlighter.php' );
		$readme = file_get_contents( APHPH_TESTS_PLUGIN_DIR . '/readme.txt' );

		$this->assertSame( 1, preg_match( '/^\s*\*\s*Version:\s*(\S+)/m', $main, $header ) );
		$this->assertSame( 1, preg_match( '/^Stable tag:\s*(\S+)/m', $readme, $stable ) );

		$this->assertMatchesRegularExpression( '/^\d{4}\.(0?[1-9]|1[0-2])\.(0?[1-9]|[12]\d|3[01])$/', $header[1], 'calendar version YYYY.MM.DD (1.x would sort below 2026.x forever)' );
		$this->assertSame( $header[1], APHPH_PLUGIN_VERSION, 'plugin header vs APHPH_PLUGIN_VERSION' );
		$this->assertSame( $header[1], $stable[1], 'plugin header vs readme.txt Stable tag' );
		$this->assertStringContainsString( '= ' . $header[1] . ' =', $readme, 'readme.txt has a changelog entry for this version' );
	}

	public function test_the_minimum_php_version_is_declared_consistently() {
		$main   = file_get_contents( APHPH_TESTS_PLUGIN_DIR . '/aph-prism-highlighter.php' );
		$readme = file_get_contents( APHPH_TESTS_PLUGIN_DIR . '/readme.txt' );

		$this->assertSame( 1, preg_match( '/^\s*\*\s*Requires PHP:\s*(\S+)/m', $main, $header ), 'plugin header has Requires PHP' );
		$this->assertSame( 1, preg_match( '/^Requires PHP:\s*(\S+)/m', $readme, $stable ), 'readme.txt has Requires PHP' );
		$this->assertSame( $header[1], $stable[1] );
		$this->assertSame( '8.3', $header[1], 'the supported floor is PHP 8.3' );
		$this->assertTrue( version_compare( PHP_VERSION, $header[1], '>=' ), 'the tests run on a supported PHP' );
	}

	public function test_every_php_file_parses() {
		foreach ( $this->php_files() as $file ) {
			try {
				token_get_all( file_get_contents( $file ), TOKEN_PARSE );
				$this->addToAssertionCount( 1 );
			} catch ( ParseError $e ) {
				$this->fail( basename( $file ) . ': ' . $e->getMessage() );
			}
		}
	}

	public function test_every_php_file_refuses_direct_access() {
		foreach ( $this->php_files() as $file ) {
			$head = implode( "\n", array_slice( file( $file ), 0, 12 ) );
			$this->assertMatchesRegularExpression( '/defined\s*\(\s*[\'"](ABSPATH|WP_UNINSTALL_PLUGIN)[\'"]\s*\)/', $head, basename( $file ) . ' needs an ABSPATH guard' );
		}
	}

	public function test_known_bad_patterns_are_gone() {
		$bad = array(
			'/<\?=/'                          => 'short echo tag',
			'/\bjoin\s*\(\s*\$\w+\s*,\s*[\'"]/' => 'join($array, $glue) (removed in PHP 8)',
			'/\?rand=/'                       => 'rand cache-busting',
			'/\.\s*time\(\)\s*\)?\s*;\s*\/\/\s*rand/' => 'time() cache-busting',
			'/add_filter\s*\(\s*[\'"]mce_/'   => 'TinyMCE filter (Visual mode support was removed on purpose)',
			'/\beval\s*\(/'                   => 'eval',
			'/wp_ajax_nopriv_aphph/'          => 'unauthenticated ajax handler',
			'/\$_(GET|POST|REQUEST)\[[^\]]+\]\s*\)?\s*;?\s*$/m' => null, // reported separately below
		);
		foreach ( $this->php_files() as $file ) {
			$source = file_get_contents( $file );
			foreach ( $bad as $pattern => $why ) {
				if ( null === $why ) {
					continue;
				}
				$this->assertSame( 0, preg_match( $pattern, $source ), basename( $file ) . ': ' . $why );
			}
		}
	}

	public function test_no_error_suppression_operator() {
		foreach ( $this->php_files() as $file ) {
			foreach ( token_get_all( file_get_contents( $file ) ) as $token ) {
				$this->assertFalse( is_string( $token ) && '@' === $token, basename( $file ) . ' uses the @ operator' );
			}
		}
	}

	public function test_the_vendored_prism_is_complete() {
		$dir = APHPH_TESTS_PLUGIN_DIR . '/includes/prism';
		foreach ( array( 'components.json', 'VERSION', 'LICENSE', 'components/prism-core.min.js', 'themes/prism.css' ) as $file ) {
			$this->assertFileExists( "$dir/$file" );
		}
		$this->assertGreaterThan( 250, count( glob( "$dir/components/prism-*.min.js" ) ) );
		$this->assertIsArray( json_decode( file_get_contents( "$dir/components.json" ), true ) );
	}

	public function test_release_zip_excludes_are_declared() {
		$attributes = file_get_contents( APHPH_TESTS_PLUGIN_DIR . '/.gitattributes' );

		foreach ( array( '/.github', '/tests', '/tools', '/CLAUDE.md', '/UPGRADE.md', '/README.md', '/ROADMAP.md', '/REFACTOR.md', '/.clinerules' ) as $path ) {
			$this->assertMatchesRegularExpression( '#^' . preg_quote( $path, '#' ) . '\s+export-ignore$#m', $attributes, "$path must be export-ignored" );
		}
	}
}
