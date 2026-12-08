/* Community screen: recalculate points in batches, handle reports. */
( function () {
	'use strict';
	var cfg = window.lkdpCommunity || {};
	var btn = document.getElementById( 'lkdp-recount' );
	if ( btn ) {
		btn.addEventListener( 'click', function () {
			if ( ! window.confirm( cfg.confirm ) ) {
				return;
			}
			var status = document.getElementById( 'lkdp-recount-status' );
			var bar = document.getElementById( 'lkdp-recount-bar' );
			btn.disabled = true;
			bar.hidden = false;
			( function step( offset ) {
				window.lekhana.api( cfg.rest + 'community/recount', { offset: offset } ).then( function ( r ) {
					var pct = r.total ? Math.round( r.next / r.total * 100 ) : 100;
					bar.firstElementChild.style.width = pct + '%';
					status.textContent = cfg.working.replace( '%1$s', r.next ).replace( '%2$s', r.total );
					if ( r.done ) {
						status.textContent = cfg.done;
						btn.disabled = false;
						window.lekhana.toast( cfg.done );
						return;
					}
					step( r.next );
				} ).catch( function ( e ) {
					btn.disabled = false;
					status.textContent = e.message;
					window.lekhana.toast( e.message, true );
				} );
			}( 0 ) );
		} );
	}
	var table = document.getElementById( 'lkdp-reports' );
	if ( table ) {
		table.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-act]' );
			if ( ! b ) {
				return;
			}
			var row = b.closest( 'tr' );
			b.disabled = true;
			window.lekhana.api( cfg.rest + 'community/report', { id: row.dataset.report, action: b.dataset.act } ).then( function () {
				row.style.opacity = '.4';
				row.querySelectorAll( 'button' ).forEach( function ( x ) {
					x.disabled = true;
				} );
				window.lekhana.toast( b.textContent.trim() + ' ✓' );
			} ).catch( function ( err ) {
				b.disabled = false;
				window.lekhana.toast( err.message, true );
			} );
		} );
	}
}() );
