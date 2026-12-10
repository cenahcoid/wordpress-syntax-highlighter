<?php
/**
 * What WordPress itself lets through for each kind of author. The plugin relies on core's kses; these tests prove it:
 * the lang: class survives for authors, event handlers do not, and anonymous commenters cannot post <pre> at all.
 */
class RoleSecurityTest extends Aphph_TestCase {

	const CODE = '<pre class="lang:php mark:1 gutter:true start:5 class:foo">&lt;?php echo 1;</pre>';
	const EVIL = '<pre class="lang:php" onmouseover="alert(1)" onclick="x()">x</pre>';

	private function save_post_as( $role ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
		$id = wp_insert_post( array( 'post_title' => "by $role", 'post_status' => 'draft', 'post_content' => self::CODE . "\n" . self::EVIL ), true );
		$this->assertIsInt( $id );
		return get_post_field( 'post_content', $id );
	}

	/** @dataProvider roles_without_unfiltered_html */
	public function test_authors_without_unfiltered_html_keep_the_lang_class_but_lose_event_handlers( $role ) {
		$this->assertFalse( user_can( self::factory()->user->create( array( 'role' => $role ) ), 'unfiltered_html' ) );
		$content = $this->save_post_as( $role );

		$this->assertStringContainsString( self::CODE, $content, 'class="lang:… mark:… gutter:… start:… class:…" survives' );
		$this->assertStringNotContainsString( 'onmouseover', $content );
		$this->assertStringNotContainsString( 'onclick', $content );
	}

	public function roles_without_unfiltered_html() {
		return array(
			'author'      => array( 'author' ),
			'contributor' => array( 'contributor' ),
		);
	}

	/** Administrators and editors are trusted by WordPress on a single site; nothing is stripped. */
	public function test_trusted_roles_keep_their_html_as_wordpress_intends() {
		if ( is_multisite() ) {
			$this->markTestSkipped( 'On multisite only super admins have unfiltered_html.' );
		}
		foreach ( array( 'administrator', 'editor' ) as $role ) {
			$this->assertStringContainsString( self::CODE, $this->save_post_as( $role ), $role );
		}
	}

	public function test_anonymous_commenters_cannot_post_pre_at_all() {
		wp_set_current_user( 0 );
		$id = wp_new_comment(
			array(
				'comment_post_ID'      => self::factory()->post->create(),
				'comment_author'       => 'anon',
				'comment_author_email' => 'anon@example.org',
				'comment_author_url'   => '',
				'comment_content'      => self::CODE . self::EVIL . '<a href="/x" onclick="y()">l</a>',
				'comment_type'         => 'comment',
				'comment_parent'       => 0,
			),
			true
		);
		$this->assertIsInt( $id );
		$stored = get_comment( $id )->comment_content;

		$this->assertStringNotContainsString( '<pre', $stored );
		$this->assertStringNotContainsString( 'onmouseover', $stored );
		$this->assertStringNotContainsString( 'onclick', $stored );
		$this->assertStringNotContainsString( 'lang:', $stored );
	}

	public function test_the_default_comment_allow_list_has_no_pre() {
		$this->assertArrayNotHasKey( 'pre', wp_kses_allowed_html( 'pre_comment_content' ) );
	}
}
