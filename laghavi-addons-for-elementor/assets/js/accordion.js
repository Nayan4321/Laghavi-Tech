/* Laghavi Addons – Accordion and FAQ */
LGAE.ready( 'accordion', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgae-accordion' );
	if ( ! root ) {
		return;
	}
	var multi = '1' === root.getAttribute( 'data-multi' );
	var items = Array.prototype.slice.call( root.children ).filter( function ( n ) {
		return n.classList.contains( 'lgae-accordion__item' );
	} );
	var buttons = items.map( function ( it ) {
		return it.querySelector( '.lgae-accordion__btn' );
	} );

	function set( it, open ) {
		it.classList.toggle( 'is-open', open );
		var b = it.querySelector( '.lgae-accordion__btn' );
		if ( b ) {
			b.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
	}

	items.forEach( function ( it, i ) {
		var b = buttons[ i ];
		if ( ! b ) {
			return;
		}
		b.addEventListener( 'click', function () {
			var open = ! it.classList.contains( 'is-open' );
			if ( open && ! multi ) {
				items.forEach( function ( o ) {
					if ( o !== it ) {
						set( o, false );
					}
				} );
			}
			set( it, open );
		} );
		b.addEventListener( 'keydown', function ( e ) {
			var n = null;
			if ( 'ArrowDown' === e.key ) {
				n = ( i + 1 ) % buttons.length;
			} else if ( 'ArrowUp' === e.key ) {
				n = ( i - 1 + buttons.length ) % buttons.length;
			} else if ( 'Home' === e.key ) {
				n = 0;
			} else if ( 'End' === e.key ) {
				n = buttons.length - 1;
			}
			if ( null !== n && buttons[ n ] ) {
				e.preventDefault();
				buttons[ n ].focus();
			}
		} );
	} );
} );
