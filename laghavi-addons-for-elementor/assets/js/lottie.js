/* Laghavi Addons – Lottie Animation (uses the bundled lottie-web light player). */
( function () {
	'use strict';

	LGAE.ready( 'lottie', function ( el ) {
		var root = el.querySelector( '.lgae-lottie' );
		var box = root && root.querySelector( '.lgae-lottie__box' );
		if ( ! box || ! window.lottie ) {
			return;
		}
		var o = LGAE.data( root, 'lgae', {} );
		if ( ! o.src ) {
			return;
		}
		box.textContent = '';
		var calm = LGAE.calm();
		var anim = window.lottie.loadAnimation( {
			container: box,
			renderer: 'svg',
			loop: 'scroll' === o.trigger ? false : !! o.loop,
			autoplay: false,
			path: o.src,
			rendererSettings: { preserveAspectRatio: 'xMidYMid meet', progressiveLoad: true },
		} );
		var dir = o.reverse ? -1 : 1;
		anim.setSpeed( o.speed || 1 );
		anim.setDirection( dir );

		function startFrame() {
			return dir > 0 ? 0 : anim.totalFrames - 1;
		}
		function play() {
			anim.setDirection( dir );
			anim.play();
		}

		anim.addEventListener( 'DOMLoaded', function () {
			anim.goToAndStop( startFrame(), true );
			if ( calm && 'scroll' !== o.trigger && 'click' !== o.trigger ) {
				// Less motion asked for: show one still frame from the middle.
				anim.goToAndStop( Math.floor( anim.totalFrames / 2 ), true );
				return;
			}
			switch ( o.trigger ) {
				case 'load':
					play();
					break;
				case 'view':
					LGAE.inView( root, play );
					break;
				case 'hover':
					root.addEventListener( 'mouseenter', play );
					root.addEventListener( 'focusin', play );
					var leave = function () {
						if ( 'pause' === o.leave ) {
							anim.pause();
						} else if ( 'reverse' === o.leave ) {
							anim.setDirection( -dir );
							anim.play();
						} else if ( 'reset' === o.leave ) {
							anim.goToAndStop( startFrame(), true );
						}
					};
					root.addEventListener( 'mouseleave', leave );
					root.addEventListener( 'focusout', leave );
					break;
				case 'click':
					var btn = root.querySelector( '.lgae-lottie__play' );
					( btn || root ).addEventListener( 'click', function () {
						if ( anim.isPaused ) {
							if ( ! o.loop && anim.currentFrame >= anim.totalFrames - 1 && dir > 0 ) {
								anim.goToAndStop( 0, true );
							}
							play();
						} else {
							anim.pause();
						}
					} );
					break;
				case 'scroll':
					var ticking = false;
					var update = function () {
						ticking = false;
						var r = root.getBoundingClientRect();
						var vh = window.innerHeight || 1;
						var top = ( r.top / vh ) * 100;
						var a = o.start;
						var b = o.end;
						var p = a === b ? ( top <= a ? 1 : 0 ) : ( a - top ) / ( a - b );
						p = Math.max( 0, Math.min( 1, p ) );
						if ( dir < 0 ) {
							p = 1 - p;
						}
						anim.goToAndStop( p * ( anim.totalFrames - 1 ), true );
					};
					var onScroll = function () {
						if ( ! ticking ) {
							ticking = true;
							window.requestAnimationFrame( update );
						}
					};
					window.addEventListener( 'scroll', onScroll, { passive: true } );
					window.addEventListener( 'resize', onScroll );
					update();
					break;
			}
		} );
		// When a looping animation is off screen, rest it to save battery.
		if ( 'IntersectionObserver' in window && o.loop && ( 'load' === o.trigger || 'view' === o.trigger ) && ! calm ) {
			var started = false;
			new IntersectionObserver( function ( entries ) {
				if ( entries[ 0 ].isIntersecting ) {
					if ( started ) {
						anim.play();
					}
					started = true;
				} else if ( started ) {
					anim.pause();
				}
			} ).observe( root );
		}
	} );
} )();
