/* Laghavi Addons – Sticky Video: floats in a corner while playing and scrolled past. */
( function () {
	'use strict';

	LGAE.ready( 'sticky-video', function ( el ) {
		var root = el.querySelector( '.lgae-sticky-video' );
		if ( ! root ) {
			return;
		}
		var o = LGAE.data( root, 'lgae', {} );
		var frame = root.querySelector( '.lgae-sticky-video__frame' );
		var cover = root.querySelector( '.lgae-sticky-video__cover' );
		var closeBtn = root.querySelector( '.lgae-sticky-video__close' );
		var media = null;
		var playing = false;
		var dismissed = false;
		var away = false;
		var origin = '';

		function update() {
			var allowed = o.sticky && ( o.mobile || window.innerWidth > 767 ) && ! document.body.classList.contains( 'elementor-editor-active' );
			var stick = allowed && playing && ! dismissed && away;
			root.classList.toggle( 'is-stuck', stick );
			closeBtn.hidden = ! stick;
		}
		function send( msg ) {
			if ( media && media.contentWindow ) {
				media.contentWindow.postMessage( JSON.stringify( msg ), origin || '*' );
			}
		}
		function pause() {
			if ( ! media ) {
				return;
			}
			if ( 'hosted' === o.type ) {
				media.pause();
			} else if ( 'youtube' === o.type ) {
				send( { event: 'command', func: 'pauseVideo', args: [] } );
			} else {
				send( { method: 'pause' } );
			}
		}
		function state( on ) {
			if ( on && ! playing ) {
				dismissed = false;
			}
			playing = on;
			update();
		}

		cover.addEventListener( 'click', function () {
			if ( ! o.src ) {
				return;
			}
			if ( 'hosted' === o.type ) {
				media = document.createElement( 'video' );
				media.src = o.src;
				media.controls = true;
				media.autoplay = true;
				media.setAttribute( 'playsinline', '' );
				media.addEventListener( 'play', function () {
					state( true );
				} );
				media.addEventListener( 'pause', function () {
					state( false );
				} );
				media.addEventListener( 'ended', function () {
					state( false );
				} );
			} else {
				var src = o.src;
				if ( 'youtube' === o.type ) {
					src += ( src.indexOf( '?' ) > -1 ? '&' : '?' ) + 'origin=' + encodeURIComponent( window.location.origin );
				}
				origin = new URL( src ).origin;
				media = document.createElement( 'iframe' );
				media.src = src;
				media.title = o.title || 'Video';
				media.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
				media.setAttribute( 'allowfullscreen', '' );
				media.addEventListener( 'load', function () {
					if ( 'youtube' === o.type ) {
						send( { event: 'listening', id: 1, channel: 'widget' } );
					} else {
						[ 'play', 'pause', 'ended' ].forEach( function ( ev ) {
							send( { method: 'addEventListener', value: ev } );
						} );
					}
				} );
			}
			frame.insertBefore( media, closeBtn );
			root.classList.add( 'is-playing' );
			state( true );
			media.focus();
		} );

		// Play state from the YouTube and Vimeo players.
		window.addEventListener( 'message', function ( e ) {
			if ( ! media || e.source !== media.contentWindow ) {
				return;
			}
			var d = e.data;
			if ( 'string' === typeof d ) {
				try {
					d = JSON.parse( d );
				} catch ( err ) {
					return;
				}
			}
			if ( ! d ) {
				return;
			}
			var ps = null;
			if ( 'onStateChange' === d.event ) {
				ps = d.info;
			} else if ( 'infoDelivery' === d.event && d.info && 'number' === typeof d.info.playerState ) {
				ps = d.info.playerState;
			}
			if ( null !== ps ) {
				if ( 1 === ps ) {
					state( true );
				} else if ( 2 === ps || 0 === ps ) {
					state( false );
				}
				return;
			}
			if ( 'play' === d.event ) {
				state( true );
			} else if ( 'pause' === d.event || 'ended' === d.event ) {
				state( false );
			}
		} );

		closeBtn.addEventListener( 'click', function () {
			dismissed = true;
			pause();
			update();
		} );

		if ( 'IntersectionObserver' in window ) {
			new IntersectionObserver( function ( entries ) {
				var en = entries[ 0 ];
				away = ! en.isIntersecting && en.boundingClientRect.top < 0;
				update();
			} ).observe( root );
		}
		window.addEventListener( 'resize', update );
	} );
} )();
