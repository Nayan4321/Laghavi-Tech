/* Menu Cart: side panel with the mini cart; quantity changes and removal without a page reload. */
LGAE.ready( 'menu-cart', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgaep-menu-cart' );
	var toggle = root ? root.querySelector( 'button.lgaep-menu-cart__toggle' ) : null;
	var panel = toggle ? document.getElementById( toggle.getAttribute( 'aria-controls' ) ) : null;
	if ( ! root || ! toggle || ! panel ) {
		return;
	}
	var opts = {};
	try {
		opts = JSON.parse( root.getAttribute( 'data-lgaep' ) || '{}' );
	} catch ( e ) {}
	var editor = document.body.classList.contains( 'elementor-editor-active' );
	var drawer = panel.querySelector( '.lgaep-menu-cart__drawer' );
	var status = panel.querySelector( '.lgaep-menu-cart__status' );
	var $ = window.jQuery;
	var timer = 0;

	// A fixed panel inside a transformed header would be clipped: move it next to the body,
	// inside wrappers that keep the widget's own style rules working.
	if ( ! editor ) {
		var docEl = el.closest( '[data-elementor-id]' );
		var outer = document.createElement( 'div' );
		var inner = document.createElement( 'div' );
		if ( docEl ) {
			outer.className = 'elementor-' + docEl.getAttribute( 'data-elementor-id' ) + ' lgaep-menu-cart-host';
		} else {
			outer.className = 'lgaep-menu-cart-host';
		}
		inner.className = el.className.split( ' ' ).filter( function ( c ) {
			return /^elementor-(element|widget)/.test( c );
		} ).join( ' ' );
		inner.classList.add( 'lgaep-menu-cart-host__el' );
		inner.appendChild( panel );
		outer.appendChild( inner );
		document.body.appendChild( outer );
	}

	function focusables() {
		return Array.prototype.filter.call(
			drawer.querySelectorAll( 'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])' ),
			function ( n ) {
				return n.offsetParent !== null;
			}
		);
	}

	function open() {
		if ( ! panel.hidden && panel.classList.contains( 'is-open' ) ) {
			return;
		}
		panel.hidden = false;
		document.documentElement.classList.add( 'lgaep-menu-cart-lock' );
		toggle.setAttribute( 'aria-expanded', 'true' );
		window.requestAnimationFrame( function () {
			panel.classList.add( 'is-open' );
			var close = drawer.querySelector( '.lgaep-menu-cart__close' );
			( close || drawer ).focus();
		} );
	}

	function close( noFocus ) {
		if ( panel.hidden ) {
			return;
		}
		panel.classList.remove( 'is-open' );
		toggle.setAttribute( 'aria-expanded', 'false' );
		document.documentElement.classList.remove( 'lgaep-menu-cart-lock' );
		window.setTimeout( function () {
			if ( ! panel.classList.contains( 'is-open' ) ) {
				panel.hidden = true;
			}
		}, LGAE.calm() ? 0 : 320 );
		if ( ! noFocus ) {
			toggle.focus();
		}
	}

	toggle.addEventListener( 'click', function () {
		if ( editor ) {
			return;
		}
		if ( 'true' === toggle.getAttribute( 'aria-expanded' ) ) {
			close();
		} else {
			open();
		}
	} );

	panel.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '[data-lgaep-close]' ) && ! editor ) {
			close();
		}
	} );

	panel.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			e.preventDefault();
			close();
			return;
		}
		if ( 'Tab' !== e.key ) {
			return;
		}
		var list = focusables();
		if ( ! list.length ) {
			e.preventDefault();
			return;
		}
		var first = list[ 0 ];
		var last = list[ list.length - 1 ];
		if ( e.shiftKey && ( document.activeElement === first || document.activeElement === drawer ) ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && document.activeElement === last ) {
			e.preventDefault();
			first.focus();
		}
	} );

	/* Quantity and removal ------------------------------------------------ */

	function say( text ) {
		if ( status ) {
			status.textContent = '';
			window.setTimeout( function () {
				status.textContent = text;
			}, 30 );
		}
	}

	function applyFragments( data ) {
		if ( ! data || ! data.fragments ) {
			return;
		}
		Object.keys( data.fragments ).forEach( function ( sel ) {
			var html = data.fragments[ sel ];
			document.querySelectorAll( sel ).forEach( function ( node ) {
				var tmp = document.createElement( 'div' );
				tmp.innerHTML = html;
				if ( tmp.firstElementChild ) {
					node.replaceWith( tmp.firstElementChild );
				}
			} );
		} );
		if ( $ ) {
			// Lets WooCommerce store the fresh fragments and tells other parts of the page.
			$( document.body ).trigger( 'removed_from_cart', [ data.fragments, data.cart_hash, null ] );
			$( document.body ).trigger( 'lgaep_cart_changed' );
			if ( 'cart' === opts.page ) {
				$( document.body ).trigger( 'wc_update_cart' );
			} else if ( 'checkout' === opts.page ) {
				$( document.body ).trigger( 'update_checkout' );
			}
		}
	}

	function send( key, qty, focusSel ) {
		var body = panel.querySelector( '.lgaep-menu-cart__body' );
		if ( ! opts.ajax || ! body ) {
			return;
		}
		body.setAttribute( 'aria-busy', 'true' );
		body.classList.add( 'is-busy' );
		var form = new FormData();
		form.append( 'key', key );
		form.append( 'qty', String( qty ) );
		form.append( 'nonce', body.getAttribute( 'data-nonce' ) || '' );
		fetch( opts.ajax.replace( '%%endpoint%%', 'lgaep_cart_qty' ), { method: 'POST', credentials: 'same-origin', body: form } )
			.then( function ( r ) {
				return r.json().catch( function () {
					return null;
				} ).then( function ( json ) {
					if ( ! r.ok || ! json || ! json.fragments ) {
						throw new Error( 'cart' );
					}
					return json;
				} );
			} )
			.then( function ( json ) {
				applyFragments( json );
				var fresh = panel.querySelector( '.lgaep-menu-cart__body' );
				var count = document.querySelector( '.lgaep-menu-cart__label' );
				say( count ? count.textContent : '' );
				var target = fresh && focusSel ? fresh.querySelector( focusSel ) : null;
				( target || panel.querySelector( '.lgaep-menu-cart__close' ) || drawer ).focus();
			} )
			.catch( function () {
				body.removeAttribute( 'aria-busy' );
				body.classList.remove( 'is-busy' );
				say( opts.error || '' );
			} );
	}

	function keySel( key, part ) {
		return '.lgaep-menu-cart__item[data-key="' + key + '"] ' + part;
	}

	panel.addEventListener( 'click', function ( e ) {
		if ( editor ) {
			return;
		}
		var item = e.target.closest( '.lgaep-menu-cart__item' );
		if ( ! item ) {
			return;
		}
		var key = item.getAttribute( 'data-key' );
		var input = item.querySelector( '.lgaep-menu-cart__input' );
		if ( e.target.closest( '.lgaep-menu-cart__remove' ) ) {
			send( key, 0, null );
			return;
		}
		var step = e.target.closest( '.lgaep-menu-cart__step' );
		if ( step && input ) {
			var next = Math.max( 0, ( parseInt( input.value, 10 ) || 0 ) + parseInt( step.getAttribute( 'data-step' ), 10 ) );
			var max = parseInt( input.getAttribute( 'max' ), 10 );
			if ( max > 0 ) {
				next = Math.min( next, max );
			}
			input.value = next;
			window.clearTimeout( timer );
			timer = window.setTimeout( function () {
				send( key, next, keySel( key, '.lgaep-menu-cart__step[data-step="' + step.getAttribute( 'data-step' ) + '"]' ) );
			}, 350 );
		}
	} );

	panel.addEventListener( 'change', function ( e ) {
		var input = e.target.closest( '.lgaep-menu-cart__input' );
		if ( ! input || editor ) {
			return;
		}
		var item = input.closest( '.lgaep-menu-cart__item' );
		var key = item.getAttribute( 'data-key' );
		send( key, Math.max( 0, parseInt( input.value, 10 ) || 0 ), keySel( key, '.lgaep-menu-cart__input' ) );
	} );

	panel.addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' === e.key && e.target.classList.contains( 'lgaep-menu-cart__input' ) ) {
			e.preventDefault();
			e.target.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
	} );

	if ( $ && ! editor ) {
		$( document.body ).on( 'added_to_cart', function () {
			// With several menu carts (desktop and phone headers) only the first visible one opens.
			var shared = ( window.LGAEP = window.LGAEP || {} );
			if ( ! opts.auto || null === toggle.offsetParent || Date.now() - ( shared.menuCartOpened || 0 ) < 800 ) {
				return;
			}
			shared.menuCartOpened = Date.now();
			open();
		} );
	}
} );
