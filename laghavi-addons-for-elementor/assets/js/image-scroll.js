/* Laghavi Addons – Image Scroll: measures how far the image has to move inside its frame. */
( function () {
	'use strict';

	LGAE.ready( 'image-scroll', function ( el ) {
		var root = el.querySelector( '.lgae-image-scroll' );
		if ( ! root ) {
			return;
		}
		var screen = root.querySelector( '.lgae-image-scroll__screen' );
		var img = root.querySelector( '.lgae-image-scroll__img' );
		if ( ! screen || ! img ) {
			return;
		}
		var horizontal = root.classList.contains( 'lgae-image-scroll--horizontal' );

		function measure() {
			var d = horizontal ? img.offsetWidth - screen.clientWidth : img.offsetHeight - screen.clientHeight;
			root.style.setProperty( '--lgae-dist', Math.max( 0, Math.round( d ) ) + 'px' );
		}
		if ( img.complete ) {
			measure();
		}
		img.addEventListener( 'load', measure );
		if ( window.ResizeObserver ) {
			new window.ResizeObserver( measure ).observe( screen );
		} else {
			window.addEventListener( 'resize', measure );
		}
		screen.addEventListener(
			'scroll',
			function () {
				root.classList.add( 'is-used' );
			},
			{ passive: true }
		);
	} );
} )();
