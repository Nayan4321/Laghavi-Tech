/**
 * Sabdah forms list: active switch, bulk action checks, New Form window, review card and Aarye box.
 */
( function () {
	'use strict';

	var data = window.sabdahFormsList || {};
	var i18n = data.i18n || {};

	/**
	 * POST to admin-ajax.php.
	 *
	 * @param {Object} params Body.
	 * @return {Promise} JSON.
	 */
	function post( params ) {
		var body = new window.FormData();
		Object.keys( params ).forEach( function ( k ) {
			body.append( k, params[ k ] );
		} );
		return window.fetch( data.ajax, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) {
			return r.json().catch( function () {
				return { success: false };
			} );
		} );
	}

	/* ---------- Active switch ---------- */
	document.addEventListener( 'change', function ( e ) {
		var input = e.target;
		if ( ! input.matches || ! input.matches( '[data-sabdah-toggle]' ) ) {
			return;
		}
		var row = input.closest( 'tr' );
		var label = input.parentNode.querySelector( '.sabdah-toggle__text' );
		var on = input.checked;
		input.disabled = true;
		post( {
			action: 'sabdah_toggle_form',
			_ajax_nonce: data.toggleNonce,
			id: input.getAttribute( 'data-sabdah-toggle' ),
			active: on ? 1 : 0
		} ).then( function ( res ) {
			input.disabled = false;
			if ( ! res || ! res.success ) {
				input.checked = ! on;
				window.alert( i18n.toggleError );
				return;
			}
			if ( label ) {
				label.textContent = on ? i18n.active : i18n.inactive;
			}
			if ( row ) {
				row.classList.toggle( 'is-inactive', ! on );
			}
		} ).catch( function () {
			input.disabled = false;
			input.checked = ! on;
			window.alert( i18n.toggleError );
		} );
	} );

	/* ---------- Select all ---------- */
	document.addEventListener( 'change', function ( e ) {
		if ( e.target.matches && e.target.matches( '[data-sabdah-check-all]' ) ) {
			var table = e.target.closest( 'table' );
			table.querySelectorAll( 'tbody input[name="ids[]"]' ).forEach( function ( cb ) {
				cb.checked = e.target.checked;
			} );
		}
	} );

	/* ---------- Bulk actions ---------- */
	var bulkForm = document.querySelector( '[data-sabdah-bulk-form]' );
	if ( bulkForm ) {
		var which = 'top';
		bulkForm.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( 'button[name="bulk_which"]' );
			if ( b ) {
				which = b.value;
			}
		} );
		bulkForm.addEventListener( 'submit', function ( e ) {
			var sel = bulkForm.querySelector( '[data-sabdah-bulk="' + which + '"]' );
			var action = sel ? sel.value : '-1';
			if ( '-1' === action ) {
				e.preventDefault();
				window.alert( i18n.noBulk );
				return;
			}
			if ( ! bulkForm.querySelector( 'input[name="ids[]"]:checked' ) ) {
				e.preventDefault();
				window.alert( i18n.noForms );
				return;
			}
			var ask = { delete: i18n.confirmDel, delete_entries: i18n.confirmEnt, reset_views: i18n.confirmView }[ action ];
			if ( ask && ! window.confirm( ask ) ) {
				e.preventDefault();
			}
		} );
	}

	/* ---------- New Form window ---------- */
	var modal = document.getElementById( 'sabdah-newform' );
	var nf = data.newForm || {};
	var lastFocus = null;

	function step( name ) {
		modal.querySelector( '[data-step="library"]' ).hidden = 'library' !== name;
		modal.querySelector( '[data-step="details"]' ).hidden = 'details' !== name;
		modal.querySelector( '.sabdah-newform__box' ).classList.toggle( 'is-details', 'details' === name );
	}

	function openModal( slug ) {
		if ( ! modal ) {
			return;
		}
		lastFocus = document.activeElement;
		modal.hidden = false;
		document.body.classList.add( 'sabdah-modal-open' );
		if ( slug ) {
			pick( slug );
		} else {
			step( 'library' );
			var s = modal.querySelector( '#sabdah-tpl-search' );
			if ( s ) {
				s.focus();
			}
		}
	}

	function closeModal() {
		if ( ! modal ) {
			return;
		}
		modal.hidden = true;
		document.body.classList.remove( 'sabdah-modal-open' );
		if ( window.history && window.history.replaceState && /[?&]new=1/.test( window.location.search ) ) {
			window.history.replaceState( null, '', window.location.href.replace( /([?&])new=1(&|$)/, function ( m, a, b ) {
				return b ? a : '';
			} ) );
		}
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus();
		}
	}

	function pick( slug ) {
		var tpl = ( nf.templates || {} )[ slug ];
		var form = modal.querySelector( '[data-step="details"]' );
		var card = modal.querySelector( '.sabdah-tpl[data-template="' + slug + '"]' );
		var blank = 'blank' === slug || ! tpl;
		form.querySelector( 'input[name="template"]' ).value = blank ? 'blank' : slug;
		form.querySelector( '.sabdah-newform__chosen-name' ).textContent = blank ? nf.i18n.blank : tpl.title;
		var art = form.querySelector( '.sabdah-newform__chosen-art' );
		art.innerHTML = '';
		if ( card ) {
			var src = card.querySelector( '.sabdah-tpl__art' );
			if ( src ) {
				art.appendChild( src.cloneNode( true ) );
			}
		}
		var title = form.querySelector( '#sabdah-new-title' );
		var desc = form.querySelector( '#sabdah-new-desc' );
		title.value = blank ? '' : tpl.title;
		desc.value = blank ? '' : tpl.description;
		form.querySelector( '.sabdah-newform__desc-row' ).hidden = ! blank;
		error( '' );
		step( 'details' );
		title.focus();
		title.select();
	}

	function error( text ) {
		var box = modal.querySelector( '.sabdah-newform__error' );
		box.hidden = ! text;
		box.querySelector( 'p' ).textContent = text;
	}

	function filter() {
		var active = modal.querySelector( '.sabdah-newform__cat.is-active' );
		var cat = active ? active.getAttribute( 'data-cat' ) : 'all';
		var q = ( modal.querySelector( '#sabdah-tpl-search' ).value || '' ).toLowerCase().trim();
		var shown = 0;
		modal.querySelectorAll( '.sabdah-tpl' ).forEach( function ( card ) {
			var cats = ' ' + card.getAttribute( 'data-cats' ) + ' ';
			var isBlank = 'blank' === card.getAttribute( 'data-template' );
			var okCat = 'all' === cat || isBlank || -1 !== cats.indexOf( ' ' + cat + ' ' );
			var okQ = ! q || -1 !== card.getAttribute( 'data-search' ).indexOf( q );
			var show = okCat && okQ && ! ( isBlank && q && -1 === card.getAttribute( 'data-search' ).indexOf( q ) );
			card.hidden = ! show;
			if ( show && ! isBlank ) {
				shown++;
			}
		} );
		modal.querySelector( '.sabdah-newform__none' ).hidden = shown > 0;
	}

	if ( modal ) {
		document.body.appendChild( modal );

		modal.addEventListener( 'click', function ( e ) {
			if ( e.target === modal || e.target.closest( '[data-sabdah-close]' ) ) {
				closeModal();
				return;
			}
			var p = e.target.closest( '[data-sabdah-pick]' );
			if ( p ) {
				pick( p.getAttribute( 'data-sabdah-pick' ) );
				return;
			}
			if ( e.target.closest( '[data-sabdah-back]' ) ) {
				step( 'library' );
				return;
			}
			var c = e.target.closest( '.sabdah-newform__cat' );
			if ( c ) {
				modal.querySelectorAll( '.sabdah-newform__cat' ).forEach( function ( b ) {
					b.classList.toggle( 'is-active', b === c );
					b.setAttribute( 'aria-pressed', b === c ? 'true' : 'false' );
				} );
				filter();
			}
		} );

		modal.querySelector( '#sabdah-tpl-search' ).addEventListener( 'input', filter );

		modal.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				closeModal();
				return;
			}
			if ( 'Tab' !== e.key ) {
				return;
			}
			var focusables = Array.prototype.filter.call(
				modal.querySelectorAll( 'button, [href], input, textarea, select' ),
				function ( el ) {
					return ! el.disabled && el.offsetParent !== null;
				}
			);
			if ( ! focusables.length ) {
				return;
			}
			var first = focusables[ 0 ];
			var last = focusables[ focusables.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		} );

		modal.querySelector( '[data-step="details"]' ).addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var form = e.target;
			var btn = form.querySelector( '.sabdah-newform__submit' );
			var title = form.querySelector( '#sabdah-new-title' ).value.trim();
			if ( ! title ) {
				error( nf.i18n.needs );
				form.querySelector( '#sabdah-new-title' ).focus();
				return;
			}
			error( '' );
			btn.disabled = true;
			btn.classList.add( 'is-busy' );
			btn.textContent = nf.i18n.creating;
			post( {
				action: 'sabdah_create_form',
				_ajax_nonce: nf.nonce,
				template: form.querySelector( 'input[name="template"]' ).value,
				title: title,
				description: form.querySelector( '#sabdah-new-desc' ).value
			} ).then( function ( res ) {
				if ( res && res.success && res.data && res.data.url ) {
					window.location.href = res.data.url;
					return;
				}
				btn.disabled = false;
				btn.classList.remove( 'is-busy' );
				btn.textContent = nf.i18n.create;
				error( res && res.data && res.data.message ? res.data.message : nf.i18n.error );
			} ).catch( function () {
				btn.disabled = false;
				btn.classList.remove( 'is-busy' );
				btn.textContent = nf.i18n.create;
				error( nf.i18n.error );
			} );
		} );

		document.addEventListener( 'click', function ( e ) {
			var n = e.target.closest( '[data-sabdah-new]' );
			var t = e.target.closest( '[data-sabdah-template]' );
			if ( n ) {
				e.preventDefault();
				openModal( '' );
			} else if ( t ) {
				e.preventDefault();
				openModal( t.getAttribute( 'data-sabdah-template' ) );
			}
		} );

		// The "New Form" menu item opens the window on the same page.
		document.querySelectorAll( '#adminmenu a[href$="page=sabdah&new=1"]' ).forEach( function ( a ) {
			a.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				openModal( '' );
			} );
		} );

		if ( '1' === String( data.openNew ) ) {
			openModal( '' );
		}
	}

	/* ---------- Review card and Aarye box (hide without reload) ---------- */
	document.addEventListener( 'click', function ( e ) {
		var r = e.target.closest( '[data-sabdah-review]' );
		if ( r ) {
			var card = document.getElementById( 'sabdah-review' );
			if ( ! card ) {
				return;
			}
			if ( 'A' === r.tagName && '_blank' !== r.getAttribute( 'target' ) ) {
				e.preventDefault();
			}
			post( { action: 'sabdah_review', _wpnonce: card.getAttribute( 'data-nonce' ), answer: r.getAttribute( 'data-sabdah-review' ) } );
			card.remove();
			return;
		}
		var d = e.target.closest( '[data-sabdah-aarye-dismiss]' );
		if ( d ) {
			e.preventDefault();
			var m = d.getAttribute( 'href' ).match( /_wpnonce=([a-z0-9]+)/i );
			post( { action: 'sabdah_aarye_dismiss', _wpnonce: m ? m[ 1 ] : '' } );
			var box = d.closest( '.sabdah-aarye' );
			if ( box ) {
				box.remove();
			}
		}
	} );
}() );
