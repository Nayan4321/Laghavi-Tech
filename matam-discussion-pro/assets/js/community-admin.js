/* Community screen: recalculate points in batches, handle reports. */
( function () {
	'use strict';
	var cfg = window.mtdpCommunity || {};
	var btn = document.getElementById( 'mtdp-recount' );
	if ( btn ) {
		btn.addEventListener( 'click', function () {
			if ( ! window.confirm( cfg.confirm ) ) {
				return;
			}
			var status = document.getElementById( 'mtdp-recount-status' );
			var bar = document.getElementById( 'mtdp-recount-bar' );
			btn.disabled = true;
			bar.hidden = false;
			( function step( offset ) {
				window.matam.api( '/wp-json/mtdp/v1/community/recount', { offset: offset } ).then( function ( r ) {
					var pct = r.total ? Math.round( r.next / r.total * 100 ) : 100;
					bar.firstElementChild.style.width = pct + '%';
					status.textContent = cfg.working.replace( '%1$s', r.next ).replace( '%2$s', r.total );
					if ( r.done ) {
						status.textContent = cfg.done;
						btn.disabled = false;
						window.matam.toast( cfg.done );
						return;
					}
					step( r.next );
				} ).catch( function ( e ) {
					btn.disabled = false;
					status.textContent = e.message;
					window.matam.toast( e.message, true );
				} );
			}( 0 ) );
		} );
	}
	var table = document.getElementById( 'mtdp-reports' );
	if ( table ) {
		table.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-act]' );
			if ( ! b ) {
				return;
			}
			var row = b.closest( 'tr' );
			b.disabled = true;
			window.matam.api( '/wp-json/mtdp/v1/community/report', { id: row.dataset.report, action: b.dataset.act } ).then( function () {
				row.style.opacity = '.4';
				row.querySelectorAll( 'button' ).forEach( function ( x ) {
					x.disabled = true;
				} );
				window.matam.toast( b.textContent.trim() + ' ✓' );
			} ).catch( function ( err ) {
				b.disabled = false;
				window.matam.toast( err.message, true );
			} );
		} );
	}
}() );
