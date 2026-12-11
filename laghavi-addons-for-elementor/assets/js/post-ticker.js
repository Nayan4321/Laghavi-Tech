/* Post Ticker: sideways scroll, or one line at a time (slide / fade), with pause on hover, arrows and a pause button. */
( function () {
	'use strict';

	var LGAE = window.LGAE;

	LGAE.ready( 'post-ticker', function ( el ) {
		var root = el.querySelector( '.lgae-post-ticker' );
		var track = root && root.querySelector( '.lgae-post-ticker__track' );
		if ( ! track ) {
			return;
		}
		var cfg = LGAE.data( root, 'lgae', {} );
		var win = root.querySelector( '.lgae-post-ticker__window' );
		var pauseBtn = root.querySelector( '[data-go="pause"]' );
		var userPaused = LGAE.calm();
		var hovered = false;
		var items = Array.prototype.slice.call( track.children );

		function paused() {
			return userPaused || hovered || document.hidden;
		}
		function setPaused( v ) {
			userPaused = v;
			if ( pauseBtn ) {
				pauseBtn.setAttribute( 'aria-pressed', v ? 'true' : 'false' );
			}
		}
		setPaused( userPaused );

		if ( cfg.hover ) {
			root.addEventListener( 'mouseenter', function () {
				hovered = true;
			} );
			root.addEventListener( 'mouseleave', function () {
				hovered = false;
			} );
		}
		/* Keyboard users: stop while a link inside has focus. */
		root.addEventListener( 'focusin', function () {
			hovered = true;
		} );
		root.addEventListener( 'focusout', function () {
			hovered = false;
		} );

		var step;
		if ( 'scroll' === cfg.effect ) {
			/* Copy the lines so the loop has no gap; the copies are hidden from screen readers and the Tab key. */
			var original = track.scrollWidth;
			var copies = Math.max( 1, Math.ceil( ( win.clientWidth * 2 ) / Math.max( 1, original ) ) );
			for ( var c = 0; c < copies; c++ ) {
				items.forEach( function ( it ) {
					var k = it.cloneNode( true );
					k.setAttribute( 'aria-hidden', 'true' );
					k.querySelectorAll( 'a' ).forEach( function ( a ) {
						a.setAttribute( 'tabindex', '-1' );
					} );
					track.appendChild( k );
				} );
			}
			root.classList.add( 'is-ready' );
			var x = 0;
			var last = 0;
			var loopW = function () {
				return items.reduce( function ( w, it ) {
					return w + it.getBoundingClientRect().width;
				}, 0 );
			};
			var width = loopW();
			var tick = function ( t ) {
				if ( ! root.isConnected ) {
					return;
				}
				var dt = last ? Math.min( 100, t - last ) : 0;
				last = t;
				if ( ! paused() ) {
					x += ( cfg.speed || 60 ) * dt / 1000;
				}
				if ( width > 0 ) {
					x = ( ( x % width ) + width ) % width;
				}
				track.style.transform = 'translateX(' + ( -x ) + 'px)';
				window.requestAnimationFrame( tick );
			};
			window.requestAnimationFrame( tick );
			window.addEventListener( 'resize', function () {
				width = loopW();
			} );
			step = function ( dir ) {
				x += dir * Math.min( win.clientWidth * 0.6, 260 );
			};
		} else {
			var i = 0;
			var timer = null;
			var show = function ( n ) {
				var prev = items[ i ];
				i = ( n + items.length ) % items.length;
				if ( prev === items[ i ] ) {
					return;
				}
				prev.classList.remove( 'is-active' );
				prev.classList.add( 'is-leaving' );
				window.setTimeout( function () {
					prev.classList.remove( 'is-leaving' );
				}, 500 );
				items[ i ].classList.add( 'is-active' );
			};
			items.forEach( function ( it, n ) {
				it.classList.toggle( 'is-active', 0 === n );
			} );
			var restart = function () {
				window.clearInterval( timer );
				timer = window.setInterval( function () {
					if ( ! root.isConnected ) {
						window.clearInterval( timer );
						return;
					}
					if ( ! paused() && items.length > 1 ) {
						show( i + 1 );
					}
				}, cfg.interval || 4000 );
			};
			restart();
			step = function ( dir ) {
				show( i + dir );
				restart();
			};
		}

		root.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-go]' );
			if ( ! b ) {
				return;
			}
			var go = b.getAttribute( 'data-go' );
			if ( 'pause' === go ) {
				setPaused( ! userPaused );
			} else {
				step( 'next' === go ? 1 : -1 );
			}
		} );
	} );
} )();
