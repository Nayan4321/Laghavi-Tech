/* Laghavi Addons – Equal Height: same height for chosen items inside a container or section. */
( function () {
	'use strict';
	var LGAE = window.LGAE;
	if ( ! LGAE || ! LGAE.ext ) {
		return;
	}

	function breakpoint( name, fallback ) {
		try {
			return window.elementorFrontend.config.responsive.activeBreakpoints[ name ].value;
		} catch ( e ) {
			return fallback;
		}
	}

	function items( el, s ) {
		var target = s.lgae_eh_target || 'widget';
		var sel;
		if ( 'children' === target ) {
			sel = el.classList.contains( 'elementor-section' ) ? ':scope > .elementor-container > .elementor-column' : ':scope > .e-con, :scope > .e-con-inner > .e-con';
		} else if ( 'selector' === target ) {
			sel = ( s.lgae_eh_selector || '' ).trim();
		} else {
			var w = s.lgae_eh_widget || 'text-editor';
			sel = 'any' === w ? '.elementor-widget' : ( 'lgae' === w ? '[class*="elementor-widget-lgae-"]' : '.elementor-widget-' + w );
		}
		if ( ! sel ) {
			return [];
		}
		try {
			return Array.prototype.slice.call( el.querySelectorAll( sel ) );
		} catch ( e ) {
			return [];
		}
	}

	LGAE.ext.each( 'lgae-eh-yes', function ( el, s ) {
		var list = [];
		var timer;

		function apply() {
			list.forEach( function ( n ) {
				n.style.minHeight = '';
			} );
			list = items( el, s );
			var off = s.lgae_eh_off;
			var w = window.innerWidth;
			if ( list.length < 2 || ( 'mobile' === off && w <= breakpoint( 'mobile', 767 ) ) || ( 'tablet' === off && w <= breakpoint( 'tablet', 1024 ) ) ) {
				return;
			}
			var groups = {};
			list.forEach( function ( n ) {
				var key = 'yes' === s.lgae_eh_rows ? Math.round( n.getBoundingClientRect().top + window.pageYOffset ) : 'all';
				( groups[ key ] = groups[ key ] || [] ).push( n );
			} );
			Object.keys( groups ).forEach( function ( k ) {
				var g = groups[ k ];
				var max = 0;
				g.forEach( function ( n ) {
					max = Math.max( max, n.getBoundingClientRect().height );
				} );
				if ( g.length > 1 ) {
					g.forEach( function ( n ) {
						n.style.minHeight = Math.ceil( max ) + 'px';
					} );
				}
			} );
		}
		function later() {
			window.clearTimeout( timer );
			timer = window.setTimeout( apply, 120 );
		}

		apply();
		window.addEventListener( 'resize', later );
		window.addEventListener( 'load', apply );
		if ( document.fonts && document.fonts.ready ) {
			document.fonts.ready.then( apply );
		}
		el.querySelectorAll( 'img' ).forEach( function ( img ) {
			if ( ! img.complete ) {
				img.addEventListener( 'load', later );
			}
		} );

		return function () {
			window.removeEventListener( 'resize', later );
			window.removeEventListener( 'load', apply );
			list.forEach( function ( n ) {
				n.style.minHeight = '';
			} );
		};
	} );
} )();
