/**
 * Sabdah entries screens: star / read toggles, bulk actions, column picker, resend,
 * print, "show empty fields", export checklists and the print page.
 */
( function () {
	'use strict';

	var cfg = window.sabdahEntries || { i18n: {} };
	var t = function ( key, fallback ) {
		return ( cfg.i18n && cfg.i18n[ key ] ) || fallback || '';
	};

	/* ------------------------------------------------------------------ helpers */

	function post( action, data ) {
		var body = new window.FormData();
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce || '' );
		Object.keys( data ).forEach( function ( k ) {
			var v = data[ k ];
			if ( Array.isArray( v ) ) {
				v.forEach( function ( item ) {
					body.append( k + '[]', item );
				} );
			} else {
				body.append( k, v );
			}
		} );
		return window.fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) {
			return r.json().catch( function () {
				return { success: false, data: { message: t( 'error', 'Error' ) } };
			} );
		} );
	}

	function qsa( sel, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) );
	}

	function selectedIds() {
		return qsa( '[data-sabdah-cb]:checked' ).map( function ( cb ) {
			return cb.value;
		} );
	}

	var lastFocus = null;

	function openModal( id ) {
		var m = document.getElementById( id );
		if ( ! m ) {
			return;
		}
		lastFocus = document.activeElement;
		m.hidden = false;
		var f = m.querySelector( 'input, button:not([data-sabdah-close]), select, textarea' ) || m.querySelector( 'button' );
		if ( f ) {
			f.focus();
		}
	}

	function closeModal( m ) {
		if ( ! m ) {
			return;
		}
		m.hidden = true;
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus();
		}
	}

	function setStar( btn, on ) {
		btn.classList.toggle( 'is-on', on );
		btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		btn.title = on ? t( 'starOn', 'Remove star' ) : t( 'starOff', 'Add star' );
		var icon = btn.querySelector( '.dashicons' );
		if ( icon ) {
			icon.className = 'dashicons dashicons-star-' + ( on ? 'filled' : 'empty' );
		}
		var sr = btn.querySelector( '.screen-reader-text' );
		if ( sr ) {
			sr.textContent = btn.title;
		}
		var row = btn.closest( 'tr' );
		if ( row ) {
			row.classList.toggle( 'is-starred', on );
		}
	}

	function openPrint( ids, notes ) {
		if ( ! cfg.printUrl || ! ids.length ) {
			return;
		}
		var url = cfg.printUrl + '&lids=' + encodeURIComponent( ids.join( ',' ) ) + '&notes=' + ( notes ? 1 : 0 );
		window.open( url, 'sabdah_print', 'width=900,height=700,scrollbars=yes' );
	}

	/* ------------------------------------------------------------------ print page */

	if ( document.body && document.body.classList.contains( 'sabdah-print' ) ) {
		document.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-sabdah-window-print]' ) ) {
				window.print();
			}
		} );
		if ( '1' === document.body.getAttribute( 'data-sabdah-autoprint' ) ) {
			window.addEventListener( 'load', function () {
				window.setTimeout( function () {
					window.print();
				}, 300 );
			} );
		}
		return;
	}

	/* ------------------------------------------------------------------ show empty fields */

	var emptyToggle = document.querySelector( '[data-sabdah-show-empty]' );
	var entryBox = document.querySelector( '[data-sabdah-entry-box]' );
	if ( emptyToggle && entryBox ) {
		var stored = false;
		try {
			stored = '1' === window.localStorage.getItem( 'sabdahShowEmpty' );
		} catch ( err ) {}
		emptyToggle.checked = stored;
		entryBox.classList.toggle( 'show-empty', stored );
		emptyToggle.addEventListener( 'change', function () {
			entryBox.classList.toggle( 'show-empty', emptyToggle.checked );
			try {
				window.localStorage.setItem( 'sabdahShowEmpty', emptyToggle.checked ? '1' : '0' );
			} catch ( err ) {}
		} );
	}

	/* ------------------------------------------------------------------ search field type */

	var searchField = document.querySelector( '[data-sabdah-search-field]' );
	var searchValue = document.querySelector( '[data-sabdah-search-value]' );
	if ( searchField && searchValue ) {
		searchField.addEventListener( 'change', function () {
			var date = 'date_created' === searchField.value;
			if ( date && 'date' !== searchValue.type ) {
				searchValue.value = '';
			}
			searchValue.type = date ? 'date' : 'search';
		} );
	}

	/* ------------------------------------------------------------------ auto-submit selects */

	qsa( '[data-sabdah-autosubmit]' ).forEach( function ( s ) {
		s.addEventListener( 'change', function () {
			if ( s.form ) {
				s.form.submit();
			}
		} );
	} );

	/* ------------------------------------------------------------------ clicks */

	document.addEventListener( 'click', function ( e ) {
		var el;

		// Star toggle.
		el = e.target.closest( '[data-sabdah-star]' );
		if ( el ) {
			e.preventDefault();
			var on = ! el.classList.contains( 'is-on' );
			setStar( el, on );
			post( 'sabdah_entry_toggle', { lid: el.getAttribute( 'data-sabdah-star' ), prop: 'is_starred', value: on ? 1 : 0 } ).then( function ( r ) {
				if ( ! r || ! r.success ) {
					setStar( el, ! on );
				}
			} );
			return;
		}

		// Mark read / unread from the row actions without reloading.
		el = e.target.closest( '[data-sabdah-read]' );
		if ( el && cfg.ajaxUrl ) {
			e.preventDefault();
			var row = el.closest( 'tr' );
			var unread = row && row.classList.contains( 'is-unread' );
			post( 'sabdah_entry_toggle', { lid: el.getAttribute( 'data-sabdah-read' ), prop: 'is_read', value: unread ? 1 : 0 } ).then( function ( r ) {
				if ( r && r.success && row ) {
					row.classList.toggle( 'is-unread', ! r.data.value );
					el.textContent = r.data.value ? t( 'markUnread', 'Mark unread' ) : t( 'markRead', 'Mark read' );
				} else {
					window.location.href = el.href;
				}
			} );
			return;
		}

		// Modals.
		el = e.target.closest( '[data-sabdah-open]' );
		if ( el ) {
			e.preventDefault();
			openModal( el.getAttribute( 'data-sabdah-open' ) );
			return;
		}
		el = e.target.closest( '[data-sabdah-close]' );
		if ( el ) {
			e.preventDefault();
			closeModal( el.closest( '.sabdah-modal' ) );
			return;
		}
		if ( e.target.classList && e.target.classList.contains( 'sabdah-modal' ) ) {
			closeModal( e.target );
			return;
		}

		// Column picker: move between lists, move up, save.
		el = e.target.closest( '[data-sabdah-col-move]' );
		if ( el ) {
			var li = el.closest( 'li' );
			var from = li.parentNode;
			var toList = document.querySelector( '[data-sabdah-cols="' + ( 'active' === from.getAttribute( 'data-sabdah-cols' ) ? 'inactive' : 'active' ) + '"]' );
			if ( toList ) {
				toList.appendChild( li );
				el.focus();
			}
			return;
		}
		el = e.target.closest( '[data-sabdah-col-up]' );
		if ( el ) {
			var item = el.closest( 'li' );
			if ( item.previousElementSibling ) {
				item.parentNode.insertBefore( item, item.previousElementSibling );
				el.focus();
			}
			return;
		}
		el = e.target.closest( '[data-sabdah-save-columns]' );
		if ( el ) {
			var cols = qsa( '[data-sabdah-cols="active"] li' ).map( function ( l ) {
				return l.getAttribute( 'data-key' );
			} );
			el.classList.add( 'is-busy' );
			el.textContent = t( 'saving', 'Saving…' );
			post( 'sabdah_entry_columns', { form_id: el.getAttribute( 'data-sabdah-save-columns' ), columns: cols } ).then( function ( r ) {
				if ( r && r.success ) {
					window.location.reload();
				} else {
					el.classList.remove( 'is-busy' );
					window.alert( ( r && r.data && r.data.message ) || t( 'error' ) );
				}
			} );
			return;
		}

		// Resend.
		el = e.target.closest( '[data-sabdah-resend]' );
		if ( el ) {
			e.preventDefault();
			var box = el.closest( '[data-sabdah-resend-box]' ) || document;
			var nids = qsa( '[data-sabdah-notif]:checked', box ).map( function ( c ) {
				return c.value;
			} );
			var result = box.querySelector( '[data-sabdah-resend-result]' );
			var toInput = box.querySelector( '[data-sabdah-resend-to]' );
			var data = { nids: nids, to: toInput ? toInput.value : '' };
			if ( 'single' === el.getAttribute( 'data-sabdah-resend' ) ) {
				data.lids = [ box.getAttribute( 'data-entry' ) ];
			} else {
				var allField = document.querySelector( '[data-sabdah-all]' );
				var form = document.getElementById( 'sabdah-entries-form' );
				data.lids = selectedIds();
				if ( allField && '1' === allField.value && form ) {
					data.all = 1;
					data.form_id = form.querySelector( '[name="form_id"]' ).value;
					[ 'filter', 'field', 'op', 's', 'start', 'end' ].forEach( function ( k ) {
						var inp = form.querySelector( '[name="q_' + k + '"]' );
						data[ 'q_' + k ] = inp ? inp.value : '';
					} );
				}
			}
			if ( ! nids.length ) {
				if ( result ) {
					result.className = 'sabdah-resend__result is-error';
					result.textContent = t( 'noneNotif', 'Please select at least one notification.' );
				}
				return;
			}
			el.classList.add( 'is-busy' );
			if ( result ) {
				result.className = 'sabdah-resend__result';
				result.textContent = t( 'sending', 'Sending…' );
			}
			post( 'sabdah_entry_resend', data ).then( function ( r ) {
				el.classList.remove( 'is-busy' );
				if ( result ) {
					result.className = 'sabdah-resend__result ' + ( r && r.success ? 'is-success' : 'is-error' );
					result.textContent = ( r && r.data && r.data.message ) || t( 'error' );
				}
			} );
			return;
		}

		// Print one entry from the detail screen.
		el = e.target.closest( '[data-sabdah-print]' );
		if ( el ) {
			e.preventDefault();
			var notes = document.querySelector( '[data-sabdah-print-notes]' );
			openPrint( [ el.getAttribute( 'data-sabdah-print' ) ], notes ? notes.checked : false );
			return;
		}

		// Select all matching entries.
		el = e.target.closest( '[data-sabdah-select-all]' );
		if ( el ) {
			var allInput = document.querySelector( '[data-sabdah-all]' );
			allInput.value = '1';
			el.hidden = true;
			var pageText = document.querySelector( '[data-sabdah-select-page-text]' );
			if ( pageText ) {
				pageText.hidden = true;
			}
			var allText = document.querySelector( '[data-sabdah-all-text]' );
			if ( allText ) {
				allText.hidden = false;
			}
			return;
		}
		el = e.target.closest( '[data-sabdah-clear-all]' );
		if ( el ) {
			qsa( '[data-sabdah-cb], [data-sabdah-check-all]' ).forEach( function ( c ) {
				c.checked = false;
			} );
			syncSelectAll();
			return;
		}

		// Export filter rows.
		el = e.target.closest( '[data-sabdah-filter-add]' );
		if ( el ) {
			var r0 = el.closest( '[data-sabdah-filter-row]' );
			var copy = r0.cloneNode( true );
			qsa( 'input', copy ).forEach( function ( i ) {
				i.value = '';
			} );
			qsa( 'select', copy ).forEach( function ( s ) {
				s.selectedIndex = 0;
			} );
			r0.parentNode.insertBefore( copy, r0.nextSibling );
			copy.querySelector( 'select' ).focus();
			return;
		}
		el = e.target.closest( '[data-sabdah-filter-remove]' );
		if ( el ) {
			var rr = el.closest( '[data-sabdah-filter-row]' );
			if ( qsa( '[data-sabdah-filter-row]', rr.parentNode ).length > 1 ) {
				rr.parentNode.removeChild( rr );
			} else {
				qsa( 'input', rr ).forEach( function ( i ) {
					i.value = '';
				} );
				qsa( 'select', rr ).forEach( function ( s ) {
					s.selectedIndex = 0;
				} );
			}
		}
	} );

	/* ------------------------------------------------------------------ Escape closes modals */

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			qsa( '.sabdah-modal:not([hidden])' ).forEach( closeModal );
		}
	} );

	/* ------------------------------------------------------------------ checkboxes */

	function syncSelectAll() {
		var boxes = qsa( '[data-sabdah-cb]' );
		var checked = boxes.filter( function ( b ) {
			return b.checked;
		} );
		var all = boxes.length > 0 && checked.length === boxes.length;
		qsa( '[data-sabdah-check-all]' ).forEach( function ( c ) {
			c.checked = all;
			c.indeterminate = checked.length > 0 && ! all;
		} );
		var notice = document.querySelector( '[data-sabdah-select-all-notice]' );
		var allInput = document.querySelector( '[data-sabdah-all]' );
		if ( notice ) {
			notice.hidden = ! all;
		}
		if ( ! all && allInput ) {
			allInput.value = '0';
			var btn = document.querySelector( '[data-sabdah-select-all]' );
			var pageText = document.querySelector( '[data-sabdah-select-page-text]' );
			var allText = document.querySelector( '[data-sabdah-all-text]' );
			if ( btn ) {
				btn.hidden = false;
			}
			if ( pageText ) {
				pageText.hidden = false;
			}
			if ( allText ) {
				allText.hidden = true;
			}
		}
	}

	document.addEventListener( 'change', function ( e ) {
		var el = e.target;
		if ( el.matches( '[data-sabdah-check-all]' ) ) {
			qsa( '[data-sabdah-cb]' ).forEach( function ( c ) {
				c.checked = el.checked;
			} );
			syncSelectAll();
		} else if ( el.matches( '[data-sabdah-cb]' ) ) {
			syncSelectAll();
		} else if ( el.matches( '[data-sabdah-check-group]' ) ) {
			qsa( '[data-sabdah-group="' + el.getAttribute( 'data-sabdah-check-group' ) + '"]' ).forEach( function ( c ) {
				c.checked = el.checked;
			} );
		} else if ( el.matches( '[data-sabdah-group]' ) ) {
			var group = el.getAttribute( 'data-sabdah-group' );
			var members = qsa( '[data-sabdah-group="' + group + '"]' );
			var master = document.querySelector( '[data-sabdah-check-group="' + group + '"]' );
			if ( master ) {
				var n = members.filter( function ( c ) {
					return c.checked;
				} ).length;
				master.checked = n === members.length;
				master.indeterminate = n > 0 && n < members.length;
			}
		}
	} );

	/* ------------------------------------------------------------------ bulk actions */

	var bulkForm = document.getElementById( 'sabdah-entries-form' );
	if ( bulkForm ) {
		bulkForm.addEventListener( 'submit', function ( e ) {
			var which = e.submitter && e.submitter.getAttribute( 'data-sabdah-apply' ) ? e.submitter.getAttribute( 'data-sabdah-apply' ) : 'top';
			var select = bulkForm.querySelector( '[name="bulk_' + which + '"]' );
			var action = select ? select.value : '';
			if ( ! action ) {
				e.preventDefault();
				return;
			}
			var allInput = bulkForm.querySelector( '[data-sabdah-all]' );
			var everything = allInput && '1' === allInput.value;
			var ids = selectedIds();
			if ( ! ids.length && ! everything ) {
				e.preventDefault();
				window.alert( t( 'noneSelected', 'Please select at least one entry.' ) );
				return;
			}
			if ( 'resend' === action ) {
				e.preventDefault();
				var res = document.querySelector( '#sabdah-resend-modal [data-sabdah-resend-result]' );
				if ( res ) {
					res.textContent = '';
					res.className = 'sabdah-resend__result';
				}
				openModal( 'sabdah-resend-modal' );
				return;
			}
			if ( 'print' === action && ! everything ) {
				e.preventDefault();
				openPrint( ids, false );
				return;
			}
			if ( 'print' === action ) {
				bulkForm.target = '_blank';
				window.setTimeout( function () {
					bulkForm.target = '';
				}, 500 );
				return;
			}
			if ( 'delete' === action && ! window.confirm( t( 'confirmDelete', 'Delete?' ) ) ) {
				e.preventDefault();
			}
		} );
	}

	/* ------------------------------------------------------------------ column drag and drop */

	var dragged = null;
	document.addEventListener( 'dragstart', function ( e ) {
		var li = e.target.closest && e.target.closest( '[data-sabdah-cols] li' );
		if ( ! li ) {
			return;
		}
		dragged = li;
		li.classList.add( 'is-dragging' );
		if ( e.dataTransfer ) {
			e.dataTransfer.effectAllowed = 'move';
			e.dataTransfer.setData( 'text/plain', li.getAttribute( 'data-key' ) );
		}
	} );
	document.addEventListener( 'dragend', function () {
		if ( dragged ) {
			dragged.classList.remove( 'is-dragging' );
		}
		dragged = null;
	} );
	document.addEventListener( 'dragover', function ( e ) {
		if ( ! dragged ) {
			return;
		}
		var list = e.target.closest && e.target.closest( '[data-sabdah-cols]' );
		if ( ! list ) {
			return;
		}
		e.preventDefault();
		var over = e.target.closest( 'li' );
		if ( over && over !== dragged ) {
			var rect = over.getBoundingClientRect();
			var after = e.clientY > rect.top + rect.height / 2;
			list.insertBefore( dragged, after ? over.nextSibling : over );
		} else if ( ! over ) {
			list.appendChild( dragged );
		}
	} );
	document.addEventListener( 'drop', function ( e ) {
		if ( dragged ) {
			e.preventDefault();
		}
	} );
} )();
