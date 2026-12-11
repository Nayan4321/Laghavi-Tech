/* Laghavi Addons Pro – Floating Contact Buttons: open and close the list or chat card. */
( function () {
	'use strict';
	if ( ! window.LGAE || ! window.LGAE.ready ) {
		return;
	}
	window.LGAE.ready( 'floating-buttons', function ( el ) {
		var box = el.querySelector( '.lgaep-fab' );
		var main = box && box.querySelector( '.lgaep-fab__main' );
		var panel = box && box.querySelector( '.lgaep-fab__panel' );
		if ( ! main || ! panel ) {
			return;
		}
		function set( open, focus ) {
			box.classList.toggle( 'is-open', open );
			panel.hidden = ! open;
			main.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( open && focus ) {
				var first = panel.querySelector( 'a, button' );
				if ( first ) {
					first.focus();
				}
			}
		}
		main.addEventListener( 'click', function () {
			set( panel.hidden, true );
		} );
		var x = panel.querySelector( '.lgaep-fab__x' );
		if ( x ) {
			x.addEventListener( 'click', function () {
				set( false );
				main.focus();
			} );
		}
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! panel.hidden ) {
				set( false );
				main.focus();
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( ! panel.hidden && ! box.contains( e.target ) ) {
				set( false );
			}
		} );
		// Open the chat card by itself once per visit.
		var auto = parseInt( box.getAttribute( 'data-auto' ), 10 ) || 0;
		var key = 'lgaep_fab_' + box.getAttribute( 'data-id' );
		var seen = false;
		try {
			seen = !! window.sessionStorage.getItem( key );
		} catch ( e ) {}
		if ( auto > 0 && ! seen && ! document.body.classList.contains( 'elementor-editor-active' ) ) {
			setTimeout( function () {
				if ( panel.hidden ) {
					set( true, false );
				}
				try {
					window.sessionStorage.setItem( key, '1' );
				} catch ( e ) {}
			}, auto * 1000 );
		}
	} );
} )();
