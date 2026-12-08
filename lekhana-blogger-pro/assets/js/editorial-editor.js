/* Lekhana Blogger Pro – block editor: "Editorial status" select in the post status panel. Plain JS, no build step. */
( function ( wp ) {
	'use strict';
	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.data ) {
		return;
	}
	var cfg = window.lkbpEditorStatuses || { stages: [], labels: {} };
	var el = wp.element.createElement;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;
	var Slot = ( wp.editor && wp.editor.PluginPostStatusInfo ) || ( wp.editPost && wp.editPost.PluginPostStatusInfo );
	if ( ! Slot || ! useSelect ) {
		return;
	}

	function StatusSelect() {
		var status = useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'status' );
		}, [] );
		var saved = useSelect( function ( select ) {
			var p = select( 'core/editor' ).getCurrentPost();
			return p ? p.status : '';
		}, [] );
		var editPost = useDispatch( 'core/editor' ).editPost;
		var done = [ 'publish', 'future', 'private' ].indexOf( saved ) !== -1;
		if ( done ) {
			return el( 'div', { className: 'lkbp-status-info', style: { width: '100%', fontSize: '12px', color: '#667085' } },
				cfg.title + ': ' + ( cfg.labels[ saved ] || saved ) );
		}
		// Show the post's real status; never change it unless the user picks another one.
		var current = status === 'auto-draft' ? 'draft' : status;
		var color = '#98a2b3';
		var known = false;
		cfg.stages.forEach( function ( s ) {
			if ( s.value === current ) {
				color = s.color;
				known = true;
			}
		} );
		var options = cfg.stages.slice();
		if ( ! known && current ) {
			color = ( cfg.colors && cfg.colors[ current ] ) || color;
			options.unshift( { value: current, label: cfg.labels[ current ] || current, color: color } );
		}
		return el( 'div', { className: 'lkbp-status-info', style: { width: '100%' } },
			el( 'label', { htmlFor: 'lkbp-status-select', style: { display: 'flex', alignItems: 'center', gap: '6px', fontWeight: 600, marginBottom: '4px' } },
				el( 'span', { 'aria-hidden': true, style: { width: '10px', height: '10px', borderRadius: '50%', background: color, display: 'inline-block' } } ),
				cfg.title ),
			el( 'select', {
				id: 'lkbp-status-select',
				value: current,
				style: { width: '100%' },
				onChange: function ( e ) {
					if ( e.target.value !== current ) {
						editPost( { status: e.target.value } );
					}
				},
			}, options.map( function ( s ) {
				return el( 'option', { key: s.value, value: s.value }, s.label );
			} ) ),
			el( 'p', { style: { fontSize: '12px', color: '#667085', margin: '4px 0 0' } }, cfg.help )
		);
	}

	wp.plugins.registerPlugin( 'lkbp-editorial-status', {
		render: function () {
			return el( Slot, null, el( StatusSelect ) );
		},
	} );
}( window.wp ) );
