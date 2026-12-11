/* Laghavi Addons – Popup Box */
LGAE.ready( 'modal-box', function ( el ) {
	'use strict';
	var box = el.querySelector( '.lgae-modal-box' );
	var overlay = el.querySelector( '.lgae-modal-box__overlay' );
	if ( ! box || ! overlay ) {
		return;
	}
	var o = LGAE.data( box, 'lgae-modal', {} );
	var owner = overlay.getAttribute( 'data-owner' );
	var dialog = overlay.querySelector( '.lgae-modal-box__dialog' );
	var closeBtn = overlay.querySelector( '.lgae-modal-box__close' );
	var trigger = box.querySelector( '.lgae-modal-box__trigger' );
	var editor = !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );
	var lastFocus = null;
	var key = 'lgae-modal-' + owner;

	/* Move the popup to the end of the page so no parent can clip it. Remove an older copy (editor re-render). */
	document.querySelectorAll( 'body > .lgae-modal-box__overlay[data-owner="' + owner + '"]' ).forEach( function ( n ) {
		n.parentNode.removeChild( n );
	} );
	document.body.appendChild( overlay );

	function focusables() {
		return Array.prototype.filter.call(
			dialog.querySelectorAll( 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select, textarea, iframe, [tabindex]:not([tabindex="-1"])' ),
			function ( n ) {
				return n.offsetWidth || n.offsetHeight || n.getClientRects().length;
			}
		);
	}

	function open() {
		if ( ! overlay.hidden ) {
			return;
		}
		lastFocus = document.activeElement;
		overlay.hidden = false;
		document.documentElement.classList.add( 'lgae-modal-open' );
		void overlay.offsetWidth; // Start the animation from the hidden state.
		overlay.classList.add( 'is-open' );
		if ( trigger ) {
			trigger.setAttribute( 'aria-expanded', 'true' );
		}
		var f = focusables();
		( f[ 0 ] || dialog ).focus( { preventScroll: true } );
		document.addEventListener( 'keydown', onKey, true );
	}

	function close() {
		if ( overlay.hidden ) {
			return;
		}
		overlay.classList.remove( 'is-open' );
		document.removeEventListener( 'keydown', onKey, true );
		if ( trigger ) {
			trigger.setAttribute( 'aria-expanded', 'false' );
		}
		window.setTimeout( function () {
			overlay.hidden = true;
			if ( ! document.querySelector( '.lgae-modal-box__overlay.is-open' ) ) {
				document.documentElement.classList.remove( 'lgae-modal-open' );
			}
		}, LGAE.calm() ? 0 : 300 );
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus( { preventScroll: true } );
		}
		/* Stop videos that may still be playing inside. */
		overlay.querySelectorAll( 'video, audio' ).forEach( function ( m ) {
			m.pause();
		} );
	}

	function onKey( e ) {
		if ( 'Escape' === e.key && o.esc ) {
			e.preventDefault();
			close();
			return;
		}
		if ( 'Tab' !== e.key ) {
			return;
		}
		var f = focusables();
		if ( ! f.length ) {
			e.preventDefault();
			dialog.focus();
			return;
		}
		var first = f[ 0 ];
		var last = f[ f.length - 1 ];
		if ( e.shiftKey && ( document.activeElement === first || ! dialog.contains( document.activeElement ) ) ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && ( document.activeElement === last || ! dialog.contains( document.activeElement ) ) ) {
			e.preventDefault();
			first.focus();
		}
	}

	if ( trigger ) {
		trigger.setAttribute( 'aria-expanded', 'false' );
		trigger.addEventListener( 'click', open );
	}
	if ( closeBtn ) {
		closeBtn.addEventListener( 'click', close );
	}
	overlay.addEventListener( 'click', function ( e ) {
		if ( e.target === overlay && o.overlay ) {
			close();
		}
	} );

	/* Page load: open after the delay, once per "days" in this browser. */
	if ( 'load' === o.trigger && ! editor ) {
		var seen = 0;
		try {
			seen = parseInt( window.localStorage.getItem( key ) || '0', 10 );
		} catch ( err ) {
			seen = 0;
		}
		var wait = ( o.days || 0 ) * 86400000;
		if ( ! wait || ! seen || Date.now() - seen > wait ) {
			window.setTimeout( function () {
				open();
				try {
					window.localStorage.setItem( key, String( Date.now() ) );
				} catch ( err ) {}
			}, Math.max( 0, o.delay || 0 ) * 1000 );
		}
	}
} );
