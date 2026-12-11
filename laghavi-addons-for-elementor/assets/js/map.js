/* Laghavi Addons – Map: load the Google map only after the visitor clicks. */
( function () {
	'use strict';

	LGAE.ready( 'map', function ( el ) {
		var frame = el.querySelector( '.lgae-map__frame' );
		var btn = frame && frame.querySelector( '.lgae-map__load' );
		if ( ! btn ) {
			return;
		}
		btn.addEventListener( 'click', function () {
			var f = document.createElement( 'iframe' );
			f.src = frame.getAttribute( 'data-src' );
			f.title = frame.getAttribute( 'data-title' ) || 'Map';
			f.setAttribute( 'referrerpolicy', 'no-referrer-when-downgrade' );
			f.setAttribute( 'allowfullscreen', '' );
			frame.textContent = '';
			frame.appendChild( f );
			frame.classList.add( 'is-loaded' );
			f.setAttribute( 'tabindex', '-1' );
			f.focus();
		} );
	} );
} )();
