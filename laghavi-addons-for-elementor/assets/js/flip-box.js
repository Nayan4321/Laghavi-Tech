/* Laghavi Addons – Flip Box: click or tap to turn the card. Hover and keyboard focus work with CSS alone. */
( function () {
	'use strict';
	LGAE.ready( 'flip-box', function ( el ) {
		var box = el.querySelector( '.lgae-flip-box' );
		if ( ! box ) {
			return;
		}
		var card = box.querySelector( '.lgae-flip-box__card' );
		var btn = box.querySelector( '.lgae-flip-box__toggle' );
		var click = box.classList.contains( 'lgae-flip-box--click' );
		var touch = window.matchMedia && window.matchMedia( '(hover: none)' ).matches;

		function set( on ) {
			box.classList.toggle( 'is-flipped', on );
			if ( btn ) {
				btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			}
		}
		if ( btn ) {
			btn.addEventListener( 'click', function () {
				set( ! box.classList.contains( 'is-flipped' ) );
			} );
		}
		if ( click || touch ) {
			card.addEventListener( 'click', function ( e ) {
				if ( e.target.closest( 'a, button' ) && box.classList.contains( 'is-flipped' ) ) {
					return;
				}
				if ( e.target.closest( 'a' ) ) {
					e.preventDefault();
				}
				set( ! box.classList.contains( 'is-flipped' ) );
			} );
		}
	} );
} )();
