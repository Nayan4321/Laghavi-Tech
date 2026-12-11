/* Laghavi Addons Pro – Coverflow Carousel: the shared carousel engine, centred, with a 3D look worked out from each image's distance to the middle. */
( function () {
	'use strict';
	if ( ! window.LGAE || ! window.LGAE.ready ) {
		return;
	}
	function clamp( v, a, b ) {
		return Math.max( a, Math.min( b, v ) );
	}
	window.LGAE.ready( 'flip-carousel', function ( el ) {
		if ( ! window.LGAEP || ! window.LGAEP.carousels ) {
			return;
		}
		var box = el.querySelector( '.lgaep-fc' );
		var api = window.LGAEP.carousels( el )[ 0 ];
		if ( ! box || ! api ) {
			return;
		}
		var effect = box.getAttribute( 'data-effect' ) || 'coverflow';
		var track = api.root.querySelector( '.lgaep-car__track' );
		var slides = Array.prototype.slice.call( track.querySelectorAll( '.lgaep-car__slide' ) );
		var dim = parseFloat( window.getComputedStyle( box ).getPropertyValue( '--lgaep-fc-dim' ) ) || 0.7;
		var frame = 0;

		function paint() {
			frame = 0;
			var mid = track.scrollLeft + track.clientWidth / 2;
			slides.forEach( function ( s ) {
				var w = s.offsetWidth || 1;
				var d = ( s.offsetLeft + w / 2 - mid ) / w;
				var a = Math.abs( d );
				var item = s.firstElementChild;
				var t;
				if ( 'flat' === effect ) {
					t = 'translateX(' + ( -clamp( d, -2, 2 ) * 8 ) + '%) scale(' + ( 1 - Math.min( a, 2 ) * 0.16 ) + ')';
				} else if ( 'wheel' === effect ) {
					t = 'translateY(' + ( Math.min( a, 2 ) * Math.min( a, 2 ) * 5 ) + '%) rotate(' + ( clamp( d, -3, 3 ) * 9 ) + 'deg) scale(' + ( 1 - Math.min( a, 2 ) * 0.08 ) + ')';
				} else {
					t = 'translateX(' + ( -clamp( d, -3, 3 ) * 14 ) + '%) rotateY(' + ( -clamp( d, -1, 1 ) * 42 ) + 'deg) scale(' + ( 1 - Math.min( a, 2 ) * 0.14 ) + ')';
				}
				item.style.transform = t;
				item.style.setProperty( '--lgaep-fc-o', String( 1 - Math.min( a, 1 ) * ( 1 - dim ) ) );
				s.style.zIndex = String( 100 - Math.round( a * 10 ) );
			} );
		}
		function queue() {
			if ( ! frame ) {
				frame = window.requestAnimationFrame( paint );
			}
		}
		track.addEventListener( 'scroll', queue, { passive: true } );
		window.addEventListener( 'resize', queue );
		paint();
		setTimeout( paint, 60 );

		// A click on a side image brings it to the middle (a click on the middle one follows its link).
		track.addEventListener( 'click', function ( e ) {
			var s = e.target.closest ? e.target.closest( '.lgaep-car__slide' ) : null;
			if ( ! s || s.classList.contains( 'is-active' ) ) {
				return;
			}
			e.preventDefault();
			api.goToSlide( slides.indexOf( s ) );
		} );
	} );
} )();
