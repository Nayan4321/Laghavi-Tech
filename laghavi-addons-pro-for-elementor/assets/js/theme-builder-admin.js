/* Laghavi Addons Pro – Theme Builder settings box: condition rows and the item picker. No libraries. */
( function () {
	'use strict';
	var cfg = window.lgaepThemeBuilder || {};
	var i18n = cfg.i18n || {};

	function qsa( root, sel ) {
		return Array.prototype.slice.call( root.querySelectorAll( sel ) );
	}

	/** What a row's IDs are: [ object, sub ] for its kind and sub-choice. */
	function idObject( row ) {
		var kind = row.querySelector( '.lgaep-tb-cond__kind' ).value;
		var sub = row.querySelector( '.lgaep-tb-cond__sub[data-for="' + kind + '"]' );
		var v = sub ? sub.value : '';
		if ( 'singular' === kind ) {
			return [ 'post', v ];
		}
		if ( 'in_term' === kind ) {
			return [ 'term', v ];
		}
		if ( 'by_author' === kind || ( 'archive' === kind && 'author' === v ) ) {
			return [ 'user', '' ];
		}
		if ( 'archive' === kind && 0 === v.indexOf( 'tax:' ) ) {
			return [ 'term', v.slice( 4 ) ];
		}
		return [ '', '' ];
	}

	/** Show the parts of a row that fit its kind. */
	function syncRow( row ) {
		var kind = row.querySelector( '.lgaep-tb-cond__kind' ).value;
		qsa( row, '.lgaep-tb-cond__sub' ).forEach( function ( s ) {
			var on = s.getAttribute( 'data-for' ) === kind;
			s.hidden = ! on;
			s.disabled = ! on;
		} );
		var pick = row.querySelector( '.lgaep-tb-pick' );
		var o = idObject( row );
		if ( pick.getAttribute( 'data-object' ) !== o[ 0 ] || pick.getAttribute( 'data-sub' ) !== o[ 1 ] ) {
			pick.querySelector( '.lgaep-tb-pick__chips' ).innerHTML = '';
			pick.querySelector( '.lgaep-tb-pick__search' ).value = '';
			closeResults( pick );
		}
		pick.setAttribute( 'data-object', o[ 0 ] );
		pick.setAttribute( 'data-sub', o[ 1 ] );
		pick.hidden = ! o[ 0 ];
	}

	/** Offer only the kinds that fit the template type. */
	function syncType( box ) {
		var type = box.querySelector( '#lgaep-tb-type' ).value;
		var allowed = ( cfg.kinds && cfg.kinds[ type ] ) || [];
		qsa( box, '.lgaep-tb-cond' ).forEach( function ( row ) {
			var kind = row.querySelector( '.lgaep-tb-cond__kind' );
			qsa( kind, 'option' ).forEach( function ( o ) {
				var ok = allowed.indexOf( o.value ) !== -1;
				o.hidden = ! ok;
				o.disabled = ! ok;
			} );
			if ( allowed.length && allowed.indexOf( kind.value ) === -1 ) {
				kind.value = allowed[ allowed.length > 1 ? 1 : 0 ];
			}
			syncRow( row );
		} );
	}

	function closeResults( pick ) {
		var list = pick.querySelector( '.lgaep-tb-pick__results' );
		list.hidden = true;
		list.innerHTML = '';
		pick.querySelector( '.lgaep-tb-pick__search' ).removeAttribute( 'aria-activedescendant' );
	}

	function addChip( pick, id, label ) {
		id = parseInt( id, 10 );
		if ( ! id ) {
			return;
		}
		var chips = pick.querySelector( '.lgaep-tb-pick__chips' );
		if ( chips.querySelector( 'input[value="' + id + '"]' ) ) {
			return;
		}
		var row = pick.closest( '.lgaep-tb-cond' );
		var name = row.querySelector( '.lgaep-tb-cond__mode' ).name.replace( /\[mode\]$/, '[ids][]' );
		var li = document.createElement( 'li' );
		li.className = 'lgaep-tb-pick__chip';
		var span = document.createElement( 'span' );
		span.textContent = label || '#' + id;
		var input = document.createElement( 'input' );
		input.type = 'hidden';
		input.name = name;
		input.value = String( id );
		var x = document.createElement( 'button' );
		x.type = 'button';
		x.className = 'lgaep-tb-pick__x';
		x.setAttribute( 'aria-label', i18n.remove || 'Remove' );
		x.textContent = '×';
		li.appendChild( span );
		li.appendChild( input );
		li.appendChild( x );
		chips.appendChild( li );
	}

	function decode( html ) {
		var t = document.createElement( 'textarea' );
		t.innerHTML = html || '';
		return t.value;
	}

	function endpoint( pick, q ) {
		var object = pick.getAttribute( 'data-object' );
		var sub = pick.getAttribute( 'data-sub' );
		var s = encodeURIComponent( q );
		if ( 'post' === object ) {
			return 'wp/v2/search?type=post&per_page=10&search=' + s + ( sub && 'any' !== sub ? '&subtype=' + encodeURIComponent( sub ) : '' );
		}
		if ( 'term' === object ) {
			var base = cfg.taxRest && cfg.taxRest[ sub ];
			return base ? 'wp/v2/' + base + '?per_page=10&hide_empty=false&search=' + s : '';
		}
		if ( 'user' === object ) {
			return 'wp/v2/users?per_page=10&search=' + s;
		}
		return '';
	}

	function search( pick ) {
		var input = pick.querySelector( '.lgaep-tb-pick__search' );
		var list = pick.querySelector( '.lgaep-tb-pick__results' );
		var q = input.value.trim();
		if ( q.length < 2 || /^\d+$/.test( q ) ) {
			closeResults( pick );
			return;
		}
		var path = endpoint( pick, q );
		list.hidden = false;
		list.innerHTML = '<li class="lgaep-tb-pick__note">' + ( i18n.searching || '…' ) + '</li>';
		if ( ! path ) {
			list.innerHTML = '';
			note( list, i18n.noResults );
			return;
		}
		var url = cfg.rest + path;
		if ( cfg.rest && cfg.rest.indexOf( '?' ) !== -1 ) {
			url = cfg.rest + path.replace( '?', '&' );
		}
		var token = ( pick._lgaepToken = ( pick._lgaepToken || 0 ) + 1 );
		window.fetch( url, { credentials: 'same-origin', headers: { 'X-WP-Nonce': cfg.nonce } } )
			.then( function ( r ) {
				return r.ok ? r.json() : [];
			} )
			.then( function ( items ) {
				if ( token !== pick._lgaepToken ) {
					return;
				}
				list.innerHTML = '';
				if ( ! items || ! items.length ) {
					note( list, i18n.noResults );
					return;
				}
				items.forEach( function ( it, n ) {
					var li = document.createElement( 'li' );
					li.setAttribute( 'role', 'option' );
					li.id = 'lgaep-tb-opt-' + token + '-' + n;
					li.className = 'lgaep-tb-pick__option';
					li.setAttribute( 'data-id', it.id );
					var label = decode( it.title && it.title.rendered !== undefined ? it.title.rendered : ( it.title || it.name || '' ) );
					li.textContent = label + ( it.subtype ? ' (' + it.subtype + ')' : '' );
					li.setAttribute( 'data-label', label );
					list.appendChild( li );
				} );
			} )
			.catch( function () {
				list.innerHTML = '';
				note( list, i18n.noResults );
			} );
	}

	function note( list, text ) {
		var li = document.createElement( 'li' );
		li.className = 'lgaep-tb-pick__note';
		li.textContent = text || '';
		list.appendChild( li );
		list.hidden = false;
	}

	function move( pick, dir ) {
		var opts = qsa( pick, '.lgaep-tb-pick__option' );
		if ( ! opts.length ) {
			return;
		}
		var cur = pick.querySelector( '.lgaep-tb-pick__option.is-active' );
		var i = cur ? opts.indexOf( cur ) + dir : ( dir > 0 ? 0 : opts.length - 1 );
		i = ( i + opts.length ) % opts.length;
		if ( cur ) {
			cur.classList.remove( 'is-active' );
			cur.setAttribute( 'aria-selected', 'false' );
		}
		opts[ i ].classList.add( 'is-active' );
		opts[ i ].setAttribute( 'aria-selected', 'true' );
		pick.querySelector( '.lgaep-tb-pick__search' ).setAttribute( 'aria-activedescendant', opts[ i ].id );
	}

	function choose( pick, opt ) {
		addChip( pick, opt.getAttribute( 'data-id' ), opt.getAttribute( 'data-label' ) );
		var input = pick.querySelector( '.lgaep-tb-pick__search' );
		input.value = '';
		closeResults( pick );
		input.focus();
	}

	function init() {
		var box = document.querySelector( '.lgaep-tb-box' );
		if ( ! box ) {
			return;
		}
		var wrap = box.querySelector( '.lgaep-tb-conds' );
		var tpl = document.getElementById( 'lgaep-tb-cond-template' );
		var next = parseInt( wrap.getAttribute( 'data-next' ), 10 ) || 0;
		var timer = null;

		box.querySelector( '#lgaep-tb-type' ).addEventListener( 'change', function () {
			syncType( box );
		} );

		box.addEventListener( 'change', function ( e ) {
			var row = e.target.closest( '.lgaep-tb-cond' );
			if ( row && ( e.target.classList.contains( 'lgaep-tb-cond__kind' ) || e.target.classList.contains( 'lgaep-tb-cond__sub' ) ) ) {
				syncRow( row );
			}
		} );

		box.addEventListener( 'click', function ( e ) {
			var t = e.target;
			if ( t.closest( '.lgaep-tb-add' ) ) {
				var html = tpl.innerHTML.replace( /__i__/g, String( next++ ) );
				var holder = document.createElement( 'div' );
				holder.innerHTML = html.trim();
				var row = holder.firstElementChild;
				wrap.appendChild( row );
				syncType( box );
				row.querySelector( '.lgaep-tb-cond__kind' ).focus();
				return;
			}
			if ( t.closest( '.lgaep-tb-cond__remove' ) ) {
				var r = t.closest( '.lgaep-tb-cond' );
				var focusTo = r.previousElementSibling || r.nextElementSibling;
				r.parentNode.removeChild( r );
				( focusTo ? focusTo.querySelector( '.lgaep-tb-cond__kind' ) : box.querySelector( '.lgaep-tb-add' ) ).focus();
				return;
			}
			if ( t.closest( '.lgaep-tb-pick__x' ) ) {
				var chip = t.closest( '.lgaep-tb-pick__chip' );
				var pick = chip.closest( '.lgaep-tb-pick' );
				chip.parentNode.removeChild( chip );
				pick.querySelector( '.lgaep-tb-pick__search' ).focus();
				return;
			}
			var opt = t.closest( '.lgaep-tb-pick__option' );
			if ( opt ) {
				choose( opt.closest( '.lgaep-tb-pick' ), opt );
			}
		} );

		box.addEventListener( 'input', function ( e ) {
			if ( ! e.target.classList.contains( 'lgaep-tb-pick__search' ) ) {
				return;
			}
			var pick = e.target.closest( '.lgaep-tb-pick' );
			clearTimeout( timer );
			timer = setTimeout( function () {
				search( pick );
			}, 250 );
		} );

		box.addEventListener( 'keydown', function ( e ) {
			if ( ! e.target.classList.contains( 'lgaep-tb-pick__search' ) ) {
				return;
			}
			var pick = e.target.closest( '.lgaep-tb-pick' );
			if ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) {
				e.preventDefault();
				move( pick, 'ArrowDown' === e.key ? 1 : -1 );
			} else if ( 'Enter' === e.key ) {
				// Never submit the post form from the picker.
				e.preventDefault();
				var active = pick.querySelector( '.lgaep-tb-pick__option.is-active' );
				var v = e.target.value.trim();
				if ( active ) {
					choose( pick, active );
				} else if ( /^\d+$/.test( v ) ) {
					addChip( pick, v, '#' + v );
					e.target.value = '';
				}
			} else if ( 'Escape' === e.key ) {
				closeResults( pick );
			}
		} );

		document.addEventListener( 'click', function ( e ) {
			if ( ! e.target.closest( '.lgaep-tb-pick' ) ) {
				qsa( box, '.lgaep-tb-pick' ).forEach( closeResults );
			}
		} );

		syncType( box );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
