const { test, expect } = require( '@playwright/test' );

test.describe( 'a contributor (no unfiltered_html, no settings access)', () => {
	test.use( { storageState: '.auth/contributor.json' } );

	test( 'keeps the lang: class when saving, but event handlers are stripped by WordPress', async ( { page } ) => {
		await page.goto( '/wp-admin/post-new.php' );
		await expect( page.locator( '#qt_content_aphph_quicktag' ) ).toBeVisible();

		await page.fill( '#title', 'Contributor draft' );
		await page.fill( '#content', '<pre class="lang:php mark:1 gutter:true start:5 class:foo" onmouseover="alert(1)">echo 1;</pre>' );
		await page.click( '#save-post' );
		await expect( page.locator( '#message' ) ).toBeVisible();

		const saved = await page.inputValue( '#content' );
		expect( saved ).toContain( 'class="lang:php mark:1 gutter:true start:5 class:foo"' );
		expect( saved ).not.toContain( 'onmouseover' );
	} );

	test( 'can use the dialog', async ( { page } ) => {
		await page.goto( '/wp-admin/post-new.php' );
		await page.click( '#qt_content_aphph_quicktag' );
		await page.fill( '#aphph-editor-code', 'x' );
		await page.click( '#aphph-submit' );

		await expect( page.locator( '#content' ) ).toHaveValue( '<pre class="lang:php">x</pre>' );
	} );

	test( 'cannot open the plugin settings', async ( { page } ) => {
		await page.goto( '/wp-admin/options-general.php?page=aph-prism-highlighter' );

		await expect( page.locator( 'body' ) ).toContainText( /not allowed to access this page/i );
		await expect( page.locator( '#aphph-form' ) ).toHaveCount( 0 );
	} );
} );
