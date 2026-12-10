const { chromium } = require( '@playwright/test' );
const { login } = require( './helpers' );

/** Log in once per user and keep the cookies for the specs (.auth/ is git-ignored). */
module.exports = async ( config ) => {
	const baseURL = config.projects[ 0 ].use.baseURL;
	const browser = await chromium.launch();
	for ( const [ file, user, pass ] of [
		[ 'admin', 'admin', 'admin' ],
		[ 'contributor', 'contributor_e2e', 'contributor' ],
	] ) {
		const context = await browser.newContext( { baseURL } );
		const page = await context.newPage();
		await login( page, user, pass );
		await context.storageState( { path: `.auth/${ file }.json` } );
		await context.close();
	}
	await browser.close();
};
