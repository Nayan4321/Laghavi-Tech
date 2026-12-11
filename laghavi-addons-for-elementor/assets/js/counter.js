/* Laghavi Addons – Counter */
LGAE.ready( 'counter', function ( el ) {
	'use strict';
	var v = el.querySelector( '.lgae-counter__value' );
	if ( ! v ) {
		return;
	}
	var o = LGAE.data( v, 'lgae-counter', {} );
	var start = Number( o.start ) || 0;
	var end = Number( o.end ) || 0;
	var dec = o.decimals || 0;
	var sep = typeof o.sep === 'string' ? o.sep : ',';
	var point = '.' === sep ? ',' : '.';

	function format( n ) {
		var parts = Math.abs( n ).toFixed( dec ).split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, sep );
		return ( n < 0 ? '-' : '' ) + parts.join( point );
	}

	if ( LGAE.calm() || ! o.duration || start === end ) {
		v.textContent = format( end );
		return;
	}
	v.textContent = format( start );
	LGAE.inView( v, function () {
		var t0 = null;
		function step( t ) {
			if ( null === t0 ) {
				t0 = t;
			}
			var p = Math.min( 1, ( t - t0 ) / o.duration );
			var eased = 1 - Math.pow( 1 - p, 3 );
			v.textContent = format( start + ( end - start ) * eased );
			if ( p < 1 ) {
				window.requestAnimationFrame( step );
			}
		}
		window.requestAnimationFrame( step );
	} );
} );
