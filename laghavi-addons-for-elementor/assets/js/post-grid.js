/* Post Grid: masonry rows, category filter, page numbers and "Load more" without a page reload. */
( function () {
	'use strict';

	var LGAE = window.LGAE;

	function editing() {
		return !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );
	}

	/* Masonry: each card spans as many 4px rows as it is tall. */
	function masonry( list ) {
		if ( ! list.classList.contains( 'is-masonry' ) ) {
			list.classList.add( 'is-masonry' );
		}
		var cols = getComputedStyle( list ).gridTemplateColumns.split( ' ' ).length;
		list.querySelectorAll( '.lgae-post-grid__item' ).forEach( function ( item ) {
			if ( cols < 2 ) {
				item.style.gridRowEnd = '';
				return;
			}
			var gap = parseFloat( getComputedStyle( item ).marginBottom ) || 0;
			item.style.gridRowEnd = 'span ' + Math.ceil( ( item.getBoundingClientRect().height + gap ) / 4 );
		} );
	}

	LGAE.ready( 'post-grid', function ( el ) {
		var root = el.querySelector( '.lgae-post-grid' );
		if ( ! root ) {
			return;
		}
		var cfg = LGAE.data( root, 'lgae', {} );
		var list = root.querySelector( '.lgae-post-grid__items' );
		var empty = root.querySelector( '.lgae-post-grid__empty' );
		var isMasonry = root.classList.contains( 'lgae-post-grid--masonry' );
		var busy = false;

		function layout() {
			if ( isMasonry ) {
				masonry( list );
			}
		}
		if ( isMasonry ) {
			layout();
			list.querySelectorAll( 'img' ).forEach( function ( img ) {
				if ( ! img.complete ) {
					img.addEventListener( 'load', layout );
				}
			} );
			if ( 'ResizeObserver' in window ) {
				new ResizeObserver( layout ).observe( list );
			} else {
				window.addEventListener( 'resize', layout );
			}
		}

		/* Address of a page (also used as the link when the request fails). */
		function pageUrl( page, term ) {
			var u = new URL( window.location.href );
			var pk = 'lgae-page-' + cfg.el;
			var tk = 'lgae-term-' + cfg.el;
			if ( page > 1 ) {
				u.searchParams.set( pk, page );
			} else {
				u.searchParams.delete( pk );
			}
			if ( term ) {
				u.searchParams.set( tk, term );
			} else {
				u.searchParams.delete( tk );
			}
			return u.toString();
		}

		function fetchPage( page, term ) {
			var u = new URL( cfg.rest, window.location.href );
			u.searchParams.set( 'doc', cfg.doc );
			u.searchParams.set( 'el', cfg.el );
			u.searchParams.set( 'page', page );
			u.searchParams.set( 'term', term || 0 );
			u.searchParams.set( 'cur', cfg.cur || 0 );
			return fetch( u.toString(), { credentials: 'omit', headers: { Accept: 'application/json' } } ).then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( 'HTTP ' + r.status );
				}
				return r.json();
			} );
		}

		function addItems( html, replace ) {
			var tpl = document.createElement( 'template' );
			tpl.innerHTML = html;
			var items = Array.prototype.slice.call( tpl.content.querySelectorAll( '.lgae-post-grid__item' ) );
			if ( replace ) {
				list.innerHTML = '';
			}
			items.forEach( function ( it ) {
				if ( ! LGAE.calm() ) {
					it.classList.add( 'is-new' );
				}
				list.appendChild( it );
				it.querySelectorAll( 'img' ).forEach( function ( img ) {
					img.addEventListener( 'load', layout );
				} );
			} );
			if ( empty ) {
				empty.hidden = list.children.length > 0;
			}
			layout();
			return items;
		}

		/* Page numbers built again after a filter or page change. */
		function renderNumbers() {
			var nav = root.querySelector( '.lgae-post-grid__pages' );
			if ( 'numbers' !== cfg.mode ) {
				return;
			}
			if ( cfg.pages < 2 ) {
				if ( nav ) {
					nav.remove();
				}
				return;
			}
			if ( ! nav ) {
				nav = document.createElement( 'nav' );
				nav.className = 'lgae-post-grid__pages';
				nav.setAttribute( 'aria-label', cfg.nav || 'Pages' );
				root.appendChild( nav );
			}
			var label = nav.getAttribute( 'aria-label' );
			nav.innerHTML = '';
			function link( n, text, aria ) {
				var a = document.createElement( 'a' );
				a.href = pageUrl( n, cfg.term );
				a.setAttribute( 'data-page', n );
				a.textContent = text;
				if ( aria ) {
					a.setAttribute( 'aria-label', aria );
				}
				nav.appendChild( a );
			}
			if ( cfg.page > 1 ) {
				link( cfg.page - 1, '‹', cfg.prev || 'Previous page' );
			}
			for ( var n = 1; n <= cfg.pages; n++ ) {
				if ( cfg.pages > 7 && n > 1 && n < cfg.pages && Math.abs( n - cfg.page ) > 1 ) {
					if ( 2 === n || cfg.pages - 1 === n ) {
						var gap = document.createElement( 'span' );
						gap.className = 'lgae-post-grid__gap';
						gap.setAttribute( 'aria-hidden', 'true' );
						gap.textContent = '…';
						nav.appendChild( gap );
					}
					continue;
				}
				if ( n === cfg.page ) {
					var cur = document.createElement( 'span' );
					cur.setAttribute( 'aria-current', 'page' );
					cur.textContent = n;
					nav.appendChild( cur );
				} else {
					link( n, String( n ) );
				}
			}
			if ( cfg.page < cfg.pages ) {
				link( cfg.page + 1, '›', cfg.next || 'Next page' );
			}
			nav.setAttribute( 'aria-label', label );
		}


		function updateMore() {
			var bar = root.querySelector( '.lgae-post-grid__bar' );
			var btn = bar && bar.querySelector( '.lgae-post-grid__load' );
			if ( ! btn ) {
				return;
			}
			bar.hidden = cfg.page >= cfg.pages;
			btn.href = pageUrl( cfg.page + 1, cfg.term );
			btn.setAttribute( 'data-page', cfg.page + 1 );
		}

		function load( page, term, replace, fallback ) {
			if ( busy ) {
				return;
			}
			if ( ! cfg.live ) {
				if ( fallback && ! editing() ) {
					window.location.href = fallback;
				}
				return;
			}
			busy = true;
			list.setAttribute( 'aria-busy', 'true' );
			var btn = root.querySelector( '.lgae-post-grid__load' );
			if ( btn && ! replace ) {
				btn.classList.add( 'is-loading' );
			}
			fetchPage( page, term ).then( function ( res ) {
				cfg.page = res.page;
				cfg.pages = res.pages;
				cfg.term = term;
				var items = addItems( res.html || '', replace );
				renderNumbers();
				updateMore();
				if ( ! replace && items[ 0 ] ) {
					/* Move keyboard focus to the first new post so the reader carries on from there. */
					var a = items[ 0 ].querySelector( '.lgae-post-grid__title a' ) || items[ 0 ].querySelector( 'a:not([tabindex="-1"])' );
					if ( a ) {
						a.focus( { preventScroll: true } );
					}
				}
				if ( replace && 'numbers' === cfg.mode && root.getBoundingClientRect().top < 0 ) {
					root.scrollIntoView( { behavior: LGAE.calm() ? 'auto' : 'smooth', block: 'start' } );
				}
			} ).catch( function () {
				if ( fallback && ! editing() ) {
					window.location.href = fallback;
				}
			} ).then( function () {
				busy = false;
				list.setAttribute( 'aria-busy', 'false' );
				if ( btn ) {
					btn.classList.remove( 'is-loading' );
				}
			} );
		}

		root.addEventListener( 'click', function ( e ) {
			var f = e.target.closest( '.lgae-post-grid__filter button' );
			if ( f ) {
				var term = parseInt( f.getAttribute( 'data-term' ), 10 ) || 0;
				if ( f.getAttribute( 'aria-pressed' ) === 'true' ) {
					return;
				}
				root.querySelectorAll( '.lgae-post-grid__filter button' ).forEach( function ( b ) {
					b.setAttribute( 'aria-pressed', b === f ? 'true' : 'false' );
				} );
				load( 1, term, true, pageUrl( 1, term ) );
				return;
			}
			var more = e.target.closest( '.lgae-post-grid__load' );
			if ( more ) {
				e.preventDefault();
				load( cfg.page + 1, cfg.term, false, more.href );
				return;
			}
			var num = e.target.closest( '.lgae-post-grid__pages a[data-page]' );
			if ( num ) {
				e.preventDefault();
				load( parseInt( num.getAttribute( 'data-page' ), 10 ) || 1, cfg.term, true, num.href );
			}
		} );

		/* Space key on the link that acts as a button. */
		root.addEventListener( 'keydown', function ( e ) {
			if ( ' ' === e.key && e.target.classList && e.target.classList.contains( 'lgae-post-grid__load' ) ) {
				e.preventDefault();
				e.target.click();
			}
		} );
	} );
} )();
