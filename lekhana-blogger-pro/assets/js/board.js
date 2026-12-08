/* Lekhana Blogger Pro – Kanban board: drag cards between status columns, optimistic with rollback. */
( function () {
	'use strict';
	var cfg = window.lkbpBoard;
	var wrap = document.querySelector( '.lkbp-board-wrap' );
	if ( ! cfg || ! wrap || ! window.lekhana ) {
		return;
	}
	var __ = ( window.wp && wp.i18n ) ? wp.i18n.__ : function ( s ) {
		return s;
	};
	var _n = ( window.wp && wp.i18n ) ? wp.i18n._n : function ( one, many, n ) {
		return 1 === n ? one : many;
	};
	var sprintf = ( window.wp && wp.i18n ) ? wp.i18n.sprintf : function ( s ) {
		return s;
	};
	var m = window.lekhana;
	var board = wrap.querySelector( '.lkbp-board' );
	var loading = wrap.querySelector( '.lkbp-board-loading' );
	var LIVE = [ 'publish', 'future', 'private' ];
	var state = {
		filters: { type: '', author: '', cat: '', search: '', mine: '' },
		columns: [],
		cards: {},     // id -> card
		req: 0,
	};

	function api( path, data, method ) {
		return m.api( cfg.rest + path, data, method );
	}
	function qs( o ) {
		return Object.keys( o ).filter( function ( k ) {
			return o[ k ] !== '' && o[ k ] !== null && o[ k ] !== undefined;
		} ).map( function ( k ) {
			return encodeURIComponent( k ) + '=' + encodeURIComponent( o[ k ] );
		} ).join( '&' );
	}
	function stage( key ) {
		for ( var i = 0; i < cfg.stages.length; i++ ) {
			if ( cfg.stages[ i ].key === key ) {
				return cfg.stages[ i ];
			}
		}
		return { key: key, label: key, color: '#98a2b3' };
	}
	function colOf( status ) {
		return status === 'future' ? 'publish' : status;
	}

	// ---- Loading and drawing --------------------------------------------------------------------
	function load() {
		var id = ++state.req;
		loading.hidden = false;
		api( 'board?' + qs( state.filters ) ).then( function ( res ) {
			if ( id !== state.req ) {
				return;
			}
			state.columns = res.columns || [];
			state.cards = {};
			state.columns.forEach( function ( c ) {
				c.cards.forEach( function ( card ) {
					state.cards[ card.id ] = card;
				} );
			} );
			draw();
		} ).catch( function ( err ) {
			m.toast( err.message, true );
		} ).then( function () {
			if ( id === state.req ) {
				loading.hidden = true;
			}
		} );
	}

	function draw() {
		if ( ! state.columns.length ) {
			board.innerHTML = '<div class="lekhana-empty">' + m.esc( __( 'No columns to show. Use “Columns” to choose some.', 'lekhana-blogger-pro' ) ) + '</div>';
			return;
		}
		board.innerHTML = state.columns.map( function ( c ) {
			return '<section class="lkbp-col" data-key="' + m.esc( c.key ) + '" style="--c:' + m.esc( c.color ) + '" role="listitem" aria-label="' + m.esc( c.label ) + '">' +
				'<header class="lkbp-col__head"><span class="lkbp-dot"></span><h2>' + m.esc( c.label ) + '</h2><span class="lkbp-col__count"></span>' +
				( c.key !== 'publish' ? '<button type="button" class="lkbp-col__add" data-add="' + m.esc( c.key ) + '" aria-label="' + m.esc( sprintf( __( 'Add a post to %s', 'lekhana-blogger-pro' ), c.label ) ) + '">+</button>' : '' ) +
				'</header>' +
				'<form class="lkbp-col__new" hidden><input type="text" placeholder="' + m.esc( __( 'Title, then Enter', 'lekhana-blogger-pro' ) ) + '" aria-label="' + m.esc( __( 'New post title', 'lekhana-blogger-pro' ) ) + '" /></form>' +
				'<div class="lkbp-col__list">' + c.cards.map( cardHtml ).join( '' ) + '</div>' +
				'<button type="button" class="button lkbp-col__more"' + ( c.more ? '' : ' hidden' ) + '>' + m.esc( __( 'Show more', 'lekhana-blogger-pro' ) ) + '</button>' +
				'</section>';
		} ).join( '' );
		state.columns.forEach( updateCount );
	}

	function cardHtml( c ) {
		var cls = 'lkbp-card' + ( c.canEdit ? '' : ' is-locked' ) + ( c.pending ? ' is-saving' : '' );
		var due = '';
		if ( c.due ) {
			var late = c.due < cfg.today && LIVE.indexOf( c.status ) === -1;
			due = '<span class="lkbp-card__due' + ( late ? ' is-late' : '' ) + '" title="' + m.esc( __( 'Due date', 'lekhana-blogger-pro' ) ) + '">⏱ ' + m.esc( c.due ) + '</span>';
		}
		var check = c.checklist && c.checklist.length ? '<span class="lkbp-card__check' + ( c.checkDone === c.checklist.length ? ' is-done' : '' ) + '" title="' + m.esc( __( 'Checklist', 'lekhana-blogger-pro' ) ) + '">☑ ' + c.checkDone + '/' + c.checklist.length + '</span>' : '';
		var notes = c.notes ? '<span class="lkbp-card__notes" title="' + m.esc( __( 'Open notes', 'lekhana-blogger-pro' ) ) + '">💬 ' + c.notes + '</span>' : '';
		var when = c.status === 'future' ? '<span class="lkbp-card__when is-future">' + m.esc( sprintf( __( 'Scheduled %s', 'lekhana-blogger-pro' ), c.date + ' ' + c.time ) ) + '</span>' :
			( c.date ? '<span class="lkbp-card__when">' + m.esc( c.date ) + '</span>' : '' );
		return '<article class="' + cls + '" data-id="' + c.id + '" tabindex="0" style="--c:' + m.esc( c.color ) + '" aria-label="' + m.esc( c.title ) + '">' +
			( c.cats && c.cats.length ? '<div class="lkbp-card__cats">' + c.cats.slice( 0, 2 ).map( function ( n ) {
				return '<span>' + m.esc( n ) + '</span>';
			} ).join( '' ) + '</div>' : '' ) +
			'<h3 class="lkbp-card__title">' + m.esc( c.title ) + '</h3>' +
			'<div class="lkbp-card__foot"><span class="lkbp-avatars">' + ( c.people || [] ).slice( 0, 4 ).map( function ( p ) {
				return '<img src="' + m.esc( p.avatar ) + '" alt="' + m.esc( p.name ) + '" title="' + m.esc( p.name ) + '" loading="lazy" />';
			} ).join( '' ) + '</span>' + when + due + check + notes + '</div>' +
			'</article>';
	}

	function colData( key ) {
		for ( var i = 0; i < state.columns.length; i++ ) {
			if ( state.columns[ i ].key === key ) {
				return state.columns[ i ];
			}
		}
		return null;
	}
	function colEl( key ) {
		return board.querySelector( '.lkbp-col[data-key="' + key + '"]' );
	}

	function updateCount( c ) {
		var el = colEl( c.key );
		if ( ! el ) {
			return;
		}
		var n = el.querySelector( '.lkbp-col__count' );
		n.textContent = c.wip ? c.total + ' / ' + c.wip : c.total;
		var over = c.wip && c.total > c.wip;
		el.classList.toggle( 'is-over', !! over );
		n.title = over ? __( 'More posts than the limit for this column', 'lekhana-blogger-pro' ) : '';
	}

	function replaceCard( card ) {
		state.cards[ card.id ] = card;
		var el = board.querySelector( '.lkbp-card[data-id="' + card.id + '"]' );
		if ( el ) {
			var tmp = document.createElement( 'div' );
			tmp.innerHTML = cardHtml( card );
			el.replaceWith( tmp.firstChild );
		}
	}

	// ---- Moving (optimistic) --------------------------------------------------------------------
	function neighbours( el ) {
		var prev = el.previousElementSibling, next = el.nextElementSibling;
		while ( prev && ! prev.classList.contains( 'lkbp-card' ) ) {
			prev = prev.previousElementSibling;
		}
		while ( next && ! next.classList.contains( 'lkbp-card' ) ) {
			next = next.nextElementSibling;
		}
		return { after: prev ? +prev.getAttribute( 'data-id' ) : 0, before: next ? +next.getAttribute( 'data-id' ) : 0 };
	}

	function confirmMove( card, to ) {
		var live = LIVE.indexOf( card.status ) !== -1;
		if ( to === 'publish' && ! live ) {
			return window.confirm( card.date && card.date + ' ' + card.time > cfg.now ?
				sprintf( __( 'Schedule “%1$s” for %2$s?', 'lekhana-blogger-pro' ), card.title, card.date + ' ' + card.time ) :
				sprintf( __( 'Publish “%s” on your site now?', 'lekhana-blogger-pro' ), card.title ) );
		}
		if ( live && to !== 'publish' ) {
			return window.confirm( sprintf( __( '“%s” is live. Moving it takes it off your site. Continue?', 'lekhana-blogger-pro' ), card.title ) );
		}
		return true;
	}

	function move( el, from, fromNext, toKey ) {
		var id = +el.getAttribute( 'data-id' );
		var card = state.cards[ id ];
		var fromKey = colOf( card.status );
		var fromCol = colData( fromKey ), toCol = colData( toKey );
		var changed = fromKey !== toKey;
		if ( changed && ! confirmMove( card, toKey ) ) {
			from.insertBefore( el, fromNext && fromNext.parentNode === from ? fromNext : null );
			return;
		}
		var before = JSON.parse( JSON.stringify( card ) );
		var n = neighbours( el );
		if ( changed ) {
			fromCol.total--;
			toCol.total++;
			updateCount( fromCol );
			updateCount( toCol );
			card.status = toKey;
			card.color = stage( toKey ).color;
			card.label = stage( toKey ).label;
		}
		el.classList.add( 'is-saving' );
		el.style.setProperty( '--c', card.color );
		api( 'board/move', { id: id, status: toKey, before: n.before, after: n.after } ).then( function ( res ) {
			replaceCard( res.card );
			if ( changed ) {
				m.toast( sprintf( __( '“%1$s” is now %2$s.', 'lekhana-blogger-pro' ), res.card.title, res.card.label ) );
			}
		} ).catch( function ( err ) {
			// Roll back: card, counts and position.
			state.cards[ id ] = before;
			if ( changed ) {
				fromCol.total++;
				toCol.total--;
				updateCount( fromCol );
				updateCount( toCol );
			}
			from.insertBefore( el, fromNext && fromNext.parentNode === from ? fromNext : null );
			replaceCard( before );
			m.toast( err.message || __( 'Could not save. The card is back where it was.', 'lekhana-blogger-pro' ), true );
		} );
	}

	window.lkbpDrag( {
		root: board,
		items: '.lkbp-card',
		zones: '.lkbp-col',
		list: function ( zone ) {
			return zone.querySelector( '.lkbp-col__list' );
		},
		sortable: true,
		canDrag: function ( item ) {
			return ! item.classList.contains( 'is-locked' ) && ! item.classList.contains( 'is-saving' );
		},
		scrollers: function () {
			return [ board ];
		},
		onDrop: function ( d ) {
			var list = d.zone.querySelector( '.lkbp-col__list' );
			var sameSpot = d.item.parentNode === list && ( d.before === d.item.nextElementSibling || d.before === d.item );
			if ( sameSpot ) {
				return;
			}
			list.insertBefore( d.item, d.before );
			move( d.item, d.from, d.fromNext, d.zone.getAttribute( 'data-key' ) );
		},
	} );

	// ---- Clicks ---------------------------------------------------------------------------------
	board.addEventListener( 'click', function ( e ) {
		var more = e.target.closest( '.lkbp-col__more' );
		if ( more ) {
			loadMore( more.closest( '.lkbp-col' ).getAttribute( 'data-key' ), more );
			return;
		}
		var add = e.target.closest( '[data-add]' );
		if ( add ) {
			var f = add.closest( '.lkbp-col' ).querySelector( '.lkbp-col__new' );
			f.hidden = ! f.hidden;
			if ( ! f.hidden ) {
				f.querySelector( 'input' ).focus();
			}
			return;
		}
		var card = e.target.closest( '.lkbp-card' );
		if ( card ) {
			openCard( +card.getAttribute( 'data-id' ) );
		}
	} );
	board.addEventListener( 'keydown', function ( e ) {
		var card = e.target.classList && e.target.classList.contains( 'lkbp-card' ) ? e.target : null;
		if ( card && ( e.key === 'Enter' || e.key === ' ' ) ) {
			e.preventDefault();
			openCard( +card.getAttribute( 'data-id' ) );
		}
		if ( e.target.closest( '.lkbp-col__new' ) && e.key === 'Escape' ) {
			e.target.closest( '.lkbp-col__new' ).hidden = true;
		}
	} );
	board.addEventListener( 'submit', function ( e ) {
		var f = e.target.closest( '.lkbp-col__new' );
		if ( ! f ) {
			return;
		}
		e.preventDefault();
		var input = f.querySelector( 'input' );
		var title = input.value.trim();
		if ( ! title ) {
			return;
		}
		var key = f.closest( '.lkbp-col' ).getAttribute( 'data-key' );
		input.disabled = true;
		api( 'calendar/create', { title: title, status: key, type: state.filters.type } ).then( function ( res ) {
			return api( 'board/move', { id: res.post.id, status: key, before: firstId( key ), after: 0 } );
		} ).then( function ( res ) {
			state.cards[ res.card.id ] = res.card;
			var col = colData( key );
			col.total++;
			updateCount( col );
			var list = colEl( key ).querySelector( '.lkbp-col__list' );
			list.insertAdjacentHTML( 'afterbegin', cardHtml( res.card ) );
			input.value = '';
			m.toast( sprintf( __( '“%s” added.', 'lekhana-blogger-pro' ), res.card.title ) );
		} ).catch( function ( err ) {
			m.toast( err.message, true );
		} ).then( function () {
			input.disabled = false;
			input.focus();
		} );
	} );
	function firstId( key ) {
		var c = colEl( key ).querySelector( '.lkbp-card' );
		return c ? +c.getAttribute( 'data-id' ) : 0;
	}

	function loadMore( key, btn ) {
		var list = colEl( key ).querySelector( '.lkbp-col__list' );
		btn.disabled = true;
		var f = {};
		Object.keys( state.filters ).forEach( function ( k ) {
			f[ k ] = state.filters[ k ];
		} );
		f.key = key;
		f.offset = list.querySelectorAll( '.lkbp-card' ).length;
		api( 'board/column?' + qs( f ) ).then( function ( res ) {
			res.cards.forEach( function ( c ) {
				if ( ! state.cards[ c.id ] ) {
					state.cards[ c.id ] = c;
					list.insertAdjacentHTML( 'beforeend', cardHtml( c ) );
				}
			} );
			btn.hidden = ! res.more;
		} ).catch( function ( err ) {
			m.toast( err.message, true );
		} ).then( function () {
			btn.disabled = false;
		} );
	}

	// Filters.
	var t = null;
	wrap.querySelectorAll( '[data-filter]' ).forEach( function ( el ) {
		el.addEventListener( el.type === 'search' ? 'input' : 'change', function () {
			state.filters[ el.getAttribute( 'data-filter' ) ] = el.type === 'checkbox' ? ( el.checked ? '1' : '' ) : el.value;
			clearTimeout( t );
			t = setTimeout( load, el.type === 'search' ? 300 : 0 );
		} );
	} );

	// ---- Card details ---------------------------------------------------------------------------
	var modal = document.getElementById( 'lkbp-card-modal' );
	var current = null;
	function openCard( id ) {
		var c = state.cards[ id ];
		if ( ! c ) {
			return;
		}
		current = JSON.parse( JSON.stringify( c ) );
		modal.querySelector( '.lkbp-cm-title' ).textContent = c.title;
		modal.querySelector( '.lkbp-cm-meta' ).innerHTML = '<span class="lekhana-badge" style="background:' + m.esc( c.color ) + '22;color:' + m.esc( c.color ) + '">' + m.esc( c.label ) + '</span> ' +
			m.esc( c.typeName ) + ' · ' + ( c.people || [] ).map( function ( p ) {
				return m.esc( p.name );
			} ).join( ', ' ) + ( c.cats.length ? ' · ' + m.esc( c.cats.join( ', ' ) ) : '' ) + ' · ' + m.esc( sprintf( __( 'Changed %s', 'lekhana-blogger-pro' ), c.modified ) );
		var sel = modal.querySelector( '#lkbp-cm-status' );
		sel.innerHTML = cfg.stages.filter( function ( s ) {
			return s.key !== 'future' && s.key !== 'private';
		} ).map( function ( s ) {
			return '<option value="' + m.esc( s.key ) + '">' + m.esc( s.label ) + '</option>';
		} ).join( '' );
		sel.value = colOf( c.status );
		sel.disabled = ! c.canEdit;
		modal.querySelector( '#lkbp-cm-due' ).value = c.due || '';
		modal.querySelector( '#lkbp-cm-due' ).disabled = ! c.canEdit;
		modal.querySelector( '.lkbp-check-add' ).hidden = ! c.canEdit;
		modal.querySelector( '.lkbp-cm-save' ).hidden = ! c.canEdit;
		var edit = modal.querySelector( '.lkbp-cm-edit' );
		edit.href = c.edit || '#';
		edit.hidden = ! c.canEdit;
		var view = modal.querySelector( '.lkbp-cm-view' );
		view.href = c.view || '#';
		view.textContent = c.status === 'publish' ? __( 'View', 'lekhana-blogger-pro' ) : __( 'Preview', 'lekhana-blogger-pro' );
		drawChecklist();
		var mount = modal.querySelector( '.lkbp-notes-mount' );
		if ( mount && window.lkbpNotes ) {
			window.lkbpNotes.mount( mount, id, function ( count ) {
				var card = state.cards[ id ];
				if ( card && card.notes !== count ) {
					card.notes = count;
					replaceCard( card );
				}
			} );
		}
		m.modal( 'lkbp-card-modal' );
	}
	function drawChecklist() {
		var ul = modal.querySelector( '.lkbp-checklist' );
		var done = 0;
		ul.innerHTML = current.checklist.map( function ( row, i ) {
			done += row.d ? 1 : 0;
			return '<li><label><input type="checkbox" data-i="' + i + '"' + ( row.d ? ' checked' : '' ) + ( current.canEdit ? '' : ' disabled' ) + ' /> <span>' + m.esc( row.t ) + '</span></label>' +
				( current.canEdit ? '<button type="button" class="lkbp-check-del" data-i="' + i + '" aria-label="' + m.esc( __( 'Remove', 'lekhana-blogger-pro' ) ) + '">&times;</button>' : '' ) + '</li>';
		} ).join( '' ) || '<li class="lekhana-muted">' + m.esc( __( 'Nothing on the checklist yet.', 'lekhana-blogger-pro' ) ) + '</li>';
		modal.querySelector( '.lkbp-cm-progress' ).textContent = current.checklist.length ? done + '/' + current.checklist.length : '';
	}
	modal.addEventListener( 'change', function ( e ) {
		if ( e.target.matches( '.lkbp-checklist input[type=checkbox]' ) ) {
			current.checklist[ +e.target.getAttribute( 'data-i' ) ].d = e.target.checked ? 1 : 0;
			drawChecklist();
		}
	} );
	modal.addEventListener( 'click', function ( e ) {
		var del = e.target.closest( '.lkbp-check-del' );
		if ( del ) {
			current.checklist.splice( +del.getAttribute( 'data-i' ), 1 );
			drawChecklist();
		}
	} );
	modal.querySelector( '.lkbp-check-add' ).addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		var input = modal.querySelector( '#lkbp-cm-check' );
		if ( input.value.trim() ) {
			current.checklist.push( { t: input.value.trim(), d: 0 } );
			input.value = '';
			drawChecklist();
		}
	} );
	modal.querySelector( '.lkbp-cm-save' ).addEventListener( 'click', function () {
		var c = state.cards[ current.id ];
		var status = modal.querySelector( '#lkbp-cm-status' ).value;
		var fromKey = colOf( c.status );
		if ( status !== fromKey && ! confirmMove( c, status ) ) {
			return;
		}
		var btn = this;
		btn.disabled = true;
		api( 'board/card', {
			id: current.id,
			due: modal.querySelector( '#lkbp-cm-due' ).value,
			checklist: current.checklist,
			status: status,
		} ).then( function ( res ) {
			m.modal( 'lkbp-card-modal', false );
			var toKey = colOf( res.card.status );
			if ( toKey !== fromKey ) {
				var el = board.querySelector( '.lkbp-card[data-id="' + res.card.id + '"]' );
				var fc = colData( fromKey ), tc = colData( toKey );
				if ( fc ) {
					fc.total--;
					updateCount( fc );
				}
				if ( tc ) {
					tc.total++;
					updateCount( tc );
					colEl( toKey ).querySelector( '.lkbp-col__list' ).insertBefore( el, colEl( toKey ).querySelector( '.lkbp-card' ) );
				} else if ( el ) {
					el.remove();
				}
			}
			replaceCard( res.card );
			m.toast( __( 'Saved.', 'lekhana-blogger-pro' ) );
		} ).catch( function ( err ) {
			m.toast( err.message, true );
		} ).then( function () {
			btn.disabled = false;
		} );
	} );

	// ---- Columns (who can manage) ---------------------------------------------------------------
	var colModal = document.getElementById( 'lkbp-columns-modal' );
	if ( colModal ) {
		wrap.querySelector( '[data-board="columns"]' ).addEventListener( 'click', function () {
			var shown = cfg.board.columns;
			colModal.querySelector( 'tbody' ).innerHTML = cfg.stages.filter( function ( s ) {
				return s.key !== 'future';
			} ).map( function ( s ) {
				return '<tr><td><span class="lkbp-dot" style="--c:' + m.esc( s.color ) + '"></span> ' + m.esc( s.label ) + ( s.key === 'publish' ? ' <span class="lekhana-muted">(' + m.esc( __( 'with scheduled posts', 'lekhana-blogger-pro' ) ) + ')</span>' : '' ) + '</td>' +
					'<td><input type="checkbox" name="col" value="' + m.esc( s.key ) + '"' + ( shown.indexOf( s.key ) !== -1 ? ' checked' : '' ) + ' aria-label="' + m.esc( s.label ) + '" /></td>' +
					'<td><input type="number" min="0" max="999" class="small-text" name="wip-' + m.esc( s.key ) + '" value="' + ( cfg.board.wip[ s.key ] || 0 ) + '" aria-label="' + m.esc( __( 'Limit', 'lekhana-blogger-pro' ) ) + '" /></td></tr>';
			} ).join( '' );
			m.modal( 'lkbp-columns-modal' );
		} );
		colModal.querySelector( 'form' ).addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var cols = [], wip = {};
			colModal.querySelectorAll( 'input[name=col]' ).forEach( function ( c ) {
				if ( c.checked ) {
					cols.push( c.value );
				}
				var w = colModal.querySelector( 'input[name="wip-' + c.value + '"]' );
				if ( w && +w.value > 0 ) {
					wip[ c.value ] = +w.value;
				}
			} );
			api( 'board/settings', { columns: cols, wip: wip } ).then( function ( res ) {
				cfg.board = res.board;
				m.modal( 'lkbp-columns-modal', false );
				load();
			} ).catch( function ( err ) {
				m.toast( err.message, true );
			} );
		} );
	}

	// ---- Statuses editor ------------------------------------------------------------------------
	var stModal = document.getElementById( 'lkbp-stages-modal' );
	if ( stModal ) {
		var stList = stModal.querySelector( '.lkbp-stage-list' );
		var original = [];
		var rowHtml = function ( s ) {
			return '<li class="lkbp-stage-row' + ( s.core ? ' is-core' : '' ) + '" data-key="' + m.esc( s.key || '' ) + '">' +
				'<span class="lkbp-grip" aria-hidden="true">⠿</span>' +
				'<input type="color" value="' + m.esc( s.color ) + '" aria-label="' + m.esc( __( 'Color', 'lekhana-blogger-pro' ) ) + '" />' +
				'<input type="text" value="' + m.esc( s.label ) + '"' + ( s.core ? ' readonly' : '' ) + ' aria-label="' + m.esc( __( 'Name', 'lekhana-blogger-pro' ) ) + '" maxlength="40" />' +
				'<span class="lkbp-stage-count">' + ( s.key ? m.esc( sprintf( _n( '%d post', '%d posts', s.count || 0, 'lekhana-blogger-pro' ), s.count || 0 ) ) : '' ) + '</span>' +
				( s.core ? '<span style="width:28px"></span>' : '<button type="button" class="button-link lkbp-stage-del" aria-label="' + m.esc( __( 'Delete', 'lekhana-blogger-pro' ) ) + '">&times;</button>' ) +
				'<button type="button" class="button-link lkbp-stage-up" aria-label="' + m.esc( __( 'Move up', 'lekhana-blogger-pro' ) ) + '">↑</button>' +
				'</li>';
		};
		var openStages = function () {
			api( 'statuses' ).then( function ( res ) {
				original = res.stages;
				stList.innerHTML = res.stages.map( rowHtml ).join( '' );
				refreshMoveTo();
				m.modal( 'lkbp-stages-modal' );
			} ).catch( function ( err ) {
				m.toast( err.message, true );
			} );
		};
		var refreshMoveTo = function () {
			var keys = [];
			stList.querySelectorAll( '.lkbp-stage-row' ).forEach( function ( r ) {
				keys.push( r.getAttribute( 'data-key' ) );
			} );
			var removed = original.filter( function ( s ) {
				return ! s.core && keys.indexOf( s.key ) === -1;
			} );
			var box = stModal.querySelector( '.lkbp-stage-moveto' );
			box.hidden = ! removed.length;
			var sel = stModal.querySelector( '#lkbp-stage-moveto' );
			sel.innerHTML = original.filter( function ( s ) {
				return keys.indexOf( s.key ) !== -1 && LIVE.indexOf( s.key ) === -1;
			} ).map( function ( s ) {
				return '<option value="' + m.esc( s.key ) + '"' + ( s.key === 'draft' ? ' selected' : '' ) + '>' + m.esc( s.label ) + '</option>';
			} ).join( '' );
		};
		wrap.querySelector( '[data-board="stages"]' ).addEventListener( 'click', openStages );
		stModal.querySelector( '.lkbp-stage-add' ).addEventListener( 'click', function () {
			stList.insertAdjacentHTML( 'beforeend', rowHtml( { key: '', label: '', color: '#6366f1', core: false } ) );
			stList.lastElementChild.querySelector( 'input[type=text]' ).focus();
		} );
		stList.addEventListener( 'click', function ( e ) {
			var row = e.target.closest( '.lkbp-stage-row' );
			if ( e.target.closest( '.lkbp-stage-del' ) ) {
				row.remove();
				refreshMoveTo();
			} else if ( e.target.closest( '.lkbp-stage-up' ) && row.previousElementSibling ) {
				row.parentNode.insertBefore( row, row.previousElementSibling );
			}
		} );
		window.lkbpDrag( {
			root: stList,
			items: '.lkbp-stage-row',
			handle: '.lkbp-grip',
			zones: '.lkbp-stage-list',
			sortable: true,
			onDrop: function ( d ) {
				d.zone.insertBefore( d.item, d.before );
			},
		} );
		stModal.querySelector( 'form' ).addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var stages = [];
			stList.querySelectorAll( '.lkbp-stage-row' ).forEach( function ( r ) {
				stages.push( {
					key: r.getAttribute( 'data-key' ),
					label: r.querySelector( 'input[type=text]' ).value,
					color: r.querySelector( 'input[type=color]' ).value,
				} );
			} );
			api( 'statuses', { stages: stages, move_to: stModal.querySelector( '#lkbp-stage-moveto' ).value } ).then( function ( res ) {
				m.toast( res.moved ? sprintf( __( 'Statuses saved. %d posts moved.', 'lekhana-blogger-pro' ), res.moved ) : __( 'Statuses saved.', 'lekhana-blogger-pro' ) );
				// Reload so every list uses the new statuses.
				setTimeout( function () {
					window.location.href = window.location.href.replace( /[?&]stages=1/, '' );
				}, 600 );
			} ).catch( function ( err ) {
				m.toast( err.message, true );
			} );
		} );
		if ( String( cfg.openStages ) === '1' ) {
			openStages();
		}
	}

	load();
}() );
