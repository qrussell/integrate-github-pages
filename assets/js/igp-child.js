/**
 * Integrate GitHub Pages: add this script to a GitHub Pages site so that the
 * WordPress plugin can size its iframe to fit the page (auto-height).
 *
 *   <script src="https://YOUR-WORDPRESS-SITE/wp-content/plugins/integrate-github-pages/assets/js/igp-child.js" defer></script>
 *
 * or copy this file into the site. It does nothing when the page is not in an
 * iframe. It sends the page height and section positions to the parent page,
 * and takes on the theme values the plugin sends (fonts and colours, by blend
 * level); it reads nothing else from the parent page.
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
			// A header goes only when it holds a menu and no page title (h1): a header
			// that is the page's hero section stays, and a menu inside it goes on its own.
			var isHeader = list[ i ].matches( 'header, [role="banner"]' );
			if ( isHeader && ( ! list[ i ].querySelector( 'nav, [role="navigation"]' ) || list[ i ].querySelector( 'h1' ) ) ) {
				continue;
			}
			if ( ! list[ i ].closest( 'main, article, [role="main"]' ) ) {
				list[ i ].style.setProperty( 'display', 'none', 'important' );
			}
		}
	}
	// Remembered for the frame's later pages (links inside the embedded site).
	var flag = /[?&]igp_hide_chrome=([01])(&|$)/.exec( window.location.search );
	var hide = !! flag && flag[ 1 ] === '1';
	try {
		if ( flag ) {
			window.sessionStorage.setItem( 'igp_hide_chrome', flag[ 1 ] );
		} else {
			hide = window.sessionStorage.getItem( 'igp_hide_chrome' ) === '1';
		}
	} catch ( e ) {}
	if ( hide ) {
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
	/* Theme ------------------------------------------------------------ */

	var theme = null;
	var themeStyle = null;
	var swapping = false;

	function clean( value ) {
		return String( value || '' ).replace( /[;{}<>\\]/g, '' ).slice( 0, 300 );
	}

	function norm( value ) {
		return String( value || '' ).replace( /"/g, "'" ).replace( /\s*,\s*/g, ', ' ).trim();
	}

	// The site's own body and heading fonts, as the page computes them.
	var siteFonts = null;
	function readSiteFonts() {
		if ( siteFonts ) {
			return siteFonts;
		}
		var head = document.querySelector( 'h1, h2' );
		siteFonts = {
			body: norm( window.getComputedStyle( document.body ).fontFamily ),
			heading: head ? norm( window.getComputedStyle( head ).fontFamily ) : ''
		};
		if ( siteFonts.heading === siteFonts.body ) {
			siteFonts.heading = '';
		}
		return siteFonts;
	}

	// Replace the site's main fonts with the theme's in every stylesheet the page
	// may read (the site's own and Tailwind's), keeping them as fallbacks.
	function swapRules( rules, fonts ) {
		for ( var i = 0; i < rules.length; i++ ) {
			var rule = rules[ i ];
			if ( rule.cssRules ) {
				swapRules( rule.cssRules, fonts );
			}
			if ( ! rule.style || ! rule.style.fontFamily || rule.style.fontFamily.indexOf( '--igp-' ) !== -1 ) {
				continue;
			}
			var value = norm( rule.style.fontFamily );
			var prio = rule.style.getPropertyPriority( 'font-family' );
			if ( value === fonts.body ) {
				rule.style.setProperty( 'font-family', 'var(--igp-font, ' + value + ')', prio );
			} else if ( fonts.heading && value === fonts.heading ) {
				rule.style.setProperty( 'font-family', 'var(--igp-heading-font, var(--igp-font, ' + value + '))', prio );
			}
		}
	}

	function swapFonts() {
		if ( swapping || ! theme || theme.blend === 'original' ) {
			return;
		}
		swapping = true;
		var fonts = readSiteFonts();
		for ( var i = 0; i < document.styleSheets.length; i++ ) {
			try {
				swapRules( document.styleSheets[ i ].cssRules, fonts );
			} catch ( e ) {} // Stylesheets from other sites can't be read.
		}
		swapping = false;
	}

	function applyTheme( data ) {
		var blend = [ 'original', 'balanced', 'theme' ].indexOf( data.blend ) !== -1 ? data.blend : 'balanced';
		theme = { blend: blend };
		if ( blend === 'original' ) {
			return;
		}
		readSiteFonts();

		var head = document.head || document.documentElement;
		( Array.isArray( data.fonts ) ? data.fonts : [] ).forEach( function ( href ) {
			if ( typeof href === 'string' && /^https:\/\/(fonts\.googleapis\.com|fonts\.bunny\.net|use\.typekit\.net|fonts\.adobe\.com)\//i.test( href ) && ! document.querySelector( 'link[data-igp-font="' + href.replace( /"/g, '' ) + '"]' ) ) {
				var link = document.createElement( 'link' );
				link.rel = 'stylesheet';
				link.href = href;
				link.setAttribute( 'data-igp-font', href );
				head.appendChild( link );
			}
		} );

		var vars = data.vars && typeof data.vars === 'object' ? data.vars : {};
		[ '--igp-font', '--igp-heading-font', '--igp-text', '--igp-heading', '--igp-link' ].forEach( function ( name ) {
			if ( vars[ name ] ) {
				document.documentElement.style.setProperty( name, clean( vars[ name ] ) );
			}
		} );

		var css = '';
		if ( blend === 'theme' ) {
			css += 'html,body{background:transparent !important;color:var(--igp-text,inherit) !important}'
				+ 'h1,h2,h3,h4,h5,h6{color:var(--igp-heading,var(--igp-text,inherit)) !important}'
				+ 'a{color:var(--igp-link,inherit) !important}';
		}
		if ( ! themeStyle ) {
			themeStyle = document.createElement( 'style' );
			themeStyle.setAttribute( 'data-igp-theme', '' );
			head.appendChild( themeStyle );
		}
		themeStyle.textContent = css;

		swapFonts();
		// Tailwind's CDN script and other scripts add styles later: swap those too.
		if ( 'MutationObserver' in window ) {
			new MutationObserver( function () {
				swapFonts();
			} ).observe( head, { childList: true, subtree: true, characterData: true } );
		}
		report( true );
	}

	window.addEventListener( 'message', function ( event ) {
		if ( event.source !== window.parent || ! event.data ) {
			return;
		}
		if ( event.data.type === 'igp:ping' ) {
			report( true );
		}
		if ( event.data.type === 'igp:theme' && ! theme ) {
			var data = event.data;
			theme = { blend: 'original' }; // Until applied: take only the first message.
			// After load, so the site's fonts (and Tailwind's styles) are in place to be read.
			if ( document.readyState === 'complete' ) {
				applyTheme( data );
			} else {
				window.addEventListener( 'load', function () {
					applyTheme( data );
				} );
			}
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
	window.parent.postMessage( { type: 'igp:ready' }, '*' );
} )();
