/* Laghavi Addons – Product Images: thumbnails, arrows, zoom on hover, lightbox and variation images. */
LGAE.ready( 'product-images', function ( el ) {
	'use strict';
	var box = el.querySelector( '.lgae-product-images' );
	if ( ! box ) {
		return;
	}
	var slides = Array.prototype.slice.call( box.querySelectorAll( '.lgae-product-images__slide' ) );
	var thumbs = Array.prototype.slice.call( box.querySelectorAll( '.lgae-product-images__thumb' ) );
	var dlg = box.querySelector( '.lgae-product-images__lightbox' );
	var t = LGAE.data( box, 'i18n', {} );
	var zoom = parseFloat( box.getAttribute( 'data-zoom' ) ) || 0;
	var current = 0;

	function go( i ) {
		if ( ! slides.length ) {
			return;
		}
		current = ( i + slides.length ) % slides.length;
		slides.forEach( function ( s, n ) {
			s.hidden = n !== current;
			s.classList.toggle( 'is-active', n === current );
		} );
		thumbs.forEach( function ( b, n ) {
			if ( n === current ) {
				b.setAttribute( 'aria-current', 'true' );
			} else {
				b.removeAttribute( 'aria-current' );
			}
		} );
		if ( dlg && dlg.open ) {
			lightboxShow();
		}
	}

	thumbs.forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			go( parseInt( b.getAttribute( 'data-index' ), 10 ) || 0 );
		} );
	} );
	var prev = box.querySelector( '.lgae-product-images__arrow--prev' );
	var next = box.querySelector( '.lgae-product-images__arrow--next' );
	if ( prev ) {
		prev.addEventListener( 'click', function () {
			go( current - 1 );
		} );
	}
	if ( next ) {
		next.addEventListener( 'click', function () {
			go( current + 1 );
		} );
	}

	/* Swipe on touch screens. */
	var startX = null;
	var stage = box.querySelector( '.lgae-product-images__stage' );
	stage.addEventListener( 'touchstart', function ( e ) {
		startX = e.touches[ 0 ].clientX;
	}, { passive: true } );
	stage.addEventListener( 'touchend', function ( e ) {
		if ( null === startX ) {
			return;
		}
		var dx = e.changedTouches[ 0 ].clientX - startX;
		startX = null;
		if ( Math.abs( dx ) > 40 ) {
			go( current + ( dx < 0 ? 1 : -1 ) );
		}
	} );

	/* Zoom on hover (mouse only). */
	if ( zoom > 1 && window.matchMedia && window.matchMedia( '(hover: hover)' ).matches ) {
		box.style.setProperty( '--lgae-pi-zoom', String( zoom ) );
		slides.forEach( function ( s ) {
			var img = s.querySelector( 'img' );
			if ( ! img ) {
				return;
			}
			s.addEventListener( 'mousemove', function ( e ) {
				var r = s.getBoundingClientRect();
				img.style.transformOrigin = ( ( e.clientX - r.left ) / r.width * 100 ) + '% ' + ( ( e.clientY - r.top ) / r.height * 100 ) + '%';
				s.classList.add( 'is-zooming' );
			} );
			s.addEventListener( 'mouseleave', function () {
				s.classList.remove( 'is-zooming' );
			} );
		} );
	}

	/* Lightbox. */
	function src( i ) {
		var img = slides[ i ] && slides[ i ].querySelector( 'img' );
		return img ? { src: img.getAttribute( 'data-full' ) || img.currentSrc || img.src, alt: img.alt } : null;
	}
	function lightboxShow() {
		var s = src( current );
		if ( ! s ) {
			return;
		}
		var img = dlg.querySelector( '.lgae-product-images__lb-img' );
		img.src = s.src;
		img.alt = s.alt;
		var c = dlg.querySelector( '.lgae-product-images__lb-count' );
		if ( c ) {
			c.textContent = ( t.count || '%1$s / %2$s' ).replace( '%1$s', current + 1 ).replace( '%2$s', slides.length );
		}
	}
	function arrow( d ) {
		return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' + d + '" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	}
	if ( dlg && 'function' === typeof dlg.showModal ) {
		var multi = slides.length > 1;
		dlg.innerHTML = '<img class="lgae-product-images__lb-img" alt="">' +
			'<button type="button" class="lgae-product-images__lb-btn lgae-product-images__lb-close"></button>' +
			( multi ? '<button type="button" class="lgae-product-images__lb-btn lgae-product-images__lb-prev"></button><button type="button" class="lgae-product-images__lb-btn lgae-product-images__lb-next"></button><p class="lgae-product-images__lb-count" aria-live="polite"></p>' : '' );
		var bClose = dlg.querySelector( '.lgae-product-images__lb-close' );
		bClose.setAttribute( 'aria-label', t.close || 'Close' );
		bClose.innerHTML = arrow( 'M6 6l12 12M18 6 6 18' );
		bClose.addEventListener( 'click', function () {
			dlg.close();
		} );
		if ( multi ) {
			var bp = dlg.querySelector( '.lgae-product-images__lb-prev' );
			var bn = dlg.querySelector( '.lgae-product-images__lb-next' );
			bp.setAttribute( 'aria-label', t.prev || 'Previous' );
			bn.setAttribute( 'aria-label', t.next || 'Next' );
			bp.innerHTML = arrow( 'M15 5l-7 7 7 7' );
			bn.innerHTML = arrow( 'M9 5l7 7-7 7' );
			bp.addEventListener( 'click', function () {
				go( current - 1 );
			} );
			bn.addEventListener( 'click', function () {
				go( current + 1 );
			} );
			dlg.addEventListener( 'keydown', function ( e ) {
				if ( 'ArrowLeft' === e.key ) {
					go( current - 1 );
				} else if ( 'ArrowRight' === e.key ) {
					go( current + 1 );
				}
			} );
		}
		dlg.addEventListener( 'click', function ( e ) {
			if ( e.target === dlg ) {
				dlg.close();
			}
		} );
		var opener = null;
		function open( e ) {
			opener = e.currentTarget;
			lightboxShow();
			dlg.showModal();
		}
		var openBtn = box.querySelector( '.lgae-product-images__open' );
		if ( openBtn ) {
			openBtn.addEventListener( 'click', open );
		}
		slides.forEach( function ( s ) {
			s.addEventListener( 'click', open );
		} );
		dlg.addEventListener( 'close', function () {
			if ( opener && opener.focus && opener !== dlg ) {
				( openBtn || opener ).focus();
			}
		} );
	}

	/* WooCommerce variation images (single product page). */
	if ( window.jQuery && slides[ 0 ] ) {
		var first = slides[ 0 ].querySelector( 'img' );
		if ( first ) {
			var orig = { src: first.src, srcset: first.getAttribute( 'srcset' ), full: first.getAttribute( 'data-full' ) };
			window.jQuery( document.body ).on( 'found_variation', '.variations_form', function ( e, v ) {
				if ( v && v.image && v.image.src ) {
					first.src = v.image.src;
					first.removeAttribute( 'srcset' );
					first.setAttribute( 'data-full', v.image.full_src || v.image.src );
					go( 0 );
				}
			} ).on( 'reset_image', '.variations_form', function () {
				first.src = orig.src;
				if ( orig.srcset ) {
					first.setAttribute( 'srcset', orig.srcset );
				}
				first.setAttribute( 'data-full', orig.full || orig.src );
			} );
		}
	}

	box.addEventListener( 'keydown', function ( e ) {
		if ( e.target.closest( '.lgae-product-images__thumbs' ) && ( 'ArrowLeft' === e.key || 'ArrowRight' === e.key || 'ArrowUp' === e.key || 'ArrowDown' === e.key ) ) {
			e.preventDefault();
			go( current + ( 'ArrowLeft' === e.key || 'ArrowUp' === e.key ? -1 : 1 ) );
			if ( thumbs[ current ] ) {
				thumbs[ current ].focus();
			}
		}
	} );
} );
