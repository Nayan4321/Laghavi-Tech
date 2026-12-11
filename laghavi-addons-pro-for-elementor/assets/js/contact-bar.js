/* Laghavi Addons Pro – Contact and Alert Bar: delay, countdown, close (remembered) and page push. */
( function () {
	'use strict';
	if ( ! window.LGAE || ! window.LGAE.ready ) {
		return;
	}
	var KEY = 'lgaep_bars';
	function closedUntil( id ) {
		try {
			var all = JSON.parse( window.localStorage.getItem( KEY ) || '{}' );
			return all[ id ] || 0;
		} catch ( e ) {
			return 0;
		}
	}
	function remember( id, days ) {
		try {
			var all = JSON.parse( window.localStorage.getItem( KEY ) || '{}' );
			all[ id ] = Date.now() + days * 86400000;
			window.localStorage.setItem( KEY, JSON.stringify( all ) );
		} catch ( e ) {}
	}
	function pad( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}
	window.LGAE.ready( 'contact-bar', function ( el ) {
		var bar = el.querySelector( '.lgaep-cbar' );
		if ( ! bar ) {
			return;
		}
		var c = window.LGAE.data( bar, 'bar', {} );
		var editor = document.body.classList.contains( 'elementor-editor-active' );
		var pushed = 0;

		function unpush() {
			if ( pushed ) {
				var cur = parseFloat( document.body.style.paddingTop ) || 0;
				document.body.style.paddingTop = Math.max( 0, cur - pushed ) + 'px';
				pushed = 0;
			}
		}
		function push() {
			if ( editor || ! bar.classList.contains( 'lgaep-cbar--push' ) || bar.hidden ) {
				return;
			}
			var h = bar.offsetHeight;
			var base = parseFloat( window.getComputedStyle( document.body ).paddingTop ) || 0;
			document.body.style.paddingTop = ( base - pushed + h ) + 'px';
			pushed = h;
		}
		var gone = false;
		function hide() {
			gone = true;
			bar.hidden = true;
			unpush();
		}

		if ( ! editor && c.remember >= 0 && closedUntil( c.id ) > Date.now() ) {
			bar.hidden = true;
			return;
		}

		var close = bar.querySelector( '.lgaep-cbar__close' );
		if ( close ) {
			close.addEventListener( 'click', function () {
				hide();
				if ( c.remember > 0 && ! editor ) {
					remember( c.id, c.remember );
				}
			} );
		}

		// Countdown.
		var timer = bar.querySelector( '.lgaep-cbar__timer' );
		if ( timer && c.end ) {
			var parts = {};
			timer.querySelectorAll( '[data-u]' ).forEach( function ( b ) {
				parts[ b.getAttribute( 'data-u' ) ] = b;
			} );
			var tick = function () {
				var left = Math.max( 0, Math.floor( ( c.end - Date.now() ) / 1000 ) );
				parts.d.textContent = pad( Math.floor( left / 86400 ) );
				parts.h.textContent = pad( Math.floor( ( left % 86400 ) / 3600 ) );
				parts.m.textContent = pad( Math.floor( ( left % 3600 ) / 60 ) );
				parts.s.textContent = pad( left % 60 );
				if ( left <= 0 ) {
					clearInterval( iv );
					if ( 'hide' === c.expired && ! editor ) {
						hide();
					} else {
						timer.hidden = true;
						var ended = bar.querySelector( '.lgaep-cbar__ended' );
						if ( ended ) {
							ended.hidden = false;
						}
					}
				}
			};
			var iv = setInterval( tick, 1000 );
			tick();
		}

		if ( editor ) {
			return;
		}
		var show = function () {
			if ( gone ) {
				return;
			}
			bar.hidden = false;
			push();
			window.addEventListener( 'resize', push );
		};
		if ( c.delay > 0 ) {
			setTimeout( show, c.delay * 1000 );
		} else {
			show();
		}
	} );
} )();
