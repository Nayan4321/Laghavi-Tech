/* Image Hotspots: open a point's popup on hover/focus or click; Escape and outside clicks close it. */
LGAE.ready( 'hotspots', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgaep-hotspots' );
	if ( ! root ) {
		return;
	}
	var opts = LGAE.data( root, 'lgaep', {} );
	var hover = 'hover' === opts.trigger && window.matchMedia && window.matchMedia( '(hover: hover)' ).matches;
	var points = Array.prototype.slice.call( root.querySelectorAll( '.lgaep-hotspots__point' ) );
	var timers = new Map();

	function side( pt ) {
		var want = pt.getAttribute( 'data-pos' );
		if ( 'auto' !== want ) {
			return want;
		}
		var x = parseFloat( pt.getAttribute( 'data-x' ) ) || 50;
		var y = parseFloat( pt.getAttribute( 'data-y' ) ) || 50;
		var stage = root.querySelector( '.lgaep-hotspots__stage' );
		if ( stage && stage.clientWidth < 520 ) {
			return y > 50 ? 'top' : 'bottom';
		}
		if ( x > 70 ) {
			return 'left';
		}
		if ( x < 30 ) {
			return 'right';
		}
		return y > 45 ? 'top' : 'bottom';
	}
	function place( pt, pop ) {
		pop.setAttribute( 'data-side', side( pt ) );
		pop.style.setProperty( '--lgaep-hs-shift', '0px' );
		var r = pop.getBoundingClientRect();
		var w = document.documentElement.clientWidth;
		var shift = 0;
		if ( r.left < 8 ) {
			shift = 8 - r.left;
		} else if ( r.right > w - 8 ) {
			shift = w - 8 - r.right;
		}
		if ( shift ) {
			var s = pop.getAttribute( 'data-side' );
			if ( 'left' === s || 'right' === s ) {
				pop.setAttribute( 'data-side', 'bottom' );
				place2( pop );
			} else {
				pop.style.setProperty( '--lgaep-hs-shift', shift + 'px' );
			}
		}
	}
	function place2( pop ) {
		var r = pop.getBoundingClientRect();
		var w = document.documentElement.clientWidth;
		var shift = r.left < 8 ? 8 - r.left : ( r.right > w - 8 ? w - 8 - r.right : 0 );
		pop.style.setProperty( '--lgaep-hs-shift', shift + 'px' );
	}
	function open( pt, on ) {
		var btn = pt.querySelector( '.lgaep-hotspots__marker' );
		var pop = pt.querySelector( '.lgaep-hotspots__pop' );
		if ( ! btn || ! pop ) {
			return;
		}
		if ( on ) {
			points.forEach( function ( o ) {
				if ( o !== pt ) {
					open( o, false );
				}
			} );
		}
		btn.setAttribute( 'aria-expanded', on ? 'true' : 'false' );
		pt.classList.toggle( 'is-open', on );
		pop.hidden = ! on;
		if ( on ) {
			place( pt, pop );
		}
	}
	function isOpen( pt ) {
		return pt.classList.contains( 'is-open' );
	}
	points.forEach( function ( pt ) {
		var btn = pt.querySelector( '.lgaep-hotspots__marker' );
		if ( ! btn ) {
			return;
		}
		btn.addEventListener( 'click', function () {
			open( pt, ! isOpen( pt ) );
		} );
		if ( hover ) {
			pt.addEventListener( 'mouseenter', function () {
				window.clearTimeout( timers.get( pt ) );
				open( pt, true );
			} );
			pt.addEventListener( 'mouseleave', function () {
				timers.set( pt, window.setTimeout( function () {
					if ( ! pt.contains( document.activeElement ) ) {
						open( pt, false );
					}
				}, 200 ) );
			} );
		}
		pt.addEventListener( 'focusout', function ( e ) {
			if ( ! pt.contains( e.relatedTarget ) && hover ) {
				open( pt, false );
			}
		} );
		pt.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && isOpen( pt ) ) {
				e.preventDefault();
				open( pt, false );
				btn.focus();
			}
		} );
	} );
	document.addEventListener( 'click', function ( e ) {
		if ( ! root.contains( e.target ) || ! e.target.closest( '.lgaep-hotspots__point' ) ) {
			points.forEach( function ( pt ) {
				if ( isOpen( pt ) ) {
					open( pt, false );
				}
			} );
		}
	} );
	if ( opts.first && points[ 0 ] ) {
		LGAE.inView( root, function () {
			open( points[ 0 ], true );
		} );
	}
} );
