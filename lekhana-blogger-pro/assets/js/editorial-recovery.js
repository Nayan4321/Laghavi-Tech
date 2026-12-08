/* Lekhana Blogger Pro – Recovery screen: "Check now" runs the check in batches; "select all" boxes. */
( function () {
	'use strict';
	var cfg = window.lkbpRecovery || {};
	var __ = ( window.wp && wp.i18n ) ? wp.i18n.__ : function ( s ) {
		return s;
	};
	var sprintf = ( window.wp && wp.i18n ) ? wp.i18n.sprintf : function ( s ) {
		return s;
	};

	document.querySelectorAll( '.lkbp-rec-all' ).forEach( function ( all ) {
		var table = all.closest( 'table' );
		all.addEventListener( 'change', function () {
			table.querySelectorAll( 'tbody input[name="ids[]"]' ).forEach( function ( c ) {
				c.checked = all.checked;
			} );
		} );
	} );

	// Ask before deleting for good.
	var form = document.querySelector( '.lkbp-rec-form' );
	if ( form ) {
		form.addEventListener( 'submit', function ( e ) {
			var btn = e.submitter;
			var row = btn && 'row' === btn.name ? btn.value : '';
			var sel = form.querySelector( 'select[name="do"]' );
			var act = row ? row.split( ':' )[ 0 ] : ( sel ? sel.value : '' );
			if ( ! row && 'settings' !== act && ! form.querySelector( 'input[name="ids[]"]:checked' ) ) {
				e.preventDefault();
				if ( window.lekhana && window.lekhana.toast ) {
					window.lekhana.toast( __( 'Please choose at least one post.', 'lekhana-blogger-pro' ), true );
				}
				return;
			}
			if ( 'delete' === act && ! window.confirm( __( 'Delete the selected posts for good? This cannot be undone.', 'lekhana-blogger-pro' ) ) ) { // eslint-disable-line no-alert
				e.preventDefault();
			}
		} );
	}

	var btn = document.querySelector( '.lkbp-rec-scan' );
	var box = document.querySelector( '.lkbp-rec-progress' );
	if ( ! btn || ! box ) {
		return;
	}
	var bar = box.querySelector( '.lekhana-bar > span' );
	var txt = box.querySelector( '.lkbp-progress__text' );
	function step( offset ) {
		return fetch( cfg.rest + 'recovery/scan', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': cfg.nonce, 'Content-Type': 'application/json' },
			body: JSON.stringify( { offset: offset } )
		} ).then( function ( r ) {
			return r.json().then( function ( b ) {
				if ( ! r.ok ) {
					throw new Error( b && b.message ? b.message : 'HTTP ' + r.status );
				}
				return b;
			} );
		} ).then( function ( b ) {
			var pct = b.total ? Math.min( 100, Math.round( 100 * b.next / b.total ) ) : 100;
			bar.style.width = pct + '%';
			txt.textContent = sprintf( __( 'Checked %1$d of %2$d published posts…', 'lekhana-blogger-pro' ), Math.min( b.next, b.total ), b.total );
			if ( b.done ) {
				txt.textContent = __( 'Done. Updating the lists…', 'lekhana-blogger-pro' );
				window.location.reload();
				return;
			}
			return step( b.next );
		} );
	}
	btn.addEventListener( 'click', function () {
		btn.disabled = true;
		box.hidden = false;
		bar.style.width = '0';
		txt.textContent = __( 'Starting…', 'lekhana-blogger-pro' );
		step( 0 ).catch( function ( err ) {
			btn.disabled = false;
			txt.textContent = err.message;
			if ( window.lekhana && window.lekhana.toast ) {
				window.lekhana.toast( err.message, true );
			}
		} );
	} );
}() );
