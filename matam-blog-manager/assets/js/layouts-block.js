/* Matam Blog Manager – "Matam posts" block (rendered on the server). */
( function ( wp ) {
	'use strict';
	if ( ! wp || ! wp.blocks ) {
		return;
	}
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var C = wp.components;
	var BE = wp.blockEditor;
	var SSR = wp.serverSideRender;
	var cfg = window.matamBlock || { layouts: [], cats: [], types: [] };

	wp.blocks.registerBlockType( 'matam/posts', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = BE.useBlockProps ? BE.useBlockProps() : {};
			return el(
				'div',
				blockProps,
				el(
					BE.InspectorControls,
					null,
					el(
						C.PanelBody,
						{ title: __( 'Articles', 'matam-blog-manager' ), initialOpen: true },
						el( C.SelectControl, { label: __( 'Layout', 'matam-blog-manager' ), value: a.layout, options: cfg.layouts, onChange: function ( v ) { set( { layout: v } ); }, __nextHasNoMarginBottom: true } ),
						cfg.types.length > 1 ? el( C.SelectControl, { label: __( 'Post type', 'matam-blog-manager' ), value: a.postType, options: cfg.types, onChange: function ( v ) { set( { postType: v } ); }, __nextHasNoMarginBottom: true } ) : null,
						el( C.SelectControl, { label: __( 'Category', 'matam-blog-manager' ), value: a.category, options: cfg.cats, onChange: function ( v ) { set( { category: v } ); }, __nextHasNoMarginBottom: true } ),
						el( C.TextControl, { label: __( 'Tag (slug)', 'matam-blog-manager' ), value: a.tag, onChange: function ( v ) { set( { tag: v } ); }, __nextHasNoMarginBottom: true } ),
						el( C.RangeControl, { label: __( 'Number of articles', 'matam-blog-manager' ), value: a.count, min: 1, max: 30, onChange: function ( v ) { set( { count: v || 6 } ); } } ),
						el( C.SelectControl, {
							label: __( 'Order', 'matam-blog-manager' ),
							value: a.orderBy,
							options: [
								{ value: 'date', label: __( 'Newest first', 'matam-blog-manager' ) },
								{ value: 'modified', label: __( 'Recently updated', 'matam-blog-manager' ) },
								{ value: 'comment_count', label: __( 'Most comments', 'matam-blog-manager' ) },
								{ value: 'title', label: __( 'Title', 'matam-blog-manager' ) },
								{ value: 'rand', label: __( 'Random', 'matam-blog-manager' ) },
							],
							onChange: function ( v ) { set( { orderBy: v } ); },
							__nextHasNoMarginBottom: true,
						} ),
						el( C.RangeControl, { label: __( 'Columns (0 = as in Matam Blog › Layouts)', 'matam-blog-manager' ), value: a.columns, min: 0, max: 6, onChange: function ( v ) { set( { columns: v || 0 } ); } } ),
						el( C.ToggleControl, { label: __( 'Show excerpts', 'matam-blog-manager' ), checked: !! a.excerpt, onChange: function ( v ) { set( { excerpt: v } ); }, __nextHasNoMarginBottom: true } ),
						el( C.SelectControl, {
							label: __( 'More articles', 'matam-blog-manager' ),
							value: a.pagination,
							options: [
								{ value: 'none', label: __( 'None', 'matam-blog-manager' ) },
								{ value: 'numbers', label: __( 'Page numbers', 'matam-blog-manager' ) },
								{ value: 'prev_next', label: __( 'Newer / older links', 'matam-blog-manager' ) },
								{ value: 'load_more', label: __( '"Load more" button', 'matam-blog-manager' ) },
								{ value: 'infinite', label: __( 'Infinite scroll', 'matam-blog-manager' ) },
							],
							onChange: function ( v ) { set( { pagination: v } ); },
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el( wp.components.Disabled, null, el( SSR, { block: 'matam/posts', attributes: a } ) )
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
