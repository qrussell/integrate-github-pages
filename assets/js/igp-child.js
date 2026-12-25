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
	// The site's menu bar, when it stays as the WordPress page's section menu
	// (?igp_site_nav=1): its first page-level menu, or the header that holds it.
	var siteNav = null;

	function isMenuBar( el ) {
		if ( el.matches( 'header, [role="banner"]' ) ) {
			return !! el.querySelector( 'nav, [role="navigation"]' ) && ! el.querySelector( 'h1' );
		}
		return el.matches( 'nav, [role="navigation"]' );
	}

	function findSiteNav() {
		var list = document.querySelectorAll( 'header, nav, [role="banner"], [role="navigation"]' );
		for ( var i = 0; i < list.length; i++ ) {
			if ( ! list[ i ].closest( 'main, article, [role="main"]' ) && ! list[ i ].parentElement.closest( 'nav, header' ) && isMenuBar( list[ i ] ) ) {
				return list[ i ];
			}
		}
		return null;
	}

	function hideChrome() {
		if ( keepNav ) {
			siteNav = findSiteNav();
			if ( siteNav ) {
				siteNav.setAttribute( 'data-igp-site-nav', '1' );
				siteNav.style.setProperty( 'position', 'relative', 'important' );
				siteNav.style.setProperty( 'z-index', '1000' );
				siteNav.style.setProperty( 'will-change', 'transform' );
			}
		}
		var list = document.querySelectorAll( 'header, nav, footer, [role="banner"], [role="navigation"], [role="contentinfo"]' );
		for ( var i = 0; i < list.length; i++ ) {
			if ( siteNav && ( list[ i ] === siteNav || siteNav.contains( list[ i ] ) || list[ i ].contains( siteNav ) ) ) {
				continue;
			}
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
	function option( name ) {
		var m = new RegExp( '[?&]' + name + '=([01])(&|$)' ).exec( window.location.search );
		try {
			if ( m ) {
				window.sessionStorage.setItem( name, m[ 1 ] );
				return m[ 1 ] === '1';
			}
			return window.sessionStorage.getItem( name ) === '1';
		} catch ( e ) {
			return !! m && m[ 1 ] === '1';
		}
	}
	var hide = option( 'igp_hide_chrome' );

	/* Light and dark mode: the WordPress page says which (igp_scheme=auto|toggle|
	   light|dark in the address, then igp:scheme messages). Sites style both
	   with html.dark / html.light, [data-theme], or Tailwind's darkMode: 'class';
	   site scripts can listen for the "igp:scheme" event on window. */
	function applyScheme( scheme ) {
		if ( scheme !== 'light' && scheme !== 'dark' ) {
			return;
		}
		var root = document.documentElement;
		if ( root.getAttribute( 'data-theme' ) === scheme && root.classList.contains( scheme ) ) {
			return;
		}
		root.classList.toggle( 'dark', scheme === 'dark' );
		root.classList.toggle( 'light', scheme === 'light' );
		root.setAttribute( 'data-theme', scheme );
		root.setAttribute( 'data-color-scheme', scheme );
		root.style.colorScheme = scheme;
		try {
			window.dispatchEvent( new CustomEvent( 'igp:scheme', { detail: { scheme: scheme } } ) );
		} catch ( e ) {}
	}
	var schemeParam = /[?&]igp_scheme=(auto|toggle|light|dark)(&|$)/.exec( window.location.search );
	var schemeMode = schemeParam ? schemeParam[ 1 ] : '';
	try {
		if ( schemeMode ) {
			window.sessionStorage.setItem( 'igp_scheme', schemeMode );
		} else {
			schemeMode = window.sessionStorage.getItem( 'igp_scheme' ) || '';
		}
	} catch ( e ) {}
	if ( schemeMode === 'light' || schemeMode === 'dark' ) {
		applyScheme( schemeMode );
	} else if ( schemeMode ) {
		var chosen = '';
		try {
			chosen = schemeMode === 'toggle' ? window.localStorage.getItem( 'igp-scheme' ) || '' : '';
		} catch ( e ) {}
		applyScheme( chosen === 'light' || chosen === 'dark' ? chosen : ( window.matchMedia && window.matchMedia( '(prefers-color-scheme: dark)' ).matches ? 'dark' : 'light' ) );
	}
	var keepNav = hide && option( 'igp_site_nav' );
	var forceSticky = ! hide && option( 'igp_sticky' );
	if ( hide ) {
		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', hideChrome );
		} else {
			hideChrome();
		}
	} else {
		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', keepStickyBar );
		} else {
			keepStickyBar();
		}
	}

	// Shown as on GitHub Pages: a menu bar the site makes sticky can't stick in a
	// frame that grows to fit its content (the frame never scrolls), so it follows
	// the WordPress page's scrolling instead, like a kept section menu. With
	// "Keep the site's menu bar in view" (igp_sticky=1) it does so even when the
	// site doesn't make it sticky.
	function keepStickyBar() {
		var bar = findSiteNav();
		if ( ! bar || ( ! forceSticky && window.getComputedStyle( bar ).position !== 'sticky' ) ) {
			return;
		}
		siteNav = bar;
		siteNav.setAttribute( 'data-igp-site-nav', '1' );
		siteNav.style.setProperty( 'position', 'relative', 'important' );
		siteNav.style.setProperty( 'z-index', '1000' );
		siteNav.style.setProperty( 'will-change', 'transform' );
		if ( window.parent !== window ) {
			window.parent.postMessage( { type: 'igp:siteNav' }, '*' );
		}
	}

	var last = 0;

	// The height of the page's content. The <html> element's scrollHeight is never
	// less than the frame's own height, so measuring it alone lets a frame grow
	// but never shrink to fit a short page. Measure the body instead (with its
	// margins), and use <html> only when the content really overflows the frame
	// (for example absolutely positioned parts outside the body).
	//
	// A first or last child's margin (such as <main style="margin:32px auto">)
	// can collapse through the body's edge: it then sits outside the body's
	// box, so the body alone measures too short. The frame was then sized too
	// small, <html> overflowed, the next measure was the full height, and the
	// frame kept switching between the two heights (flicker). Count the margin
	// that collapses through each edge, so the height is the same at both sizes.
	function inFlow( el ) {
		var cs = window.getComputedStyle( el );
		return 'none' !== cs.display && 'absolute' !== cs.position && 'fixed' !== cs.position;
	}

	function collapsedMargin( b, side ) {
		var edge = 'top' === side ? 'Top' : 'Bottom';
		var cs = window.getComputedStyle( b );
		var margin = parseFloat( cs[ 'margin' + edge ] ) || 0;
		var el = b;
		for ( var depth = 0; depth < 20; depth++ ) {
			var s = window.getComputedStyle( el );
			if ( ( parseFloat( s[ 'padding' + edge ] ) || 0 ) > 0 ||
				( parseFloat( s[ 'border' + edge + 'Width' ] ) || 0 ) > 0 ||
				-1 === [ 'block', 'list-item' ].indexOf( s.display ) ||
				( el !== b && 'visible' !== s.overflow && '' !== s.overflow ) ) {
				break;
			}
			var kids = Array.prototype.filter.call( el.children, inFlow );
			var next = 'top' === side ? kids[ 0 ] : kids[ kids.length - 1 ];
			if ( ! next ) {
				break;
			}
			margin = Math.max( margin, parseFloat( window.getComputedStyle( next )[ 'margin' + edge ] ) || 0 );
			el = next;
		}
		return margin;
	}

	function height() {
		var b = document.body;
		var h = document.documentElement;
		if ( ! b ) {
			return h.scrollHeight;
		}
		var content = Math.max( b.scrollHeight, b.offsetHeight ) +
			collapsedMargin( b, 'top' ) + collapsedMargin( b, 'bottom' );
		if ( h.scrollHeight > h.clientHeight + 1 ) {
			content = Math.max( content, h.scrollHeight );
		}
		return Math.ceil( content );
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
		if ( event.data.type === 'igp:scheme' ) {
			applyScheme( event.data.scheme );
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
				goTo( target, event.data.id );
			}
		}
		// How far the WordPress page has scrolled past the frame's top: keep the
		// site's menu bar in view (an auto-height frame never scrolls itself).
		if ( event.data.type === 'igp:viewport' && siteNav ) {
			var offset = Math.max( 0, parseInt( event.data.offset, 10 ) || 0 );
			siteNav.style.transform = offset ? 'translateY(' + offset + 'px)' : '';
		}
	} );

	// Scroll to a section: the frame itself (when it has a scrollbar), and the
	// WordPress page (for frames that grow to fit their content).
	function goTo( target, id ) {
		var top = target.getBoundingClientRect().top + window.pageYOffset;
		var navH = siteNav ? siteNav.offsetHeight : 0;
		window.scrollTo( { top: Math.max( 0, top - navH ), behavior: 'smooth' } );
		window.parent.postMessage( { type: 'igp:anchor', id: id, top: top, navHeight: navH }, '*' );
	}

	// The mirror's folder when this is a Mirrored app, else ''.
	var mirrorMatch = window.location.pathname.match( /^.*?\/ghpages\/\d+\/[^\/]+\// );
	var mirrorBase = mirrorMatch ? mirrorMatch[ 0 ] : '';

	// Same-page links in the site (its menu bar and anywhere else).
	document.addEventListener( 'click', function ( e ) {
		var link = e.target.closest ? e.target.closest( 'a[href]' ) : null;
		if ( ! link || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey ) {
			return;
		}
		var url;
		try {
			url = new URL( link.href, window.location.href );
		} catch ( err ) {
			return;
		}
		// Links to other sites can't open inside the frame (most refuse to be framed):
		// open them in the whole window, unless the site chose a target itself.
		// A Mirrored app runs from the WordPress site's own address, so a link to
		// the WordPress site is same-origin too: anything outside the mirror's
		// folder (uploads/ghpages/<id>/<version>/) leaves the app as well.
		var leaves = url.origin !== window.location.origin || ( mirrorBase && url.pathname.indexOf( mirrorBase ) !== 0 );
		if ( leaves && /^https?:$/.test( url.protocol ) && ! link.getAttribute( 'target' ) ) {
			e.preventDefault();
			window.open( url.href, '_top' );
			return;
		}
		if ( url.hash.length < 2 || url.origin !== window.location.origin || url.pathname !== window.location.pathname ) {
			return;
		}
		var id = decodeURIComponent( url.hash.slice( 1 ) );
		var target = document.getElementById( id );
		if ( ! target ) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		goTo( target, id );
	}, true );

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
