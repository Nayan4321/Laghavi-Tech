/**
 * Lekhana Blogger Pro – layout builder library screen (list, starters, new, import/export, "use on my site").
 */
( function () {
	'use strict';

	var L = window.lkbpLibrary;
	var M = window.lekhana || {};
	if ( ! L ) {
		return;
	}
	var $ = function ( s, c ) {
		return ( c || document ).querySelector( s );
	};
	var $$ = function ( s, c ) {
		return Array.prototype.slice.call( ( c || document ).querySelectorAll( s ) );
	};
	var t = function ( k ) {
		return L.i18n[ k ] || k;
	};
	var toast = function ( msg, bad ) {
		if ( M.toast ) {
			M.toast( msg, bad );
		}
	};
	var modal = function ( id, on ) {
		if ( M.modal ) {
			M.modal( id, on );
		} else {
			document.getElementById( id ).classList.toggle( 'is-open', on );
		}
	};

	function el( tag, attrs, kids ) {
		var n = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			if ( 'text' === k ) {
				n.textContent = attrs[ k ];
			} else if ( 'class' === k ) {
				n.className = attrs[ k ];
			} else if ( 'hidden' === k ) {
				n.hidden = !! attrs[ k ];
			} else {
				n.setAttribute( k, attrs[ k ] );
			}
		} );
		( kids || [] ).forEach( function ( c ) {
			if ( c ) {
				n.appendChild( 'string' === typeof c ? document.createTextNode( c ) : c );
			}
		} );
		return n;
	}

	function api( path, data, method ) {
		var opts = { method: method || ( data ? 'POST' : 'GET' ), credentials: 'same-origin', headers: { 'X-WP-Nonce': L.nonce } };
		if ( data ) {
			opts.headers[ 'Content-Type' ] = 'application/json';
			opts.body = JSON.stringify( data );
		}
		return fetch( L.rest + path, opts ).then( function ( r ) {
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

	var state = { items: L.items || [], kind: '', tab: 'mine' };

	// Schematic picture of a template.
	function wireframe( tree ) {
		var box = el( 'div', { 'class': 'lkbb-wire', 'aria-hidden': 'true' } );
		var content = tree && tree.content ? tree.content : [];
		if ( ! content.length ) {
			box.appendChild( el( 'span', { 'class': 'lkbb-wire__empty', text: t( 'emptySection' ) } ) );
			return box;
		}
		content.slice( 0, 7 ).forEach( function ( sec ) {
			var row = el( 'div', { 'class': 'lkbb-wire__row' } );
			var bg = sec.settings && sec.settings.bg && sec.settings.bg.color;
			if ( bg && /^#[0-9a-f]{3,8}$/i.test( bg ) ) {
				row.style.background = bg;
			}
			( sec.children || [] ).forEach( function ( col ) {
				var c = el( 'div', { 'class': 'lkbb-wire__col' } );
				var w = col.settings && col.settings.width;
				c.style.flex = w && /^[\d.]+%$/.test( w ) ? '0 0 ' + w : '1 1 0';
				( col.children || [] ).slice( 0, 5 ).forEach( function ( wd ) {
					c.appendChild( el( 'span', { 'class': 'lkbb-wire__w lkbb-wire__w--' + String( wd.widget || 'section' ).replace( /[^a-z0-9_]/g, '' ) } ) );
				} );
				row.appendChild( c );
			} );
			box.appendChild( row );
		} );
		return box;
	}

	function drawMine() {
		var grid = $( '#lkbb-mine' );
		grid.innerHTML = '';
		var list = state.items.filter( function ( it ) {
			return ! state.kind || it.kind === state.kind;
		} );
		$( '#lkbb-mine-empty' ).hidden = !! list.length;
		list.forEach( function ( it ) {
			var card = el( 'article', { 'class': 'lkbb-lib-card lekhana-card', 'data-id': it.id } );
			var thumb = el( 'a', { 'class': 'lkbb-lib-card__thumb', href: it.edit, 'aria-label': t( 'edit' ) + ': ' + it.title } );
			thumb.appendChild( wireframe( it.tree ) );
			card.appendChild( thumb );
			var head = el( 'div', { 'class': 'lkbb-lib-card__head' } );
			head.appendChild( el( 'h3', { 'class': 'lkbb-lib-card__title' }, [ el( 'a', { href: it.edit, text: it.title || '—' } ) ] ) );
			head.appendChild( el( 'span', { 'class': 'lkbb-badge lkbb-badge--' + it.kind, text: L.kinds[ it.kind ] || it.kind } ) );
			card.appendChild( head );
			var meta = el( 'p', { 'class': 'lkbb-lib-card__meta' } );
			meta.appendChild( el( 'span', { 'class': 'lkbb-status lkbb-status--' + it.status, text: 'publish' === it.status ? t( 'published' ) : t( 'draft' ) } ) );
			if ( it.draft && it.draft > it.modified ) {
				meta.appendChild( el( 'span', { 'class': 'lkbb-muted', text: ' · ' + t( 'unsavedDraft' ) } ) );
			}
			card.appendChild( meta );
			var used = ( it.used || [] ).slice();
			if ( it.posts ) {
				used.push( t( 'postsUsing' ).replace( '%d', it.posts ) );
			}
			card.appendChild( el( 'p', { 'class': 'lkbb-lib-card__used' + ( used.length ? ' is-used' : '' ), text: used.length ? t( 'usedFor' ) + ' ' + used.join( ', ' ) : t( 'notUsed' ) } ) );
			var acts = el( 'div', { 'class': 'lkbb-lib-card__acts' } );
			acts.appendChild( el( 'a', { 'class': 'button button-primary', href: it.edit, text: t( 'edit' ) } ) );
			acts.appendChild( el( 'button', { type: 'button', 'class': 'button', 'data-act': 'assign', text: t( 'use' ) } ) );
			acts.appendChild( el( 'button', { type: 'button', 'class': 'button-link', 'data-act': 'duplicate', text: t( 'duplicate' ) } ) );
			acts.appendChild( el( 'button', { type: 'button', 'class': 'button-link', 'data-act': 'export', text: t( 'export' ) } ) );
			acts.appendChild( el( 'button', { type: 'button', 'class': 'button-link lkbb-danger', 'data-act': 'delete', text: t( 'delete' ) } ) );
			card.appendChild( acts );
			grid.appendChild( card );
		} );
	}

	function drawStarters() {
		var box = $( '#lkbb-starters' );
		box.innerHTML = '';
		Object.keys( L.kinds ).forEach( function ( kind ) {
			if ( state.kind && state.kind !== kind ) {
				return;
			}
			var list = L.starters.filter( function ( s ) {
				return s.kind === kind;
			} );
			if ( ! list.length ) {
				return;
			}
			box.appendChild( el( 'h2', { 'class': 'lkbb-lib-h', text: L.kinds[ kind ] } ) );
			var grid = el( 'div', { 'class': 'lkbb-lib-grid' } );
			list.forEach( function ( s ) {
				var card = el( 'article', { 'class': 'lkbb-lib-card lekhana-card lkbb-lib-card--starter' } );
				card.appendChild( el( 'div', { 'class': 'lkbb-lib-card__thumb' }, [ wireframe( s.tree ) ] ) );
				card.appendChild( el( 'div', { 'class': 'lkbb-lib-card__head' }, [ el( 'h3', { 'class': 'lkbb-lib-card__title', text: s.title } ) ] ) );
				card.appendChild( el( 'p', { 'class': 'lkbb-lib-card__meta lkbb-muted', text: s.desc } ) );
				var b = el( 'button', { type: 'button', 'class': 'button button-primary', 'data-starter': s.key, text: t( 'useThis' ) } );
				card.appendChild( el( 'div', { 'class': 'lkbb-lib-card__acts' }, [ b ] ) );
				grid.appendChild( card );
			} );
			box.appendChild( grid );
		} );
	}

	function draw() {
		$$( '.lkbb-lib-panel' ).forEach( function ( p ) {
			p.hidden = p.getAttribute( 'data-panel' ) !== state.tab;
		} );
		$$( '.lkbb-library .lekhana-tabs [data-tab]' ).forEach( function ( a ) {
			a.classList.toggle( 'is-active', a.getAttribute( 'data-tab' ) === state.tab );
			a.setAttribute( 'aria-current', a.getAttribute( 'data-tab' ) === state.tab ? 'page' : 'false' );
		} );
		$$( '.lkbb-lib-filter [data-kind]' ).forEach( function ( b ) {
			var on = b.getAttribute( 'data-kind' ) === state.kind;
			b.classList.toggle( 'is-active', on );
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		} );
		if ( 'mine' === state.tab ) {
			drawMine();
		} else {
			drawStarters();
		}
	}

	function go( url ) {
		window.location.href = url;
	}

	/* New template. */
	function fillStart() {
		var kind = ( $( 'input[name="lkbb-new-kind"]:checked' ) || {} ).value || 'archive';
		var sel = $( '#lkbb-new-start' );
		sel.innerHTML = '';
		sel.appendChild( el( 'option', { value: '', text: '— ' + t( 'emptySection' ) + ' —' } ) );
		L.starters.filter( function ( s ) {
			return s.kind === kind;
		} ).forEach( function ( s ) {
			sel.appendChild( el( 'option', { value: s.key, text: s.title } ) );
		} );
	}

	function openNew() {
		if ( state.kind ) {
			var r = $( 'input[name="lkbb-new-kind"][value="' + state.kind + '"]' );
			if ( r ) {
				r.checked = true;
			}
		}
		fillStart();
		modal( 'lkbb-new', true );
		setTimeout( function () {
			$( '#lkbb-new-name' ).focus();
		}, 30 );
	}

	function create( data, btn ) {
		if ( btn ) {
			btn.disabled = true;
			btn.dataset.label = btn.textContent;
			btn.textContent = t( 'creating' );
		}
		return api( 'templates', data ).then( function ( res ) {
			go( res.edit );
		} ).catch( function ( e ) {
			toast( e.message, true );
			if ( btn ) {
				btn.disabled = false;
				btn.textContent = btn.dataset.label;
			}
		} );
	}

	/* Use on my site. */
	function openAssign( it ) {
		var body = $( '#lkbb-assign-body' );
		body.innerHTML = '';
		var add = function ( title, help, control, onUse ) {
			var row = el( 'div', { 'class': 'lkbb-assign-row' } );
			var txt = el( 'div', { 'class': 'lkbb-assign-row__txt' }, [ el( 'strong', { text: title } ), help ? el( 'p', { 'class': 'lkbb-muted', text: help } ) : null ] );
			row.appendChild( txt );
			if ( control ) {
				row.appendChild( control );
			}
			var b = el( 'button', { type: 'button', 'class': 'button button-primary', text: t( 'use' ) } );
			b.addEventListener( 'click', function () {
				var payload = onUse();
				if ( ! payload ) {
					return;
				}
				b.disabled = true;
				api( 'templates/' + it.id + '/assign', payload ).then( function ( res ) {
					toast( t( 'done' ) );
					replaceItem( res.template );
					modal( 'lkbb-assign', false );
				} ).catch( function ( e ) {
					toast( e.message, true );
				} ).then( function () {
					b.disabled = false;
				} );
			} );
			row.appendChild( b );
			body.appendChild( row );
		};
		if ( 'archive' === it.kind ) {
			add( L.i18n.asBlog || 'Blog and all archive pages', L.i18n.asBlogHelp || '', null, function () {
				return { as: 'blog' };
			} );
			var cat = el( 'select', { 'class': 'lkbb-assign-select', 'aria-label': 'Category' } );
			cat.appendChild( el( 'option', { value: '', text: '—' } ) );
			( L.cats || [] ).forEach( function ( c ) {
				cat.appendChild( el( 'option', { value: c[ 0 ], text: c[ 1 ] } ) );
			} );
			add( L.i18n.asCategory || 'One category', '', cat, function () {
				if ( ! cat.value ) {
					toast( t( 'pickCat' ), true );
					return null;
				}
				return { as: 'category', term_id: parseInt( cat.value, 10 ) };
			} );
		} else if ( 'single' === it.kind ) {
			add( L.i18n.asSingle || 'All articles', L.i18n.asSingleHelp || '', null, function () {
				return { as: 'single_default' };
			} );
			var picker = postPicker();
			add( L.i18n.asPosts || 'Chosen articles', '', picker.box, function () {
				var ids = picker.ids();
				if ( ! ids.length ) {
					toast( t( 'pickPosts' ), true );
					return null;
				}
				return { as: 'posts', ids: ids };
			} );
		} else {
			add( L.i18n.asCard || 'Cards in blog lists', L.i18n.asCardHelp || '', null, function () {
				return { as: 'card_default' };
			} );
		}
		modal( 'lkbb-assign', true );
	}

	function postPicker() {
		var chosen = {};
		var box = el( 'div', { 'class': 'lkbb-picker' } );
		var input = el( 'input', { type: 'search', 'class': 'lkbb-picker__q', placeholder: L.i18n.searchPosts || '…', 'aria-label': L.i18n.searchPosts || 'Search' } );
		var results = el( 'ul', { 'class': 'lkbb-picker__res' } );
		var chips = el( 'div', { 'class': 'lkbb-picker__chips' } );
		box.appendChild( chips );
		box.appendChild( input );
		box.appendChild( results );
		var drawChips = function () {
			chips.innerHTML = '';
			Object.keys( chosen ).forEach( function ( id ) {
				var c = el( 'button', { type: 'button', 'class': 'lkbb-chip', text: chosen[ id ] + ' ×' } );
				c.addEventListener( 'click', function () {
					delete chosen[ id ];
					drawChips();
				} );
				chips.appendChild( c );
			} );
		};
		var timer;
		var search = function () {
			api( 'search?what=post&q=' + encodeURIComponent( input.value ) ).then( function ( list ) {
				results.innerHTML = '';
				list.forEach( function ( p ) {
					var li = el( 'li' );
					var b = el( 'button', { type: 'button', text: p.label + ( p.note ? ' — ' + p.note : '' ) } );
					b.addEventListener( 'click', function () {
						chosen[ p.id ] = p.label;
						drawChips();
					} );
					li.appendChild( b );
					results.appendChild( li );
				} );
			} ).catch( function () {} );
		};
		input.addEventListener( 'input', function () {
			clearTimeout( timer );
			timer = setTimeout( search, 250 );
		} );
		search();
		return {
			box: box,
			ids: function () {
				return Object.keys( chosen ).map( Number );
			}
		};
	}

	function replaceItem( item ) {
		if ( ! item ) {
			return;
		}
		var found = false;
		state.items = state.items.map( function ( it ) {
			if ( it.id === item.id ) {
				found = true;
				return item;
			}
			return it;
		} );
		if ( ! found ) {
			state.items.unshift( item );
		}
		draw();
	}

	function itemOf( node ) {
		var card = node.closest( '[data-id]' );
		var id = card ? parseInt( card.getAttribute( 'data-id' ), 10 ) : 0;
		return state.items.filter( function ( it ) {
			return it.id === id;
		} )[ 0 ];
	}

	function slug( s ) {
		return String( s || 'template' ).toLowerCase().replace( /[^a-z0-9]+/g, '-' ).replace( /^-|-$/g, '' ) || 'template';
	}

	document.addEventListener( 'click', function ( e ) {
		var tab = e.target.closest( '.lkbb-library .lekhana-tabs [data-tab]' );
		if ( tab ) {
			e.preventDefault();
			state.tab = tab.getAttribute( 'data-tab' );
			draw();
			return;
		}
		var kindBtn = e.target.closest( '.lkbb-lib-filter [data-kind]' );
		if ( kindBtn ) {
			state.kind = kindBtn.getAttribute( 'data-kind' );
			draw();
			return;
		}
		var act = e.target.closest( '[data-action]' );
		if ( act && act.closest( '.lkbb-library' ) ) {
			var a = act.getAttribute( 'data-action' );
			if ( 'new' === a ) {
				openNew();
			} else if ( 'show-starters' === a ) {
				state.tab = 'starters';
				draw();
			} else if ( 'create' === a ) {
				var kind = ( $( 'input[name="lkbb-new-kind"]:checked' ) || {} ).value || 'archive';
				var data = { title: $( '#lkbb-new-name' ).value.trim(), kind: kind };
				if ( $( '#lkbb-new-start' ).value ) {
					data.starter = $( '#lkbb-new-start' ).value;
				}
				create( data, act );
			}
			return;
		}
		var st = e.target.closest( '[data-starter]' );
		if ( st ) {
			create( { starter: st.getAttribute( 'data-starter' ) }, st );
			return;
		}
		var b = e.target.closest( '[data-act]' );
		if ( ! b ) {
			return;
		}
		var it = itemOf( b );
		if ( ! it ) {
			return;
		}
		var what = b.getAttribute( 'data-act' );
		if ( 'assign' === what ) {
			openAssign( it );
		} else if ( 'duplicate' === what ) {
			b.disabled = true;
			api( 'templates/' + it.id + '/duplicate', {} ).then( function ( res ) {
				replaceItem( res );
				toast( t( 'done' ) );
			} ).catch( function ( err ) {
				toast( err.message, true );
			} ).then( function () {
				b.disabled = false;
			} );
		} else if ( 'export' === what ) {
			api( 'templates/' + it.id + '/export' ).then( function ( res ) {
				var blob = new Blob( [ JSON.stringify( res, null, 2 ) ], { type: 'application/json' } );
				var url = URL.createObjectURL( blob );
				var link = el( 'a', { href: url, download: 'lekhana-' + slug( it.title ) + '.json' } );
				document.body.appendChild( link );
				link.click();
				link.remove();
				setTimeout( function () {
					URL.revokeObjectURL( url );
				}, 1000 );
			} ).catch( function ( err ) {
				toast( err.message, true );
			} );
		} else if ( 'delete' === what ) {
			if ( ! window.confirm( t( 'confirmDel' ) ) ) {
				return;
			}
			api( 'templates/' + it.id, null, 'DELETE' ).then( function () {
				state.items = state.items.filter( function ( x ) {
					return x.id !== it.id;
				} );
				draw();
				toast( t( 'done' ) );
			} ).catch( function ( err ) {
				toast( err.message, true );
			} );
		}
	} );

	$$( 'input[name="lkbb-new-kind"]' ).forEach( function ( r ) {
		r.addEventListener( 'change', fillStart );
	} );

	var imp = $( '#lkbb-import' );
	if ( imp ) {
		imp.addEventListener( 'change', function () {
			var file = imp.files && imp.files[ 0 ];
			if ( ! file ) {
				return;
			}
			file.text().then( function ( txt ) {
				var data;
				try {
					data = JSON.parse( txt );
				} catch ( err ) {
					toast( t( 'badFile' ), true );
					return;
				}
				return api( 'import', data ).then( function ( res ) {
					replaceItem( res );
					state.tab = 'mine';
					draw();
					toast( t( 'imported' ) );
				} );
			} ).catch( function ( err ) {
				toast( err.message || t( 'badFile' ), true );
			} ).then( function () {
				imp.value = '';
			} );
		} );
	}

	if ( '#starters' === window.location.hash ) {
		state.tab = 'starters';
	}
	draw();
}() );
