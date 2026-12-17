/**
 * Sabdah Embed modal (copy shortcode, add to a page, create a page)
 * and the classic editor "Add Form" modal.
 */
( function ( $ ) {
	'use strict';

	var cfg = window.sabdahEmbed || { i18n: {} };
	var t = cfg.i18n;
	var lastFocus = null;
	var formId = 0;
	var picked = 0;
	var searchTimer = null;
	var searchSeq = 0;

	function openModal( m ) {
		lastFocus = document.activeElement;
		m.hidden = false;
		document.body.classList.add( 'sabdah-modal-open' );
		var first = m.querySelector( 'input[type="search"], select, input[type="text"], button' );
		if ( first ) {
			setTimeout( function () {
				first.focus();
			}, 30 );
		}
	}

	function closeModal( m ) {
		m.hidden = true;
		document.body.classList.remove( 'sabdah-modal-open' );
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus();
		}
	}

	function msg( card, text, kind, html ) {
		var p = card.querySelector( '.sabdah-embed__msg' );
		if ( ! p ) {
			return;
		}
		p.className = 'sabdah-embed__msg' + ( kind ? ' is-' + kind : '' );
		p.textContent = text || '';
		if ( html ) {
			p.appendChild( html );
		}
	}

	function type( card ) {
		var r = card.querySelector( '.sabdah-embed__types input:checked' );
		return r ? r.value : 'page';
	}

	function search() {
		var modal = document.getElementById( 'sabdah-embed-modal' );
		var card = modal.querySelector( '[data-embed="existing"]' );
		if ( ! card ) {
			return;
		}
		var list = card.querySelector( '.sabdah-embed__results' );
		var seq = ++searchSeq;
		picked = 0;
		list.innerHTML = '<li class="sabdah-embed__empty">' + t.loading + '</li>';
		$.post( cfg.ajaxUrl, {
			action: 'sabdah_embed_search',
			nonce: cfg.nonce,
			post_type: type( card ),
			q: card.querySelector( '.sabdah-embed__search' ).value
		} ).done( function ( r ) {
			if ( seq !== searchSeq ) {
				return;
			}
			list.innerHTML = '';
			if ( ! r || ! r.success || ! r.data.length ) {
				var li = document.createElement( 'li' );
				li.className = 'sabdah-embed__empty';
				li.textContent = t.nothing;
				list.appendChild( li );
				return;
			}
			r.data.forEach( function ( p ) {
				var item = document.createElement( 'li' );
				var b = document.createElement( 'button' );
				b.type = 'button';
				b.setAttribute( 'role', 'option' );
				b.setAttribute( 'aria-selected', 'false' );
				b.setAttribute( 'data-id', p.id );
				var name = document.createElement( 'span' );
				name.textContent = p.title;
				b.appendChild( name );
				if ( p.status ) {
					var s = document.createElement( 'small' );
					s.textContent = p.status;
					b.appendChild( s );
				}
				item.appendChild( b );
				list.appendChild( item );
			} );
		} );
	}

	/* ---------- Embed modal ---------- */

	$( document ).on( 'click', '[data-sabdah-embed]', function ( e ) {
		e.preventDefault();
		var modal = document.getElementById( 'sabdah-embed-modal' );
		if ( ! modal ) {
			return;
		}
		formId = parseInt( this.getAttribute( 'data-sabdah-embed' ), 10 );
		var title = this.getAttribute( 'data-sabdah-title' ) || '';
		modal.querySelector( '.sabdah-embed__form-name' ).textContent = title ? '“' + title + '”' : '';
		updateCode();
		var more = modal.querySelector( '#sabdah-embed-more' );
		if ( more && cfg.tabUrl ) {
			more.href = cfg.tabUrl.replace( '999999999', String( formId ) );
		}
		var newTitle = modal.querySelector( '.sabdah-embed__title' );
		if ( newTitle ) {
			newTitle.value = title;
		}
		modal.querySelectorAll( '.sabdah-embed__msg' ).forEach( function ( p ) {
			p.textContent = '';
			p.className = 'sabdah-embed__msg';
		} );
		openModal( modal );
		search();
	} );

	function updateCode() {
		var modal = document.getElementById( 'sabdah-embed-modal' );
		if ( ! modal ) {
			return;
		}
		var ti = modal.querySelector( '#sabdah-embed-m-title' );
		var de = modal.querySelector( '#sabdah-embed-m-desc' );
		modal.querySelector( '#sabdah-embed-code' ).textContent = '[sabdah_form id="' + formId + '"' +
			( ti && ! ti.checked ? ' title="false"' : '' ) +
			( de && ! de.checked ? ' description="false"' : '' ) + ']';
	}

	$( document ).on( 'change', '#sabdah-embed-m-title, #sabdah-embed-m-desc', updateCode );

	$( document ).on( 'click', '.sabdah-modal [data-sabdah-close]', function () {
		closeModal( this.closest( '.sabdah-modal' ) );
	} );

	$( document ).on( 'mousedown', '.sabdah-embed, .sabdah-classic', function ( e ) {
		if ( e.target === this ) {
			closeModal( this );
		}
	} );

	$( document ).on( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key ) {
			return;
		}
		[ 'sabdah-embed-modal', 'sabdah-classic-modal' ].forEach( function ( id ) {
			var m = document.getElementById( id );
			if ( m && ! m.hidden ) {
				closeModal( m );
			}
		} );
	} );

	$( document ).on( 'input', '#sabdah-embed-modal .sabdah-embed__search', function () {
		clearTimeout( searchTimer );
		searchTimer = setTimeout( search, 250 );
	} );

	$( document ).on( 'change', '#sabdah-embed-modal [data-embed="existing"] .sabdah-embed__types input', search );

	$( document ).on( 'click', '#sabdah-embed-modal .sabdah-embed__results button', function () {
		var list = this.closest( '.sabdah-embed__results' );
		list.querySelectorAll( 'button' ).forEach( function ( b ) {
			b.classList.remove( 'is-picked' );
			b.setAttribute( 'aria-selected', 'false' );
		} );
		this.classList.add( 'is-picked' );
		this.setAttribute( 'aria-selected', 'true' );
		picked = parseInt( this.getAttribute( 'data-id' ), 10 );
	} );

	$( document ).on( 'click', '#sabdah-embed-modal [data-embed-action]', function () {
		var action = this.getAttribute( 'data-embed-action' );
		var card = this.closest( '.sabdah-embed__card' );
		var btn = this;

		if ( 'copy' === action ) {
			var code = document.getElementById( 'sabdah-embed-code' ).textContent;
			var label = btn.querySelector( '.sabdah-embed__copy-text' );
			var done = function () {
				label.textContent = t.copied;
				setTimeout( function () {
					label.textContent = t.copy;
				}, 1600 );
			};
			var fallback = function () {
				var ta = document.createElement( 'textarea' );
				ta.value = code;
				ta.style.position = 'fixed';
				ta.style.opacity = '0';
				document.body.appendChild( ta );
				ta.select();
				try {
					document.execCommand( 'copy' );
				} catch ( err ) {}
				document.body.removeChild( ta );
				done();
			};
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( code ).then( done, fallback );
			} else {
				fallback();
			}
			return;
		}

		if ( 'insert' === action ) {
			if ( ! picked ) {
				msg( card, t.pick, 'error' );
				return;
			}
			btn.classList.add( 'is-busy' );
			$.post( cfg.ajaxUrl, {
				action: 'sabdah_embed_insert',
				nonce: cfg.nonce,
				form_id: formId,
				post_id: picked
			} ).done( function ( r ) {
				if ( r && r.success ) {
					var links = document.createElement( 'span' );
					links.appendChild( document.createTextNode( ' ' ) );
					var a = document.createElement( 'a' );
					a.href = r.data.editUrl;
					a.textContent = t.editLink;
					links.appendChild( a );
					if ( r.data.viewUrl ) {
						links.appendChild( document.createTextNode( ' · ' ) );
						var v = document.createElement( 'a' );
						v.href = r.data.viewUrl;
						v.target = '_blank';
						v.rel = 'noopener';
						v.textContent = t.viewLink;
						links.appendChild( v );
					}
					msg( card, t.inserted.replace( '%s', r.data.title ), 'ok', links );
				} else {
					msg( card, ( r && r.data && r.data.message ) || t.error, 'error' );
				}
			} ).fail( function ( x ) {
				msg( card, ( x.responseJSON && x.responseJSON.data && x.responseJSON.data.message ) || t.error, 'error' );
			} ).always( function () {
				btn.classList.remove( 'is-busy' );
			} );
			return;
		}

		if ( 'create' === action ) {
			var title = card.querySelector( '.sabdah-embed__title' ).value.trim();
			if ( ! title ) {
				msg( card, t.needTitle, 'error' );
				return;
			}
			btn.classList.add( 'is-busy' );
			msg( card, t.creating );
			$.post( cfg.ajaxUrl, {
				action: 'sabdah_embed_create',
				nonce: cfg.nonce,
				form_id: formId,
				post_type: type( card ),
				title: title
			} ).done( function ( r ) {
				if ( r && r.success && r.data.editUrl ) {
					window.location.href = r.data.editUrl;
				} else {
					btn.classList.remove( 'is-busy' );
					msg( card, ( r && r.data && r.data.message ) || t.error, 'error' );
				}
			} ).fail( function ( x ) {
				btn.classList.remove( 'is-busy' );
				msg( card, ( x.responseJSON && x.responseJSON.data && x.responseJSON.data.message ) || t.error, 'error' );
			} );
		}
	} );

	/* ---------- Classic editor ---------- */

	var classicEditor = 'content';

	$( document ).on( 'click', '[data-sabdah-classic]', function ( e ) {
		e.preventDefault();
		classicEditor = this.getAttribute( 'data-sabdah-classic' ) || 'content';
		var m = document.getElementById( 'sabdah-classic-modal' );
		if ( m ) {
			openModal( m );
		}
	} );

	$( document ).on( 'click', '#sabdah-classic-insert', function () {
		var sel = document.getElementById( 'sabdah-classic-form' );
		var id = parseInt( sel.value, 10 );
		if ( ! id ) {
			sel.focus();
			window.alert( t.selectForm );
			return;
		}
		var code = '[sabdah_form id="' + id + '"';
		if ( ! document.getElementById( 'sabdah-classic-title-on' ).checked ) {
			code += ' title="false"';
		}
		if ( ! document.getElementById( 'sabdah-classic-desc-on' ).checked ) {
			code += ' description="false"';
		}
		if ( ! document.getElementById( 'sabdah-classic-ajax-on' ).checked ) {
			code += ' ajax="false"';
		}
		code += ']';
		if ( window.wpActiveEditor !== classicEditor ) {
			window.wpActiveEditor = classicEditor;
		}
		if ( typeof window.send_to_editor === 'function' ) {
			window.send_to_editor( code );
		} else {
			var ta = document.getElementById( classicEditor );
			if ( ta ) {
				ta.value += code;
			}
		}
		closeModal( document.getElementById( 'sabdah-classic-modal' ) );
	} );
} )( jQuery );
