/**
 * Integrate GitHub Pages: add this script to a GitHub Pages site so that the
 * WordPress plugin can size its iframe to fit the page (auto-height).
 *
 *   <script src="https://YOUR-WORDPRESS-SITE/wp-content/plugins/integrate-github-pages/assets/js/igp-child.js" defer></script>
 *
 * or copy this file into the site. It does nothing when the page is not in an
 * iframe. It only sends the page height; it reads nothing from the parent page.
 */
( function () {
	'use strict';

	if ( window.parent === window ) {
		return;
	}

	document.documentElement.classList.add( 'igp-embedded' );

	// The WordPress plugin adds ?igp_hide_chrome=1 when the site's own header,
	// menu and footer should be hidden. Only page-level ones are hidden: a <nav>
	// or <header> inside <main> or <article> stays.
	function hideChrome() {
		var list = document.querySelectorAll( 'header, nav, footer, [role="banner"], [role="navigation"], [role="contentinfo"]' );
		for ( var i = 0; i < list.length; i++ ) {
			if ( ! list[ i ].closest( 'main, article, [role="main"]' ) ) {
				list[ i ].style.setProperty( 'display', 'none', 'important' );
			}
		}
	}
	if ( /[?&]igp_hide_chrome=1(&|$)/.test( window.location.search ) ) {
		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', hideChrome );
		} else {
			hideChrome();
		}
	}

	var last = 0;

	function height() {
		var b = document.body;
		var h = document.documentElement;
		return Math.max(
			b ? b.scrollHeight : 0,
			b ? b.offsetHeight : 0,
			h.scrollHeight,
			h.offsetHeight
		);
	}

	function report( force ) {
		var current = height();
		if ( ! force && Math.abs( current - last ) < 2 ) {
			return;
		}
		last = current;
		window.parent.postMessage( { type: 'igp:height', height: current }, '*' );
	}

	window.addEventListener( 'load', function () {
		report( true );
	} );
	window.addEventListener( 'resize', function () {
		report( false );
	} );
	window.addEventListener( 'message', function ( event ) {
		if ( event.source !== window.parent || ! event.data ) {
			return;
		}
		if ( event.data.type === 'igp:ping' ) {
			report( true );
		}
		// Section menu on the WordPress page: scroll to a section. The frame
		// scrolls itself if it can, and reports where the section is so the
		// WordPress page can scroll an auto-height frame.
		if ( event.data.type === 'igp:scrollTo' && typeof event.data.id === 'string' ) {
			var target = document.getElementById( event.data.id );
			if ( ! target && typeof event.data.label === 'string' ) {
				// Heading menus: the plugin names headings that have no id; find them by text.
				var want = event.data.label.replace( /\s+/g, ' ' ).trim().replace( /…$/, '' );
				var heads = document.querySelectorAll( 'h2' );
				for ( var i = 0; i < heads.length && ! target; i++ ) {
					if ( heads[ i ].textContent.replace( /\s+/g, ' ' ).trim().indexOf( want ) === 0 ) {
						target = heads[ i ];
					}
				}
			}
			if ( target ) {
				target.scrollIntoView( { behavior: 'smooth', block: 'start' } );
				window.parent.postMessage( {
					type: 'igp:anchor',
					id: event.data.id,
					top: target.getBoundingClientRect().top + window.pageYOffset
				}, '*' );
			}
		}
	} );

	if ( 'ResizeObserver' in window ) {
		new ResizeObserver( function () {
			report( false );
		} ).observe( document.documentElement );
	} else {
		setInterval( function () {
			report( false );
		}, 500 );
	}

	report( true );
} )();
