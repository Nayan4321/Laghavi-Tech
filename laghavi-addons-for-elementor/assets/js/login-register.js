/* Login / Register Form: tabs and the show / hide password button. */
( function () {
	'use strict';

	var LGAE = window.LGAE;

	LGAE.ready( 'login-register', function ( el ) {
		var root = el.querySelector( '.lgae-login-register' );
		if ( ! root ) {
			return;
		}
		var tabs = Array.prototype.slice.call( root.querySelectorAll( '[role="tab"]' ) );

		function select( tab, focus ) {
			tabs.forEach( function ( t ) {
				var on = t === tab;
				t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				t.setAttribute( 'tabindex', on ? '0' : '-1' );
				var panel = document.getElementById( t.getAttribute( 'aria-controls' ) );
				if ( panel ) {
					panel.hidden = ! on;
				}
			} );
			if ( focus ) {
				tab.focus();
			}
		}
		tabs.forEach( function ( t, i ) {
			t.addEventListener( 'click', function () {
				select( t, false );
			} );
			t.addEventListener( 'keydown', function ( e ) {
				var n = null;
				if ( 'ArrowRight' === e.key ) {
					n = tabs[ ( i + 1 ) % tabs.length ];
				} else if ( 'ArrowLeft' === e.key ) {
					n = tabs[ ( i - 1 + tabs.length ) % tabs.length ];
				} else if ( 'Home' === e.key ) {
					n = tabs[ 0 ];
				} else if ( 'End' === e.key ) {
					n = tabs[ tabs.length - 1 ];
				}
				if ( n ) {
					e.preventDefault();
					select( n, true );
				}
			} );
		} );

		root.querySelectorAll( '.lgae-login-register__eye' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				var input = document.getElementById( b.getAttribute( 'aria-controls' ) );
				if ( ! input ) {
					return;
				}
				var show = 'password' === input.type;
				input.type = show ? 'text' : 'password';
				b.setAttribute( 'aria-pressed', show ? 'true' : 'false' );
			} );
		} );

		/* Stop double posts. */
		root.querySelectorAll( 'form' ).forEach( function ( f ) {
			f.addEventListener( 'submit', function () {
				var b = f.querySelector( '[type="submit"]' );
				if ( b ) {
					window.setTimeout( function () {
						b.disabled = true;
					}, 0 );
				}
			} );
		} );
	} );
} )();
