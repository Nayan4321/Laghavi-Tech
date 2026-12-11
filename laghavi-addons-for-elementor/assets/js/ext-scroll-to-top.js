/* Laghavi Addons – Scroll to Top button. */
( function () {
	'use strict';
	var LGAE = window.LGAE;
	if ( ! LGAE || ! LGAE.ext ) {
		return;
	}
	LGAE.ext.ready( function () {
		var btn = document.querySelector( '.lgae-stt' );
		if ( ! btn ) {
			return;
		}
		var after = parseInt( btn.getAttribute( 'data-after' ), 10 ) || 0;
		var ticking = false;
		function update() {
			ticking = false;
			btn.classList.toggle( 'is-visible', window.pageYOffset > after );
		}
		window.addEventListener( 'scroll', function () {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		}, { passive: true } );
		btn.addEventListener( 'click', function () {
			LGAE.ext.scrollTo( 0 );
			// Put keyboard focus back at the start of the page.
			var start = document.querySelector( '#content, main, [role="main"]' ) || document.body;
			if ( ! start.hasAttribute( 'tabindex' ) ) {
				start.setAttribute( 'tabindex', '-1' );
			}
			try {
				start.focus( { preventScroll: true } );
			} catch ( e ) {}
		} );
		update();
	} );
} )();
