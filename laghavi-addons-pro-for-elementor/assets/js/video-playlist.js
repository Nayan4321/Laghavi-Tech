/*
 * Laghavi Addons Pro – Video Playlist.
 * Nothing is loaded from YouTube or Vimeo until the visitor presses play: then the privacy-enhanced
 * YouTube domain (youtube-nocookie.com) or Vimeo with "do not track" is embedded.
 */
( function () {
	'use strict';
	if ( ! window.LGAE || ! window.LGAE.ready ) {
		return;
	}

	function embed( item ) {
		var type = item.getAttribute( 'data-type' );
		var id = item.getAttribute( 'data-id' );
		var title = item.getAttribute( 'data-title' ) || '';
		if ( 'hosted' === type ) {
			var v = document.createElement( 'video' );
			v.src = item.getAttribute( 'data-src' );
			v.controls = true;
			v.autoplay = true;
			v.setAttribute( 'playsinline', '' );
			v.setAttribute( 'preload', 'metadata' );
			v.className = 'lgaep-vp__media';
			if ( title ) {
				v.setAttribute( 'aria-label', title );
			}
			return v;
		}
		var src = '';
		if ( 'youtube' === type && /^[A-Za-z0-9_-]{11}$/.test( id ) ) {
			src = 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0&playsinline=1';
		} else if ( 'vimeo' === type && /^\d+$/.test( id ) ) {
			var hash = item.getAttribute( 'data-hash' ) || '';
			src = 'https://player.vimeo.com/video/' + id + '?autoplay=1&dnt=1' + ( /^[0-9a-f]+$/i.test( hash ) ? '&h=' + hash : '' );
		}
		if ( ! src ) {
			return null;
		}
		var f = document.createElement( 'iframe' );
		f.src = src;
		f.className = 'lgaep-vp__media';
		f.title = title;
		f.setAttribute( 'allow', 'autoplay; encrypted-media; picture-in-picture; fullscreen' );
		f.setAttribute( 'allowfullscreen', '' );
		f.setAttribute( 'referrerpolicy', 'strict-origin-when-cross-origin' );
		return f;
	}

	window.LGAE.ready( 'video-playlist', function ( el ) {
		var box = el.querySelector( '.lgaep-vp' );
		if ( ! box ) {
			return;
		}
		var o = window.LGAE.data( box, 'lgaep-vp', {} );
		var stage = box.querySelector( '.lgaep-vp__stage' );
		var poster = box.querySelector( '.lgaep-vp__poster' );
		var posterImg = poster ? poster.querySelector( 'img' ) : null;
		var now = box.querySelector( '.lgaep-vp__now' );
		var desc = box.querySelector( '.lgaep-vp__desc' );
		var items = Array.prototype.slice.call( box.querySelectorAll( '.lgaep-vp__item' ) );
		var current = 0;
		if ( ! stage || ! poster || ! items.length ) {
			return;
		}

		function select( i ) {
			current = i;
			var item = items[ i ];
			items.forEach( function ( b, k ) {
				if ( k === i ) {
					b.setAttribute( 'aria-current', 'true' );
				} else {
					b.removeAttribute( 'aria-current' );
				}
			} );
			var title = item.getAttribute( 'data-title' ) || '';
			if ( now ) {
				now.textContent = title;
			}
			if ( desc ) {
				var d = item.getAttribute( 'data-desc' ) || '';
				desc.textContent = d;
				desc.hidden = ! d;
			}
			poster.setAttribute( 'aria-label', String( o.play || '%s' ).replace( '%s', title ) );
			var thumb = item.getAttribute( 'data-thumb' );
			if ( posterImg && thumb ) {
				posterImg.removeAttribute( 'srcset' );
				posterImg.removeAttribute( 'sizes' );
				posterImg.src = thumb;
			}
		}

		function play( i ) {
			select( i );
			var media = embed( items[ i ] );
			Array.prototype.forEach.call( stage.querySelectorAll( '.lgaep-vp__media' ), function ( m ) {
				m.parentNode.removeChild( m );
			} );
			if ( ! media ) {
				poster.hidden = false;
				return;
			}
			poster.hidden = true;
			stage.appendChild( media );
			box.classList.add( 'is-playing' );
			if ( 'VIDEO' === media.tagName ) {
				media.addEventListener( 'ended', function () {
					if ( o.next && current < items.length - 1 ) {
						play( current + 1 );
					}
				} );
				var p = media.play && media.play();
				if ( p && p.catch ) {
					p.catch( function () {} );
				}
			}
			try {
				media.focus( { preventScroll: true } );
			} catch ( e ) {}
		}

		poster.addEventListener( 'click', function () {
			play( current );
		} );
		items.forEach( function ( b, i ) {
			b.addEventListener( 'click', function () {
				play( i );
				if ( window.matchMedia && window.matchMedia( '(max-width: 767px)' ).matches && stage.scrollIntoView ) {
					stage.scrollIntoView( { block: 'nearest', behavior: window.LGAE.calm() ? 'auto' : 'smooth' } );
				}
			} );
		} );
	} );
} )();
