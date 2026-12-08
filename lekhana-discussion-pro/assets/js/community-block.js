/* "Community (Lekhana)" block: server-rendered, settings in the sidebar. */
( function ( wp ) {
	'use strict';
	if ( ! wp || ! wp.blocks ) {
		return;
	}
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var IC = wp.blockEditor.InspectorControls;
	var C = wp.components;
	wp.blocks.registerBlockType( 'lekhana/community', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = function ( k ) {
				return function ( v ) {
					var o = {};
					o[ k ] = 'count' === k ? parseInt( v, 10 ) || 5 : v;
					props.setAttributes( o );
				};
			};
			return el( 'div', wp.blockEditor.useBlockProps(),
				el( IC, null,
					el( C.PanelBody, { title: __( 'Community', 'lekhana-discussion-pro' ) },
						el( C.SelectControl, { label: __( 'Show', 'lekhana-discussion-pro' ), value: a.show, onChange: set( 'show' ), options: [
							{ value: 'leaderboard', label: __( 'Leaderboard', 'lekhana-discussion-pro' ) },
							{ value: 'top_commenters', label: __( 'Top commenters', 'lekhana-discussion-pro' ) },
							{ value: 'most_liked', label: __( 'Most liked comments', 'lekhana-discussion-pro' ) },
							{ value: 'trending', label: __( 'Trending discussions', 'lekhana-discussion-pro' ) }
						] } ),
						el( C.SelectControl, { label: __( 'Period', 'lekhana-discussion-pro' ), value: a.period, onChange: set( 'period' ), options: [
							{ value: 'week', label: __( 'Last 7 days', 'lekhana-discussion-pro' ) },
							{ value: 'month', label: __( 'Last 30 days', 'lekhana-discussion-pro' ) },
							{ value: 'all', label: __( 'All time', 'lekhana-discussion-pro' ) }
						] } ),
						el( C.RangeControl, { label: __( 'How many', 'lekhana-discussion-pro' ), value: a.count, onChange: set( 'count' ), min: 1, max: 20 } ),
						el( C.TextControl, { label: __( 'Title (empty = default)', 'lekhana-discussion-pro' ), value: a.title, onChange: set( 'title' ) } )
					)
				),
				el( wp.serverSideRender, { block: 'lekhana/community', attributes: a } )
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
