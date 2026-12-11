/* Loop Carousel: a scroll-snap track with arrows, dots and autoplay. */
LGAE.ready( 'loop-carousel', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgaep-loop-carousel' );
	if ( ! root ) {
		return;
	}
	var opts = LGAE.data( root, 'lgaep', {} );
	var track = root.querySelector( '.lgaep-loop-carousel__track' );
	var prev = root.querySelector( '.lgaep-loop-carousel__arrow--prev' );
	var next = root.querySelector( '.lgaep-loop-carousel__arrow--next' );
	var dotsBox = root.querySelector( '.lgaep-loop-carousel__dots' );
	var pause = root.querySelector( '.lgaep-loop-carousel__pause' );
	var timer = null;
	var paused = false;
	var hold = false;
	var editing = !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );

	function slides() {
		return Array.prototype.slice.call( track.querySelectorAll( '.lgaep-loop-carousel__slide' ) );
	}
	function step() {
		var s = slides();
		if ( s.length < 2 ) {
			return track.clientWidth;
		}
		return s[ 1 ].offsetLeft - s[ 0 ].offsetLeft;
	}
	function perView() {
		return Math.max( 1, Math.floor( ( track.clientWidth + 2 ) / Math.max( 1, step() ) ) );
	}
	function groups() {
		return Math.max( 1, Math.ceil( ( slides().length - perView() ) / perView() ) + 1 );
	}
	function maxScroll() {
		return track.scrollWidth - track.clientWidth;
	}
	function rtl() {
		return 'rtl' === getComputedStyle( track ).direction;
	}
	function pos() {
		return Math.abs( track.scrollLeft );
	}
	function go( x ) {
		x = Math.max( 0, Math.min( maxScroll(), x ) );
		track.scrollTo( { left: rtl() ? -x : x, behavior: LGAE.calm() ? 'auto' : 'smooth' } );
	}
	function current() {
		var g = groups();
		if ( pos() >= maxScroll() - 4 ) {
			return g - 1;
		}
		return Math.min( g - 1, Math.round( pos() / ( step() * perView() ) ) );
	}
	function move( dir ) {
		var atEnd = pos() >= maxScroll() - 4;
		var atStart = pos() <= 4;
		if ( dir > 0 && atEnd ) {
			if ( opts.rewind ) {
				go( 0 );
			}
			return;
		}
		if ( dir < 0 && atStart ) {
			if ( opts.rewind ) {
				go( maxScroll() );
			}
			return;
		}
		go( pos() + dir * step() * perView() );
	}

	function buildDots() {
		if ( ! dotsBox ) {
			return;
		}
		var g = groups();
		dotsBox.innerHTML = '';
		dotsBox.hidden = g < 2;
		for ( var i = 0; i < g; i++ ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'lgaep-loop-carousel__dot';
			b.setAttribute( 'aria-label', ( opts.dot || '%1$d / %2$d' ).replace( '%1$d', i + 1 ).replace( '%2$d', g ) );
			b.setAttribute( 'data-i', i );
			dotsBox.appendChild( b );
		}
		update();
	}
	function update() {
		var c = current();
		if ( dotsBox ) {
			dotsBox.querySelectorAll( '.lgaep-loop-carousel__dot' ).forEach( function ( d, i ) {
				d.setAttribute( 'aria-current', i === c ? 'true' : 'false' );
			} );
		}
		if ( ! opts.rewind ) {
			if ( prev ) {
				prev.disabled = pos() <= 4;
			}
			if ( next ) {
				next.disabled = pos() >= maxScroll() - 4;
			}
		}
		var hide = maxScroll() < 4;
		[ prev, next ].forEach( function ( a ) {
			if ( a ) {
				a.hidden = hide;
			}
		} );
	}

	if ( prev ) {
		prev.addEventListener( 'click', function () {
			move( -1 );
		} );
	}
	if ( next ) {
		next.addEventListener( 'click', function () {
			move( 1 );
		} );
	}
	if ( dotsBox ) {
		dotsBox.addEventListener( 'click', function ( e ) {
			var d = e.target.closest( '.lgaep-loop-carousel__dot' );
			if ( d ) {
				var i = parseInt( d.getAttribute( 'data-i' ), 10 ) || 0;
				go( i === groups() - 1 ? maxScroll() : i * step() * perView() );
			}
		} );
	}
	track.addEventListener( 'keydown', function ( e ) {
		if ( e.target !== track ) {
			return;
		}
		if ( 'ArrowRight' === e.key || 'ArrowLeft' === e.key ) {
			e.preventDefault();
			move( ( 'ArrowRight' === e.key ) !== rtl() ? 1 : -1 );
		}
	} );
	var t = null;
	track.addEventListener( 'scroll', function () {
		window.clearTimeout( t );
		t = window.setTimeout( update, 60 );
	}, { passive: true } );
	if ( 'ResizeObserver' in window ) {
		new ResizeObserver( buildDots ).observe( track );
	} else {
		window.addEventListener( 'resize', buildDots );
	}
	buildDots();

	/* Autoplay: stops on hover and focus, for reduced motion, and with the pause button. */
	function tick() {
		if ( ! paused && ! hold && ! document.hidden ) {
			move( 1 );
		}
	}
	function start() {
		if ( timer || ! opts.autoplay || LGAE.calm() || editing ) {
			return;
		}
		timer = window.setInterval( tick, opts.delay || 5000 );
	}
	if ( opts.autoplay ) {
		if ( LGAE.calm() && pause ) {
			paused = true;
			pause.textContent = pause.getAttribute( 'data-play' );
		}
		root.addEventListener( 'mouseenter', function () {
			hold = true;
		} );
		root.addEventListener( 'mouseleave', function () {
			hold = false;
		} );
		root.addEventListener( 'focusin', function () {
			hold = true;
		} );
		root.addEventListener( 'focusout', function () {
			hold = false;
		} );
		if ( pause ) {
			pause.addEventListener( 'click', function () {
				paused = ! paused;
				pause.textContent = pause.getAttribute( paused ? 'data-play' : 'data-pause' );
				if ( ! paused ) {
					if ( ! timer ) {
						timer = window.setInterval( tick, opts.delay || 5000 );
					}
				}
			} );
		}
		start();
	}
} );
