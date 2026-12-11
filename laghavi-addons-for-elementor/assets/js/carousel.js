/* Laghavi Addons – Media Carousel. Slide (scroll-snap), fade and media wheel (3D). No library. */
( function () {
	'use strict';

	LGAE.ready( 'carousel', function ( el ) {
		var root = el.querySelector( '.lgae-carousel' );
		if ( ! root ) {
			return;
		}
		var o = LGAE.data( root, 'lgae', {} );
		var track = root.querySelector( '.lgae-carousel__track' );
		var slides = Array.prototype.slice.call( track.children );
		var n = slides.length;
		if ( ! n ) {
			return;
		}
		var effect = o.effect || 'slide';
		var calm = LGAE.calm();
		var rtl = 'rtl' === window.getComputedStyle( root ).direction;
		var prev = root.querySelector( '.lgae-carousel__arrow--prev' );
		var next = root.querySelector( '.lgae-carousel__arrow--next' );
		var dotsWrap = root.querySelector( '.lgae-carousel__dots' );
		var pauseBtn = root.querySelector( '.lgae-carousel__pause' );
		var index = 0;
		var dots = [];
		var moving = 0;
		var timer = 0;
		var paused = { hover: false, focus: false, user: false, hidden: false, away: false };
		var label = ( dotsWrap && dotsWrap.getAttribute( 'data-label' ) ) || 'Go to slide %d';

		/* ---------- Slide effect helpers ---------- */
		function scrollMax() {
			return Math.max( 0, track.scrollWidth - track.clientWidth );
		}
		function offsetOf( i ) {
			var s = slides[ i ];
			var x = rtl ? -( track.clientWidth - s.offsetLeft - s.offsetWidth ) : s.offsetLeft;
			var max = scrollMax();
			return rtl ? Math.max( -max, Math.min( 0, x ) ) : Math.min( max, Math.max( 0, x ) );
		}
		function maxIndex() {
			if ( 'slide' !== effect ) {
				return n - 1;
			}
			var max = scrollMax();
			for ( var i = 0; i < n; i++ ) {
				if ( Math.abs( offsetOf( i ) ) >= max - 2 ) {
					return i;
				}
			}
			return n - 1;
		}
		function nearest() {
			var x = track.scrollLeft;
			var best = 0;
			var bestD = Infinity;
			var m = maxIndex();
			for ( var i = 0; i <= m; i++ ) {
				var d = Math.abs( offsetOf( i ) - x );
				if ( d < bestD ) {
					bestD = d;
					best = i;
				}
			}
			return best;
		}
		function scrollToX( x ) {
			var from = track.scrollLeft;
			var dist = x - from;
			var ms = calm ? 0 : o.speed || 500;
			if ( ! ms || Math.abs( dist ) < 2 ) {
				track.scrollLeft = x;
				return;
			}
			var start = 0;
			var id = ++moving;
			track.classList.add( 'is-moving' );
			function step( t ) {
				if ( id !== moving ) {
					return;
				}
				if ( ! start ) {
					start = t;
				}
				var p = Math.min( 1, ( t - start ) / ms );
				var e = 1 - Math.pow( 1 - p, 3 );
				track.scrollLeft = from + dist * e;
				if ( p < 1 ) {
					window.requestAnimationFrame( step );
				} else {
					moving = 0;
					track.classList.remove( 'is-moving' );
				}
			}
			window.requestAnimationFrame( step );
		}

		/* ---------- Media wheel ---------- */
		function wheel() {
			var spread = o.spread || 55;
			var depth = o.depth || 0;
			var rot = o.rotate || 0;
			slides.forEach( function ( s, k ) {
				var d = k - index;
				if ( o.loop && n > 2 ) {
					if ( d > n / 2 ) {
						d -= n;
					} else if ( d < -n / 2 ) {
						d += n;
					}
				}
				var ad = Math.abs( d );
				var sign = d > 0 ? 1 : d < 0 ? -1 : 0;
				var x = d * spread * ( rtl ? -1 : 1 );
				s.style.transform = 'translateX(' + x + '%) translateZ(' + -ad * depth + 'px) rotateY(' + -sign * rot * ( rtl ? -1 : 1 ) + 'deg)';
				s.style.zIndex = String( 100 - ad );
				s.style.opacity = ad > 2 ? '0' : '1';
				s.style.pointerEvents = ad > 2 ? 'none' : '';
				s.style.filter = o.shade && ad ? 'brightness(' + ( 1 - 0.22 * Math.min( ad, 2 ) ) + ')' : '';
			} );
		}

		/* ---------- State ---------- */
		function update() {
			var m = maxIndex();
			dots.forEach( function ( d, k ) {
				d.setAttribute( 'aria-current', k === index ? 'true' : 'false' );
			} );
			if ( prev ) {
				prev.disabled = ! o.loop && index <= 0;
			}
			if ( next ) {
				next.disabled = ! o.loop && index >= m;
			}
			if ( 'slide' !== effect ) {
				slides.forEach( function ( s, k ) {
					var on = k === index;
					s.classList.toggle( 'is-active', on );
					s.setAttribute( 'aria-hidden', on ? 'false' : 'true' );
					if ( 'fade' === effect ) {
						if ( on ) {
							s.removeAttribute( 'inert' );
						} else {
							s.setAttribute( 'inert', '' );
						}
						return;
					}
					// Media wheel: side slides stay clickable (a click brings them to the front) but leave the tab order.
					s.querySelectorAll( 'a, button, input, select, textarea, iframe, [tabindex]' ).forEach( function ( f ) {
						if ( on ) {
							if ( f.hasAttribute( 'data-lgae-tab' ) ) {
								f.setAttribute( 'tabindex', f.getAttribute( 'data-lgae-tab' ) );
								f.removeAttribute( 'data-lgae-tab' );
							} else if ( '-1' === f.getAttribute( 'tabindex' ) && f.hasAttribute( 'data-lgae-notab' ) ) {
								f.removeAttribute( 'tabindex' );
								f.removeAttribute( 'data-lgae-notab' );
							}
						} else if ( ! f.hasAttribute( 'data-lgae-notab' ) && ! f.hasAttribute( 'data-lgae-tab' ) ) {
							if ( f.hasAttribute( 'tabindex' ) ) {
								f.setAttribute( 'data-lgae-tab', f.getAttribute( 'tabindex' ) );
							} else {
								f.setAttribute( 'data-lgae-notab', '' );
							}
							f.setAttribute( 'tabindex', '-1' );
						}
					} );
				} );
			}
		}
		function go( i ) {
			var m = maxIndex();
			if ( i > m ) {
				i = o.loop ? 0 : m;
			} else if ( i < 0 ) {
				i = o.loop ? m : 0;
			}
			index = i;
			if ( 'slide' === effect ) {
				scrollToX( offsetOf( i ) );
			} else if ( 'coverflow' === effect ) {
				wheel();
			}
			update();
		}
		function buildDots() {
			if ( ! dotsWrap ) {
				return;
			}
			var count = maxIndex() + 1;
			if ( dots.length === count ) {
				return;
			}
			dotsWrap.textContent = '';
			dots = [];
			for ( var k = 0; k < count; k++ ) {
				var b = document.createElement( 'button' );
				b.type = 'button';
				b.className = 'lgae-carousel__dot';
				b.setAttribute( 'aria-label', label.replace( '%d', String( k + 1 ) ) );
				b.setAttribute( 'aria-controls', track.id );
				b.addEventListener( 'click', go.bind( null, k ) );
				dotsWrap.appendChild( b );
				dots.push( b );
			}
			if ( count < 2 ) {
				dotsWrap.textContent = '';
				dots = [];
			}
		}

		/* ---------- Autoplay ---------- */
		function isPaused() {
			return paused.hover || paused.focus || paused.user || paused.hidden || paused.away;
		}
		function schedule() {
			window.clearTimeout( timer );
			if ( ! o.autoplay || isPaused() ) {
				return;
			}
			timer = window.setTimeout( function () {
				if ( ! root.isConnected ) {
					return;
				}
				go( index + 1 );
				schedule();
			}, o.autoplay );
		}
		function setPause( key, on ) {
			paused[ key ] = on;
			schedule();
		}

		/* ---------- Events ---------- */
		if ( prev ) {
			prev.addEventListener( 'click', function () {
				go( index - 1 );
			} );
		}
		if ( next ) {
			next.addEventListener( 'click', function () {
				go( index + 1 );
			} );
		}
		root.addEventListener( 'keydown', function ( e ) {
			var t = e.target;
			if ( /INPUT|TEXTAREA|SELECT/.test( t.tagName ) || t.isContentEditable ) {
				return;
			}
			var back = rtl ? 'ArrowRight' : 'ArrowLeft';
			var fwd = rtl ? 'ArrowLeft' : 'ArrowRight';
			if ( e.key === back || e.key === fwd ) {
				e.preventDefault();
				go( index + ( e.key === fwd ? 1 : -1 ) );
			}
		} );

		var moved = false;
		if ( 'slide' === effect ) {
			var ticking = false;
			track.addEventListener(
				'scroll',
				function () {
					if ( moving || ticking ) {
						return;
					}
					ticking = true;
					window.requestAnimationFrame( function () {
						ticking = false;
						var i = nearest();
						if ( i !== index ) {
							index = i;
							update();
						}
					} );
				},
				{ passive: true }
			);
			if ( o.drag ) {
				root.classList.add( 'is-draggable' );
				var sx = 0;
				var sl = 0;
				var down = false;
				var startIndex = 0;
				track.addEventListener( 'pointerdown', function ( e ) {
					if ( 'mouse' !== e.pointerType || 0 !== e.button ) {
						return;
					}
					down = true;
					moved = false;
					sx = e.clientX;
					sl = track.scrollLeft;
					startIndex = index;
					moving = 0;
				} );
				window.addEventListener( 'pointermove', function ( e ) {
					if ( ! down ) {
						return;
					}
					var dx = e.clientX - sx;
					if ( ! moved && Math.abs( dx ) > 5 ) {
						moved = true;
						track.classList.add( 'is-dragging' );
					}
					if ( moved ) {
						track.scrollLeft = sl - dx;
					}
				} );
				window.addEventListener( 'pointerup', function ( e ) {
					if ( ! down ) {
						return;
					}
					down = false;
					track.classList.remove( 'is-dragging' );
					if ( moved ) {
						var dx = e.clientX - sx;
						var i = nearest();
						if ( i === startIndex && Math.abs( dx ) > 40 ) {
							i += ( dx < 0 ? 1 : -1 ) * ( rtl ? -1 : 1 );
						}
						index = -1;
						var m = maxIndex();
						go( Math.max( 0, Math.min( m, i ) ) );
					}
				} );
			}
		} else {
			var px = 0;
			var py = 0;
			var tracking = false;
			track.addEventListener( 'pointerdown', function ( e ) {
				if ( 'mouse' === e.pointerType && ( ! o.drag || 0 !== e.button ) ) {
					return;
				}
				tracking = true;
				moved = false;
				px = e.clientX;
				py = e.clientY;
			} );
			track.addEventListener( 'pointerup', function ( e ) {
				if ( ! tracking ) {
					return;
				}
				tracking = false;
				var dx = e.clientX - px;
				if ( Math.abs( dx ) > 40 && Math.abs( dx ) > Math.abs( e.clientY - py ) ) {
					moved = true;
					go( index + ( dx < 0 ? 1 : -1 ) * ( rtl ? -1 : 1 ) );
				}
			} );
			track.addEventListener( 'pointercancel', function () {
				tracking = false;
			} );
			track.addEventListener( 'dragstart', function ( e ) {
				e.preventDefault();
			} );
		}
		track.addEventListener(
			'click',
			function ( e ) {
				if ( moved ) {
					e.preventDefault();
					e.stopPropagation();
					moved = false;
					return;
				}
				if ( 'coverflow' === effect ) {
					var s = e.target.closest( '.lgae-carousel__slide' );
					var k = s ? slides.indexOf( s ) : -1;
					if ( k > -1 && k !== index ) {
						e.preventDefault();
						go( k );
					}
				}
			},
			true
		);

		if ( o.autoplay ) {
			if ( o.hover ) {
				root.addEventListener( 'mouseenter', function () {
					setPause( 'hover', true );
				} );
				root.addEventListener( 'mouseleave', function () {
					setPause( 'hover', false );
				} );
			}
			root.addEventListener( 'focusin', function () {
				setPause( 'focus', true );
			} );
			root.addEventListener( 'focusout', function ( e ) {
				if ( ! root.contains( e.relatedTarget ) ) {
					setPause( 'focus', false );
				}
			} );
			document.addEventListener( 'visibilitychange', function () {
				setPause( 'hidden', document.hidden );
			} );
			if ( 'IntersectionObserver' in window ) {
				new IntersectionObserver( function ( entries ) {
					setPause( 'away', ! entries[ 0 ].isIntersecting );
				} ).observe( root );
			}
			if ( calm ) {
				paused.user = true;
			}
			if ( pauseBtn ) {
				var playLabel = pauseBtn.getAttribute( 'data-play' ) || 'Play the carousel';
				var pauseLabel = pauseBtn.getAttribute( 'aria-label' );
				var sync = function () {
					pauseBtn.setAttribute( 'aria-pressed', paused.user ? 'true' : 'false' );
					pauseBtn.setAttribute( 'aria-label', paused.user ? playLabel : pauseLabel );
				};
				pauseBtn.addEventListener( 'click', function () {
					paused.user = ! paused.user;
					sync();
					schedule();
				} );
				sync();
			}
		}

		if ( window.ResizeObserver ) {
			var lastW = track.clientWidth;
			new window.ResizeObserver( function () {
				if ( Math.abs( track.clientWidth - lastW ) < 1 ) {
					return;
				}
				lastW = track.clientWidth;
				buildDots();
				if ( 'slide' === effect ) {
					index = Math.min( index, maxIndex() );
					track.scrollLeft = offsetOf( index );
				}
				update();
			} ).observe( track );
		}

		buildDots();
		go( 0 );
		root.classList.add( 'is-ready' );
		schedule();
	} );
} )();
