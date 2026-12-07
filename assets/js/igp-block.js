/**
 * Integrate GitHub Pages: "GitHub Page" block for the block editor.
 * Plain JavaScript (no build step) using the editor's wp.* packages.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var Placeholder = wp.components.Placeholder;
	var ServerSideRender = wp.serverSideRender;
	var data = window.igpBlock || { sources: [], addUrl: '' };
	var useRef = wp.element.useRef;
	var useEffect = wp.element.useEffect;

	// The server renders Isolated embeds as declarative Shadow DOM
	// (<template shadowrootmode>), which browsers only turn into a shadow root
	// while parsing a page. The editor inserts the preview with innerHTML, so
	// attach the shadow roots here, each time the preview changes.
	function attachShadows( root ) {
		var list = root.querySelectorAll( '.igp-embed--shadow > template[shadowrootmode]' );
		for ( var i = 0; i < list.length; i++ ) {
			var host = list[ i ].parentNode;
			if ( ! host.shadowRoot && host.attachShadow ) {
				host.attachShadow( { mode: 'open' } ).appendChild( list[ i ].content.cloneNode( true ) );
			}
		}
	}

	function Preview( props ) {
		var ref = useRef( null );
		useEffect( function () {
			var node = ref.current;
			if ( ! node ) {
				return;
			}
			attachShadows( node );
			var Observer = node.ownerDocument.defaultView.MutationObserver || window.MutationObserver;
			var observer = new Observer( function () {
				attachShadows( node );
			} );
			observer.observe( node, { childList: true, subtree: true } );
			return function () {
				observer.disconnect();
			};
		}, [] );
		return el(
			'div',
			{ ref: ref, className: 'igp-block-preview' },
			el( ServerSideRender, { block: 'integrate-github-pages/github-page', attributes: props.attributes } )
		);
	}

	var sourceOptions = [ { value: 0, label: __( '— Choose a saved page —', 'integrate-github-pages' ) } ].concat(
		data.sources.map( function ( s ) {
			return { value: s.id, label: s.title + ' (' + s.url + ')' };
		} )
	);
	var modeOptions = [
		{ value: '', label: __( 'As saved', 'integrate-github-pages' ) },
		{ value: 'auto', label: __( 'Auto', 'integrate-github-pages' ) },
		{ value: 'shadow', label: __( 'Isolated', 'integrate-github-pages' ) },
		{ value: 'inline', label: __( 'Blended inline', 'integrate-github-pages' ) },
		{ value: 'iframe', label: __( 'Seamless iframe', 'integrate-github-pages' ) },
		{ value: 'mirror', label: __( 'Mirrored app', 'integrate-github-pages' ) }
	];
	var menuOptions = [
		{ value: '', label: __( 'As saved', 'integrate-github-pages' ) },
		{ value: 'off', label: __( 'Off', 'integrate-github-pages' ) },
		{ value: 'auto', label: __( 'Automatic', 'integrate-github-pages' ) },
		{ value: 'menu', label: __( 'Site menu links', 'integrate-github-pages' ) },
		{ value: 'headings', label: __( 'Headings', 'integrate-github-pages' ) }
	];

	wp.blocks.registerBlockType( 'integrate-github-pages/github-page', {
		apiVersion: 3,
		title: __( 'GitHub Page', 'integrate-github-pages' ),
		category: 'embed',
		icon: 'embed-generic',
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = useBlockProps();

			var controls = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'GitHub Page', 'integrate-github-pages' ) },
					el( SelectControl, {
						label: __( 'Saved page', 'integrate-github-pages' ),
						value: a.source,
						options: sourceOptions,
						onChange: function ( v ) { set( { source: parseInt( v, 10 ) || 0 } ); }
					} ),
					el( SelectControl, {
						label: __( 'Display mode', 'integrate-github-pages' ),
						value: a.mode,
						options: modeOptions,
						onChange: function ( v ) { set( { mode: v } ); }
					} ),
					el( SelectControl, {
						label: __( 'Section menu', 'integrate-github-pages' ),
						value: a.menu,
						options: menuOptions,
						onChange: function ( v ) { set( { menu: v } ); }
					} )
				)
			);

			if ( ! a.source ) {
				return el(
					'div',
					blockProps,
					controls,
					el(
						Placeholder,
						{ icon: 'embed-generic', label: __( 'GitHub Page', 'integrate-github-pages' ) },
						el( SelectControl, {
							value: a.source,
							options: sourceOptions,
							onChange: function ( v ) { set( { source: parseInt( v, 10 ) || 0 } ); }
						} ),
						data.sources.length ? null : el( 'a', { href: data.addUrl, target: '_blank' }, __( 'Add a GitHub Pages URL first', 'integrate-github-pages' ) )
					)
				);
			}

			return el(
				'div',
				blockProps,
				controls,
				el( Preview, { attributes: a } )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
