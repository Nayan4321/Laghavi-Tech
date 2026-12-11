/* Laghavi Addons Pro – Page Transitions. No libraries. */
( function () {
	'use strict';
	var layer = document.querySelector( '.lgaep-pt' );
	if ( ! layer ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
	function start() {
		layer = layer || document.querySelector( '.lgaep-pt' );
		if ( ! layer || layer.getAttribute( 'data-lgaep-started' ) ) {
			return;
		}
		layer.setAttribute( 'data-lgaep-started', '1' );
		layer.classList.add( 'is-ready' );
		var calm = !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
		var dur = calm ? 0 : parseInt( layer.getAttribute( 'data-duration' ), 10 ) || 500;
		var done = false;
		function reveal() {
			if ( done ) {
				return;
			}
			done = true;
			layer.classList.remove( 'is-leaving' );
			layer.classList.add( 'is-done' );
		}
		if ( 'complete' === document.readyState ) {
			reveal();
		} else {
			window.addEventListener( 'load', reveal );
			// Never keep the page covered for long, even if an image is slow.
			setTimeout( reveal, 3000 );
		}
		// Back/forward cache: show the page again.
		window.addEventListener( 'pageshow', function ( e ) {
			if ( e.persisted ) {
				layer.classList.remove( 'is-leaving' );
				layer.classList.add( 'is-done' );
			}
		} );

		function skip( a, e ) {
			if ( e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
				return true;
			}
			if ( ( a.target && a.target !== '_self' ) || a.hasAttribute( 'download' ) || a.hasAttribute( 'data-elementor-open-lightbox' ) || a.closest( '.lgaep-no-transition, [data-lgaep-no-transition]' ) ) {
				return true;
			}
			var url;
			try {
				url = new URL( a.href, window.location.href );
			} catch ( err ) {
				return true;
			}
			if ( url.origin !== window.location.origin || ! /^https?:$/.test( url.protocol ) ) {
				return true;
			}
			if ( url.pathname === window.location.pathname && url.search === window.location.search ) {
				return true; // Same page (hash links, reloads).
			}
			if ( /\.(jpe?g|png|gif|webp|avif|svg|pdf|zip|mp4|mp3)$/i.test( url.pathname ) || /\/wp-admin\/|wp-login\.php/.test( url.pathname ) ) {
				return true;
			}
			return false;
		}
		document.addEventListener( 'click', function ( e ) {
			var a = e.target && e.target.closest ? e.target.closest( 'a[href]' ) : null;
			if ( ! a || skip( a, e ) ) {
				return;
			}
			e.preventDefault();
			var href = a.href;
			layer.classList.remove( 'is-done' );
			// Restart the animation.
			void layer.offsetWidth;
			layer.classList.add( 'is-leaving' );
			setTimeout( function () {
				window.location.href = href;
			}, dur );
		} );
	}
} )();
