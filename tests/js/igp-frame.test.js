/**
 * igp-frame.js: runs on the WordPress page. It sizes auto-height frames from
 * their messages, sends them the theme and light/dark mode, attaches Isolated
 * embeds added later, and drives the section menu and sticky menu bars.
 */
'use strict';

const test = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const h = require( './helpers' );

function frameHtml( id, attrs = '' ) {
	return '<div class="igp-embed igp-embed--iframe igp-embed-' + id + '" data-igp-source="' + id + '" data-igp-blend="balanced"' + attrs + '>'
		+ '<iframe class="igp-frame" src="about:blank" data-igp-auto="1" style="height:800px"></iframe></div>';
}

/**
 * A WordPress page with the script loaded. Frames' windows record what the
 * page sends them.
 */
async function wpPage( body ) {
	const p = h.page( '<!DOCTYPE html><html><body>' + body + '</body></html>' );
	await h.loaded( p.win );
	const frames = [ ...p.doc.querySelectorAll( 'iframe' ) ];
	const inbox = frames.map( ( f ) => {
		const r = h.recorder();
		f.contentWindow.postMessage = r.postMessage;
		return r;
	} );
	h.run( p.win, 'igp-frame.js' );
	return { ...p, frames, inbox };
}

/* Auto-height --------------------------------------------------------------- */

test( 'a frame takes the height its page reports', async () => {
	const { win, frames } = await wpPage( frameHtml( 1 ) );
	h.message( win, { type: 'igp:height', height: 1234 }, frames[ 0 ].contentWindow );
	assert.equal( frames[ 0 ].style.height, '1234px' );
	assert.equal( frames[ 0 ].getAttribute( 'data-igp-sized' ), '1' );

	// Regression 0.2.10: frames shrink to short pages too.
	h.message( win, { type: 'igp:height', height: 300 }, frames[ 0 ].contentWindow );
	assert.equal( frames[ 0 ].style.height, '300px' );
} );

test( 'heights in JSON strings are accepted', async () => {
	const { win, frames } = await wpPage( frameHtml( 1 ) );
	h.message( win, JSON.stringify( { type: 'igp:height', height: 640 } ), frames[ 0 ].contentWindow );
	assert.equal( frames[ 0 ].style.height, '640px' );
} );

test( 'only the frame that sent the height changes', async () => {
	const { win, frames } = await wpPage( frameHtml( 1 ) + frameHtml( 2 ) );
	h.message( win, { type: 'igp:height', height: 900 }, frames[ 1 ].contentWindow );
	assert.equal( frames[ 0 ].style.height, '800px' );
	assert.equal( frames[ 1 ].style.height, '900px' );
} );

test( 'heights from other windows, absurd heights and fixed-height frames are ignored', async () => {
	const { win, frames } = await wpPage( frameHtml( 1 ) + frameHtml( 2 ).replace( 'data-igp-auto="1"', 'data-igp-auto="0"' ) );
	const stranger = h.page( '' ).win;
	h.message( win, { type: 'igp:height', height: 999 }, stranger );
	h.message( win, { type: 'igp:height', height: 10 }, frames[ 0 ].contentWindow );
	h.message( win, { type: 'igp:height', height: 500000 }, frames[ 0 ].contentWindow );
	h.message( win, { type: 'igp:height', height: 'tall' }, frames[ 0 ].contentWindow );
	assert.equal( frames[ 0 ].style.height, '800px' );
	h.message( win, { type: 'igp:height', height: 999 }, frames[ 1 ].contentWindow );
	assert.equal( frames[ 1 ].style.height, '800px' );
} );

test( 'the page pings frames that loaded before it, so they report again', async () => {
	const { inbox } = await wpPage( frameHtml( 1 ) );
	assert.equal( inbox[ 0 ].of( 'igp:ping' ).length, 1 );
} );

/* Theme ----------------------------------------------------------------------- */

test( 'a ready frame gets the blend level, theme values and font links', async () => {
	const { win, frames, inbox } = await wpPage(
		'<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lato"><link rel="stylesheet" href="/theme.css">'
		+ frameHtml( 1, ' style="--igp-link:#c00"' ).replace( 'data-igp-blend="balanced"', 'data-igp-blend="theme"' )
	);
	h.message( win, { type: 'igp:ready' }, frames[ 0 ].contentWindow );
	const theme = inbox[ 0 ].of( 'igp:theme' ).pop();
	assert.equal( theme.blend, 'theme' );
	assert.equal( theme.vars[ '--igp-link' ], '#c00', 'values fixed under Settings win' );
	assert.ok( '--igp-font' in theme.vars );
	assert.deepEqual( [ ...theme.fonts ], [ 'https://fonts.googleapis.com/css2?family=Lato' ] );
	assert.equal( frames[ 0 ].getAttribute( 'data-igp-themed' ), '1' );
} );

test( 'a frame that reports its height before saying ready still gets the theme once', async () => {
	const { win, frames, inbox } = await wpPage( frameHtml( 1 ) );
	h.message( win, { type: 'igp:height', height: 700 }, frames[ 0 ].contentWindow );
	h.message( win, { type: 'igp:height', height: 710 }, frames[ 0 ].contentWindow );
	assert.equal( inbox[ 0 ].of( 'igp:theme' ).length, 1 );
} );

test( 'inline embeds get the theme values as CSS variables', async () => {
	const { doc } = await wpPage( '<div class="igp-embed igp-embed--inline" data-igp-source="3" style="--igp-text:#111"><p>x</p></div>' );
	const embed = doc.querySelector( '.igp-embed' );
	assert.equal( embed.getAttribute( 'data-igp-bridged' ), '1' );
	assert.equal( embed.style.getPropertyValue( '--igp-text' ), '#111', 'kept' );
	assert.notEqual( embed.style.getPropertyValue( '--igp-link' ), '', 'read from the theme' );
} );

/* Light and dark ---------------------------------------------------------------- */

test( 'fixed schemes are applied to the embed and sent to its frame', async () => {
	const { win, doc, frames, inbox } = await wpPage( frameHtml( 1, ' data-igp-scheme-mode="dark"' ) );
	const embed = doc.querySelector( '.igp-embed' );
	assert.ok( embed.classList.contains( 'dark' ) );
	assert.equal( embed.getAttribute( 'data-theme' ), 'dark' );
	assert.equal( inbox[ 0 ].of( 'igp:scheme' ).pop().scheme, 'dark' );

	// Sent again each time the frame loads (sites without igp-child.js never say ready).
	frames[ 0 ].dispatchEvent( new win.Event( 'load' ) );
	assert.equal( inbox[ 0 ].of( 'igp:scheme' ).length, 2 );
} );

test( 'the light/dark button flips toggle embeds and remembers the choice', async () => {
	const { win, doc, inbox } = await wpPage( frameHtml( 1, ' data-igp-scheme-mode="toggle"' ) + '<button class="igp-scheme-toggle">x</button>' );
	const embed = doc.querySelector( '.igp-embed' );
	const first = embed.getAttribute( 'data-igp-scheme' );
	h.click( win, doc.querySelector( '.igp-scheme-toggle' ) );
	const second = embed.getAttribute( 'data-igp-scheme' );
	assert.notEqual( first, second );
	assert.equal( win.localStorage.getItem( 'igp-scheme' ), second );
	assert.equal( doc.documentElement.getAttribute( 'data-igp-scheme' ), second );
	assert.equal( inbox[ 0 ].of( 'igp:scheme' ).pop().scheme, second );
} );

/* Isolated embeds ------------------------------------------------------------------ */

test( 'Isolated embeds added after the page loaded get their shadow root', async () => {
	const { win, doc } = await wpPage( '<div id="slot"></div>' );
	doc.getElementById( 'slot' ).innerHTML = '<div class="igp-embed igp-embed--shadow" data-igp-source="4"><template shadowrootmode="open"><div class="igp-root"><h1 id="t">Hi</h1></div></template></div>';
	win.igpRefresh();
	const host = doc.querySelector( '.igp-embed--shadow' );
	assert.ok( host.shadowRoot );
	assert.equal( host.shadowRoot.getElementById( 't' ).textContent, 'Hi' );
	assert.equal( host.querySelector( 'template' ), null );
} );

/* Section menu --------------------------------------------------------------------- */

const MENU = '<nav class="igp-subnav igp-subnav--sticky" data-igp-for="5" data-igp-offset="10"><ul>'
	+ '<li><a href="#intro">Intro</a></li><li><a href="#usage">Usage</a></li></ul></nav>';

test( 'menu links scroll to the section of an inline embed, below the sticky menu', async () => {
	const { win, doc } = await wpPage( MENU + '<div class="igp-embed igp-embed--inline" data-igp-source="5"><h2 id="intro">Intro</h2><h2 id="usage">Usage</h2></div>' );
	const nav = doc.querySelector( '.igp-subnav' );
	h.size( nav, { offsetHeight: 40 } );
	h.box( doc.getElementById( 'usage' ), { top: 1000 } );
	const ev = h.click( win, nav.querySelector( 'a[href="#usage"]' ) );
	assert.ok( ev.defaultPrevented );
	assert.equal( win.scrolls.pop().top, 1000 - ( 40 + 10 + 8 ) );
	assert.equal( nav.querySelector( 'a[href="#usage"]' ).getAttribute( 'aria-current' ), 'location' );
	assert.equal( win.location.hash, '#usage' );
} );

test( 'menu links of an iframe embed ask the frame where the section is, then scroll the page', async () => {
	const { win, doc, frames, inbox } = await wpPage( MENU + frameHtml( 5 ) );
	h.click( win, doc.querySelector( '.igp-subnav a[href="#usage"]' ) );
	const ask = inbox[ 0 ].of( 'igp:scrollTo' ).pop();
	assert.equal( ask.id, 'usage' );
	assert.equal( ask.label, 'Usage' );

	h.box( frames[ 0 ], { top: 200 } );
	h.size( doc.querySelector( '.igp-subnav' ), { offsetHeight: 40 } );
	h.message( win, { type: 'igp:anchor', id: 'usage', top: 1500, navHeight: 30 }, frames[ 0 ].contentWindow );
	assert.equal( win.scrolls.pop().top, 200 + 1500 - ( 40 + 10 + 8 ) - 30 );
} );

test( 'links in the site\'s own menu bar, kept as the section menu, scroll the page', async () => {
	const { win, doc } = await wpPage( '<div class="igp-embed igp-embed--inline igp-site-nav-host" data-igp-source="6"><nav data-igp-site-nav="1"><a id="go" href="#usage">Usage</a></nav><h2 id="usage">Usage</h2></div>' );
	h.size( doc.querySelector( 'nav' ), { offsetHeight: 50 } );
	h.box( doc.getElementById( 'usage' ), { top: 800 } );
	assert.ok( h.click( win, doc.getElementById( 'go' ) ).defaultPrevented );
	assert.equal( win.scrolls.pop().top, 800 - 50 - 8 );
} );

/* Sticky menu bars --------------------------------------------------------------- */

test( 'regression 0.2.7: a frame whose site menu bar stays in view is told how far the page scrolled', async () => {
	const { win, doc, frames, inbox } = await wpPage( '<div id="wpadminbar" style="position:fixed;top:0"></div>' + frameHtml( 7 ) );
	h.box( doc.getElementById( 'wpadminbar' ), { top: 0, bottom: 32, height: 32 } );
	h.message( win, { type: 'igp:siteNav' }, frames[ 0 ].contentWindow );
	assert.equal( frames[ 0 ].getAttribute( 'data-igp-site-nav' ), '1' );

	h.box( frames[ 0 ], { top: -500, height: 3000 } );
	win.dispatchEvent( new win.Event( 'scroll' ) );
	assert.equal( inbox[ 0 ].of( 'igp:viewport' ).pop().offset, 532, 'the scrolled distance plus the admin bar' );

	h.box( frames[ 0 ], { top: 100, height: 3000 } );
	win.dispatchEvent( new win.Event( 'scroll' ) );
	assert.equal( inbox[ 0 ].of( 'igp:viewport' ).pop().offset, 0, 'not scrolled past the frame yet' );
} );

test( 'sticky menus sit below a fixed theme header', async () => {
	const { win, doc } = await wpPage( '<header id="main-header" style="position:fixed;top:0"></header>' + MENU );
	h.box( doc.getElementById( 'main-header' ), { top: 0, bottom: 80, height: 80 } );
	win.dispatchEvent( new win.Event( 'scroll' ) );
	assert.equal( doc.querySelector( '.igp-subnav' ).style.getPropertyValue( '--igp-sticky-top' ), '80px' );
} );

/* Full-width pages ---------------------------------------------------------------- */

test( 'on full-width pages a frame that has not sized itself fills the window', async () => {
	const { win, frames } = await wpPage( '<main class="igp-page igp-page--full">' + frameHtml( 8 ) + '</main>' );
	win.igpRefresh();
	assert.equal( frames[ 0 ].style.height, Math.max( 300, win.innerHeight ) + 'px' );
	h.message( win, { type: 'igp:height', height: 420 }, frames[ 0 ].contentWindow );
	win.dispatchEvent( new win.Event( 'resize' ) );
	assert.equal( frames[ 0 ].style.height, '420px', 'once sized, it keeps its own height' );
} );
