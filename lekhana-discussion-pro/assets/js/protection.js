/* Lekhana Discussion Pro – Protection screen: test a comment, block an IP from the activity list. */
( function () {
	'use strict';
	var cfg = window.lkdpGuard || {};
	var t = cfg.i18n || {};
	var m = window.lekhana || {};

	var form = document.getElementById( 'protection-test' );
	if ( form ) {
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var out = document.getElementById( 'protection-test-result' );
			var data = {};
			new FormData( form ).forEach( function ( v, k ) {
				data[ k ] = v;
			} );
			out.innerHTML = '<span class="lekhana-spinner"></span>';
			m.api( cfg.rest + 'guard/test', data ).then( function ( r ) {
				var cls = { reject: 'bad', spam: 'bad', hold: 'warn', approve: 'ok', trusted: 'ok', keep: 'ok' }[ r.decision ] || '';
				var html = '<p class="protection-result__verdict"><span class="lekhana-badge lekhana-badge--' + cls + '">' + m.esc( r.label ) + '</span></p>';
				html += '<p class="lekhana-row"><span>' + m.esc( t.spam ) + ': <strong>' + r.spam + '/100</strong></span><span>' + m.esc( t.toxicity ) + ': <strong>' + r.toxicity + '%</strong></span><span>' + m.esc( t.trust ) + ': <strong>' + r.trust + '</strong></span></p>';
				if ( r.reasons && r.reasons.length ) {
					html += '<ul class="moderation-flags">';
					r.reasons.forEach( function ( x ) {
						html += '<li class="moderation-flags__item is-' + m.esc( x.action ) + '">' + m.esc( x.label ) + ( x.points ? ' <em>+' + x.points + '</em>' : '' ) + ' <span class="lekhana-muted">· ' + m.esc( ( t.actions || {} )[ x.action ] || x.action ) + '</span></li>';
					} );
					html += '</ul>';
				} else {
					html += '<p class="lekhana-muted">' + m.esc( t.none ) + '</p>';
				}
				if ( r.masked ) {
					html += '<p class="lekhana-muted">' + m.esc( t.masked ) + '</p><blockquote>' + m.esc( r.masked ) + '</blockquote>';
				}
				out.innerHTML = html;
			} ).catch( function ( err ) {
				out.textContent = err.message || t.error;
			} );
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-protection-block]' );
		if ( ! b ) {
			return;
		}
		b.disabled = true;
		m.api( cfg.rest + 'guard/rule', { type: 'ip', value: b.getAttribute( 'data-protection-block' ), rule_action: 'block', note: '' } ).then( function () {
			b.replaceWith( Object.assign( document.createElement( 'span' ), { className: 'lekhana-badge lekhana-badge--bad', textContent: 'block' } ) );
		} ).catch( function ( err ) {
			b.disabled = false;
			m.toast( err.message || t.error, true );
		} );
	} );
}() );
