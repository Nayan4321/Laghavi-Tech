/* Laghavi Addons – Progress Bar */
LGAE.ready( 'progress-bar', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgae-progress-bar' );
	if ( ! root ) {
		return;
	}
	var o = LGAE.data( root, 'lgae-progress', {} );
	var value = Number( o.value ) || 0;
	var duration = LGAE.calm() ? 0 : Number( o.duration ) || 0;
	var num = root.querySelector( '.lgae-progress-bar__num' );
	if ( ! duration ) {
		return;
	}
	root.style.setProperty( '--lgae-pb-speed', duration + 'ms' );
	root.style.setProperty( '--lgae-pb-now', '0' );
	if ( num ) {
		num.textContent = '0';
	}
	LGAE.inView( root, function () {
		void root.offsetWidth; // Make sure the empty state is painted first.
		root.style.setProperty( '--lgae-pb-now', String( value ) );
		if ( ! num ) {
			return;
		}
		var t0 = null;
		function step( t ) {
			if ( null === t0 ) {
				t0 = t;
			}
			var p = Math.min( 1, ( t - t0 ) / duration );
			num.textContent = String( Math.round( value * ( 1 - Math.pow( 1 - p, 3 ) ) ) );
			if ( p < 1 ) {
				window.requestAnimationFrame( step );
			}
		}
		window.requestAnimationFrame( step );
	} );
} );
