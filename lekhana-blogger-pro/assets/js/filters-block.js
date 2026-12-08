/* Lekhana Blogger Pro – "Lekhana filters" block (server-rendered). */
( function ( wp ) {
	'use strict';
	if ( ! wp || ! wp.blocks || ! wp.element ) {
		return;
	}
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var C = wp.components;
	var SSR = wp.serverSideRender;
	var D = window.lkbpFiltersBlock || { fields: {}, layouts: [] };

	wp.blocks.registerBlockType( 'lekhana/filters', {
		apiVersion: 3,
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var fields = a.fields || [];
			var blockProps = be.useBlockProps ? be.useBlockProps() : {};
			var checks = Object.keys( D.fields ).map( function ( k ) {
				return el( C.CheckboxControl, {
					key: k,
					label: D.fields[ k ],
					checked: fields.indexOf( k ) > -1,
					onChange: function ( on ) {
						var next = fields.filter( function ( x ) {
							return x !== k;
						} );
						if ( on ) {
							next.push( k );
						}
						set( { fields: next } );
					},
				} );
			} );
			return el(
				'div',
				blockProps,
				el(
					be.InspectorControls,
					null,
					el(
						C.PanelBody,
						{ title: __( 'Filters', 'lekhana-blogger-pro' ), initialOpen: true },
						checks,
						el( C.SelectControl, {
							label: __( 'Categories as', 'lekhana-blogger-pro' ),
							value: a.style,
							options: [
								{ value: 'select', label: __( 'Drop-down', 'lekhana-blogger-pro' ) },
								{ value: 'chips', label: __( 'Buttons', 'lekhana-blogger-pro' ) },
							],
							onChange: function ( v ) {
								set( { style: v } );
							},
						} ),
						el( C.ToggleControl, {
							label: __( 'Update the list without reloading the page', 'lekhana-blogger-pro' ),
							checked: !! a.live,
							onChange: function ( v ) {
								set( { live: v } );
							},
						} )
					),
					el(
						C.PanelBody,
						{ title: __( 'List', 'lekhana-blogger-pro' ), initialOpen: true },
						el( C.ToggleControl, {
							label: __( 'Show its own list below the bar', 'lekhana-blogger-pro' ),
							help: a.showList ? '' : __( 'Without its own list, the bar changes the list of the page it is on (blog, category, tag or author page).', 'lekhana-blogger-pro' ),
							checked: !! a.showList,
							onChange: function ( v ) {
								set( { showList: v } );
							},
						} ),
						a.showList && el( C.SelectControl, {
							label: __( 'Layout', 'lekhana-blogger-pro' ),
							value: a.layout,
							options: D.layouts,
							onChange: function ( v ) {
								set( { layout: v } );
							},
						} ),
						a.showList && el( C.RangeControl, {
							label: __( 'Articles per page', 'lekhana-blogger-pro' ),
							value: a.count,
							min: 1,
							max: 50,
							onChange: function ( v ) {
								set( { count: v } );
							},
						} ),
						a.showList && el( C.TextControl, {
							label: __( 'Only these categories (slugs, comma separated)', 'lekhana-blogger-pro' ),
							value: a.category,
							onChange: function ( v ) {
								set( { category: v } );
							},
						} )
					)
				),
				el( C.Disabled, null, el( SSR, { block: 'lekhana/filters', attributes: a } ) )
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
