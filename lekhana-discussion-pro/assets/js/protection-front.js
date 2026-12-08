/* Lekhana Discussion Pro – comment form browser check: fills the hidden token once a person interacts with the page. */
( function () {
	'use strict';
	var done = false;
	function fill() {
		if ( done ) {
			return;
		}
		done = true;
		document.querySelectorAll( 'input[name="lkdp_js"][data-lkdp]' ).forEach( function ( el ) {
			el.value = el.getAttribute( 'data-lkdp' ).split( '' ).reverse().join( '' );
		} );
	}
	[ 'keydown', 'pointerdown', 'touchstart', 'focusin', 'scroll', 'mousemove' ].forEach( function ( ev ) {
		window.addEventListener( ev, fill, { once: true, passive: true, capture: true } );
	} );
	document.addEventListener( 'submit', fill, true );
}() );
