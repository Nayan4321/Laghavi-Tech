/* Laghavi Addons – SVG Line Drawing: one progress value (--lgae-p) drives the dash offset of every line. */
( function () {
	'use strict';

	var SHAPES = 'path, circle, ellipse, rect, line, polyline, polygon';

	LGAE.ready( 'svg-draw', function ( el ) {
		var root = el.querySelector( '.lgae-svg-draw' );
		var svg = root && root.querySelector( 'svg' );
		if ( ! svg ) {
			return;
		}
		var o = LGAE.data( root, 'lgae', {} );
		var own = root.classList.contains( 'lgae-svg-draw--own' );
		var shapes = Array.prototype.slice.call( svg.querySelectorAll( SHAPES ) ).filter( function ( s ) {
			return ! s.closest( 'defs, clipPath' );
		} );
		if ( ! shapes.length ) {
			return;
		}
		shapes.forEach( function ( s, i ) {
			if ( own ) {
				var cs = window.getComputedStyle( s );
				if ( cs.stroke && 'none' !== cs.stroke ) {
					s.style.setProperty( '--lgae-own-stroke', cs.stroke );
				}
				if ( cs.fill && 'none' !== cs.fill ) {
					s.style.setProperty( '--lgae-own-fill', cs.fill );
				}
			}
			s.setAttribute( 'pathLength', '1' );
			s.classList.add( 'lgae-svg-draw__shape' );
			s.style.setProperty( '--lgae-n', o.sequence ? String( shapes.length ) : '1' );
			s.style.setProperty( '--lgae-i', o.sequence ? String( i ) : '0' );
		} );

		// Optional faint guide: a copy of the drawing underneath.
		if ( window.getComputedStyle( root ).getPropertyValue( '--lgae-track' ).trim() ) {
			var copy = svg.cloneNode( true );
			copy.classList.add( 'lgae-svg-draw__track' );
			copy.setAttribute( 'aria-hidden', 'true' );
			root.insertBefore( copy, svg );
		}

		// Line thickness is set in screen pixels; turn it into the drawing's own units.
		function thickness() {
			var vb = svg.viewBox && svg.viewBox.baseVal;
			var w = svg.getBoundingClientRect().width;
			if ( ! vb || ! vb.width || ! w ) {
				return;
			}
			var px = parseFloat( window.getComputedStyle( root ).getPropertyValue( '--lgae-sw' ) ) || 3;
			root.style.setProperty( '--lgae-sw-user', ( ( px * vb.width ) / w ).toFixed( 3 ) );
		}
		thickness();
		if ( window.ResizeObserver ) {
			new window.ResizeObserver( thickness ).observe( root );
		}

		var p = 0;
		function set( v ) {
			p = Math.max( 0, Math.min( 1, v ) );
			root.style.setProperty( '--lgae-p', p.toFixed( 4 ) );
			root.classList.toggle( 'is-filled', !! o.fill && p >= 0.999 );
		}

		var raf = 0;
		function animate( to, done ) {
			window.cancelAnimationFrame( raf );
			if ( LGAE.calm() ) {
				set( to );
				return;
			}
			var from = p;
			var ms = ( o.duration || 2.5 ) * 1000 * Math.abs( to - from );
			var t0 = 0;
			function step( t ) {
				if ( ! t0 ) {
					t0 = t;
				}
				var k = ms ? Math.min( 1, ( t - t0 ) / ms ) : 1;
				var e = k < 0.5 ? 2 * k * k : 1 - Math.pow( -2 * k + 2, 2 ) / 2;
				set( from + ( to - from ) * e );
				if ( k < 1 ) {
					raf = window.requestAnimationFrame( step );
				} else if ( done ) {
					done();
				}
			}
			raf = window.requestAnimationFrame( step );
		}
		function cycle() {
			animate( 1, function () {
				if ( o.loop && root.isConnected ) {
					window.setTimeout( function () {
						animate( 0, function () {
							window.setTimeout( cycle, 300 );
						} );
					}, 900 );
				}
			} );
		}

		set( 0 );
		switch ( o.trigger ) {
			case 'load':
				cycle();
				break;
			case 'view':
				LGAE.inView( root, cycle );
				break;
			case 'hover':
				root.addEventListener( 'mouseenter', function () {
					animate( 1 );
				} );
				root.addEventListener( 'mouseleave', function () {
					animate( 0 );
				} );
				root.addEventListener( 'focus', function () {
					animate( 1 );
				} );
				root.addEventListener( 'blur', function () {
					animate( 0 );
				} );
				break;
			default:
				var ticking = false;
				var update = function () {
					ticking = false;
					var r = root.getBoundingClientRect();
					var top = ( r.top / ( window.innerHeight || 1 ) ) * 100;
					var a = typeof o.start === 'number' ? o.start : 90;
					var b = typeof o.end === 'number' ? o.end : 35;
					set( a === b ? ( top <= a ? 1 : 0 ) : ( a - top ) / ( a - b ) );
				};
				var onScroll = function () {
					if ( ! ticking ) {
						ticking = true;
						window.requestAnimationFrame( update );
					}
				};
				window.addEventListener( 'scroll', onScroll, { passive: true } );
				window.addEventListener( 'resize', onScroll );
				update();
		}
	} );
} )();
