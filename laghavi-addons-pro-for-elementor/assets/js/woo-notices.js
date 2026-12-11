/* Store Notices: close buttons. */
LGAE.ready( 'woo-notices', function ( el ) {
	'use strict';
	el.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '.lgaep-woo-notices__close' );
		if ( ! btn ) {
			return;
		}
		var item = btn.closest( '.lgaep-woo-notices__item' );
		var list = item ? item.parentNode : null;
		if ( ! item ) {
			return;
		}
		var next = item.nextElementSibling || ( list && list.nextElementSibling );
		item.remove();
		if ( list && ! list.children.length ) {
			list.remove();
		}
		var focus = next ? next.querySelector( '.lgaep-woo-notices__close, a, button' ) : null;
		if ( focus ) {
			focus.focus();
		}
	} );
} );
