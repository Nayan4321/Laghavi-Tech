/**
 * Transara Pro › Backups: show the settings of the chosen destination, and follow a running backup or
 * restore (each check also moves the job on, so it keeps going even where wp-cron is slow).
 */
( function () {
	'use strict';

	var cfg = window.trpBackups || {};

	function toggleDest() {
		var select = document.getElementById( 'trp-bk-dest' );
		if ( ! select ) {
			return;
		}
		document.querySelectorAll( '.trp-dest' ).forEach( function ( box ) {
			box.style.display = box.getAttribute( 'data-dest' ) === select.value ? '' : 'none';
		} );
	}

	function poll() {
		var out = document.getElementById( 'trp-backup-progress' );
		var body = new window.FormData();
		body.append( 'action', 'trp_backup_status' );
		body.append( '_ajax_nonce', cfg.nonce );
		window.fetch( cfg.ajax, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( res ) {
				if ( ! res || ! res.success ) {
					if ( out ) {
						out.textContent = cfg.loggedOut;
					}
					return;
				}
				if ( 'running' === res.data.status ) {
					if ( out && res.data.text ) {
						out.textContent = res.data.text;
					}
					window.setTimeout( poll, 2000 );
				} else {
					window.location.reload();
				}
			} )
			.catch( function () {
				// A restore can briefly end the session: try again, then ask to reload.
				if ( out ) {
					out.textContent = cfg.loggedOut;
				}
				window.setTimeout( poll, 5000 );
			} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var select = document.getElementById( 'trp-bk-dest' );
		if ( select ) {
			select.addEventListener( 'change', toggleDest );
			toggleDest();
		}
		document.querySelectorAll( '.trp-restore-form' ).forEach( function ( form ) {
			form.addEventListener( 'submit', function ( e ) {
				var input = form.querySelector( 'input[name="confirm"]' );
				if ( ! input || 'RESTORE' !== input.value ) {
					e.preventDefault();
					window.alert( cfg.confirm );
				}
			} );
		} );
		if ( '1' === String( cfg.running ) ) {
			poll();
		}
	} );
}() );
