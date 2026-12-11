/* Laghavi Addons Pro – Testimonial Slider: shared carousel engine plus photo thumbnails that move between quotes. */
( function () {
	'use strict';
	if ( ! window.LGAE || ! window.LGAE.ready ) {
		return;
	}
	window.LGAE.ready( 'testimonial-slider', function ( el ) {
		if ( ! window.LGAEP || ! window.LGAEP.carousels ) {
			return;
		}
		var api = window.LGAEP.carousels( el )[ 0 ];
		var thumbs = el.querySelectorAll( '.lgaep-ts__thumb' );
		if ( ! api || ! thumbs.length ) {
			return;
		}
		function mark( i ) {
			Array.prototype.forEach.call( thumbs, function ( t, k ) {
				if ( k === i ) {
					t.setAttribute( 'aria-current', 'true' );
				} else {
					t.removeAttribute( 'aria-current' );
				}
			} );
		}
		Array.prototype.forEach.call( thumbs, function ( t, k ) {
			t.addEventListener( 'click', function () {
				api.goToSlide( k );
				mark( k );
			} );
		} );
		api.root.addEventListener( 'lgaep:change', function ( e ) {
			mark( e.detail.slide );
		} );
		mark( api.slideIndex() );
	} );
} )();
