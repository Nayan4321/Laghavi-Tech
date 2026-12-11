/* Laghavi Addons – Video Box: the player is only loaded after a click (privacy). */
( function () {
	'use strict';

	/** Build the player element. */
	function player( o ) {
		var el;
		if ( 'hosted' === o.type ) {
			el = document.createElement( 'video' );
			el.src = o.src;
			el.controls = true;
			el.autoplay = true;
			el.playsInline = true;
			el.setAttribute( 'playsinline', '' );
		} else {
			el = document.createElement( 'iframe' );
			el.src = o.src;
			el.title = o.title || 'Video';
			el.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
			el.setAttribute( 'allowfullscreen', '' );
		}
		return el;
	}

	var lb = null;
	function lightbox( o, back ) {
		if ( ! lb ) {
			lb = document.createElement( 'div' );
			lb.className = 'lgae-video-lb';
			lb.hidden = true;
			lb.setAttribute( 'role', 'dialog' );
			lb.setAttribute( 'aria-modal', 'true' );
			lb.innerHTML = '<div class="lgae-video-lb__box"></div><button type="button" class="lgae-video-lb__close"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></button>';
			document.body.appendChild( lb );
			lb.querySelector( '.lgae-video-lb__close' ).addEventListener( 'click', close );
			lb.addEventListener( 'click', function ( e ) {
				if ( e.target === lb ) {
					close();
				}
			} );
			lb.addEventListener( 'keydown', function ( e ) {
				if ( 'Escape' === e.key ) {
					close();
				} else if ( 'Tab' === e.key ) {
					// Only the close button can take focus outside the player.
					var btn = lb.querySelector( '.lgae-video-lb__close' );
					var frame = lb.querySelector( 'iframe, video' );
					if ( document.activeElement === btn && frame ) {
						e.preventDefault();
						frame.focus();
					} else if ( document.activeElement !== btn ) {
						e.preventDefault();
						btn.focus();
					}
				}
			} );
		}
		var box = lb.querySelector( '.lgae-video-lb__box' );
		var parts = String( o.ratio || '16 / 9' ).split( '/' );
		var r = parseFloat( parts[ 0 ] ) / parseFloat( parts[ 1 ] ) || 16 / 9;
		box.style.setProperty( '--lgae-ratio', o.ratio || '16 / 9' );
		box.style.setProperty( '--lgae-r', String( r ) );
		box.textContent = '';
		box.appendChild( player( o ) );
		lb.setAttribute( 'aria-label', o.title || 'Video' );
		lb.querySelector( '.lgae-video-lb__close' ).setAttribute( 'aria-label', o.close || 'Close' );
		lb.style.background = o.bg || '';
		lb.back = back;
		lb.hidden = false;
		document.documentElement.classList.add( 'lgae-no-scroll' );
		lb.querySelector( '.lgae-video-lb__close' ).focus();
	}
	function close() {
		if ( ! lb || lb.hidden ) {
			return;
		}
		lb.querySelector( '.lgae-video-lb__box' ).textContent = '';
		lb.hidden = true;
		document.documentElement.classList.remove( 'lgae-no-scroll' );
		if ( lb.back ) {
			lb.back.focus();
		}
	}

	LGAE.ready( 'video-box', function ( el ) {
		var root = el.querySelector( '.lgae-video-box' );
		var cover = root && root.querySelector( '.lgae-video-box__cover' );
		if ( ! cover ) {
			return;
		}
		var o = LGAE.data( root, 'lgae', {} );
		cover.addEventListener( 'click', function () {
			if ( ! o.src ) {
				return;
			}
			if ( 'lightbox' === o.open ) {
				o.bg = window.getComputedStyle( root ).getPropertyValue( '--lgae-lb-bg' ).trim();
				lightbox( o, cover );
				return;
			}
			var frame = document.createElement( 'div' );
			frame.className = 'lgae-video-box__frame';
			var p = player( o );
			frame.appendChild( p );
			root.appendChild( frame );
			root.classList.add( 'is-playing' );
			p.focus();
		} );
	} );
} )();
