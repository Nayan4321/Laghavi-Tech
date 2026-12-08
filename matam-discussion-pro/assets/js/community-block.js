/* "Community (Matam)" block: server-rendered, settings in the sidebar. */
( function ( wp ) {
	'use strict';
	if ( ! wp || ! wp.blocks ) {
		return;
	}
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var IC = wp.blockEditor.InspectorControls;
	var C = wp.components;
	wp.blocks.registerBlockType( 'matam/community', {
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
					el( C.PanelBody, { title: __( 'Community', 'matam-discussion-pro' ) },
						el( C.SelectControl, { label: __( 'Show', 'matam-discussion-pro' ), value: a.show, onChange: set( 'show' ), options: [
							{ value: 'leaderboard', label: __( 'Leaderboard', 'matam-discussion-pro' ) },
							{ value: 'top_commenters', label: __( 'Top commenters', 'matam-discussion-pro' ) },
							{ value: 'most_liked', label: __( 'Most liked comments', 'matam-discussion-pro' ) },
							{ value: 'trending', label: __( 'Trending discussions', 'matam-discussion-pro' ) }
						] } ),
						el( C.SelectControl, { label: __( 'Period', 'matam-discussion-pro' ), value: a.period, onChange: set( 'period' ), options: [
							{ value: 'week', label: __( 'Last 7 days', 'matam-discussion-pro' ) },
							{ value: 'month', label: __( 'Last 30 days', 'matam-discussion-pro' ) },
							{ value: 'all', label: __( 'All time', 'matam-discussion-pro' ) }
						] } ),
						el( C.RangeControl, { label: __( 'How many', 'matam-discussion-pro' ), value: a.count, onChange: set( 'count' ), min: 1, max: 20 } ),
						el( C.TextControl, { label: __( 'Title (empty = default)', 'matam-discussion-pro' ), value: a.title, onChange: set( 'title' ) } )
					)
				),
				el( wp.serverSideRender, { block: 'matam/community', attributes: a } )
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
