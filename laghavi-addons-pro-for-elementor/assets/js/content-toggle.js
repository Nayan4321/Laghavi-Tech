/* Content Switch: a switch (two contents) or tabs; switches with the same group name change together. */
LGAE.ready( 'content-toggle', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgaep-content-toggle' );
	if ( ! root ) {
		return;
	}
	var panels = Array.prototype.slice.call( root.querySelectorAll( ':scope > .lgaep-content-toggle__panels > .lgaep-content-toggle__panel' ) );
	var sw = root.querySelector( ':scope > .lgaep-content-toggle__bar .lgaep-content-toggle__switch' );
	var labels = Array.prototype.slice.call( root.querySelectorAll( ':scope > .lgaep-content-toggle__bar .lgaep-content-toggle__label' ) );
	var tabs = Array.prototype.slice.call( root.querySelectorAll( ':scope > .lgaep-content-toggle__bar .lgaep-content-toggle__tab' ) );
	var group = root.getAttribute( 'data-group' );
	var current = -1;

	function show( i, focus, fromGroup ) {
		i = Math.max( 0, Math.min( panels.length - 1, i ) );
		if ( i === current ) {
			return;
		}
		var first = -1 === current;
		current = i;
		panels.forEach( function ( p, k ) {
			p.hidden = k !== i;
			p.classList.toggle( 'is-entering', k === i && ! first && ! LGAE.calm() );
		} );
		if ( sw ) {
			sw.setAttribute( 'aria-checked', 1 === i ? 'true' : 'false' );
		}
		labels.forEach( function ( l, k ) {
			l.classList.toggle( 'is-on', k === i );
		} );
		tabs.forEach( function ( t, k ) {
			t.setAttribute( 'aria-selected', k === i ? 'true' : 'false' );
			t.tabIndex = k === i ? 0 : -1;
		} );
		if ( focus && tabs[ i ] ) {
			tabs[ i ].focus();
		}
		if ( ! first ) {
			/* Let other widgets inside (carousels, counters) measure again. */
			window.dispatchEvent( new Event( 'resize' ) );
		}
		if ( group && ! fromGroup ) {
			document.querySelectorAll( '.lgaep-content-toggle[data-group="' + group + '"]' ).forEach( function ( o ) {
				if ( o !== root && o.lgaepShow ) {
					o.lgaepShow( i );
				}
			} );
		}
	}
	root.lgaepShow = function ( i ) {
		show( i, false, true );
	};
	if ( sw ) {
		sw.addEventListener( 'click', function () {
			show( 1 === current ? 0 : 1, false );
		} );
		labels.forEach( function ( l ) {
			l.addEventListener( 'click', function () {
				show( parseInt( l.getAttribute( 'data-index' ), 10 ) || 0, false );
			} );
		} );
	}
	tabs.forEach( function ( t, k ) {
		t.addEventListener( 'click', function () {
			show( k, false );
		} );
		t.addEventListener( 'keydown', function ( e ) {
			var n = -1;
			if ( 'ArrowRight' === e.key || 'ArrowDown' === e.key ) {
				n = ( k + 1 ) % tabs.length;
			} else if ( 'ArrowLeft' === e.key || 'ArrowUp' === e.key ) {
				n = ( k - 1 + tabs.length ) % tabs.length;
			} else if ( 'Home' === e.key ) {
				n = 0;
			} else if ( 'End' === e.key ) {
				n = tabs.length - 1;
			}
			if ( n > -1 ) {
				e.preventDefault();
				show( n, true );
			}
		} );
	} );
	var start = 0;
	panels.forEach( function ( p, k ) {
		if ( ! p.hidden ) {
			start = k;
		}
	} );
	show( start, false, true );
} );
