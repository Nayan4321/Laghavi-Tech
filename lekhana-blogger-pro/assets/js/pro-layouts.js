/* Lekhana Blogger Pro – front script of the Pro layouts: carousel, timeline months, copy-link buttons,
 * fresh view counts on cached pages, and the filter bar (AJAX, with load more on the filtered list).
 * No dependencies. Everything works without it: carousels scroll, links and forms still work. */
( function () {
	'use strict';
	var cfg = window.lkbpFront || {};
	var t = cfg.i18n || {};

	function fmt( s, a, b, c ) {
		return String( s || '' ).replace( '%1$s', a ).replace( '%2$s', b ).replace( '%3$s', c ).replace( '%d', a ).replace( '%s', a );
	}

	function onLoaded( root, fn ) {
		root.addEventListener( 'lekhana:loaded', fn );
	}

	/* ------------------------------------------------------------------
	 * Carousel.
	 * ---------------------------------------------------------------- */
	function carousel( root ) {
		if ( root.lkbpReady ) {
			return;
		}
		root.lkbpReady = true;
		var track = root.querySelector( '.lkbp-car__track' );
		var prev = root.querySelector( '.lkbp-car__btn--prev' );
		var next = root.querySelector( '.lkbp-car__btn--next' );
		var status = root.querySelector( '.lkbp-car__status' );
		var list = root.closest( '.lekhana-posts' );
		if ( ! track ) {
			return;
		}
		var raf = 0;

		function slides() {
			return Array.prototype.filter.call( track.children, function ( el ) {
				return 1 === el.nodeType;
			} );
		}
		function step() {
			var s = slides();
			if ( s.length < 2 ) {
				return track.clientWidth;
			}
			return s[ 1 ].offsetLeft - s[ 0 ].offsetLeft || track.clientWidth;
		}
		function update() {
			raf = 0;
			var s = slides();
			var max = track.scrollWidth - track.clientWidth;
			var x = Math.abs( track.scrollLeft );
			if ( prev ) {
				prev.disabled = x <= 2;
			}
			if ( next ) {
				var more = list && list.querySelector( '.lekhana-more-wrap .lekhana-load' );
				next.disabled = x >= max - 2 && ! more;
			}
			// Which cards are fully visible (for the "1–3 of 12" status).
			var box = track.getBoundingClientRect();
			var first = -1;
			var last = -1;
			s.forEach( function ( el, i ) {
				var r = el.getBoundingClientRect();
				if ( r.left >= box.left - 4 && r.right <= box.right + 4 ) {
					if ( first < 0 ) {
						first = i;
					}
					last = i;
				}
			} );
			if ( status && first > -1 ) {
				status.textContent = fmt( t.pos || '%1$s–%2$s of %3$s', first + 1, last + 1, s.length );
			}
			root.classList.toggle( 'is-start', x <= 2 );
			root.classList.toggle( 'is-end', x >= max - 2 );
		}
		function queue() {
			if ( ! raf ) {
				raf = window.requestAnimationFrame( update );
			}
		}
		function go( dir ) {
			var rtl = 'rtl' === getComputedStyle( track ).direction;
			var max = track.scrollWidth - track.clientWidth;
			var x = Math.abs( track.scrollLeft );
			// At the end: load the next page when the list has one.
			if ( dir > 0 && x >= max - 2 && list ) {
				var more = list.querySelector( '.lekhana-more-wrap .lekhana-load' );
				if ( more ) {
					more.click();
					return;
				}
			}
			var by = Math.max( step(), Math.floor( track.clientWidth / step() ) * step() );
			track.scrollBy( { left: dir * by * ( rtl ? -1 : 1 ), behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
		}
		if ( prev ) {
			prev.addEventListener( 'click', function () {
				go( -1 );
			} );
		}
		if ( next ) {
			next.addEventListener( 'click', function () {
				go( 1 );
			} );
		}
		track.addEventListener( 'keydown', function ( e ) {
			if ( e.target !== track ) {
				return;
			}
			if ( 'ArrowRight' === e.key || 'ArrowLeft' === e.key ) {
				e.preventDefault();
				var rtl = 'rtl' === getComputedStyle( track ).direction;
				go( ( 'ArrowRight' === e.key ? 1 : -1 ) * ( rtl ? -1 : 1 ) );
			} else if ( 'Home' === e.key || 'End' === e.key ) {
				e.preventDefault();
				track.scrollTo( { left: 'Home' === e.key ? 0 : track.scrollWidth } );
			}
		} );
		track.addEventListener( 'scroll', queue, { passive: true } );
		window.addEventListener( 'resize', queue );
		if ( list ) {
			onLoaded( list, function ( e ) {
				queue();
				var added = e.detail && e.detail.items && e.detail.items[ 0 ];
				if ( added ) {
					track.scrollTo( { left: added.offsetLeft - track.firstElementChild.offsetLeft, behavior: 'smooth' } );
				}
			} );
		}
		root.classList.add( 'is-ready' );
		update();
	}

	/* ------------------------------------------------------------------
	 * Timeline: one month heading when the next page starts in the same month.
	 * ---------------------------------------------------------------- */
	function timeline( list ) {
		var seen = {};
		list.querySelectorAll( '.lkbp-tl__month[data-month]' ).forEach( function ( m ) {
			var k = m.getAttribute( 'data-month' );
			if ( seen[ k ] ) {
				m.remove();
			} else {
				seen[ k ] = true;
			}
		} );
	}

	/* ------------------------------------------------------------------
	 * Copy link buttons.
	 * ---------------------------------------------------------------- */
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest && e.target.closest( '[data-lkbp-copy]' );
		if ( ! b ) {
			return;
		}
		e.preventDefault();
		var url = b.getAttribute( 'data-lkbp-copy' );
		var label = b.querySelector( '.lkbp-share__label' );
		var done = function () {
			var msg = b.getAttribute( 'data-done' ) || t.copied || '';
			b.classList.add( 'is-done' );
			var old = label ? label.textContent : '';
			if ( label ) {
				label.textContent = msg;
			}
			var live = document.getElementById( 'lkbp-live' );
			if ( ! live ) {
				live = document.createElement( 'div' );
				live.id = 'lkbp-live';
				live.className = 'lekhana-sr';
				live.setAttribute( 'role', 'status' );
				document.body.appendChild( live );
			}
			live.textContent = msg;
			setTimeout( function () {
				b.classList.remove( 'is-done' );
				if ( label ) {
					label.textContent = old;
				}
			}, 2000 );
		};
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( url ).then( done, function () {
				window.prompt( '', url ); // eslint-disable-line no-alert
			} );
		} else {
			var ta = document.createElement( 'textarea' );
			ta.value = url;
			ta.setAttribute( 'readonly', '' );
			ta.style.position = 'fixed';
			ta.style.opacity = '0';
			document.body.appendChild( ta );
			ta.select();
			try {
				document.execCommand( 'copy' );
				done();
			} catch ( err ) {
				window.prompt( '', url ); // eslint-disable-line no-alert
			}
			ta.remove();
		}
	} );

	/* ------------------------------------------------------------------
	 * Fresh view counts (pages served from a cache show old numbers).
	 * ---------------------------------------------------------------- */
	var viewTimer = 0;
	function refreshViews() {
		viewTimer = 0;
		if ( ! cfg.views || ! window.fetch ) {
			return;
		}
		var els = document.querySelectorAll( '[data-lkbp-views]:not([data-lkbp-fresh])' );
		var ids = [];
		els.forEach( function ( el ) {
			var id = el.getAttribute( 'data-lkbp-views' );
			if ( ids.indexOf( id ) < 0 && ids.length < 50 ) {
				ids.push( id );
			}
		} );
		if ( ! ids.length ) {
			return;
		}
		fetch( cfg.views + ( cfg.views.indexOf( '?' ) > -1 ? '&' : '?' ) + 'ids=' + ids.join( ',' ), { credentials: 'omit', headers: { Accept: 'application/json' } } )
			.then( function ( r ) {
				return r.ok ? r.json() : {};
			} )
			.then( function ( data ) {
				els.forEach( function ( el ) {
					var d = data[ el.getAttribute( 'data-lkbp-views' ) ];
					el.setAttribute( 'data-lkbp-fresh', '1' );
					if ( d && d.t ) {
						el.textContent = d.t;
					}
				} );
			} )
			.catch( function () {} );
	}
	function queueViews() {
		if ( ! viewTimer ) {
			viewTimer = setTimeout( refreshViews, 400 );
		}
	}

	/* ------------------------------------------------------------------
	 * Load more on a list the filter bar printed (the free script binds the lists of the page itself).
	 * ---------------------------------------------------------------- */
	function bindMore( list ) {
		var wrap = list.querySelector( '.lekhana-more-wrap[data-lekhana-more]' );
		if ( ! wrap || wrap.lkbpBound ) {
			return;
		}
		wrap.lkbpBound = true;
		if ( window.lekhanaLayouts && 'function' === typeof window.lekhanaLayouts.more ) {
			window.lekhanaLayouts.more( wrap );
			return;
		}
		var items = list.querySelector( '[data-lekhana-items]' );
		var btn = wrap.querySelector( '.lekhana-load' );
		var live = wrap.querySelector( '[role=status]' );
		if ( ! items || ! btn || ! cfg.posts ) {
			return;
		}
		var label = btn.textContent;
		var busy = false;
		var observer = null;
		function finish() {
			if ( observer ) {
				observer.disconnect();
			}
			btn.remove();
			if ( live ) {
				live.textContent = t.end || '';
			}
		}
		function load( focusNew ) {
			if ( busy ) {
				return;
			}
			var page = parseInt( wrap.getAttribute( 'data-page' ), 10 ) + 1;
			if ( page > parseInt( wrap.getAttribute( 'data-max' ), 10 ) ) {
				finish();
				return;
			}
			busy = true;
			btn.setAttribute( 'aria-busy', 'true' );
			btn.textContent = t.more || '…';
			var url = cfg.posts + ( cfg.posts.indexOf( '?' ) > -1 ? '&' : '?' ) + 'state=' + encodeURIComponent( wrap.getAttribute( 'data-lekhana-more' ) ) + '&sig=' + encodeURIComponent( wrap.getAttribute( 'data-sig' ) ) + '&page=' + page;
			fetch( url, { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
				.then( function ( r ) {
					if ( ! r.ok ) {
						throw new Error( 'HTTP ' + r.status );
					}
					return r.json();
				} )
				.then( function ( data ) {
					var tpl = document.createElement( 'div' );
					tpl.innerHTML = data.html || '';
					var src = tpl.querySelector( '[data-lekhana-items]' ) || tpl;
					var added = [];
					while ( src.firstElementChild ) {
						var el = src.firstElementChild;
						el.classList.add( 'is-new' );
						items.appendChild( el );
						added.push( el );
					}
					wrap.setAttribute( 'data-page', String( page ) );
					if ( live ) {
						live.textContent = fmt( t.added || '%d', added.length );
					}
					list.dispatchEvent( new CustomEvent( 'lekhana:loaded', { bubbles: true, detail: { page: page, items: added } } ) );
					if ( focusNew && added[ 0 ] ) {
						var link = added[ 0 ].querySelector( 'a:not([tabindex="-1"])' );
						if ( link ) {
							link.focus( { preventScroll: true } );
						}
					}
					busy = false;
					btn.removeAttribute( 'aria-busy' );
					btn.textContent = label;
					if ( ! data.more ) {
						finish();
					}
				} )
				.catch( function () {
					busy = false;
					btn.removeAttribute( 'aria-busy' );
					btn.textContent = label;
					if ( live ) {
						live.textContent = t.error || '';
					}
				} );
		}
		btn.setAttribute( 'role', 'button' );
		btn.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			load( true );
		} );
		if ( 'infinite' === wrap.getAttribute( 'data-mode' ) && window.IntersectionObserver ) {
			observer = new IntersectionObserver( function ( en ) {
				if ( en[ 0 ].isIntersecting ) {
					load( false );
				}
			}, { rootMargin: '600px 0px' } );
			observer.observe( wrap );
		}
	}

	/* ------------------------------------------------------------------
	 * Filter bar.
	 * ---------------------------------------------------------------- */
	function filters( box ) {
		var form = box.matches( 'form' ) ? box : box.querySelector( 'form' );
		if ( ! form || box.lkbpReady ) {
			return;
		}
		box.lkbpReady = true;
		var live = '0' !== box.getAttribute( 'data-live' );
		var status = form.querySelector( '.lkbp-filters__status' );
		var reset = form.querySelector( '.lkbp-filters__reset' );
		var state = box.getAttribute( 'data-state' );
		var sig = box.getAttribute( 'data-sig' );
		var ctrl = null;
		var timer = 0;

		function target() {
			var sel = box.getAttribute( 'data-target' );
			var el = null;
			if ( sel ) {
				try {
					el = document.querySelector( sel );
				} catch ( e ) {
					el = null;
				}
			}
			if ( ! el ) {
				// The first list after the bar, else the first list of the page.
				var all = document.querySelectorAll( '.lekhana-posts' );
				for ( var i = 0; i < all.length; i++ ) {
					if ( box.compareDocumentPosition( all[ i ] ) & Node.DOCUMENT_POSITION_FOLLOWING ) {
						el = all[ i ];
						break;
					}
				}
				el = el || all[ 0 ] || null;
			}
			return el;
		}

		function params() {
			var p = new URLSearchParams();
			new FormData( form ).forEach( function ( v, k ) {
				if ( '' !== String( v ).trim() ) {
					p.append( k, String( v ).trim() );
				}
			} );
			return p;
		}

		function say( text ) {
			if ( status ) {
				status.textContent = text;
			}
		}

		function swap( list, html ) {
			var tpl = document.createElement( 'div' );
			tpl.innerHTML = html;
			var fresh = tpl.querySelector( '.lekhana-posts' );
			if ( ! fresh ) {
				return null;
			}
			// Keep extra classes of the place (embed, filtered list) so the page keeps its look.
			list.parentNode.replaceChild( fresh, list );
			// Styles printed for the new list's breakpoints are inside the list; scripts are not needed.
			return fresh;
		}

		function after( list ) {
			if ( ! list ) {
				return;
			}
			list.querySelectorAll( '[data-lkbp-carousel]' ).forEach( carousel );
			if ( list.classList.contains( 'lekhana-l-masonry' ) && window.lekhanaLayouts && window.lekhanaLayouts.masonry ) {
				window.lekhanaLayouts.masonry( list );
			}
			bindMore( list );
			queueViews();
			list.dispatchEvent( new CustomEvent( 'lkbp:filtered', { bubbles: true } ) );
		}

		function run() {
			var list = target();
			var p = params();
			var qs = p.toString();
			if ( reset ) {
				reset.hidden = ! qs;
			}
			// Address bar: the same filters work after a reload, and when shared.
			var url = new URL( window.location.href );
			Array.from( url.searchParams.keys() ).forEach( function ( k ) {
				if ( 0 === k.indexOf( 'mf_' ) || 'paged' === k ) {
					url.searchParams.delete( k );
				}
			} );
			url.pathname = url.pathname.replace( /\/page\/\d+\/?$/, '/' );
			p.forEach( function ( v, k ) {
				url.searchParams.append( k, v );
			} );
			if ( ! list ) {
				window.location.href = url.toString();
				return;
			}
			if ( ctrl ) {
				ctrl.abort();
			}
			ctrl = window.AbortController ? new AbortController() : null;
			list.classList.add( 'is-filtering' );
			list.setAttribute( 'aria-busy', 'true' );
			say( t.loading || '' );
			var req;
			if ( state && sig && cfg.filter ) {
				req = fetch( cfg.filter + ( cfg.filter.indexOf( '?' ) > -1 ? '&' : '?' ) + 'state=' + encodeURIComponent( state ) + '&sig=' + encodeURIComponent( sig ) + ( qs ? '&' + qs : '' ), { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: ctrl ? ctrl.signal : undefined } )
					.then( function ( r ) {
						if ( ! r.ok ) {
							throw new Error( 'HTTP ' + r.status );
						}
						return r.json();
					} )
					.then( function ( data ) {
						return { html: data.html || '', label: data.label || '' };
					} );
			} else {
				// No signed list (for example a builder page): read the same page with the filters.
				var idx = Array.prototype.indexOf.call( document.querySelectorAll( '.lekhana-posts' ), list );
				req = fetch( url.toString(), { credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined } )
					.then( function ( r ) {
						if ( ! r.ok && 404 !== r.status ) {
							throw new Error( 'HTTP ' + r.status );
						}
						return r.text();
					} )
					.then( function ( text ) {
						var doc = new DOMParser().parseFromString( text, 'text/html' );
						var lists = doc.querySelectorAll( '.lekhana-posts' );
						var found = lists[ idx ] || lists[ 0 ];
						if ( ! found ) {
							throw new Error( 'no list' );
						}
						return { html: found.outerHTML, label: '' };
					} );
			}
			req.then( function ( res ) {
				var fresh = swap( list, res.html );
				if ( ! fresh ) {
					throw new Error( 'no list' );
				}
				fresh.removeAttribute( 'aria-busy' );
				window.history.replaceState( null, '', url.toString() );
				say( res.label );
				after( fresh );
				// Bring the list into view when the bar is far above it.
				var top = fresh.getBoundingClientRect().top;
				if ( top < 0 || top > window.innerHeight * 0.8 ) {
					fresh.scrollIntoView( { behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth', block: 'start' } );
				}
			} ).catch( function ( err ) {
				if ( err && 'AbortError' === err.name ) {
					return;
				}
				list.classList.remove( 'is-filtering' );
				list.removeAttribute( 'aria-busy' );
				say( t.error || '' );
			} );
		}

		if ( ! live ) {
			return;
		}
		box.classList.add( 'is-js' );
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			run();
		} );
		form.addEventListener( 'change', function ( e ) {
			if ( 'search' === e.target.type ) {
				return;
			}
			run();
		} );
		form.addEventListener( 'input', function ( e ) {
			if ( 'search' !== e.target.type ) {
				return;
			}
			clearTimeout( timer );
			timer = setTimeout( run, 450 );
		} );
		if ( reset ) {
			reset.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				form.querySelectorAll( 'select' ).forEach( function ( s ) {
					s.selectedIndex = 0;
				} );
				form.querySelectorAll( 'input[type=search], input[type=text]' ).forEach( function ( i ) {
					i.value = '';
				} );
				form.querySelectorAll( 'input[type=radio][value=""]' ).forEach( function ( r ) {
					r.checked = true;
				} );
				run();
				var first = form.querySelector( 'select, input' );
				if ( first ) {
					first.focus();
				}
			} );
		}
	}

	/* ------------------------------------------------------------------
	 * Start.
	 * ---------------------------------------------------------------- */
	function init() {
		document.querySelectorAll( '[data-lkbp-carousel]' ).forEach( carousel );
		document.querySelectorAll( '[data-lkbp-filters], form.lkbp-filters[data-live="1"]' ).forEach( filters );
		queueViews();
		document.addEventListener( 'lekhana:loaded', function ( e ) {
			var list = e.target && e.target.closest ? e.target.closest( '.lekhana-posts' ) : null;
			if ( list && list.querySelector( '.lkbp-tl__list' ) ) {
				timeline( list );
			}
			queueViews();
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
