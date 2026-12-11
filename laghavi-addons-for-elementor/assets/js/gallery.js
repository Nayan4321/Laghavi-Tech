/* Laghavi Addons – Filterable Gallery with its own lightbox. No library. */
( function () {
	'use strict';

	var box = null;

	/** One shared, accessible lightbox. */
	function lightbox( o ) {
		var t = o.i18n || {};
		if ( ! box ) {
			var el = document.createElement( 'div' );
			el.className = 'lgae-lightbox';
			el.hidden = true;
			el.setAttribute( 'role', 'dialog' );
			el.setAttribute( 'aria-modal', 'true' );
			var arrow = function ( d ) {
				return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' + d + '" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
			};
			el.innerHTML =
				'<p class="lgae-lightbox__count" aria-live="polite"></p>' +
				'<figure class="lgae-lightbox__figure"><img class="lgae-lightbox__img" alt="" /><figcaption class="lgae-lightbox__cap"></figcaption></figure>' +
				'<button type="button" class="lgae-lightbox__btn lgae-lightbox__prev">' + arrow( 'M15 5l-7 7 7 7' ) + '</button>' +
				'<button type="button" class="lgae-lightbox__btn lgae-lightbox__next">' + arrow( 'M9 5l7 7-7 7' ) + '</button>' +
				'<button type="button" class="lgae-lightbox__btn lgae-lightbox__close">' + arrow( 'M6 6l12 12M18 6 6 18' ) + '</button>';
			document.body.appendChild( el );
			box = {
				el: el,
				img: el.querySelector( '.lgae-lightbox__img' ),
				cap: el.querySelector( '.lgae-lightbox__cap' ),
				count: el.querySelector( '.lgae-lightbox__count' ),
				prev: el.querySelector( '.lgae-lightbox__prev' ),
				next: el.querySelector( '.lgae-lightbox__next' ),
				close: el.querySelector( '.lgae-lightbox__close' ),
				list: [],
				i: 0,
				o: {},
				back: null,
			};
			box.prev.addEventListener( 'click', function () {
				show( box.i - 1 );
			} );
			box.next.addEventListener( 'click', function () {
				show( box.i + 1 );
			} );
			box.close.addEventListener( 'click', hide );
			el.addEventListener( 'click', function ( e ) {
				if ( e.target === el ) {
					hide();
				}
			} );
			el.addEventListener( 'keydown', function ( e ) {
				var rtl = 'rtl' === document.documentElement.dir;
				if ( 'Escape' === e.key ) {
					hide();
				} else if ( 'ArrowRight' === e.key ) {
					show( box.i + ( rtl ? -1 : 1 ) );
				} else if ( 'ArrowLeft' === e.key ) {
					show( box.i + ( rtl ? 1 : -1 ) );
				} else if ( 'Tab' === e.key ) {
					var f = Array.prototype.filter.call( el.querySelectorAll( 'button' ), function ( b ) {
						return ! b.hidden;
					} );
					var first = f[ 0 ];
					var last = f[ f.length - 1 ];
					if ( e.shiftKey && document.activeElement === first ) {
						e.preventDefault();
						last.focus();
					} else if ( ! e.shiftKey && document.activeElement === last ) {
						e.preventDefault();
						first.focus();
					}
				}
			} );
			var sx = 0;
			var sy = 0;
			el.addEventListener(
				'touchstart',
				function ( e ) {
					sx = e.touches[ 0 ].clientX;
					sy = e.touches[ 0 ].clientY;
				},
				{ passive: true }
			);
			el.addEventListener( 'touchend', function ( e ) {
				var dx = e.changedTouches[ 0 ].clientX - sx;
				var dy = e.changedTouches[ 0 ].clientY - sy;
				if ( Math.abs( dx ) > 50 && Math.abs( dx ) > Math.abs( dy ) ) {
					show( box.i + ( dx < 0 ? 1 : -1 ) );
				} else if ( dy > 90 && Math.abs( dy ) > Math.abs( dx ) ) {
					hide();
				}
			} );
		}
		box.o = o;
		box.el.setAttribute( 'aria-label', t.dialog || 'Image viewer' );
		box.prev.setAttribute( 'aria-label', t.prev || 'Previous image' );
		box.next.setAttribute( 'aria-label', t.next || 'Next image' );
		box.close.setAttribute( 'aria-label', t.close || 'Close' );
		box.el.style.background = o.bg || '';
		return box;
	}

	function show( i ) {
		var n = box.list.length;
		if ( ! n ) {
			return;
		}
		i = ( i + n ) % n;
		box.i = i;
		var it = box.list[ i ];
		var t = box.o.i18n || {};
		box.img.classList.add( 'is-loading' );
		box.img.onload = function () {
			box.img.classList.remove( 'is-loading' );
		};
		box.img.src = it.src;
		box.img.alt = it.alt;
		box.cap.textContent = '';
		if ( box.o.caption && ( it.title || it.caption ) ) {
			if ( it.title ) {
				var s = document.createElement( 'strong' );
				s.textContent = it.title;
				box.cap.appendChild( s );
			}
			if ( it.caption ) {
				box.cap.appendChild( document.createTextNode( it.caption ) );
			}
		}
		box.count.textContent = box.o.counter && n > 1 ? ( t.count || '%1$s of %2$s' ).replace( '%1$s', String( i + 1 ) ).replace( '%2$s', String( n ) ) : '';
		box.prev.hidden = n < 2;
		box.next.hidden = n < 2;
		// Preload the neighbours.
		[ i + 1, i - 1 ].forEach( function ( k ) {
			var p = box.list[ ( k + n ) % n ];
			if ( p ) {
				new window.Image().src = p.src;
			}
		} );
	}

	function open( list, i, o, from ) {
		lightbox( o );
		box.list = list;
		box.back = from;
		box.el.hidden = false;
		document.documentElement.classList.add( 'lgae-no-scroll' );
		show( i );
		window.requestAnimationFrame( function () {
			box.el.classList.add( 'is-open' );
		} );
		box.close.focus();
	}

	function hide() {
		if ( ! box || box.el.hidden ) {
			return;
		}
		box.el.classList.remove( 'is-open' );
		box.el.hidden = true;
		box.img.removeAttribute( 'src' );
		document.documentElement.classList.remove( 'lgae-no-scroll' );
		if ( box.back && box.back.focus ) {
			box.back.focus();
		}
	}

	LGAE.ready( 'gallery', function ( el ) {
		var root = el.querySelector( '.lgae-gallery' );
		if ( ! root ) {
			return;
		}
		var o = LGAE.data( root, 'lgae', {} );
		var items = Array.prototype.slice.call( root.querySelectorAll( '.lgae-gallery__item' ) );
		var filters = Array.prototype.slice.call( root.querySelectorAll( '.lgae-gallery__filter' ) );
		var more = root.querySelector( '.lgae-gallery__more' );
		var empty = root.querySelector( '.lgae-gallery__empty' );
		var current = o.first || '*';
		var limit = o.more || 0;

		// Real image ratios for justified rows (images given by URL have no stored size).
		if ( root.classList.contains( 'lgae-gallery--justified' ) ) {
			items.forEach( function ( it ) {
				var img = it.querySelector( 'img' );
				var set = function () {
					if ( img.naturalWidth && img.naturalHeight ) {
						it.style.setProperty( '--lgae-r', ( img.naturalWidth / img.naturalHeight ).toFixed( 4 ) );
					}
				};
				if ( img.complete ) {
					set();
				} else {
					img.addEventListener( 'load', set );
				}
			} );
		}

		// Masonry: give each item a row span equal to its height in 1px rows.
		var masonry = root.classList.contains( 'lgae-gallery--masonry' );
		var grid = root.querySelector( '.lgae-gallery__grid' );
		var packing = 0;
		function pack() {
			if ( ! masonry ) {
				return;
			}
			window.cancelAnimationFrame( packing );
			packing = window.requestAnimationFrame( function () {
				var gap = parseFloat( window.getComputedStyle( grid ).columnGap ) || 0;
				root.classList.add( 'is-packed' );
				items.forEach( function ( it ) {
					if ( it.hidden ) {
						return;
					}
					var h = it.offsetHeight;
					it.style.gridRowEnd = 'span ' + Math.max( 1, Math.ceil( h + gap ) );
				} );
			} );
		}
		if ( masonry ) {
			items.forEach( function ( it ) {
				var img = it.querySelector( 'img' );
				if ( img && ! img.complete ) {
					img.addEventListener( 'load', pack );
				}
			} );
			if ( window.ResizeObserver ) {
				var lastW = 0;
				new window.ResizeObserver( function () {
					if ( grid.clientWidth !== lastW ) {
						lastW = grid.clientWidth;
						pack();
					}
				} ).observe( grid );
			}
		}

		function matches( it ) {
			return '*' === current || ( ' ' + it.getAttribute( 'data-cats' ) + ' ' ).indexOf( ' ' + current + ' ' ) > -1;
		}
		function apply( animate ) {
			var shown = 0;
			var total = 0;
			items.forEach( function ( it ) {
				var ok = matches( it );
				if ( ok ) {
					total++;
				}
				var vis = ok && ( ! limit || shown < limit );
				if ( vis ) {
					shown++;
				}
				var was = ! it.hidden;
				it.hidden = ! vis;
				it.classList.remove( 'is-hidden' );
				if ( vis && ( animate || ! was ) && ! LGAE.calm() ) {
					it.classList.remove( 'is-in' );
					void it.offsetWidth;
					it.classList.add( 'is-in' );
				}
			} );
			if ( more ) {
				more.hidden = ! limit || shown >= total;
			}
			if ( empty ) {
				empty.hidden = total > 0;
			}
			pack();
		}

		filters.forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				current = b.getAttribute( 'data-filter' ) || '*';
				filters.forEach( function ( f ) {
					f.setAttribute( 'aria-pressed', f === b ? 'true' : 'false' );
				} );
				limit = o.more || 0;
				apply( true );
			} );
		} );
		if ( more ) {
			more.addEventListener( 'click', function () {
				var before = items.filter( function ( it ) {
					return ! it.hidden;
				} ).length;
				limit += o.step || 3;
				apply( false );
				// Move focus to the first new image so keyboard users carry on from there.
				var vis = items.filter( function ( it ) {
					return ! it.hidden;
				} );
				var first = vis[ before ] && vis[ before ].querySelector( 'a' );
				if ( first ) {
					first.focus( { preventScroll: false } );
				}
			} );
		}
		apply( false );

		if ( o.lightbox ) {
			root.addEventListener( 'click', function ( e ) {
				var a = e.target.closest( 'a[data-lightbox]' );
				if ( ! a || ! root.contains( a ) ) {
					return;
				}
				e.preventDefault();
				var list = [];
				var start = 0;
				items.forEach( function ( it ) {
					var link = it.querySelector( 'a[data-lightbox]' );
					if ( it.hidden || ! link ) {
						return;
					}
					if ( link === a ) {
						start = list.length;
					}
					var img = it.querySelector( 'img' );
					list.push( {
						src: link.getAttribute( 'href' ),
						alt: img ? img.getAttribute( 'alt' ) : '',
						title: it.getAttribute( 'data-title' ) || '',
						caption: it.getAttribute( 'data-caption' ) || '',
					} );
				} );
				open( list, start, o, a );
			} );
		}
	} );
} )();
