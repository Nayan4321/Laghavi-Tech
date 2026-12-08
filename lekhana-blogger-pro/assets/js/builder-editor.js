/**
 * Lekhana Blogger Pro – layout builder editor (full-screen screen "Layout builder › Edit").
 *
 * State: one tree { settings, content: [ section… ] }. Every change goes through commit() so it lands in the
 * undo history, the browser backup (localStorage) and the live canvas. The canvas is the real page of the site
 * in an iframe; the server renders the HTML (REST /builder/preview) and this script renders the CSS live
 * (builder-css.js, identical to the PHP generator), so style changes show instantly.
 */
( function () {
	'use strict';

	var B = window.lkbpBuilder;
	var M = window.lekhana || {};
	var Ctl = window.LKBPControls;
	var Css = window.LKBPCss;
	if ( ! B || ! Ctl || ! Css ) {
		return;
	}
	var $ = function ( s, c ) {
		return ( c || document ).querySelector( s );
	};
	var $$ = function ( s, c ) {
		return Array.prototype.slice.call( ( c || document ).querySelectorAll( s ) );
	};
	var el = Ctl.el;
	var i18n = B.i18n;
	var t = function ( k ) {
		return i18n[ k ] || k;
	};
	var esc = Ctl.esc;

	Ctl.setup( { i18n: i18n, globals: B.globals, fonts: B.fonts, icons: B.icons, rest: B.rest, nonce: B.nonce, bgPositions: B.bgPositions } );

	var cssCfg = { widgets: B.widgets, section: B.section, column: B.column, page: B.page, advWidget: B.advWidget, breakpoints: B.breakpoints };
	var DEVICES = { desktop: '', tablet: '_tablet', mobile: '_mobile' };
	var MARKUP_KEYS = { overlay: 1 };
	var BACKUP_KEY = 'lkbp_backup_' + B.template.id;

	/* ------------------------------------------------------------------ */
	/* State.                                                               */
	/* ------------------------------------------------------------------ */

	function normalize( tree ) {
		tree = tree && 'object' === typeof tree ? tree : {};
		var fix = function ( nodes ) {
			return ( Array.isArray( nodes ) ? nodes : [] ).filter( Boolean ).map( function ( n ) {
				n.settings = n.settings && ! Array.isArray( n.settings ) && 'object' === typeof n.settings ? n.settings : {};
				if ( 'widget' !== n.type ) {
					n.children = fix( n.children );
				}
				return n;
			} );
		};
		return {
			version: 1,
			settings: tree.settings && ! Array.isArray( tree.settings ) && 'object' === typeof tree.settings ? tree.settings : {},
			content: fix( tree.content )
		};
	}

	var S = {
		tid: B.template.id,
		kind: B.kind,
		status: B.template.status,
		tree: normalize( B.template.tree ),
		selected: null,
		device: 'desktop',
		tab: 'content',
		panel: 'widgets',
		history: [],
		future: [],
		lastChange: null,
		dirty: false,
		autosaveDirty: false,
		frame: null,
		fwin: null,
		context: B.context,
		insertTarget: null,
		open: {},
		navOpen: false,
		collapsed: {}
	};

	function uid() {
		var s = '';
		var chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
		var arr = new Uint32Array( 7 );
		( window.crypto || window.msCrypto ).getRandomValues( arr );
		for ( var i = 0; i < 7; i++ ) {
			s += chars[ arr[ i ] % chars.length ];
		}
		return /^[a-z]/.test( s ) ? s : 'n' + s.slice( 1 );
	}

	function clone( v ) {
		return JSON.parse( JSON.stringify( v ) );
	}

	function find( id, nodes, parent ) {
		nodes = nodes || S.tree.content;
		for ( var i = 0; i < nodes.length; i++ ) {
			var n = nodes[ i ];
			if ( n.id === id ) {
				return { node: n, list: nodes, index: i, parent: parent || null };
			}
			if ( n.children ) {
				var f = find( id, n.children, n );
				if ( f ) {
					return f;
				}
			}
		}
		return null;
	}

	function path( id ) {
		var out = [];
		var f = find( id );
		while ( f ) {
			out.unshift( f.node );
			f = f.parent ? find( f.parent.id ) : null;
		}
		return out;
	}

	function reId( node ) {
		node.id = uid();
		( node.children || [] ).forEach( reId );
		return node;
	}

	function labelOf( id ) {
		if ( '__page' === id ) {
			return t( 'template' );
		}
		var f = find( id );
		if ( ! f ) {
			return '';
		}
		var n = f.node;
		if ( n.settings && n.settings._title ) {
			return n.settings._title;
		}
		if ( 'section' === n.type ) {
			return n.inner ? t( 'innerSection' ) : t( 'section' );
		}
		if ( 'column' === n.type ) {
			return t( 'column' );
		}
		return B.widgets[ n.widget ] ? B.widgets[ n.widget ].label : n.widget;
	}

	function newColumn( width ) {
		var c = { id: uid(), type: 'column', settings: {}, children: [] };
		if ( width ) {
			c.settings.width = width;
		}
		return c;
	}

	function newSection( widths, inner ) {
		var even = widths.every( function ( w ) {
			return Math.abs( w - widths[ 0 ] ) < 0.01;
		} );
		var s = { id: uid(), type: 'section', settings: {}, children: widths.map( function ( w ) {
			return newColumn( even ? '' : ( Math.round( w * 1000 ) / 1000 ) + '%' );
		} ) };
		if ( inner ) {
			s.inner = true;
		}
		return s;
	}

	function newWidget( key ) {
		return { id: uid(), type: 'widget', widget: key, settings: {} };
	}

	/* ------------------------------------------------------------------ */
	/* History, dirty state, backup.                                        */
	/* ------------------------------------------------------------------ */

	function snapshot() {
		return JSON.stringify( S.tree );
	}

	// Record the state before a change. Live edits of the same control share one undo step.
	function remember( key ) {
		var now = Date.now();
		if ( key && S.lastChange && S.lastChange.key === key && now - S.lastChange.time < 1200 ) {
			S.lastChange.time = now;
			return;
		}
		S.history.push( snapshot() );
		if ( S.history.length > 150 ) {
			S.history.shift();
		}
		S.future = [];
		S.lastChange = key ? { key: key, time: now } : null;
	}

	var backupTimer = null;
	function touched() {
		S.dirty = true;
		S.autosaveDirty = true;
		setStatus( t( 'unsaved' ) );
		updateUndo();
		clearTimeout( backupTimer );
		backupTimer = setTimeout( function () {
			try {
				window.localStorage.setItem( BACKUP_KEY, JSON.stringify( { time: Date.now(), title: $( '#lkbb-title' ).value, tree: S.tree } ) );
			} catch ( e ) {}
		}, 400 );
		if ( S.navOpen ) {
			drawNavigator();
		}
	}

	function updateUndo() {
		$( '[data-action="undo"]' ).disabled = ! S.history.length;
		$( '[data-action="redo"]' ).disabled = ! S.future.length;
	}

	function undo() {
		if ( ! S.history.length ) {
			M.toast && M.toast( t( 'nothingUndo' ) );
			return;
		}
		S.future.push( snapshot() );
		S.tree = normalize( JSON.parse( S.history.pop() ) );
		S.lastChange = null;
		afterBigChange();
	}

	function redo() {
		if ( ! S.future.length ) {
			return;
		}
		S.history.push( snapshot() );
		S.tree = normalize( JSON.parse( S.future.pop() ) );
		S.lastChange = null;
		afterBigChange();
	}

	function afterBigChange() {
		if ( S.selected && '__page' !== S.selected && ! find( S.selected ) ) {
			S.selected = null;
			S.panel = 'widgets';
		}
		touched();
		renderAll();
		drawPanel();
	}

	/* ------------------------------------------------------------------ */
	/* Canvas rendering.                                                    */
	/* ------------------------------------------------------------------ */

	function api( path, data, method ) {
		var opts = { method: method || ( data ? 'POST' : 'GET' ), credentials: 'same-origin', headers: { 'X-WP-Nonce': B.nonce } };
		if ( data && 'GET' !== opts.method ) {
			opts.headers[ 'Content-Type' ] = 'application/json';
			opts.body = JSON.stringify( data );
		}
		return fetch( B.rest + path, opts ).then( function ( r ) {
			return r.json().catch( function () {
				return {};
			} ).then( function ( body ) {
				if ( ! r.ok ) {
					throw new Error( body && body.message ? body.message : 'HTTP ' + r.status );
				}
				return body;
			} );
		} );
	}

	var cssRaf = 0;
	function renderCss() {
		cancelAnimationFrame( cssRaf );
		cssRaf = requestAnimationFrame( function () {
			if ( S.frame ) {
				S.frame.setCSS( Css.build( S.tree, S.tid, S.kind, cssCfg ) );
			}
		} );
	}

	var seq = 0;
	var fullTimer = null;
	function renderAll( delay ) {
		clearTimeout( fullTimer );
		renderCss();
		fullTimer = setTimeout( function () {
			if ( ! S.frame ) {
				return;
			}
			var my = ++seq;
			document.body.classList.add( 'lkbb-rendering' );
			api( 'preview', { template_id: S.tid, tree: S.tree, context: S.context } ).then( function ( res ) {
				if ( my !== seq ) {
					return;
				}
				S.frame.setHTML( res.html );
				S.frame.setExtraCSS( res.extra_css );
				renderCss();
				S.frame.select( '__page' === S.selected ? null : S.selected );
			} ).catch( function ( e ) {
				M.toast && M.toast( t( 'previewError' ) + ' (' + e.message + ')', true );
			} ).then( function () {
				if ( my === seq ) {
					document.body.classList.remove( 'lkbb-rendering' );
					$( '#lkbb-frame-cover' ).hidden = true;
					$( '#lkbb-editor' ).classList.remove( 'is-loading' );
				}
			} );
		}, null == delay ? 120 : delay );
	}

	var elTimers = {};
	function renderElement( id, delay ) {
		clearTimeout( elTimers[ id ] );
		renderCss();
		elTimers[ id ] = setTimeout( function () {
			if ( ! S.frame ) {
				return;
			}
			var mySeq = seq;
			api( 'preview', { template_id: S.tid, tree: S.tree, context: S.context, element: id } ).then( function ( res ) {
				if ( mySeq !== seq ) {
					return;
				}
				if ( ! res.found ) {
					return;
				}
				if ( ! S.frame.replace( id, res.html ) ) {
					renderAll( 0 );
					return;
				}
				if ( res.extra_css ) {
					S.frame.setExtraCSS( res.extra_css );
				}
			} ).catch( function () {
				M.toast && M.toast( t( 'previewError' ), true );
			} );
		}, null == delay ? 220 : delay );
	}

	function skeleton( node ) {
		var type = node.type;
		var cls = 'lkbb-el lkbb-el-' + node.id + ' lkbb-loading' + ( 'section' === type ? ' lkbb-section' : ( 'column' === type ? ' lkbb-col' : ' lkbb-widget' ) );
		return '<div class="' + cls + '" data-lkbb-id="' + node.id + '" data-lkbb-type="' + type + '"><div class="lkbb-skeleton"></div></div>';
	}

	/* ------------------------------------------------------------------ */
	/* Tree operations.                                                     */
	/* ------------------------------------------------------------------ */

	function resetWidths( section ) {
		( section.children || [] ).forEach( function ( c ) {
			delete c.settings.width;
		} );
	}

	function insertNode( node, parentId, index ) {
		var list;
		if ( 'root' === parentId ) {
			list = S.tree.content;
		} else {
			var p = find( parentId );
			if ( ! p ) {
				return false;
			}
			list = p.node.children;
		}
		index = Math.max( 0, Math.min( list.length, null == index ? list.length : index ) );
		list.splice( index, 0, node );
		return true;
	}

	// Can this node live in that parent?
	function accepts( parentId, node ) {
		if ( 'root' === parentId ) {
			return 'section' === node.type && ! node.inner;
		}
		var p = find( parentId );
		if ( ! p ) {
			return false;
		}
		if ( 'section' === p.node.type ) {
			return 'column' === node.type;
		}
		if ( 'column' === p.node.type ) {
			if ( 'widget' === node.type ) {
				return true;
			}
			var inInner = p.parent && p.parent.inner;
			return 'section' === node.type && !! node.inner && ! inInner;
		}
		return false;
	}

	function kindAllows( key ) {
		var w = B.widgets[ key ];
		return w && w.kinds.indexOf( S.kind ) > -1;
	}

	// Add a widget (or inner section) at a target; dropping on the page itself makes a new section.
	function addAt( item, target ) {
		var node = 'inner' === item ? newSection( [ 50, 50 ], true ) : ( 'section' === item ? newSection( [ 100 ] ) : newWidget( item ) );
		remember();
		if ( 'section' === item ) {
			insertNode( node, 'root', target.index );
			touched();
			renderInsert( node, 'root', target.index );
			select( node.id );
			return node;
		}
		if ( 'root' === target.parent ) {
			var sec = newSection( [ 100 ] );
			sec.children[ 0 ].children.push( node );
			insertNode( sec, 'root', target.index );
			touched();
			renderInsert( sec, 'root', target.index );
		} else {
			if ( ! accepts( target.parent, node ) ) {
				S.history.pop();
				return null;
			}
			insertNode( node, target.parent, target.index );
			touched();
			renderInsert( node, target.parent, target.index );
		}
		select( node.id );
		return node;
	}

	function renderInsert( node, parentId, index ) {
		if ( S.frame && S.frame.insert( parentId, index, skeleton( node ) ) ) {
			renderElement( node.id, 0 );
		} else {
			renderAll( 0 );
		}
	}

	function addWidgetSmart( key ) {
		var target = null;
		var ins = S.insertTarget;
		if ( ins && find( ins ) ) {
			var c = find( ins ).node;
			target = { parent: ins, index: c.children.length };
		} else if ( S.selected && '__page' !== S.selected && find( S.selected ) ) {
			var f = find( S.selected );
			if ( 'widget' === f.node.type || ( 'section' === f.node.type && f.node.inner ) ) {
				target = { parent: f.parent.id, index: f.index + 1 };
			} else if ( 'column' === f.node.type ) {
				target = { parent: f.node.id, index: f.node.children.length };
			} else if ( 'section' === f.node.type && f.node.children.length ) {
				var col = f.node.children[ 0 ];
				target = { parent: col.id, index: col.children.length };
			}
		}
		if ( ! target ) {
			target = { parent: 'root', index: S.tree.content.length };
		}
		if ( 'inner' === key && 'root' !== target.parent ) {
			var tp = find( target.parent );
			if ( tp && tp.parent && tp.parent.inner ) {
				var outer = find( tp.parent.id );
				target = { parent: outer.parent.id, index: outer.index + 1 };
			}
		}
		S.insertTarget = null;
		var n = addAt( 'section' === key ? 'section' : key, target );
		if ( n && 'section' !== key ) {
			M.toast && M.toast( labelOf( n.id ) + ' ✓' );
		}
	}

	function moveNode( id, parentId, index ) {
		var f = find( id );
		if ( ! f ) {
			return;
		}
		var node = f.node;
		if ( 'root' === parentId && 'widget' === node.type ) {
			remember();
			f.list.splice( f.index, 1 );
			cleanupAfterRemove( f );
			var sec = newSection( [ 100 ] );
			sec.children[ 0 ].children.push( node );
			insertNode( sec, 'root', index );
			touched();
			renderAll( 0 );
			select( id );
			return;
		}
		if ( 'root' === parentId && 'section' === node.type && node.inner ) {
			return;
		}
		if ( ! accepts( parentId, node ) ) {
			return;
		}
		if ( 'column' === node.type && 'root' !== parentId ) {
			var target = find( parentId );
			if ( target.node !== f.parent && target.node.children.length >= 6 ) {
				M.toast && M.toast( t( 'maxColumns' ), true );
				return;
			}
		}
		remember();
		var oldParent = f.parent;
		f.list.splice( f.index, 1 );
		insertNode( node, parentId, index );
		var removedSection = false;
		if ( 'column' === node.type ) {
			var newParent = find( parentId ).node;
			if ( oldParent !== newParent ) {
				resetWidths( newParent );
				resetWidths( oldParent );
				if ( ! oldParent.children.length ) {
					var op = find( oldParent.id );
					op.list.splice( op.index, 1 );
					removedSection = true;
				}
			}
		}
		touched();
		if ( 'column' === node.type || removedSection ) {
			renderAll( 0 );
		} else if ( S.frame && S.frame.move( id, parentId, index ) ) {
			renderCss();
		} else {
			renderAll( 0 );
		}
		select( id );
	}

	function cleanupAfterRemove( f ) {
		// A column with no widgets is fine (it shows a drop area); a section with no columns is removed.
		if ( f.parent && 'section' === f.parent.type && ! f.parent.children.length ) {
			var p = find( f.parent.id );
			if ( p ) {
				p.list.splice( p.index, 1 );
				return true;
			}
		}
		return false;
	}

	function removeNode( id ) {
		var f = find( id );
		if ( ! f ) {
			return;
		}
		remember();
		f.list.splice( f.index, 1 );
		var parentId = f.parent ? f.parent.id : null;
		var sectionGone = cleanupAfterRemove( f );
		if ( 'column' === f.node.type && ! sectionGone ) {
			resetWidths( f.parent );
		}
		touched();
		if ( S.selected === id || ! find( S.selected ) ) {
			S.selected = null;
			S.panel = 'widgets';
			drawPanel();
		}
		if ( 'column' === f.node.type && ! sectionGone ) {
			renderElement( parentId, 0 );
		} else if ( S.frame ) {
			S.frame.remove( sectionGone ? f.parent.id : id );
			renderCss();
		}
		M.toast && M.toast( t( 'deleted' ) );
	}

	function duplicateNode( id ) {
		var f = find( id );
		if ( ! f ) {
			return;
		}
		if ( 'column' === f.node.type && f.list.length >= 6 ) {
			M.toast && M.toast( t( 'maxColumns' ), true );
			return;
		}
		remember();
		var copy = reId( clone( f.node ) );
		f.list.splice( f.index + 1, 0, copy );
		if ( 'column' === copy.type ) {
			resetWidths( f.parent );
			touched();
			renderElement( f.parent.id, 0 );
		} else {
			touched();
			renderInsert( copy, f.parent ? f.parent.id : 'root', f.index + 1 );
		}
		select( copy.id );
	}

	function addColumn( sectionId ) {
		var f = find( sectionId );
		if ( ! f || 'section' !== f.node.type ) {
			return;
		}
		if ( f.node.children.length >= 6 ) {
			M.toast && M.toast( t( 'maxColumns' ), true );
			return;
		}
		remember();
		f.node.children.push( newColumn() );
		resetWidths( f.node );
		touched();
		renderElement( sectionId, 0 );
	}

	function addSection( widths, index ) {
		remember();
		var sec = newSection( widths );
		insertNode( sec, 'root', index );
		touched();
		renderInsert( sec, 'root', index );
		select( sec.children[ 0 ].id );
		S.panel = 'widgets';
		S.insertTarget = sec.children[ 0 ].id;
		drawPanel();
	}

	function nodeOf( id ) {
		if ( '__page' === id ) {
			return { type: 'page', id: 'page', settings: S.tree.settings };
		}
		var f = find( id );
		return f ? f.node : null;
	}

	function fieldOf( node, key ) {
		var base = key.replace( /_(tablet|mobile)$/, '' );
		var f = Css.fieldsFor( node, S.kind, cssCfg );
		return f.map[ key ] || f.map[ base ] || null;
	}

	// Change one setting. opts: live (typing/dragging), noRender (canvas already shows it).
	function setSetting( id, key, value, opts ) {
		opts = opts || {};
		var node = nodeOf( id );
		if ( ! node ) {
			return;
		}
		remember( id + ':' + key + ( opts.live ? '' : ':' + Date.now() ) );
		if ( undefined === value ) {
			delete node.settings[ key ];
		} else {
			node.settings[ key ] = value;
		}
		touched();
		var field = fieldOf( node, key );
		var markup = ! field || ! field.css || ! field.css.length || MARKUP_KEYS[ key.replace( /_(tablet|mobile)$/, '' ) ];
		if ( opts.noRender ) {
			return;
		}
		if ( 'page' === node.type ) {
			if ( markup ) {
				renderAll( 150 );
			} else {
				renderCss();
			}
			return;
		}
		if ( markup ) {
			renderElement( id, opts.live ? 350 : 60 );
		} else {
			renderCss();
		}
		if ( '_anim' === key && value && S.frame ) {
			setTimeout( function () {
				S.frame.playAnim( id );
			}, 500 );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Selection and panel.                                                 */
	/* ------------------------------------------------------------------ */

	function select( id ) {
		if ( id && '__page' !== id && ! find( id ) ) {
			id = null;
		}
		S.selected = id;
		S.insertTarget = null;
		S.panel = id ? 'element' : 'widgets';
		if ( id && S.panel === 'element' ) {
			var node = nodeOf( id );
			var tabs = tabsOf( node );
			if ( ! tabs.some( function ( tb ) {
				return tb.tab === S.tab;
			} ) ) {
				S.tab = tabs.length ? tabs[ 0 ].tab : 'content';
			}
		}
		if ( S.frame ) {
			S.frame.select( '__page' === id ? null : id, true );
		}
		drawPanel();
		if ( S.navOpen ) {
			drawNavigator();
		}
	}

	function tabsOf( node ) {
		if ( ! node ) {
			return [];
		}
		if ( 'page' === node.type ) {
			return B.page;
		}
		if ( 'section' === node.type ) {
			return B.section;
		}
		if ( 'column' === node.type ) {
			return B.column;
		}
		var w = B.widgets[ node.widget ];
		var tabs = w ? w.tabs.slice() : [];
		return tabs.concat( B.advWidget );
	}

	var panelBody = $( '#lkbb-panel-body' );
	var panelHead = $( '#lkbb-panel-head' );

	function drawPanel() {
		Ctl.closePop();
		if ( 'element' === S.panel && S.selected ) {
			drawElementPanel();
		} else {
			drawWidgetsPanel();
		}
	}

	function drawWidgetsPanel() {
		panelHead.innerHTML = '';
		var title = el( 'div', { 'class': 'lkbb-panel__title' }, [ el( 'strong', { text: t( 'widgets' ) } ) ] );
		if ( S.insertTarget ) {
			title.appendChild( el( 'span', { 'class': 'lkbb-muted', text: ' → ' + labelOf( S.insertTarget ) } ) );
		}
		panelHead.appendChild( title );
		var search = el( 'input', { type: 'search', 'class': 'lkbb-input lkbb-wsearch', placeholder: t( 'search' ), 'aria-label': t( 'search' ) } );
		panelHead.appendChild( search );
		panelBody.innerHTML = '';
		var cats = {};
		Object.keys( B.categories ).forEach( function ( c ) {
			cats[ c ] = [];
		} );
		cats.layout = [ [ 'section', t( 'section' ), Ctl.icon( 'section', 22 ) ], [ 'inner', t( 'innerSection' ), Ctl.icon( 'columns', 22 ) ] ];
		Object.keys( B.widgets ).forEach( function ( k ) {
			var w = B.widgets[ k ];
			if ( w.kinds.indexOf( S.kind ) < 0 ) {
				return;
			}
			( cats[ w.cat ] = cats[ w.cat ] || [] ).push( [ k, w.label, w.icon ] );
		} );
		var order = [ 'layout' ];
		if ( 'archive' === S.kind ) {
			order.push( 'archive', 'basic', 'article' );
		} else if ( 'single' === S.kind ) {
			order.push( 'article', 'basic', 'archive' );
		} else {
			order.push( 'card', 'article', 'basic' );
		}
		Object.keys( cats ).forEach( function ( c ) {
			if ( order.indexOf( c ) < 0 ) {
				order.push( c );
			}
		} );
		var wrap = el( 'div', { 'class': 'lkbb-wcats' } );
		order.forEach( function ( c ) {
			if ( ! cats[ c ] || ! cats[ c ].length ) {
				return;
			}
			var box = el( 'div', { 'class': 'lkbb-wcat', 'data-cat': c } );
			box.appendChild( el( 'h3', { 'class': 'lkbb-wcat__title', text: B.categories[ c ] || c } ) );
			var grid = el( 'div', { 'class': 'lkbb-wgrid' } );
			cats[ c ].forEach( function ( w ) {
				var tile = el( 'button', { type: 'button', 'class': 'lkbb-wtile', 'data-widget': w[ 0 ], 'data-search': ( w[ 1 ] + ' ' + w[ 0 ] ).toLowerCase(), title: t( 'widgetHelp' ) } );
				tile.innerHTML = '<span class="lkbb-wtile__icon">' + w[ 2 ] + '</span><span class="lkbb-wtile__label">' + esc( w[ 1 ] ) + '</span>';
				grid.appendChild( tile );
			} );
			box.appendChild( grid );
			wrap.appendChild( box );
		} );
		var none = el( 'p', { 'class': 'lkbb-muted lkbb-wnone', text: t( 'noWidgets' ), hidden: true } );
		panelBody.appendChild( wrap );
		panelBody.appendChild( none );
		search.addEventListener( 'input', function () {
			var q = search.value.trim().toLowerCase();
			var any = false;
			$$( '.lkbb-wtile', wrap ).forEach( function ( tile ) {
				var on = ! q || tile.getAttribute( 'data-search' ).indexOf( q ) > -1;
				tile.hidden = ! on;
				any = any || on;
			} );
			$$( '.lkbb-wcat', wrap ).forEach( function ( box ) {
				box.hidden = ! $$( '.lkbb-wtile:not([hidden])', box ).length;
			} );
			none.hidden = any;
		} );
		$( '#lkbb-panel-hint' ).textContent = t( 'widgetHelp' );
		setTimeout( function () {
			if ( document.activeElement === document.body ) {
				search.focus( { preventScroll: true } );
			}
		}, 0 );
	}

	function crumbs() {
		var box = el( 'nav', { 'class': 'lkbb-crumbs', 'aria-label': 'Breadcrumbs' } );
		var add = function ( label, id, current ) {
			var b = el( 'button', { type: 'button', 'class': 'lkbb-crumb' + ( current ? ' is-current' : '' ), text: label } );
			b.addEventListener( 'click', function () {
				select( id );
			} );
			box.appendChild( b );
		};
		add( t( 'template' ), '__page', '__page' === S.selected );
		if ( '__page' !== S.selected ) {
			path( S.selected ).forEach( function ( n ) {
				box.appendChild( el( 'span', { 'class': 'lkbb-crumb-sep', text: '›' } ) );
				add( labelOf( n.id ), n.id, n.id === S.selected );
			} );
		}
		return box;
	}

	function effective( node, key, device ) {
		var s = node.settings;
		var w = 'widget' === node.type && B.widgets[ node.widget ] ? B.widgets[ node.widget ].defaults || {} : {};
		var field = fieldOf( node, key );
		var dkey = key + DEVICES[ device ];
		if ( s.hasOwnProperty( dkey ) ) {
			return s[ dkey ];
		}
		if ( 'mobile' === device ) {
			return effective( node, key, 'tablet' );
		}
		if ( 'tablet' === device ) {
			return effective( node, key, 'desktop' );
		}
		if ( w.hasOwnProperty( key ) ) {
			return w[ key ];
		}
		return field && field.hasOwnProperty( 'default' ) ? field[ 'default' ] : undefined;
	}

	function drawElementPanel() {
		var node = nodeOf( S.selected );
		if ( ! node ) {
			S.panel = 'widgets';
			drawWidgetsPanel();
			return;
		}
		var keepScroll = panelBody.scrollTop;
		var sameEl = panelBody.getAttribute( 'data-el' ) === S.selected + ':' + S.tab;
		panelHead.innerHTML = '';
		panelHead.appendChild( crumbs() );
		var tabs = tabsOf( node ).filter( function ( tb ) {
			return tb.sections.length;
		} );
		var tabBar = el( 'div', { 'class': 'lkbb-ptabs', role: 'tablist' } );
		tabs.forEach( function ( tb ) {
			var b = el( 'button', { type: 'button', role: 'tab', 'class': 'lkbb-ptab' + ( tb.tab === S.tab ? ' is-active' : '' ), 'aria-selected': tb.tab === S.tab ? 'true' : 'false', text: t( tb.tab ) } );
			b.addEventListener( 'click', function () {
				S.tab = tb.tab;
				drawPanel();
			} );
			tabBar.appendChild( b );
		} );
		panelHead.appendChild( tabBar );
		panelBody.innerHTML = '';
		panelBody.setAttribute( 'data-el', S.selected + ':' + S.tab );
		var tab = tabs.filter( function ( tb ) {
			return tb.tab === S.tab;
		} )[ 0 ] || tabs[ 0 ];
		if ( ! tab ) {
			return;
		}
		var openKey = ( 'widget' === node.type ? node.widget : node.type ) + ':' + tab.tab;
		if ( null == S.open[ openKey ] ) {
			S.open[ openKey ] = 0;
		}
		var settings = Css.settingsOf( node, S.kind, cssCfg );
		tab.sections.forEach( function ( sec, si ) {
			var box = el( 'section', { 'class': 'lkbb-psec' + ( S.open[ openKey ] === si ? ' is-open' : '' ) } );
			var head = el( 'button', { type: 'button', 'class': 'lkbb-psec__head', 'aria-expanded': S.open[ openKey ] === si ? 'true' : 'false' } );
			head.appendChild( el( 'span', { text: sec.label } ) );
			head.insertAdjacentHTML( 'beforeend', Ctl.svg( '<path d="M6 9l6 6 6-6"/>', 14 ) );
			head.addEventListener( 'click', function () {
				S.open[ openKey ] = S.open[ openKey ] === si ? -1 : si;
				drawPanel();
			} );
			box.appendChild( head );
			if ( S.open[ openKey ] === si ) {
				var body = el( 'div', { 'class': 'lkbb-psec__body' } );
				sec.fields.forEach( function ( field ) {
					body.appendChild( fieldControl( node, field, settings ) );
				} );
				box.appendChild( body );
			}
			panelBody.appendChild( box );
		} );
		if ( 'section' === node.type || 'column' === node.type ) {
			var acts = el( 'div', { 'class': 'lkbb-pacts' } );
			if ( 'section' === node.type ) {
				var addc = el( 'button', { type: 'button', 'class': 'button', text: '+ ' + t( 'addColumn' ) } );
				addc.addEventListener( 'click', function () {
					addColumn( node.id );
				} );
				acts.appendChild( addc );
			}
			panelBody.appendChild( acts );
		}
		$( '#lkbb-panel-hint' ).textContent = t( 'shortcuts' );
		if ( sameEl ) {
			panelBody.scrollTop = keepScroll;
		}
	}

	function fieldControl( node, field, settings ) {
		var device = field.responsive ? S.device : 'desktop';
		var key = field.key + DEVICES[ device ];
		var isSet = node.settings.hasOwnProperty( key );
		var value = 'desktop' === device ? effective( node, field.key, 'desktop' ) : node.settings[ key ];
		var inherited = 'desktop' === device ? ( field.placeholder || '' ) : effective( node, field.key, 'mobile' === device ? 'tablet' : 'desktop' );
		var wrap = Ctl.render( field, {
			value: value,
			inherited: inherited,
			isSet: isSet,
			device: device,
			setDevice: setDevice,
			inheritedLabel: '',
			onChange: function ( v, o ) {
				o = o || {};
				setSetting( S.selected, key, v, o );
				if ( o.reset || ( ! o.live && /^(select|choose|switch|image|icon|background|border|shadow|text_shadow|sortable)$/.test( field.type ) ) ) {
					var fresh = fieldControl( node, field, Css.settingsOf( node, S.kind, cssCfg ) );
					wrap.replaceWith( fresh );
					wrap = fresh;
				}
				updateConditions( node );
			}
		} );
		wrap.hidden = ! Css.conditionOk( field, settings );
		wrap.__field = field;
		return wrap;
	}

	function updateConditions( node ) {
		var settings = Css.settingsOf( node, S.kind, cssCfg );
		$$( '.lkbb-ctl', panelBody ).forEach( function ( w ) {
			if ( w.__field ) {
				w.hidden = ! Css.conditionOk( w.__field, settings );
			}
		} );
	}

	function setDevice( device ) {
		S.device = device;
		$$( '.lkbb-devices [data-device]' ).forEach( function ( b ) {
			var on = b.getAttribute( 'data-device' ) === device;
			b.classList.toggle( 'is-active', on );
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		} );
		var wrap = $( '#lkbb-frame-wrap' );
		wrap.setAttribute( 'data-device', device );
		wrap.style.width = 'tablet' === device ? '768px' : ( 'mobile' === device ? '375px' : '' );
		wrap.style.minWidth = 'desktop' === device ? ( B.breakpoints[ 0 ] + 1 ) + 'px' : '';
		drawPanel();
		setTimeout( function () {
			if ( S.frame ) {
				S.frame.refresh();
			}
		}, 260 );
	}

	/* ------------------------------------------------------------------ */
	/* Drag from the widget panel into the canvas.                          */
	/* ------------------------------------------------------------------ */

	var ghostEl = $( '#lkbb-ghost' );
	var shield = $( '#lkbb-shield' );
	var frameEl = $( '#lkbb-frame' );

	function frameTarget( x, y, item ) {
		if ( ! S.frame ) {
			return null;
		}
		var r = frameEl.getBoundingClientRect();
		if ( x < r.left || x > r.right || y < r.top || y > r.bottom ) {
			return null;
		}
		var type = 'section' === item ? 'section' : ( 'inner' === item ? 'inner' : 'widget' );
		return { t: S.frame.hitTest( x - r.left, y - r.top, { type: type } ), fy: y - r.top };
	}

	panelBody.addEventListener( 'pointerdown', function ( e ) {
		var tile = e.target.closest( '.lkbb-wtile' );
		if ( ! tile || 0 !== e.button ) {
			return;
		}
		var item = tile.getAttribute( 'data-widget' );
		var sx = e.clientX, sy = e.clientY;
		var started = false;
		var target = null;
		var lastFy = null;
		var timer = null;
		tile.setPointerCapture( e.pointerId );
		var move = function ( ev ) {
			if ( ! started ) {
				if ( Math.abs( ev.clientX - sx ) + Math.abs( ev.clientY - sy ) < 6 ) {
					return;
				}
				started = true;
				ghostEl.innerHTML = tile.innerHTML;
				ghostEl.hidden = false;
				shield.hidden = false;
				document.body.classList.add( 'lkbb-is-dragging' );
				timer = setInterval( function () {
					if ( null != lastFy && S.frame ) {
						S.frame.autoScroll( lastFy );
					}
				}, 30 );
			}
			ghostEl.style.transform = 'translate(' + ( ev.clientX + 10 ) + 'px,' + ( ev.clientY + 10 ) + 'px)';
			var hit = frameTarget( ev.clientX, ev.clientY, item );
			target = hit ? hit.t : null;
			lastFy = hit ? hit.fy : null;
			if ( S.frame ) {
				S.frame.showIndicator( target );
			}
		};
		var end = function ( ev ) {
			tile.removeEventListener( 'pointermove', move );
			tile.removeEventListener( 'pointerup', end );
			tile.removeEventListener( 'pointercancel', end );
			clearInterval( timer );
			ghostEl.hidden = true;
			shield.hidden = true;
			document.body.classList.remove( 'lkbb-is-dragging' );
			if ( S.frame ) {
				S.frame.hideIndicator();
			}
			if ( ! started ) {
				if ( 'pointerup' === ev.type ) {
					if ( 'section' === item ) {
						openStructure( 'root', S.tree.content.length );
					} else {
						addWidgetSmart( item );
					}
				}
				return;
			}
			if ( target && 'pointerup' === ev.type ) {
				if ( 'section' === item ) {
					openStructure( 'root', target.index );
				} else {
					addAt( item, target );
				}
			}
		};
		tile.addEventListener( 'pointermove', move );
		tile.addEventListener( 'pointerup', end );
		tile.addEventListener( 'pointercancel', end );
	} );

	/* ------------------------------------------------------------------ */
	/* Structure picker (new section).                                      */
	/* ------------------------------------------------------------------ */

	var STRUCTURES = [ [ 100 ], [ 50, 50 ], [ 33.333, 33.333, 33.333 ], [ 25, 25, 25, 25 ], [ 66.667, 33.333 ], [ 33.333, 66.667 ], [ 25, 75 ], [ 75, 25 ], [ 25, 50, 25 ], [ 20, 20, 20, 20, 20 ], [ 16.667, 16.667, 16.667, 16.667, 16.667, 16.667 ] ];
	var structureIndex = 0;
	function openStructure( parent, index ) {
		structureIndex = index;
		var box = $( '#lkbb-structures' );
		box.innerHTML = '';
		STRUCTURES.forEach( function ( widths ) {
			var b = el( 'button', { type: 'button', 'class': 'lkbb-structure', 'aria-label': widths.map( Math.round ).join( ' / ' ) } );
			widths.forEach( function ( w ) {
				var s = el( 'span' );
				s.style.flexBasis = w + '%';
				b.appendChild( s );
			} );
			b.addEventListener( 'click', function () {
				M.modal( 'lkbb-modal-structure', false );
				addSection( widths, structureIndex );
			} );
			box.appendChild( b );
		} );
		M.modal( 'lkbb-modal-structure', true );
		var first = box.querySelector( 'button' );
		if ( first ) {
			first.focus();
		}
	}

	/* ------------------------------------------------------------------ */
	/* Navigator.                                                           */
	/* ------------------------------------------------------------------ */

	var navTree = $( '#lkbb-nav-tree' );
	function drawNavigator() {
		navTree.innerHTML = '';
		var list = el( 'ul', { 'class': 'lkbb-nav', role: 'tree' } );
		var add = function ( nodes, ul, depth ) {
			nodes.forEach( function ( n ) {
				var hasKids = n.children && n.children.length;
				var li = el( 'li', { role: 'treeitem', 'data-id': n.id, 'data-type': n.type + ( n.inner ? '-inner' : '' ), 'class': 'lkbb-nav__item' + ( S.selected === n.id ? ' is-selected' : '' ) + ( S.collapsed[ n.id ] ? ' is-collapsed' : '' ) } );
				var row = el( 'div', { 'class': 'lkbb-nav__row' } );
				row.style.paddingLeft = ( 8 + depth * 14 ) + 'px';
				var tog = el( 'button', { type: 'button', 'class': 'lkbb-nav__tog', 'aria-label': 'Toggle', html: hasKids ? Ctl.svg( '<path d="M9 6l6 6-6 6"/>', 12 ) : '' } );
				tog.disabled = ! hasKids;
				tog.addEventListener( 'click', function ( e ) {
					e.stopPropagation();
					S.collapsed[ n.id ] = ! S.collapsed[ n.id ];
					drawNavigator();
				} );
				var icon = 'widget' === n.type && B.widgets[ n.widget ] ? B.widgets[ n.widget ].icon : Ctl.icon( 'section' === n.type ? ( n.inner ? 'columns' : 'section' ) : 'layout', 16 );
				row.appendChild( el( 'span', { 'class': 'lkbb-handle lkbb-nav__handle', title: t( 'move' ), html: Ctl.svg( '<path d="M9 5h.01M15 5h.01M9 12h.01M15 12h.01M9 19h.01M15 19h.01" stroke-width="3"/>', 14 ) } ) );
				row.appendChild( tog );
				row.appendChild( el( 'span', { 'class': 'lkbb-nav__icon', html: icon } ) );
				row.appendChild( el( 'span', { 'class': 'lkbb-nav__label', text: labelOf( n.id ) } ) );
				if ( n.settings && ( n.settings._hide_desktop || n.settings._hide_tablet || n.settings._hide_mobile ) ) {
					row.appendChild( el( 'span', { 'class': 'lkbb-nav__flag', text: '◌', title: 'Hidden on some screens' } ) );
				}
				row.addEventListener( 'click', function () {
					select( n.id );
				} );
				row.addEventListener( 'mouseenter', function () {
					if ( S.frame ) {
						S.frame.hover( n.id );
					}
				} );
				li.appendChild( row );
				if ( hasKids && ! S.collapsed[ n.id ] ) {
					var sub = el( 'ul', { role: 'group' } );
					add( n.children, sub, depth + 1 );
					li.appendChild( sub );
				}
				ul.appendChild( li );
			} );
		};
		add( S.tree.content, list, 0 );
		if ( ! S.tree.content.length ) {
			navTree.appendChild( el( 'p', { 'class': 'lkbb-muted', text: t( 'emptyNav' ) } ) );
		}
		navTree.appendChild( list );
	}

	// Drag rows in the navigator to move elements.
	navTree.addEventListener( 'pointerdown', function ( e ) {
		var handle = e.target.closest( '.lkbb-nav__handle' );
		if ( ! handle || 0 !== e.button ) {
			return;
		}
		e.preventDefault();
		var li = handle.closest( '[data-id]' );
		var id = li.getAttribute( 'data-id' );
		var node = find( id ).node;
		var line = el( 'div', { 'class': 'lkbb-nav-line' } );
		navTree.appendChild( line );
		li.classList.add( 'is-dragging' );
		handle.setPointerCapture( e.pointerId );
		var drop = null;
		var move = function ( ev ) {
			drop = null;
			line.hidden = true;
			var row = document.elementFromPoint( ev.clientX, ev.clientY );
			row = row ? row.closest( '.lkbb-nav__item' ) : null;
			if ( ! row || li.contains( row ) ) {
				return;
			}
			var rid = row.getAttribute( 'data-id' );
			var rf = find( rid );
			var rr = row.querySelector( '.lkbb-nav__row' ).getBoundingClientRect();
			var before = ev.clientY < rr.top + rr.height / 2;
			var parentId = rf.parent ? rf.parent.id : 'root';
			var navBox = navTree.getBoundingClientRect();
			if ( accepts( parentId, node ) || ( 'root' === parentId && 'widget' === node.type && false ) ) {
				var idx = rf.index + ( before ? 0 : 1 );
				if ( rf.list === find( id ).list && find( id ).index < rf.index ) {
					idx -= 1;
				}
				drop = { parent: parentId, index: idx };
				line.hidden = false;
				line.style.top = ( ( before ? rr.top : rr.bottom ) - navBox.top + navTree.scrollTop ) + 'px';
				line.style.left = ( rr.left - navBox.left + 20 ) + 'px';
			} else if ( accepts( rid, node ) ) {
				drop = { parent: rid, index: rf.node.children.length };
				line.hidden = false;
				line.style.top = ( rr.bottom - navBox.top + navTree.scrollTop ) + 'px';
				line.style.left = ( rr.left - navBox.left + 40 ) + 'px';
			}
		};
		var up = function () {
			handle.removeEventListener( 'pointermove', move );
			handle.removeEventListener( 'pointerup', up );
			li.classList.remove( 'is-dragging' );
			line.remove();
			if ( drop ) {
				moveNode( id, drop.parent, drop.index );
			}
		};
		handle.addEventListener( 'pointermove', move );
		handle.addEventListener( 'pointerup', up );
	} );

	function toggleNavigator( on ) {
		S.navOpen = null == on ? ! S.navOpen : on;
		$( '#lkbb-navigator' ).hidden = ! S.navOpen;
		$$( '[data-action="navigator"]' ).forEach( function ( b ) {
			b.setAttribute( 'aria-pressed', S.navOpen ? 'true' : 'false' );
		} );
		if ( S.navOpen ) {
			drawNavigator();
		}
	}

	/* ------------------------------------------------------------------ */
	/* Clipboard, context menu, keyboard.                                   */
	/* ------------------------------------------------------------------ */

	function store( key, val ) {
		try {
			window.localStorage.setItem( key, JSON.stringify( val ) );
		} catch ( e ) {}
	}
	function load( key ) {
		try {
			return JSON.parse( window.localStorage.getItem( key ) || 'null' );
		} catch ( e ) {
			return null;
		}
	}

	function styleKeys( node ) {
		var keys = {};
		tabsOf( node ).forEach( function ( tb ) {
			if ( 'content' === tb.tab ) {
				return;
			}
			tb.sections.forEach( function ( sec ) {
				sec.fields.forEach( function ( f ) {
					keys[ f.key ] = 1;
				} );
			} );
		} );
		return keys;
	}

	function copyNode( id ) {
		var f = find( id );
		if ( f ) {
			store( 'lkbp_clip', { node: f.node } );
			M.toast && M.toast( t( 'copied' ) );
		}
	}

	function pasteAfter( id ) {
		var clip = load( 'lkbp_clip' );
		if ( ! clip || ! clip.node ) {
			M.toast && M.toast( t( 'nothingPaste' ), true );
			return;
		}
		var node = reId( clip.node );
		if ( 'widget' === node.type && ! kindAllows( node.widget ) ) {
			M.toast && M.toast( t( 'nothingPaste' ), true );
			return;
		}
		var f = id ? find( id ) : null;
		var target = null;
		if ( f ) {
			var parentId = f.parent ? f.parent.id : 'root';
			if ( accepts( parentId, node ) ) {
				target = { parent: parentId, index: f.index + 1 };
			} else if ( accepts( f.node.id, node ) ) {
				target = { parent: f.node.id, index: f.node.children.length };
			}
		}
		if ( ! target ) {
			if ( 'section' === node.type ) {
				delete node.inner;
				target = { parent: 'root', index: S.tree.content.length };
			} else if ( 'widget' === node.type ) {
				var sec = newSection( [ 100 ] );
				sec.children[ 0 ].children.push( node );
				node = sec;
				target = { parent: 'root', index: S.tree.content.length };
			} else {
				M.toast && M.toast( t( 'nothingPaste' ), true );
				return;
			}
		}
		remember();
		insertNode( node, target.parent, target.index );
		touched();
		renderAll( 0 );
		select( node.id );
		M.toast && M.toast( t( 'pasted' ) );
	}

	function copyStyle( id ) {
		var node = nodeOf( id );
		if ( ! node ) {
			return;
		}
		var keys = styleKeys( node );
		var out = {};
		Object.keys( node.settings ).forEach( function ( k ) {
			if ( keys[ k.replace( /_(tablet|mobile)$/, '' ) ] ) {
				out[ k ] = node.settings[ k ];
			}
		} );
		store( 'lkbp_style', { settings: out } );
		M.toast && M.toast( t( 'styleCopied' ) );
	}

	function pasteStyle( id ) {
		var clip = load( 'lkbp_style' );
		var node = nodeOf( id );
		if ( ! clip || ! node ) {
			M.toast && M.toast( t( 'nothingPaste' ), true );
			return;
		}
		var keys = styleKeys( node );
		remember();
		Object.keys( clip.settings || {} ).forEach( function ( k ) {
			if ( keys[ k.replace( /_(tablet|mobile)$/, '' ) ] ) {
				node.settings[ k ] = clip.settings[ k ];
			}
		} );
		touched();
		renderElement( id, 0 );
		drawPanel();
		M.toast && M.toast( t( 'pasted' ) );
	}

	function resetStyle( id ) {
		var node = nodeOf( id );
		if ( ! node ) {
			return;
		}
		var keys = styleKeys( node );
		remember();
		Object.keys( node.settings ).forEach( function ( k ) {
			if ( keys[ k.replace( /_(tablet|mobile)$/, '' ) ] ) {
				delete node.settings[ k ];
			}
		} );
		touched();
		renderElement( id, 0 );
		drawPanel();
	}

	var menu = $( '#lkbb-ctxmenu' );
	function contextMenu( id, fx, fy ) {
		var r = frameEl.getBoundingClientRect();
		var x = r.left + fx, y = r.top + fy;
		menu.innerHTML = '';
		var items = [
			[ 'edit', function () {
				select( id );
			} ],
			[ 'duplicate', function () {
				duplicateNode( id );
			} ],
			[ 'copy', function () {
				copyNode( id );
			} ],
			[ 'paste', function () {
				pasteAfter( id );
			} ],
			[ 'copyStyle', function () {
				copyStyle( id );
			} ],
			[ 'pasteStyle', function () {
				pasteStyle( id );
			} ],
			[ 'resetStyle', function () {
				resetStyle( id );
			} ],
			[ 'navigator', function () {
				toggleNavigator( true );
			} ],
			[ 'remove', function () {
				removeNode( id );
			} ]
		];
		items.forEach( function ( it ) {
			var b = el( 'button', { type: 'button', role: 'menuitem', 'class': 'lkbb-ctxmenu__item' + ( 'remove' === it[ 0 ] ? ' is-danger' : '' ), text: t( it[ 0 ] ) } );
			b.addEventListener( 'click', function () {
				menu.hidden = true;
				it[ 1 ]();
			} );
			menu.appendChild( b );
		} );
		menu.hidden = false;
		menu.style.left = Math.min( x, window.innerWidth - menu.offsetWidth - 8 ) + 'px';
		menu.style.top = Math.min( y, window.innerHeight - menu.offsetHeight - 8 ) + 'px';
		var first = menu.querySelector( 'button' );
		if ( first ) {
			first.focus();
		}
	}
	document.addEventListener( 'mousedown', function ( e ) {
		if ( ! menu.hidden && ! menu.contains( e.target ) ) {
			menu.hidden = true;
		}
	} );

	function handleKey( e ) {
		var mod = e.ctrlKey || e.metaKey;
		var k = e.key.toLowerCase();
		if ( 'Escape' === e.key ) {
			menu.hidden = true;
			if ( S.selected ) {
				select( null );
			}
			return;
		}
		if ( mod && 'z' === k && ! e.shiftKey ) {
			e.preventDefault();
			undo();
		} else if ( mod && ( ( 'z' === k && e.shiftKey ) || 'y' === k ) ) {
			e.preventDefault();
			redo();
		} else if ( mod && 's' === k ) {
			e.preventDefault();
			save( 'publish' === S.status ? 'publish' : 'draft' );
		} else if ( mod && 'd' === k && S.selected && '__page' !== S.selected ) {
			e.preventDefault();
			duplicateNode( S.selected );
		} else if ( mod && 'c' === k && S.selected && '__page' !== S.selected ) {
			if ( e.shiftKey ) {
				copyStyle( S.selected );
			} else {
				copyNode( S.selected );
			}
			e.preventDefault();
		} else if ( mod && 'v' === k ) {
			e.preventDefault();
			if ( e.shiftKey && S.selected ) {
				pasteStyle( S.selected );
			} else {
				pasteAfter( S.selected && '__page' !== S.selected ? S.selected : null );
			}
		} else if ( ( 'Delete' === e.key || 'Backspace' === e.key ) && S.selected && '__page' !== S.selected ) {
			e.preventDefault();
			removeNode( S.selected );
		}
	}

	document.addEventListener( 'keydown', function ( e ) {
		var tag = e.target && e.target.tagName;
		var typing = 'INPUT' === tag || 'TEXTAREA' === tag || 'SELECT' === tag || ( e.target && e.target.isContentEditable );
		var mod = e.ctrlKey || e.metaKey;
		if ( typing && ! ( mod && 's' === e.key.toLowerCase() ) ) {
			return;
		}
		if ( document.querySelector( '.lekhana-modal.is-open' ) && 'Escape' !== e.key ) {
			return;
		}
		handleKey( e );
	} );

	/* ------------------------------------------------------------------ */
	/* Saving.                                                              */
	/* ------------------------------------------------------------------ */

	var statusEl = $( '#lkbb-status' );
	function setStatus( text ) {
		statusEl.textContent = text;
		statusEl.classList.toggle( 'is-dirty', S.dirty );
	}

	function updatePublishLabel() {
		$( '[data-action="publish"]' ).textContent = 'publish' === S.status ? t( 'update' ) : t( 'publish' );
	}

	var saving = false;
	function save( mode ) {
		if ( saving ) {
			return Promise.resolve();
		}
		saving = true;
		setStatus( t( 'saving' ) );
		$$( '[data-action="publish"], [data-action="save-draft"]' ).forEach( function ( b ) {
			b.disabled = true;
		} );
		var data = { tree: S.tree, title: $( '#lkbb-title' ).value, status: mode, preview: { type: S.context.type, id: String( S.context.id || 0 ) } };
		return api( 'templates/' + S.tid, data ).then( function ( res ) {
			S.status = res.status;
			S.dirty = false;
			S.autosaveDirty = false;
			try {
				window.localStorage.removeItem( BACKUP_KEY );
			} catch ( e ) {}
			updatePublishLabel();
			setStatus( t( 'saved' ) );
			M.toast && M.toast( 'publish' === mode ? t( 'published' ) : t( 'draftSaved' ) );
		} ).catch( function ( e ) {
			setStatus( t( 'unsaved' ) );
			M.toast && M.toast( t( 'error' ) + ' (' + e.message + ')', true );
		} ).then( function () {
			saving = false;
			$$( '[data-action="publish"], [data-action="save-draft"]' ).forEach( function ( b ) {
				b.disabled = false;
			} );
		} );
	}

	setInterval( function () {
		if ( ! S.autosaveDirty || saving ) {
			return;
		}
		S.autosaveDirty = false;
		api( 'templates/' + S.tid + '/autosave', { tree: S.tree } ).then( function () {
			var d = new Date();
			setStatus( t( 'autosaved' ) + ' ' + ( '0' + d.getHours() ).slice( -2 ) + ':' + ( '0' + d.getMinutes() ).slice( -2 ) );
		} ).catch( function () {
			S.autosaveDirty = true;
		} );
	}, 20000 );

	window.addEventListener( 'beforeunload', function ( e ) {
		if ( S.dirty ) {
			e.preventDefault();
			e.returnValue = t( 'leave' );
			return t( 'leave' );
		}
	} );

	/* ------------------------------------------------------------------ */
	/* Globals and starters.                                                */
	/* ------------------------------------------------------------------ */

	function globalsCss() {
		var vars = '';
		( B.globals.colors || [] ).forEach( function ( c ) {
			vars += '--lkbb-c-' + c.id + ':' + ( Css.cleanColor( c.value ) || 'transparent' ) + ';';
		} );
		( B.globals.fonts || [] ).forEach( function ( f ) {
			vars += '--lkbb-f-' + f.id + ':' + ( f.family || 'inherit' ) + ';';
		} );
		return ':root{' + vars + '}';
	}

	function openGlobals() {
		var body = $( '#lkbb-globals-body' );
		var g = clone( B.globals );
		var draw = function () {
			body.innerHTML = '';
			body.appendChild( el( 'p', { 'class': 'lekhana-help', text: t( 'globalsHelp' ) } ) );
			body.appendChild( el( 'h3', { text: t( 'globalColors' ) } ) );
			var list = el( 'div', { 'class': 'lkbb-glist' } );
			g.colors.forEach( function ( c, i ) {
				var name = el( 'input', { type: 'text', 'class': 'lkbb-input', value: c.name, 'aria-label': 'Name' } );
				name.addEventListener( 'input', function () {
					c.name = name.value;
				} );
				var col = el( 'input', { type: 'color', value: /^#[0-9a-f]{6}$/i.test( c.value ) ? c.value : '#000000', 'aria-label': t( 'color' ) } );
				var txt = el( 'input', { type: 'text', 'class': 'lkbb-input lkbb-input--code', value: c.value, 'aria-label': t( 'color' ) } );
				col.addEventListener( 'input', function () {
					c.value = col.value;
					txt.value = col.value;
				} );
				txt.addEventListener( 'input', function () {
					c.value = txt.value;
				} );
				var rm = el( 'button', { type: 'button', 'class': 'lkbb-iconbtn lkbb-iconbtn--sm', title: t( 'remove2' ), text: '×' } );
				rm.addEventListener( 'click', function () {
					g.colors.splice( i, 1 );
					draw();
				} );
				list.appendChild( el( 'div', { 'class': 'lkbb-grow' }, [ col, name, txt, rm ] ) );
			} );
			body.appendChild( list );
			var add = el( 'button', { type: 'button', 'class': 'button', text: '+ ' + t( 'addColor' ) } );
			add.addEventListener( 'click', function () {
				g.colors.push( { id: 'c' + uid().slice( 0, 5 ), name: t( 'newColor' ), value: '#888888' } );
				draw();
			} );
			body.appendChild( add );
			body.appendChild( el( 'h3', { text: t( 'globalFonts' ) } ) );
			g.fonts.forEach( function ( f ) {
				var sel = el( 'select', { 'class': 'lkbb-input', 'aria-label': f.name } );
				Object.keys( B.fonts ).forEach( function ( k ) {
					if ( 0 !== k.indexOf( 'global:' ) ) {
						sel.appendChild( el( 'option', { value: k, text: B.fonts[ k ] } ) );
					}
				} );
				sel.value = f.family;
				sel.addEventListener( 'change', function () {
					f.family = sel.value;
				} );
				body.appendChild( el( 'div', { 'class': 'lkbb-grow' }, [ el( 'span', { 'class': 'lkbb-grow__name', text: f.name } ), sel ] ) );
			} );
		};
		draw();
		body.__globals = g;
		M.modal( 'lkbb-modal-globals', true );
	}

	function saveGlobals() {
		var g = $( '#lkbb-globals-body' ).__globals;
		api( 'globals', g ).then( function ( res ) {
			B.globals = res.globals;
			B.fonts = res.fonts;
			Ctl.setup( { i18n: i18n, globals: B.globals, fonts: B.fonts, icons: B.icons, rest: B.rest, nonce: B.nonce, bgPositions: B.bgPositions } );
			if ( S.frame && S.frame.setGlobals ) {
				S.frame.setGlobals( globalsCss() );
			}
			M.modal( 'lkbb-modal-globals', false );
			M.toast && M.toast( t( 'globalsSaved' ) );
			drawPanel();
		} ).catch( function ( e ) {
			M.toast && M.toast( e.message, true );
		} );
	}

	function openStarters() {
		var body = $( '#lkbb-starters-body' );
		body.innerHTML = '';
		body.appendChild( el( 'p', { 'class': 'lekhana-help', text: t( 'startersHelp' ) } ) );
		var grid = el( 'div', { 'class': 'lkbb-sgrid' } );
		( B.starters || [] ).filter( function ( s ) {
			return s.kind === S.kind;
		} ).forEach( function ( s ) {
			var card = el( 'div', { 'class': 'lkbb-scard' } );
			card.appendChild( wireframe( s.tree ) );
			card.appendChild( el( 'strong', { text: s.title } ) );
			card.appendChild( el( 'p', { 'class': 'lkbb-muted', text: s.desc } ) );
			var b = el( 'button', { type: 'button', 'class': 'button button-primary', text: t( 'insert' ) } );
			b.addEventListener( 'click', function () {
				var tree = normalize( clone( s.tree ) );
				remember();
				tree.content.forEach( function ( n ) {
					S.tree.content.push( reId( n ) );
				} );
				if ( ! Object.keys( S.tree.settings ).length ) {
					S.tree.settings = tree.settings;
				}
				touched();
				renderAll( 0 );
				M.modal( 'lkbb-modal-starters', false );
			} );
			card.appendChild( b );
			grid.appendChild( card );
		} );
		body.appendChild( grid );
		M.modal( 'lkbb-modal-starters', true );
	}

	// Small schematic picture of a tree (sections as rows, columns as boxes, widgets as lines).
	function wireframe( tree ) {
		var box = el( 'div', { 'class': 'lkbb-wire', 'aria-hidden': 'true' } );
		( tree.content || [] ).slice( 0, 7 ).forEach( function ( sec ) {
			var row = el( 'div', { 'class': 'lkbb-wire__row' } );
			var bg = sec.settings && sec.settings.bg && sec.settings.bg.color;
			if ( bg && /^#/.test( bg ) ) {
				row.style.background = bg;
			}
			( sec.children || [] ).forEach( function ( col ) {
				var c = el( 'div', { 'class': 'lkbb-wire__col' } );
				var w = col.settings && col.settings.width;
				c.style.flex = w ? '0 0 ' + w : '1 1 0';
				( col.children || [] ).slice( 0, 5 ).forEach( function ( wd ) {
					c.appendChild( el( 'span', { 'class': 'lkbb-wire__w lkbb-wire__w--' + ( wd.widget || 'section' ) } ) );
				} );
				row.appendChild( c );
			} );
			box.appendChild( row );
		} );
		return box;
	}

	/* ------------------------------------------------------------------ */
	/* Preview context.                                                     */
	/* ------------------------------------------------------------------ */

	function fillContexts() {
		var sel = $( '#lkbb-context' );
		sel.innerHTML = '';
		( B.contexts || [] ).forEach( function ( c ) {
			sel.appendChild( el( 'option', { value: c[ 0 ] + ':' + c[ 1 ], text: c[ 2 ] } ) );
		} );
		sel.value = S.context.type + ':' + ( S.context.id || 0 );
		if ( sel.selectedIndex < 0 ) {
			sel.selectedIndex = 0;
		}
		sel.addEventListener( 'change', function () {
			var parts = sel.value.split( ':' );
			S.context = { type: parts[ 0 ], id: parseInt( parts[ 1 ], 10 ) || 0 };
			loadFrame();
		} );
		var prev = $( '#lkbb-open-preview' );
		if ( B.previewUrl ) {
			prev.href = B.previewUrl;
		} else {
			prev.hidden = true;
		}
	}

	function loadFrame() {
		$( '#lkbb-frame-cover' ).hidden = false;
		S.frame = null;
		api( 'frame-url?template_id=' + S.tid + '&type=' + encodeURIComponent( S.context.type ) + '&id=' + ( S.context.id || 0 ) ).then( function ( res ) {
			frameEl.src = res.url;
		} ).catch( function () {
			frameEl.src = B.frameUrl;
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Public API for the canvas.                                           */
	/* ------------------------------------------------------------------ */

	var inlineTimer = null;
	window.LKBPEditor = {
		frameReady: function ( frameApi ) {
			S.frame = frameApi;
			renderAll( 0 );
		},
		labelOf: labelOf,
		select: function ( id ) {
			select( id );
		},
		hoverFromFrame: function ( id ) {
			if ( ! S.navOpen ) {
				return;
			}
			$$( '.lkbb-nav__item.is-hover', navTree ).forEach( function ( x ) {
				x.classList.remove( 'is-hover' );
			} );
			var li = id ? navTree.querySelector( '[data-id="' + id + '"]' ) : null;
			if ( li ) {
				li.classList.add( 'is-hover' );
			}
		},
		moveNode: moveNode,
		duplicate: duplicateNode,
		remove: removeNode,
		addColumn: addColumn,
		openStructure: openStructure,
		focusWidgets: function ( colId ) {
			S.selected = colId;
			if ( S.frame ) {
				S.frame.select( colId );
			}
			S.panel = 'widgets';
			S.insertTarget = colId;
			drawPanel();
		},
		resizeColumns: function ( a, b, wa, wb, live ) {
			var na = find( a ), nb = find( b );
			if ( ! na || ! nb ) {
				return;
			}
			var key = 'width' + DEVICES[ S.device ];
			remember( 'resize:' + a + ':' + b + ':' + S.device );
			na.node.settings[ key ] = wa + '%';
			nb.node.settings[ key ] = wb + '%';
			touched();
			renderCss();
			if ( ! live && S.selected === a ) {
				drawPanel();
			}
		},
		inlineEdit: function ( id, value ) {
			var f = find( id );
			if ( ! f || ! B.widgets[ f.node.widget ] ) {
				return;
			}
			setSetting( id, B.widgets[ f.node.widget ].inline || 'text', value, { live: true, noRender: true } );
			clearTimeout( inlineTimer );
		},
		inlineDone: function ( id ) {
			renderElement( id, 0 );
			if ( S.selected === id ) {
				drawPanel();
			}
		},
		contextMenu: contextMenu,
		handleKey: handleKey
	};

	/* ------------------------------------------------------------------ */
	/* Top bar and start.                                                   */
	/* ------------------------------------------------------------------ */

	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-action]' );
		if ( ! b || ! $( '#lkbb-editor' ).contains( b ) ) {
			return;
		}
		switch ( b.getAttribute( 'data-action' ) ) {
			case 'undo':
				undo();
				break;
			case 'redo':
				redo();
				break;
			case 'navigator':
				toggleNavigator();
				break;
			case 'page':
				select( '__page' );
				break;
			case 'globals':
				openGlobals();
				break;
			case 'save-globals':
				saveGlobals();
				break;
			case 'starters':
				openStarters();
				break;
			case 'widgets':
				S.selected = null;
				S.panel = 'widgets';
				if ( S.frame ) {
					S.frame.select( null );
				}
				drawPanel();
				break;
			case 'save-draft':
				save( 'draft' );
				break;
			case 'publish':
				save( 'publish' );
				break;
			case 'restore':
				restoreBackup( true );
				break;
			case 'discard':
				restoreBackup( false );
				break;
		}
	} );

	$$( '.lkbb-devices [data-device]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			setDevice( b.getAttribute( 'data-device' ) );
		} );
	} );

	$( '#lkbb-title' ).addEventListener( 'input', function () {
		S.dirty = true;
		S.autosaveDirty = true;
		setStatus( t( 'unsaved' ) );
	} );

	var pendingBackup = null;
	function checkBackup() {
		var b = load( BACKUP_KEY );
		if ( ! b || ! b.tree ) {
			return;
		}
		var serverTime = Math.max( ( B.template.saved || 0 ), ( B.template.modified || 0 ) ) * 1000;
		if ( b.time <= serverTime || JSON.stringify( normalize( b.tree ) ) === JSON.stringify( S.tree ) ) {
			try {
				window.localStorage.removeItem( BACKUP_KEY );
			} catch ( e ) {}
			return;
		}
		pendingBackup = b;
		var box = $( '#lkbb-restore' );
		$( '#lkbb-restore-title' ).textContent = t( 'restoreTitle' );
		$( '#lkbb-restore-text' ).textContent = t( 'restoreText' ).replace( '%s', new Date( b.time ).toLocaleString() );
		box.querySelector( '[data-action="restore"]' ).textContent = t( 'restore' );
		box.querySelector( '[data-action="discard"]' ).textContent = t( 'discard' );
		box.hidden = false;
	}

	function restoreBackup( yes ) {
		$( '#lkbb-restore' ).hidden = true;
		if ( yes && pendingBackup ) {
			remember();
			S.tree = normalize( pendingBackup.tree );
			if ( pendingBackup.title ) {
				$( '#lkbb-title' ).value = pendingBackup.title;
			}
			afterBigChange();
		} else {
			try {
				window.localStorage.removeItem( BACKUP_KEY );
			} catch ( e ) {}
		}
		pendingBackup = null;
	}

	// Start.
	B.advWidget = B.advWidget || [];
	cssCfg.advWidget = B.advWidget;
	updatePublishLabel();
	updateUndo();
	fillContexts();
	drawPanel();
	setStatus( B.template.saved && B.template.saved > B.template.modified ? t( 'autosaved' ) : t( 'saved' ) );
	frameEl.src = B.frameUrl;
	checkBackup();
	window.LKBPEditor._state = S;
}() );
