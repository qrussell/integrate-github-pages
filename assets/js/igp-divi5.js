/**
 * Integrate GitHub Pages: "GitHub Page" module for the Divi 5 Visual Builder.
 *
 * Plain JavaScript (no build step) using Divi 5's globals. The plugin serves
 * this file after `window.igpDivi5 = { metadata, choose, sources, restRoot, nonce }`
 * (see includes/divi/class-igp-divi5.php).
 */
( function () {
	'use strict';

	var data = window.igpDivi5;
	var vendor = window.vendor || {};
	var divi = window.divi || {};
	if ( ! data || ! vendor.React || ! vendor.wp || ! vendor.wp.hooks || ! divi.moduleLibrary || ! divi.module ) {
		return;
	}

	var React = vendor.React;
	var h = React.createElement;
	var hooks = vendor.wp.hooks;
	var ModuleContainer = divi.module.ModuleContainer;
	var StyleContainer = divi.module.StyleContainer;

	// "Saved page" options: the saved pages.
	var metadata = JSON.parse( JSON.stringify( data.metadata ) );
	var options = { '0': { label: data.choose || '— Choose a saved page —' } };
	( data.sources || [] ).forEach( function ( s ) {
		options[ String( s.id ) ] = { label: s.title };
	} );
	metadata.attributes.source.settings.innerContent.item.component.props.options = options;

	function value( attrs, name ) {
		var v = attrs && attrs[ name ] && attrs[ name ].innerContent && attrs[ name ].innerContent.desktop;
		return v && v.value !== undefined ? String( v.value ) : '';
	}

	// Design settings (spacing, background, border, ...).
	function Styles( props ) {
		return h(
			StyleContainer,
			{ mode: props.mode, state: props.state, noStyleTag: props.noStyleTag },
			props.elements.style( { attrName: 'module' } )
		);
	}

	// Builder preview: the same HTML the page will show, from the REST API.
	function Edit( props ) {
		var attrs = props.attrs || {};
		var source = value( attrs, 'source' );
		var mode = value( attrs, 'mode' );
		var menu = value( attrs, 'menu' );
		var state = React.useState( { html: '', loading: false } );
		var preview = state[ 0 ];
		var setPreview = state[ 1 ];

		React.useEffect( function () {
			if ( ! source || source === '0' ) {
				setPreview( { html: '', loading: false } );
				return undefined;
			}
			var cancelled = false;
			setPreview( { html: '', loading: true } );
			var query = [];
			if ( mode ) {
				query.push( 'mode=' + encodeURIComponent( mode ) );
			}
			if ( menu ) {
				query.push( 'menu=' + encodeURIComponent( menu ) );
			}
			var url = data.restRoot + encodeURIComponent( source ) + ( query.length ? ( data.restRoot.indexOf( '?' ) === -1 ? '?' : '&' ) + query.join( '&' ) : '' );
			window.fetch( url, { credentials: 'same-origin', headers: { 'X-WP-Nonce': data.nonce } } )
				.then( function ( r ) {
					return r.ok ? r.json() : { html: '' };
				} )
				.then( function ( json ) {
					if ( ! cancelled ) {
						setPreview( { html: json.html || '', loading: false } );
					}
				} )
				.catch( function () {
					if ( ! cancelled ) {
						setPreview( { html: '', loading: false } );
					}
				} );
			return function () {
				cancelled = true;
			};
		}, [ source, mode, menu ] );

		var body;
		if ( ! source || source === '0' ) {
			body = h( 'div', { className: 'igp-divi5-placeholder', style: { padding: '24px', border: '1px dashed #bbb', textAlign: 'center' } }, 'GitHub Page: choose a saved page in the module settings.' );
		} else if ( preview.loading ) {
			body = h( 'div', { style: { padding: '24px', textAlign: 'center' } }, 'Loading GitHub Page…' );
		} else {
			body = h( 'div', { className: 'igp-divi5-preview', dangerouslySetInnerHTML: { __html: preview.html } } );
		}

		return h(
			ModuleContainer,
			{
				attrs: attrs,
				elements: props.elements,
				id: props.id,
				name: props.name,
				stylesComponent: Styles,
				isLooped: props.isLooped,
				loopIndex: props.loopIndex
			},
			props.elements.styleComponents( { attrName: 'module' } ),
			body
		);
	}

	// Pages built with the Divi 4 module ([igp_ghpages]) become this module.
	var conversionOutline = {
		advanced: {
			admin_label: 'module.meta.adminLabel',
			animation: 'module.decoration.animation',
			background: 'module.decoration.background',
			borders: { 'default': 'module.decoration.border' },
			box_shadow: { 'default': 'module.decoration.boxShadow' },
			disabled_on: 'module.decoration.disabledOn',
			filters: { 'default': 'module.decoration.filters' },
			height: 'module.decoration.sizing',
			margin_padding: 'module.decoration.spacing',
			max_width: 'module.decoration.sizing',
			module: 'module.advanced.htmlAttributes',
			overflow: 'module.decoration.overflow',
			position_fields: 'module.decoration.position',
			scroll: 'module.decoration.scroll',
			sticky: 'module.decoration.sticky',
			transform: 'module.decoration.transform',
			transition: 'module.decoration.transition',
			z_index: 'module.decoration.zIndex'
		},
		module: {
			source: 'source.innerContent.*',
			mode: 'mode.innerContent.*',
			menu: 'menu.innerContent.*'
		}
	};

	// Module icon.
	hooks.addFilter( 'divi.iconLibrary.icon.map', 'integrateGithubPages', function ( icons ) {
		var out = Object.assign( {}, icons );
		out[ 'igp/module-github-page' ] = {
			name: 'igp/module-github-page',
			viewBox: '0 0 24 24',
			component: function () {
				return h( 'path', { d: 'M12 .5a11.5 11.5 0 0 0-3.64 22.41c.58.1.79-.25.79-.56v-2c-3.2.7-3.88-1.37-3.88-1.37-.52-1.33-1.28-1.68-1.28-1.68-1.04-.71.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.76 2.7 1.25 3.36.96.1-.75.4-1.25.73-1.54-2.56-.29-5.25-1.28-5.25-5.68 0-1.26.45-2.28 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.17 1.18a11 11 0 0 1 5.77 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.11 3.05.74.81 1.19 1.83 1.19 3.09 0 4.41-2.69 5.38-5.26 5.67.41.36.78 1.06.78 2.14v3.17c0 .31.21.67.8.56A11.5 11.5 0 0 0 12 .5Z' } );
			}
		};
		return out;
	} );

	hooks.addAction( 'divi.moduleLibrary.registerModuleLibraryStore.after', 'integrateGithubPages', function () {
		divi.moduleLibrary.registerModule( metadata, {
			conversionOutline: conversionOutline,
			renderers: { edit: Edit },
			callbacks: divi.moduleUtils && divi.moduleUtils.elementsCallbacks ? { content: { elements: divi.moduleUtils.elementsCallbacks } } : undefined
		} );
	} );
} )();
