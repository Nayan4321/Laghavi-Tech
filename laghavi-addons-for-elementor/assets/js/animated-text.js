/* Laghavi Addons – Animated Text: types or swaps the changing words. */
( function () {
	'use strict';
	LGAE.ready( 'animated-text', function ( el ) {
		var root = el.querySelector( '.lgae-animated-text' );
		var box = root && root.querySelector( '.lgae-animated-text__words' );
		if ( ! box ) {
			return;
		}
		var words = Array.prototype.slice.call( box.querySelectorAll( '.lgae-animated-text__word' ) );
		var o = LGAE.data( root, 'lgae-opts', {} );
		var calm = LGAE.calm();
		var typing = 'typing' === o.effect && ! calm;
		var texts = words.map( function ( w ) {
			return w.textContent;
		} );
		var cur = 0;

		function stopped() {
			return ! root.isConnected;
		}
		function later( fn, ms ) {
			window.setTimeout( function () {
				if ( ! stopped() ) {
					fn();
				}
			}, ms );
		}
		function fit( w ) {
			if ( calm || ! box.getBoundingClientRect ) {
				return;
			}
			box.style.width = w.offsetWidth + 'px';
		}
		function last() {
			return ! o.loop && cur === words.length - 1;
		}

		/* Swap effects: old word animates out while the new one animates in. */
		function swap() {
			if ( words.length < 2 || last() ) {
				return;
			}
			var old = words[ cur ];
			cur = ( cur + 1 ) % words.length;
			var nw = words[ cur ];
			old.classList.remove( 'is-active', 'is-in' );
			nw.classList.remove( 'is-out' );
			nw.classList.add( 'is-active' );
			if ( ! calm ) {
				old.classList.add( 'is-out' );
				nw.classList.add( 'is-in' );
				later( function () {
					old.classList.remove( 'is-out' );
				}, o.speed );
			}
			fit( nw );
			later( swap, o.delay + ( calm ? 0 : o.speed ) );
		}

		/* Typing: delete the word letter by letter, then type the next one. */
		function erase() {
			var w = words[ cur ];
			var t = w.textContent;
			if ( t.length > 0 ) {
				w.textContent = t.slice( 0, -1 );
				later( erase, o.back );
				return;
			}
			w.classList.remove( 'is-active' );
			cur = ( cur + 1 ) % words.length;
			words[ cur ].textContent = '';
			words[ cur ].classList.add( 'is-active' );
			type();
		}
		function type() {
			var w = words[ cur ];
			var full = texts[ cur ];
			if ( w.textContent.length < full.length ) {
				w.textContent = full.slice( 0, w.textContent.length + 1 );
				later( type, o.type );
				return;
			}
			if ( last() || ( words.length < 2 && ! o.loop ) ) {
				return;
			}
			later( erase, o.delay );
		}

		function start() {
			if ( typing ) {
				words[ 0 ].textContent = '';
				type();
			} else {
				fit( words[ 0 ] );
				later( swap, o.delay );
			}
		}
		if ( ! words.length ) {
			return;
		}
		if ( o.view ) {
			LGAE.inView( root, start );
		} else {
			start();
		}
	} );
} )();
