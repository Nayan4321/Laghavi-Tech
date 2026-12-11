/* Laghavi Addons Pro – Stacked Cards: shrinks the cards behind, and drives the "from the side" mode from the scroll position. */
( function () {
	'use strict';
	if ( ! window.LGAE || ! window.LGAE.ready ) {
		return;
	}
	function clamp( v, a, b ) {
		return Math.max( a, Math.min( b, v ) );
	}
	window.LGAE.ready( 'stacked-cards', function ( el ) {
		var box = el.querySelector( '.lgaep-sc' );
		if ( ! box ) {
			return;
		}
		var o = window.LGAE.data( box, 'lgaep-sc', {} );
		var cards = Array.prototype.slice.call( box.querySelectorAll( '.lgaep-sc__card' ) );
		var n = cards.length;
		var horizontal = 'horizontal' === o.dir;
		if ( n < 2 || window.LGAE.calm() || ( ! horizontal && ! o.shrink ) ) {
			return;
		}
		if ( horizontal ) {
			box.classList.add( 'is-ready' );
		}
		var rtl = 'rtl' === window.getComputedStyle( box ).direction;
		var raf = 0;

		function frame() {
			raf = 0;
			if ( ! box.isConnected ) {
				window.removeEventListener( 'scroll', queue );
				window.removeEventListener( 'resize', queue );
				return;
			}
			if ( horizontal ) {
				var r = box.getBoundingClientRect();
				var len = box.offsetHeight - window.innerHeight;
				var p = len > 0 ? clamp( -r.top / len, 0, 1 ) * ( n - 1 ) : 0;
				cards.forEach( function ( c, i ) {
					var t = 0 === i ? 1 : clamp( p - ( i - 1 ), 0, 1 );
					var behind = o.shrink ? clamp( p - i, 0, 4 ) : 0;
					c.style.transform = 'translateX(' + ( ( 1 - t ) * 110 * ( rtl ? -1 : 1 ) ) + '%) scale(' + ( 1 - behind * 0.04 ) + ')';
				} );
				return;
			}
			cards.forEach( function ( c, i ) {
				if ( i === n - 1 ) {
					return;
				}
				var rc = c.getBoundingClientRect();
				var rn = cards[ i + 1 ].getBoundingClientRect();
				var cover = clamp( ( rc.bottom - rn.top ) / ( rc.height || 1 ), 0, 1 );
				var depth = 0;
				for ( var k = i + 1; k < n; k++ ) {
					var rk = cards[ k ].getBoundingClientRect();
					depth += clamp( ( rc.bottom - rk.top ) / ( rc.height || 1 ), 0, 1 );
				}
				c.style.transform = 'scale(' + ( 1 - Math.min( depth, 4 ) * 0.035 ) + ')';
				c.style.filter = cover > 0.02 ? 'brightness(' + ( 1 - cover * 0.12 ) + ')' : '';
			} );
		}
		function queue() {
			if ( ! raf ) {
				raf = window.requestAnimationFrame( frame );
			}
		}
		window.addEventListener( 'scroll', queue, { passive: true } );
		window.addEventListener( 'resize', queue );
		frame();
	} );
} )();
