/* Restaurant Menu: category tabs (arrow keys, Home, End). Without JavaScript every category shows. */
LGAE.ready( 'price-menu', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgaep-price-menu--tabs' );
	if ( ! root ) {
		return;
	}
	var tabs = Array.prototype.slice.call( root.querySelectorAll( '.lgaep-price-menu__tab' ) );
	var cats = Array.prototype.slice.call( root.querySelectorAll( '.lgaep-price-menu__cat' ) );
	var panel = root.querySelector( '.lgaep-price-menu__panel' );
	function select( tab, focus ) {
		var cat = tab.getAttribute( 'data-cat' );
		tabs.forEach( function ( t ) {
			var on = t === tab;
			t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			t.tabIndex = on ? 0 : -1;
		} );
		cats.forEach( function ( c ) {
			c.hidden = '*' !== cat && c.getAttribute( 'data-cat' ) !== cat;
		} );
		root.classList.toggle( 'is-single', '*' !== cat );
		panel.setAttribute( 'aria-labelledby', tab.id );
		if ( focus ) {
			tab.focus();
		}
	}
	root.classList.add( 'is-ready', 'is-filtered' );
	tabs.forEach( function ( t, i ) {
		t.addEventListener( 'click', function () {
			select( t, false );
		} );
		t.addEventListener( 'keydown', function ( e ) {
			var n = -1;
			if ( 'ArrowRight' === e.key || 'ArrowDown' === e.key ) {
				n = ( i + 1 ) % tabs.length;
			} else if ( 'ArrowLeft' === e.key || 'ArrowUp' === e.key ) {
				n = ( i - 1 + tabs.length ) % tabs.length;
			} else if ( 'Home' === e.key ) {
				n = 0;
			} else if ( 'End' === e.key ) {
				n = tabs.length - 1;
			}
			if ( n > -1 ) {
				e.preventDefault();
				select( tabs[ n ], true );
			}
		} );
	} );
	var first = tabs.filter( function ( t ) {
		return 'true' === t.getAttribute( 'aria-selected' );
	} )[ 0 ] || tabs[ 0 ];
	if ( first ) {
		select( first, false );
	}
} );
