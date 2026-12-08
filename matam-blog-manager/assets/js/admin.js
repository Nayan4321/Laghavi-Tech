/* Matam Blog Manager – shared admin helpers: window.matam.api(), toast(), modal(). No dependencies. */
( function () {
	'use strict';
	var cfg = window.matamAdmin || {};
	var m = window.matam = window.matam || {};

	// REST call to /wp-json/matam/v1/<path> (or an absolute path starting with "/"), JSON in and out.
	m.api = function ( path, data, method ) {
		var url = /^https?:|^\//.test( path ) ? path : cfg.rest + path.replace( /^\//, '' );
		var opts = { method: method || ( data ? 'POST' : 'GET' ), credentials: 'same-origin', headers: { 'X-WP-Nonce': cfg.nonce } };
		if ( data && opts.method !== 'GET' ) {
			opts.headers[ 'Content-Type' ] = 'application/json';
			opts.body = JSON.stringify( data );
		}
		return fetch( url, opts ).then( function ( r ) {
			return r.json().catch( function () {
				return {};
			} ).then( function ( body ) {
				if ( ! r.ok ) {
					throw new Error( body && body.message ? body.message : 'HTTP ' + r.status );
				}
				return body;
			} );
		} );
	};

	// Short message in the corner.
	var toastEl = null, toastTimer = null;
	m.toast = function ( text, bad ) {
		if ( ! toastEl ) {
			toastEl = document.createElement( 'div' );
			toastEl.className = 'matam-toast';
			toastEl.setAttribute( 'role', 'status' );
			document.body.appendChild( toastEl );
		}
		toastEl.textContent = text;
		toastEl.classList.toggle( 'matam-toast--bad', !! bad );
		toastEl.classList.add( 'is-on' );
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () {
			toastEl.classList.remove( 'is-on' );
		}, 3200 );
	};

	// Open/close a .matam-modal by id; [data-matam-close] inside closes it; Escape closes.
	m.modal = function ( id, open ) {
		var el = document.getElementById( id );
		if ( ! el ) {
			return null;
		}
		el.classList.toggle( 'is-open', open !== false );
		if ( open !== false ) {
			var f = el.querySelector( 'input, select, textarea, button:not(.matam-close)' );
			if ( f ) {
				f.focus();
			}
		}
		return el;
	};
	document.addEventListener( 'click', function ( e ) {
		var c = e.target.closest( '[data-matam-close]' );
		if ( c ) {
			var box = c.closest( '.matam-modal' );
			if ( box ) {
				box.classList.remove( 'is-open' );
			}
		} else if ( e.target.classList && e.target.classList.contains( 'matam-modal' ) ) {
			e.target.classList.remove( 'is-open' );
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			document.querySelectorAll( '.matam-modal.is-open' ).forEach( function ( x ) {
				x.classList.remove( 'is-open' );
			} );
		}
	} );
	m.esc = function ( s ) {
		return String( null == s ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	};
}() );
