/* Laghavi Addons – Reading Progress Bar. */
( function () {
	'use strict';
	var LGAE = window.LGAE;
	if ( ! LGAE || ! LGAE.ext ) {
		return;
	}
	LGAE.ext.ready( function () {
		var bar = document.querySelector( '.lgae-rp' );
		if ( ! bar ) {
			return;
		}
		var fill = bar.querySelector( '.lgae-rp__bar' );
		var ticking = false;
		var last = -1;
		function update() {
			ticking = false;
			var max = document.documentElement.scrollHeight - window.innerHeight;
			var p = max > 0 ? Math.min( 1, Math.max( 0, window.pageYOffset / max ) ) : 0;
			fill.style.transform = 'scaleX(' + p + ')';
			var pct = Math.round( p * 100 );
			if ( pct !== last ) {
				last = pct;
				bar.setAttribute( 'aria-valuenow', String( pct ) );
			}
		}
		function onScroll() {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		}
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		window.addEventListener( 'resize', onScroll );
		update();
	} );
} )();
