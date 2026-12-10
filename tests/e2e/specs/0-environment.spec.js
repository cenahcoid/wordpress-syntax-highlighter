const { test, expect } = require( '@playwright/test' );

// Proves the matrix really runs on the PHP version it claims (the site's web server, not the WP-CLI container).
test( 'the site runs on the expected PHP and WordPress 7.2', async ( { request } ) => {
	const response = await request.get( '/' );
	const php = response.headers()[ 'x-e2e-php-version' ];
	const wp = response.headers()[ 'x-e2e-wp-version' ];

	expect( php, 'X-E2E-PHP-Version header from the mu-plugin' ).toBeTruthy();
	expect( wp ).toMatch( /^7\.2/ );
	if ( process.env.E2E_EXPECT_PHP ) {
		expect( php.startsWith( process.env.E2E_EXPECT_PHP + '.' ), `PHP ${ php } vs expected ${ process.env.E2E_EXPECT_PHP }` ).toBe( true );
	}
	console.log( `e2e environment: PHP ${ php }, WordPress ${ wp }` );
} );
