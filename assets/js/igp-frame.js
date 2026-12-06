/**
 * Integrate GitHub Pages: auto-height for iframe embeds, the section menu, the
 * theme bridge and Isolated (Shadow DOM) embeds.
 *
 * Theme bridge: the theme's body font, heading font, text, heading and link
 * colours are read from the page around each embed and set on it as CSS
 * variables (--igp-font, --igp-heading-font, --igp-text, --igp-heading,
 * --igp-link). Values fixed under Settings are already on the wrapper and are
 * kept. Iframe embeds get the same values by postMessage (igp-child.js).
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
		if ( data && data.type === 'igp:ready' ) {
			sendTheme( event.source );
			applySchemes();
			return;
		}
		if ( data && data.type === 'igp:siteNav' ) {
			// The site's own sticky menu bar, shown as on GitHub Pages: keep it in view.
			// (Not named "frames": a var here would hide the frames() function below.)
			var navFrames = document.querySelectorAll( 'iframe.igp-frame' );
			for ( var f = 0; f < navFrames.length; f++ ) {
				if ( navFrames[ f ].contentWindow === event.source ) {
					navFrames[ f ].setAttribute( 'data-igp-site-nav', '1' );
					navFrames[ f ].removeAttribute( 'data-igp-offset' );
				}
			}
			placeSticky();
			return;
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
				list[ i ].setAttribute( 'data-igp-sized', '1' );
				list[ i ].style.height = height + 'px';
				list[ i ].removeAttribute( 'data-igp-offset' );
				placeSticky();
				if ( ! list[ i ].getAttribute( 'data-igp-themed' ) ) {
					sendTheme( event.source );
				}
			}
		}
	} );

	/* Isolated embeds ---------------------------------------------------- */

	// Browsers attach declarative shadow roots only while parsing the page. Embeds
	// added later (snippet loader, builders' previews) are attached here.
	function attachShadows() {
		var list = document.querySelectorAll( '.igp-embed--shadow > template[shadowrootmode]' );
		for ( var i = 0; i < list.length; i++ ) {
			var host = list[ i ].parentNode;
			if ( ! host.shadowRoot && host.attachShadow ) {
				host.attachShadow( { mode: 'open' } ).appendChild( list[ i ].content.cloneNode( true ) );
			}
			host.removeChild( list[ i ] );
		}
	}

	/* Theme bridge ------------------------------------------------------- */

	var VARS = {
		'--igp-font': [ 'p', 'fontFamily' ],
		'--igp-heading-font': [ 'h2', 'fontFamily' ],
		'--igp-text': [ 'p', 'color' ],
		'--igp-heading': [ 'h2', 'color' ],
		'--igp-link': [ 'a', 'color' ]
	};

	// The theme's values where the embed sits: a hidden paragraph, heading and
	// link next to it pick up the theme's styles for that spot.
	function readTheme( embed ) {
		var parent = embed.parentNode || document.body;
		var probe = document.createElement( 'div' );
		probe.setAttribute( 'aria-hidden', 'true' );
		probe.style.cssText = 'position:absolute;left:-9999px;top:0;width:200px;height:0;overflow:hidden;visibility:hidden;pointer-events:none;';
		probe.innerHTML = '<p>x</p><h2>x</h2><p><a href="#">x</a></p>';
		parent.insertBefore( probe, embed );
		var out = {};
		Object.keys( VARS ).forEach( function ( name ) {
			var el = probe.querySelector( VARS[ name ][ 0 ] );
			out[ name ] = el ? window.getComputedStyle( el )[ VARS[ name ][ 1 ] ] : '';
		} );
		parent.removeChild( probe );
		return out;
	}

	function applyTheme() {
		var list = document.querySelectorAll( '.igp-embed' );
		for ( var i = 0; i < list.length; i++ ) {
			var embed = list[ i ];
			if ( embed.getAttribute( 'data-igp-bridged' ) ) {
				continue;
			}
			embed.setAttribute( 'data-igp-bridged', '1' );
			var theme = readTheme( embed );
			Object.keys( theme ).forEach( function ( name ) {
				// A value fixed under Settings is already set on the wrapper.
				if ( theme[ name ] && ! embed.style.getPropertyValue( name ) ) {
					embed.style.setProperty( name, theme[ name ] );
				}
			} );
		}
	}

	// Web font stylesheets the theme loads, for the iframe to load too.
	function fontLinks() {
		var out = [];
		var links = document.querySelectorAll( 'link[rel="stylesheet"][href]' );
		for ( var i = 0; i < links.length; i++ ) {
			if ( /fonts\.googleapis\.com|fonts\.bunny\.net|use\.typekit\.net|fonts\.adobe\.com/i.test( links[ i ].href ) ) {
				out.push( links[ i ].href );
			}
		}
		return out;
	}

	function sendTheme( source ) {
		var list = document.querySelectorAll( 'iframe.igp-frame' );
		for ( var i = 0; i < list.length; i++ ) {
			if ( list[ i ].contentWindow !== source ) {
				continue;
			}
			var embed = list[ i ].closest( '.igp-embed' );
			if ( ! embed ) {
				continue;
			}
			applyTheme();
			var vars = {};
			Object.keys( VARS ).forEach( function ( name ) {
				vars[ name ] = embed.style.getPropertyValue( name );
			} );
			list[ i ].setAttribute( 'data-igp-themed', '1' );
			source.postMessage( {
				type: 'igp:theme',
				blend: embed.getAttribute( 'data-igp-blend' ) || 'balanced',
				vars: vars,
				fonts: fontLinks()
			}, '*' );
		}
	}

	/* Light and dark mode ------------------------------------------------ */

	// Embeds with data-igp-scheme-mode: auto (the visitor's device), toggle (the
	// device, or the visitor's own choice from the button), light or dark. The
	// embedded site is told the mode (igp-child.js sets class "dark" or "light",
	// data-theme and color-scheme on its <html>).
	var schemeQuery = window.matchMedia ? window.matchMedia( '(prefers-color-scheme: dark)' ) : null;

	function storedScheme() {
		try {
			return window.localStorage.getItem( 'igp-scheme' ) || '';
		} catch ( e ) {
			return '';
		}
	}

	function schemeFor( mode ) {
		if ( mode === 'light' || mode === 'dark' ) {
			return mode;
		}
		var stored = mode === 'toggle' ? storedScheme() : '';
		if ( stored === 'light' || stored === 'dark' ) {
			return stored;
		}
		return schemeQuery && schemeQuery.matches ? 'dark' : 'light';
	}

	function markScheme( el, scheme ) {
		el.setAttribute( 'data-igp-scheme', scheme );
		el.setAttribute( 'data-theme', scheme );
		el.setAttribute( 'data-color-scheme', scheme );
		el.classList.toggle( 'dark', scheme === 'dark' );
		el.classList.toggle( 'light', scheme === 'light' );
		el.style.colorScheme = scheme;
	}

	function applySchemes() {
		var list = document.querySelectorAll( '.igp-embed[data-igp-scheme-mode]' );
		var toggled = '';
		for ( var i = 0; i < list.length; i++ ) {
			var mode = list[ i ].getAttribute( 'data-igp-scheme-mode' );
			var scheme = schemeFor( mode );
			markScheme( list[ i ], scheme );
			var root = list[ i ].shadowRoot ? list[ i ].shadowRoot.querySelector( '.igp-root' ) : null;
			if ( root ) {
				markScheme( root, scheme );
			}
			var frame = list[ i ].querySelector( 'iframe.igp-frame' );
			if ( frame && frame.contentWindow ) {
				try {
					frame.contentWindow.postMessage( { type: 'igp:scheme', scheme: scheme }, '*' );
				} catch ( e ) {}
			}
			if ( mode === 'toggle' ) {
				toggled = scheme;
			}
		}
		if ( toggled ) {
			document.documentElement.setAttribute( 'data-igp-scheme', toggled );
		}
	}

	if ( schemeQuery ) {
		if ( schemeQuery.addEventListener ) {
			schemeQuery.addEventListener( 'change', applySchemes );
		} else if ( schemeQuery.addListener ) {
			schemeQuery.addListener( applySchemes );
		}
	}

	// A cross-origin frame without igp-child.js never says igp:ready, so tell it
	// the scheme each time it loads (load does not bubble, so listen in capture).
	document.addEventListener( 'load', function ( e ) {
		var frame = e.target;
		if ( ! frame || frame.tagName !== 'IFRAME' || ! frame.classList.contains( 'igp-frame' ) ) {
			return;
		}
		var embed = frame.closest( '.igp-embed[data-igp-scheme-mode]' );
		if ( embed && frame.contentWindow ) {
			try {
				frame.contentWindow.postMessage( { type: 'igp:scheme', scheme: schemeFor( embed.getAttribute( 'data-igp-scheme-mode' ) ) }, '*' );
			} catch ( err ) {}
		}
	}, true );

	document.addEventListener( 'click', function ( e ) {
		var button = e.target.closest ? e.target.closest( '.igp-scheme-toggle' ) : null;
		if ( ! button ) {
			return;
		}
		var next = document.documentElement.getAttribute( 'data-igp-scheme' ) === 'dark' ? 'light' : 'dark';
		try {
			window.localStorage.setItem( 'igp-scheme', next );
		} catch ( err ) {}
		applySchemes();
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
				// The site's own menu bar, kept at the top of the frame, covers the section's top.
				var navH = parseInt( data.navHeight, 10 ) || 0;
				scrollToY( top + inner - topOffset( pendingNav ) - navH );
				pendingNav = null;
			}
		}
	}

	function embedFor( nav ) {
		return document.querySelector( '.igp-embed[data-igp-source="' + nav.getAttribute( 'data-igp-for' ) + '"]' );
	}

	// A section of an inline or Isolated embed.
	function targetIn( embed, id ) {
		if ( embed.shadowRoot ) {
			return embed.shadowRoot.getElementById( id );
		}
		var t = document.getElementById( id );
		return t && embed.contains( t ) ? t : null;
	}

	// Links in the site's own menu bar, kept as the section menu (inline and
	// Isolated engines; in a shadow root the click is retargeted, so look along
	// the event's path).
	function siteNavClick( e ) {
		var path = e.composedPath ? e.composedPath() : [];
		var link = null;
		var bar = null;
		var embed = null;
		for ( var i = 0; i < path.length; i++ ) {
			var n = path[ i ];
			if ( ! n || n.nodeType !== 1 ) {
				continue;
			}
			if ( ! link && n.tagName === 'A' ) {
				link = n;
			}
			if ( ! bar && n.hasAttribute( 'data-igp-site-nav' ) ) {
				bar = n;
			}
			if ( n.classList && n.classList.contains( 'igp-embed' ) ) {
				embed = n;
				break;
			}
		}
		if ( ! link || ! bar || ! embed ) {
			return false;
		}
		var href = link.getAttribute( 'href' ) || '';
		if ( href.charAt( 0 ) !== '#' || href.length < 2 ) {
			return false;
		}
		var target = targetIn( embed, decodeURIComponent( href.slice( 1 ) ) );
		if ( ! target ) {
			return false;
		}
		e.preventDefault();
		e.stopPropagation();
		scrollToY( target.getBoundingClientRect().top + window.pageYOffset - headerBottom() - bar.offsetHeight - 8 );
		return true;
	}

	document.addEventListener( 'click', function ( e ) {
		if ( siteNavClick( e ) ) {
			return;
		}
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

		var target = targetIn( embed, id );
		if ( target ) {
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
		var navs = document.querySelectorAll( '.igp-subnav--sticky, .igp-site-nav-host' );
		var bottom = headerBottom();
		for ( var i = 0; i < navs.length; i++ ) {
			navs[ i ].style.setProperty( '--igp-sticky-top', bottom + 'px' );
		}
		// Frames whose own menu bar is the section menu: tell them how far the page
		// has scrolled past their top, so the bar stays in view below the header.
		var frames = document.querySelectorAll( 'iframe.igp-frame[data-igp-site-nav="1"]' );
		for ( var j = 0; j < frames.length; j++ ) {
			var r = frames[ j ].getBoundingClientRect();
			var offset = Math.max( 0, Math.min( bottom - r.top, r.height - 80 ) );
			if ( String( offset ) !== frames[ j ].getAttribute( 'data-igp-offset' ) ) {
				frames[ j ].setAttribute( 'data-igp-offset', String( offset ) );
				try {
					frames[ j ].contentWindow.postMessage( { type: 'igp:viewport', offset: Math.round( offset ) }, '*' );
				} catch ( e ) {}
			}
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
					var t = targetIn( embed, decodeURIComponent( links[ i ].getAttribute( 'href' ).slice( 1 ) ) );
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
	// Full-width pages: until a frame reports its height (or when it can't, because
	// the site has no igp-child.js), it fills the window below the theme's header.
	function fillWindow() {
		var list = document.querySelectorAll( '.igp-page--full iframe.igp-frame:not([data-igp-sized])' );
		var h = Math.max( 300, window.innerHeight - headerBottom() );
		for ( var i = 0; i < list.length; i++ ) {
			list[ i ].style.height = h + 'px';
		}
	}
	window.addEventListener( 'resize', fillWindow );

	// Called after embeds are added to the page later (snippet loader, builders).
	window.igpRefresh = function () {
		fillWindow();
		applySchemes();
		attachShadows();
		applyTheme();
		placeSticky();
		watchSections();
		ping();
	};

	// Builders' previews insert embeds without calling igpRefresh.
	if ( 'MutationObserver' in window ) {
		var queued = false;
		new MutationObserver( function () {
			if ( queued || ! document.querySelector( '.igp-embed--shadow > template, .igp-embed:not([data-igp-bridged])' ) ) {
				return;
			}
			queued = true;
			window.requestAnimationFrame( function () {
				queued = false;
				window.igpRefresh();
			} );
		} ).observe( document.documentElement, { childList: true, subtree: true } );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			fillWindow();
			applySchemes();
			attachShadows();
			applyTheme();
			placeSticky();
			watchSections();
		} );
	} else {
		fillWindow();
		applySchemes();
		attachShadows();
		applyTheme();
		placeSticky();
		watchSections();
	}
} )();
