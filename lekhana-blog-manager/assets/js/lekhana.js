/* Lekhana Blog Manager – front end: load more / infinite scroll, masonry, copy link, reading progress, contents highlight. No dependencies. */
( function () {
	'use strict';
	var cfg = window.lekhanaFront || { i18n: {} };
	var t = cfg.i18n || {};

	/* Masonry: each card spans as many 2px rows as it is tall, so cards keep reading order left to right. */
	function masonry( list ) {
		var items = list.querySelector( '[data-lekhana-items]' );
		if ( ! items ) {
			return;
		}
		list.classList.add( 'is-masonry' );
		var gap = parseFloat( getComputedStyle( items ).columnGap ) || 0;
		var row = parseFloat( getComputedStyle( items ).gridAutoRows ) || 2;
		Array.prototype.forEach.call( items.children, function ( card ) {
			card.style.gridRowEnd = '';
			var h = card.getBoundingClientRect().height;
			card.style.gridRowEnd = 'span ' + Math.ceil( ( h + gap ) / row );
		} );
	}
	function setupMasonry( list ) {
		var run = function () {
			masonry( list );
		};
		run();
		list.addEventListener( 'load', run, true ); // Images finishing loading (capture: load does not bubble).
		if ( window.ResizeObserver ) {
			var timer;
			new ResizeObserver( function () {
				clearTimeout( timer );
				timer = setTimeout( run, 60 );
			} ).observe( list );
		} else {
			window.addEventListener( 'resize', run );
		}
	}

	/* Load more and infinite scroll. */
	function setupMore( wrap ) {
		var list = wrap.closest( '.lekhana-posts' );
		var items = list && list.querySelector( '[data-lekhana-items]' );
		var btn = wrap.querySelector( '.lekhana-load' );
		var live = wrap.querySelector( '[role=status]' );
		if ( ! items || ! btn || ! cfg.rest ) {
			return;
		}
		var label = btn.textContent;
		var busy = false;
		var observer = null;

		function done() {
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
			var max = parseInt( wrap.getAttribute( 'data-max' ), 10 );
			if ( page > max ) {
				done();
				return;
			}
			busy = true;
			btn.classList.add( 'is-busy' );
			btn.setAttribute( 'aria-busy', 'true' );
			btn.textContent = t.loading || '…';
			var url = cfg.rest + ( cfg.rest.indexOf( '?' ) > -1 ? '&' : '?' ) + 'state=' + encodeURIComponent( wrap.getAttribute( 'data-lekhana-more' ) ) + '&sig=' + encodeURIComponent( wrap.getAttribute( 'data-sig' ) ) + '&page=' + page;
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
					if ( list.classList.contains( 'lekhana-l-masonry' ) ) {
						masonry( list );
					}
					if ( live ) {
						live.textContent = ( t.loaded || '%d' ).replace( '%d', added.length );
					}
					list.dispatchEvent( new CustomEvent( 'lekhana:loaded', { bubbles: true, detail: { page: page, items: added } } ) );
					if ( focusNew && added[ 0 ] ) {
						var link = added[ 0 ].querySelector( 'a:not([tabindex="-1"])' );
						if ( link ) {
							link.focus( { preventScroll: true } );
						}
					}
					busy = false;
					btn.classList.remove( 'is-busy' );
					btn.removeAttribute( 'aria-busy' );
					btn.textContent = label;
					if ( ! data.more || page >= max ) {
						done();
					}
				} )
				.catch( function () {
					busy = false;
					btn.classList.remove( 'is-busy' );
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
			observer = new IntersectionObserver(
				function ( entries ) {
					if ( entries[ 0 ].isIntersecting ) {
						load( false );
					}
				},
				{ rootMargin: '600px 0px' }
			);
			observer.observe( wrap );
		}
	}

	/* Reading progress for browsers without scroll-driven animations. */
	function setupProgress( bar ) {
		if ( window.CSS && CSS.supports && CSS.supports( 'animation-timeline: scroll()' ) ) {
			return;
		}
		var ticking = false;
		var update = function () {
			var doc = document.documentElement;
			var max = doc.scrollHeight - window.innerHeight;
			bar.style.setProperty( '--lekhana-read', max > 0 ? Math.min( 1, window.scrollY / max ) : 0 );
			ticking = false;
		};
		window.addEventListener(
			'scroll',
			function () {
				if ( ! ticking ) {
					ticking = true;
					window.requestAnimationFrame( update );
				}
			},
			{ passive: true }
		);
		update();
	}

	/* Highlight the section being read in the table of contents. */
	function setupToc( toc ) {
		if ( ! window.IntersectionObserver ) {
			return;
		}
		var links = toc.querySelectorAll( 'a[href^="#"]' );
		var map = {};
		var targets = [];
		Array.prototype.forEach.call( links, function ( a ) {
			var id = decodeURIComponent( a.getAttribute( 'href' ).slice( 1 ) );
			var el = document.getElementById( id );
			if ( el ) {
				( map[ id ] = map[ id ] || [] ).push( a );
				targets.push( el );
			}
		} );
		var obs = new IntersectionObserver(
			function ( entries ) {
				entries.forEach( function ( en ) {
					if ( en.isIntersecting ) {
						Array.prototype.forEach.call( links, function ( a ) {
							a.classList.remove( 'is-active' );
						} );
						( map[ en.target.id ] || [] ).forEach( function ( a ) {
							a.classList.add( 'is-active' );
						} );
					}
				} );
			},
			{ rootMargin: '0px 0px -70% 0px' }
		);
		targets.forEach( function ( el ) {
			obs.observe( el );
		} );
	}

	function once( fn ) {
		return function ( el ) {
			if ( el.lekhanaReady ) {
				return;
			}
			el.lekhanaReady = true;
			fn( el );
		};
	}

	var initMasonry = once( setupMasonry );
	var initMore = once( setupMore );
	var initProgress = once( setupProgress );
	var initToc = once( setupToc );

	function initIn( root ) {
		root = root || document;
		root.querySelectorAll( '.lekhana-l-masonry' ).forEach( initMasonry );
		root.querySelectorAll( '[data-lekhana-more]' ).forEach( initMore );
		root.querySelectorAll( '.lekhana-progress' ).forEach( initProgress );
		root.querySelectorAll( '.lekhana-toc' ).forEach( initToc );
	}

	function init() {
		initIn( document );
		document.addEventListener( 'click', function ( e ) {
			var b = e.target.closest && e.target.closest( '[data-lekhana-copy]' );
			if ( ! b ) {
				return;
			}
			var url = b.getAttribute( 'data-lekhana-copy' );
			var ok = function () {
				b.classList.add( 'is-done' );
				b.setAttribute( 'title', t.copied || '' );
				var sr = b.querySelector( '.lekhana-sr' );
				var old = sr ? sr.textContent : '';
				if ( sr ) {
					sr.textContent = t.copied || old;
				}
				setTimeout( function () {
					b.classList.remove( 'is-done' );
					if ( sr ) {
						sr.textContent = old;
					}
				}, 2000 );
			};
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( url ).then( ok );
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
					ok();
				} catch ( err ) {}
				ta.remove();
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
	window.lekhanaLayouts = { masonry: masonry, more: initMore };
	window.LekhanaFront = { init: initIn };
}() );
