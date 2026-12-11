/* Mega Menu: panels on hover or click, full keyboard use (arrows, Escape), sized to the screen, the menu or a fixed width;
   a menu button and accordion below the chosen width. */
LGAE.ready( 'mega-menu', function ( el ) {
	'use strict';
	var nav = el.querySelector( '.lgaep-mega-menu' );
	if ( ! nav ) {
		return;
	}
	var opts = LGAE.data( nav, 'lgaep', {} );
	var toggle = nav.querySelector( '.lgaep-mega-menu__toggle' );
	var items = Array.prototype.slice.call( nav.querySelectorAll( '.lgaep-mega-menu__list > .lgaep-mega-menu__item' ) );
	var mq = opts.bp && window.matchMedia ? window.matchMedia( '(max-width: ' + opts.bp + 'px)' ) : null;
	var hover = 'hover' === opts.trigger;
	var timers = new Map();
	var hoveredAt = new Map();
	nav.classList.add( 'is-js' );

	function mobile() {
		return mq ? mq.matches : false;
	}
	function trigger( li ) {
		return li.querySelector( ':scope > .lgaep-mega-menu__sub' );
	}
	function place( li ) {
		var drop = li.querySelector( ':scope > .lgaep-mega-menu__drop' );
		if ( ! drop || mobile() ) {
			return;
		}
		var nr = nav.getBoundingClientRect();
		var vw = document.documentElement.clientWidth;
		var w = li.getAttribute( 'data-width' );
		drop.style.left = '';
		drop.style.width = '';
		if ( 'full' === w ) {
			drop.style.left = -nr.left + 'px';
			drop.style.width = vw + 'px';
		} else if ( 'custom' === w ) {
			var want = Math.min( parseInt( li.getAttribute( 'data-w' ), 10 ) || 260, vw - 16 );
			var lr = li.getBoundingClientRect();
			var left = lr.left + lr.width / 2 - want / 2;
			left = Math.max( 8, Math.min( vw - want - 8, left ) );
			drop.style.width = want + 'px';
			drop.style.left = ( left - nr.left ) + 'px';
		}
	}
	function setOpen( li, open ) {
		var btn = trigger( li );
		if ( ! btn ) {
			return;
		}
		if ( open ) {
			items.forEach( function ( o ) {
				if ( o !== li && o.classList.contains( 'is-open' ) ) {
					setOpen( o, false );
				}
			} );
			place( li );
		}
		li.classList.toggle( 'is-open', open );
		btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
	}
	function closeAll() {
		items.forEach( function ( li ) {
			if ( li.classList.contains( 'is-open' ) ) {
				setOpen( li, false );
			}
		} );
	}
	function setPanel( open ) {
		if ( ! toggle ) {
			return;
		}
		nav.classList.toggle( 'is-open', open );
		toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( ! open ) {
			closeAll();
		}
	}
	function focusables( node ) {
		return Array.prototype.filter.call( node.querySelectorAll( 'a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])' ), function ( n ) {
			return n.offsetParent !== null || n.getClientRects().length;
		} );
	}
	function topFocus( li ) {
		return li.querySelector( ':scope > .lgaep-mega-menu__link' ) || trigger( li );
	}

	items.forEach( function ( li, idx ) {
		var btn = trigger( li );
		if ( btn ) {
			btn.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				/* A click right after the hover opened it keeps it open (touch-like devices send both). */
				if ( hover && ! mobile() && Date.now() - ( hoveredAt.get( li ) || 0 ) < 500 ) {
					setOpen( li, true );
					return;
				}
				setOpen( li, ! li.classList.contains( 'is-open' ) );
			} );
		}
		if ( hover && btn ) {
			li.addEventListener( 'mouseenter', function () {
				if ( mobile() ) {
					return;
				}
				window.clearTimeout( timers.get( li ) );
				if ( ! li.classList.contains( 'is-open' ) ) {
					hoveredAt.set( li, Date.now() );
				}
				setOpen( li, true );
			} );
			li.addEventListener( 'mouseleave', function () {
				if ( mobile() ) {
					return;
				}
				timers.set( li, window.setTimeout( function () {
					if ( ! li.contains( document.activeElement ) ) {
						setOpen( li, false );
					}
				}, 180 ) );
			} );
		}
		li.addEventListener( 'focusout', function ( e ) {
			if ( ! mobile() && li.classList.contains( 'is-open' ) && ! li.contains( e.relatedTarget ) ) {
				setOpen( li, false );
			}
		} );
		li.addEventListener( 'keydown', function ( e ) {
			var onTop = e.target === topFocus( li ) || e.target === btn;
			if ( 'Escape' === e.key ) {
				if ( li.classList.contains( 'is-open' ) ) {
					e.preventDefault();
					e.stopPropagation();
					setOpen( li, false );
					( btn || topFocus( li ) ).focus();
				}
				return;
			}
			if ( ! onTop || mobile() ) {
				return;
			}
			if ( 'ArrowRight' === e.key || 'ArrowLeft' === e.key ) {
				e.preventDefault();
				var n = items[ ( idx + ( 'ArrowRight' === e.key ? 1 : -1 ) + items.length ) % items.length ];
				var f = topFocus( n );
				if ( f ) {
					f.focus();
				}
			} else if ( 'ArrowDown' === e.key && btn ) {
				e.preventDefault();
				setOpen( li, true );
				var drop = li.querySelector( ':scope > .lgaep-mega-menu__drop' );
				var list = drop ? focusables( drop ) : [];
				if ( list[ 0 ] ) {
					list[ 0 ].focus();
				}
			}
		} );
	} );

	if ( toggle ) {
		toggle.addEventListener( 'click', function () {
			setPanel( ! nav.classList.contains( 'is-open' ) );
		} );
	}
	nav.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && toggle && mobile() && nav.classList.contains( 'is-open' ) ) {
			setPanel( false );
			toggle.focus();
		}
	} );
	document.addEventListener( 'click', function ( e ) {
		if ( ! nav.contains( e.target ) ) {
			closeAll();
			if ( mobile() ) {
				setPanel( false );
			}
		}
	} );
	window.addEventListener( 'resize', function () {
		items.forEach( function ( li ) {
			if ( li.classList.contains( 'is-open' ) ) {
				place( li );
			}
		} );
	} );
	if ( mq ) {
		var change = function () {
			setPanel( false );
			closeAll();
			nav.querySelectorAll( '.lgaep-mega-menu__drop' ).forEach( function ( d ) {
				d.style.left = '';
				d.style.width = '';
			} );
		};
		if ( mq.addEventListener ) {
			mq.addEventListener( 'change', change );
		} else if ( mq.addListener ) {
			mq.addListener( change );
		}
	}
} );
