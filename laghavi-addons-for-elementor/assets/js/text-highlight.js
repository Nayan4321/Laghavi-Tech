/* Laghavi Addons – Highlighted Heading: draws the shape when it scrolls into view. */
( function () {
	'use strict';
	LGAE.ready( 'text-highlight', function ( el ) {
		var root = el.querySelector( '.lgae-text-highlight--animate' );
		if ( ! root || LGAE.calm() ) {
			return;
		}
		var o = LGAE.data( root, 'lgae-opts', {} );
		var paths = root.querySelectorAll( '.lgae-text-highlight__svg path' );
		var time = ( o.time || 1200 ) * ( paths.length > 1 ? 1.6 : 1 );
		root.classList.add( 'is-ready' );

		function draw() {
			if ( ! root.isConnected ) {
				return;
			}
			root.classList.add( 'is-drawn' );
			if ( o.repeat ) {
				window.setTimeout( function () {
					root.classList.remove( 'is-drawn' );
					window.setTimeout( draw, 400 );
				}, time + o.repeat );
			}
		}
		LGAE.inView( root, function () {
			window.setTimeout( draw, o.delay || 0 );
		}, { threshold: 0.6 } );
	} );
} )();
