/* Lekhana Blogger Pro – editorial calendar (month and week), drag and drop with optimistic updates. */
( function () {
	'use strict';
	var cfg = window.lkbpCal;
	var wrap = document.querySelector( '.lkbp-cal-wrap' );
	if ( ! cfg || ! wrap || ! window.lekhana ) {
		return;
	}
	var __ = ( window.wp && wp.i18n ) ? wp.i18n.__ : function ( s ) {
		return s;
	};
	var sprintf = ( window.wp && wp.i18n ) ? wp.i18n.sprintf : function ( s ) {
		return s;
	};
	var m = window.lekhana;
	cfg.startOfWeek = parseInt( cfg.startOfWeek, 10 ) || 0;
	var grid = wrap.querySelector( '.lkbp-cal-grid' );
	var titleEl = wrap.querySelector( '.lkbp-cal-title' );
	var loading = wrap.querySelector( '.lkbp-cal-loading' );
	var sideList = wrap.querySelector( '.lkbp-side-list' );
	var sideMore = wrap.querySelector( '.lkbp-side-more' );
	var sideCount = wrap.querySelector( '.lkbp-side-count' );
	var sideSearch = wrap.querySelector( '.lkbp-side-search' );
	var MAX_IN_CELL = 4;

	var store = {};
	try {
		store = JSON.parse( localStorage.getItem( 'lkbpCal' ) || '{}' ) || {};
	} catch ( e ) {
		store = {};
	}
	var state = {
		view: store.view || ( window.innerWidth < 700 ? 'week' : 'month' ),
		cursor: parseDate( cfg.today ),
		filters: { type: '', author: '', cat: '', status: '' },
		posts: {},       // id -> item (scheduled)
		side: [],        // unscheduled items
		sidePage: 1,
		expanded: {},    // date -> true
		range: null,
		req: 0,
	};

	function api( path, data, method ) {
		return m.api( cfg.rest + path, data, method );
	}
	function pad( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}
	function ymd( d ) {
		return d.getFullYear() + '-' + pad( d.getMonth() + 1 ) + '-' + pad( d.getDate() );
	}
	function parseDate( s ) {
		var p = String( s ).split( '-' );
		return new Date( +p[ 0 ], +p[ 1 ] - 1, +p[ 2 ] );
	}
	function addDays( d, n ) {
		return new Date( d.getFullYear(), d.getMonth(), d.getDate() + n );
	}
	function weekStart( d ) {
		var diff = ( d.getDay() - cfg.startOfWeek + 7 ) % 7;
		return addDays( d, -diff );
	}
	function save() {
		try {
			localStorage.setItem( 'lkbpCal', JSON.stringify( { view: state.view } ) );
		} catch ( e ) { /* Private mode: fine. */ }
	}
	function qs( o ) {
		return Object.keys( o ).filter( function ( k ) {
			return o[ k ] !== '' && o[ k ] !== null && o[ k ] !== undefined;
		} ).map( function ( k ) {
			return encodeURIComponent( k ) + '=' + encodeURIComponent( o[ k ] );
		} ).join( '&' );
	}

	// ---- Range and title -------------------------------------------------------------------
	function computeRange() {
		var c = state.cursor, start, days;
		if ( state.view === 'week' ) {
			start = weekStart( c );
			days = 7;
			var end = addDays( start, 6 );
			titleEl.textContent = start.getDate() + ' ' + cfg.months[ start.getMonth() ] + ( start.getFullYear() !== end.getFullYear() ? ' ' + start.getFullYear() : '' ) +
				' – ' + end.getDate() + ' ' + cfg.months[ end.getMonth() ] + ' ' + end.getFullYear();
		} else {
			var first = new Date( c.getFullYear(), c.getMonth(), 1 );
			start = weekStart( first );
			var last = new Date( c.getFullYear(), c.getMonth() + 1, 0 );
			days = Math.ceil( ( Math.round( ( last - start ) / 864e5 ) + 1 ) / 7 ) * 7;
			titleEl.textContent = cfg.months[ c.getMonth() ] + ' ' + c.getFullYear();
		}
		state.range = { start: start, days: days, end: addDays( start, days - 1 ) };
	}

	// ---- Loading -----------------------------------------------------------------------------
	function load() {
		computeRange();
		drawGrid();
		var id = ++state.req;
		loading.hidden = false;
		var q = qs( {
			start: ymd( state.range.start ),
			end: ymd( state.range.end ),
			type: state.filters.type,
			author: state.filters.author,
			cat: state.filters.cat,
			status: state.filters.status,
		} );
		api( 'calendar?' + q ).then( function ( res ) {
			if ( id !== state.req ) {
				return;
			}
			state.posts = {};
			( res.posts || [] ).forEach( function ( p ) {
				state.posts[ p.id ] = p;
			} );
			drawAllDays();
		} ).catch( function ( err ) {
			m.toast( err.message, true );
		} ).then( function () {
			if ( id === state.req ) {
				loading.hidden = true;
			}
		} );
	}

	function loadSide( more ) {
		state.sidePage = more ? state.sidePage + 1 : 1;
		var q = qs( {
			search: sideSearch.value.trim(),
			page: state.sidePage,
			type: state.filters.type,
			author: state.filters.author,
			cat: state.filters.cat,
			status: state.filters.status,
		} );
		api( 'calendar/unscheduled?' + q ).then( function ( res ) {
			state.side = more ? state.side.concat( res.posts || [] ) : ( res.posts || [] );
			state.sideTotal = res.total || 0;
			sideMore.hidden = ! res.more;
			drawSide();
		} ).catch( function ( err ) {
			m.toast( err.message, true );
		} );
	}

	// ---- Drawing -----------------------------------------------------------------------------
	function drawGrid() {
		var html = '<div class="lkbp-cal-head" role="row">';
		for ( var i = 0; i < 7; i++ ) {
			html += '<div class="lkbp-cal-dow" role="columnheader">' + m.esc( cfg.weekdays[ ( cfg.startOfWeek + i ) % 7 ] ) + '</div>';
		}
		html += '</div><div class="lkbp-cal-body">';
		var month = state.cursor.getMonth();
		for ( var d = 0; d < state.range.days; d++ ) {
			var day = addDays( state.range.start, d );
			var key = ymd( day );
			if ( d % 7 === 0 ) {
				html += '<div class="lkbp-cal-week" role="row">';
			}
			var cls = 'lkbp-cal-day';
			if ( key === cfg.today ) {
				cls += ' is-today';
			}
			if ( key < cfg.today ) {
				cls += ' is-past';
			}
			if ( state.view === 'month' && day.getMonth() !== month ) {
				cls += ' is-other';
			}
			html += '<div class="' + cls + '" data-date="' + key + '" role="gridcell">' +
				'<div class="lkbp-cal-day__head"><button type="button" class="lkbp-cal-num" data-goto="' + key + '" title="' + m.esc( __( 'Show this week', 'lekhana-blogger-pro' ) ) + '">' +
				( state.view === 'week' ? '<span class="lkbp-cal-num__dow">' + m.esc( cfg.weekdays[ day.getDay() ] ) + '</span> ' : '' ) +
				day.getDate() + ( day.getDate() === 1 && state.view === 'month' ? ' ' + m.esc( cfg.months[ day.getMonth() ].slice( 0, 3 ) ) : '' ) +
				'</button><button type="button" class="lkbp-cal-add" data-add="' + key + '" aria-label="' + m.esc( sprintf( __( 'New draft on %s', 'lekhana-blogger-pro' ), key ) ) + '">+</button></div>' +
				'<div class="lkbp-cal-list"></div><button type="button" class="lkbp-cal-more" hidden></button></div>';
			if ( d % 7 === 6 ) {
				html += '</div>';
			}
		}
		html += '</div>';
		grid.className = 'lkbp-cal-grid is-' + state.view;
		grid.innerHTML = html;
		wrap.querySelectorAll( '[data-view]' ).forEach( function ( b ) {
			b.classList.toggle( 'is-active', b.getAttribute( 'data-view' ) === state.view );
			b.setAttribute( 'aria-pressed', b.getAttribute( 'data-view' ) === state.view ? 'true' : 'false' );
		} );
	}

	function byDay() {
		var out = {};
		Object.keys( state.posts ).forEach( function ( id ) {
			var p = state.posts[ id ];
			if ( p.date ) {
				( out[ p.date ] = out[ p.date ] || [] ).push( p );
			}
		} );
		Object.keys( out ).forEach( function ( k ) {
			out[ k ].sort( function ( a, b ) {
				return a.time < b.time ? -1 : a.time > b.time ? 1 : a.id - b.id;
			} );
		} );
		return out;
	}

	function itemHtml( p, side ) {
		var cls = 'lkbp-cal-item' + ( p.canEdit ? '' : ' is-locked' ) + ( p.pending ? ' is-saving' : '' );
		return '<div class="' + cls + '" data-id="' + p.id + '" tabindex="0" role="button" style="--c:' + m.esc( p.color ) + '" ' +
			'aria-label="' + m.esc( p.title + ', ' + p.label + ( p.date ? ', ' + p.date + ' ' + p.time : '' ) ) + '">' +
			( side ? '' : '<span class="lkbp-cal-item__time">' + m.esc( p.time ) + '</span>' ) +
			'<span class="lkbp-cal-item__title">' + m.esc( p.title ) + '</span>' +
			( state.view === 'week' || side ? '<span class="lkbp-cal-item__meta">' + m.esc( p.label ) + ( p.authorName ? ' · ' + m.esc( p.authorName ) : '' ) + '</span>' : '' ) +
			'</div>';
	}

	function drawDay( key, list ) {
		var cell = grid.querySelector( '.lkbp-cal-day[data-date="' + key + '"]' );
		if ( ! cell ) {
			return;
		}
		list = list || byDay()[ key ] || [];
		var limit = state.view === 'month' && ! state.expanded[ key ] ? MAX_IN_CELL : 1e6;
		var html = '';
		for ( var i = 0; i < list.length && i < limit; i++ ) {
			html += itemHtml( list[ i ] );
		}
		cell.querySelector( '.lkbp-cal-list' ).innerHTML = html;
		var more = cell.querySelector( '.lkbp-cal-more' );
		if ( list.length > limit ) {
			more.hidden = false;
			more.textContent = sprintf( __( '+%d more', 'lekhana-blogger-pro' ), list.length - limit );
		} else if ( state.expanded[ key ] && list.length > MAX_IN_CELL && state.view === 'month' ) {
			more.hidden = false;
			more.textContent = __( 'Show less', 'lekhana-blogger-pro' );
		} else {
			more.hidden = true;
		}
		cell.classList.toggle( 'has-posts', list.length > 0 );
	}

	function drawAllDays() {
		var days = byDay();
		grid.querySelectorAll( '.lkbp-cal-day' ).forEach( function ( cell ) {
			var key = cell.getAttribute( 'data-date' );
			drawDay( key, days[ key ] || [] );
		} );
		drawLegend();
	}

	function drawSide() {
		sideList.innerHTML = state.side.length ? state.side.map( function ( p ) {
			return itemHtml( p, true );
		} ).join( '' ) : '<p class="lekhana-muted lkbp-side-empty">' + m.esc( __( 'No unscheduled drafts.', 'lekhana-blogger-pro' ) ) + '</p>';
		sideCount.textContent = state.sideTotal || state.side.length;
	}

	function drawLegend() {
		var counts = {};
		Object.keys( state.posts ).forEach( function ( id ) {
			var s = state.posts[ id ].status;
			counts[ s ] = ( counts[ s ] || 0 ) + 1;
		} );
		wrap.querySelector( '.lkbp-cal-legend' ).innerHTML = cfg.stages.map( function ( s ) {
			return '<span class="lkbp-legend" style="--c:' + m.esc( s.color ) + '"><i></i>' + m.esc( s.label ) + ' <b>' + ( counts[ s.key ] || 0 ) + '</b></span>';
		} ).join( '' );
	}

	// ---- Changing dates (optimistic) -----------------------------------------------------------
	function find( id ) {
		if ( state.posts[ id ] ) {
			return { item: state.posts[ id ], where: 'cal' };
		}
		for ( var i = 0; i < state.side.length; i++ ) {
			if ( state.side[ i ].id === id ) {
				return { item: state.side[ i ], where: 'side', index: i };
			}
		}
		return null;
	}

	function inRange( date ) {
		return date && date >= ymd( state.range.start ) && date <= ymd( state.range.end );
	}

	function confirmMove( p, date, time ) {
		var when = date + ' ' + ( time || p.time || '09:00' );
		if ( p.status === 'publish' && when > cfg.now ) {
			return window.confirm( __( 'This post is live. Moving it to a future date takes it off your site until that day. Continue?', 'lekhana-blogger-pro' ) );
		}
		if ( p.status === 'future' && when <= cfg.now ) {
			return window.confirm( __( 'This day is in the past, so the post will be published right away. Continue?', 'lekhana-blogger-pro' ) );
		}
		return true;
	}

	// Move a post to a day. Updates the screen first, then the server; puts it back if that fails.
	function moveTo( id, date, time ) {
		var f = find( id );
		if ( ! f ) {
			return Promise.resolve();
		}
		var p = f.item;
		if ( p.date === date && ( ! time || time === p.time ) ) {
			return Promise.resolve();
		}
		if ( ! confirmMove( p, date, time ) ) {
			return Promise.resolve();
		}
		var before = JSON.parse( JSON.stringify( p ) );
		var oldDate = p.date;
		// Optimistic.
		p.date = date;
		p.time = time || p.time || '09:00';
		p.floating = false;
		p.pending = true;
		if ( f.where === 'side' ) {
			state.side.splice( f.index, 1 );
			state.sideTotal = Math.max( 0, ( state.sideTotal || 1 ) - 1 );
			drawSide();
		}
		state.posts[ id ] = p;
		redraw( [ oldDate, date ] );
		return api( 'calendar/move', { id: id, date: date, time: time || '' } ).then( function ( res ) {
			delete p.pending;
			if ( inRange( res.post.date ) ) {
				state.posts[ id ] = res.post;
			} else {
				delete state.posts[ id ];
			}
			redraw( [ date, res.post.date ] );
			drawLegend();
			m.toast( sprintf( __( '“%1$s” moved to %2$s.', 'lekhana-blogger-pro' ), res.post.title, res.post.date + ' ' + res.post.time ) + ( res.post.status !== before.status ? ' ' + res.post.label + '.' : '' ) );
			return res.post;
		} ).catch( function ( err ) {
			// Roll back.
			delete state.posts[ id ];
			if ( f.where === 'side' ) {
				state.side.splice( Math.min( f.index, state.side.length ), 0, before );
				state.sideTotal = ( state.sideTotal || 0 ) + 1;
				drawSide();
			} else {
				state.posts[ id ] = before;
			}
			redraw( [ oldDate, date ] );
			m.toast( err.message || __( 'Could not save. The post is back where it was.', 'lekhana-blogger-pro' ), true );
			throw err;
		} );
	}

	function unschedule( id ) {
		var p = state.posts[ id ];
		if ( ! p ) {
			return Promise.resolve();
		}
		if ( [ 'publish', 'future', 'private' ].indexOf( p.status ) !== -1 ) {
			m.toast( __( 'Published and scheduled posts keep their date. Move them to draft first.', 'lekhana-blogger-pro' ), true );
			return Promise.resolve();
		}
		var before = JSON.parse( JSON.stringify( p ) );
		delete state.posts[ id ];
		p.date = '';
		p.time = '';
		p.floating = true;
		p.pending = true;
		state.side.unshift( p );
		state.sideTotal = ( state.sideTotal || 0 ) + 1;
		redraw( [ before.date ] );
		drawSide();
		return api( 'calendar/unschedule', { id: id } ).then( function ( res ) {
			var i = state.side.indexOf( p );
			if ( i !== -1 ) {
				state.side[ i ] = res.post;
			}
			drawSide();
			drawLegend();
			m.toast( sprintf( __( '“%s” has no date now.', 'lekhana-blogger-pro' ), res.post.title ) );
		} ).catch( function ( err ) {
			var i = state.side.indexOf( p );
			if ( i !== -1 ) {
				state.side.splice( i, 1 );
			}
			state.sideTotal = Math.max( 0, state.sideTotal - 1 );
			state.posts[ id ] = before;
			redraw( [ before.date ] );
			drawSide();
			m.toast( err.message, true );
		} );
	}

	function redraw( dates ) {
		var days = byDay();
		dates.forEach( function ( d ) {
			if ( d ) {
				drawDay( d, days[ d ] || [] );
			}
		} );
	}

	// ---- Drag and drop ---------------------------------------------------------------------------
	window.lkbpDrag( {
		root: wrap,
		items: '.lkbp-cal-item',
		zones: '.lkbp-cal-day, .lkbp-cal-side__drop',
		sortable: false,
		canDrag: function ( item ) {
			return ! item.classList.contains( 'is-locked' ) && ! item.classList.contains( 'is-saving' );
		},
		canDrop: function ( item, zone ) {
			if ( zone.classList.contains( 'lkbp-cal-side__drop' ) ) {
				var f = find( +item.getAttribute( 'data-id' ) );
				return !! ( f && f.where === 'cal' && [ 'publish', 'future', 'private' ].indexOf( f.item.status ) === -1 );
			}
			return true;
		},
		onDrop: function ( d ) {
			var id = +d.item.getAttribute( 'data-id' );
			if ( d.zone.classList.contains( 'lkbp-cal-side__drop' ) ) {
				unschedule( id );
			} else {
				moveTo( id, d.zone.getAttribute( 'data-date' ) ).catch( function () {} );
			}
		},
	} );

	// ---- Clicks ----------------------------------------------------------------------------------
	wrap.addEventListener( 'click', function ( e ) {
		var t = e.target;
		var b = t.closest( '[data-cal]' );
		if ( b ) {
			var dir = b.getAttribute( 'data-cal' );
			if ( dir === 'today' ) {
				state.cursor = parseDate( cfg.today );
			} else {
				var n = dir === 'next' ? 1 : -1;
				state.cursor = state.view === 'week' ? addDays( state.cursor, 7 * n ) : new Date( state.cursor.getFullYear(), state.cursor.getMonth() + n, 1 );
			}
			state.expanded = {};
			load();
			return;
		}
		var v = t.closest( '[data-view]' );
		if ( v ) {
			state.view = v.getAttribute( 'data-view' );
			save();
			load();
			return;
		}
		var g = t.closest( '[data-goto]' );
		if ( g ) {
			state.cursor = parseDate( g.getAttribute( 'data-goto' ) );
			state.view = 'week';
			save();
			load();
			return;
		}
		var add = t.closest( '[data-add]' );
		if ( add ) {
			openNew( add.getAttribute( 'data-add' ) );
			return;
		}
		var more = t.closest( '.lkbp-cal-more' );
		if ( more ) {
			var key = more.closest( '.lkbp-cal-day' ).getAttribute( 'data-date' );
			state.expanded[ key ] = ! state.expanded[ key ];
			drawDay( key );
			return;
		}
		var item = t.closest( '.lkbp-cal-item' );
		if ( item ) {
			openPost( +item.getAttribute( 'data-id' ) );
		}
	} );
	wrap.addEventListener( 'dblclick', function ( e ) {
		var day = e.target.closest( '.lkbp-cal-day' );
		if ( day && ! e.target.closest( '.lkbp-cal-item, button' ) ) {
			openNew( day.getAttribute( 'data-date' ) );
		}
	} );
	wrap.addEventListener( 'keydown', function ( e ) {
		var item = e.target.closest && e.target.closest( '.lkbp-cal-item' );
		if ( item && ( e.key === 'Enter' || e.key === ' ' ) ) {
			e.preventDefault();
			openPost( +item.getAttribute( 'data-id' ) );
		}
	} );

	// Filters.
	wrap.querySelectorAll( '[data-filter]' ).forEach( function ( s ) {
		s.addEventListener( 'change', function () {
			state.filters[ s.getAttribute( 'data-filter' ) ] = s.value;
			load();
			loadSide();
		} );
	} );
	var searchTimer = null;
	sideSearch.addEventListener( 'input', function () {
		clearTimeout( searchTimer );
		searchTimer = setTimeout( function () {
			loadSide();
		}, 300 );
	} );
	sideMore.addEventListener( 'click', function () {
		loadSide( true );
	} );

	// ---- New draft -------------------------------------------------------------------------------
	var newForm = document.querySelector( '#lkbp-cal-new form' );
	var submitter = null;
	function openNew( date ) {
		newForm.reset();
		newForm.elements.date.value = date || cfg.today;
		if ( state.filters.type ) {
			newForm.elements.type.value = state.filters.type;
		}
		m.modal( 'lkbp-cal-new' );
		newForm.elements.title.focus();
	}
	newForm.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( 'button[type=submit]' );
		if ( b ) {
			submitter = b;
		}
	} );
	newForm.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		var f = newForm.elements;
		if ( ! f.title.value.trim() ) {
			f.title.focus();
			return;
		}
		var open = submitter && submitter.value === '1';
		var btns = newForm.querySelectorAll( 'button' );
		btns.forEach( function ( b ) {
			b.disabled = true;
		} );
		api( 'calendar/create', {
			title: f.title.value,
			date: f.date.value,
			time: f.time.value,
			type: f.type.value,
			status: f.status.value,
		} ).then( function ( res ) {
			m.modal( 'lkbp-cal-new', false );
			if ( open && res.post.edit ) {
				window.location.href = res.post.edit;
				return;
			}
			if ( inRange( res.post.date ) ) {
				state.posts[ res.post.id ] = res.post;
				redraw( [ res.post.date ] );
				drawLegend();
			}
			m.toast( sprintf( __( 'Draft “%s” added.', 'lekhana-blogger-pro' ), res.post.title ) );
		} ).catch( function ( err ) {
			m.toast( err.message, true );
		} ).then( function () {
			btns.forEach( function ( b ) {
				b.disabled = false;
			} );
		} );
	} );

	// ---- Post details ----------------------------------------------------------------------------
	var pop = document.getElementById( 'lkbp-cal-post' );
	var popId = 0;
	function openPost( id ) {
		var f = find( id );
		if ( ! f ) {
			return;
		}
		var p = f.item;
		popId = id;
		pop.querySelector( '.lkbp-pop-title' ).textContent = p.title;
		pop.querySelector( '.lkbp-pop-meta' ).innerHTML = '<span class="lekhana-badge" style="background:' + m.esc( p.color ) + '22;color:' + m.esc( p.color ) + '">' + m.esc( p.label ) + '</span> ' +
			m.esc( p.typeName ) + ( p.authorName ? ' · ' + m.esc( p.authorName ) : '' ) + ( p.cats.length ? ' · ' + m.esc( p.cats.join( ', ' ) ) : '' );
		var d = pop.querySelector( '#lkbp-pop-date' ), t = pop.querySelector( '#lkbp-pop-time' );
		d.value = p.date || '';
		t.value = p.time || '09:00';
		d.disabled = t.disabled = ! p.canEdit;
		pop.querySelector( '.lkbp-pop-save' ).hidden = ! p.canEdit;
		pop.querySelector( '.lkbp-pop-unschedule' ).hidden = ! p.canEdit || ! p.date || [ 'publish', 'future', 'private' ].indexOf( p.status ) !== -1;
		var edit = pop.querySelector( '.lkbp-pop-edit' );
		edit.href = p.edit || '#';
		edit.hidden = ! p.canEdit || ! p.edit;
		var view = pop.querySelector( '.lkbp-pop-view' );
		view.href = p.view || '#';
		view.textContent = p.status === 'publish' ? __( 'View', 'lekhana-blogger-pro' ) : __( 'Preview', 'lekhana-blogger-pro' );
		pop.querySelector( '.lkbp-pop-note' ).textContent = p.status === 'publish' ? __( 'Live on your site. A future date takes it off the site until then.', 'lekhana-blogger-pro' ) :
			p.status === 'future' ? __( 'Scheduled: it goes live at this time.', 'lekhana-blogger-pro' ) :
				p.date ? __( 'Planned date. The post stays a draft until you publish it.', 'lekhana-blogger-pro' ) : __( 'No date yet. Pick a day to plan it.', 'lekhana-blogger-pro' );
		m.modal( 'lkbp-cal-post' );
	}
	pop.querySelector( '.lkbp-pop-save' ).addEventListener( 'click', function () {
		var date = pop.querySelector( '#lkbp-pop-date' ).value, time = pop.querySelector( '#lkbp-pop-time' ).value;
		if ( ! date ) {
			return;
		}
		m.modal( 'lkbp-cal-post', false );
		var f = find( popId );
		if ( f && ! inRange( date ) ) {
			// Moving outside the visible range: move, then jump there.
			moveTo( popId, date, time ).then( function () {
				state.cursor = parseDate( date );
				load();
			} ).catch( function () {} );
			return;
		}
		moveTo( popId, date, time ).catch( function () {} );
	} );
	pop.querySelector( '.lkbp-pop-unschedule' ).addEventListener( 'click', function () {
		m.modal( 'lkbp-cal-post', false );
		unschedule( popId );
	} );

	// Start.
	load();
	loadSide();
}() );
