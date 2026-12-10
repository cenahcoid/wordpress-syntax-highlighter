const { test, expect } = require( '@playwright/test' );
const { watchErrors, expectNoPhpErrors } = require( '../helpers' );

test.describe( 'front end, classic theme', () => {
	test( 'a post with code is highlighted by Prism in the browser', async ( { page } ) => {
		const errors = watchErrors( page );
		await page.goto( '/?name=e2e-code' );
		await expectNoPhpErrors( page );

		const blocks = page.locator( '.entry-content pre.aphph-container' );
		await expect( blocks ).toHaveCount( 5 );
		await expect( blocks.nth( 0 ).locator( 'code .token' ).first() ).toBeVisible();

		// 0: lang:php mark:2 class:foo  -> marked line, extra class, no line numbers
		await expect( blocks.nth( 0 ) ).toHaveClass( /\bfoo\b/ );
		await expect( blocks.nth( 0 ) ).toHaveAttribute( 'data-line', '2' );
		await expect( blocks.nth( 0 ).locator( '.line-highlight' ) ).toHaveCount( 1 );
		await expect( blocks.nth( 0 ) ).not.toHaveClass( /line-numbers/ );

		// 1: lang:css -> line numbers from the default settings, one row per line
		await expect( blocks.nth( 1 ) ).toHaveClass( /line-numbers/ );
		await expect( blocks.nth( 1 ).locator( '.line-numbers-rows > span' ) ).toHaveCount( 2 );
		await expect( blocks.nth( 1 ).locator( 'code .token' ).first() ).toBeVisible();

		// 2: lang:php gutter:true start:5
		await expect( blocks.nth( 2 ) ).toHaveAttribute( 'data-start', '5' );
		await expect( blocks.nth( 2 ).locator( '.line-numbers-rows > span' ) ).toHaveCount( 3 );

		// 3: the plugin's own plain text block: styled by our CSS, never tokenised
		await expect( blocks.nth( 3 ) ).toHaveClass( /aphph-adddarkplain/ );
		await expect( blocks.nth( 3 ).locator( '.token' ) ).toHaveCount( 0 );
		await expect( blocks.nth( 3 ) ).toHaveCSS( 'background-color', 'rgb(19, 19, 19)' );

		// 4: gutter:false
		await expect( blocks.nth( 4 ) ).not.toHaveClass( /line-numbers/ );
		await expect( blocks.nth( 4 ).locator( 'code .token' ).first() ).toBeVisible();

		expect( errors ).toEqual( [] );
	} );

	test( 'highlighting never changes the code that is displayed', async ( { page } ) => {
		await page.goto( '/?name=e2e-code' );
		const blocks = page.locator( '.entry-content pre.aphph-container' );
		await expect( blocks.nth( 0 ).locator( 'code .token' ).first() ).toBeVisible();

		await expect( blocks.nth( 0 ).locator( 'code' ) ).toHaveText( "<?php\n$code = 'example';\necho $code;\n" );
		await expect( blocks.nth( 1 ).locator( 'code' ) ).toHaveText( 'a { color: red; }\nb { color: blue; }' );
	} );

	test( 'the server output already has the rewritten markup and the compiled files load', async ( { page, request } ) => {
		const response = await request.get( '/?name=e2e-code' );
		const html = await response.text();

		expect( html ).toContain( '<pre class="aphph-container foo" data-line="2"><code class="language-php">' );
		expect( html ).not.toMatch( /<pre class="lang:/ );

		const js = html.match( /src=['"]([^'"]*\/aphph\/aphph-prism-\d+\.js[^'"]*)['"]/ );
		const css = html.match( /href=['"]([^'"]*\/aphph\/aphph-prism-\d+\.css[^'"]*)['"]/ );
		expect( js, 'compiled js is enqueued' ).not.toBeNull();
		expect( css, 'compiled css is enqueued' ).not.toBeNull();
		for ( const [ url, type ] of [ [ js[ 1 ], /javascript/ ], [ css[ 1 ], /css/ ] ] ) {
			const asset = await request.get( url );
			expect( asset.status(), url ).toBe( 200 );
			expect( asset.headers()[ 'content-type' ], url ).toMatch( type );
			expect( ( await asset.body() ).length, url ).toBeGreaterThan( 1000 );
		}
		// the build is a static file next to an index.php guard, not a PHP-generated response
		const guard = await request.get( '/wp-content/uploads/aphph/index.php' );
		expect( ( await guard.text() ).trim() ).toBe( '' );
	} );

	test( 'without JavaScript the code is still there, readable and escaped', async ( { browser } ) => {
		const context = await browser.newContext( { javaScriptEnabled: false } );
		const page = await context.newPage();
		await page.goto( '/?name=e2e-code' );

		await expect( page.locator( 'pre.aphph-container code' ).first() ).toContainText( "$code = 'example';" );
		await expect( page.locator( 'pre.aphph-container .token' ) ).toHaveCount( 0 );
		await context.close();
	} );

	test( 'a post without code loads no plugin files', async ( { page } ) => {
		await page.goto( '/?name=e2e-plain' );
		await expectNoPhpErrors( page );

		expect( await page.content() ).not.toContain( 'aphph-prism' );
		await expect( page.locator( 'pre' ) ).toHaveText( 'just a pre' );
	} );

	test( 'the home page (not a single view) is left untouched', async ( { page, request } ) => {
		const html = await ( await request.get( '/' ) ).text();

		expect( html ).not.toContain( 'aphph-prism' );
		expect( html ).toContain( '<pre class="lang:php' );
		await page.goto( '/' );
		await expectNoPhpErrors( page );
	} );

	test( 'a languages that is not selected is shown as plain code', async ( { page } ) => {
		await page.goto( '/?name=e2e-python' );

		await expect( page.locator( 'pre.aphph-container code.language-python' ) ).toBeVisible();
		await expect( page.locator( 'pre.aphph-container .token' ) ).toHaveCount( 0 );
	} );
} );

test.describe( 'comments', () => {
	test( 'a trusted comment with code is highlighted (classic theme)', async ( { page } ) => {
		const errors = watchErrors( page );
		await page.goto( '/?name=e2e-comments' );

		const block = page.locator( '.comment-content pre.aphph-container' );
		await expect( block ).toHaveCount( 1 );
		await expect( block.locator( 'code.language-css .token' ).first() ).toBeVisible();
		expect( errors ).toEqual( [] );
	} );

	test( 'a trusted comment with code is highlighted in a block theme too', async ( { page } ) => {
		await page.goto( '/?name=e2e-comments&e2e_theme=block' );

		const block = page.locator( '.wp-block-comment-content pre.aphph-container' );
		await expect( block ).toHaveCount( 1 );
		await expect( block.locator( 'code.language-css .token' ).first() ).toBeVisible();
	} );

	test( 'a visitor cannot post <pre> or event handlers in a comment', async ( { page } ) => {
		await page.goto( '/?name=e2e-comments' );
		await page.fill( '#author', 'Visitor' );
		await page.fill( '#email', 'visitor@example.org' );
		await page.fill( '#comment', 'Hi <pre class="lang:php" onmouseover="window.__pwned=1">evil()</pre> <a href="/x" onclick="window.__pwned=1">link</a>' );
		await Promise.all( [ page.waitForURL( /#comment-\d+/ ), page.click( '#submit' ) ] );

		const comments = page.locator( '.comment-content' );
		await expect( comments ).toHaveCount( 2 );
		await expect( comments.last().locator( 'pre' ) ).toHaveCount( 0 );
		await expect( page.locator( '[onmouseover], [onclick]' ) ).toHaveCount( 0 );
		expect( await page.evaluate( () => window.__pwned ) ).toBeUndefined();
	} );
} );
