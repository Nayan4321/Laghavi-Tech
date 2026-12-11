/* Laghavi Addons – Add to Cart Button: keeps the quantity field and the button in step (WooCommerce's own script does the adding). */
LGAE.ready( 'add-to-cart', function ( el ) {
	'use strict';
	var input = el.querySelector( '.lgae-add-to-cart__input' );
	var btn = el.querySelector( '.lgae-add-to-cart__button' );
	if ( ! input || ! btn ) {
		return;
	}
	var min = parseInt( input.min, 10 ) || 1;
	var max = parseInt( input.max, 10 ) || 0;
	function clamp( v ) {
		v = parseInt( v, 10 );
		if ( isNaN( v ) || v < min ) {
			v = min;
		}
		if ( max > 0 && v > max ) {
			v = max;
		}
		return v;
	}
	function sync() {
		var v = clamp( input.value );
		btn.setAttribute( 'data-quantity', String( v ) );
		try {
			var u = new URL( btn.href, window.location.href );
			u.searchParams.set( 'quantity', String( v ) );
			btn.href = u.toString();
		} catch ( e ) {}
	}
	input.addEventListener( 'change', function () {
		input.value = clamp( input.value );
		sync();
	} );
	input.addEventListener( 'input', sync );
	el.querySelectorAll( '.lgae-add-to-cart__step' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			input.value = clamp( ( parseInt( input.value, 10 ) || min ) + parseInt( b.getAttribute( 'data-step' ), 10 ) );
			sync();
		} );
	} );
	// Enter in the field adds to the cart.
	input.addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' === e.key ) {
			e.preventDefault();
			sync();
			btn.click();
		}
	} );
} );
