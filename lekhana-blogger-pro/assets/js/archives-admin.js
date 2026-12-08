/* Lekhana Blogger Pro – category, tag and author page settings: cover image picker, colour, featured
 * (pinned) articles search, and the quick selects of the "Category pages" screen. */
( function () {
	'use strict';
	var D = window.lkbpArchives || {};
	var t = D.i18n || {};

	function api( path, data, method ) {
		var opts = { method: method || ( data ? 'POST' : 'GET' ), credentials: 'same-origin', headers: { 'X-WP-Nonce': D.nonce, Accept: 'application/json' } };
		if ( data ) {
			opts.headers[ 'Content-Type' ] = 'application/json';
			opts.body = JSON.stringify( data );
		}
		return fetch( D.rest + path, opts ).then( function ( r ) {
			return r.json().then( function ( body ) {
				if ( ! r.ok ) {
					throw new Error( body && body.message ? body.message : 'HTTP ' + r.status );
				}
				return body;
			} );
		} );
	}

	function toast( text, bad ) {
		if ( window.lekhana && window.lekhana.toast ) {
			window.lekhana.toast( text, bad );
		}
	}

	function esc( s ) {
		var d = document.createElement( 'div' );
		d.textContent = String( s == null ? '' : s );
		return d.innerHTML;
	}

	/* Cover image. */
	function media( box ) {
		var input = box.querySelector( 'input[type=hidden]' );
		var img = box.querySelector( '.lkbp-media__img' );
		var pick = box.querySelector( '.lkbp-media__pick' );
		var clear = box.querySelector( '.lkbp-media__clear' );
		var frame = null;
		pick.addEventListener( 'click', function () {
			if ( ! window.wp || ! window.wp.media ) {
				return;
			}
			if ( ! frame ) {
				frame = window.wp.media( { title: pick.getAttribute( 'data-title' ), button: { text: t.use }, library: { type: 'image' }, multiple: false } );
				frame.on( 'select', function () {
					var a = frame.state().get( 'selection' ).first().toJSON();
					input.value = a.id;
					img.src = a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url;
					img.hidden = false;
					clear.hidden = false;
				} );
			}
			frame.open();
		} );
		clear.addEventListener( 'click', function () {
			input.value = '';
			img.hidden = true;
			img.removeAttribute( 'src' );
			clear.hidden = true;
			pick.focus();
		} );
	}

	/* Colour: picker and code stay in step. */
	function colors() {
		document.querySelectorAll( '.lkbp-color input[type=color][data-target]' ).forEach( function ( pick ) {
			var code = document.getElementById( pick.getAttribute( 'data-target' ) );
			if ( ! code ) {
				return;
			}
			pick.addEventListener( 'input', function () {
				code.value = pick.value;
			} );
			code.addEventListener( 'input', function () {
				if ( /^#[0-9a-f]{6}$/i.test( code.value ) ) {
					pick.value = code.value;
				}
			} );
		} );
		document.querySelectorAll( '[data-lkbp-clear]' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				var code = document.getElementById( b.getAttribute( 'data-lkbp-clear' ) );
				if ( code ) {
					code.value = '';
					code.focus();
				}
			} );
		} );
	}

	/* Featured (pinned) articles. */
	function pin( box ) {
		var list = box.querySelector( '.lkbp-pin__list' );
		var search = box.querySelector( '.lkbp-pin__search' );
		var results = box.querySelector( '.lkbp-pin__results' );
		var max = parseInt( box.getAttribute( 'data-max' ), 10 ) || 3;
		var name = search.getAttribute( 'data-name' );
		var timer = 0;
		var active = -1;
		results.id = results.id || 'lkbp-pin-results-' + Math.random().toString( 36 ).slice( 2, 8 );
		search.setAttribute( 'role', 'combobox' );
		search.setAttribute( 'aria-controls', results.id );
		search.setAttribute( 'aria-expanded', 'false' );
		search.setAttribute( 'aria-autocomplete', 'list' );

		function chosen() {
			return Array.prototype.map.call( list.querySelectorAll( 'input[type=hidden]' ), function ( i ) {
				return i.value;
			} );
		}
		function close() {
			results.innerHTML = '';
			search.setAttribute( 'aria-expanded', 'false' );
			search.removeAttribute( 'aria-activedescendant' );
			active = -1;
		}
		function add( id, title ) {
			if ( chosen().indexOf( String( id ) ) > -1 ) {
				close();
				return;
			}
			if ( chosen().length >= max ) {
				toast( t.full, true );
				return;
			}
			var li = document.createElement( 'li' );
			li.innerHTML = '<input type="hidden" name="' + esc( name ) + '" value="' + esc( id ) + '" /><span>' + esc( title ) + '</span> <button type="button" class="button-link lkbp-pin__rm" aria-label="' + esc( t.remove ) + '">×</button>';
			list.appendChild( li );
			search.value = '';
			close();
			search.focus();
		}
		function find() {
			var s = search.value.trim();
			if ( s.length < 2 ) {
				close();
				return;
			}
			api( 'archives/posts?s=' + encodeURIComponent( s ) + '&in=' + encodeURIComponent( box.getAttribute( 'data-search' ) || '' ) ).then( function ( rows ) {
				var have = chosen();
				rows = ( rows || [] ).filter( function ( r ) {
					return have.indexOf( String( r.id ) ) < 0;
				} );
				if ( ! rows.length ) {
					results.innerHTML = '<li class="is-empty">' + esc( t.none ) + '</li>';
				} else {
					results.innerHTML = rows.map( function ( r, i ) {
						return '<li role="option" id="' + results.id + '-' + i + '" data-id="' + esc( r.id ) + '" data-title="' + esc( r.title ) + '" tabindex="-1"><strong>' + esc( r.title ) + '</strong> <span>' + esc( r.date ) + '</span></li>';
					} ).join( '' );
				}
				search.setAttribute( 'aria-expanded', 'true' );
				active = -1;
			} ).catch( function () {
				close();
			} );
		}
		function move( dir ) {
			var opts = results.querySelectorAll( '[role=option]' );
			if ( ! opts.length ) {
				return;
			}
			active = ( active + dir + opts.length ) % opts.length;
			opts.forEach( function ( o, i ) {
				o.classList.toggle( 'is-active', i === active );
			} );
			search.setAttribute( 'aria-activedescendant', opts[ active ].id );
		}
		search.addEventListener( 'input', function () {
			clearTimeout( timer );
			timer = setTimeout( find, 250 );
		} );
		search.addEventListener( 'keydown', function ( e ) {
			if ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) {
				e.preventDefault();
				move( 'ArrowDown' === e.key ? 1 : -1 );
			} else if ( 'Enter' === e.key ) {
				e.preventDefault();
				var o = results.querySelectorAll( '[role=option]' )[ active < 0 ? 0 : active ];
				if ( o ) {
					add( o.getAttribute( 'data-id' ), o.getAttribute( 'data-title' ) );
				}
			} else if ( 'Escape' === e.key ) {
				close();
			}
		} );
		results.addEventListener( 'mousedown', function ( e ) {
			var o = e.target.closest( '[role=option]' );
			if ( o ) {
				e.preventDefault();
				add( o.getAttribute( 'data-id' ), o.getAttribute( 'data-title' ) );
			}
		} );
		search.addEventListener( 'blur', function () {
			setTimeout( close, 150 );
		} );
		list.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '.lkbp-pin__rm' );
			if ( b ) {
				b.closest( 'li' ).remove();
				search.focus();
			}
		} );
	}

	/* Quick selects on the "Category pages" screen. */
	function table( tbl ) {
		var kind = tbl.getAttribute( 'data-kind' );
		tbl.addEventListener( 'change', function ( e ) {
			var sel = e.target.closest( 'select[data-field]' );
			if ( ! sel ) {
				return;
			}
			var row = sel.closest( 'tr[data-id]' );
			sel.disabled = true;
			api( 'archives/item', { kind: kind, id: parseInt( row.getAttribute( 'data-id' ), 10 ), field: sel.getAttribute( 'data-field' ), value: sel.value } )
				.then( function () {
					toast( t.saved );
				} )
				.catch( function ( err ) {
					toast( err.message || t.error, true );
				} )
				.then( function () {
					sel.disabled = false;
				} );
		} );
	}

	function init() {
		document.querySelectorAll( '[data-lkbp-media]' ).forEach( media );
		document.querySelectorAll( '[data-lkbp-pin]' ).forEach( pin );
		document.querySelectorAll( 'table[data-kind]' ).forEach( table );
		colors();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
