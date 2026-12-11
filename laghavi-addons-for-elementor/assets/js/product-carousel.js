/* Laghavi Addons – Product Carousel: a light slider on top of CSS scroll snap (arrows, dots, autoplay; swipe is native scrolling). */
LGAE.ready( 'product-carousel', function ( el ) {
	'use strict';
	if ( LGAE.productQuickView ) {
		LGAE.productQuickView( el );
	}
	var root = el.querySelector( '.lgae-product-carousel' );
	var track = root && root.querySelector( '.lgae-product-carousel__track' );
	if ( ! track ) {
		return;
	}
	var o = LGAE.data( root, 'options', {} );
	var slides = track.children;
	var prevs = root.querySelectorAll( '.lgae-product-carousel__arrow--prev' );
	var nexts = root.querySelectorAll( '.lgae-product-carousel__arrow--next' );
	var dotsBox = root.querySelector( '.lgae-product-carousel__dots' );
	var playBtn = root.querySelector( '.lgae-product-carousel__play' );
	var rtl = 'rtl' === window.getComputedStyle( track ).direction;
	var dots = [];
	var timer = null;
	var stopped = false;
	var behavior = LGAE.calm() ? 'auto' : 'smooth';

	function stepW() {
		if ( slides.length > 1 ) {
			return Math.abs( slides[ 1 ].offsetLeft - slides[ 0 ].offsetLeft ) || track.clientWidth;
		}
		return track.clientWidth;
	}
	function by() {
		var s = stepW();
		return o.page ? Math.max( 1, Math.floor( ( track.clientWidth + 2 ) / s ) ) * s : s;
	}
	function max() {
		return Math.max( 0, track.scrollWidth - track.clientWidth );
	}
	function pos() {
		return Math.abs( track.scrollLeft );
	}
	function to( x ) {
		x = Math.max( 0, Math.min( max(), x ) );
		track.scrollTo( { left: rtl ? -x : x, behavior: behavior } );
	}
	function next() {
		if ( pos() >= max() - 2 ) {
			if ( o.loop ) {
				to( 0 );
			}
		} else {
			to( pos() + by() );
		}
	}
	function prev() {
		if ( pos() <= 2 ) {
			if ( o.loop ) {
				to( max() );
			}
		} else {
			to( pos() - by() );
		}
	}
	function setDisabled( list, off ) {
		Array.prototype.forEach.call( list, function ( b ) {
			b.setAttribute( 'aria-disabled', off ? 'true' : 'false' );
		} );
	}
	function update() {
		var m = max();
		root.classList.toggle( 'is-static', m < 2 );
		if ( ! o.loop ) {
			setDisabled( prevs, pos() <= 2 );
			setDisabled( nexts, pos() >= m - 2 );
		}
		if ( dots.length ) {
			var active = pos() >= m - 2 ? dots.length - 1 : Math.round( pos() / by() );
			dots.forEach( function ( d, i ) {
				if ( i === active ) {
					d.setAttribute( 'aria-current', 'true' );
				} else {
					d.removeAttribute( 'aria-current' );
				}
			} );
		}
	}
	function buildDots() {
		if ( ! dotsBox ) {
			return;
		}
		var count = max() < 2 ? 0 : Math.ceil( ( max() - 2 ) / by() ) + 1;
		if ( count === dots.length ) {
			return;
		}
		dotsBox.innerHTML = '';
		dots = [];
		for ( var i = 0; i < count; i++ ) {
			var d = document.createElement( 'button' );
			d.type = 'button';
			d.className = 'lgae-product-carousel__dot';
			d.setAttribute( 'aria-label', ( o.dotLabel || '%d' ).replace( '%d', i + 1 ) );
			d.addEventListener( 'click', ( function ( n ) {
				return function () {
					to( n * by() );
				};
			} )( i ) );
			dotsBox.appendChild( d );
			dots.push( d );
		}
	}

	Array.prototype.forEach.call( prevs, function ( b ) {
		b.addEventListener( 'click', function () {
			prev();
		} );
	} );
	Array.prototype.forEach.call( nexts, function ( b ) {
		b.addEventListener( 'click', function () {
			next();
		} );
	} );
	var raf = 0;
	track.addEventListener( 'scroll', function () {
		if ( ! raf ) {
			raf = window.requestAnimationFrame( function () {
				raf = 0;
				update();
			} );
		}
	}, { passive: true } );
	var rt = 0;
	window.addEventListener( 'resize', function () {
		clearTimeout( rt );
		rt = setTimeout( function () {
			buildDots();
			update();
		}, 150 );
	} );
	buildDots();
	update();

	/* Autoplay with a pause button; off when the visitor prefers less motion. */
	function icon( play ) {
		return play ? '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7 4l13 8-13 8z" fill="currentColor"/></svg>' : '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 4h4v16H6zM14 4h4v16h-4z" fill="currentColor"/></svg>';
	}
	function start() {
		if ( ! timer && ! stopped && max() > 1 ) {
			timer = setInterval( function () {
				if ( ! o.loop && pos() >= max() - 2 ) {
					to( 0 );
				} else {
					next();
				}
			}, o.delay || 4000 );
		}
	}
	function stop() {
		clearInterval( timer );
		timer = null;
	}
	function setPlayBtn() {
		if ( playBtn ) {
			playBtn.hidden = max() < 2;
			playBtn.setAttribute( 'aria-pressed', stopped ? 'true' : 'false' );
			playBtn.setAttribute( 'aria-label', stopped ? o.play_t : o.pause_t );
			playBtn.innerHTML = icon( stopped );
		}
	}
	if ( o.autoplay ) {
		stopped = LGAE.calm();
		setPlayBtn();
		if ( playBtn ) {
			playBtn.addEventListener( 'click', function () {
				stopped = ! stopped;
				setPlayBtn();
				if ( stopped ) {
					stop();
				} else {
					start();
				}
			} );
		}
		if ( o.pause ) {
			root.addEventListener( 'mouseenter', stop );
			root.addEventListener( 'mouseleave', start );
		}
		root.addEventListener( 'focusin', stop );
		root.addEventListener( 'focusout', function ( e ) {
			if ( ! root.contains( e.relatedTarget ) ) {
				start();
			}
		} );
		LGAE.inView( root, start, { threshold: 0.3 } );
	}
} );
