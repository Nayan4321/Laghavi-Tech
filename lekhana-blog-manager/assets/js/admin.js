/* Lekhana Blog Manager – shared admin helpers: window.lekhana.api(), toast(), modal(). No dependencies. */
( function () {
	'use strict';
	var cfg = window.lekhanaAdmin || {};
	var m = window.lekhana = window.lekhana || {};

	// REST call to /wp-json/lekhana/v1/<path> (or an absolute path starting with "/"), JSON in and out.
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
			toastEl.className = 'lekhana-toast';
			toastEl.setAttribute( 'role', 'status' );
			document.body.appendChild( toastEl );
		}
		toastEl.textContent = text;
		toastEl.classList.toggle( 'lekhana-toast--bad', !! bad );
		toastEl.classList.add( 'is-on' );
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () {
			toastEl.classList.remove( 'is-on' );
		}, 3200 );
	};

	// Open/close a .lekhana-modal by id; [data-lekhana-close] inside closes it; Escape closes.
	m.modal = function ( id, open ) {
		var el = document.getElementById( id );
		if ( ! el ) {
			return null;
		}
		el.classList.toggle( 'is-open', open !== false );
		if ( open !== false ) {
			var f = el.querySelector( 'input, select, textarea, button:not(.lekhana-close)' );
			if ( f ) {
				f.focus();
			}
		}
		return el;
	};
	document.addEventListener( 'click', function ( e ) {
		var c = e.target.closest( '[data-lekhana-close]' );
		if ( c ) {
			var box = c.closest( '.lekhana-modal' );
			if ( box ) {
				box.classList.remove( 'is-open' );
			}
		} else if ( e.target.classList && e.target.classList.contains( 'lekhana-modal' ) ) {
			e.target.classList.remove( 'is-open' );
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			document.querySelectorAll( '.lekhana-modal.is-open' ).forEach( function ( x ) {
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
