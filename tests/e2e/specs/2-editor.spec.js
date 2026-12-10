const { test, expect } = require( '@playwright/test' );
const { watchErrors, expectNoPhpErrors } = require( '../helpers' );

test.use( { storageState: '.auth/admin.json' } );

const BUTTON = '#qt_content_aphph_quicktag';

async function openNewPost( page ) {
	await page.goto( '/wp-admin/post-new.php' );
	await expect( page.locator( '#content' ) ).toBeVisible();
	await expect( page.locator( BUTTON ) ).toBeVisible();
}

test.describe( 'plain-text post editor (Text tab + Quicktags)', () => {
	test( 'the Text tab is shown with the APH Prism button, and there is no block editor', async ( { page } ) => {
		const errors = watchErrors( page );
		await openNewPost( page );
		await expectNoPhpErrors( page );

		await expect( page.locator( '#wp-content-wrap' ) ).toHaveClass( /html-active/ );
		await expect( page.locator( '.block-editor, .editor-visual-editor' ) ).toHaveCount( 0 );
		await expect( page.locator( BUTTON ) ).toHaveValue( 'APH Prism' );
		expect( errors ).toEqual( [] );
	} );

	test( 'the dialog opens with the default language and Cancel inserts nothing', async ( { page } ) => {
		await openNewPost( page );
		await page.fill( '#content', 'before' );
		await page.click( BUTTON );

		await expect( page.locator( '#aphph-editor-wrap' ) ).toBeVisible();
		await expect( page.locator( '#aphph-language' ) ).toHaveValue( 'php' );
		await expect( page.locator( '#aphph-language option[value="core"]' ) ).toHaveCount( 0 );

		await page.fill( '#aphph-editor-code', 'echo 1;' );
		await page.click( '#aphph-cancel' );
		await expect( page.locator( '#aphph-editor-wrap' ) ).toBeHidden();
		await expect( page.locator( '#content' ) ).toHaveValue( 'before' );
	} );

	test( 'Insert writes the stored markup format, escaped, and closes the dialog', async ( { page } ) => {
		const errors = watchErrors( page );
		await openNewPost( page );
		await page.fill( '#content', 'before\n' );
		await page.click( BUTTON );
		await page.selectOption( '#aphph-language', 'php' );
		await page.fill( '#aphph-editor-code', "<?php\n$x = 'a & b';\n" );
		await page.click( '#aphph-submit' );

		await expect( page.locator( '#aphph-editor-wrap' ) ).toBeHidden();
		await expect( page.locator( '#content' ) ).toHaveValue( 'before\n<pre class="lang:php">&lt;?php\n$x = \'a &amp; b\';</pre>' );
		expect( errors ).toEqual( [] );
	} );

	test( 'highlight lines, class and line number overrides end up in the class value', async ( { page } ) => {
		await openNewPost( page );
		await page.click( BUTTON );
		await page.selectOption( '#aphph-language', 'css' );
		await page.fill( '#aphph-highlight-lines', '1,3-4' );
		await page.fill( '#aphph-editor-code', 'a{}' );
		await page.click( '#aphph-other-options' );
		await page.fill( '#aphph-input-class-name', 'foo' );
		await page.check( '#aphph-overr-showln' );
		await page.selectOption( '#aphph-opt-showln', 'true' );
		await page.fill( '#aphph-start-number', '5' );
		await page.click( '#aphph-submit' );

		const content = await page.inputValue( '#content' );
		const klass = content.match( /^<pre class="([^"]+)">a\{\}<\/pre>$/ );
		expect( klass, content ).not.toBeNull();
		expect( klass[ 1 ].split( ' ' )[ 0 ], 'lang: must come first' ).toBe( 'lang:css' );
		for ( const token of [ 'mark:1,3-4', 'gutter:true', 'start:5', 'class:foo' ] ) {
			expect( klass[ 1 ].split( ' ' ), token ).toContain( token );
		}
	} );

	test( 'the selected text is replaced, an empty dialog inserts nothing, reopening inserts once', async ( { page } ) => {
		await openNewPost( page );
		await page.fill( '#content', 'aaa SELECTED bbb' );
		await page.evaluate( () => document.getElementById( 'content' ).setSelectionRange( 4, 12 ) );
		await page.click( BUTTON );
		await page.fill( '#aphph-editor-code', 'x' );
		await page.click( '#aphph-submit' );
		await expect( page.locator( '#content' ) ).toHaveValue( 'aaa <pre class="lang:php">x</pre> bbb' );

		// empty code: nothing happens
		await page.click( BUTTON );
		await page.click( '#aphph-submit' );
		await expect( page.locator( '#content' ) ).toHaveValue( 'aaa <pre class="lang:php">x</pre> bbb' );
		await page.click( '#aphph-cancel' );

		// open and close a few times, then insert: exactly once
		for ( let i = 0; i < 3; i++ ) {
			await page.click( BUTTON );
			await page.click( '#aphph-cancel' );
		}
		await page.fill( '#content', '' );
		await page.click( BUTTON );
		await page.fill( '#aphph-editor-code', 'once' );
		await page.click( '#aphph-submit' );
		expect( ( await page.inputValue( '#content' ) ).match( /<pre /g ) ).toHaveLength( 1 );
	} );

	test( 'write, publish and view: the code is highlighted on the live post', async ( { page } ) => {
		await openNewPost( page );
		await page.fill( '#title', 'E2E published post' );
		await page.click( BUTTON );
		await page.selectOption( '#aphph-language', 'php' );
		await page.fill( '#aphph-highlight-lines', '2' );
		await page.fill( '#aphph-editor-code', '<?php\necho "hi";\n$a = 1;' );
		await page.click( '#aphph-submit' );

		await page.click( '#publish' );
		const view = page.locator( '#message a', { hasText: /View post/i } );
		await expect( view ).toBeVisible();
		await page.goto( await view.getAttribute( 'href' ) );

		const block = page.locator( 'pre.aphph-container' );
		await expect( block ).toHaveCount( 1 );
		await expect( block.locator( 'code.language-php .token' ).first() ).toBeVisible();
		await expect( block.locator( '.line-highlight' ) ).toHaveCount( 1 );
		await expect( block.locator( 'code' ) ).toHaveText( '<?php\necho "hi";\n$a = 1;' );
	} );

	test( 'the comment reply box on the Comments screen has the button and inserts code', async ( { page } ) => {
		const errors = watchErrors( page );
		await page.goto( '/wp-admin/edit-comments.php' );
		await expectNoPhpErrors( page );

		const row = page.locator( '#the-comment-list tr.comment' ).first();
		await row.hover();
		await row.locator( '.row-actions .vim-r, button.vim-r' ).first().click();
		await expect( page.locator( '#replycontent' ) ).toBeVisible();
		await expect( page.locator( '#qt_replycontent_aphph_quicktag' ) ).toBeVisible();

		await page.fill( '#replycontent', 'see: ' );
		await page.click( '#qt_replycontent_aphph_quicktag' );
		await page.fill( '#aphph-editor-code', 'echo 1;' );
		await page.click( '#aphph-submit' );
		await expect( page.locator( '#replycontent' ) ).toHaveValue( 'see: <pre class="lang:php">echo 1;</pre>' );
		expect( errors.filter( ( e ) => ! /requestfailed/.test( e ) ) ).toEqual( [] );
	} );
} );
