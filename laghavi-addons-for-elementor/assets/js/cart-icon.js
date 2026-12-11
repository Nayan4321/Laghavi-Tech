/* Cart Icon: open the mini cart and keep the count and total up to date. */
LGAE.ready( 'cart-icon', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgae-cart-icon' );
	if ( ! root ) {
		return;
	}
	var opts = LGAE.data( root, 'lgae-cart', {} );
	var btn = root.querySelector( 'button.lgae-cart-icon__button' );
	var drop = root.querySelector( '.lgae-cart-icon__dropdown' );

	function setOpen( open, focusBack ) {
		if ( ! btn ) {
			return;
		}
		root.classList.toggle( 'is-open', open );
		btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( open ) {
			root.classList.remove( 'is-left' );
			var r = drop.getBoundingClientRect();
			if ( r.left < 8 ) {
				root.classList.add( 'is-left' );
			}
		} else if ( focusBack ) {
			btn.focus();
		}
	}
	if ( btn ) {
		btn.addEventListener( 'click', function () {
			setOpen( ! root.classList.contains( 'is-open' ), false );
		} );
		root.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && root.classList.contains( 'is-open' ) ) {
				setOpen( false, true );
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( root.classList.contains( 'is-open' ) && ! root.contains( e.target ) ) {
				setOpen( false, false );
			}
		} );
	}

	/* ---------- Keep count and total fresh (cached pages, added to cart) ---------- */
	function money( minor, t ) {
		var unit = parseInt( t.currency_minor_unit, 10 ) || 0;
		var n = ( parseInt( minor, 10 ) || 0 ) / Math.pow( 10, unit );
		var parts = n.toFixed( unit ).split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, t.currency_thousand_separator || ',' );
		return ( t.currency_prefix || '' ) + parts.join( t.currency_decimal_separator || '.' ) + ( t.currency_suffix || '' );
	}
	function refresh() {
		if ( ! opts.api || ! window.fetch ) {
			return;
		}
		window.fetch( opts.api, { credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.ok ? r.json() : null;
			} )
			.then( function ( cart ) {
				if ( ! cart || ! cart.totals ) {
					return;
				}
				var count = parseInt( cart.items_count, 10 ) || 0;
				var c = root.querySelector( '.lgae-cart-icon__count' );
				var t = root.querySelector( '.lgae-cart-icon__total' );
				var l = root.querySelector( '.lgae-cart-icon__label' );
				if ( c ) {
					c.textContent = String( count );
				}
				if ( t ) {
					t.textContent = money( cart.totals.total_items, cart.totals );
				}
				if ( l ) {
					l.textContent = l.textContent.replace( /\d+/, String( count ) );
				}
				root.classList.toggle( 'is-empty', 0 === count );
			} )
			.catch( function () {} );
	}
	if ( window.jQuery ) {
		window.jQuery( document.body ).on( 'added_to_cart removed_from_cart wc_fragments_refreshed updated_wc_div', refresh );
	}
	if ( /woocommerce_items_in_cart=/.test( document.cookie ) ) {
		refresh();
	}
} );
