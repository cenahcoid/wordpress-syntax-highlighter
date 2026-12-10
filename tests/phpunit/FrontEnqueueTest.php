<?php
/**
 * Aphph_Front::load_scripts(): the compiled files are enqueued only on single views that contain highlighted code.
 */
class FrontEnqueueTest extends Aphph_TestCase {

	private function visit( $post_id ) {
		$this->go_to( get_permalink( $post_id ) );
		( new Aphph_Front() )->load_scripts();
	}

	private function enqueued() {
		return wp_script_is( 'aphph-prism-js', 'enqueued' ) && wp_style_is( 'aphph-prism-css', 'enqueued' );
	}

	public function set_up() {
		parent::set_up();
		update_option( APHPH_OPTION, $this->default_options( array( 'token' => '1700000009' ) ) );
	}

	public function tear_down() {
		wp_dequeue_script( 'aphph-prism-js' );
		wp_dequeue_style( 'aphph-prism-css' );
		parent::tear_down();
	}

	public function test_a_post_with_code_enqueues_the_token_named_files() {
		$id = self::factory()->post->create( array( 'post_content' => '<pre class="lang:php">x</pre>' ) );
		$this->visit( $id );

		$this->assertTrue( $this->enqueued() );
		$this->assertStringContainsString( '/aphph/aphph-prism-1700000009.js', wp_scripts()->registered['aphph-prism-js']->src );
		$this->assertStringContainsString( '/aphph/aphph-prism-1700000009.css', wp_styles()->registered['aphph-prism-css']->src );
		$this->assertSame( '1700000009', (string) wp_scripts()->registered['aphph-prism-js']->ver );
		$this->assertTrue( wp_scripts()->registered['aphph-prism-js']->extra['group'] === 1, 'script is in the footer' );
	}

	public function test_missing_compiled_files_are_built_on_demand() {
		$this->assertFileDoesNotExist( $this->build_dir() . '/aphph-prism-1700000009.js' );
		$this->visit( self::factory()->post->create( array( 'post_content' => '<pre class="lang:php">x</pre>' ) ) );

		$this->assertFileExists( $this->build_dir() . '/aphph-prism-1700000009.js' );
		$this->assertFileExists( $this->build_dir() . '/aphph-prism-1700000009.css' );
	}

	public function test_a_post_without_code_enqueues_nothing() {
		$this->visit( self::factory()->post->create( array( 'post_content' => '<pre>plain</pre><p>text</p>' ) ) );

		$this->assertFalse( $this->enqueued() );
	}

	public function test_an_approved_comment_with_code_enqueues_the_files() {
		$id = self::factory()->post->create( array( 'post_content' => 'no code here' ) );
		self::factory()->comment->create( array( 'comment_post_ID' => $id, 'comment_approved' => 1, 'comment_content' => '<pre class="lang:css">a{}</pre>' ) );
		$this->visit( $id );

		$this->assertTrue( $this->enqueued() );
	}

	public function test_an_unapproved_comment_with_code_does_not() {
		$id = self::factory()->post->create( array( 'post_content' => 'no code here' ) );
		self::factory()->comment->create( array( 'comment_post_ID' => $id, 'comment_approved' => 0, 'comment_content' => '<pre class="lang:css">a{}</pre>' ) );
		$this->visit( $id );

		$this->assertFalse( $this->enqueued() );
	}

	public function test_pages_and_custom_post_types_are_handled_like_posts() {
		register_post_type( 'snippet', array( 'public' => true ) );
		$id = self::factory()->post->create( array( 'post_type' => 'snippet', 'post_content' => '<pre class="lang:php">x</pre>' ) );
		$this->visit( $id );
		$this->assertTrue( $this->enqueued() );
		unregister_post_type( 'snippet' );
	}

	public function test_the_home_page_and_archives_enqueue_nothing() {
		self::factory()->post->create( array( 'post_content' => '<pre class="lang:php">x</pre>' ) );
		$this->go_to( home_url( '/' ) );
		( new Aphph_Front() )->load_scripts();

		$this->assertFalse( $this->enqueued() );
	}

	public function test_without_a_token_nothing_is_enqueued() {
		update_option( APHPH_OPTION, $this->default_options( array( 'token' => '' ) ) );
		$this->visit( self::factory()->post->create( array( 'post_content' => '<pre class="lang:php">x</pre>' ) ) );

		$this->assertFalse( $this->enqueued() );
	}
}
