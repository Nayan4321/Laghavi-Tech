/* Laghavi Addons – Product Grid: "Load more", load while scrolling and quick view. Quick view is shared with the Product Carousel. */
( function () {
	'use strict';
	if ( ! window.LGAE ) {
		return;
	}

	function esc( s ) {
		var d = document.createElement( 'div' );
		d.textContent = s == null ? '' : String( s );
		return d.innerHTML;
	}

	/* ---------- Load more / load while scrolling ---------- */
	function paging( el ) {
		var box = el.querySelector( '.lgae-product-grid__more' );
		var list = el.querySelector( '.lgae-product-grid__items' );
		if ( ! box || ! list ) {
			return;
		}
		var btn = box.querySelector( '.lgae-product-grid__more-btn' );
		var live = box.querySelector( '[aria-live]' );
		var id = el.getAttribute( 'data-id' );
		var page = parseInt( box.getAttribute( 'data-page' ), 10 ) || 1;
		var max = parseInt( box.getAttribute( 'data-max' ), 10 ) || 1;
		var busy = false;
		var io = null;

		function nextUrl() {
			var u = new URL( btn.getAttribute( 'href' ), window.location.href );
			u.searchParams.set( box.getAttribute( 'data-var' ), String( page + 1 ) );
			return u.toString();
		}

		function load() {
			if ( busy || page >= max ) {
				return;
			}
			busy = true;
			btn.setAttribute( 'aria-busy', 'true' );
			fetch( nextUrl(), { credentials: 'same-origin', headers: { 'X-Requested-With': 'lgae-load-more' } } )
				.then( function ( r ) {
					if ( ! r.ok ) {
						throw new Error( r.status );
					}
					return r.text();
				} )
				.then( function ( html ) {
					var doc = new DOMParser().parseFromString( html, 'text/html' );
					var src = doc.querySelector( '.elementor-element-' + id + ' .lgae-product-grid__items' );
					var items = src ? src.children : [];
					var first = null;
					Array.prototype.slice.call( items ).forEach( function ( li ) {
						var node = document.importNode( li, true );
						list.appendChild( node );
						first = first || node;
					} );
					page++;
					if ( live ) {
						live.textContent = box.getAttribute( 'data-done' ) || '';
					}
					if ( first && 'load' === box.getAttribute( 'data-mode' ) ) {
						var a = first.querySelector( '.lgae-product-grid__title a, a[href]:not([tabindex="-1"])' );
						if ( a ) {
							a.focus( { preventScroll: true } );
						}
					}
					if ( ! items.length || page >= max ) {
						box.hidden = true;
						if ( io ) {
							io.disconnect();
						}
					}
					document.body.dispatchEvent( new CustomEvent( 'lgae-products-loaded', { detail: { widget: el } } ) );
				} )
				.catch( function () {
					// Fall back to a normal page load.
					window.location.href = nextUrl();
				} )
				.then( function () {
					busy = false;
					btn.removeAttribute( 'aria-busy' );
				} );
		}

		btn.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			load();
		} );
		if ( 'infinite' === box.getAttribute( 'data-mode' ) && 'IntersectionObserver' in window ) {
			io = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( en ) {
					if ( en.isIntersecting ) {
						load();
					}
				} );
			}, { rootMargin: '0px 0px 300px 0px' } );
			io.observe( box );
		}
	}

	/* ---------- Quick view ---------- */
	function quickView( el ) {
		var dlg = el.querySelector( '.lgae-product-grid__dialog' );
		if ( ! dlg || 'function' !== typeof dlg.showModal ) {
			return;
		}
		var api = dlg.getAttribute( 'data-api' );
		var t = LGAE.data( dlg, 'i18n', {} );
		var opener = null;

		function frame( inner ) {
			dlg.innerHTML = '<button type="button" class="lgae-product-grid__qv-close" aria-label="' + esc( t.close ) + '">&times;</button>' + inner;
			dlg.querySelector( '.lgae-product-grid__qv-close' ).addEventListener( 'click', function () {
				dlg.close();
			} );
		}

		function show( p ) {
			var img = p.images && p.images[ 0 ] ? '<img src="' + esc( p.images[ 0 ].src ) + '" alt="' + esc( p.images[ 0 ].alt || p.name ) + '">' : '';
			var cart = '';
			var simple = p.is_purchasable && p.is_in_stock && ! p.has_options && 'simple' === p.type;
			var a2c = p.add_to_cart || {};
			if ( simple ) {
				cart = '<a href="' + esc( a2c.url ) + '" data-quantity="1" data-product_id="' + esc( p.id ) + '" class="button add_to_cart_button ajax_add_to_cart lgae-product-grid__btn" rel="nofollow">' + esc( a2c.text ) + '</a>';
			} else {
				cart = '<a href="' + esc( p.permalink ) + '" class="button lgae-product-grid__btn">' + esc( a2c.text || t.details ) + '</a>';
			}
			// Name and short description come from this shop's own Store API, which returns them already sanitised.
			frame(
				'<div class="lgae-product-grid__qv-inner"><div class="lgae-product-grid__qv-media">' + img + '</div>' +
				'<div class="lgae-product-grid__qv-body"><h2 id="' + esc( dlg.id ) + '-t">' + p.name + '</h2>' +
				'<div class="lgae-product-grid__qv-price">' + ( p.price_html || '' ) + '</div>' +
				'<div class="lgae-product-grid__qv-text">' + ( p.short_description || '' ) + '</div>' +
				'<div class="lgae-product-grid__actions">' + cart + '</div>' +
				'<a class="lgae-product-grid__qv-link" href="' + esc( p.permalink ) + '">' + esc( t.details ) + ' &rarr;</a></div></div>'
			);
			dlg.setAttribute( 'aria-labelledby', dlg.id + '-t' );
			var close = dlg.querySelector( '.lgae-product-grid__qv-close' );
			if ( close ) {
				close.focus();
			}
		}

		dlg.id = dlg.id || 'lgae-qv-' + ( el.getAttribute( 'data-id' ) || Math.random().toString( 36 ).slice( 2 ) );
		el.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '.lgae-product-grid__qv' );
			if ( ! b || ! el.contains( b ) ) {
				return;
			}
			e.preventDefault();
			opener = b;
			frame( '<p class="lgae-product-grid__qv-status" role="status">' + esc( t.loading ) + '</p>' );
			dlg.removeAttribute( 'aria-labelledby' );
			dlg.showModal();
			fetch( api + encodeURIComponent( b.getAttribute( 'data-product' ) ), { credentials: 'same-origin' } )
				.then( function ( r ) {
					if ( ! r.ok ) {
						throw new Error( r.status );
					}
					return r.json();
				} )
				.then( show )
				.catch( function () {
					frame( '<p class="lgae-product-grid__qv-status" role="alert">' + esc( t.error ) + '</p>' );
				} );
		} );
		dlg.addEventListener( 'click', function ( e ) {
			if ( e.target === dlg ) {
				dlg.close();
			}
		} );
		dlg.addEventListener( 'close', function () {
			if ( opener ) {
				opener.focus();
			}
		} );
	}

	function init( el ) {
		paging( el );
		quickView( el );
	}
	// The Product Carousel calls this for its own quick view.
	LGAE.productQuickView = quickView;
	LGAE.ready( 'product-grid', init );
} )();
