/* Manohara Menu Design Pro – ready mega menus: pictures and tabs that follow the pointer, and the blur or dim behind some designs. No dependencies. */
( function () {
	'use strict';

	function show( root, key ) {
		root.querySelectorAll( '[data-mnhr-show]' ).forEach( function ( el ) {
			var on = el.getAttribute( 'data-mnhr-show' ) === key;
			el.classList.toggle( 'is-on', on );
			if ( el.getAttribute( 'role' ) === 'tabpanel' ) {
				el.hidden = ! on;
			}
		} );
		root.querySelectorAll( '[role=tab][data-mnhr-key]' ).forEach( function ( t ) {
			var on = t.getAttribute( 'data-mnhr-key' ) === key;
			t.classList.toggle( 'is-on', on );
			t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			t.tabIndex = on ? 0 : -1;
		} );
	}

	function pick( e ) {
		var el = e.target.closest && e.target.closest( '[data-mnhr-key]' );
		if ( ! el ) {
			return;
		}
		var root = el.closest( '.mnhr' );
		var key = el.getAttribute( 'data-mnhr-key' );
		// Studio showcase: only links that have a picture change it.
		if ( root && ( el.getAttribute( 'role' ) === 'tab' || root.querySelector( '[data-mnhr-show="' + key + '"]' ) ) ) {
			show( root, key );
		}
	}
	document.addEventListener( 'mouseover', pick );
	document.addEventListener( 'focusin', pick );
	document.addEventListener( 'click', function ( e ) {
		if ( e.target.closest && e.target.closest( '.mnhr [role=tab]' ) ) {
			pick( e );
		}
	} );

	// Arrow keys move between tabs.
	document.addEventListener( 'keydown', function ( e ) {
		var tab = e.target.closest && e.target.closest( '.mnhr [role=tab]' );
		if ( ! tab || [ 'ArrowDown', 'ArrowUp', 'ArrowLeft', 'ArrowRight' ].indexOf( e.key ) < 0 ) {
			return;
		}
		var tabs = Array.prototype.slice.call( tab.parentNode.querySelectorAll( '[role=tab]' ) );
		var i = tabs.indexOf( tab ) + ( e.key === 'ArrowDown' || e.key === 'ArrowRight' ? 1 : -1 );
		var next = tabs[ ( i + tabs.length ) % tabs.length ];
		next.focus();
		e.preventDefault();
	} );

	// The page behind blurs (Minimal list) or dims (Fashion editorial) while such a menu is open.
	var veil = null;
	var queued = false;
	function visible( el ) {
		if ( ! el.offsetParent && getComputedStyle( el ).position !== 'fixed' ) {
			return false;
		}
		var r = el.getBoundingClientRect();
		if ( r.height < 20 ) {
			return false;
		}
		for ( var n = el; n && n !== document.body; n = n.parentElement ) {
			var cs = getComputedStyle( n );
			if ( cs.visibility === 'hidden' || parseFloat( cs.opacity ) < 0.2 ) {
				return false;
			}
		}
		return true;
	}
	function check() {
		queued = false;
		var open = null;
		document.querySelectorAll( '.mnhr-minimal, .mnhr-editorial' ).forEach( function ( m ) {
			if ( ! open && ! m.closest( '.mnhp-static' ) && visible( m ) ) {
				open = m;
			}
		} );
		if ( ! open ) {
			if ( veil ) {
				veil.classList.remove( 'is-on' );
			}
			return;
		}
		if ( ! veil ) {
			veil = document.createElement( 'div' );
			veil.className = 'mnhr-veil';
			veil.setAttribute( 'aria-hidden', 'true' );
			document.body.appendChild( veil );
		}
		veil.classList.toggle( 'is-blur', open.classList.contains( 'mnhr-minimal' ) );
		veil.classList.toggle( 'is-dim', open.classList.contains( 'mnhr-editorial' ) );
		// The veil starts under the open menu: on top of it, it would blur and block the menu itself.
		var box = ( open.closest( '.mnhp-panel' ) || open ).getBoundingClientRect();
		veil.style.top = Math.max( 0, Math.round( box.bottom ) ) + 'px';
		veil.classList.add( 'is-on' );
		// Menus close on a timer: look again while it is shown.
		setTimeout( queue, 300 );
	}
	function queue() {
		if ( ! queued ) {
			queued = true;
			window.requestAnimationFrame( function () {
				// Let the menu script open or close first.
				setTimeout( check, 30 );
			} );
		}
	}
	[ 'mouseover', 'mouseout', 'focusin', 'focusout', 'click', 'keyup', 'scroll', 'resize' ].forEach( function ( ev ) {
		window.addEventListener( ev, queue, { passive: true, capture: true } );
	} );
}() );
