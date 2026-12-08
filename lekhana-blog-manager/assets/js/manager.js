/* Lekhana Blog Manager – posts manager. Plain JS, no dependencies besides admin.js (window.lekhana) and wp.media for images.
 *
 * Extending (Pro add-ons):
 *  - document.addEventListener( 'lekhana:bulk', function ( e ) { if ( e.detail.action === 'my_action' ) { e.preventDefault(); … e.detail.run( args ); } } );
 *    detail: { action, label, count, ids() → Promise<int[]>, run( args ) → Promise<result> }
 *  - document.addEventListener( 'lekhana:rendered', function ( e ) { e.detail.rows … } ) after each table render.
 *  - window.lekhana.manager: { reload(), ids(), runBulk( action, args, label, ids ), state, config }
 */
( function () {
	'use strict';

	var C = window.lekhanaManager, F = window.lekhanaManagerFirst, m = window.lekhana, A = window.lekhanaAdmin || {};
	var root = document.getElementById( 'lekhana-mgr' );
	if ( ! C || ! F || ! root || ! m ) {
		return;
	}
	var I = C.i18n;

	/* ---------- helpers ---------- */
	function q( sel, ctx ) {
		return ( ctx || document ).querySelector( sel );
	}
	function qa( sel, ctx ) {
		return Array.prototype.slice.call( ( ctx || document ).querySelectorAll( sel ) );
	}
	function el( name, ctx ) {
		return ( ctx || root ).querySelector( '[data-el="' + name + '"]' );
	}
	var esc = m.esc;
	function fmt( s ) {
		var args = Array.prototype.slice.call( arguments, 1 ), i = 0;
		return String( s ).replace( /%(\d+)\$s|%s/g, function ( all, n ) {
			return n ? args[ n - 1 ] : args[ i++ ];
		} );
	}
	function num( n ) {
		return Number( n || 0 ).toLocaleString();
	}
	function debounce( fn, ms ) {
		var t;
		return function () {
			var a = arguments, self = this;
			clearTimeout( t );
			t = setTimeout( function () {
				fn.apply( self, a );
			}, ms );
		};
	}
	function byKey( list ) {
		var o = {};
		( list || [] ).forEach( function ( x ) {
			o[ x.key ] = x;
		} );
		return o;
	}
	var TYPES = byKey( C.types ), TAXES = byKey( C.taxes ), STATUSES = byKey( C.statuses ), LAYOUTS = byKey( C.layouts ), BANDS = byKey( C.bands ), COLS = byKey( C.columns ), EXPIRE = byKey( C.expire );
	var AUTHORS = {};
	C.authors.forEach( function ( a ) {
		AUTHORS[ a.id ] = a.name;
	} );

	/* ---------- state ---------- */
	var DEFAULTS = { type: '', status: '', author: 0, cat: 0, tag: 0, tax: '', term: 0, date_from: '', date_to: '', date_field: 'date', thumb: '', fresh: '', layout: '', meta_key: '', meta_compare: 'exists', meta_value: '', s: '', scope: 'title', expiring: 0, ids: '', orderby: 'date', order: 'desc', paged: 1, per_page: 20 };
	var state = {
		p: Object.assign( {}, DEFAULTS, F.params, { x: Object.assign( {}, F.params.x || {} ) } ),
		rows: F.data.rows,
		total: F.data.total,
		pages: F.data.pages,
		counts: F.data.counts,
		selected: new Map(),
		all: false,
		cols: C.prefs.columns.slice(),
		editing: 0
	};
	var cache = new Map();

	function qs( p, forIds ) {
		var u = new URLSearchParams();
		Object.keys( DEFAULTS ).forEach( function ( k ) {
			var v = p[ k ];
			if ( forIds && ( 'paged' === k || 'per_page' === k ) ) {
				return;
			}
			if ( v !== '' && v !== 0 && v !== null && undefined !== v && String( v ) !== String( DEFAULTS[ k ] ) ) {
				u.set( k, v );
			}
		} );
		if ( ! forIds ) {
			u.set( 'per_page', p.per_page );
		}
		Object.keys( p.x || {} ).forEach( function ( k ) {
			if ( p.x[ k ] !== '' ) {
				u.set( 'x[' + k + ']', p.x[ k ] );
			}
		} );
		return u.toString();
	}

	function syncUrl() {
		var u = new URLSearchParams( qs( state.p ) );
		u.delete( 'per_page' );
		var s = u.toString();
		try {
			history.replaceState( null, '', 'admin.php?page=lekhana-posts' + ( s ? '&' + s : '' ) );
		} catch ( e ) {}
	}

	function get( path ) {
		return fetch( A.rest + path, { credentials: 'same-origin', headers: { 'X-WP-Nonce': A.nonce } } ).then( function ( r ) {
			return r.json().then( function ( b ) {
				if ( ! r.ok ) {
					throw new Error( b && b.message ? b.message : 'HTTP ' + r.status );
				}
				return b;
			} );
		} );
	}

	/* ---------- loading ---------- */
	var seq = 0;
	function load( opts ) {
		opts = opts || {};
		var key = qs( state.p ), my = ++seq;
		syncUrl();
		if ( cache.has( key ) && ! opts.fresh ) {
			apply( cache.get( key ) );
		}
		root.classList.add( 'is-loading' );
		return get( 'manager/posts?' + key ).then( function ( data ) {
			cache.set( key, data );
			if ( cache.size > 24 ) {
				cache.delete( cache.keys().next().value );
			}
			if ( my === seq ) {
				apply( data );
				root.classList.remove( 'is-loading' );
				prefetch();
			}
			return data;
		} ).catch( function ( err ) {
			if ( my === seq ) {
				root.classList.remove( 'is-loading' );
				m.toast( I.loadFailed + ' ' + err.message, true );
			}
		} );
	}
	function apply( data ) {
		state.rows = data.rows;
		state.total = data.total;
		state.pages = data.pages;
		state.counts = data.counts;
		render();
	}
	var prefetch = debounce( function () {
		if ( state.p.paged >= state.pages ) {
			return;
		}
		var next = Object.assign( {}, state.p, { paged: state.p.paged + 1 } ), key = qs( next );
		if ( ! cache.has( key ) ) {
			get( 'manager/posts?' + key ).then( function ( d ) {
				cache.set( key, d );
			} ).catch( function () {} );
		}
	}, 500 );

	function setParam( k, v, keepSel ) {
		if ( k.indexOf( 'x.' ) === 0 ) {
			state.p.x[ k.slice( 2 ) ] = v;
		} else {
			state.p[ k ] = v;
		}
		if ( 'paged' !== k ) {
			state.p.paged = 1;
		}
		if ( ! keepSel ) {
			clearSelection( true );
		}
		load();
	}

	/* ---------- rendering ---------- */
	function visibleCols() {
		return C.columns.filter( function ( c ) {
			return c.fixed || state.cols.indexOf( c.key ) !== -1;
		} );
	}

	function render() {
		renderTabs();
		renderHead();
		renderBody();
		renderFoot();
		renderChips();
		renderBanner();
		renderBulkbar();
		syncControls();
		document.dispatchEvent( new CustomEvent( 'lekhana:rendered', { detail: { rows: state.rows, state: state } } ) );
	}

	function renderTabs() {
		var c = state.counts || {}, cur = state.p.status, html = '';
		function tab( key, label, n ) {
			html += '<button type="button" data-status="' + esc( key ) + '" class="' + ( cur === key ? 'is-active' : '' ) + '" aria-pressed="' + ( cur === key ) + '">' + esc( label ) + ' <span class="lekhana-mgr__tabn">' + num( n ) + '</span></button>';
		}
		tab( '', I.all, c.all );
		C.statuses.forEach( function ( s ) {
			if ( c[ s.key ] || cur === s.key ) {
				tab( s.key, s.label, c[ s.key ] || 0 );
			}
		} );
		if ( c.trash || 'trash' === cur ) {
			tab( 'trash', I.trash, c.trash || 0 );
		}
		el( 'tabs' ).innerHTML = html;
	}

	function renderHead() {
		var html = '<tr><th class="lekhana-mgr__cb"><input type="checkbox" data-el="checkall" aria-label="' + esc( I.allSel ) + '" /></th>';
		visibleCols().forEach( function ( c ) {
			var cls = 'lekhana-mgr__col-' + c.key.replace( /[^a-z0-9_-]/gi, '-' );
			if ( c.sort ) {
				var on = state.p.orderby === c.sort, dir = on ? state.p.order : '';
				html += '<th class="' + cls + ( on ? ' is-sorted' : '' ) + '" aria-sort="' + ( on ? ( 'asc' === dir ? 'ascending' : 'descending' ) : 'none' ) + '"><button type="button" data-sort="' + esc( c.sort ) + '">' + esc( c.label ) + '<span class="lekhana-mgr__arrow" aria-hidden="true">' + ( on ? ( 'asc' === dir ? '▲' : '▼' ) : '↕' ) + '</span></button></th>';
			} else {
				html += '<th class="' + cls + '">' + esc( c.label ) + '</th>';
			}
		} );
		html += '</tr>';
		el( 'thead' ).innerHTML = html;
	}

	function cellTerms( row, tax ) {
		var t = row.terms && row.terms[ tax ];
		if ( ! t || ! t.length ) {
			return '<span class="lekhana-muted">—</span>';
		}
		var param = 'category' === tax ? 'cat' : ( 'post_tag' === tax ? 'tag' : 'term' );
		return t.map( function ( x ) {
			return '<button type="button" class="lekhana-mgr__term" data-filter="' + param + ':' + x.id + ( 'term' === param ? ':' + esc( tax ) : '' ) + '">' + esc( x.name ) + '</button>';
		} ).join( '' );
	}

	function countdown( ts ) {
		var d = ts - Date.now() / 1000;
		if ( d <= 0 ) {
			return I.overdue;
		}
		var days = Math.floor( d / 86400 ), h = Math.floor( ( d % 86400 ) / 3600 ), min = Math.max( 1, Math.floor( ( d % 3600 ) / 60 ) );
		var s = days ? days + ' ' + I.day + ( h ? ' ' + h + ' ' + I.hour : '' ) : ( h ? h + ' ' + I.hour + ' ' + min + ' ' + I.minute : min + ' ' + I.minute );
		return fmt( I.inTime, s );
	}

	function cell( c, r ) {
		switch ( c.key ) {
			case 'title':
				return titleCell( r );
			case 'type':
				return '<button type="button" class="lekhana-mgr__term" data-filter="type:' + esc( r.type ) + '">' + esc( r.typeLabel ) + '</button>';
			case 'status':
				return '<span class="lekhana-status"><span class="lekhana-dot" style="background:' + esc( r.statusColor ) + '"></span>' + esc( r.statusLabel ) + '</span>';
			case 'author':
				return '<button type="button" class="lekhana-mgr__term lekhana-mgr__author" data-filter="author:' + r.author + '">' + esc( r.authorName ) + '</button>';
			case 'date':
				var label = 'future' === r.status ? I.scheduledFor : ( r.dateSet ? I.published : I.lastModified );
				if ( ! r.dateSet ) {
					return '<span class="lekhana-mgr__datelabel">' + esc( I.lastModified ) + '</span>' + esc( r.modified );
				}
				return '<span class="lekhana-mgr__datelabel">' + esc( 'publish' === r.status || 'future' === r.status ? label : r.statusLabel ) + '</span>' + esc( r.dateNice ) + ' <span class="lekhana-muted">' + esc( r.time ) + '</span>';
			case 'modified':
				return esc( r.modified );
			case 'fresh':
				if ( null === r.fresh ) {
					return '<span class="lekhana-muted" title="' + esc( I.notScored ) + '">—</span>';
				}
				var b = BANDS[ r.freshBand ] || {};
				return '<span class="lekhana-score lekhana-score--sm" style="--v:' + r.fresh + ';--c:' + esc( b.color || '#98a2b3' ) + '" title="' + esc( b.label || '' ) + '"><span>' + r.fresh + '</span></span>';
			case 'layout':
				return r.layout && LAYOUTS[ r.layout ] ? esc( LAYOUTS[ r.layout ].label ) : '<span class="lekhana-muted">' + esc( I.defaultLayout ) + '</span>';
			case 'expires':
				if ( ! r.expire ) {
					return '<span class="lekhana-muted">—</span>';
				}
				return '<span class="lekhana-mgr__expire" title="' + esc( r.expire.nice + ' · ' + r.expire.label ) + '"><span class="dashicons dashicons-clock" aria-hidden="true"></span>' + esc( countdown( r.expire.time ) ) + '<small>' + esc( r.expire.label ) + '</small></span>';
			case 'comments':
				return r.comments ? '<span class="lekhana-badge">' + num( r.comments ) + '</span>' : '<span class="lekhana-muted">0</span>';
			case 'words':
				return num( r.words );
			case 'id':
				return '<span class="lekhana-muted">#' + r.id + '</span>';
		}
		if ( c.key.indexOf( 'tax:' ) === 0 ) {
			return cellTerms( r, c.key.slice( 4 ) );
		}
		return r.cols && undefined !== r.cols[ c.key ] ? r.cols[ c.key ] : '';
	}

	function titleCell( r ) {
		var t = r.title || I.noTitle, h = '<div class="lekhana-mgr__title">';
		h += r.thumb ? '<img class="lekhana-mgr__thumb" src="' + esc( r.thumb ) + '" alt="" loading="lazy" width="40" height="40" />' : '<span class="lekhana-mgr__thumb lekhana-mgr__thumb--none" aria-hidden="true"><span class="dashicons dashicons-format-image"></span></span>';
		h += '<div class="lekhana-mgr__tmain"><strong>';
		h += r.editUrl ? '<a href="' + esc( r.editUrl ) + '" class="lekhana-mgr__tlink">' + esc( t ) + '</a>' : esc( t );
		h += '</strong>';
		var flags = [];
		if ( r.sticky ) {
			flags.push( '<span class="lekhana-badge lekhana-badge--brand">' + esc( I.sticky ) + '</span>' );
		}
		if ( r.password ) {
			flags.push( '<span class="dashicons dashicons-lock lekhana-muted" title="' + esc( I.password ) + '"></span>' );
		}
		if ( state.cols.indexOf( 'status' ) === -1 && 'publish' !== r.status ) {
			flags.push( '<span class="lekhana-status"><span class="lekhana-dot" style="background:' + esc( r.statusColor ) + '"></span>' + esc( r.statusLabel ) + '</span>' );
		}
		if ( flags.length ) {
			h += ' <span class="lekhana-mgr__flags">' + flags.join( ' ' ) + '</span>';
		}
		h += '<div class="lekhana-mgr__acts">';
		var acts = [];
		if ( 'trash' === r.status ) {
			if ( r.canDelete ) {
				acts.push( '<button type="button" data-row="restore">' + esc( I.restore ) + '</button>' );
				acts.push( '<button type="button" class="is-danger" data-row="delete">' + esc( I.deleteForever ) + '</button>' );
			}
		} else {
			if ( r.editUrl ) {
				acts.push( '<a href="' + esc( r.editUrl ) + '">' + esc( I.edit ) + '</a>' );
			}
			if ( r.canEdit ) {
				acts.push( '<button type="button" data-row="quick">' + esc( I.quickEdit ) + '</button>' );
			}
			if ( r.viewUrl ) {
				acts.push( '<a href="' + esc( r.viewUrl ) + '" target="_blank" rel="noopener">' + esc( 'publish' === r.status || 'private' === r.status ? I.view : I.preview ) + '</a>' );
			}
			if ( r.canEdit ) {
				acts.push( '<button type="button" data-row="duplicate">' + esc( I.duplicate ) + '</button>' );
			}
			acts.push( '<a href="' + esc( C.activity + '&post=' + r.id ) + '">' + esc( I.history ) + '</a>' );
			if ( r.canDelete ) {
				acts.push( '<button type="button" class="is-danger" data-row="trash">' + esc( I.toTrash ) + '</button>' );
			}
		}
		h += acts.join( '<span class="lekhana-mgr__sep" aria-hidden="true">|</span>' ) + '</div></div></div>';
		return h;
	}

	function rowHtml( r ) {
		var sel = state.all || state.selected.has( r.id );
		var h = '<tr data-id="' + r.id + '" class="' + ( sel ? 'is-selected' : '' ) + '"><td class="lekhana-mgr__cb"><input type="checkbox" data-pick value="' + r.id + '" ' + ( sel ? 'checked' : '' ) + ' aria-label="' + esc( r.title || I.noTitle ) + '" /></td>';
		visibleCols().forEach( function ( c ) {
			h += '<td class="lekhana-mgr__col-' + c.key.replace( /[^a-z0-9_-]/gi, '-' ) + '" data-label="' + esc( c.label ) + '">' + cell( c, r ) + '</td>';
		} );
		return h + '</tr>';
	}

	function renderBody() {
		var tb = el( 'tbody' );
		state.editing = 0;
		tb.innerHTML = state.rows.map( rowHtml ).join( '' );
		var empty = ! state.rows.length;
		el( 'empty' ).hidden = ! empty;
		q( '.lekhana-mgr__scroll', root ).hidden = empty;
		if ( empty ) {
			el( 'emptytext' ).textContent = activeFilters().length || state.p.s || state.p.status ? I.empty : I.emptyAll;
		}
		updateCheckAll();
	}

	function renderFoot() {
		var p = state.p, from = state.total ? ( p.paged - 1 ) * p.per_page + 1 : 0, to = Math.min( state.total, p.paged * p.per_page );
		el( 'showing' ).textContent = state.total ? fmt( I.showing, num( from ), num( to ), num( state.total ) ) : '';
		el( 'per' ).value = String( p.per_page );
		var pages = state.pages || 1, h = '';
		if ( pages > 1 ) {
			h += '<button type="button" class="button" data-page="' + ( p.paged - 1 ) + '" ' + ( p.paged <= 1 ? 'disabled' : '' ) + ' aria-label="' + esc( I.prev ) + '">‹</button>';
			h += '<span class="lekhana-mgr__pagenum"><input type="number" min="1" max="' + pages + '" value="' + p.paged + '" data-el="pagein" aria-label="' + esc( fmt( I.pageOf, p.paged, pages ) ) + '" /> / ' + num( pages ) + '</span>';
			h += '<button type="button" class="button" data-page="' + ( p.paged + 1 ) + '" ' + ( p.paged >= pages ? 'disabled' : '' ) + ' aria-label="' + esc( I.next ) + '">›</button>';
		}
		el( 'pages' ).innerHTML = h;
	}

	/* ---------- filters ---------- */
	var FILTER_KEYS = [ 'type', 'author', 'cat', 'tag', 'tax', 'date_from', 'date_to', 'thumb', 'fresh', 'layout', 'expiring', 'meta_key', 'ids' ];
	function termName( tax, id ) {
		var t = TAXES[ tax ];
		if ( ! t ) {
			return '#' + id;
		}
		for ( var i = 0; i < t.terms.length; i++ ) {
			if ( t.terms[ i ].id === Number( id ) ) {
				return t.terms[ i ].name;
			}
		}
		return '#' + id;
	}
	function activeFilters() {
		var p = state.p, out = [];
		if ( p.type ) {
			out.push( { keys: [ 'type' ], label: TYPES[ p.type ] ? TYPES[ p.type ].label : p.type } );
		}
		if ( p.author ) {
			out.push( { keys: [ 'author' ], label: AUTHORS[ p.author ] || '#' + p.author } );
		}
		if ( p.cat ) {
			out.push( { keys: [ 'cat' ], label: ( TAXES.category ? TAXES.category.singular + ': ' : '' ) + termName( 'category', p.cat ) } );
		}
		if ( p.tag ) {
			out.push( { keys: [ 'tag' ], label: ( TAXES.post_tag ? TAXES.post_tag.singular + ': ' : '' ) + termName( 'post_tag', p.tag ) } );
		}
		if ( p.tax && p.term ) {
			out.push( { keys: [ 'tax', 'term' ], label: ( TAXES[ p.tax ] ? TAXES[ p.tax ].singular + ': ' : '' ) + termName( p.tax, p.term ) } );
		}
		if ( p.date_from || p.date_to ) {
			out.push( { keys: [ 'date_from', 'date_to' ], label: ( 'modified' === p.date_field ? I.lastModified : I.published ) + ': ' + ( p.date_from || '…' ) + ' – ' + ( p.date_to || '…' ) } );
		}
		if ( p.thumb ) {
			out.push( { keys: [ 'thumb' ], label: 'has' === p.thumb ? I.hasImage : I.noFeatured } );
		}
		if ( p.fresh ) {
			out.push( { keys: [ 'fresh' ], label: COLS.fresh ? COLS.fresh.label + ': ' + ( BANDS[ p.fresh ] ? BANDS[ p.fresh ].label : I.notScored ) : p.fresh } );
		}
		if ( p.layout ) {
			out.push( { keys: [ 'layout' ], label: ( COLS.layout ? COLS.layout.label + ': ' : '' ) + ( 'default' === p.layout ? I.defaultLayout : ( LAYOUTS[ p.layout ] ? LAYOUTS[ p.layout ].label : p.layout ) ) } );
		}
		if ( p.expiring ) {
			out.push( { keys: [ 'expiring' ], label: I.expiring } );
		}
		if ( p.meta_key ) {
			var sel = q( '[data-param="meta_compare"]', root ), cmp = sel ? sel.options[ sel.selectedIndex ].text : p.meta_compare;
			out.push( { keys: [ 'meta_key', 'meta_value', 'meta_compare' ], label: p.meta_key + ' ' + cmp + ( [ 'exists', 'not_exists' ].indexOf( p.meta_compare ) === -1 ? ' “' + p.meta_value + '”' : '' ) } );
		}
		if ( p.ids ) {
			out.push( { keys: [ 'ids' ], label: I.idsHelp } );
		}
		C.filters.forEach( function ( f ) {
			var v = p.x[ f.key ];
			if ( v ) {
				var label = v;
				f.options.forEach( function ( o ) {
					if ( o.value === v ) {
						label = o.label;
					}
				} );
				out.push( { keys: [ 'x.' + f.key ], label: f.label + ': ' + label } );
			}
		} );
		return out;
	}
	function renderChips() {
		var list = activeFilters(), h = '';
		list.forEach( function ( f, i ) {
			h += '<span class="lekhana-chip">' + esc( f.label ) + '<button type="button" data-chip="' + i + '" aria-label="' + esc( I.close ) + '">×</button></span>';
		} );
		if ( list.length > 1 ) {
			h += '<button type="button" class="button-link" data-act="clear">' + esc( I.clearFilters ) + '</button>';
		}
		el( 'chips' ).innerHTML = h;
		el( 'chips' ).hidden = ! list.length;
		var n = list.filter( function ( f ) {
			return f.keys[ 0 ] !== 'type';
		} ).length;
		el( 'fcount' ).textContent = n;
		el( 'fcount' ).hidden = ! n;
	}
	function resetKeys( keys ) {
		keys.forEach( function ( k ) {
			if ( k.indexOf( 'x.' ) === 0 ) {
				delete state.p.x[ k.slice( 2 ) ];
			} else {
				state.p[ k ] = DEFAULTS[ k ];
			}
		} );
		state.p.paged = 1;
		clearSelection( true );
		load();
	}
	function termOptions() {
		var sel = q( '[data-param="term"]', root );
		if ( ! sel ) {
			return;
		}
		var t = TAXES[ state.p.tax ], h = '<option value="">' + esc( I.any ) + '</option>';
		if ( t ) {
			t.terms.forEach( function ( x ) {
				h += '<option value="' + x.id + '">' + esc( x.name ) + '</option>';
			} );
		}
		sel.innerHTML = h;
		sel.disabled = ! t;
	}
	function syncControls() {
		qa( '[data-param]', root ).forEach( function ( input ) {
			var k = input.getAttribute( 'data-param' ), v = k.indexOf( 'x.' ) === 0 ? state.p.x[ k.slice( 2 ) ] : state.p[ k ];
			if ( 'term' === k ) {
				termOptions();
			}
			if ( document.activeElement === input && 'INPUT' === input.tagName ) {
				return;
			}
			input.value = ( v === 0 || undefined === v || null === v ) ? '' : String( v );
		} );
		var s = el( 's' );
		if ( document.activeElement !== s ) {
			s.value = state.p.s;
		}
		el( 'scope' ).value = state.p.scope;
		qa( '[data-col]', root ).forEach( function ( cb ) {
			cb.checked = state.cols.indexOf( cb.value ) !== -1;
		} );
	}

	/* ---------- selection ---------- */
	function updateCheckAll() {
		var all = el( 'checkall' );
		if ( ! all ) {
			return;
		}
		var n = state.rows.filter( function ( r ) {
			return state.selected.has( r.id );
		} ).length;
		all.checked = state.all || ( state.rows.length > 0 && n === state.rows.length );
		all.indeterminate = ! state.all && n > 0 && n < state.rows.length;
	}
	function selCount() {
		return state.all ? state.total : state.selected.size;
	}
	function renderBanner() {
		var b = el( 'banner' ), pageAll = state.rows.length && state.rows.every( function ( r ) {
			return state.selected.has( r.id );
		} );
		if ( state.all ) {
			b.innerHTML = '<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> ' + esc( fmt( I.allNSelected, num( state.total ) ) ) + ' <button type="button" class="button-link" data-act="clear-selection">' + esc( I.clearSelection ) + '</button>';
			b.hidden = false;
		} else if ( pageAll && state.total > state.rows.length ) {
			b.innerHTML = esc( fmt( I.pageSelected, num( state.rows.length ) ) ) + ' <button type="button" class="button-link" data-act="select-all">' + esc( fmt( I.selectAllN, num( state.total ) ) ) + '</button>';
			b.hidden = false;
		} else {
			b.hidden = true;
		}
	}
	function renderBulkbar() {
		var n = selCount(), bar = el( 'bulkbar' );
		bar.hidden = ! n;
		root.classList.toggle( 'has-selection', !! n );
		el( 'selcount' ).textContent = fmt( I.nSelected, num( n ) );
	}
	function clearSelection( silent ) {
		state.selected.clear();
		state.all = false;
		if ( ! silent ) {
			qa( 'tr.is-selected', root ).forEach( function ( tr ) {
				tr.classList.remove( 'is-selected' );
				var cb = q( '[data-pick]', tr );
				if ( cb ) {
					cb.checked = false;
				}
			} );
			updateCheckAll();
			renderBanner();
			renderBulkbar();
		}
	}
	function rowById( id ) {
		for ( var i = 0; i < state.rows.length; i++ ) {
			if ( state.rows[ i ].id === id ) {
				return state.rows[ i ];
			}
		}
		return null;
	}
	function pick( id, on ) {
		var r = rowById( id );
		if ( state.all && ! on ) {
			// Leaving "all matching": keep this page's rows minus this one.
			state.all = false;
			state.rows.forEach( function ( x ) {
				state.selected.set( x.id, x.title );
			} );
		}
		if ( on ) {
			state.selected.set( id, r ? r.title : '' );
		} else {
			state.selected.delete( id );
		}
		var tr = q( 'tr[data-id="' + id + '"]', root );
		if ( tr ) {
			tr.classList.toggle( 'is-selected', on );
		}
	}
	function ids() {
		if ( ! state.all ) {
			return Promise.resolve( Array.from( state.selected.keys() ) );
		}
		return get( 'manager/ids?' + qs( state.p, true ) ).then( function ( d ) {
			return d.ids;
		} );
	}

	/* ---------- bulk runner ---------- */
	var stopFlag = false;
	function progress( title ) {
		var box = document.getElementById( 'lekhana-bulk-progress' );
		el( 'ptitle', box ).textContent = title;
		el( 'pbar', box ).style.width = '0';
		el( 'ptext', box ).textContent = I.collecting;
		el( 'pfailed', box ).hidden = true;
		el( 'pfailed', box ).innerHTML = '';
		q( '[data-act="progress-stop"]', box ).hidden = false;
		q( '[data-act="progress-close"]', box ).hidden = true;
		m.modal( 'lekhana-bulk-progress', true );
		return box;
	}
	function runBulk( action, args, label, idList ) {
		stopFlag = false;
		var box = progress( label + '…' );
		var size = 'duplicate' === action ? Math.max( 1, Math.min( 5, C.batch ) ) : C.batch;
		var res = { done: [], failed: [], created: [] };
		return ( idList ? Promise.resolve( idList ) : ids() ).then( function ( list ) {
			var total = list.length, i = 0;
			function step() {
				var pct = total ? Math.round( ( i / total ) * 100 ) : 100;
				el( 'pbar', box ).style.width = pct + '%';
				el( 'ptext', box ).textContent = fmt( I.progress, num( Math.min( i, total ) ), num( total ) );
				if ( i >= total || stopFlag ) {
					return Promise.resolve();
				}
				var batch = list.slice( i, i + size );
				var a = 'function' === typeof args ? args( batch ) : args;
				return m.api( 'bulk', { action: action, ids: batch, args: a || {} } ).then( function ( r ) {
					res.done = res.done.concat( r.done || [] );
					res.failed = res.failed.concat( r.failed || [] );
					res.created = res.created.concat( r.created || [] );
				} ).catch( function ( err ) {
					batch.forEach( function ( id ) {
						res.failed.push( { id: id, title: '#' + id, error: err.message } );
					} );
				} ).then( function () {
					i += batch.length;
					return step();
				} );
			}
			return step().then( function () {
				return total;
			} );
		} ).then( function ( total ) {
			var text = stopFlag ? I.stopped + ' ' : '';
			text += fmt( I.doneN, num( res.done.length ) );
			el( 'ptext', box ).textContent = text;
			el( 'pbar', box ).style.width = stopFlag ? el( 'pbar', box ).style.width : '100%';
			if ( res.failed.length ) {
				var f = el( 'pfailed', box );
				f.hidden = false;
				f.innerHTML = '<p><strong>' + esc( fmt( I.failedN, num( res.failed.length ) ) ) + '</strong></p><ul>' + res.failed.slice( 0, 50 ).map( function ( x ) {
					return '<li><strong>' + esc( x.title ) + '</strong> – ' + esc( x.error ) + '</li>';
				} ).join( '' ) + '</ul>' + ( res.failed.length > 50 ? '<p>' + esc( fmt( I.andMore, num( res.failed.length - 50 ) ) ) + '</p>' : '' );
			}
			q( '[data-act="progress-stop"]', box ).hidden = true;
			q( '[data-act="progress-close"]', box ).hidden = false;
			q( '[data-act="progress-close"]', box ).focus();
			if ( res.done.length && total > 1 ) {
				m.api( 'bulk/log', { action: action, label: label, count: res.done.length, failed: res.failed.length } ).catch( function () {} );
			}
			if ( ! res.failed.length && ! stopFlag ) {
				setTimeout( function () {
					m.modal( 'lekhana-bulk-progress', false );
				}, 900 );
				m.toast( fmt( I.doneN, num( res.done.length ) ) );
			}
			cache.clear();
			clearSelection( true );
			load( { fresh: true } );
			return res;
		} ).catch( function ( err ) {
			m.modal( 'lekhana-bulk-progress', false );
			m.toast( err.message || I.error, true );
		} );
	}

	/* ---------- bulk actions bar ---------- */
	function renderBulkActions() {
		var h = '', more = [];
		C.bulk.forEach( function ( a ) {
			if ( 'main' === a.group ) {
				h += '<button type="button" class="button" data-bulk="' + esc( a.key ) + '"><span class="dashicons dashicons-' + esc( a.icon ) + '" aria-hidden="true"></span> ' + esc( a.label ) + '</button>';
			} else {
				more.push( a );
			}
		} );
		if ( more.length ) {
			h += '<span class="lekhana-mgr__pop-wrap"><button type="button" class="button" data-act="more" aria-expanded="false">' + esc( I.more ) + ' ▾</button><div class="lekhana-mgr__pop lekhana-mgr__pop--up" data-el="morepop" hidden>';
			more.forEach( function ( a ) {
				h += '<button type="button" class="lekhana-mgr__popitem" data-bulk="' + esc( a.key ) + '"><span class="dashicons dashicons-' + esc( a.icon ) + '" aria-hidden="true"></span> ' + esc( a.label ) + '</button>';
			} );
			h += '</div></span>';
		}
		el( 'bulkacts' ).innerHTML = h;
	}
	var BULK = byKey( C.bulk );
	var currentIds = null; // Fixed list for single-row dialogs.

	function startBulk( key, fixedIds ) {
		var a = BULK[ key ] || { key: key, label: key };
		currentIds = fixedIds || null;
		var count = fixedIds ? fixedIds.length : selCount();
		var ev = new CustomEvent( 'lekhana:bulk', {
			cancelable: true,
			detail: {
				action: key,
				label: a.label,
				count: count,
				ids: function () {
					return fixedIds ? Promise.resolve( fixedIds ) : ids();
				},
				run: function ( args ) {
					return runBulk( key, args, a.label, fixedIds );
				}
			}
		} );
		if ( ! document.dispatchEvent( ev ) ) {
			return;
		}
		var label = fmt( 1 === count ? I.onePost : I.nPosts, num( count ) );
		switch ( key ) {
			case 'edit':
				openModal( 'lekhana-bulk-edit', label );
				return;
			case 'schedule':
				openSchedule( label );
				return;
			case 'status':
				openStatus( label, count );
				return;
			case 'duplicate':
				openModal( 'lekhana-bulk-duplicate', label );
				return;
		}
		if ( a.confirm && ! window.confirm( a.confirm ) ) {
			return;
		}
		runBulk( key, {}, a.label, fixedIds );
	}
	function openModal( id, label ) {
		var box = document.getElementById( id );
		var c = q( '[data-el="count"]', box );
		if ( c ) {
			c.textContent = label;
		}
		m.modal( id, true );
		return box;
	}
	function targetIds() {
		return currentIds ? Promise.resolve( currentIds ) : ids();
	}

	/* ---------- expiry fields (quick edit + bulk edit) ---------- */
	function expireFields( cur ) {
		cur = cur || {};
		var h = '<input type="datetime-local" data-exp="datetime" value="' + esc( cur.local || '' ) + '" aria-label="' + esc( COLS.expires ? COLS.expires.label : 'Expiry' ) + '" />';
		h += '<select data-exp="action">';
		C.expire.forEach( function ( a ) {
			if ( 'category' === a.value && ! TAXES.category ) {
				return;
			}
			h += '<option value="' + esc( a.key ) + '" ' + ( cur.action === a.key ? 'selected' : '' ) + '>' + esc( a.label ) + '</option>';
		} );
		h += '</select>';
		if ( TAXES.category ) {
			h += '<select data-exp="value" data-kind="category" hidden>' + TAXES.category.terms.map( function ( t ) {
				return '<option value="' + t.id + '" ' + ( String( cur.value ) === String( t.id ) ? 'selected' : '' ) + '>' + esc( t.name ) + '</option>';
			} ).join( '' ) + '</select>';
		}
		h += '<input type="text" data-exp="value" data-kind="tag" hidden placeholder="' + esc( TAXES.post_tag ? TAXES.post_tag.singular : 'Tag' ) + '" value="' + esc( EXPIRE[ cur.action ] && 'tag' === EXPIRE[ cur.action ].value ? cur.value : '' ) + '" />';
		h += '<select data-exp="value" data-kind="layout" hidden>' + C.layouts.map( function ( l ) {
			return '<option value="' + esc( l.key ) + '" ' + ( cur.value === l.key ? 'selected' : '' ) + '>' + esc( l.label ) + '</option>';
		} ).join( '' ) + '</select>';
		return h;
	}
	function expireSync( box ) {
		var act = q( '[data-exp="action"]', box );
		if ( ! act ) {
			return;
		}
		var kind = EXPIRE[ act.value ] ? EXPIRE[ act.value ].value : '';
		qa( '[data-exp="value"]', box ).forEach( function ( x ) {
			x.hidden = x.getAttribute( 'data-kind' ) !== kind;
		} );
	}
	function expireRead( box ) {
		var dt = q( '[data-exp="datetime"]', box ), act = q( '[data-exp="action"]', box );
		var kind = EXPIRE[ act.value ] ? EXPIRE[ act.value ].value : '', val = '';
		if ( kind ) {
			var v = q( '[data-exp="value"][data-kind="' + kind + '"]', box );
			val = v ? v.value : '';
		}
		return { datetime: dt.value, action: act.value, value: val };
	}

	/* ---------- media ---------- */
	function pickImage( cb ) {
		if ( ! window.wp || ! wp.media ) {
			return;
		}
		var frame = wp.media( { title: I.pickImage, button: { text: I.useImage }, library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			var url = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
			cb( a.id, url );
		} );
		frame.open();
	}

	/* ---------- quick edit ---------- */
	function hierPicker( tax, checked, name ) {
		var by = {};
		tax.terms.forEach( function ( t ) {
			( by[ t.parent ] = by[ t.parent ] || [] ).push( t );
		} );
		var h = '';
		( function walk( parent, d ) {
			( by[ parent ] || [] ).forEach( function ( t ) {
				h += '<label style="--d:' + d + '" data-name="' + esc( t.name.toLowerCase() ) + '"><input type="checkbox" name="' + esc( name ) + '" value="' + t.id + '" ' + ( checked.indexOf( t.id ) !== -1 ? 'checked' : '' ) + ' /> ' + esc( t.name ) + '</label>';
				walk( t.id, d + 1 );
			} );
		}( 0, 0 ) );
		return '<div class="lekhana-terms" data-terms><input type="search" class="lekhana-terms__search" placeholder="' + esc( I.searchTerms ) + '" aria-label="' + esc( I.searchTerms ) + '" /><div class="lekhana-terms__list">' + h + '</div></div>';
	}

	function quickEdit( id ) {
		var r = rowById( id );
		if ( ! r ) {
			return;
		}
		closeQuick();
		var tr = q( 'tr[data-id="' + id + '"]', root ), type = TYPES[ r.type ] || { taxes: [] };
		var n = visibleCols().length + 1, uid = 'qe' + id;
		var h = '<tr class="lekhana-qe" data-qe="' + id + '"><td colspan="' + n + '"><form class="lekhana-qe__form" novalidate><div class="lekhana-qe__grid">';
		h += '<div class="lekhana-qe__col">';
		h += '<label class="lekhana-qe__f"><span>' + esc( COLS.title.label ) + '</span><input type="text" name="title" value="' + esc( r.rawTitle ) + '" /></label>';
		h += '<label class="lekhana-qe__f"><span>' + esc( I.slug ) + '</span><input type="text" name="slug" value="' + esc( r.slug ) + '" /></label>';
		h += '<div class="lekhana-qe__two"><label class="lekhana-qe__f"><span>' + esc( COLS.status.label ) + '</span><select name="status">';
		C.statuses.forEach( function ( s ) {
			if ( 'future' === s.key || ! r.canPublish && ( 'publish' === s.key || 'private' === s.key ) && r.status !== s.key ) {
				return;
			}
			h += '<option value="' + esc( s.key ) + '" ' + ( r.status === s.key ? 'selected' : '' ) + '>' + esc( s.label ) + '</option>';
		} );
		if ( r.canPublish ) {
			h += '<option value="future" ' + ( 'future' === r.status ? 'selected' : '' ) + '>' + esc( STATUSES.future ? STATUSES.future.label : 'Scheduled' ) + '</option>';
		}
		h += '</select></label>';
		h += '<label class="lekhana-qe__f"><span>' + esc( COLS.date.label ) + '</span><input type="datetime-local" name="date" value="' + esc( r.dateSet ? r.date : '' ) + '" /></label></div>';
		if ( type.author !== false ) {
			h += '<label class="lekhana-qe__f"><span>' + esc( COLS.author.label ) + '</span><select name="author" ' + ( C.canOthers ? '' : 'disabled' ) + '>';
			var seen = false;
			C.authors.forEach( function ( a ) {
				seen = seen || a.id === r.author;
				h += '<option value="' + a.id + '" ' + ( a.id === r.author ? 'selected' : '' ) + '>' + esc( a.name ) + '</option>';
			} );
			if ( ! seen ) {
				h += '<option value="' + r.author + '" selected>' + esc( r.authorName ) + '</option>';
			}
			h += '</select></label>';
		}
		if ( type.excerpt ) {
			h += '<label class="lekhana-qe__f"><span>' + esc( I.excerpt ) + '</span><textarea name="excerpt" rows="3">' + esc( r.excerpt ) + '</textarea></label>';
		}
		h += '</div><div class="lekhana-qe__col">';
		type.taxes.forEach( function ( tx ) {
			var t = TAXES[ tx ];
			if ( ! t ) {
				return;
			}
			var cur = ( r.terms[ tx ] || [] );
			if ( t.hier ) {
				h += '<div class="lekhana-qe__f"><span>' + esc( t.label ) + '</span>' + hierPicker( t, cur.map( function ( x ) {
					return x.id;
				} ), 'tax_' + tx ) + '</div>';
			} else {
				h += '<label class="lekhana-qe__f"><span>' + esc( t.label ) + '</span><input type="text" name="tax_' + esc( tx ) + '" data-flat="' + esc( tx ) + '" list="lekhana-dl-' + esc( tx ) + '" value="' + esc( cur.map( function ( x ) {
					return x.name;
				} ).join( ', ' ) ) + '" /></label>';
			}
		} );
		h += '</div><div class="lekhana-qe__col">';
		if ( type.thumb ) {
			h += '<div class="lekhana-qe__f"><span>' + esc( I.image ) + '</span><div class="lekhana-imgpick lekhana-qe__img"><img alt="" src="' + esc( r.thumb ) + '" ' + ( r.thumb ? '' : 'hidden' ) + ' data-qe-img /><input type="hidden" name="thumbnail" value="' + ( r.thumbId || 0 ) + '" /><button type="button" class="button" data-qe="pick">' + esc( I.pickImage ) + '</button><button type="button" class="button-link is-danger" data-qe="unpick" ' + ( r.thumbId ? '' : 'hidden' ) + '>' + esc( I.removeImage ) + '</button></div></div>';
		}
		h += '<label class="lekhana-qe__f"><span>' + esc( COLS.layout.label ) + '</span><select name="layout"><option value="">' + esc( I.defaultLayout ) + '</option>';
		C.layouts.forEach( function ( l ) {
			h += '<option value="' + esc( l.key ) + '" ' + ( r.layout === l.key ? 'selected' : '' ) + '>' + esc( l.label ) + '</option>';
		} );
		h += '</select></label>';
		if ( type.formats ) {
			h += '<label class="lekhana-qe__f"><span>' + esc( I.format ) + '</span><select name="format">';
			C.formats.forEach( function ( f ) {
				h += '<option value="' + esc( f.key ) + '" ' + ( r.format === f.key ? 'selected' : '' ) + '>' + esc( f.label ) + '</option>';
			} );
			h += '</select></label>';
		}
		h += '<div class="lekhana-qe__checks">';
		if ( type.sticky && r.canPublish ) {
			h += '<label><input type="checkbox" name="sticky" ' + ( r.sticky ? 'checked' : '' ) + ' /> ' + esc( I.sticky ) + '</label>';
		}
		h += '<label><input type="checkbox" name="comments" ' + ( 'open' === r.commentStatus ? 'checked' : '' ) + ' /> ' + esc( COLS.comments.label ) + '</label></div>';
		h += '<div class="lekhana-qe__f"><span>' + esc( COLS.expires.label ) + '</span><div class="lekhana-qe__exp" data-qe-exp>' + expireFields( r.expire ) + '</div></div>';
		h += '</div></div><div class="lekhana-qe__foot"><button type="submit" class="button button-primary">' + esc( I.save ) + '</button><button type="button" class="button" data-qe="cancel">' + esc( I.cancel ) + '</button><span class="lekhana-qe__msg" data-qe-msg role="alert"></span></div></form></td></tr>';
		tr.insertAdjacentHTML( 'afterend', h );
		tr.hidden = true;
		state.editing = id;
		var row = tr.nextElementSibling;
		expireSync( q( '[data-qe-exp]', row ) );
		var f = q( 'input[name="title"]', row );
		f.focus();
		f.select();
		void uid;
	}
	function closeQuick() {
		var row = q( 'tr.lekhana-qe', root );
		if ( row ) {
			var prev = row.previousElementSibling;
			if ( prev ) {
				prev.hidden = false;
			}
			row.remove();
		}
		state.editing = 0;
	}
	function saveQuick( form ) {
		var row = form.closest( 'tr.lekhana-qe' ), id = Number( row.getAttribute( 'data-qe' ) ), r = rowById( id ), type = TYPES[ r.type ] || { taxes: [] };
		var data = {
			title: form.title.value,
			slug: form.slug.value,
			status: form.status.value,
			date: form.date.value,
			layout: form.layout.value,
			comments: form.comments.checked ? 'open' : 'closed',
			terms: {},
			expire: expireRead( q( '[data-qe-exp]', form ) )
		};
		if ( form.author && ! form.author.disabled ) {
			data.author = Number( form.author.value );
		}
		if ( form.excerpt ) {
			data.excerpt = form.excerpt.value;
		}
		if ( form.thumbnail ) {
			data.thumbnail = Number( form.thumbnail.value );
		}
		if ( form.sticky ) {
			data.sticky = form.sticky.checked;
		}
		if ( form.format ) {
			data.format = form.format.value;
		}
		type.taxes.forEach( function ( tx ) {
			var t = TAXES[ tx ];
			if ( ! t ) {
				return;
			}
			if ( t.hier ) {
				data.terms[ tx ] = qa( 'input[name="tax_' + tx + '"]:checked', form ).map( function ( x ) {
					return Number( x.value );
				} );
			} else {
				var inp = q( '[data-flat="' + tx + '"]', form );
				data.terms[ tx ] = inp ? inp.value : '';
			}
		} );
		var btn = q( 'button[type="submit"]', form ), msg = q( '[data-qe-msg]', form );
		btn.disabled = true;
		btn.insertAdjacentHTML( 'afterend', '<span class="lekhana-spinner" data-qe-spin></span>' );
		msg.textContent = '';
		m.api( 'manager/post/' + id, data ).then( function ( nr ) {
			cache.clear();
			for ( var i = 0; i < state.rows.length; i++ ) {
				if ( state.rows[ i ].id === id ) {
					state.rows[ i ] = nr;
				}
			}
			closeQuick();
			var tr = q( 'tr[data-id="' + id + '"]', root );
			tr.outerHTML = rowHtml( nr );
			tr = q( 'tr[data-id="' + id + '"]', root );
			tr.classList.add( 'is-flash' );
			m.toast( I.saved );
			var link = q( '.lekhana-mgr__tlink', tr );
			( link || tr ).focus && ( link || tr ).focus();
			// Status counts may have changed.
			get( 'manager/posts?' + qs( state.p ) ).then( function ( d ) {
				state.counts = d.counts;
				cache.set( qs( state.p ), d );
				renderTabs();
			} ).catch( function () {} );
		} ).catch( function ( err ) {
			btn.disabled = false;
			var sp = q( '[data-qe-spin]', form );
			if ( sp ) {
				sp.remove();
			}
			msg.textContent = err.message;
		} );
	}

	/* ---------- row actions ---------- */
	function rowAction( act, id ) {
		var r = rowById( id );
		if ( 'quick' === act ) {
			quickEdit( id );
		} else if ( 'duplicate' === act ) {
			startBulk( 'duplicate', [ id ] );
		} else if ( 'trash' === act || 'restore' === act || 'delete' === act ) {
			if ( 'delete' === act && ! window.confirm( fmt( I.confirmDelete1, r ? r.title : '#' + id ) ) ) {
				return;
			}
			var tr = q( 'tr[data-id="' + id + '"]', root );
			if ( tr ) {
				tr.classList.add( 'is-leaving' );
			}
			m.api( 'bulk', { action: 'status', ids: [ id ], args: { status: act } } ).then( function ( res ) {
				if ( res.failed && res.failed.length ) {
					throw new Error( res.failed[ 0 ].error );
				}
				m.toast( I.saved );
				cache.clear();
				state.selected.delete( id );
				load( { fresh: true } );
			} ).catch( function ( err ) {
				if ( tr ) {
					tr.classList.remove( 'is-leaving' );
				}
				m.toast( err.message, true );
			} );
		}
	}

	/* ---------- bulk edit ---------- */
	var beBox = document.getElementById( 'lekhana-bulk-edit' );
	if ( beBox ) {
		q( '[data-expire-fields]', beBox ).innerHTML = expireFields( {} );
		expireSync( beBox );
	}
	function beShow() {
		qa( '[data-show]', beBox ).forEach( function ( x ) {
			var parts = x.getAttribute( 'data-show' ).split( '=' ), sel = q( '[data-be="' + parts[ 0 ] + '"]', beBox );
			x.hidden = ! sel || parts[ 1 ].split( '|' ).indexOf( sel.value ) === -1;
		} );
		qa( '[data-tax]', beBox ).forEach( function ( row ) {
			q( '.lekhana-be__pick', row ).hidden = ! q( '[data-be="mode"]', row ).value;
		} );
	}
	function beRead() {
		var a = {}, any = false, v = function ( k ) {
			var x = q( '[data-be="' + k + '"]', beBox );
			return x ? x.value : '';
		};
		a.terms = {};
		qa( '[data-tax]', beBox ).forEach( function ( row ) {
			var mode = q( '[data-be="mode"]', row ).value;
			if ( ! mode ) {
				return;
			}
			var tx = row.getAttribute( 'data-tax' ), names = q( '[data-be="names"]', row );
			a.terms[ tx ] = {
				mode: mode,
				ids: qa( 'input[type="checkbox"]:checked', row ).map( function ( c ) {
					return Number( c.value );
				} ),
				names: names ? names.value : ''
			};
			any = true;
		} );
		[ 'author', 'status', 'layout', 'comments', 'format', 'sticky' ].forEach( function ( k ) {
			if ( v( k ) ) {
				a[ k ] = v( k );
				any = true;
			}
		} );
		if ( v( 'date_mode' ) ) {
			a.date = { mode: v( 'date_mode' ), value: v( 'date_value' ), days: Number( v( 'date_days' ) ) };
			any = true;
		}
		if ( v( 'image_mode' ) ) {
			a.image = { mode: v( 'image_mode' ), id: Number( v( 'image_id' ) ) };
			if ( 'remove' !== a.image.mode && ! a.image.id ) {
				throw new Error( I.pickImage );
			}
			any = true;
		}
		if ( v( 'expire_mode' ) ) {
			a.expire = Object.assign( { mode: v( 'expire_mode' ) }, expireRead( q( '[data-expire-fields]', beBox ) ) );
			any = true;
		}
		return any ? a : null;
	}

	/* ---------- schedule ---------- */
	var schBox = document.getElementById( 'lekhana-bulk-schedule' ), plan = null, planIds = null;
	function pad( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}
	function openSchedule( label ) {
		plan = null;
		planIds = null;
		var start = q( '[data-sch="start"]', schBox );
		if ( ! start.value ) {
			var d = new Date( C.now.replace( 'T', ' ' ).replace( /-/g, '/' ) );
			d.setDate( d.getDate() + 1 );
			start.value = d.getFullYear() + '-' + pad( d.getMonth() + 1 ) + '-' + pad( d.getDate() ) + 'T09:00';
		}
		openModal( 'lekhana-bulk-schedule', label );
		el( 'planlist', schBox ).innerHTML = '';
		el( 'plansum', schBox ).textContent = I.working;
		q( '[data-act="schedule-apply"]', schBox ).disabled = true;
		targetIds().then( function ( list ) {
			planIds = list;
			makePlan();
		} );
	}
	function schOptions() {
		var v = function ( k ) {
			return q( '[data-sch="' + k + '"]', schBox ).value;
		};
		var win = q( '[data-sch="window"]', schBox ).checked;
		return {
			start: v( 'start' ),
			every: Number( v( 'every' ) ),
			unit: v( 'unit' ),
			from: win ? v( 'from' ) : '',
			to: win ? v( 'to' ) : '',
			days: qa( '[data-sch="day"]:checked', schBox ).map( function ( c ) {
				return Number( c.value );
			} ),
			order: v( 'order' )
		};
	}
	var makePlan = debounce( function () {
		if ( ! planIds ) {
			return;
		}
		q( '[data-sch-window]', schBox ).hidden = ! q( '[data-sch="window"]', schBox ).checked;
		var apply = q( '[data-act="schedule-apply"]', schBox );
		apply.disabled = true;
		m.api( 'bulk/plan', { ids: planIds, options: schOptions() } ).then( function ( r ) {
			plan = r.plan;
			var list = el( 'planlist', schBox ), sum = el( 'plansum', schBox );
			sum.innerHTML = '<strong>' + esc( fmt( 1 === plan.length ? I.onePost : I.nPosts, num( plan.length ) ) ) + '</strong>' + ( plan.length ? ' · ' + esc( r.first ) + ' → ' + esc( r.last ) : '' );
			list.innerHTML = plan.slice( 0, 100 ).map( function ( x ) {
				return '<li><span class="lekhana-sch__date">' + esc( x.day + ' ' + x.nice ) + '</span><span class="lekhana-sch__title">' + esc( x.title ) + '</span></li>';
			} ).join( '' ) + ( plan.length > 100 ? '<li class="lekhana-muted">' + esc( fmt( I.andMore, num( plan.length - 100 ) ) ) + '</li>' : '' );
			apply.disabled = ! plan.length;
		} ).catch( function ( err ) {
			plan = null;
			el( 'planlist', schBox ).innerHTML = '';
			el( 'plansum', schBox ).innerHTML = '<span class="lekhana-badge lekhana-badge--bad">' + esc( err.message ) + '</span>';
		} );
	}, 250 );

	/* ---------- status ---------- */
	var stBox = document.getElementById( 'lekhana-bulk-status' );
	function openStatus( label, count ) {
		qa( 'input[name="lekhana_bulk_status"]', stBox ).forEach( function ( r ) {
			r.checked = false;
		} );
		el( 'delconfirm', stBox ).hidden = true;
		el( 'delcheck', stBox ).checked = false;
		el( 'deltext', stBox ).textContent = fmt( I.confirmDelete, num( count ) );
		q( '[data-act="status-apply"]', stBox ).disabled = true;
		openModal( 'lekhana-bulk-status', label );
	}
	function statusSync() {
		var r = q( 'input[name="lekhana_bulk_status"]:checked', stBox ), v = r ? r.value : '';
		el( 'delconfirm', stBox ).hidden = 'delete' !== v;
		q( '[data-act="status-apply"]', stBox ).disabled = ! v || ( 'delete' === v && ! el( 'delcheck', stBox ).checked );
	}

	/* ---------- duplicate ---------- */
	var dupBox = document.getElementById( 'lekhana-bulk-duplicate' );
	function dupRead() {
		var o = {};
		qa( '[data-dup]', dupBox ).forEach( function ( x ) {
			var k = x.getAttribute( 'data-dup' );
			if ( 'checkbox' === x.type ) {
				o[ k ] = x.checked ? 1 : 0;
			} else if ( 'radio' === x.type ) {
				if ( x.checked ) {
					o[ k ] = x.value;
				}
			} else {
				o[ k ] = x.value;
			}
		} );
		return o;
	}

	/* ---------- term pickers search ---------- */
	document.addEventListener( 'input', function ( e ) {
		if ( e.target.classList && e.target.classList.contains( 'lekhana-terms__search' ) ) {
			var s = e.target.value.trim().toLowerCase();
			qa( 'label', e.target.closest( '[data-terms]' ) ).forEach( function ( l ) {
				l.hidden = s && l.getAttribute( 'data-name' ).indexOf( s ) === -1;
			} );
		}
	} );

	/* ---------- events ---------- */
	var searchNow = function () {
		var v = el( 's' ).value.trim();
		if ( v !== state.p.s ) {
			setParam( 's', v );
		}
	};
	var searchSoon = debounce( searchNow, 320 );
	el( 's' ).addEventListener( 'input', searchSoon );
	el( 's' ).addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' === e.key ) {
			e.preventDefault();
			searchNow();
		}
	} );
	el( 'scope' ).addEventListener( 'change', function () {
		state.p.scope = el( 'scope' ).value;
		if ( state.p.s ) {
			setParam( 'scope', state.p.scope );
		}
	} );
	var textParam = debounce( function ( input ) {
		setParam( input.getAttribute( 'data-param' ), input.value.trim() );
	}, 450 );
	root.addEventListener( 'change', function ( e ) {
		var t = e.target;
		if ( t.matches( '[data-param]' ) ) {
			var k = t.getAttribute( 'data-param' );
			if ( 'tax' === k ) {
				state.p.term = 0;
			}
			if ( 'INPUT' === t.tagName && 'text' === t.type ) {
				return;
			}
			if ( ( 'meta_compare' === k ) && ! state.p.meta_key ) {
				state.p.meta_compare = t.value;
				return;
			}
			setParam( k, t.value );
		} else if ( t.matches( '[data-pick]' ) ) {
			pick( Number( t.value ), t.checked );
			updateCheckAll();
			renderBanner();
			renderBulkbar();
		} else if ( t.matches( '[data-el="checkall"]' ) ) {
			if ( ! t.checked ) {
				clearSelection();
				return;
			}
			state.rows.forEach( function ( r ) {
				pick( r.id, true );
			} );
			qa( '[data-pick]', root ).forEach( function ( cb ) {
				cb.checked = true;
			} );
			renderBanner();
			renderBulkbar();
		} else if ( t.matches( '[data-col]' ) ) {
			state.cols = qa( '[data-col]:checked', root ).map( function ( c ) {
				return c.value;
			} );
			closeQuick();
			renderHead();
			renderBody();
			savePrefs();
		} else if ( t.matches( '[data-el="per"]' ) ) {
			state.p.per_page = Number( t.value );
			savePrefs();
			setParam( 'per_page', state.p.per_page, true );
		} else if ( t.matches( '[data-el="pagein"]' ) ) {
			var n = Math.max( 1, Math.min( state.pages, Number( t.value ) || 1 ) );
			setParam( 'paged', n, true );
		} else if ( t.matches( '[data-exp="action"]' ) ) {
			expireSync( t.parentNode );
		}
	} );
	root.addEventListener( 'input', function ( e ) {
		if ( e.target.matches( 'input[type="text"][data-param]' ) ) {
			textParam( e.target );
		}
	} );
	var savePrefs = debounce( function () {
		m.api( 'manager/prefs', { columns: state.cols, per_page: state.p.per_page } ).catch( function () {} );
	}, 600 );

	function togglePop( btn, pop ) {
		var open = pop.hidden;
		qa( '.lekhana-mgr__pop', root ).forEach( function ( p ) {
			p.hidden = true;
		} );
		qa( '[aria-expanded]', root ).forEach( function ( b ) {
			if ( b.getAttribute( 'data-act' ) === 'columns' || b.getAttribute( 'data-act' ) === 'more' ) {
				b.setAttribute( 'aria-expanded', 'false' );
			}
		} );
		pop.hidden = ! open;
		btn.setAttribute( 'aria-expanded', String( open ) );
	}

	root.addEventListener( 'click', function ( e ) {
		var t = e.target, b;
		if ( ( b = t.closest( '[data-status]' ) ) ) {
			setParam( 'status', b.getAttribute( 'data-status' ) );
		} else if ( ( b = t.closest( '[data-sort]' ) ) ) {
			var key = b.getAttribute( 'data-sort' );
			if ( state.p.orderby === key ) {
				state.p.order = 'asc' === state.p.order ? 'desc' : 'asc';
			} else {
				state.p.orderby = key;
				state.p.order = 'title' === key || 'author' === key || 'type' === key || 'expires' === key ? 'asc' : 'desc';
			}
			setParam( 'orderby', key, true );
		} else if ( ( b = t.closest( '[data-page]' ) ) ) {
			setParam( 'paged', Number( b.getAttribute( 'data-page' ) ), true );
			root.scrollIntoView( { block: 'start', behavior: 'smooth' } );
		} else if ( ( b = t.closest( '[data-filter]' ) ) ) {
			var parts = b.getAttribute( 'data-filter' ).split( ':' );
			if ( 'term' === parts[ 0 ] ) {
				state.p.tax = parts[ 2 ];
				setParam( 'term', Number( parts[ 1 ] ) );
			} else {
				setParam( parts[ 0 ], 'type' === parts[ 0 ] ? parts[ 1 ] : Number( parts[ 1 ] ) );
			}
		} else if ( ( b = t.closest( '[data-chip]' ) ) ) {
			resetKeys( activeFilters()[ Number( b.getAttribute( 'data-chip' ) ) ].keys );
		} else if ( ( b = t.closest( '[data-row]' ) ) ) {
			rowAction( b.getAttribute( 'data-row' ), Number( b.closest( 'tr' ).getAttribute( 'data-id' ) ) );
		} else if ( ( b = t.closest( '[data-bulk]' ) ) ) {
			qa( '.lekhana-mgr__pop', root ).forEach( function ( p ) {
				p.hidden = true;
			} );
			startBulk( b.getAttribute( 'data-bulk' ) );
		} else if ( ( b = t.closest( '[data-act]' ) ) ) {
			var act = b.getAttribute( 'data-act' );
			if ( 'filters' === act ) {
				var f = el( 'filters' );
				f.hidden = ! f.hidden;
				b.setAttribute( 'aria-expanded', String( ! f.hidden ) );
				b.classList.toggle( 'is-active', ! f.hidden );
			} else if ( 'columns' === act ) {
				togglePop( b, el( 'colpop' ) );
			} else if ( 'more' === act ) {
				togglePop( b, el( 'morepop' ) );
			} else if ( 'cols-reset' === act ) {
				state.cols = C.columns.filter( function ( c ) {
					return c.default;
				} ).map( function ( c ) {
					return c.key;
				} );
				syncControls();
				renderHead();
				renderBody();
				savePrefs();
			} else if ( 'clear' === act ) {
				var keep = { orderby: state.p.orderby, order: state.p.order, per_page: state.p.per_page, status: state.p.status };
				state.p = Object.assign( {}, DEFAULTS, keep, { x: {} } );
				clearSelection( true );
				load();
			} else if ( 'select-all' === act ) {
				state.all = true;
				qa( '[data-pick]', root ).forEach( function ( cb ) {
					cb.checked = true;
				} );
				updateCheckAll();
				renderBanner();
				renderBulkbar();
			} else if ( 'clear-selection' === act ) {
				clearSelection();
			}
		}
		if ( ! t.closest( '.lekhana-mgr__pop-wrap' ) ) {
			qa( '.lekhana-mgr__pop', root ).forEach( function ( p ) {
				p.hidden = true;
			} );
		}
	} );

	// Quick edit form.
	root.addEventListener( 'submit', function ( e ) {
		if ( e.target.classList.contains( 'lekhana-qe__form' ) ) {
			e.preventDefault();
			saveQuick( e.target );
		}
	} );
	root.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-qe]' );
		if ( ! b || ! b.closest( 'tr.lekhana-qe' ) ) {
			return;
		}
		var act = b.getAttribute( 'data-qe' ), form = b.closest( 'form' );
		if ( 'cancel' === act ) {
			var id = state.editing;
			closeQuick();
			var link = q( 'tr[data-id="' + id + '"] .lekhana-mgr__tlink', root );
			if ( link ) {
				link.focus();
			}
		} else if ( 'pick' === act ) {
			pickImage( function ( id, url ) {
				form.thumbnail.value = id;
				var img = q( '[data-qe-img]', form );
				img.src = url;
				img.hidden = false;
				q( '[data-qe="unpick"]', form ).hidden = false;
			} );
		} else if ( 'unpick' === act ) {
			form.thumbnail.value = 0;
			q( '[data-qe-img]', form ).hidden = true;
			b.hidden = true;
		}
	} );
	root.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && e.target.closest( 'tr.lekhana-qe' ) ) {
			e.stopPropagation();
			q( '[data-qe="cancel"]', e.target.closest( 'tr.lekhana-qe' ) ).click();
		}
	} );

	// Dialog events.
	if ( beBox ) {
		beBox.addEventListener( 'change', beShow );
		beBox.addEventListener( 'change', function ( e ) {
			if ( e.target.matches( '[data-exp="action"]' ) ) {
				expireSync( beBox );
			}
		} );
		beBox.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-act="pick-image"]' ) ) {
				pickImage( function ( id, url ) {
					q( '[data-be="image_id"]', beBox ).value = id;
					var img = q( '[data-be="image_preview"]', beBox );
					img.src = url;
					img.hidden = false;
				} );
			} else if ( e.target.closest( '[data-act="bulk-edit-apply"]' ) ) {
				var args;
				try {
					args = beRead();
				} catch ( err ) {
					m.toast( err.message, true );
					return;
				}
				if ( ! args ) {
					m.toast( I.pickAction, true );
					return;
				}
				m.modal( 'lekhana-bulk-edit', false );
				runBulk( 'edit', args, BULK.edit ? BULK.edit.label : 'Edit', currentIds ).then( function () {
					qa( 'select', beBox ).forEach( function ( s ) {
						if ( s.hasAttribute( 'data-be' ) ) {
							s.value = '';
						}
					} );
					qa( 'input[type="checkbox"]', beBox ).forEach( function ( c ) {
						c.checked = false;
					} );
					beShow();
				} );
			}
		} );
		beShow();
	}
	if ( schBox ) {
		schBox.addEventListener( 'change', makePlan );
		schBox.addEventListener( 'input', function ( e ) {
			if ( 'number' === e.target.type || 'datetime-local' === e.target.type ) {
				makePlan();
			}
		} );
		q( '[data-act="schedule-apply"]', schBox ).addEventListener( 'click', function () {
			if ( ! plan || ! plan.length ) {
				return;
			}
			var dates = {}, order = plan.map( function ( x ) {
				dates[ x.id ] = x.date;
				return x.id;
			} );
			m.modal( 'lekhana-bulk-schedule', false );
			runBulk( 'schedule', function ( batch ) {
				var d = {};
				batch.forEach( function ( id ) {
					d[ id ] = dates[ id ];
				} );
				return { dates: d };
			}, BULK.schedule ? BULK.schedule.label : 'Schedule', order );
		} );
	}
	if ( stBox ) {
		stBox.addEventListener( 'change', statusSync );
		q( '[data-act="status-apply"]', stBox ).addEventListener( 'click', function () {
			var r = q( 'input[name="lekhana_bulk_status"]:checked', stBox );
			if ( ! r ) {
				return;
			}
			m.modal( 'lekhana-bulk-status', false );
			if ( 'schedule' === r.value ) {
				openSchedule( q( '[data-el="count"]', stBox ).textContent );
				return;
			}
			var label = r.closest( 'label' ).querySelector( '.lekhana-pick__name' ).textContent;
			runBulk( 'status', { status: r.value }, label, currentIds );
		} );
	}
	if ( dupBox ) {
		q( '[data-act="duplicate-apply"]', dupBox ).addEventListener( 'click', function () {
			m.modal( 'lekhana-bulk-duplicate', false );
			runBulk( 'duplicate', { options: dupRead() }, BULK.duplicate ? BULK.duplicate.label : 'Duplicate', currentIds );
		} );
	}
	// Progress dialog: cannot be closed while working.
	var pBox = document.getElementById( 'lekhana-bulk-progress' );
	pBox.addEventListener( 'click', function ( e ) {
		if ( e.target === pBox ) {
			e.stopPropagation();
		}
		if ( e.target.closest( '[data-act="progress-stop"]' ) ) {
			stopFlag = true;
			e.target.closest( 'button' ).disabled = true;
		}
		if ( e.target.closest( '[data-act="progress-close"]' ) ) {
			m.modal( 'lekhana-bulk-progress', false );
			q( '[data-act="progress-stop"]', pBox ).disabled = false;
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && pBox.classList.contains( 'is-open' ) && ! q( '[data-act="progress-stop"]', pBox ).hidden ) {
			e.stopImmediatePropagation();
		}
		if ( '/' === e.key && ! e.target.closest( 'input, textarea, select, [contenteditable]' ) && ! document.querySelector( '.lekhana-modal.is-open' ) ) {
			e.preventDefault();
			el( 's' ).focus();
		}
	}, true );
	window.addEventListener( 'popstate', function () {} );

	// Modals opened from a single row forget their fixed list when closed.
	document.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '[data-lekhana-close]' ) ) {
			currentIds = null;
		}
	} );

	// Keep countdowns fresh.
	setInterval( function () {
		if ( state.cols.indexOf( 'expires' ) === -1 || state.editing ) {
			return;
		}
		qa( 'td.lekhana-mgr__col-expires', root ).forEach( function ( td ) {
			var r = rowById( Number( td.parentNode.getAttribute( 'data-id' ) ) );
			if ( r ) {
				td.innerHTML = cell( COLS.expires, r );
			}
		} );
	}, 60000 );

	/* ---------- start ---------- */
	renderBulkActions();
	cache.set( qs( state.p ), F.data );
	render();
	root.classList.remove( 'is-loading' );
	if ( activeFilters().some( function ( f ) {
		return f.keys[ 0 ] !== 'type' && f.keys[ 0 ] !== 'ids';
	} ) ) {
		el( 'filters' ).hidden = false;
		q( '[data-act="filters"]', root ).setAttribute( 'aria-expanded', 'true' );
		q( '[data-act="filters"]', root ).classList.add( 'is-active' );
	}
	prefetch();

	m.manager = {
		state: state,
		config: C,
		reload: function () {
			cache.clear();
			return load( { fresh: true } );
		},
		ids: ids,
		runBulk: runBulk
	};
}() );
