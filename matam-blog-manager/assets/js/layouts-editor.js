/* Matam Blog Manager – "Layout" panel in the block editor's post sidebar (post meta _matam_layout). */
( function ( wp ) {
	'use strict';
	if ( ! wp || ! wp.plugins || ! wp.data ) {
		return;
	}
	var cfg = window.matamLayoutEditor || {};
	var el = wp.element.createElement;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	if ( ! Panel ) {
		return;
	}
	function LayoutPanel() {
		var data = wp.data.useSelect( function ( select ) {
			var ed = select( 'core/editor' );
			var meta = ed.getEditedPostAttribute( 'meta' ) || {};
			return { value: meta._matam_layout || '', link: ed.getPermalink(), status: ed.getEditedPostAttribute( 'status' ) };
		}, [] );
		var edit = wp.data.useDispatch( 'core/editor' ).editPost;
		var preview = null;
		if ( 'publish' === data.status && data.link ) {
			var u = new URL( data.link );
			u.searchParams.set( 'matam_preview_layout', data.value || cfg.default || 'theme' );
			u.searchParams.set( '_wpnonce', cfg.nonce );
			preview = el( wp.components.ExternalLink, { href: u.toString() }, cfg.preview );
		}
		return el(
			Panel,
			{ name: 'matam-layout', title: cfg.title, className: 'matam-layout-panel' },
			el( wp.components.SelectControl, {
				label: cfg.label,
				value: data.value,
				options: cfg.options || [],
				help: cfg.help,
				__nextHasNoMarginBottom: true,
				onChange: function ( v ) {
					edit( { meta: { _matam_layout: v } } );
				},
			} ),
			preview ? el( 'p', { style: { marginTop: '12px' } }, preview ) : null
		);
	}
	wp.plugins.registerPlugin( 'matam-layout', { render: LayoutPanel, icon: 'layout' } );
}( window.wp ) );
