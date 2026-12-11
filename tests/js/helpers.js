/**
 * Test helpers: load the plugin's browser scripts into jsdom windows.
 *
 * jsdom has no layout, so sizes and positions that the scripts measure are set
 * by hand with size() and box().
 */
'use strict';

const fs = require( 'node:fs' );
const path = require( 'node:path' );
const { JSDOM } = require( 'jsdom' );

const JS = path.join( __dirname, '..', '..', 'assets', 'js' );

function source( name ) {
	return fs.readFileSync( path.join( JS, name ), 'utf8' );
}

/**
 * A window with a page, scripts run only when we say so.
 */
function page( html, url, runScripts ) {
	const dom = new JSDOM( html, {
		url: url || 'https://wp.example.org/page/',
		// 'dangerously' runs <script> elements added to the page (only our own test markup).
		runScripts: runScripts || 'outside-only',
		pretendToBeVisual: true,
	} );
	const win = dom.window;
	// Smooth scrolling is not implemented by jsdom: record the calls instead.
	win.scrolls = [];
	win.scrollTo = function ( opts ) {
		win.scrolls.push( opts );
	};
	win.opened = [];
	win.open = function ( href, target ) {
		win.opened.push( [ href, target ] );
		return null;
	};
	if ( ! win.ResizeObserver ) {
		win.ResizeObserver = class {
			observe() {}
		};
	}
	return { dom, win, doc: win.document };
}

function run( win, name ) {
	win.eval( source( name ) );
}

/**
 * A stand-in for a parent page (or an iframe's window): records postMessage calls.
 */
function recorder() {
	const sent = [];
	return {
		sent,
		postMessage( data, origin ) {
			sent.push( { data, origin } );
		},
		of( type ) {
			return sent.filter( ( m ) => m.data && m.data.type === type ).map( ( m ) => m.data );
		},
	};
}

/**
 * Make a window think it is inside a frame of `parentWin`.
 */
function frameOf( win, parentWin ) {
	Object.defineProperty( win, 'parent', { value: parentWin, configurable: true } );
}

/**
 * Fix layout values jsdom can't compute.
 */
function size( el, props ) {
	for ( const [ key, value ] of Object.entries( props ) ) {
		Object.defineProperty( el, key, { value, configurable: true } );
	}
}

function box( el, rect ) {
	el.getBoundingClientRect = () => Object.assign( { top: 0, left: 0, right: 0, bottom: 0, width: 0, height: 0 }, rect );
}

/**
 * Send a message to a window, as if from `source`.
 */
function message( win, data, sourceWin ) {
	win.dispatchEvent( new win.MessageEvent( 'message', { data, source: sourceWin } ) );
}

function fire( win, type, target ) {
	( target || win ).dispatchEvent( new win.Event( type ) );
}

function click( win, el ) {
	const ev = new win.MouseEvent( 'click', { bubbles: true, cancelable: true, button: 0 } );
	el.dispatchEvent( ev );
	return ev;
}

const tick = () => new Promise( ( resolve ) => setTimeout( resolve, 0 ) );

/** Wait until the window has fired load. */
function loaded( win ) {
	return new Promise( ( resolve ) => {
		if ( win.document.readyState === 'complete' ) {
			setTimeout( resolve, 0 );
		} else {
			win.addEventListener( 'load', () => setTimeout( resolve, 0 ) );
		}
	} );
}

module.exports = { page, run, recorder, frameOf, size, box, message, fire, click, tick, loaded, source };
