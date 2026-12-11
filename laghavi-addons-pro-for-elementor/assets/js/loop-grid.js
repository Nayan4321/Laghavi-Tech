/* Loop Grid: masonry, page numbers, "Load more", loading while scrolling and Taxonomy Filter requests. */
( function () {
	'use strict';

	var LGAE = window.LGAE;
	var LGAEP = ( window.LGAEP = window.LGAEP || {} );

	function editing() {
		return !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );
	}

	/* Masonry: each item spans as many 4px rows as it is tall. */
	function masonry( list ) {
		var cols = getComputedStyle( list ).gridTemplateColumns.split( ' ' ).length;
		var gap = parseFloat( getComputedStyle( list ).getPropertyValue( '--lgaep-gap-y' ) ) || 0;
		Array.prototype.forEach.call( list.children, function ( item ) {
			if ( cols < 2 ) {
				item.style.gridRowEnd = '';
				return;
			}
			item.style.gridRowEnd = 'auto';
			var h = item.firstElementChild ? item.firstElementChild.getBoundingClientRect().height : item.getBoundingClientRect().height;
			item.style.gridRowEnd = 'span ' + Math.max( 1, Math.ceil( ( h + gap ) / 4 ) );
		} );
	}

	/** Find the Loop Grid a filter talks to: by filter name, element ID or CSS ID; else the first one. */
	LGAEP.findLoopGrid = function ( target ) {
		var t = ( target || '' ).trim();
		var el = null;
		if ( t ) {
			var safe = window.CSS && CSS.escape ? CSS.escape( t ) : t.replace( /[^a-zA-Z0-9_-]/g, '' );
			el = document.querySelector( '.lgaep-loop-grid[data-lgaep-name="' + safe + '"]' ) ||
				document.querySelector( '.elementor-element-' + safe + ' .lgaep-loop-grid' ) ||
				document.querySelector( '#' + safe + ' .lgaep-loop-grid' );
		}
		return el || document.querySelector( '.lgaep-loop-grid' );
	};

	LGAE.ready( 'loop-grid', function ( wrap ) {
		var root = wrap.querySelector( '.lgaep-loop-grid' );
		if ( ! root ) {
			return;
		}
		var cfg = LGAE.data( root, 'lgaep', {} );
		var list = root.querySelector( '.lgaep-loop-grid__items' );
		var empty = root.querySelector( '.lgaep-loop-grid__empty' );
		var status = root.querySelector( '.lgaep-loop-grid__status' );
		var bar = root.querySelector( '.lgaep-loop-grid__bar' );
		var btn = root.querySelector( '.lgaep-loop-grid__more' );
		var fallback = root.querySelector( '.lgaep-loop-grid__fallback' );
		var isMasonry = root.classList.contains( 'lgaep-loop-grid--masonry' );
		var busy = false;
		var io = null;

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

		/* With the script on, a real button replaces the fallback link. */
		if ( btn && cfg.live ) {
			btn.hidden = false;
			if ( fallback ) {
				fallback.hidden = true;
			}
		}

		function pageUrl( page ) {
			var u = new URL( window.location.href );
			var pk = 'lgaep-page-' + cfg.el;
			if ( page > 1 ) {
				u.searchParams.set( pk, page );
			} else {
				u.searchParams.delete( pk );
			}
			if ( cfg.term ) {
				u.searchParams.set( 'lgaep-tax-' + cfg.el, cfg.tax );
				u.searchParams.set( 'lgaep-term-' + cfg.el, cfg.term );
			} else {
				u.searchParams.delete( 'lgaep-tax-' + cfg.el );
				u.searchParams.delete( 'lgaep-term-' + cfg.el );
			}
			return u.toString();
		}

		function request( page, tax, term ) {
			var u = new URL( cfg.rest, window.location.href );
			u.searchParams.set( 'doc', cfg.doc );
			u.searchParams.set( 'el', cfg.el );
			u.searchParams.set( 'page', page );
			u.searchParams.set( 'cur', cfg.cur || 0 );
			if ( term ) {
				u.searchParams.set( 'tax', tax );
				u.searchParams.set( 'term', term );
			}
			if ( cfg.ctx ) {
				u.searchParams.set( 'ctx', cfg.ctx );
				u.searchParams.set( 'sig', cfg.sig );
			}
			return fetch( u.toString(), { credentials: 'same-origin', headers: { Accept: 'application/json' } } ).then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( 'HTTP ' + r.status );
				}
				return r.json();
			} );
		}

		function addItems( html, replace ) {
			var tpl = document.createElement( 'template' );
			tpl.innerHTML = html;
			var items = Array.prototype.slice.call( tpl.content.children );
			if ( replace ) {
				list.innerHTML = '';
			}
			items.forEach( function ( it ) {
				if ( it.tagName === 'STYLE' ) {
					list.appendChild( it );
					return;
				}
				if ( ! LGAE.calm() ) {
					it.classList.add( 'is-new' );
				}
				list.appendChild( it );
				it.querySelectorAll( 'img' ).forEach( function ( img ) {
					img.addEventListener( 'load', layout );
				} );
			} );
			/* Let Elementor start widgets inside the new items (sliders, counters…). */
			if ( window.elementorFrontend && window.elementorFrontend.elementsHandler && window.jQuery ) {
				items.forEach( function ( it ) {
					it.querySelectorAll( '.elementor-element' ).forEach( function ( e ) {
						try {
							window.elementorFrontend.elementsHandler.runReadyTrigger( window.jQuery( e ) );
						} catch ( err ) {}
					} );
				} );
			}
			if ( empty ) {
				empty.hidden = list.querySelector( '.lgaep-loop__item' ) !== null;
			}
			layout();
			return items.filter( function ( it ) {
				return it.tagName !== 'STYLE';
			} );
		}

		function renderNumbers() {
			var nav = root.querySelector( '.lgaep-loop-grid__pages' );
			if ( ! nav || 'numbers' !== cfg.mode ) {
				return;
			}
			nav.innerHTML = '';
			nav.hidden = cfg.pages < 2;
			function link( n, text, aria ) {
				var a = document.createElement( 'a' );
				a.href = pageUrl( n );
				a.setAttribute( 'data-page', n );
				a.textContent = text;
				if ( aria ) {
					a.setAttribute( 'aria-label', aria );
				}
				nav.appendChild( a );
			}
			if ( cfg.pages < 2 ) {
				return;
			}
			if ( cfg.page > 1 ) {
				link( cfg.page - 1, '‹', cfg.prev );
			}
			for ( var n = 1; n <= cfg.pages; n++ ) {
				if ( cfg.pages > 7 && n > 1 && n < cfg.pages && Math.abs( n - cfg.page ) > 1 ) {
					if ( 2 === n || cfg.pages - 1 === n ) {
						var gap = document.createElement( 'span' );
						gap.className = 'lgaep-loop-grid__gap';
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
				link( cfg.page + 1, '›', cfg.next );
			}
		}

		function updateBar() {
			if ( ! bar ) {
				return;
			}
			bar.hidden = cfg.page >= cfg.pages;
			if ( fallback ) {
				fallback.href = pageUrl( cfg.page + 1 );
			}
		}

		function load( page, replace, link ) {
			if ( busy ) {
				return;
			}
			if ( ! cfg.live ) {
				if ( link && ! editing() ) {
					window.location.href = link;
				}
				return;
			}
			busy = true;
			list.setAttribute( 'aria-busy', 'true' );
			root.classList.add( 'is-loading' );
			request( page, cfg.tax, cfg.term ).then( function ( res ) {
				cfg.page = res.page;
				cfg.pages = res.pages;
				var items = addItems( res.html || '', replace );
				renderNumbers();
				updateBar();
				if ( status && cfg.found && replace ) {
					status.textContent = cfg.found.replace( '%d', res.found || 0 );
				}
				if ( ! replace && items[ 0 ] ) {
					/* Move keyboard focus to the first new item so the reader carries on from there. */
					var a = items[ 0 ].querySelector( 'a[href]:not([tabindex="-1"])' );
					if ( a && btn && document.activeElement === btn ) {
						a.focus( { preventScroll: true } );
					}
				}
				if ( replace && 'numbers' === cfg.mode && root.getBoundingClientRect().top < 0 ) {
					root.scrollIntoView( { behavior: LGAE.calm() ? 'auto' : 'smooth', block: 'start' } );
				}
				root.dispatchEvent( new CustomEvent( 'lgaep:loop-updated', { bubbles: true, detail: res } ) );
			} ).catch( function () {
				if ( link && ! editing() ) {
					window.location.href = link;
				}
			} ).then( function () {
				busy = false;
				list.setAttribute( 'aria-busy', 'false' );
				root.classList.remove( 'is-loading' );
				watch();
			} );
		}

		/* Loading while scrolling: a watcher just below the last row. */
		function watch() {
			if ( 'infinite' !== cfg.mode || ! bar || ! cfg.live || ! ( 'IntersectionObserver' in window ) ) {
				return;
			}
			if ( io ) {
				io.disconnect();
			}
			if ( cfg.page >= cfg.pages ) {
				return;
			}
			io = new IntersectionObserver( function ( entries ) {
				if ( entries[ 0 ].isIntersecting && ! busy && cfg.page < cfg.pages ) {
					load( cfg.page + 1, false, null );
				}
			}, { rootMargin: '0px 0px 300px 0px' } );
			io.observe( bar );
		}
		if ( ! editing() ) {
			watch();
		}

		root.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '.lgaep-loop-grid__more' ) ) {
				e.preventDefault();
				load( cfg.page + 1, false, pageUrl( cfg.page + 1 ) );
				return;
			}
			var num = e.target.closest( '.lgaep-loop-grid__pages a[data-page]' );
			if ( num ) {
				e.preventDefault();
				load( parseInt( num.getAttribute( 'data-page' ), 10 ) || 1, true, num.href );
			}
		} );

		/* Called by the Taxonomy Filter widget. term 0 = everything. */
		root.lgaepFilter = function ( tax, term ) {
			cfg.tax = term ? tax : '';
			cfg.term = term ? parseInt( term, 10 ) || 0 : 0;
			load( 1, true, pageUrl( 1 ) );
		};
	} );
} )();
