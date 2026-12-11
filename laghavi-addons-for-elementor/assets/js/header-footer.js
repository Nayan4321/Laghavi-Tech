/* Header & Footer builder: mark the sticky header once the page has scrolled. */
( function () {
	'use strict';
	var header = document.querySelector( '.lgae-hf-header--sticky' );
	if ( ! header ) {
		return;
	}
	var ticking = false;
	function update() {
		ticking = false;
		header.classList.toggle( 'is-scrolled', window.scrollY > 10 );
	}
	window.addEventListener( 'scroll', function () {
		if ( ! ticking ) {
			ticking = true;
			window.requestAnimationFrame( update );
		}
	}, { passive: true } );
	update();
} )();
