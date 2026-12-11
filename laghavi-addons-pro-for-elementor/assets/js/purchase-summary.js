/* Purchase Summary: fold on phones and refresh when the cart changes. */
LGAE.ready( 'purchase-summary', function ( el ) {
	'use strict';
	var box = el.querySelector( '.lgaep-purchase-summary' );
	if ( ! box ) {
		return;
	}
	var phone = window.matchMedia( '(max-width: 767px)' );

	function bind() {
		var btn = el.querySelector( '.lgaep-purchase-summary__toggle' );
		var body = el.querySelector( '.lgaep-purchase-summary__body' );
		if ( ! btn || ! body ) {
			return;
		}
		function set( open ) {
			btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			body.hidden = ! open;
		}
		set( ! phone.matches );
		btn.addEventListener( 'click', function () {
			set( 'true' !== btn.getAttribute( 'aria-expanded' ) );
		} );
	}
	bind();

	if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
		return;
	}
	var busy = false;
	function refresh() {
		var body = el.querySelector( '.lgaep-purchase-summary__body' );
		if ( busy || ! body || ! body.id || ! window.fetch ) {
			return;
		}
		busy = true;
		fetch( window.location.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'lgaep' } } )
			.then( function ( r ) {
				return r.ok ? r.text() : '';
			} )
			.then( function ( html ) {
				busy = false;
				if ( ! html ) {
					return;
				}
				var doc = new DOMParser().parseFromString( html, 'text/html' );
				var fresh = doc.getElementById( body.id );
				var wrap = fresh ? fresh.closest( '.lgaep-purchase-summary' ) : null;
				var old = el.querySelector( '.lgaep-purchase-summary' );
				if ( wrap && old ) {
					var openNow = old.querySelector( '.lgaep-purchase-summary__toggle' );
					var wasOpen = openNow ? 'true' === openNow.getAttribute( 'aria-expanded' ) : true;
					old.replaceWith( document.importNode( wrap, true ) );
					bind();
					var t = el.querySelector( '.lgaep-purchase-summary__toggle' );
					if ( t && wasOpen !== ( 'true' === t.getAttribute( 'aria-expanded' ) ) ) {
						t.click();
					}
				}
			} )
			.catch( function () {
				busy = false;
			} );
	}
	if ( window.jQuery ) {
		window.jQuery( document.body ).on( 'updated_cart_totals updated_checkout added_to_cart removed_from_cart lgaep_cart_changed', function () {
			window.setTimeout( refresh, 50 );
		} );
	}
} );
