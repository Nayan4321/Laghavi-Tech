/* Search Form: open/close the icon search and fetch live results from the WordPress search API. */
LGAE.ready( 'search-form', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgae-search-form' );
	if ( ! root ) {
		return;
	}
	var opts = LGAE.data( root, 'lgae-search', {} );
	var openBtn = root.querySelector( '.lgae-search-form__open' );
	var closeBtn = root.querySelector( '.lgae-search-form__close' );
	var box = root.querySelector( '.lgae-search-form__box' );
	var input = root.querySelector( '.lgae-search-form__input' );
	var form = root.querySelector( '.lgae-search-form__form' );
	var results = root.querySelector( '.lgae-search-form__results' );
	var status = root.querySelector( '.lgae-search-form__status' );
	var full = root.classList.contains( 'lgae-search-form--fullscreen' );

	/* ---------- Open / close ---------- */
	function setOpen( open, focusBack ) {
		if ( ! openBtn ) {
			return;
		}
		root.classList.toggle( 'is-open', open );
		openBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( full ) {
			document.documentElement.classList.toggle( 'lgae-search-locked', open );
		}
		if ( open ) {
			root.classList.remove( 'is-left' );
			if ( ! full ) {
				var r = box.getBoundingClientRect();
				if ( r.left < 8 ) {
					root.classList.add( 'is-left' );
				}
			}
			window.setTimeout( function () {
				input.focus();
			}, 60 );
		} else {
			hideResults();
			if ( focusBack ) {
				openBtn.focus();
			}
		}
	}
	if ( openBtn ) {
		openBtn.addEventListener( 'click', function () {
			setOpen( ! root.classList.contains( 'is-open' ), false );
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( root.classList.contains( 'is-open' ) && ! full && ! root.contains( e.target ) ) {
				setOpen( false, false );
			}
		} );
	}
	if ( closeBtn ) {
		closeBtn.addEventListener( 'click', function () {
			setOpen( false, true );
		} );
	}
	if ( full && box ) {
		box.addEventListener( 'click', function ( e ) {
			if ( e.target === box ) {
				setOpen( false, true );
			}
		} );
	}
	root.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			if ( results && ! results.hidden ) {
				hideResults();
				input.focus();
			} else if ( root.classList.contains( 'is-open' ) ) {
				setOpen( false, true );
			}
			return;
		}
		if ( 'Tab' === e.key && full && root.classList.contains( 'is-open' ) ) {
			var f = Array.prototype.filter.call( box.querySelectorAll( 'input, button, a' ), function ( n ) {
				return 'hidden' !== n.type && n.offsetParent !== null;
			} );
			if ( e.shiftKey && document.activeElement === f[ 0 ] ) {
				e.preventDefault();
				f[ f.length - 1 ].focus();
			} else if ( ! e.shiftKey && document.activeElement === f[ f.length - 1 ] ) {
				e.preventDefault();
				f[ 0 ].focus();
			}
		}
	} );

	/* ---------- Live results ---------- */
	if ( ! opts.live || ! results || ! window.fetch ) {
		return;
	}
	var timer = null;
	var ctrl = null;
	function hideResults() {
		if ( results ) {
			results.hidden = true;
			results.innerHTML = '';
		}
	}
	function decode( s ) {
		var t = document.createElement( 'textarea' );
		t.innerHTML = s;
		return t.value;
	}
	function make( tag, cls, text ) {
		var n = document.createElement( tag );
		if ( cls ) {
			n.className = cls;
		}
		if ( text ) {
			n.textContent = text;
		}
		return n;
	}
	function show( items, term ) {
		results.innerHTML = '';
		if ( ! items.length ) {
			results.appendChild( make( 'p', 'lgae-search-form__empty', opts.none ) );
		} else {
			var ul = make( 'ul' );
			items.forEach( function ( it ) {
				var li = make( 'li' );
				var a = make( 'a' );
				a.href = it.url;
				a.appendChild( make( 'span', '', decode( it.title || '' ) ) );
				a.appendChild( make( 'small', '', it.subtype || '' ) );
				li.appendChild( a );
				ul.appendChild( li );
			} );
			var all = make( 'li' );
			var link = make( 'a', 'lgae-search-form__all', opts.all );
			link.href = form.action + ( -1 === form.action.indexOf( '?' ) ? '?' : '&' ) + 's=' + encodeURIComponent( term ) + ( opts.type ? '&post_type=' + encodeURIComponent( opts.type ) : '' );
			all.appendChild( link );
			ul.appendChild( all );
			results.appendChild( ul );
		}
		results.hidden = false;
		if ( status ) {
			status.textContent = items.length ? String( opts.found ).replace( '%d', items.length ) : opts.none;
		}
	}
	function search( term ) {
		if ( ctrl && ctrl.abort ) {
			ctrl.abort();
		}
		ctrl = window.AbortController ? new window.AbortController() : null;
		var url = opts.rest + ( -1 === opts.rest.indexOf( '?' ) ? '?' : '&' ) + 'search=' + encodeURIComponent( term ) + '&per_page=' + ( opts.count || 5 ) + '&type=post';
		if ( opts.type ) {
			url += '&subtype=' + encodeURIComponent( opts.type );
		}
		window.fetch( url, { credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined } )
			.then( function ( r ) {
				return r.ok ? r.json() : [];
			} )
			.then( function ( items ) {
				if ( input.value.trim() === term ) {
					show( Array.isArray( items ) ? items : [], term );
				}
			} )
			.catch( function () {} );
	}
	input.addEventListener( 'input', function () {
		var term = input.value.trim();
		window.clearTimeout( timer );
		if ( term.length < 2 ) {
			hideResults();
			return;
		}
		timer = window.setTimeout( function () {
			search( term );
		}, 250 );
	} );
	input.addEventListener( 'keydown', function ( e ) {
		if ( 'ArrowDown' === e.key && ! results.hidden ) {
			var first = results.querySelector( 'a' );
			if ( first ) {
				e.preventDefault();
				first.focus();
			}
		}
	} );
	results.addEventListener( 'keydown', function ( e ) {
		if ( 'ArrowDown' !== e.key && 'ArrowUp' !== e.key ) {
			return;
		}
		var links = Array.prototype.slice.call( results.querySelectorAll( 'a' ) );
		var i = links.indexOf( document.activeElement );
		e.preventDefault();
		if ( 'ArrowDown' === e.key && i < links.length - 1 ) {
			links[ i + 1 ].focus();
		} else if ( 'ArrowUp' === e.key ) {
			( i > 0 ? links[ i - 1 ] : input ).focus();
		}
	} );
	document.addEventListener( 'click', function ( e ) {
		if ( ! root.contains( e.target ) ) {
			hideResults();
		}
	} );
} );
