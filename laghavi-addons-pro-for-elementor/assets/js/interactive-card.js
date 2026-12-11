/* Laghavi Addons Pro – Interactive Card: opens and closes the extra content (button, Escape, optional hover). */
( function () {
	'use strict';
	if ( ! window.LGAE || ! window.LGAE.ready ) {
		return;
	}
	window.LGAE.ready( 'interactive-card', function ( el ) {
		var card = el.querySelector( '.lgaep-ic' );
		if ( ! card ) {
			return;
		}
		var toggle = card.querySelector( '.lgaep-ic__toggle' );
		var close = card.querySelector( '.lgaep-ic__close' );
		var more = card.querySelector( '.lgaep-ic__more' );
		if ( ! toggle || ! more ) {
			return;
		}
		var overlay = card.classList.contains( 'lgaep-ic--overlay' );

		function set( open, focus ) {
			card.classList.toggle( 'is-open', open );
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( 'inert' in more ) {
				more.inert = ! open;
			}
			if ( focus ) {
				if ( open && overlay && close ) {
					close.focus( { preventScroll: true } );
				} else if ( ! open ) {
					toggle.focus( { preventScroll: true } );
				}
			}
		}

		card.classList.add( 'is-ready' );
		set( card.classList.contains( 'is-open' ), false );
		toggle.addEventListener( 'click', function () {
			set( ! card.classList.contains( 'is-open' ), true );
		} );
		if ( close ) {
			close.addEventListener( 'click', function () {
				set( false, true );
			} );
		}
		card.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && card.classList.contains( 'is-open' ) ) {
				e.preventDefault();
				set( false, true );
			}
		} );
		if ( card.classList.contains( 'lgaep-ic--hover' ) && window.matchMedia && window.matchMedia( '(hover: hover) and (pointer: fine)' ).matches ) {
			card.addEventListener( 'mouseenter', function () {
				set( true, false );
			} );
			card.addEventListener( 'mouseleave', function () {
				if ( ! card.contains( document.activeElement ) ) {
					set( false, false );
				}
			} );
		}
	} );
} )();
