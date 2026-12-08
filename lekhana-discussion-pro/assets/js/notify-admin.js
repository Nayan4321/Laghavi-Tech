/* Lekhana Discussion Pro – Notifications screen: placeholders, preview, test send, logo, digests. */
( function () {
	'use strict';
	var cfg = window.lkdpNotify || {};
	var m = window.lekhana || {};
	var t = cfg.i18n || {};

	// Remember the last subject/body field used in each email card, so placeholders go there.
	var lastField = new WeakMap();
	document.addEventListener( 'focusin', function ( e ) {
		var card = e.target.closest && e.target.closest( '.lkdp-notify__type' );
		if ( card && ( e.target.matches( '.lkdp-notify__subj' ) || e.target.matches( '.lkdp-notify__body' ) ) ) {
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
			subject: card.querySelector( '.lkdp-notify__subj' ).value,
			body: card.querySelector( '.lkdp-notify__body' ).value,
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
			var card = chip.closest( '.lkdp-notify__type' );
			var field = lastField.get( card ) || card.querySelector( '.lkdp-notify__body' );
			insertAt( field, chip.getAttribute( 'data-insert' ) );
			return;
		}
		var prev = e.target.closest( '[data-lkdp-preview]' );
		if ( prev ) {
			busy( prev, true );
			m.api( cfg.rest + 'preview', payload( prev.closest( '.lkdp-notify__type' ), false ) ).then( function ( r ) {
				var modal = document.getElementById( 'lkdp-notify-preview' );
				modal.querySelector( '.lkdp-notify__subject span' ).textContent = r.subject;
				modal.querySelector( 'iframe' ).srcdoc = r.html;
				m.modal( 'lkdp-notify-preview', true );
			} ).catch( function ( err ) {
				m.toast( err.message, true );
			} ).finally( function () {
				busy( prev, false );
			} );
			return;
		}
		var test = e.target.closest( '[data-lkdp-test]' );
		if ( test ) {
			busy( test, true );
			m.api( cfg.rest + 'preview', payload( test.closest( '.lkdp-notify__type' ), true ) ).then( function ( r ) {
				m.toast( r.sent ? t.sent : t.failed, ! r.sent );
			} ).catch( function ( err ) {
				m.toast( err.message, true );
			} ).finally( function () {
				busy( test, false );
			} );
			return;
		}
		var reset = e.target.closest( '[data-lkdp-reset]' );
		if ( reset ) {
			if ( window.confirm( t.reset ) ) {
				var c = reset.closest( '.lkdp-notify__type' );
				[ '.lkdp-notify__subj', '.lkdp-notify__body' ].forEach( function ( sel ) {
					var f = c.querySelector( sel );
					f.value = f.getAttribute( 'data-default' );
				} );
			}
			return;
		}
		var team = e.target.closest( '[data-lkdp-team-test]' );
		if ( team ) {
			busy( team, true );
			m.api( cfg.rest + 'digests', { team: team.getAttribute( 'data-lkdp-team-test' ) } ).then( function ( r ) {
				m.toast( r.team ? t.sent : t.failed, ! r.team );
			} ).catch( function ( err ) {
				m.toast( err.message, true );
			} ).finally( function () {
				busy( team, false );
			} );
			return;
		}
		var run = e.target.closest( '[data-lkdp-run-digests]' );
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
		var logo = e.target.closest( '[data-lkdp-logo]' );
		if ( logo && window.wp && wp.media ) {
			var box = logo.closest( '.lkdp-notify__logo' );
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
		var rm = e.target.closest( '[data-lkdp-logo-remove]' );
		if ( rm ) {
			var b = rm.closest( '.lkdp-notify__logo' );
			b.querySelector( 'input' ).value = 0;
			b.querySelector( 'img' ).hidden = true;
		}
	} );
}() );
