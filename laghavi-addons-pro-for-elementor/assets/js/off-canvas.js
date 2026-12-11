/* Laghavi Addons Pro – Off-Canvas Panel: open, close, focus trap, push. */
( function () {
	'use strict';
	if ( ! window.LGAE || ! window.LGAE.ready ) {
		return;
	}
	var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), iframe, [tabindex]:not([tabindex="-1"])';

	window.LGAE.ready( 'off-canvas', function ( el ) {
		var box = el.querySelector( '.lgaep-oc' );
		var toggle = box && box.querySelector( '.lgaep-oc__toggle' );
		var layer = box && box.querySelector( '.lgaep-oc__layer' );
		if ( ! toggle || ! layer ) {
			return;
		}
		var c = window.LGAE.data( box, 'oc', {} );
		var panel = layer.querySelector( '.lgaep-oc__panel' );
		var id = el.getAttribute( 'data-id' ) || '';
		var push = box.classList.contains( 'lgaep-oc--push' );
		var side = box.classList.contains( 'lgaep-oc--left' ) ? 'left' : 'right';
		var speed = window.LGAE.calm() ? 0 : 350;

		// Move the panel to the end of <body> so no parent's transform or overflow clips it.
		// It keeps the Elementor wrappers, so the widget's style settings still apply.
		var old = document.querySelector( '.lgaep-oc-portal[data-for="' + id + '"]' );
		if ( old ) {
			old.parentNode.removeChild( old );
		}
		var doc = el.closest( '[data-elementor-id]' );
		var portal = document.createElement( 'div' );
		portal.className = 'lgaep-oc-portal' + ( doc ? ' elementor elementor-' + doc.getAttribute( 'data-elementor-id' ) : '' );
		portal.setAttribute( 'data-for', id );
		var holder = document.createElement( 'div' );
		holder.className = 'elementor-element elementor-element-' + id;
		var clone = document.createElement( 'div' );
		clone.className = box.className;
		holder.appendChild( clone );
		portal.appendChild( holder );
		clone.appendChild( layer );
		document.body.appendChild( portal );

		function focusables() {
			return Array.prototype.filter.call( panel.querySelectorAll( FOCUSABLE ), function ( n ) {
				return n.offsetWidth || n.offsetHeight || n.getClientRects().length;
			} );
		}
		function onKey( e ) {
			if ( 'Escape' === e.key && c.esc ) {
				e.preventDefault();
				close();
				return;
			}
			if ( 'Tab' !== e.key ) {
				return;
			}
			var list = focusables();
			if ( ! list.length ) {
				e.preventDefault();
				return;
			}
			var first = list[ 0 ];
			var last = list[ list.length - 1 ];
			if ( e.shiftKey && ( document.activeElement === first || document.activeElement === panel ) ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		}
		function open() {
			layer.hidden = false;
			void layer.offsetWidth; // Start the slide from the closed position.
			layer.classList.add( 'is-open' );
			toggle.setAttribute( 'aria-expanded', 'true' );
			if ( c.lock ) {
				document.documentElement.classList.add( 'lgaep-oc-lock' );
			}
			if ( push ) {
				document.body.style.setProperty( '--lgaep-oc-push', panel.offsetWidth + 'px' );
				document.documentElement.classList.add( 'lgaep-oc-pushing' );
				document.body.classList.add( 'lgaep-oc-push', 'lgaep-oc-pushed-' + side );
			}
			document.addEventListener( 'keydown', onKey );
			var first = focusables()[ 0 ];
			( first || panel ).focus( { preventScroll: true } );
		}
		function close() {
			if ( layer.hidden ) {
				return;
			}
			layer.classList.remove( 'is-open' );
			toggle.setAttribute( 'aria-expanded', 'false' );
			document.removeEventListener( 'keydown', onKey );
			document.documentElement.classList.remove( 'lgaep-oc-lock' );
			if ( push ) {
				document.body.classList.remove( 'lgaep-oc-pushed-' + side );
			}
			setTimeout( function () {
				if ( ! layer.classList.contains( 'is-open' ) ) {
					layer.hidden = true;
					if ( push ) {
						document.body.classList.remove( 'lgaep-oc-push' );
						document.documentElement.classList.remove( 'lgaep-oc-pushing' );
					}
				}
			}, speed );
			toggle.focus( { preventScroll: true } );
		}
		toggle.addEventListener( 'click', open );
		layer.querySelector( '.lgaep-oc__close' ).addEventListener( 'click', close );
		layer.querySelector( '.lgaep-oc__overlay' ).addEventListener( 'click', function () {
			if ( c.esc ) {
				close();
			}
		} );
		// Links to a part of this page close the panel.
		panel.addEventListener( 'click', function ( e ) {
			var a = e.target.closest( 'a[href^="#"]' );
			if ( a && a.getAttribute( 'href' ).length > 1 && 0 !== a.getAttribute( 'href' ).indexOf( '#lgaep-popup-' ) ) {
				close();
			}
		} );
	} );
} )();
