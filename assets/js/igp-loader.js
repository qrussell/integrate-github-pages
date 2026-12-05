/**
 * Integrate GitHub Pages: loads <div data-ghpages="3"></div> snippets that
 * WordPress didn't render on the server (for example in a builder's HTML
 * element). Each snippet is replaced by the embed from the REST API, scripts
 * included.
 */
( function () {
	'use strict';

	var config = window.igpLoader || {};

	function load( el ) {
		var key = el.getAttribute( 'data-ghpages' );
		if ( ! key || ! /^[\w-]+$/.test( key ) || ! config.root ) {
			return;
		}
		el.setAttribute( 'data-igp-loading', '1' );

		var params = [];
		[ 'mode', 'blend', 'menu', 'site-menu', 'scheme' ].forEach( function ( name ) {
			var value = el.getAttribute( 'data-' + name );
			if ( value ) {
				params.push( name.replace( '-', '_' ) + '=' + encodeURIComponent( value ) );
			}
		} );
		var url = config.root + encodeURIComponent( key ) + ( params.length ? ( config.root.indexOf( '?' ) === -1 ? '?' : '&' ) + params.join( '&' ) : '' );

		fetch( url, { credentials: 'same-origin' } )
			.then( function ( response ) {
				return response.ok ? response.json() : null;
			} )
			.then( function ( data ) {
				if ( ! data || typeof data.html !== 'string' ) {
					return;
				}
				// A contextual fragment runs the embed's scripts when inserted.
				var range = document.createRange();
				range.selectNode( el );
				var fragment = range.createContextualFragment( data.html );
				el.parentNode.replaceChild( fragment, el );
				if ( window.igpRefresh ) {
					window.igpRefresh();
				}
			} )
			.catch( function () {
				el.removeAttribute( 'data-igp-loading' );
			} );
	}

	function scan() {
		var list = document.querySelectorAll( '[data-ghpages]:not([data-igp-loading])' );
		for ( var i = 0; i < list.length; i++ ) {
			load( list[ i ] );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', scan );
	} else {
		scan();
	}
} )();
