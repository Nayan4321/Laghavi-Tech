/* Laghavi Addons – Table of Contents: built from the headings on the page. */
( function () {
	'use strict';
	var LGAE = window.LGAE;
	if ( ! LGAE || ! LGAE.ext ) {
		return;
	}

	var ROOTS = [ '.elementor-widget-theme-post-content', '[data-elementor-type="wp-post"]', '[data-elementor-type="wp-page"]', '.entry-content', '.post-content', 'article', 'main', '#content' ];
	var SKIP = '.lgae-toc, header, footer, nav, aside, [data-elementor-type="header"], [data-elementor-type="footer"], [data-elementor-type="popup"], .lgae-hf, .widget, [aria-hidden="true"]';

	function slug( text, used ) {
		var base = text.toLowerCase().normalize ? text.toLowerCase().normalize( 'NFKD' ).replace( /[̀-ͯ]/g, '' ) : text.toLowerCase();
		base = base.replace( /[^a-z0-9\s-]/g, '' ).trim().replace( /\s+/g, '-' ).replace( /-+/g, '-' ).slice( 0, 60 ) || 'section';
		var id = base;
		var n = 2;
		while ( used[ id ] || document.getElementById( id ) ) {
			id = base + '-' + n++;
		}
		used[ id ] = true;
		return id;
	}

	LGAE.ext.ready( function () {
		var nav = document.querySelector( '.lgae-toc[data-lgae-toc]' );
		if ( ! nav ) {
			return;
		}
		var cfg = LGAE.data( nav, 'lgae-toc', {} );
		var root = null;
		var list = cfg.selector ? [ cfg.selector ].concat( ROOTS ) : ROOTS;
		for ( var i = 0; i < list.length && ! root; i++ ) {
			try {
				root = document.querySelector( list[ i ] );
			} catch ( e ) {
				root = null;
			}
		}
		if ( ! root ) {
			nav.parentNode.removeChild( nav );
			return;
		}
		var levels = ( cfg.levels || [ 'h2', 'h3' ] ).join( ',' );
		var heads = Array.prototype.filter.call( root.querySelectorAll( levels ), function ( h ) {
			return h.textContent.trim() && ! h.closest( SKIP ) && h.offsetParent !== null;
		} );
		if ( heads.length < ( cfg.min || 1 ) ) {
			nav.parentNode.removeChild( nav );
			return;
		}

		// Build a nested list that follows the heading levels.
		var used = {};
		var body = nav.querySelector( '.lgae-toc__body' );
		var tag = nav.classList.contains( 'lgae-toc--numbers' ) ? 'ol' : 'ul';
		var top = document.createElement( tag );
		top.className = 'lgae-toc__list';
		var stack = [ { level: 0, list: top, item: null } ];
		var links = [];
		heads.forEach( function ( h ) {
			var level = parseInt( h.tagName.slice( 1 ), 10 );
			if ( ! h.id ) {
				h.id = slug( h.textContent.trim(), used );
			}
			while ( stack.length > 1 && stack[ stack.length - 1 ].level >= level ) {
				stack.pop();
			}
			var parent = stack[ stack.length - 1 ];
			var target = parent.list;
			if ( parent.item && parent.level < level ) {
				target = parent.item.querySelector( ':scope > ' + tag );
				if ( ! target ) {
					target = document.createElement( tag );
					parent.item.appendChild( target );
				}
			}
			var li = document.createElement( 'li' );
			var a = document.createElement( 'a' );
			a.href = '#' + h.id;
			a.textContent = h.textContent.trim();
			li.appendChild( a );
			target.appendChild( li );
			links.push( { a: a, h: h } );
			stack.push( { level: level, list: target, item: li } );
		} );
		body.appendChild( top );

		// Put the box in place.
		if ( 'inline' === cfg.layout ) {
			// Just before the first listed heading (or its widget), so it sits inside the content column.
			var first = heads[ 0 ].closest( '.elementor-widget' ) || heads[ 0 ];
			first.parentNode.insertBefore( nav, first );
		}
		nav.hidden = false;

		// Fold and unfold.
		var toggle = nav.querySelector( '.lgae-toc__toggle' );
		function setOpen( open ) {
			nav.classList.toggle( 'is-closed', ! open );
			body.hidden = ! open;
			if ( toggle ) {
				toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			}
		}
		if ( 'sticky' === cfg.layout && window.innerWidth < 1025 ) {
			setOpen( false );
		}
		if ( toggle ) {
			toggle.addEventListener( 'click', function () {
				setOpen( 'true' !== toggle.getAttribute( 'aria-expanded' ) );
			} );
		}
		nav.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && 'sticky' === cfg.layout && toggle ) {
				setOpen( false );
				toggle.focus();
			}
		} );

		// Smooth jump that leaves room for a sticky header, then move focus to the heading.
		links.forEach( function ( l ) {
			l.a.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				var y = l.h.getBoundingClientRect().top + window.pageYOffset - ( cfg.offset || 0 );
				LGAE.ext.scrollTo( Math.max( 0, y ) );
				if ( window.history && window.history.replaceState ) {
					window.history.replaceState( null, '', '#' + l.h.id );
				}
				if ( ! l.h.hasAttribute( 'tabindex' ) ) {
					l.h.setAttribute( 'tabindex', '-1' );
				}
				try {
					l.h.focus( { preventScroll: true } );
				} catch ( err ) {}
				if ( 'sticky' === cfg.layout && window.innerWidth < 1025 ) {
					setOpen( false );
				}
			} );
		} );

		// Highlight the section being read.
		if ( cfg.highlight && 'IntersectionObserver' in window ) {
			var current = null;
			function mark( link ) {
				if ( current === link ) {
					return;
				}
				if ( current ) {
					current.a.classList.remove( 'is-active' );
					current.a.removeAttribute( 'aria-current' );
				}
				current = link;
				if ( link ) {
					link.a.classList.add( 'is-active' );
					link.a.setAttribute( 'aria-current', 'location' );
				}
			}
			function pick() {
				var line = ( cfg.offset || 0 ) + 20;
				var found = null;
				links.forEach( function ( l ) {
					if ( l.h.getBoundingClientRect().top - line <= 0 ) {
						found = l;
					}
				} );
				mark( found || links[ 0 ] );
			}
			var io = new IntersectionObserver( pick, { rootMargin: '0px 0px -60% 0px' } );
			links.forEach( function ( l ) {
				io.observe( l.h );
			} );
			window.addEventListener( 'scroll', function () {
				window.requestAnimationFrame( pick );
			}, { passive: true } );
			pick();
		}
	} );
} )();
