const { test, expect } = require( '@playwright/test' );
const { watchErrors, expectNoPhpErrors } = require( '../helpers' );

test.use( { storageState: '.auth/admin.json' } );
test.describe.configure( { mode: 'serial' } );

const SETTINGS = '/wp-admin/options-general.php?page=aph-prism-highlighter';

async function compiledUrls( request ) {
	const html = await ( await request.get( '/?name=e2e-python' ) ).text();
	return {
		js: ( html.match( /src=['"]([^'"]*\/aphph\/aphph-prism-\d+\.js)/ ) || [] )[ 1 ],
		css: ( html.match( /href=['"]([^'"]*\/aphph\/aphph-prism-\d+\.css)/ ) || [] )[ 1 ],
	};
}

test.describe( 'settings page', () => {
	test( 'renders completely without PHP or JS errors', async ( { page } ) => {
		const errors = watchErrors( page );
		await page.goto( SETTINGS );
		await expectNoPhpErrors( page );

		await expect( page.locator( 'h1' ) ).toContainText( 'APH Prism Highlighter' );
		await expect( page.locator( '#opt-aphph-default-lang' ) ).toHaveValue( 'php' );
		await expect( page.locator( '[name="aphph_options[theme]"]' ) ).toHaveValue( 'default' );
		await expect( page.getByRole( 'button', { name: 'Save Changes' } ) ).toBeVisible();
		await expect( page.getByRole( 'button', { name: 'Restore to Defaults' } ) ).toBeVisible();
		expect( errors ).toEqual( [] );
	} );

	test( 'the plugins list has a Settings link', async ( { page } ) => {
		await page.goto( '/wp-admin/plugins.php' );

		await expect( page.locator( 'tr[data-slug="aph-prism-syntax-highlighter"] a[href*="aph-prism-highlighter"], tr[data-plugin$="aph-prism-highlighter.php"] a[href*="options-general.php?page=aph-prism-highlighter"]' ).first() ).toBeVisible();
	} );

	test( 'adding Python and Ruby, a theme and the language label rebuilds the bundle and highlights them', async ( { page, request } ) => {
		const before = await compiledUrls( request );
		await page.goto( SETTINGS );

		await page.click( 'text=Add Language' );
		for ( const id of [ 'python', 'ruby' ] ) {
			await page.locator( `#aphph-langlist-${ id }` ).check( { force: true } );
		}
		await page.selectOption( '[name="aphph_options[theme]"]', 'okaidia' );
		await page.getByLabel( 'Show language title to each code block container' ).check();
		await Promise.all( [ page.waitForURL( /settings-updated|aph-prism-highlighter/ ), page.getByRole( 'button', { name: 'Save Changes' } ).click() ] );

		await expectNoPhpErrors( page );
		await expect( page.locator( '.notice-success, #setting-error-settings_updated' ).first() ).toContainText( 'Settings saved' );
		await expect( page.locator( '#opt-aphph-default-lang option', { hasText: 'Python' } ) ).toHaveCount( 1 );
		await expect( page.locator( '#opt-aphph-default-lang option', { hasText: 'Ruby' } ) ).toHaveCount( 1 );

		// a new token = new file names; the old build is gone
		const after = await compiledUrls( request );
		expect( after.js ).toBeTruthy();
		expect( after.js ).not.toBe( before.js );
		// WordPress's .htaccess answers unknown paths with the home page (200), so check what is served, not the status
		const old = await request.get( before.js );
		expect( old.headers()[ 'content-type' ] ).not.toMatch( /javascript/ );
		expect( await old.text() ).not.toContain( 'Prism' );
		expect( ( await request.get( after.js ) ).status() ).toBe( 200 );
		expect( await ( await request.get( after.css ) ).text() ).toContain( 'okaidia' );

		// and the front end now highlights them, with the language label from the toolbar plugin
		await page.goto( '/?name=e2e-python' );
		await expect( page.locator( 'code.language-python .token' ).first() ).toBeVisible();
		await expect( page.locator( 'code.language-ruby .token' ).first() ).toBeVisible();
		await expect( page.locator( '.toolbar-item span', { hasText: 'Python' } ) ).toBeVisible();
		await expect( page.locator( '.toolbar-item span', { hasText: 'Ruby' } ) ).toBeVisible();
	} );

	test( 'the new languages are offered in the editor dialog', async ( { page } ) => {
		await page.goto( '/wp-admin/post-new.php' );
		await page.click( '#qt_content_aphph_quicktag' );

		await expect( page.locator( '#aphph-language option[value="python"]' ) ).toHaveCount( 1 );
		await expect( page.locator( '#aphph-language option[value="ruby"]' ) ).toHaveCount( 1 );
	} );

	test( 'Restore to Defaults brings the original selection back', async ( { page, request } ) => {
		page.on( 'dialog', ( d ) => d.accept() );
		await page.goto( SETTINGS );
		await Promise.all( [ page.waitForNavigation(), page.getByRole( 'button', { name: 'Restore to Defaults' } ).click() ] );
		await expectNoPhpErrors( page );

		await expect( page.locator( '[name="aphph_options[theme]"]' ) ).toHaveValue( 'default' );
		await expect( page.locator( '#opt-aphph-default-lang option', { hasText: 'Python' } ) ).toHaveCount( 0 );
		await page.goto( '/?name=e2e-python' );
		await expect( page.locator( 'pre.aphph-container .token' ) ).toHaveCount( 0 );
		expect( ( await compiledUrls( request ) ).js ).toBeTruthy();
	} );
} );
