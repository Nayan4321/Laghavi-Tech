/* Matam Discussion Pro – Notifications screen: placeholders, preview, test send, logo, digests. */
( function () {
	'use strict';
	var cfg = window.mtdpNotify || {};
	var m = window.matam || {};
	var t = cfg.i18n || {};

	// Remember the last subject/body field used in each email card, so placeholders go there.
	var lastField = new WeakMap();
	document.addEventListener( 'focusin', function ( e ) {
		var card = e.target.closest && e.target.closest( '.mtdp-notify__type' );
		if ( card && ( e.target.matches( '.mtdp-notify__subj' ) || e.target.matches( '.mtdp-notify__body' ) ) ) {
			lastField.set( card, e.target );
		}
	} );

	function insertAt( field, text ) {
		var start = field.selectionStart || field.value.length;
		var end = field.selectionEnd || start;
		field.value = field.value.slice( 0, start ) + text + field.value.slice( end );
		field.focus();
		field.setSelectionRange( start + text.length, start + text.length );
	}

	function payload( card, send ) {
		return {
			type: card.getAttribute( 'data-type' ),
			subject: card.querySelector( '.mtdp-notify__subj' ).value,
			body: card.querySelector( '.mtdp-notify__body' ).value,
			send: !! send
		};
	}

	function busy( btn, on ) {
		btn.disabled = on;
		btn.setAttribute( 'aria-busy', on ? 'true' : 'false' );
	}

	document.addEventListener( 'click', function ( e ) {
		var chip = e.target.closest( '[data-insert]' );
		if ( chip ) {
			var card = chip.closest( '.mtdp-notify__type' );
			var field = lastField.get( card ) || card.querySelector( '.mtdp-notify__body' );
			insertAt( field, chip.getAttribute( 'data-insert' ) );
			return;
		}
		var prev = e.target.closest( '[data-mtdp-preview]' );
		if ( prev ) {
			busy( prev, true );
			m.api( cfg.rest + 'preview', payload( prev.closest( '.mtdp-notify__type' ), false ) ).then( function ( r ) {
				var modal = document.getElementById( 'mtdp-notify-preview' );
				modal.querySelector( '.mtdp-notify__subject span' ).textContent = r.subject;
				modal.querySelector( 'iframe' ).srcdoc = r.html;
				m.modal( 'mtdp-notify-preview', true );
			} ).catch( function ( err ) {
				m.toast( err.message, true );
			} ).finally( function () {
				busy( prev, false );
			} );
			return;
		}
		var test = e.target.closest( '[data-mtdp-test]' );
		if ( test ) {
			busy( test, true );
			m.api( cfg.rest + 'preview', payload( test.closest( '.mtdp-notify__type' ), true ) ).then( function ( r ) {
				m.toast( r.sent ? t.sent : t.failed, ! r.sent );
			} ).catch( function ( err ) {
				m.toast( err.message, true );
			} ).finally( function () {
				busy( test, false );
			} );
			return;
		}
		var reset = e.target.closest( '[data-mtdp-reset]' );
		if ( reset ) {
			if ( window.confirm( t.reset ) ) {
				var c = reset.closest( '.mtdp-notify__type' );
				[ '.mtdp-notify__subj', '.mtdp-notify__body' ].forEach( function ( sel ) {
					var f = c.querySelector( sel );
					f.value = f.getAttribute( 'data-default' );
				} );
			}
			return;
		}
		var team = e.target.closest( '[data-mtdp-team-test]' );
		if ( team ) {
			busy( team, true );
			m.api( cfg.rest + 'digests', { team: team.getAttribute( 'data-mtdp-team-test' ) } ).then( function ( r ) {
				m.toast( r.team ? t.sent : t.failed, ! r.team );
			} ).catch( function ( err ) {
				m.toast( err.message, true );
			} ).finally( function () {
				busy( team, false );
			} );
			return;
		}
		var run = e.target.closest( '[data-mtdp-run-digests]' );
		if ( run ) {
			busy( run, true );
			m.api( cfg.rest + 'digests', {} ).then( function ( r ) {
				m.toast( t.digests + ' ' + ( ( r.daily || 0 ) + ( r.weekly || 0 ) ) );
			} ).catch( function ( err ) {
				m.toast( err.message, true );
			} ).finally( function () {
				busy( run, false );
			} );
			return;
		}
		var logo = e.target.closest( '[data-mtdp-logo]' );
		if ( logo && window.wp && wp.media ) {
			var box = logo.closest( '.mtdp-notify__logo' );
			var frame = wp.media( { title: t.choose, multiple: false, library: { type: 'image' } } );
			frame.on( 'select', function () {
				var a = frame.state().get( 'selection' ).first().toJSON();
				box.querySelector( 'input' ).value = a.id;
				var img = box.querySelector( 'img' );
				img.src = ( a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url );
				img.hidden = false;
			} );
			frame.open();
			return;
		}
		var rm = e.target.closest( '[data-mtdp-logo-remove]' );
		if ( rm ) {
			var b = rm.closest( '.mtdp-notify__logo' );
			b.querySelector( 'input' ).value = 0;
			b.querySelector( 'img' ).hidden = true;
		}
	} );
}() );
