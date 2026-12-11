/**
 * igp-loader.js: replaces <div data-ghpages="3"></div> snippets that WordPress
 * didn't render (builders' HTML elements, theme options) with the embed from
 * the REST API.
 */
'use strict';

const test = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const h = require( './helpers' );

async function withLoader( body, respond, runScripts ) {
	const p = h.page( '<!DOCTYPE html><html><body>' + body + '</body></html>', null, runScripts );
	await h.loaded( p.win );
	const calls = [];
	p.win.fetch = ( url, opts ) => {
		calls.push( { url, opts } );
		return Promise.resolve( respond( url ) );
	};
	p.win.igpLoader = { root: 'https://wp.example.org/wp-json/igp/v1/embed/' };
	let refreshed = 0;
	p.win.igpRefresh = () => refreshed++;
	h.run( p.win, 'igp-loader.js' );
	await h.tick();
	await h.tick();
	return { ...p, calls, refreshed: () => refreshed };
}

const ok = ( html ) => ( { ok: true, json: () => Promise.resolve( { html } ) } );

test( 'loads each snippet from the REST API with its options', async () => {
	const { calls, doc, refreshed } = await withLoader(
		'<div id="a" data-ghpages="3" data-mode="iframe" data-site-menu="section" data-scheme="dark"></div><div data-ghpages="docs"></div>',
		( url ) => ok( '<div class="igp-embed" data-from="' + url + '"></div>' )
	);
	assert.deepEqual( calls.map( ( c ) => c.url ), [
		'https://wp.example.org/wp-json/igp/v1/embed/3?mode=iframe&site_menu=section&scheme=dark',
		'https://wp.example.org/wp-json/igp/v1/embed/docs',
	] );
	assert.equal( calls[ 0 ].opts.credentials, 'same-origin', 'so editors see notices' );
	assert.equal( doc.querySelectorAll( '[data-ghpages]' ).length, 0 );
	assert.equal( doc.querySelectorAll( '.igp-embed' ).length, 2 );
	assert.equal( refreshed(), 2 );
} );

test( 'plain permalinks: options join with &', async () => {
	const p = h.page( '<div data-ghpages="3" data-menu="off"></div>' );
	await h.loaded( p.win );
	const urls = [];
	p.win.fetch = ( url ) => {
		urls.push( url );
		return Promise.resolve( ok( '' ) );
	};
	p.win.igpLoader = { root: 'https://wp.example.org/?rest_route=/igp/v1/embed/' };
	h.run( p.win, 'igp-loader.js' );
	assert.deepEqual( urls, [ 'https://wp.example.org/?rest_route=/igp/v1/embed/3&menu=off' ] );
} );

test( 'the embed\'s scripts run when it is inserted', async () => {
	const { win } = await withLoader( '<div data-ghpages="3"></div>', () => ok( '<div class="igp-embed"></div><script>window.ran = (window.ran || 0) + 1;</script>' ), 'dangerously' );
	assert.equal( win.ran, 1 );
} );

test( 'bad keys are never requested', async () => {
	const { calls } = await withLoader( '<div data-ghpages="../../wp/v2/users"></div><div data-ghpages=""></div>', () => ok( '' ) );
	assert.equal( calls.length, 0 );
} );

test( 'a failed request leaves the snippet in place', async () => {
	const { doc } = await withLoader( '<div data-ghpages="3"></div><div data-ghpages="4"></div>', ( url ) => (
		url.endsWith( '/3' ) ? { ok: false, json: () => Promise.reject( new Error( 'no' ) ) } : Promise.reject( new Error( 'offline' ) )
	) );
	assert.equal( doc.querySelectorAll( '[data-ghpages]' ).length, 2 );
	assert.equal( doc.querySelector( '[data-ghpages="4"]' ).hasAttribute( 'data-igp-loading' ), false, 'a network error can be retried' );
} );
