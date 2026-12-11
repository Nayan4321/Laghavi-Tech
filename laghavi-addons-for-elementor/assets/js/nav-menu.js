/* Navigation Menu: submenus (hover or click, keyboard), mobile dropdown or side panel. */
LGAE.ready( 'nav-menu', function ( el ) {
	'use strict';
	var nav = el.querySelector( '.lgae-nav-menu' );
	if ( ! nav ) {
		return;
	}
	var opts = LGAE.data( nav, 'lgae-nav', {} );
	var toggle = nav.querySelector( '.lgae-nav-menu__toggle' );
	var panel = nav.querySelector( '.lgae-nav-menu__panel' );
	var closeBtn = nav.querySelector( '.lgae-nav-menu__close' );
	var overlay = nav.querySelector( '.lgae-nav-menu__overlay' );
	var offcanvas = nav.classList.contains( 'lgae-nav-menu--offcanvas' );
	var full = nav.classList.contains( 'lgae-nav-menu--full' );
	var widths = { mobile: 767, tablet: 1024 };
	var bp = nav.classList.contains( 'lgae-nav-menu--bp-all' ) ? 'all' : nav.classList.contains( 'lgae-nav-menu--bp-none' ) ? 'none' : nav.classList.contains( 'lgae-nav-menu--bp-mobile' ) ? 'mobile' : 'tablet';
	var mq = widths[ bp ] && window.matchMedia ? window.matchMedia( '(max-width: ' + widths[ bp ] + 'px)' ) : null;

	function isMobile() {
		return 'all' === bp || ( mq ? mq.matches : false );
	}

	/* ---------- Submenus ---------- */
	function setSub( li, open ) {
		var btn = li.querySelector( ':scope > .lgae-nav-menu__sub-toggle' );
		li.classList.toggle( 'is-open', open );
		li.classList.toggle( 'is-closed', ! open );
		if ( btn ) {
			btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
		if ( ! open ) {
			li.querySelectorAll( '.lgae-nav-menu__item.is-open' ).forEach( function ( child ) {
				setSub( child, false );
			} );
		}
	}
	function closeSiblings( li ) {
		var parent = li.parentElement;
		if ( ! parent ) {
			return;
		}
		Array.prototype.forEach.call( parent.children, function ( sib ) {
			if ( sib !== li && sib.classList.contains( 'is-open' ) ) {
				setSub( sib, false );
			}
		} );
	}
	function closeAllSubs() {
		nav.querySelectorAll( '.lgae-nav-menu__item.is-open' ).forEach( function ( li ) {
			setSub( li, false );
		} );
	}

	nav.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '.lgae-nav-menu__sub-toggle' );
		if ( btn && nav.contains( btn ) ) {
			e.preventDefault();
			var li = btn.parentElement;
			var open = ! li.classList.contains( 'is-open' );
			if ( open && ! isMobile() ) {
				closeSiblings( li );
			}
			setSub( li, open );
			return;
		}
		var link = e.target.closest( '.lgae-nav-menu__link' );
		if ( ! link || ! nav.contains( link ) ) {
			return;
		}
		var item = link.parentElement;
		var href = link.getAttribute( 'href' ) || '';
		// A parent item without a real link opens its submenu.
		if ( item.classList.contains( 'has-sub' ) && ( '' === href || '#' === href ) ) {
			e.preventDefault();
			var o = ! item.classList.contains( 'is-open' );
			if ( o && ! isMobile() ) {
				closeSiblings( item );
			}
			setSub( item, o );
			return;
		}
		if ( isMobile() && opts.close && nav.classList.contains( 'is-open' ) ) {
			setPanel( false, false );
		}
	} );

	// Hover mode: let the pointer close a submenu opened by keyboard or touch.
	if ( 'hover' === opts.open ) {
		nav.addEventListener( 'mouseover', function ( e ) {
			var li = e.target.closest( '.lgae-nav-menu__item' );
			if ( li && ! isMobile() ) {
				li.classList.remove( 'is-closed' );
			}
		} );
		nav.addEventListener( 'focusin', function ( e ) {
			if ( 'A' === e.target.tagName ) {
				var li = e.target.parentElement;
				if ( li && li.classList.contains( 'is-closed' ) ) {
					li.classList.remove( 'is-closed' );
				}
			}
		} );
	}

	// Close submenus when focus leaves them (desktop).
	nav.addEventListener( 'focusout', function ( e ) {
		if ( isMobile() ) {
			return;
		}
		var li = e.target.closest( '.lgae-nav-menu__item.is-open' );
		if ( li && ! li.contains( e.relatedTarget ) ) {
			setSub( li, false );
		}
	} );

	/* ---------- Mobile panel ---------- */
	function place() {
		if ( ! full || ! panel || ! isMobile() ) {
			return;
		}
		panel.style.left = '0px';
		var r = nav.getBoundingClientRect();
		var vw = document.documentElement.clientWidth;
		panel.style.left = -r.left + 'px';
		panel.style.right = 'auto';
		panel.style.width = vw + 'px';
		var top = r.bottom + 8;
		panel.style.maxHeight = Math.max( 200, window.innerHeight - top - 8 ) + 'px';
	}
	function setPanel( open, focus ) {
		if ( ! toggle ) {
			return;
		}
		nav.classList.toggle( 'is-open', open );
		toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( offcanvas ) {
			document.documentElement.classList.toggle( 'lgae-nav-locked', open );
		}
		if ( open ) {
			place();
			if ( offcanvas && focus ) {
				window.setTimeout( function () {
					( closeBtn || panel.querySelector( 'a' ) ).focus();
				}, 50 );
			}
		} else {
			closeAllSubs();
			if ( focus ) {
				toggle.focus();
			}
		}
	}
	if ( toggle ) {
		toggle.addEventListener( 'click', function () {
			setPanel( ! nav.classList.contains( 'is-open' ), true );
		} );
	}
	if ( closeBtn ) {
		closeBtn.addEventListener( 'click', function () {
			setPanel( false, true );
		} );
	}
	if ( overlay ) {
		overlay.addEventListener( 'click', function () {
			setPanel( false, true );
		} );
	}

	// Escape closes the innermost open thing; Tab stays inside the side panel.
	nav.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			var li = e.target.closest( '.lgae-nav-menu__item.is-open' ) || nav.querySelector( '.lgae-nav-menu__item.is-open' );
			if ( li && ! isMobile() ) {
				setSub( li, false );
				var b = li.querySelector( ':scope > .lgae-nav-menu__sub-toggle' );
				if ( b ) {
					b.focus();
				}
				return;
			}
			if ( nav.classList.contains( 'is-open' ) ) {
				setPanel( false, true );
			}
			return;
		}
		if ( 'Tab' === e.key && offcanvas && isMobile() && nav.classList.contains( 'is-open' ) ) {
			var f = Array.prototype.filter.call( panel.querySelectorAll( 'a, button' ), function ( n ) {
				return n.offsetParent !== null;
			} );
			if ( ! f.length ) {
				return;
			}
			if ( e.shiftKey && document.activeElement === f[ 0 ] ) {
				e.preventDefault();
				f[ f.length - 1 ].focus();
			} else if ( ! e.shiftKey && document.activeElement === f[ f.length - 1 ] ) {
				e.preventDefault();
				f[ 0 ].focus();
			}
		}
	} );

	// Click outside closes submenus and the dropdown.
	document.addEventListener( 'click', function ( e ) {
		if ( nav.contains( e.target ) ) {
			return;
		}
		if ( ! isMobile() ) {
			closeAllSubs();
		} else if ( ! offcanvas && nav.classList.contains( 'is-open' ) ) {
			setPanel( false, false );
		}
	} );

	function apply() {
		var m = isMobile();
		nav.classList.toggle( 'is-mobile', m );
		if ( ! m ) {
			if ( nav.classList.contains( 'is-open' ) ) {
				setPanel( false, false );
			}
			if ( panel ) {
				panel.style.left = panel.style.right = panel.style.width = panel.style.maxHeight = '';
			}
		}
		closeAllSubs();
	}
	if ( mq ) {
		if ( mq.addEventListener ) {
			mq.addEventListener( 'change', apply );
		} else if ( mq.addListener ) {
			mq.addListener( apply );
		}
	}
	window.addEventListener( 'resize', function () {
		if ( nav.classList.contains( 'is-open' ) ) {
			place();
		}
	} );
	apply();
} );
