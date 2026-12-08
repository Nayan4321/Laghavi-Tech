/* Lekhana Discussion Pro – comments dashboard: selection, batched bulk actions, quick reply, details panel, shortcuts. */
( function () {
	'use strict';
	var cfg = window.lkdpMod || {};
	var t = cfg.i18n || {};
	var m = window.lekhana || {};
	var wrap = document.querySelector( '.moderation-wrap' );
	var tbody = document.getElementById( 'moderation-rows' );
	if ( ! wrap ) {
		return;
	}

	function api( path, data, method ) {
		return m.api( cfg.rest + path, data, method );
	}
	function fmt( s ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return String( s ).replace( /%(\d\$)?d|%(\d\$)?s/g, function ( all, a, b ) {
			var n = a || b;
			var idx = n ? parseInt( n, 10 ) - 1 : i++;
			return args[ idx ];
		} );
	}
	function params() {
		var p = new URLSearchParams( window.location.search );
		p.delete( 'page' );
		p.delete( 'open' );
		p.delete( 'lekhana_msg' );
		return p;
	}
	function view() {
		return params().get( 'view' ) || 'pending';
	}
	function htmlToRow( html ) {
		var tb = document.createElement( 'tbody' );
		tb.innerHTML = html;
		return tb.firstElementChild;
	}

	/* ------------------------------------------------------------- More filters */
	var more = document.querySelector( '.moderation-more' );
	if ( more ) {
		more.addEventListener( 'click', function () {
			var box = document.getElementById( 'moderation-morefilters' );
			var open = box.hidden;
			box.hidden = ! open;
			more.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		var o = e.target.closest( '[data-moderation-open]' );
		if ( o ) {
			m.modal( o.getAttribute( 'data-moderation-open' ) );
		}
	} );

	if ( ! tbody ) {
		return;
	}

	/* ------------------------------------------------------------- Selection */
	var checkAll = document.getElementById( 'moderation-check-all' );
	var selCount = document.getElementById( 'moderation-selcount' );
	var matchBtn = document.getElementById( 'moderation-select-matching' );
	var matching = null; // Array of all matching IDs when "select all matching" is on.

	function checks() {
		return Array.prototype.slice.call( tbody.querySelectorAll( '.moderation-check' ) );
	}
	function selected() {
		if ( matching ) {
			return matching.slice();
		}
		return checks().filter( function ( c ) {
			return c.checked;
		} ).map( function ( c ) {
			return parseInt( c.value, 10 );
		} );
	}
	function updateSel() {
		var all = checks();
		var n = all.filter( function ( c ) {
			return c.checked;
		} ).length;
		all.forEach( function ( c ) {
			c.closest( 'tr' ).classList.toggle( 'is-selected', c.checked );
		} );
		checkAll.checked = all.length > 0 && n === all.length;
		checkAll.indeterminate = n > 0 && n < all.length;
		var total = parseInt( matchBtn.getAttribute( 'data-total' ), 10 ) || 0;
		selCount.textContent = matching ? fmt( t.selected, matching.length ) : ( n ? fmt( t.selected, n ) : '' );
		matchBtn.hidden = ! ( n === all.length && n > 0 && total > n && ! matching );
		matchBtn.textContent = fmt( t.selectAll, total );
		wrap.classList.toggle( 'has-selection', n > 0 || !! matching );
	}
	checkAll.addEventListener( 'change', function () {
		matching = null;
		checks().forEach( function ( c ) {
			c.checked = checkAll.checked;
		} );
		updateSel();
	} );
	tbody.addEventListener( 'change', function ( e ) {
		if ( e.target.classList.contains( 'moderation-check' ) ) {
			matching = null;
			updateSel();
		}
	} );
	matchBtn.addEventListener( 'click', function () {
		selCount.textContent = t.loadingIds;
		var p = params();
		api( 'comments/ids?' + p.toString() ).then( function ( r ) {
			matching = r.ids || [];
			updateSel();
		} ).catch( function ( err ) {
			m.toast( err.message || t.error, true );
		} );
	} );

	/* ------------------------------------------------------------- Bulk */
	var bulkSel = document.getElementById( 'moderation-bulk-action' );
	bulkSel.addEventListener( 'change', function () {
		var opt = bulkSel.options[ bulkSel.selectedIndex ];
		var type = opt ? opt.getAttribute( 'data-type' ) : '';
		document.querySelectorAll( '.moderation-bulk-value' ).forEach( function ( el ) {
			el.hidden = el.getAttribute( 'data-for' ) !== type;
		} );
	} );
	function bulkValue( type ) {
		var el = document.querySelector( '.moderation-bulk-value[data-for="' + type + '"]' );
		return el ? el.value : '';
	}

	var stopFlag = false;
	document.getElementById( 'moderation-progress-stop' ).addEventListener( 'click', function () {
		stopFlag = true;
	} );

	function runBulk( action, ids, value ) {
		var size = parseInt( cfg.batch, 10 ) || 50;
		var total = ids.length;
		var done = 0;
		var updated = 0;
		var run = Math.random().toString( 36 ).slice( 2 );
		var bar = document.getElementById( 'moderation-progress-bar' );
		var text = document.getElementById( 'moderation-progress-text' );
		var closeBtn = document.getElementById( 'moderation-progress-close' );
		var stopBtn = document.getElementById( 'moderation-progress-stop' );
		stopFlag = false;
		bar.style.width = '0';
		text.textContent = fmt( t.progress, 0, total );
		closeBtn.hidden = true;
		stopBtn.hidden = false;
		m.modal( 'moderation-progress' );
		function next() {
			if ( stopFlag || done >= total ) {
				finish();
				return;
			}
			var chunk = ids.slice( done, done + size );
			var last = done + chunk.length >= total;
			api( 'comments/bulk', { do: action, ids: chunk, value: value, run: run, last: last ? 1 : 0, total: total } ).then( function ( r ) {
				done += chunk.length;
				updated += r.done || 0;
				bar.style.width = Math.round( done / total * 100 ) + '%';
				text.textContent = fmt( t.progress, done, total );
				next();
			} ).catch( function ( err ) {
				text.textContent = err.message || t.error;
				finish( true );
			} );
		}
		function finish( bad ) {
			matching = null;
			refresh().then( function () {
				stopBtn.hidden = true;
				closeBtn.hidden = false;
				if ( ! bad ) {
					text.textContent = fmt( t.finished, updated );
				}
				closeBtn.focus();
			} );
		}
		next();
	}

	document.getElementById( 'moderation-bulk-apply' ).addEventListener( 'click', function () {
		var action = bulkSel.value;
		if ( ! action ) {
			m.toast( t.chooseAction, true );
			return;
		}
		var ids = selected();
		if ( ! ids.length ) {
			m.toast( t.chooseSome, true );
			return;
		}
		var opt = bulkSel.options[ bulkSel.selectedIndex ];
		var type = opt.getAttribute( 'data-type' );
		var value = '';
		if ( 'confirm' === type ) {
			if ( ! window.confirm( fmt( t.confirmDelete, ids.length ) ) ) {
				return;
			}
		} else if ( type ) {
			value = bulkValue( type );
			if ( 'text' === type && ! value.trim() ) {
				m.toast( t.noteEmpty, true );
				return;
			}
		}
		runBulk( action, ids, value );
	} );

	/* ------------------------------------------------------------- Refresh list */
	function setCounts( counts ) {
		if ( ! counts ) {
			return;
		}
		document.querySelectorAll( '#moderation-tabs a[data-view]' ).forEach( function ( a ) {
			var k = a.getAttribute( 'data-view' );
			var span = a.querySelector( '.moderation-count' );
			if ( span && Object.prototype.hasOwnProperty.call( counts, k ) ) {
				span.textContent = Number( counts[ k ] ).toLocaleString();
				span.classList.toggle( 'is-hot', [ 'pending', 'flagged', 'due', 'mine' ].indexOf( k ) > -1 && counts[ k ] > 0 );
			}
		} );
	}
	function refresh() {
		var p = params();
		p.set( 'base', window.location.href );
		return api( 'comments?' + p.toString() ).then( function ( r ) {
			tbody.innerHTML = r.rows;
			document.getElementById( 'moderation-pages' ).innerHTML = r.paging || '';
			document.getElementById( 'moderation-total' ).textContent = r.label;
			matchBtn.setAttribute( 'data-total', r.total );
			setCounts( r.counts );
			cursor = -1;
			updateSel();
		} ).catch( function ( err ) {
			m.toast( err.message || t.error, true );
		} );
	}

	/* ------------------------------------------------------------- Row actions */
	var statusFor = { approve: 'approved', unapprove: 'pending', spam: 'spam', unspam: 'pending', trash: 'trash', untrash: 'pending' };
	function belongs( status ) {
		var v = view();
		var st = params().get( 'status' );
		if ( [ 'pending', 'approved', 'spam', 'trash' ].indexOf( v ) > -1 ) {
			return status === v;
		}
		if ( st ) {
			return status === ( { pending: 'pending', approved: 'approved', spam: 'spam', trash: 'trash' }[ st ] );
		}
		return status === 'pending' || status === 'approved';
	}
	function rowAction( row, act ) {
		var id = parseInt( row.getAttribute( 'data-id' ), 10 );
		if ( 'reply' === act ) {
			openReply( row );
			return;
		}
		if ( 'details' === act ) {
			openDetail( id );
			return;
		}
		if ( 'delete' === act && ! window.confirm( fmt( t.confirmDelete, 1 ) ) ) {
			return;
		}
		row.classList.add( 'is-busy' );
		api( 'comments/bulk', { do: act, ids: [ id ], rows: 1, counts: 1 } ).then( function ( r ) {
			setCounts( r.counts );
			var html = r.rows && r.rows[ id ];
			var nextRow = row.nextElementSibling;
			if ( nextRow && nextRow.classList.contains( 'moderation-replyrow' ) ) {
				nextRow.remove();
			}
			if ( ! html || ! belongs( statusFor[ act ] || row.getAttribute( 'data-status' ) ) ) {
				row.classList.add( 'is-leaving' );
				setTimeout( function () {
					var idx = rows().indexOf( row );
					row.remove();
					if ( ! rows().length ) {
						refresh();
					} else {
						focusRow( Math.min( idx, rows().length - 1 ) );
					}
					updateSel();
				}, 250 );
			} else {
				var fresh = htmlToRow( html );
				row.replaceWith( fresh );
				focusRow( rows().indexOf( fresh ) );
			}
			m.toast( t.updated );
		} ).catch( function ( err ) {
			row.classList.remove( 'is-busy' );
			m.toast( err.message || t.error, true );
		} );
	}
	tbody.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '.moderation-act[data-act]' );
		if ( b ) {
			e.preventDefault();
			rowAction( b.closest( '.moderation-row' ), b.getAttribute( 'data-act' ) );
			return;
		}
		var row = e.target.closest( '.moderation-row' );
		if ( row && ! e.target.closest( 'a, button, input, label' ) ) {
			focusRow( rows().indexOf( row ) );
		}
	} );

	/* ------------------------------------------------------------- Quick reply */
	function openReply( row ) {
		var existing = row.nextElementSibling;
		if ( existing && existing.classList.contains( 'moderation-replyrow' ) ) {
			existing.querySelector( 'textarea' ).focus();
			return;
		}
		tbody.querySelectorAll( '.moderation-replyrow' ).forEach( function ( r ) {
			r.remove();
		} );
		var tpl = document.getElementById( 'moderation-reply-tpl' );
		var frag = tpl.content.cloneNode( true );
		var replyRow = frag.querySelector( 'tr' );
		row.after( replyRow );
		var id = parseInt( row.getAttribute( 'data-id' ), 10 );
		var name = row.querySelector( '.moderation-author__name' );
		replyRow.querySelector( '.moderation-reply__to' ).textContent = name ? '→ ' + name.textContent : '';
		var ta = replyRow.querySelector( 'textarea' );
		var box = replyRow.querySelector( '.moderation-reply' );
		box.setAttribute( 'data-id', id );
		ta.focus();
		document.dispatchEvent( new CustomEvent( 'lkdp:quickreply', { detail: { id: id, box: box, textarea: ta, row: row } } ) );
		replyRow.querySelector( '.moderation-reply__cancel' ).addEventListener( 'click', function () {
			replyRow.remove();
			row.focus();
		} );
		function send() {
			var text = ta.value.trim();
			if ( ! text ) {
				m.toast( t.replyEmpty, true );
				return;
			}
			var btn = replyRow.querySelector( '.moderation-reply__send' );
			btn.disabled = true;
			api( 'comments/' + id + '/reply', { content: text } ).then( function ( r ) {
				replyRow.remove();
				var fresh = htmlToRow( r.row );
				var keep = belongs( fresh.getAttribute( 'data-status' ) );
				if ( keep ) {
					row.replaceWith( fresh );
					if ( r.reply && belongs( 'approved' ) ) {
						fresh.after( htmlToRow( r.reply ) );
					}
					focusRow( rows().indexOf( fresh ) );
				} else {
					row.remove();
				}
				m.toast( t.replied );
				api( 'comments/bulk', { do: 'reviewed', ids: [ id ], counts: 1 } ).then( function ( c ) {
					setCounts( c.counts );
				} ).catch( function () {} );
			} ).catch( function ( err ) {
				btn.disabled = false;
				m.toast( err.message || t.error, true );
			} );
		}
		replyRow.querySelector( '.moderation-reply__send' ).addEventListener( 'click', send );
		ta.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key && ( e.ctrlKey || e.metaKey ) ) {
				e.preventDefault();
				send();
			}
			if ( 'Escape' === e.key ) {
				replyRow.remove();
				row.focus();
			}
		} );
	}

	/* ------------------------------------------------------------- Detail panel */
	var detailBody = document.getElementById( 'moderation-detail-body' );
	var detailId = 0;
	function replaceRow( id, html ) {
		var row = document.getElementById( 'moderation-c' + id );
		if ( row && html ) {
			var fresh = htmlToRow( html );
			if ( row.classList.contains( 'is-focus' ) ) {
				fresh.classList.add( 'is-focus' );
			}
			row.replaceWith( fresh );
		}
	}
	function openDetail( id ) {
		detailId = id;
		detailBody.innerHTML = '<p class="lekhana-muted"><span class="lekhana-spinner"></span> ' + m.esc( t.loading ) + '</p>';
		m.modal( 'moderation-detail' );
		return loadDetail( id );
	}
	function loadDetail( id ) {
		return api( 'comments/' + id ).then( function ( r ) {
			detailBody.innerHTML = r.html;
			replaceRow( id, r.row );
		} ).catch( function ( err ) {
			detailBody.innerHTML = '<p class="lekhana-muted">' + m.esc( err.message || t.error ) + '</p>';
		} );
	}
	function detailBulk( action, value ) {
		return api( 'comments/bulk', { do: action, ids: [ detailId ], value: value, rows: 1, counts: 1, last: 1, total: 1 } ).then( function ( r ) {
			setCounts( r.counts );
			m.toast( t.saved );
			return loadDetail( detailId );
		} ).catch( function ( err ) {
			m.toast( err.message || t.error, true );
		} );
	}
	detailBody.addEventListener( 'change', function ( e ) {
		var f = e.target.getAttribute( 'data-field' );
		if ( 'assign' === f || 'stage' === f ) {
			detailBulk( f, e.target.value );
		}
	} );
	detailBody.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( 'button' );
		if ( ! b ) {
			return;
		}
		var d = b.getAttribute( 'data-detail' );
		if ( 'review-set' === d ) {
			var v = detailBody.querySelector( '[data-field="review"]' ).value;
			if ( v ) {
				detailBulk( 'review', v );
			}
		} else if ( 'review-clear' === d ) {
			detailBulk( 'reviewed', '' );
		} else if ( 'dismiss' === d ) {
			detailBulk( 'dismiss', '' );
		} else if ( 'note-add' === d ) {
			var ta = detailBody.querySelector( '.moderation-note-text' );
			if ( ! ta.value.trim() ) {
				m.toast( t.noteEmpty, true );
				return;
			}
			b.disabled = true;
			api( 'comments/' + detailId + '/notes', { text: ta.value } ).then( function ( r ) {
				detailBody.querySelector( '.moderation-notes' ).innerHTML = r.html;
				ta.value = '';
				b.disabled = false;
				replaceRow( detailId, r.row );
				m.toast( t.saved );
			} ).catch( function ( err ) {
				b.disabled = false;
				m.toast( err.message || t.error, true );
			} );
		} else if ( b.hasAttribute( 'data-note' ) ) {
			api( 'comments/' + detailId + '/notes/' + b.getAttribute( 'data-note' ), null, 'DELETE' ).then( function ( r ) {
				detailBody.querySelector( '.moderation-notes' ).innerHTML = r.html;
				replaceRow( detailId, r.row );
			} ).catch( function ( err ) {
				m.toast( err.message || t.error, true );
			} );
		} else if ( b.hasAttribute( 'data-rule' ) ) {
			api( 'guard/rule', { type: b.getAttribute( 'data-type' ), value: b.getAttribute( 'data-value' ), rule_action: b.getAttribute( 'data-rule' ), note: '#' + detailId } ).then( function () {
				m.toast( t.ruleAdded );
				b.disabled = true;
			} ).catch( function ( err ) {
				m.toast( err.message || t.error, true );
			} );
		} else if ( 'ai' === d ) {
			var out = detailBody.querySelector( '.moderation-detail__ai' );
			out.textContent = t.checking;
			b.disabled = true;
			api( 'guard/ai/' + detailId, {} ).then( function () {
				loadDetail( detailId );
			} ).catch( function ( err ) {
				out.textContent = err.message || t.error;
				b.disabled = false;
			} );
		}
	} );

	/* ------------------------------------------------------------- Keyboard */
	var cursor = -1;
	function rows() {
		return Array.prototype.slice.call( tbody.querySelectorAll( '.moderation-row' ) );
	}
	function focusRow( i ) {
		var list = rows();
		if ( ! list.length ) {
			cursor = -1;
			return;
		}
		cursor = Math.max( 0, Math.min( i, list.length - 1 ) );
		list.forEach( function ( r, n ) {
			r.classList.toggle( 'is-focus', n === cursor );
		} );
		list[ cursor ].focus( { preventScroll: true } );
		list[ cursor ].scrollIntoView( { block: 'nearest' } );
	}
	document.addEventListener( 'keydown', function ( e ) {
		if ( e.ctrlKey || e.metaKey || e.altKey ) {
			return;
		}
		var tag = ( e.target.tagName || '' ).toLowerCase();
		if ( 'input' === tag || 'textarea' === tag || 'select' === tag || e.target.isContentEditable ) {
			return;
		}
		if ( document.querySelector( '.lekhana-modal.is-open' ) ) {
			return;
		}
		var list = rows();
		var row = cursor > -1 ? list[ cursor ] : null;
		var act = function ( a ) {
			if ( ! row ) {
				return;
			}
			var b = row.querySelector( '.moderation-act[data-act="' + a + '"]' );
			if ( b ) {
				rowAction( row, a );
			}
		};
		switch ( e.key ) {
			case 'j':
				focusRow( cursor + 1 );
				break;
			case 'k':
				focusRow( cursor - 1 );
				break;
			case 'a':
				act( 'approve' );
				break;
			case 'u':
				act( 'unapprove' );
				break;
			case 's':
				act( row && 'spam' === row.getAttribute( 'data-status' ) ? 'unspam' : 'spam' );
				break;
			case 't':
				act( 'trash' );
				break;
			case 'r':
				if ( row ) {
					e.preventDefault();
					openReply( row );
				}
				break;
			case 'd':
			case 'Enter':
				if ( row ) {
					e.preventDefault();
					openDetail( parseInt( row.getAttribute( 'data-id' ), 10 ) );
				}
				break;
			case 'x':
				if ( row ) {
					var c = row.querySelector( '.moderation-check' );
					c.checked = ! c.checked;
					matching = null;
					updateSel();
				}
				break;
			case '/':
				e.preventDefault();
				document.querySelector( '.moderation-search' ).focus();
				break;
			case '?':
				m.modal( 'moderation-keys' );
				break;
			default:
				return;
		}
	} );

	/* ------------------------------------------------------------- Start */
	updateSel();
	var openId = parseInt( wrap.getAttribute( 'data-open' ), 10 );
	if ( openId ) {
		openDetail( openId );
	}
}() );
