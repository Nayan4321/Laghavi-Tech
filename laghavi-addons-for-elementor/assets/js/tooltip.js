/* Laghavi Addons – Tooltip */
LGAE.ready( 'tooltip', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgae-tooltip' );
	var wrap = el.querySelector( '.lgae-tooltip__wrap' );
	var bubble = el.querySelector( '.lgae-tooltip__bubble' );
	var trigger = el.querySelector( '.lgae-tooltip__trigger' );
	if ( ! root || ! wrap || ! bubble || ! trigger ) {
		return;
	}
	var click = root.classList.contains( 'lgae-tooltip--click' );
	var side = root.classList.contains( 'lgae-tooltip--left' ) || root.classList.contains( 'lgae-tooltip--right' );

	/* Keep a top or bottom tooltip inside the screen. */
	function fit() {
		if ( side && ! ( window.matchMedia && window.matchMedia( '(max-width: 767px)' ).matches ) ) {
			return;
		}
		root.style.setProperty( '--lgae-tip-shift', '0px' );
		var r = bubble.getBoundingClientRect();
		var w = document.documentElement.clientWidth;
		var shift = 0;
		if ( r.left < 8 ) {
			shift = 8 - r.left;
		} else if ( r.right > w - 8 ) {
			shift = w - 8 - r.right;
		}
		root.style.setProperty( '--lgae-tip-shift', Math.round( shift ) + 'px' );
	}

	function set( open ) {
		wrap.classList.toggle( 'is-open', open );
		if ( click ) {
			trigger.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
		if ( open ) {
			wrap.classList.remove( 'is-closed' );
			fit();
		}
	}

	if ( click ) {
		trigger.addEventListener( 'click', function () {
			set( ! wrap.classList.contains( 'is-open' ) );
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( ! wrap.contains( e.target ) ) {
				set( false );
			}
		} );
	} else {
		wrap.addEventListener( 'mouseenter', fit );
		trigger.addEventListener( 'focus', fit );
		wrap.addEventListener( 'mouseleave', function () {
			wrap.classList.remove( 'is-closed' );
		} );
		trigger.addEventListener( 'blur', function () {
			wrap.classList.remove( 'is-closed' );
		} );
	}

	/* Esc hides the tooltip (also a hover one, as accessibility rules ask). */
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key ) {
			return;
		}
		if ( click ) {
			if ( wrap.classList.contains( 'is-open' ) ) {
				set( false );
				trigger.focus();
			}
		} else if ( wrap.matches( ':hover' ) || wrap.contains( document.activeElement ) ) {
			wrap.classList.add( 'is-closed' );
		}
	} );
} );
