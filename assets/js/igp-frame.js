/**
 * Integrate GitHub Pages: auto-height for iframe embeds, and the section menu.
 *
 * An embedded page that includes igp-child.js reports its height with
 * postMessage; this script sets the matching iframe's height. Messages are only
 * accepted from the iframe's own window, and only when the frame has
 * data-igp-auto="1".
 */
( function () {
	'use strict';

	function frames() {
		return document.querySelectorAll( 'iframe.igp-frame[data-igp-auto="1"]' );
	}

	window.addEventListener( 'message', function ( event ) {
		var data = event.data;
		if ( typeof data === 'string' ) {
			try {
				data = JSON.parse( data );
			} catch ( e ) {
				return;
			}
		}
		if ( data && data.type === 'igp:anchor' ) {
			onAnchor( event.source, data );
			return;
		}
		if ( ! data || data.type !== 'igp:height' ) {
			return;
		}
		var height = parseInt( data.height, 10 );
		if ( ! height || height < 50 || height > 100000 ) {
			return;
		}
		var list = frames();
		for ( var i = 0; i < list.length; i++ ) {
			if ( list[ i ].contentWindow === event.source ) {
				list[ i ].style.height = height + 'px';
			}
		}
	} );

	/* Section menu ------------------------------------------------------ */

	// Bottom edge of fixed or sticky bars at the top of the window (admin bar,
	// Divi's fixed header, theme-builder headers), not counting section menus.
	function headerBottom() {
		var bottom = 0;
		var bars = document.querySelectorAll( '#wpadminbar, #top-header, #main-header, .et-l--header, header' );
		for ( var i = 0; i < bars.length; i++ ) {
			if ( bars[ i ].closest( '.igp-subnav, .igp-embed' ) ) {
				continue;
			}
			var pos = window.getComputedStyle( bars[ i ] ).position;
			if ( pos !== 'fixed' && pos !== 'sticky' ) {
				continue;
			}
			var r = bars[ i ].getBoundingClientRect();
			if ( r.top <= 1 && r.bottom > 0 && r.height < window.innerHeight / 2 ) {
				bottom = Math.max( bottom, r.bottom );
			}
		}
		return bottom;
	}

	// Space to leave above a section: the fixed header, the sticky menu, the offset setting.
	function topOffset( nav ) {
		var bottom = headerBottom();
		if ( nav && nav.classList.contains( 'igp-subnav--sticky' ) ) {
			bottom += nav.offsetHeight;
		}
		return bottom + ( nav ? parseInt( nav.getAttribute( 'data-igp-offset' ) || '0', 10 ) : 0 ) + 8;
	}

	function scrollToY( y ) {
		var smooth = ! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
		window.scrollTo( { top: Math.max( 0, y ), behavior: smooth ? 'smooth' : 'auto' } );
	}

	var pendingNav = null;

	function onAnchor( source, data ) {
		var list = document.querySelectorAll( 'iframe.igp-frame' );
		for ( var i = 0; i < list.length; i++ ) {
			if ( list[ i ].contentWindow === source ) {
				var top = list[ i ].getBoundingClientRect().top + window.pageYOffset;
				// Auto-height frames have no scrollbar of their own: scroll the page.
				var inner = list[ i ].getAttribute( 'data-igp-auto' ) === '1' ? parseInt( data.top, 10 ) || 0 : 0;
				scrollToY( top + inner - topOffset( pendingNav ) );
			}
		}
	}

	function embedFor( nav ) {
		return document.querySelector( '.igp-embed[data-igp-source="' + nav.getAttribute( 'data-igp-for' ) + '"]' );
	}

	document.addEventListener( 'click', function ( e ) {
		var link = e.target.closest ? e.target.closest( '.igp-subnav a[href^="#"]' ) : null;
		if ( ! link ) {
			return;
		}
		var nav = link.closest( '.igp-subnav' );
		var embed = embedFor( nav );
		var id = decodeURIComponent( link.getAttribute( 'href' ).slice( 1 ) );
		if ( ! embed || ! id ) {
			return;
		}
		e.preventDefault();
		// Keep theme smooth-scroll handlers (Divi has one) from scrolling as well.
		e.stopPropagation();

		var frame = embed.querySelector( 'iframe.igp-frame' );
		if ( frame ) {
			pendingNav = nav;
			frame.contentWindow.postMessage( { type: 'igp:scrollTo', id: id, label: link.textContent }, '*' );
			return;
		}

		var target = document.getElementById( id );
		if ( target && embed.contains( target ) ) {
			scrollToY( target.getBoundingClientRect().top + window.pageYOffset - topOffset( nav ) );
			if ( window.history && window.history.replaceState ) {
				window.history.replaceState( null, '', '#' + id );
			}
			setActive( nav, id );
		}
	}, true );

	function setActive( nav, id ) {
		var links = nav.querySelectorAll( 'a' );
		for ( var i = 0; i < links.length; i++ ) {
			var on = links[ i ].getAttribute( 'href' ) === '#' + id;
			links[ i ].classList.toggle( 'is-active', on );
			if ( on ) {
				links[ i ].setAttribute( 'aria-current', 'location' );
			} else {
				links[ i ].removeAttribute( 'aria-current' );
			}
		}
	}

	// Sticky menus stay just below a fixed theme header (its height can change
	// while scrolling, as Divi's shrinking header does).
	function placeSticky() {
		var navs = document.querySelectorAll( '.igp-subnav--sticky' );
		if ( ! navs.length ) {
			return;
		}
		var top = headerBottom() + 'px';
		for ( var i = 0; i < navs.length; i++ ) {
			navs[ i ].style.setProperty( '--igp-sticky-top', top );
		}
	}
	window.addEventListener( 'scroll', placeSticky, { passive: true } );
	window.addEventListener( 'resize', placeSticky );

	// Inline embeds: mark the section in view as the current one.
	function watchSections() {
		var navs = document.querySelectorAll( '.igp-subnav' );
		for ( var n = 0; n < navs.length; n++ ) {
			( function ( nav ) {
				if ( nav.getAttribute( 'data-igp-watched' ) ) {
					return;
				}
				nav.setAttribute( 'data-igp-watched', '1' );
				var embed = embedFor( nav );
				if ( ! embed || embed.querySelector( 'iframe.igp-frame' ) ) {
					return;
				}
				var links = nav.querySelectorAll( 'a[href^="#"]' );
				var targets = [];
				for ( var i = 0; i < links.length; i++ ) {
					var t = document.getElementById( decodeURIComponent( links[ i ].getAttribute( 'href' ).slice( 1 ) ) );
					if ( t ) {
						targets.push( t );
					}
				}
				var update = function () {
					var line = topOffset( nav ) + 1;
					var current = null;
					for ( var j = 0; j < targets.length; j++ ) {
						if ( targets[ j ].getBoundingClientRect().top <= line ) {
							current = targets[ j ];
						}
					}
					setActive( nav, current ? current.id : '' );
				};
				var ticking = false;
				window.addEventListener( 'scroll', function () {
					if ( ! ticking ) {
						ticking = true;
						window.requestAnimationFrame( function () {
							ticking = false;
							update();
						} );
					}
				}, { passive: true } );
				update();
			} )( navs[ n ] );
		}
	}

	// Ask frames that already loaded to report again (the child also reports on load).
	function ping() {
		var list = frames();
		for ( var i = 0; i < list.length; i++ ) {
			try {
				list[ i ].contentWindow.postMessage( { type: 'igp:ping' }, '*' );
			} catch ( e ) {}
		}
	}
	if ( document.readyState === 'complete' ) {
		ping();
	} else {
		window.addEventListener( 'load', ping );
	}
	// Called after embeds are added to the page later (snippet loader, builders).
	window.igpRefresh = function () {
		placeSticky();
		watchSections();
		ping();
	};

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			placeSticky();
			watchSections();
		} );
	} else {
		placeSticky();
		watchSections();
	}
} )();
