/**
 * igp-child.js: runs inside the embedded GitHub Pages site (Seamless iframe or
 * Mirrored app). It reports the page height, hides the site's own header, menu
 * and footer, keeps menu bars in view, applies light/dark mode and themes, and
 * opens links that leave the app in the whole window.
 */
'use strict';

const test = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const h = require( './helpers' );

const SITE = '<header><nav id="menu"><a href="#intro">Intro</a> <a href="#usage">Usage</a></nav></header>'
	+ '<header id="hero"><h1>Big title</h1><nav id="hero-nav"><a href="#x">x</a></nav></header>'
	+ '<main><nav id="toc"><a href="#usage">Usage</a></nav>'
	+ '<section id="intro"><h2>Intro</h2></section><section id="usage"><h2>Usage and more</h2></section></main>'
	+ '<footer id="foot">Footer</footer>';

/**
 * The site in a frame of a WordPress page. Returns the child window and a
 * record of what it sent to the parent.
 */
async function child( query, opts = {} ) {
	const parent = h.page( '<p>WordPress</p>' );
	const sent = h.recorder();
	parent.win.postMessage = sent.postMessage;
	const site = h.page( opts.html || SITE, ( opts.base || 'https://demo.example.com/app/' ) + ( query || '' ) );
	h.frameOf( site.win, parent.win );
	if ( opts.before ) {
		opts.before( site );
	}
	h.run( site.win, 'igp-child.js' );
	await h.loaded( site.win );
	return { ...site, parent: parent.win, sent };
}

function hidden( el ) {
	return el.style.getPropertyValue( 'display' ) === 'none' && el.style.getPropertyPriority( 'display' ) === 'important';
}

test( 'does nothing outside a frame', () => {
	const site = h.page( SITE, 'https://demo.example.com/app/?igp_hide_chrome=1' );
	h.run( site.win, 'igp-child.js' );
	assert.equal( site.doc.documentElement.classList.contains( 'igp-embedded' ), false );
	assert.equal( hidden( site.doc.getElementById( 'menu' ) ), false );
} );

test( 'says it is ready and reports its height', async () => {
	const { sent } = await child( '' );
	assert.equal( sent.of( 'igp:ready' ).length, 1 );
	assert.ok( sent.of( 'igp:height' ).length >= 1 );
	assert.equal( sent.sent[ 0 ].origin, '*' );
} );

test( 'hides the page-level menu and footer, keeps hero headers and menus inside main', async () => {
	const { doc } = await child( '?igp_hide_chrome=1' );
	assert.ok( hidden( doc.getElementById( 'menu' ) ), 'site menu' );
	assert.ok( hidden( doc.getElementById( 'foot' ) ), 'footer' );
	assert.ok( ! hidden( doc.getElementById( 'hero' ) ), 'a header with the page title is a hero: it stays' );
	assert.ok( hidden( doc.getElementById( 'hero-nav' ) ), 'the menu inside the hero still goes' );
	assert.ok( ! hidden( doc.getElementById( 'toc' ) ), 'a menu inside <main> stays' );
} );

test( 'shows everything when asked', async () => {
	const { doc } = await child( '?igp_hide_chrome=0' );
	assert.ok( ! hidden( doc.getElementById( 'menu' ) ) );
	assert.ok( ! hidden( doc.getElementById( 'foot' ) ) );
} );

test( 'remembers the options for later pages in the frame', async () => {
	const first = await child( '?igp_hide_chrome=1' );
	assert.equal( first.win.sessionStorage.getItem( 'igp_hide_chrome' ), '1' );
} );

test( 'keeps the site menu bar as the section menu (igp_site_nav=1)', async () => {
	const { doc, win, parent } = await child( '?igp_hide_chrome=1&igp_site_nav=1' );
	const menu = doc.getElementById( 'menu' ).closest( 'header' );
	assert.equal( menu.getAttribute( 'data-igp-site-nav' ), '1' );
	assert.ok( ! hidden( menu ) );
	assert.ok( ! hidden( doc.getElementById( 'menu' ) ) );
	assert.ok( hidden( doc.getElementById( 'foot' ) ) );

	// The WordPress page says how far it scrolled past the frame: the bar follows.
	h.message( win, { type: 'igp:viewport', offset: 120 }, parent );
	assert.equal( menu.style.transform, 'translateY(120px)' );
	h.message( win, { type: 'igp:viewport', offset: 0 }, parent );
	assert.equal( menu.style.transform, '' );
} );

test( 'regression 0.2.7: a sticky site menu bar shown as is follows the page', async () => {
	const { doc, sent } = await child( '?igp_hide_chrome=0', {
		html: SITE.replace( '<nav id="menu">', '<nav id="menu" style="position:sticky;top:0">' ).replace( '<header><nav', '<div><nav' ).replace( '</nav></header>', '</nav></div>' ),
	} );
	const menu = doc.getElementById( 'menu' );
	assert.equal( menu.getAttribute( 'data-igp-site-nav' ), '1' );
	assert.equal( sent.of( 'igp:siteNav' ).length, 1 );
} );

test( 'a menu bar that is not sticky is left alone unless kept in view (igp_sticky=1)', async () => {
	const html = SITE.replace( '<header><nav', '<div><nav' ).replace( '</nav></header>', '</nav></div>' );
	const plain = await child( '?igp_hide_chrome=0', { html } );
	assert.equal( plain.doc.getElementById( 'menu' ).getAttribute( 'data-igp-site-nav' ), null );
	assert.equal( plain.sent.of( 'igp:siteNav' ).length, 0 );

	const kept = await child( '?igp_hide_chrome=0&igp_sticky=1', { html } );
	assert.equal( kept.doc.getElementById( 'menu' ).getAttribute( 'data-igp-site-nav' ), '1' );
	assert.equal( kept.sent.of( 'igp:siteNav' ).length, 1 );
} );

/* Height ----------------------------------------------------------------- */

function layout( content, frame, overflow ) {
	return ( site ) => {
		h.size( site.doc.body, { scrollHeight: content, offsetHeight: content } );
		h.size( site.doc.documentElement, { scrollHeight: overflow || frame, clientHeight: frame } );
	};
}

test( 'regression 0.2.10: a short page in a tall frame reports its own height, so the frame shrinks', async () => {
	const { sent } = await child( '', { before: layout( 300, 800 ) } );
	const heights = sent.of( 'igp:height' ).map( ( m ) => m.height );
	assert.equal( heights[ heights.length - 1 ], 300 );
} );

test( 'regression 0.2.8: a page taller than the frame reports its full height', async () => {
	const { sent } = await child( '', { before: layout( 2400, 800, 2400 ) } );
	assert.equal( sent.of( 'igp:height' ).pop().height, 2400 );
} );

test( 'content outside the body (overflowing <html>) still counts', async () => {
	const { sent } = await child( '', { before: layout( 500, 800, 1300 ) } );
	assert.equal( sent.of( 'igp:height' ).pop().height, 1300 );
} );

test( 'body margins count', async () => {
	const { sent } = await child( '', {
		html: '<body style="margin:20px 0 30px"><p>x</p></body>',
		before: layout( 400, 800 ),
	} );
	assert.equal( sent.of( 'igp:height' ).pop().height, 450 );
} );

test( 'regression 0.3.0: a margin that collapses through the body counts, so the frame keeps one height', async () => {
	// <main style="margin:32px auto"> as the last box: its bottom margin sits
	// outside the body. Before the fix the reported height switched between
	// 450 (frame at 482) and 482 (frame at 450) for ever, and the page flickered.
	const html = '<body style="margin:0"><header>App</header><main style="margin:32px auto">x</main><footer style="display:none">f</footer><script></script></body>';
	for ( const frame of [ 450, 482 ] ) {
		const { sent } = await child( '', { html, before: layout( 450, frame, 482 ) } );
		assert.equal( sent.of( 'igp:height' ).pop().height, 482, 'frame at ' + frame );
	}
} );

test( 'a top margin collapses through the body too, but not through padding', async () => {
	const collapsed = await child( '', {
		html: '<body style="margin:0"><main style="margin:40px 0 0">x</main></body>',
		before: layout( 300, 800 ),
	} );
	assert.equal( collapsed.sent.of( 'igp:height' ).pop().height, 340 );
	const padded = await child( '', {
		html: '<body style="margin:0;padding:1px 0"><main style="margin:40px 0">x</main></body>',
		before: layout( 300, 800 ),
	} );
	assert.equal( padded.sent.of( 'igp:height' ).pop().height, 300, 'inside the padding the margin is part of the body' );
} );

test( 'a ping from the parent reports again; messages from others are ignored', async () => {
	const { win, parent, sent } = await child( '' );
	const before = sent.of( 'igp:height' ).length;
	h.message( win, { type: 'igp:ping' }, parent );
	assert.equal( sent.of( 'igp:height' ).length, before + 1 );

	const stranger = h.page( '' ).win;
	h.message( win, { type: 'igp:ping' }, stranger );
	assert.equal( sent.of( 'igp:height' ).length, before + 1 );
} );

/* Light and dark ---------------------------------------------------------- */

test( 'igp_scheme=dark applies dark mode before the page shows', async () => {
	const { doc } = await child( '?igp_scheme=dark' );
	const root = doc.documentElement;
	assert.ok( root.classList.contains( 'dark' ) );
	assert.ok( ! root.classList.contains( 'light' ) );
	assert.equal( root.getAttribute( 'data-theme' ), 'dark' );
	assert.equal( root.style.colorScheme, 'dark' );
} );

test( 'the parent can switch the scheme, and the site hears about it', async () => {
	const { doc, win, parent } = await child( '?igp_scheme=toggle' );
	const heard = [];
	win.addEventListener( 'igp:scheme', ( e ) => heard.push( e.detail.scheme ) );
	h.message( win, { type: 'igp:scheme', scheme: 'dark' }, parent );
	assert.ok( doc.documentElement.classList.contains( 'dark' ) );
	assert.deepEqual( heard, [ 'dark' ] );
	h.message( win, { type: 'igp:scheme', scheme: 'purple' }, parent );
	assert.ok( doc.documentElement.classList.contains( 'dark' ), 'unknown schemes are ignored' );
} );

/* Theme -------------------------------------------------------------------- */

test( 'theme values from the parent become CSS variables, cleaned', async () => {
	const { doc, win, parent } = await child( '' );
	h.message( win, {
		type: 'igp:theme',
		blend: 'theme',
		vars: { '--igp-font': 'Lato, sans-serif', '--igp-link': 'red;} body{display:none' },
		fonts: [ 'https://fonts.googleapis.com/css2?family=Lato', 'https://evil.example.com/x.css' ],
	}, parent );
	const root = doc.documentElement;
	assert.equal( root.style.getPropertyValue( '--igp-font' ), 'Lato, sans-serif' );
	assert.ok( ! /[;{}]/.test( root.style.getPropertyValue( '--igp-link' ) ) );
	const links = [ ...doc.querySelectorAll( 'link[data-igp-font]' ) ].map( ( l ) => l.href );
	assert.deepEqual( links, [ 'https://fonts.googleapis.com/css2?family=Lato' ], 'only known font hosts' );
	assert.match( doc.querySelector( 'style[data-igp-theme]' ).textContent, /--igp-link/ );
} );

test( 'only the first theme message is applied, and Original changes nothing', async () => {
	const { doc, win, parent } = await child( '' );
	h.message( win, { type: 'igp:theme', blend: 'original', vars: { '--igp-font': 'Lato' } }, parent );
	h.message( win, { type: 'igp:theme', blend: 'theme', vars: { '--igp-font': 'Comic' } }, parent );
	assert.equal( doc.documentElement.style.getPropertyValue( '--igp-font' ), '' );
	assert.equal( doc.querySelector( 'style[data-igp-theme]' ), null );
} );

/* Sections and links ------------------------------------------------------- */

test( 'scrollTo finds a section by id, or a heading by its text', async () => {
	const { doc, win, parent, sent } = await child( '' );
	h.box( doc.getElementById( 'usage' ), { top: 640 } );
	h.message( win, { type: 'igp:scrollTo', id: 'usage' }, parent );
	assert.deepEqual( { ...sent.of( 'igp:anchor' ).pop() }, { type: 'igp:anchor', id: 'usage', top: 640, navHeight: 0 } );

	h.box( doc.querySelectorAll( 'h2' )[ 1 ], { top: 700 } );
	h.message( win, { type: 'igp:scrollTo', id: 'heading-2', label: 'Usage and…' }, parent );
	assert.equal( sent.of( 'igp:anchor' ).pop().top, 700 );
} );

test( 'same-page links scroll through the parent', async () => {
	const { doc, win, sent } = await child( '' );
	h.box( doc.getElementById( 'usage' ), { top: 900 } );
	const ev = h.click( win, doc.querySelector( 'main a[href="#usage"]' ) );
	assert.ok( ev.defaultPrevented );
	assert.equal( sent.of( 'igp:anchor' ).pop().top, 900 );
} );

test( 'links to other sites open in the whole window', async () => {
	const { doc, win } = await child( '', { html: '<a id="out" href="https://other.example.net/">x</a><a id="own" href="https://other.example.net/" target="_blank">y</a><a id="in" href="page2.html">z</a>' } );
	assert.ok( h.click( win, doc.getElementById( 'out' ) ).defaultPrevented );
	assert.deepEqual( win.opened, [ [ 'https://other.example.net/', '_top' ] ] );
	assert.ok( ! h.click( win, doc.getElementById( 'own' ) ).defaultPrevented, 'a target the site chose is kept' );
	assert.ok( ! h.click( win, doc.getElementById( 'in' ) ).defaultPrevented, 'pages of the site stay in the frame' );
	assert.equal( win.opened.length, 1 );
} );

test( 'regression 0.2.5: in a Mirrored app, links to the rest of the WordPress site leave the frame', async () => {
	const { doc, win } = await child( '', {
		base: 'https://wp.example.org/wp-content/uploads/ghpages/12/20261211-abc/app/index.html',
		html: '<a id="wp" href="/contact/">Contact</a><a id="app" href="about.html">About</a>',
	} );
	assert.ok( h.click( win, doc.getElementById( 'wp' ) ).defaultPrevented );
	assert.deepEqual( win.opened, [ [ 'https://wp.example.org/contact/', '_top' ] ] );
	assert.ok( ! h.click( win, doc.getElementById( 'app' ) ).defaultPrevented );
} );
