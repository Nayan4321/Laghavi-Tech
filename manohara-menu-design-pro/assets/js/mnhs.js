/* Manohara Menu Design Pro – header & footer sets: phone layout, menus, search, account, sticky behaviour, footer reveal. No dependencies. */
( function () {
	'use strict';
	var doc = document.documentElement;
	doc.classList.add( 'mnhs-js' );
	var header = document.getElementById( 'mnhs-header' );
	var footer = document.getElementById( 'mnhs-footer' );
	var bp = ( window.mnhsSite && window.mnhsSite.bp ) || 1024;
	var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	if ( header ) {
		var nav = header.querySelector( '.mnhs-nav' );
		var scrim = header.querySelector( '.mnhs-scrim' );
		var isBar = header.classList.contains( 'mnhs-h-bar' );
		var lastFocus = null;

		// Skip link: block themes have no wrapper of ours, so point it at the page's main area.
		var skip = header.querySelector( '.mnhs-skip' );
		if ( skip && ! document.getElementById( 'mnhs-content' ) ) {
			var main = document.querySelector( 'main, #main, #content, .site-main' );
			if ( main ) {
				main.id = main.id || 'mnhs-main';
				skip.setAttribute( 'href', '#' + main.id );
			} else {
				skip.remove();
			}
		}

		// Stagger number for each top-level link.
		if ( nav ) {
			nav.querySelectorAll( '.mnhs-menu > li' ).forEach( function ( li, i ) {
				li.style.setProperty( '--i', i );
			} );
			// Open and close buttons for sub-menus in the drawer and the full-screen menus.
			nav.querySelectorAll( '.mnhs-menu li' ).forEach( function ( li ) {
				// A mega menu opens in the phone menu too, in place of the item's sub-menu links.
				var mega = li.querySelector( ':scope > .mnhp-panel' );
				var sub = mega || li.querySelector( ':scope > .sub-menu' );
				if ( ! sub ) {
					return;
				}
				if ( mega ) {
					li.classList.add( 'mnhs-has-mega' );
				}
				var a = li.querySelector( ':scope > a' );
				var b = document.createElement( 'button' );
				b.type = 'button';
				b.className = 'mnhs-sub-toggle';
				b.setAttribute( 'aria-expanded', 'false' );
				b.setAttribute( 'aria-label', ( a ? a.textContent.trim() + ': ' : '' ) + ( header.getAttribute( 'data-sub-label' ) || 'sub-menu' ) );
				b.innerHTML = '<svg class="mnhs-i" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>';
				sub.parentNode.insertBefore( b, sub );
				b.addEventListener( 'click', function () {
					var open = li.classList.toggle( 'is-sub-open' );
					b.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				} );
				// In the phone menu the whole item opens and closes its sub-menu; the arrow only shows
				// there is one. An item that links to a page opens on the first tap, the next tap follows it.
				if ( a ) {
					a.addEventListener( 'click', function ( e ) {
						if ( ! nav.classList.contains( 'is-panel' ) && ! header.classList.contains( 'mnhs-compact' ) ) {
							return;
						}
						var href = a.getAttribute( 'href' ) || '';
						if ( '' !== href && '#' !== href && li.classList.contains( 'is-sub-open' ) ) {
							return;
						}
						e.preventDefault();
						e.stopImmediatePropagation();
						b.click();
					}, true );
				}
			} );
		}

		// Phone and tablet layout for the "bar" sets: the menu becomes a drawer.
		var compactQuery = window.matchMedia( '(max-width: ' + bp + 'px)' );
		var menuList = nav ? nav.querySelector( '.mnhs-menu' ) : null;
		function layout( on ) {
			header.classList.toggle( 'mnhs-compact', on );
			if ( isBar && nav ) {
				nav.classList.toggle( 'mnhs-h-bar-nav', ! on );
				nav.classList.toggle( 'is-panel', on );
			}
		}
		// Rows the bar menu needs (long words in some languages make it wrap).
		function rows() {
			var tops = [];
			Array.prototype.forEach.call( menuList.children, function ( li ) {
				var t = li.offsetTop;
				if ( li.offsetWidth && tops.indexOf( t ) < 0 ) {
					tops.push( t );
				}
			} );
			return tops.length;
		}
		function compact() {
			var on = compactQuery.matches;
			layout( on );
			// The bar fits itself to the words of each language: items move to a second line with less
			// space between them, and when two lines are not enough the phone menu is used at that width.
			if ( ! on && isBar && menuList ) {
				header.classList.remove( 'mnhs-tight' );
				if ( rows() > 1 ) {
					header.classList.add( 'mnhs-tight' );
				}
				if ( rows() > 2 || menuList.scrollWidth > nav.clientWidth + 1 ) {
					on = true;
					layout( true );
				}
			}
			header.classList.toggle( 'mnhs-fit-compact', on && ! compactQuery.matches );
			if ( ! on && isBar ) {
				setOpen( false, true );
			}
			measure();
		}
		var fitTimer = 0;
		function refit() {
			window.clearTimeout( fitTimer );
			fitTimer = window.setTimeout( function () {
				if ( ! header.classList.contains( 'is-open' ) ) {
					compact();
				}
			}, 120 );
		}

		// Height, used to hide the header and to place the see-through header.
		function measure() {
			doc.style.setProperty( '--mnhs-h', header.offsetHeight + 'px' );
		}

		function focusables( root ) {
			return Array.prototype.filter.call( root.querySelectorAll( 'a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])' ), function ( el ) {
				return el.offsetWidth || el.offsetHeight || el.getClientRects().length;
			} );
		}

		function setOpen( open, quiet ) {
			if ( ! nav || header.classList.contains( 'is-open' ) === open ) {
				return;
			}
			header.classList.toggle( 'is-open', open );
			doc.classList.toggle( 'mnhs-lock', open );
			if ( scrim ) {
				scrim.hidden = ! open || ! header.classList.contains( 'mnhs-h-bar' ) && ! header.classList.contains( 'mnhs-h-card' );
			}
			header.querySelectorAll( '[data-mnhs-toggle="menu"][aria-expanded]' ).forEach( function ( b ) {
				b.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			} );
			if ( open ) {
				lastFocus = document.activeElement;
				setTimeout( function () {
					var f = focusables( nav );
					// The close button takes the focus: a ring on the first link looks like a selected item.
					var close = nav.querySelector( '.mnhs-close' );
					var first = close && close.offsetParent ? close : nav.querySelector( '.mnhs-menu a' ) || f[ 0 ];
					if ( first ) {
						first.focus( { preventScroll: true } );
					}
				}, reduce ? 0 : 320 );
			} else if ( ! quiet && lastFocus && lastFocus.focus ) {
				lastFocus.focus( { preventScroll: true } );
			}
		}

		function closeOthers( except ) {
			header.querySelectorAll( '[data-mnhs-toggle="search"], [data-mnhs-toggle="acc"]' ).forEach( function ( b ) {
				if ( b !== except && b.getAttribute( 'aria-expanded' ) === 'true' ) {
					b.setAttribute( 'aria-expanded', 'false' );
					var p = document.getElementById( b.getAttribute( 'aria-controls' ) );
					if ( p ) {
						p.hidden = true;
					}
				}
			} );
		}

		header.addEventListener( 'click', function ( e ) {
			var t = e.target.closest( '[data-mnhs-toggle]' );
			if ( ! t ) {
				// A link in the open menu that points to this page (#section): close the menu.
				var link = e.target.closest( '.mnhs-nav a[href*="#"]' );
				if ( link && header.classList.contains( 'is-open' ) ) {
					setOpen( false, true );
				}
				return;
			}
			var what = t.getAttribute( 'data-mnhs-toggle' );
			if ( 'menu' === what ) {
				closeOthers( null );
				setOpen( ! header.classList.contains( 'is-open' ) );
				return;
			}
			var panel = document.getElementById( t.getAttribute( 'aria-controls' ) );
			if ( ! panel ) {
				return;
			}
			var open = t.getAttribute( 'aria-expanded' ) !== 'true';
			closeOthers( t );
			t.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			panel.hidden = ! open;
			if ( open ) {
				var input = panel.querySelector( 'input:not([type=hidden])' );
				if ( input ) {
					input.focus();
				}
			}
		} );

		// Escape closes; Tab stays inside the open menu.
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				if ( header.classList.contains( 'is-open' ) ) {
					setOpen( false );
				}
				closeOthers( null );
			}
			if ( 'Tab' === e.key && header.classList.contains( 'is-open' ) && nav ) {
				var f = focusables( nav );
				if ( ! f.length ) {
					return;
				}
				if ( e.shiftKey && document.activeElement === f[ 0 ] ) {
					f[ f.length - 1 ].focus();
					e.preventDefault();
				} else if ( ! e.shiftKey && document.activeElement === f[ f.length - 1 ] ) {
					f[ 0 ].focus();
					e.preventDefault();
				}
			}
		} );

		// Clicks outside close the search and account panels.
		document.addEventListener( 'click', function ( e ) {
			if ( ! e.target.closest( '.mnhs-acc, .mnhs-search, [data-mnhs-toggle="search"]' ) ) {
				closeOthers( null );
			}
		} );

		// Scrolling: shadow, slimmer header, hide going down and show going up.
		var mode = header.getAttribute( 'data-mnhs-sticky' );
		var lastY = window.scrollY;
		var ticking = false;
		function onScroll() {
			ticking = false;
			var y = window.scrollY;
			header.classList.toggle( 'is-scrolled', y > 8 );
			if ( 'smart' === mode ) {
				var h = header.offsetHeight;
				if ( y > lastY + 4 && y > h * 1.5 && ! header.classList.contains( 'is-open' ) && ! header.querySelector( '.mnhp-open, [aria-expanded="true"]' ) ) {
					header.classList.add( 'is-hidden' );
				} else if ( y < lastY - 4 || y <= h ) {
					header.classList.remove( 'is-hidden' );
				}
			}
			lastY = y;
		}
		window.addEventListener( 'scroll', function () {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( onScroll );
			}
		}, { passive: true } );
		// Keyboard users always see the header.
		header.addEventListener( 'focusin', function () {
			header.classList.remove( 'is-hidden' );
		} );

		if ( compactQuery.addEventListener ) {
			compactQuery.addEventListener( 'change', compact );
		} else if ( compactQuery.addListener ) {
			compactQuery.addListener( compact );
		}
		window.addEventListener( 'resize', measure, { passive: true } );
		window.addEventListener( 'resize', refit, { passive: true } );
		window.addEventListener( 'load', compact );
		if ( document.fonts && document.fonts.ready ) {
			document.fonts.ready.then( compact );
		}
		compact();
		onScroll();
	}

	if ( footer ) {
		// The giant name fills the width.
		var word = footer.querySelector( '.mnhs-wordmark' );
		function fit() {
			if ( ! word ) {
				return;
			}
			word.style.fontSize = '';
			var avail = word.clientWidth;
			var need = 0;
			word.querySelectorAll( 'span' ).forEach( function ( sp ) {
				need += sp.getBoundingClientRect().width;
			} );
			if ( need > avail ) {
				var size = parseFloat( getComputedStyle( word ).fontSize );
				word.style.fontSize = Math.max( 24, Math.floor( size * avail / need ) - 1 ) + 'px';
			}
		}
		fit();
		window.addEventListener( 'resize', fit, { passive: true } );
		window.addEventListener( 'load', fit );
		if ( document.fonts && document.fonts.ready ) {
			document.fonts.ready.then( fit );
		}

		// Parts rise in when the footer comes into view.
		if ( reduce || ! ( 'IntersectionObserver' in window ) ) {
			footer.classList.add( 'is-in' );
		} else {
			var io = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( en ) {
					if ( en.isIntersecting ) {
						footer.classList.add( 'is-in' );
						io.disconnect();
					}
				} );
			}, { threshold: 0, rootMargin: '0px 0px -40px 0px' } );
			io.observe( footer );
			// Safety net: never leave the footer hidden (page builders, lazy scripts, odd scrolling).
			var check = function () {
				if ( footer.classList.contains( 'is-in' ) ) {
					window.removeEventListener( 'scroll', check );
					return;
				}
				if ( footer.getBoundingClientRect().top < window.innerHeight ) {
					footer.classList.add( 'is-in' );
				}
			};
			window.addEventListener( 'scroll', check, { passive: true } );
			window.setTimeout( check, 1500 );
		}
	}
}() );
