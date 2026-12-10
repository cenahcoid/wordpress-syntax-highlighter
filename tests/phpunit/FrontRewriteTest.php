<?php
/**
 * Aphph_Front: <pre class="lang:..."> in post content and comments becomes Prism markup.
 * The stored markup format is a public contract: these tests pin it down.
 */
class FrontRewriteTest extends Aphph_TestCase {

	private $post_id;

	public function set_up() {
		parent::set_up();
		update_option( APHPH_OPTION, $this->default_options() );
		$this->post_id = self::factory()->post->create( array( 'post_content' => 'x' ) );
		$this->go_to( get_permalink( $this->post_id ) );
	}

	/** Rewrite $html as the_content on a single post, with options overridden for this call. */
	private function rewrite( $html, array $options = array() ) {
		update_option( APHPH_OPTION, $this->default_options( $options ) );
		return ( new Aphph_Front() )->filter_content( $html );
	}

	public function test_a_plain_language_block_gets_the_container_line_numbers_and_a_language_class() {
		$this->assertSame(
			'<pre class="aphph-container line-numbers"><code class="language-php">echo 1;</code></pre>',
			$this->rewrite( '<pre class="lang:php">echo 1;</pre>' )
		);
	}

	public function test_whitespace_around_the_colon_is_tolerated() {
		$this->assertSame(
			'<pre class="aphph-container line-numbers"><code class="language-php">x</code></pre>',
			$this->rewrite( '<pre class="lang : php">x</pre>' )
		);
	}

	public function test_gutter_false_removes_line_numbers_and_gutter_true_adds_them() {
		$this->assertSame(
			'<pre class="aphph-container"><code class="language-css">x</code></pre>',
			$this->rewrite( '<pre class="lang:css gutter:false">x</pre>' )
		);
		$this->assertSame(
			'<pre class="aphph-container line-numbers"><code class="language-css">x</code></pre>',
			$this->rewrite( '<pre class="lang:css gutter:true">x</pre>', array( 'gutter' => 0 ) )
		);
	}

	public function test_start_adds_a_data_attribute_only_together_with_line_numbers() {
		$with = $this->rewrite( '<pre class="lang:php gutter:true start:5">x</pre>' );
		$this->assertStringContainsString( 'class="aphph-container line-numbers"', $with );
		$this->assertStringContainsString( 'data-start="5"', $with );

		$without = $this->rewrite( '<pre class="lang:php gutter:false start:5">x</pre>' );
		$this->assertStringNotContainsString( 'data-start', $without );
	}

	public function test_mark_adds_data_line_and_turns_line_numbers_off() {
		$html = $this->rewrite( '<pre class="lang:php mark:1,3-4">x</pre>' );

		$this->assertStringContainsString( 'data-line="1,3-4"', $html );
		$this->assertStringNotContainsString( 'line-numbers', $html );
	}

	public function test_class_is_added_to_the_pre_tag() {
		$this->assertSame(
			'<pre class="aphph-container line-numbers foo"><code class="language-php">x</code></pre>',
			$this->rewrite( '<pre class="lang:php class:foo">x</pre>' )
		);
	}

	public function test_a_global_class_from_the_settings_is_applied() {
		$html = $this->rewrite( '<pre class="lang:php">x</pre>', array( 'class' => 'my-global' ) );

		$this->assertStringContainsString( 'aphph-container my-global', $html );
	}

	public function test_all_options_together_match_the_documented_example() {
		$html = $this->rewrite( '<pre class="lang:php mark:1,3-4 gutter:true start:5 class:foo">x</pre>' );

		$this->assertSame( '<pre class="aphph-container foo" data-line="1,3-4"><code class="language-php">x</code></pre>', $html );
	}

	public function test_the_plain_text_blocks_have_their_own_class_and_no_line_numbers() {
		$html = $this->rewrite( '<pre class="lang:adddarkplain">x</pre>' );

		$this->assertStringContainsString( 'aphph-adddarkplain', $html );
		$this->assertStringNotContainsString( 'line-numbers', $html );
		$this->assertStringNotContainsString( 'language-', $html );
	}

	public function test_code_is_left_exactly_as_stored_including_dollar_and_backslash_sequences() {
		$code = "&lt;?php\n\$a = '\$1 \\1 \$2 \${3}';\n";
		$html = $this->rewrite( '<pre class="lang:php">' . $code . '</pre>' );

		$this->assertStringContainsString( '<code class="language-php">' . $code . '</code></pre>', $html );
	}

	/** A browser drops ONE newline right after <pre>; once <code> sits in between it would show as an empty first line. */
	public function test_one_leading_newline_after_the_pre_tag_is_dropped_like_a_browser_does() {
		$this->assertSame(
			'<pre class="aphph-container line-numbers"><code class="language-shell">first' . "\n" . 'second</code></pre>',
			$this->rewrite( "<pre class=\"lang:shell\">\nfirst\nsecond</pre>" )
		);
		$this->assertStringContainsString( '<code class="language-shell">first', $this->rewrite( "<pre class=\"lang:shell\">\r\nfirst</pre>" ), 'CRLF too' );
	}

	public function test_only_one_leading_newline_is_dropped_so_intentional_blank_lines_stay() {
		$html = $this->rewrite( "<pre class=\"lang:shell\">\n\nfirst</pre>" );

		$this->assertStringContainsString( '<code class="language-shell">' . "\n" . 'first', $html );
	}

	public function test_code_without_a_leading_newline_is_untouched() {
		$this->assertStringContainsString( '<code class="language-shell">first', $this->rewrite( '<pre class="lang:shell">first</pre>' ) );
		$this->assertStringContainsString( '<code class="language-shell">  indented', $this->rewrite( '<pre class="lang:shell">  indented</pre>' ) );
	}

	public function test_several_blocks_are_rewritten_independently() {
		$html = $this->rewrite( "<p>a</p><pre class=\"lang:php\">1</pre>\n<p>b</p><pre class=\"lang:css gutter:false\">2</pre>" );

		$this->assertStringContainsString( '<pre class="aphph-container line-numbers"><code class="language-php">1</code></pre>', $html );
		$this->assertStringContainsString( '<pre class="aphph-container"><code class="language-css">2</code></pre>', $html );
		$this->assertStringContainsString( '<p>a</p>', $html );
		$this->assertStringContainsString( '<p>b</p>', $html );
	}

	public function test_pre_tags_without_the_lang_class_are_left_alone() {
		foreach ( array( '<pre>x</pre>', '<pre class="other">x</pre>', '<pre class="language-php">x</pre>', '<p class="lang:php">x</p>' ) as $html ) {
			$this->assertSame( $html, $this->rewrite( $html ) );
		}
	}

	public function test_values_are_reduced_to_safe_characters() {
		$html = $this->rewrite( '<pre class="lang:php;alert(1) class:foo\\bar$1 mark:1;x,2 start:9x">x</pre>' );

		// Only the characters the tokens need may reach the attributes of the tags we write
		$this->assertSame( 1, preg_match( '/^<pre class="([^"]*)"( data-line="([^"]*)")?><code class="([^"]*)">/', $html, $m ), $html );
		foreach ( array( $m[1], $m[3], $m[4] ) as $value ) {
			$this->assertMatchesRegularExpression( '/^[A-Za-z0-9_ ,\-]*$/', $value );
		}
		$this->assertStringContainsString( 'language-phpalert1', $html );
		$this->assertStringContainsString( 'data-line="1,2"', $html );
	}

	public function test_malformed_class_values_do_not_raise_warnings() {
		// A PHP warning or notice fails the test (see phpunit.xml.dist)
		foreach ( array( 'lang:', 'lang', 'lang:php class', 'lang:php mark:', 'lang:php start:', 'lang:php :::', 'lang:php gutter', 'lang:php  ' ) as $class ) {
			$this->assertIsString( $this->rewrite( '<pre class="' . $class . '">x</pre>' ), $class );
		}
	}

	public function test_single_quoted_class_attributes_work_too() {
		$this->assertStringContainsString( 'language-php', $this->rewrite( "<pre class='lang:php'>x</pre>" ) );
	}

	public function test_nothing_is_rewritten_outside_singular_views() {
		$this->go_to( home_url( '/' ) );
		$html = '<pre class="lang:php">x</pre>';

		$this->assertFalse( is_singular() );
		$this->assertSame( $html, $this->rewrite( $html ) );
	}

	public function test_the_plugin_hooks_into_the_content_filter() {
		$post = self::factory()->post->create( array( 'post_content' => '<pre class="lang:php">y</pre>' ) );
		$this->go_to( get_permalink( $post ) );
		$out = apply_filters( 'the_content', get_post_field( 'post_content', $post ) );

		$this->assertStringContainsString( 'language-php', $out );
	}

	public function test_comments_are_rewritten_on_singular_views_without_any_prior_enqueue() {
		// Block themes render comments before wp_enqueue_scripts runs, so this must not depend on it
		update_option( APHPH_OPTION, $this->default_options() );
		$out = ( new Aphph_Front() )->filter_comments( '<pre class="lang:css">a{}</pre>' );

		$this->assertSame( '<pre class="aphph-container line-numbers"><code class="language-css">a{}</code></pre>', $out );
	}

	public function test_comments_are_not_rewritten_outside_singular_views() {
		$this->go_to( home_url( '/' ) );
		update_option( APHPH_OPTION, $this->default_options() );

		$this->assertSame( '<pre class="lang:css">a{}</pre>', ( new Aphph_Front() )->filter_comments( '<pre class="lang:css">a{}</pre>' ) );
	}
}
