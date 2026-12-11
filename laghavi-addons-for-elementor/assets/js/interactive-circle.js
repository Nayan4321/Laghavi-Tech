/* Laghavi Addons – Interactive Circle */
LGAE.ready( 'interactive-circle', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgae-interactive-circle' );
	if ( ! root ) {
		return;
	}
	var o = LGAE.data( root, 'lgae-circle', {} );
	var tabs = Array.prototype.slice.call( root.querySelectorAll( '.lgae-interactive-circle__item' ) );
	var panels = Array.prototype.slice.call( root.querySelectorAll( '.lgae-interactive-circle__panel' ) );
	var cur = 0;
	var timer = null;
	var stop = false;

	function show( i, focus ) {
		cur = i;
		tabs.forEach( function ( t, n ) {
			t.setAttribute( 'aria-selected', n === i ? 'true' : 'false' );
			t.tabIndex = n === i ? 0 : -1;
			if ( panels[ n ] ) {
				panels[ n ].hidden = n !== i;
			}
		} );
		if ( focus ) {
			tabs[ i ].focus();
		}
	}
	tabs.forEach( function ( t, i ) {
		t.addEventListener( 'click', function () {
			stop = true;
			show( i );
		} );
		if ( 'hover' === o.trigger ) {
			t.addEventListener( 'mouseenter', function () {
				stop = true;
				show( i );
			} );
		}
		t.addEventListener( 'keydown', function ( e ) {
			var n = tabs.length;
			var next = null;
			if ( 'ArrowRight' === e.key || 'ArrowDown' === e.key ) {
				next = ( i + 1 ) % n;
			} else if ( 'ArrowLeft' === e.key || 'ArrowUp' === e.key ) {
				next = ( i - 1 + n ) % n;
			} else if ( 'Home' === e.key ) {
				next = 0;
			} else if ( 'End' === e.key ) {
				next = n - 1;
			}
			if ( null !== next ) {
				e.preventDefault();
				stop = true;
				show( next, true );
			}
		} );
	} );
	if ( o.autoplay && ! LGAE.calm() && tabs.length > 1 ) {
		timer = window.setInterval( function () {
			if ( stop ) {
				window.clearInterval( timer );
				return;
			}
			if ( ! document.hidden && ! root.matches( ':hover' ) ) {
				show( ( cur + 1 ) % tabs.length );
			}
		}, o.interval || 4000 );
	}
} );
