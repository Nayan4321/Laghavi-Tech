/* Laghavi Addons – shared helpers. No libraries. */
( function () {
	'use strict';
	var LGAE = ( window.LGAE = window.LGAE || {} );
	var seen = typeof WeakMap === 'function' ? new WeakMap() : null;

	/**
	 * Run fn( element ) once for every widget "lgae-<key>" on the page, in the editor after each re-render too.
	 * fn receives the widget wrapper element (.elementor-widget-lgae-<key>).
	 */
	LGAE.ready = function ( key, fn ) {
		var cls = 'elementor-widget-lgae-' + key;
		function run( el ) {
			if ( ! el ) {
				return;
			}
			var mark = el.firstElementChild || el;
			if ( seen ) {
				if ( seen.get( el ) === mark ) {
					return;
				}
				seen.set( el, mark );
			}
			try {
				fn( el );
			} catch ( e ) {
				if ( window.console ) {
					window.console.error( e );
				}
			}
		}
		function scan() {
			document.querySelectorAll( '.' + cls ).forEach( run );
		}
		function hook() {
			if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
				window.elementorFrontend.hooks.addAction( 'frontend/element_ready/lgae-' + key + '.default', function ( $scope ) {
					run( $scope && $scope[ 0 ] ? $scope[ 0 ] : null );
				} );
			}
		}
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			hook();
		} else if ( window.jQuery ) {
			window.jQuery( window ).on( 'elementor/frontend/init', hook );
		}
		if ( 'loading' === document.readyState ) {
			document.addEventListener( 'DOMContentLoaded', scan );
		} else {
			scan();
		}
	};

	/** True when the visitor asked for less motion. */
	LGAE.calm = function () {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	};

	/** Run fn when el first scrolls into view (or at once without IntersectionObserver). */
	LGAE.inView = function ( el, fn, opts ) {
		if ( ! ( 'IntersectionObserver' in window ) ) {
			fn( el );
			return;
		}
		var io = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( e ) {
				if ( e.isIntersecting ) {
					io.disconnect();
					fn( el );
				}
			} );
		}, opts || { threshold: 0.2 } );
		io.observe( el );
	};

	/** Parse a JSON data attribute safely. */
	LGAE.data = function ( el, name, fallback ) {
		try {
			var v = el.getAttribute( 'data-' + name );
			return v ? JSON.parse( v ) : fallback;
		} catch ( e ) {
			return fallback;
		}
	};
} )();
