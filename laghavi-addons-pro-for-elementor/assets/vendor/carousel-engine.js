/*
 * Laghavi Addons Pro – shared carousel engine. No libraries.
 *
 * Markup (printed by the widgets):
 *   <div class="lgaep-car" data-lgaep-car='{"autoplay":5000,"loop":true,...}'>
 *     <div class="lgaep-car__track"> <div class="lgaep-car__slide">…</div> … </div>
 *     <button class="lgaep-car__arrow lgaep-car__arrow--prev">  <button class="lgaep-car__arrow lgaep-car__arrow--next">
 *     <div class="lgaep-car__dots"></div>  <button class="lgaep-car__play">
 *   </div>
 *
 * Modes: "slide" (native scroll snapping, so touch swipe is the browser's own), "fade" (slides on top of each other)
 * and "ticker" (endless, steady scroll). Arrows, dots, keyboard (arrow keys, Home, End), mouse drag, RTL,
 * autoplay that pauses on hover, on focus, in a hidden tab and off screen, and a pause button.
 * With "reduce motion" asked for, autoplay and the ticker stay still and scrolling is instant.
 *
 * Use: var api = LGAEP.carousel( rootElement ); api.goTo( 2 ); root fires "lgaep:change" ( detail.index ).
 */
( function () {
	'use strict';
	var LGAEP = ( window.LGAEP = window.LGAEP || {} );
	if ( LGAEP.carousel ) {
		return;
	}

	function calm() {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	}

	function parse( el ) {
		try {
			return JSON.parse( el.getAttribute( 'data-lgaep-car' ) || '{}' ) || {};
		} catch ( e ) {
			return {};
		}
	}

	function fmt( str, a, b ) {
		return String( str || '' ).replace( '%1$s', a ).replace( '%2$s', b );
	}

	var FOCUSABLE = 'a[href],button,input,select,textarea,iframe,video[controls],[tabindex]:not([tabindex="-1"])';

	LGAEP.carousel = function ( root, extra ) {
		if ( ! root || root.lgaepCarousel ) {
			return root ? root.lgaepCarousel : null;
		}
		var o = Object.assign(
			{
				autoplay: 0,
				pause: true,
				loop: false,
				mode: 'slide',
				align: 'start',
				speed: 40,
				reverse: false,
				i18n: {},
			},
			parse( root ),
			extra || {}
		);
		var t = Object.assign(
			{
				prev: 'Previous',
				next: 'Next',
				go: 'Go to slide %1$s of %2$s',
				slide: '%1$s of %2$s',
				pause: 'Pause',
				play: 'Play',
			},
			o.i18n || {}
		);
		var track = root.querySelector( '.lgaep-car__track' );
		if ( ! track ) {
			return null;
		}
		var slides = Array.prototype.filter.call( track.children, function ( c ) {
			return c.classList.contains( 'lgaep-car__slide' );
		} );
		var n = slides.length;
		var prevBtn = root.querySelector( '.lgaep-car__arrow--prev' );
		var nextBtn = root.querySelector( '.lgaep-car__arrow--next' );
		var dotsBox = root.querySelector( '.lgaep-car__dots' );
		var playBtn = root.querySelector( '.lgaep-car__play' );
		var nav = root.querySelector( '.lgaep-car__nav' );
		var mode = [ 'slide', 'fade', 'ticker' ].indexOf( o.mode ) > -1 ? o.mode : 'slide';
		var stops = [];
		var stopSlide = [];
		var current = 0;
		var timer = null;
		var settleTimer = null;
		var paused = { hover: false, focus: false, hidden: false, view: false, user: false };
		var dots = [];
		var api;

		root.classList.add( 'lgaep-car--' + mode );
		if ( ! root.hasAttribute( 'role' ) ) {
			root.setAttribute( 'role', 'region' );
		}
		root.setAttribute( 'aria-roledescription', o.roledescription || 'carousel' );

		function rtl() {
			return 'rtl' === window.getComputedStyle( track ).direction;
		}

		function alive() {
			if ( root.isConnected ) {
				return true;
			}
			destroy();
			return false;
		}

		/* ---------- Slide labels ---------- */
		if ( 'ticker' !== mode ) {
			slides.forEach( function ( s, i ) {
				if ( ! s.hasAttribute( 'role' ) ) {
					s.setAttribute( 'role', 'group' );
				}
				s.setAttribute( 'aria-roledescription', 'slide' );
				if ( ! s.hasAttribute( 'aria-label' ) ) {
					s.setAttribute( 'aria-label', fmt( t.slide, i + 1, n ) );
				}
			} );
		}

		/* ---------- Stops: the scroll positions the carousel rests on ---------- */
		function measure() {
			if ( 'fade' === mode ) {
				stops = slides.map( function ( s, i ) {
					return i;
				} );
				stopSlide = stops.slice();
				return;
			}
			var max = Math.max( 0, track.scrollWidth - track.clientWidth );
			var cw = track.clientWidth;
			var isRtl = rtl();
			var seen = [];
			stops = [];
			stopSlide = [];
			slides.forEach( function ( s, i ) {
				var left = s.offsetLeft;
				var w = s.offsetWidth;
				var v;
				if ( 'center' === o.align ) {
					v = left + w / 2 - cw / 2;
				} else if ( isRtl ) {
					v = left + w - cw;
				} else {
					v = left;
				}
				v = isRtl ? Math.min( 0, Math.max( -max, v ) ) : Math.max( 0, Math.min( max, v ) );
				v = Math.round( v );
				for ( var k = 0; k < seen.length; k++ ) {
					if ( Math.abs( seen[ k ] - v ) < 3 ) {
						return;
					}
				}
				seen.push( v );
				stops.push( v );
				stopSlide.push( i );
			} );
			if ( ! stops.length ) {
				stops = [ 0 ];
				stopSlide = [ 0 ];
			}
		}

		function nearest() {
			if ( 'fade' === mode ) {
				return current;
			}
			var x = track.scrollLeft;
			var best = 0;
			var dist = Infinity;
			stops.forEach( function ( v, i ) {
				var d = Math.abs( v - x );
				if ( d < dist ) {
					dist = d;
					best = i;
				}
			} );
			return best;
		}

		/* ---------- State ---------- */
		function navHeight() {
			if ( ! nav ) {
				return;
			}
			var cs = window.getComputedStyle( nav );
			var h = 'absolute' === cs.position || 'none' === cs.display ? 0 : nav.offsetHeight + ( parseFloat( cs.marginTop ) || 0 );
			root.style.setProperty( '--lgaep-nav-h', h + 'px' );
		}

		function paint() {
			var last = stops.length - 1;
			var single = stops.length < 2;
			root.classList.toggle( 'is-static', single );
			if ( prevBtn ) {
				prevBtn.setAttribute( 'aria-disabled', ! o.loop && 0 === current ? 'true' : 'false' );
			}
			if ( nextBtn ) {
				nextBtn.setAttribute( 'aria-disabled', ! o.loop && current >= last ? 'true' : 'false' );
			}
			dots.forEach( function ( d, i ) {
				if ( i === current ) {
					d.setAttribute( 'aria-current', 'true' );
				} else {
					d.removeAttribute( 'aria-current' );
				}
			} );
			var active = stopSlide[ current ] || 0;
			slides.forEach( function ( s, i ) {
				var on = i === active;
				s.classList.toggle( 'is-active', on );
				if ( 'fade' === mode ) {
					s.setAttribute( 'aria-hidden', on ? 'false' : 'true' );
					if ( 'inert' in s ) {
						s.inert = ! on;
					}
				}
			} );
		}

		function buildDots() {
			if ( ! dotsBox ) {
				return;
			}
			if ( dots.length === stops.length ) {
				return;
			}
			dotsBox.textContent = '';
			dots = stops.map( function ( v, i ) {
				var b = document.createElement( 'button' );
				b.type = 'button';
				b.className = 'lgaep-car__dot';
				b.setAttribute( 'aria-label', fmt( t.go, i + 1, stops.length ) );
				b.addEventListener( 'click', function () {
					goTo( i );
					restart();
				} );
				dotsBox.appendChild( b );
				return b;
			} );
		}

		function emit() {
			var ev;
			try {
				ev = new CustomEvent( 'lgaep:change', { detail: { index: current, slide: stopSlide[ current ] || 0 } } );
			} catch ( e ) {
				return;
			}
			root.dispatchEvent( ev );
		}

		function goTo( i, opts ) {
			opts = opts || {};
			var last = stops.length - 1;
			if ( i > last ) {
				i = o.loop || opts.wrap ? 0 : last;
			} else if ( i < 0 ) {
				i = o.loop || opts.wrap ? last : 0;
			}
			var changed = i !== current;
			current = i;
			if ( 'slide' === mode ) {
				track.scrollTo( { left: stops[ i ], behavior: calm() || opts.instant ? 'auto' : 'smooth' } );
			}
			paint();
			if ( changed ) {
				emit();
			}
		}

		function next( wrap ) {
			goTo( current + 1, { wrap: !! wrap } );
		}

		function prev() {
			goTo( current - 1 );
		}

		/* ---------- Autoplay ---------- */
		function running() {
			if ( ! o.autoplay || calm() || stops.length < 2 ) {
				return false;
			}
			for ( var k in paused ) {
				if ( paused[ k ] ) {
					return false;
				}
			}
			return true;
		}

		function schedule() {
			clearTimeout( timer );
			timer = null;
			var on = running();
			root.classList.toggle( 'is-playing', on );
			if ( 'slide' === mode ) {
				track.setAttribute( 'aria-live', on ? 'off' : 'polite' );
			}
			if ( on ) {
				timer = setTimeout( function () {
					if ( ! alive() ) {
						return;
					}
					next( true );
					schedule();
				}, Math.max( 1000, +o.autoplay ) );
			}
		}

		function restart() {
			if ( o.autoplay ) {
				schedule();
			}
		}

		function setPause( key, v ) {
			if ( paused[ key ] !== v ) {
				paused[ key ] = v;
				if ( 'ticker' === mode ) {
					root.classList.toggle( 'is-paused', paused.user || paused.hover || paused.focus );
				} else {
					schedule();
				}
			}
		}

		function paintPlay() {
			if ( ! playBtn ) {
				return;
			}
			var stopped = paused.user;
			playBtn.setAttribute( 'aria-label', stopped ? t.play : t.pause );
			playBtn.classList.toggle( 'is-stopped', stopped );
		}

		/* ---------- Ticker ---------- */
		function buildTicker() {
			Array.prototype.forEach.call( track.querySelectorAll( '.lgaep-car__clone' ), function ( c ) {
				c.parentNode.removeChild( c );
			} );
			track.style.removeProperty( '--lgaep-ticker-w' );
			if ( calm() || ! n ) {
				root.classList.add( 'is-calm' );
				return;
			}
			var unit = 0;
			slides.forEach( function ( s ) {
				unit += s.getBoundingClientRect().width;
			} );
			if ( unit < 2 ) {
				return;
			}
			var view = root.clientWidth || unit;
			var reps = Math.max( 1, Math.ceil( view / unit ) );
			function clone( s ) {
				var c = s.cloneNode( true );
				c.classList.add( 'lgaep-car__clone' );
				c.setAttribute( 'aria-hidden', 'true' );
				c.removeAttribute( 'id' );
				if ( 'inert' in c ) {
					c.inert = true;
				}
				Array.prototype.forEach.call( c.querySelectorAll( FOCUSABLE ), function ( f ) {
					f.setAttribute( 'tabindex', '-1' );
				} );
				track.appendChild( c );
			}
			var r;
			for ( r = 1; r < reps; r++ ) {
				slides.forEach( clone );
			}
			// Second copy of the whole unit: the animation moves by exactly one unit, so the loop has no seam.
			for ( r = 0; r < reps; r++ ) {
				slides.forEach( clone );
			}
			var w = unit * reps;
			track.style.setProperty( '--lgaep-ticker-w', w + 'px' );
			track.style.setProperty( '--lgaep-ticker-t', Math.max( 2, w / Math.max( 5, +o.speed || 40 ) ) + 's' );
			root.classList.toggle( 'is-reverse', !! o.reverse );
			root.classList.add( 'is-running' );
		}

		/* ---------- Events ---------- */
		function onScroll() {
			clearTimeout( settleTimer );
			settleTimer = setTimeout( settle, 90 );
		}

		function settle() {
			if ( dragging ) {
				return;
			}
			track.classList.remove( 'is-dragging' );
			var i = nearest();
			if ( i !== current ) {
				current = i;
				paint();
				emit();
			}
		}

		function onKey( e ) {
			var tag = e.target && e.target.tagName;
			if ( /^(INPUT|TEXTAREA|SELECT)$/.test( tag ) || ( e.target && e.target.isContentEditable ) || e.altKey || e.ctrlKey || e.metaKey ) {
				return;
			}
			var back = rtl() ? 'ArrowRight' : 'ArrowLeft';
			var fwd = rtl() ? 'ArrowLeft' : 'ArrowRight';
			if ( e.key === fwd ) {
				next();
			} else if ( e.key === back ) {
				prev();
			} else if ( 'Home' === e.key ) {
				goTo( 0 );
			} else if ( 'End' === e.key ) {
				goTo( stops.length - 1 );
			} else {
				return;
			}
			e.preventDefault();
			restart();
		}

		/* Mouse drag (touch uses the browser's own swipe in "slide" mode). */
		var dragging = false;
		var startX = 0;
		var startY = 0;
		var startScroll = 0;
		var startIndex = 0;
		var moved = false;
		var pointerId = null;

		function onDown( e ) {
			if ( e.button !== 0 || ( 'slide' === mode && 'mouse' !== e.pointerType ) ) {
				return;
			}
			if ( e.target.closest && e.target.closest( 'input,textarea,select,video,iframe,.lgaep-no-drag' ) ) {
				return;
			}
			pointerId = e.pointerId;
			startX = e.clientX;
			startY = e.clientY;
			startScroll = track.scrollLeft;
			startIndex = current;
			moved = false;
			dragging = 'slide' === mode;
		}

		function onMove( e ) {
			if ( null === pointerId || e.pointerId !== pointerId ) {
				return;
			}
			var dx = e.clientX - startX;
			if ( ! moved && Math.abs( dx ) > 6 && Math.abs( dx ) > Math.abs( e.clientY - startY ) ) {
				moved = true;
				if ( 'slide' === mode ) {
					track.classList.add( 'is-dragging' );
				}
			}
			if ( moved && 'slide' === mode ) {
				track.scrollLeft = startScroll - dx;
			}
		}

		function onUp( e ) {
			if ( null === pointerId || e.pointerId !== pointerId ) {
				return;
			}
			pointerId = null;
			dragging = false;
			if ( ! moved ) {
				return;
			}
			var dx = e.clientX - startX;
			var forward = rtl() ? dx > 0 : dx < 0;
			if ( Math.abs( dx ) > 40 ) {
				goTo( forward ? startIndex + 1 : startIndex - 1 );
			} else {
				goTo( startIndex );
			}
			restart();
			// A drag is not a click on a link inside the slide.
			track.addEventListener(
				'click',
				function block( ev ) {
					ev.preventDefault();
					ev.stopPropagation();
					track.removeEventListener( 'click', block, true );
				},
				true
			);
			setTimeout( function () {
				moved = false;
			}, 0 );
		}

		function onVisibility() {
			if ( alive() ) {
				setPause( 'hidden', document.hidden );
			}
		}

		var ro = null;
		var io = null;
		var resizeTimer = null;
		function onResize() {
			clearTimeout( resizeTimer );
			resizeTimer = setTimeout( function () {
				if ( ! alive() ) {
					return;
				}
				if ( 'ticker' === mode ) {
					buildTicker();
					return;
				}
				var keep = stopSlide[ current ] || 0;
				measure();
				buildDots();
				var idx = stopSlide.indexOf( keep );
				current = idx > -1 ? idx : Math.min( current, stops.length - 1 );
				if ( 'slide' === mode && Math.abs( track.scrollLeft - stops[ current ] ) > 2 ) {
					track.scrollTo( { left: stops[ current ], behavior: 'auto' } );
				}
				paint();
				navHeight();
			}, 120 );
		}

		function destroy() {
			clearTimeout( timer );
			document.removeEventListener( 'visibilitychange', onVisibility );
			if ( ro ) {
				ro.disconnect();
			}
			if ( io ) {
				io.disconnect();
			}
		}

		/* ---------- Start ---------- */
		if ( prevBtn ) {
			prevBtn.setAttribute( 'aria-label', t.prev );
			prevBtn.addEventListener( 'click', function () {
				if ( 'true' !== prevBtn.getAttribute( 'aria-disabled' ) ) {
					prev();
				}
				restart();
			} );
		}
		if ( nextBtn ) {
			nextBtn.setAttribute( 'aria-label', t.next );
			nextBtn.addEventListener( 'click', function () {
				if ( 'true' !== nextBtn.getAttribute( 'aria-disabled' ) ) {
					next();
				}
				restart();
			} );
		}
		if ( playBtn ) {
			playBtn.addEventListener( 'click', function () {
				setPause( 'user', ! paused.user );
				paintPlay();
			} );
			paintPlay();
		}

		if ( o.pause ) {
			root.addEventListener( 'mouseenter', function () {
				setPause( 'hover', true );
			} );
			root.addEventListener( 'mouseleave', function () {
				setPause( 'hover', false );
			} );
		}
		root.addEventListener( 'focusin', function ( e ) {
			// The pause button itself does not count, so it can be used to start again.
			var visible = true;
			try {
				visible = e.target.matches( ':focus-visible' );
			} catch ( err ) {
				visible = true;
			}
			setPause( 'focus', e.target !== playBtn && visible );
		} );
		root.addEventListener( 'focusout', function ( e ) {
			if ( ! root.contains( e.relatedTarget ) ) {
				setPause( 'focus', false );
			}
		} );
		document.addEventListener( 'visibilitychange', onVisibility );
		if ( 'IntersectionObserver' in window ) {
			io = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( en ) {
					setPause( 'view', ! en.isIntersecting );
				} );
			} );
			io.observe( root );
		}
		if ( 'ResizeObserver' in window ) {
			ro = new ResizeObserver( onResize );
			ro.observe( track );
		} else {
			window.addEventListener( 'resize', onResize );
		}

		if ( 'ticker' === mode ) {
			buildTicker();
			root.classList.add( 'is-ready' );
		} else {
			root.addEventListener( 'keydown', onKey );
			track.addEventListener( 'pointerdown', onDown );
			window.addEventListener( 'pointermove', onMove );
			window.addEventListener( 'pointerup', onUp );
			window.addEventListener( 'pointercancel', onUp );
			track.addEventListener( 'dragstart', function ( e ) {
				e.preventDefault();
			} );
			if ( 'slide' === mode ) {
				track.addEventListener( 'scroll', onScroll, { passive: true } );
				if ( ! track.querySelector( FOCUSABLE ) && ! track.hasAttribute( 'tabindex' ) ) {
					// A scroll area must be reachable by keyboard.
					track.setAttribute( 'tabindex', '0' );
				}
			}
			measure();
			buildDots();
			var start = Math.max( 0, Math.min( n - 1, parseInt( o.start, 10 ) || 0 ) );
			current = Math.max( 0, stopSlide.indexOf( start ) );
			if ( 'slide' === mode && current ) {
				track.scrollTo( { left: stops[ current ], behavior: 'auto' } );
			}
			paint();
			root.classList.add( 'is-ready' );
			navHeight();
			schedule();
		}

		api = {
			root: root,
			goTo: function ( i, opts ) {
				goTo( i, opts );
				restart();
			},
			goToSlide: function ( slideIndex, opts ) {
				measure();
				var best = 0;
				stopSlide.forEach( function ( s, i ) {
					if ( s <= slideIndex ) {
						best = i;
					}
				} );
				goTo( best, opts );
				restart();
			},
			next: function () {
				next();
				restart();
			},
			prev: function () {
				prev();
				restart();
			},
			index: function () {
				return current;
			},
			slideIndex: function () {
				return stopSlide[ current ] || 0;
			},
			count: function () {
				return stops.length;
			},
			pause: function () {
				setPause( 'user', true );
				paintPlay();
			},
			play: function () {
				setPause( 'user', false );
				paintPlay();
			},
			refresh: onResize,
			destroy: destroy,
		};
		root.lgaepCarousel = api;
		return api;
	};

	/** Start every carousel inside a widget wrapper. */
	LGAEP.carousels = function ( scope, extra ) {
		var out = [];
		if ( ! scope ) {
			return out;
		}
		var list = scope.matches && scope.matches( '.lgaep-car' ) ? [ scope ] : scope.querySelectorAll( '.lgaep-car' );
		Array.prototype.forEach.call( list, function ( el ) {
			var a = LGAEP.carousel( el, extra );
			if ( a ) {
				out.push( a );
			}
		} );
		return out;
	};
} )();
