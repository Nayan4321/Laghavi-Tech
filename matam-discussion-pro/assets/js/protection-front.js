/* Matam Discussion Pro – comment form browser check: fills the hidden token once a person interacts with the page. */
( function () {
	'use strict';
	var done = false;
	function fill() {
		if ( done ) {
			return;
		}
		done = true;
		document.querySelectorAll( 'input[name="mtdp_js"][data-mtdp]' ).forEach( function ( el ) {
			el.value = el.getAttribute( 'data-mtdp' ).split( '' ).reverse().join( '' );
		} );
	}
	[ 'keydown', 'pointerdown', 'touchstart', 'focusin', 'scroll', 'mousemove' ].forEach( function ( ev ) {
		window.addEventListener( ev, fill, { once: true, passive: true, capture: true } );
	} );
	document.addEventListener( 'submit', fill, true );
}() );
