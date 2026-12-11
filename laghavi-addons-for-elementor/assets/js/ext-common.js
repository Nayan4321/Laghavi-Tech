/* Laghavi Addons – helpers for the extensions (elements of any type). No libraries. */
( function () {
	'use strict';
	var LGAE = ( window.LGAE = window.LGAE || {} );
	var ext = ( LGAE.ext = LGAE.ext || {} );
	var clean = typeof WeakMap === 'function' ? new WeakMap() : null;

	/** Settings of an element: from data-settings on the page, from the editor model in the editor. */
	ext.settings = function ( el ) {
		var cid = el.getAttribute( 'data-model-cid' );
		var cfg = window.elementorFrontend && window.elementorFrontend.config;
		if ( cid && cfg && cfg.elements && cfg.elements.data && cfg.elements.data[ cid ] ) {
			var m = cfg.elements.data[ cid ];
			return m.attributes || m;
		}
		return LGAE.data( el, 'settings', {} ) || {};
	};

	/** Is this the editor preview? */
	ext.editing = function () {
		return !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );
	};

	/**
	 * Run fn( el, settings ) for every element with class cls, now and after each re-render in the editor.
	 * fn may return a function that undoes its work; it runs before fn runs again on the same element.
	 */
	ext.each = function ( cls, fn ) {
		function run( el ) {
			if ( ! el || ! el.classList ) {
				return;
			}
			if ( clean && clean.get( el ) ) {
				try {
					clean.get( el )();
				} catch ( e ) {}
				clean.delete( el );
			}
			if ( ! el.classList.contains( cls ) ) {
				return;
			}
			try {
				var undo = fn( el, ext.settings( el ) );
				if ( clean && typeof undo === 'function' ) {
					clean.set( el, undo );
				}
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
			if ( window.elementorFrontend && window.elementorFrontend.hooks && ext.editing() ) {
				window.elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function ( $scope ) {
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

	/** Run fn once the DOM is ready. */
	ext.ready = function ( fn ) {
		if ( 'loading' === document.readyState ) {
			document.addEventListener( 'DOMContentLoaded', fn );
		} else {
			fn();
		}
	};

	/** Scroll to an element, smoothly unless the visitor asked for less motion. */
	ext.scrollTo = function ( top ) {
		var calm = LGAE.calm && LGAE.calm();
		try {
			window.scrollTo( { top: top, behavior: calm ? 'auto' : 'smooth' } );
		} catch ( e ) {
			window.scrollTo( 0, top );
		}
	};
} )();
