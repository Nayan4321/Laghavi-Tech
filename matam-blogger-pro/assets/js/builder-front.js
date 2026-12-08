/**
 * Matam Blogger Pro – front end of builder templates: entrance animations, the filter bar (no page reload),
 * page links of the article list without a reload, sticky helpers. No dependencies.
 */
( function () {
	'use strict';

	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var observer = null;

	function animate( root ) {
		var items = ( root || document ).querySelectorAll( '.mtbb-anim:not(.mtbb-in)' );
		if ( ! items.length ) {
			return;
		}
		if ( reduce || ! window.IntersectionObserver || document.body.classList.contains( 'mtbb-editing' ) ) {
			Array.prototype.forEach.call( items, function ( n ) {
				n.classList.add( 'mtbb-in' );
			} );
			return;
		}
		if ( ! observer ) {
			observer = new IntersectionObserver(
				function ( entries ) {
					entries.forEach( function ( en ) {
						if ( en.isIntersecting ) {
							en.target.classList.add( 'mtbb-in' );
							observer.unobserve( en.target );
						}
					} );
				},
				{ rootMargin: '0px 0px -8% 0px' }
			);
		}
		Array.prototype.forEach.call( items, function ( n ) {
			observer.observe( n );
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Filter bar and page links: fetch the page, swap the article lists.   */
	/* ------------------------------------------------------------------ */

	function busy( on ) {
		document.querySelectorAll( '[data-mtbb-posts]' ).forEach( function ( n ) {
			n.classList.toggle( 'is-loading', on );
			n.setAttribute( 'aria-busy', on ? 'true' : 'false' );
		} );
	}

	var current = null;
	function load( url, push ) {
		if ( ! window.fetch || ! window.DOMParser ) {
			window.location.href = url;
			return;
		}
		if ( current && current.abort ) {
			current.abort();
		}
		current = window.AbortController ? new AbortController() : null;
		busy( true );
		fetch( url, { credentials: 'same-origin', signal: current ? current.signal : undefined } )
			.then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( 'HTTP ' + r.status );
				}
				return r.text();
			} )
			.then( function ( html ) {
				var doc = new DOMParser().parseFromString( html, 'text/html' );
				var fresh = doc.querySelectorAll( '[data-mtbb-posts]' );
				var old = document.querySelectorAll( '[data-mtbb-posts]' );
				if ( ! fresh.length || fresh.length !== old.length ) {
					window.location.href = url;
					return;
				}
				var added = [];
				Array.prototype.forEach.call( old, function ( n, i ) {
					var widget = n.closest( '.mtbb-widget' );
					var freshWidget = fresh[ i ].closest( '.mtbb-widget' );
					var node = document.importNode( widget && freshWidget ? freshWidget : fresh[ i ], true );
					( widget && freshWidget ? widget : n ).replaceWith( node );
					added.push( node );
				} );
				// Page links and the filter form's "Clear" link follow the new page.
				[ '.mtbb-pagination', '.mtbb-filters' ].forEach( function ( sel ) {
					var o = document.querySelectorAll( sel );
					var f = doc.querySelectorAll( sel );
					if ( o.length === f.length ) {
						Array.prototype.forEach.call( o, function ( n, i ) {
							if ( n.contains( document.activeElement ) && 'mtbb-filters' === sel.slice( 1 ) ) {
								return;
							}
							n.replaceWith( document.importNode( f[ i ], true ) );
						} );
					}
				} );
				if ( push ) {
					window.history.pushState( { mtbp: 1 }, '', url );
				}
				if ( doc.title ) {
					document.title = doc.title;
				}
				added.forEach( init );
				document.dispatchEvent( new CustomEvent( 'mtbp:updated', { detail: { url: url } } ) );
				var first = document.querySelector( '[data-mtbb-posts]' );
				if ( first && push ) {
					var top = first.getBoundingClientRect().top;
					if ( top < 0 ) {
						first.scrollIntoView( { behavior: reduce ? 'auto' : 'smooth', block: 'start' } );
					}
				}
			} )
			.catch( function ( e ) {
				if ( e && 'AbortError' === e.name ) {
					return;
				}
				window.location.href = url;
			} )
			.then( function () {
				busy( false );
			} );
	}

	function formUrl( form ) {
		var url = new URL( form.getAttribute( 'action' ) || window.location.href, window.location.href );
		var data = new FormData( form );
		[ 'mf_s', 'mf_cat', 'mf_tag', 'mf_author', 'mf_m' ].forEach( function ( k ) {
			url.searchParams.delete( k );
		} );
		data.forEach( function ( v, k ) {
			if ( '' !== String( v ).trim() ) {
				url.searchParams.set( k, v );
			}
		} );
		// A new filter starts again on page 1.
		url.pathname = url.pathname.replace( /\/page\/\d+\/?$/, '/' );
		url.searchParams.delete( 'paged' );
		return url.toString();
	}

	var typing = null;
	function bindOnce() {
		if ( bindOnce.done ) {
			return;
		}
		bindOnce.done = true;
		document.addEventListener( 'submit', function ( e ) {
			var form = e.target.closest && e.target.closest( '.mtbb-filters' );
			if ( ! form || ! document.querySelector( '[data-mtbb-posts]' ) ) {
				return;
			}
			e.preventDefault();
			load( formUrl( form ), true );
		} );
		document.addEventListener( 'change', function ( e ) {
			var form = e.target.closest && e.target.closest( '.mtbb-filters[data-live="1"]' );
			if ( form && 'search' !== e.target.type && document.querySelector( '[data-mtbb-posts]' ) ) {
				load( formUrl( form ), true );
			}
		} );
		document.addEventListener( 'input', function ( e ) {
			var form = e.target.closest && e.target.closest( '.mtbb-filters[data-live="1"]' );
			if ( form && 'search' === e.target.type && document.querySelector( '[data-mtbb-posts]' ) ) {
				clearTimeout( typing );
				typing = setTimeout( function () {
					load( formUrl( form ), true );
				}, 450 );
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
				return;
			}
			var a = e.target.closest && e.target.closest( '.mtbb-template .mtbb-pagination a[href], .mtbb-template [data-mtbb-posts] .matam-pages a[href], .mtbb-filters__reset' );
			if ( ! a || document.body.classList.contains( 'mtbb-editing' ) || ! document.querySelector( '[data-mtbb-posts]' ) ) {
				return;
			}
			var url = new URL( a.href, window.location.href );
			if ( url.origin !== window.location.origin ) {
				return;
			}
			e.preventDefault();
			load( url.toString(), true );
		} );
		window.addEventListener( 'popstate', function ( e ) {
			if ( e.state && e.state.mtbp ) {
				load( window.location.href, false );
			}
		} );
		if ( window.history.replaceState && document.querySelector( '[data-mtbb-posts]' ) ) {
			window.history.replaceState( { mtbp: 1 }, '', window.location.href );
		}
	}

	/* Reading progress bar (widget) for browsers without scroll-driven animations. */
	function progress( root ) {
		var bars = ( root || document ).querySelectorAll( '.mtbb-progress:not([data-ready])' );
		if ( ! bars.length ) {
			return;
		}
		Array.prototype.forEach.call( bars, function ( b ) {
			b.setAttribute( 'data-ready', '1' );
		} );
		if ( window.CSS && CSS.supports && CSS.supports( 'animation-timeline: scroll()' ) ) {
			return;
		}
		var ticking = false;
		var update = function () {
			var doc = document.documentElement;
			var max = doc.scrollHeight - window.innerHeight;
			var v = max > 0 ? Math.min( 1, window.scrollY / max ) : 0;
			Array.prototype.forEach.call( bars, function ( b ) {
				b.style.setProperty( '--mtbb-read', v );
			} );
			ticking = false;
		};
		window.addEventListener( 'scroll', function () {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		}, { passive: true } );
		update();
	}

	function init( root ) {
		animate( root );
		progress( root );
		if ( window.MatamFront && 'function' === typeof window.MatamFront.init && root !== document ) {
			window.MatamFront.init( root );
		}
	}

	window.MTBPFront = { init: init, load: load };

	function start() {
		init( document );
		bindOnce();
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
