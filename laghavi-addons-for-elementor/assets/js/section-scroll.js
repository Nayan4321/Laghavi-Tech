/* Laghavi Addons – Section Scroll Dots */
LGAE.ready( 'section-scroll', function ( el ) {
	'use strict';
	var nav = el.querySelector( '.lgae-section-scroll' );
	if ( ! nav ) {
		return;
	}
	var o = LGAE.data( nav, 'lgae-scroll', {} );
	var offset = o.offset || 0;
	var dots = Array.prototype.slice.call( nav.querySelectorAll( '.lgae-section-scroll__dot' ) );
	var pairs = dots.map( function ( d ) {
		return { dot: d, target: document.getElementById( d.getAttribute( 'data-target' ) ) };
	} ).filter( function ( p ) {
		return !! p.target;
	} );

	/* Optional snapping. */
	if ( 'proximity' === o.snap || 'mandatory' === o.snap ) {
		document.documentElement.style.scrollSnapType = 'y ' + o.snap;
		pairs.forEach( function ( p ) {
			p.target.style.scrollSnapAlign = 'start';
			p.target.style.scrollMarginTop = offset + 'px';
		} );
	}

	dots.forEach( function ( d ) {
		d.addEventListener( 'click', function ( e ) {
			var t = document.getElementById( d.getAttribute( 'data-target' ) );
			if ( ! t ) {
				return;
			}
			e.preventDefault();
			var y = t.getBoundingClientRect().top + window.pageYOffset - offset;
			window.scrollTo( { top: y, behavior: LGAE.calm() ? 'auto' : 'smooth' } );
			if ( window.history && window.history.replaceState ) {
				window.history.replaceState( null, '', '#' + t.id );
			}
		} );
	} );

	/* Highlight the section that fills most of the screen. */
	function update() {
		var h = window.innerHeight;
		var best = null;
		var bestSeen = 0;
		pairs.forEach( function ( p ) {
			var r = p.target.getBoundingClientRect();
			var seen = Math.max( 0, Math.min( r.bottom, h ) - Math.max( r.top, offset ) );
			if ( seen > bestSeen ) {
				bestSeen = seen;
				best = p;
			}
		} );
		pairs.forEach( function ( p ) {
			if ( p === best ) {
				p.dot.setAttribute( 'aria-current', 'true' );
			} else {
				p.dot.removeAttribute( 'aria-current' );
			}
		} );
	}
	var raf = null;
	function onScroll() {
		if ( raf ) {
			return;
		}
		raf = window.requestAnimationFrame( function () {
			raf = null;
			update();
		} );
	}
	window.addEventListener( 'scroll', onScroll, { passive: true } );
	window.addEventListener( 'resize', onScroll );
	update();
} );
