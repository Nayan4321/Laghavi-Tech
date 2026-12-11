/* Laghavi Addons Pro – Custom Cursor. No libraries. */
( function () {
	'use strict';
	var LGAE = window.LGAE || {};
	var ext = LGAE.ext;
	if ( ! window.matchMedia || window.matchMedia( '(hover: none), (pointer: coarse)' ).matches || ! window.matchMedia( '(pointer: fine)' ).matches ) {
		return; // Touch screens keep their normal behaviour.
	}
	var site = window.LGAEP_CURSOR || null;
	var calm = !! ( LGAE.calm && LGAE.calm() );
	var looks = typeof WeakMap === 'function' ? new WeakMap() : null;
	var root = document.documentElement;
	var box;
	var parts = {};
	var pos = { x: -100, y: -100 };
	var ring = { x: -100, y: -100 };
	var frame = 0;
	var current = null;

	function build() {
		if ( box ) {
			return;
		}
		box = document.createElement( 'div' );
		box.className = 'lgaep-cursor';
		box.setAttribute( 'aria-hidden', 'true' );
		[ 'dot', 'ring', 'label' ].forEach( function ( k ) {
			parts[ k ] = document.createElement( 'span' );
			parts[ k ].className = 'lgaep-cursor__' + k;
			box.appendChild( parts[ k ] );
		} );
		parts.image = document.createElement( 'img' );
		parts.image.className = 'lgaep-cursor__image';
		parts.image.alt = '';
		box.appendChild( parts.image );
		document.body.appendChild( box );
		root.classList.add( 'lgaep-cursor-ready' );
		if ( site ) {
			root.classList.add( 'lgaep-cursor-site' );
		}
	}

	function apply( look ) {
		if ( look === current ) {
			return;
		}
		current = look;
		var cls = box.className.replace( /\s?is-type-[\w-]+|\s?is-blend/g, '' );
		if ( ! look || look.type === 'native' ) {
			box.className = cls;
			box.classList.remove( 'is-visible' );
			return;
		}
		box.className = cls + ' is-type-' + look.type + ( look.blend ? ' is-blend' : '' );
		box.style.setProperty( '--lgaep-cursor-c', look.color || '#7c3aed' );
		box.style.setProperty( '--lgaep-cursor-s', ( look.size || 36 ) + 'px' );
		box.style.setProperty( '--lgaep-cursor-base', ( look.size || 36 ) + 'px' );
		parts.label.textContent = look.text || '';
		if ( look.type === 'image' && look.image ) {
			parts.image.src = look.image;
		}
	}

	function lookFor( target ) {
		var el = target;
		while ( el && el !== document.body && el.nodeType === 1 ) {
			if ( looks && looks.has( el ) ) {
				return looks.get( el );
			}
			el = el.parentNode;
		}
		return site;
	}

	function place() {
		frame = 0;
		var k = calm ? 1 : 0.2;
		ring.x += ( pos.x - ring.x ) * k;
		ring.y += ( pos.y - ring.y ) * k;
		var t = 'translate3d(' + pos.x + 'px,' + pos.y + 'px,0)';
		parts.dot.style.transform = t;
		parts.label.style.transform = t;
		parts.image.style.transform = t;
		parts.ring.style.transform = 'translate3d(' + ring.x.toFixed( 1 ) + 'px,' + ring.y.toFixed( 1 ) + 'px,0)';
		if ( Math.abs( pos.x - ring.x ) > 0.3 || Math.abs( pos.y - ring.y ) > 0.3 ) {
			frame = window.requestAnimationFrame( place );
		}
	}

	function move( e ) {
		build();
		pos.x = e.clientX;
		pos.y = e.clientY;
		var t = e.target;
		var field = t && t.closest && t.closest( 'input, textarea, select, [contenteditable="true"], iframe' );
		var look = field ? null : lookFor( t );
		apply( look );
		if ( look && look.type !== 'native' ) {
			box.classList.add( 'is-visible' );
			var hot = look.grow !== false && t && t.closest && t.closest( 'a, button, [role="button"], label, summary' );
			box.classList.toggle( 'is-hover', !! hot );
		} else {
			box.classList.remove( 'is-visible' );
		}
		if ( ! frame ) {
			frame = window.requestAnimationFrame( place );
		}
	}

	document.addEventListener( 'mousemove', move, { passive: true } );
	document.addEventListener( 'mouseleave', function () {
		if ( box ) {
			box.classList.remove( 'is-visible' );
		}
	} );
	if ( site ) {
		build();
	}

	if ( ext ) {
		ext.each( 'lgaep-cursor-el-native', register );
		[ 'dot', 'ring', 'dot-ring', 'image', 'text' ].forEach( function ( t ) {
			ext.each( 'lgaep-cursor-el-' + t, register );
		} );
	}
	function register( el, s ) {
		if ( ! looks || ! s.lgaep_cursor ) {
			return;
		}
		var size = parseInt( s.lgaep_cursor_size, 10 );
		looks.set( el, {
			type: s.lgaep_cursor,
			color: s.lgaep_cursor_color || ( site && site.color ) || '#7c3aed',
			size: size > 0 ? size : s.lgaep_cursor === 'text' ? 72 : ( site && site.size ) || 36,
			text: s.lgaep_cursor_text || '',
			image: s.lgaep_cursor_image && s.lgaep_cursor_image.url ? s.lgaep_cursor_image.url : '',
			grow: site ? site.grow : true,
			blend: false,
		} );
		root.classList.add( 'lgaep-cursor-ready' );
		return function () {
			looks.delete( el );
		};
	}
} )();
