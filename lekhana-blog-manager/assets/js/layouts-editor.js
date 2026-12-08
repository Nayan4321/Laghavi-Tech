/* Lekhana Blog Manager – "Layout" panel in the block editor's post sidebar (post meta _lekhana_layout). */
( function ( wp ) {
	'use strict';
	if ( ! wp || ! wp.plugins || ! wp.data ) {
		return;
	}
	var cfg = window.lekhanaLayoutEditor || {};
	var el = wp.element.createElement;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	if ( ! Panel ) {
		return;
	}
	function LayoutPanel() {
		var data = wp.data.useSelect( function ( select ) {
			var ed = select( 'core/editor' );
			var meta = ed.getEditedPostAttribute( 'meta' ) || {};
			return { value: meta._lekhana_layout || '', link: ed.getPermalink(), status: ed.getEditedPostAttribute( 'status' ) };
		}, [] );
		var edit = wp.data.useDispatch( 'core/editor' ).editPost;
		var preview = null;
		if ( 'publish' === data.status && data.link ) {
			var u = new URL( data.link );
			u.searchParams.set( 'lekhana_preview_layout', data.value || cfg.default || 'theme' );
			u.searchParams.set( '_wpnonce', cfg.nonce );
			preview = el( wp.components.ExternalLink, { href: u.toString() }, cfg.preview );
		}
		return el(
			Panel,
			{ name: 'lekhana-layout', title: cfg.title, className: 'lekhana-layout-panel' },
			el( wp.components.SelectControl, {
				label: cfg.label,
				value: data.value,
				options: cfg.options || [],
				help: cfg.help,
				__nextHasNoMarginBottom: true,
				onChange: function ( v ) {
					edit( { meta: { _lekhana_layout: v } } );
				},
			} ),
			preview ? el( 'p', { style: { marginTop: '12px' } }, preview ) : null
		);
	}
	wp.plugins.registerPlugin( 'lekhana-layout', { render: LayoutPanel, icon: 'layout' } );
}( window.wp ) );
