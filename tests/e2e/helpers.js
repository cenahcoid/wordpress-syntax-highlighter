const { expect } = require( '@playwright/test' );

/** Collect JS errors and failed requests on a page. Call before navigating. */
function watchErrors( page ) {
	const errors = [];
	page.on( 'pageerror', ( e ) => errors.push( 'pageerror: ' + e.message ) );
	page.on( 'console', ( m ) => {
		if ( m.type() === 'error' ) {
			errors.push( 'console.error: ' + m.text() );
		}
	} );
	page.on( 'requestfailed', ( r ) => errors.push( 'requestfailed: ' + r.url() ) );
	return errors;
}

/** WP_DEBUG_DISPLAY is on, so PHP problems show up in the page. */
async function expectNoPhpErrors( page ) {
	const text = await page.locator( 'body' ).innerText();
	expect( text, 'PHP error text on the page' ).not.toMatch( /(Fatal error|Parse error|Warning|Notice|Deprecated):.* in \/.*\.php/ );
}

async function login( page, user, password ) {
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', user );
	await page.fill( '#user_pass', password );
	await Promise.all( [ page.waitForURL( /wp-admin/ ), page.click( '#wp-submit' ) ] );
}

module.exports = { watchErrors, expectNoPhpErrors, login };
