/* Laghavi Addons – Testimonials slider (scroll-snap strip with arrows, dots and autoplay) */
LGAE.ready( 'testimonials', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgae-testimonials--slider' );
	if ( ! root ) {
		return;
	}
	var o = LGAE.data( root, 'lgae-slider', {} );
	var view = root.querySelector( '.lgae-testimonials__viewport' );
	var items = Array.prototype.slice.call( root.querySelectorAll( '.lgae-testimonials__item' ) );
	var prev = root.querySelector( '.lgae-testimonials__arrow--prev' );
	var next = root.querySelector( '.lgae-testimonials__arrow--next' );
	var dotsBox = root.querySelector( '.lgae-testimonials__dots' );
	var nav = root.querySelector( '.lgae-testimonials__nav' );
	var dots = [];
	var timer = null;
	var paused = false;
	if ( ! view || ! items.length ) {
		return;
	}

	function perView() {
		var w = items[ 0 ].getBoundingClientRect().width;
		return w ? Math.max( 1, Math.round( view.clientWidth / w ) ) : 1;
	}
	function pages() {
		return Math.max( 1, items.length - perView() + 1 );
	}
	function current() {
		var left = view.scrollLeft;
		var best = 0;
		var dist = Infinity;
		items.forEach( function ( it, i ) {
			var d = Math.abs( it.offsetLeft - items[ 0 ].offsetLeft - left );
			if ( d < dist ) {
				dist = d;
				best = i;
			}
		} );
		return Math.min( best, pages() - 1 );
	}
	function go( i ) {
		var n = pages();
		if ( i < 0 ) {
			i = o.loop ? n - 1 : 0;
		} else if ( i >= n ) {
			i = o.loop ? 0 : n - 1;
		}
		view.scrollTo( { left: items[ i ].offsetLeft - items[ 0 ].offsetLeft, behavior: LGAE.calm() ? 'auto' : 'smooth' } );
	}
	function buildDots() {
		if ( ! dotsBox ) {
			return;
		}
		var n = pages();
		dotsBox.innerHTML = '';
		dots = [];
		for ( var i = 0; i < n; i++ ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'lgae-testimonials__dot';
			b.setAttribute( 'aria-label', String( o.label || 'Slide %d' ).replace( '%d', i + 1 ) );
			b.addEventListener( 'click', go.bind( null, i ) );
			dotsBox.appendChild( b );
			dots.push( b );
		}
	}
	function update() {
		var c = current();
		var n = pages();
		dots.forEach( function ( d, i ) {
			d.setAttribute( 'aria-current', i === c ? 'true' : 'false' );
		} );
		if ( prev ) {
			prev.disabled = ! o.loop && c <= 0;
		}
		if ( next ) {
			next.disabled = ! o.loop && c >= n - 1;
		}
		if ( nav ) {
			nav.hidden = n <= 1;
		}
	}

	if ( prev ) {
		prev.addEventListener( 'click', function () {
			go( current() - 1 );
		} );
	}
	if ( next ) {
		next.addEventListener( 'click', function () {
			go( current() + 1 );
		} );
	}
	view.addEventListener( 'keydown', function ( e ) {
		if ( 'ArrowRight' === e.key ) {
			e.preventDefault();
			go( current() + 1 );
		} else if ( 'ArrowLeft' === e.key ) {
			e.preventDefault();
			go( current() - 1 );
		}
	} );
	var raf = null;
	view.addEventListener( 'scroll', function () {
		if ( raf ) {
			window.cancelAnimationFrame( raf );
		}
		raf = window.requestAnimationFrame( update );
	}, { passive: true } );

	/* Autoplay: pauses on hover, on keyboard focus and when the tab is hidden. */
	function play() {
		window.clearInterval( timer );
		if ( ! o.autoplay || LGAE.calm() ) {
			return;
		}
		timer = window.setInterval( function () {
			if ( paused || document.hidden ) {
				return;
			}
			var c = current();
			if ( ! o.loop && c >= pages() - 1 ) {
				window.clearInterval( timer );
				return;
			}
			go( c + 1 );
		}, o.interval || 5000 );
	}
	root.addEventListener( 'mouseenter', function () {
		paused = true;
	} );
	root.addEventListener( 'mouseleave', function () {
		paused = false;
	} );
	root.addEventListener( 'focusin', function () {
		paused = true;
	} );
	root.addEventListener( 'focusout', function () {
		paused = false;
	} );
	view.addEventListener( 'touchstart', function () {
		paused = true;
	}, { passive: true } );

	var lastPages = 0;
	function layout() {
		if ( pages() !== lastPages ) {
			lastPages = pages();
			buildDots();
		}
		update();
	}
	window.addEventListener( 'resize', layout );
	layout();
	play();
} );
