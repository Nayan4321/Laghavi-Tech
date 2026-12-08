/* Comment design screen: live preview of a real article. */
( function () {
	'use strict';
	var form = document.getElementById( 'lkdp-designer' );
	var frame = document.getElementById( 'lkdp-preview' );
	if ( ! form || ! frame ) {
		return;
	}
	var cfg = window.lkdpDesigner || {};
	var pick = document.getElementById( 'lkdp-preview-post' );
	var status = form.querySelector( '.lkdp-designer__status' );
	var last = null, key = '', timer = null, dirty = false;

	function values() {
		var out = {};
		new FormData( form ).forEach( function ( v, k ) {
			var m = k.match( /^d\[(\w+)\]$/ );
			if ( m ) {
				out[ m[ 1 ] ] = v;
			}
		} );
		return out;
	}
	function url() {
		var u = new URL( pick.value );
		u.searchParams.set( 'lkdp_design_preview', key || 'saved' );
		u.hash = 'comments';
		return u.toString();
	}
	function update() {
		var d = values();
		var reload = ! last;
		if ( last ) {
			( cfg.structural || [] ).forEach( function ( k ) {
				if ( d[ k ] !== last[ k ] ) {
					reload = true;
				}
			} );
		}
		last = d;
		status.textContent = '…';
		window.lekhana.api( ( window.lkdpDesigner || {} ).rest + 'design/preview', { design: d } ).then( function ( r ) {
			key = r.key;
			status.textContent = '';
			if ( reload ) {
				frame.src = url();
				return;
			}
			try {
				frame.contentWindow.postMessage( { type: 'lkdp-design', 'class': r.class, style: r.style }, window.location.origin );
			} catch ( e ) {
				frame.src = url();
			}
		} ).catch( function ( e ) {
			status.textContent = e.message;
		} );
	}
	function later() {
		dirty = true;
		clearTimeout( timer );
		timer = setTimeout( update, 250 );
	}
	form.addEventListener( 'input', function ( e ) {
		if ( 'color' === e.target.type && e.target.dataset.for ) {
			document.getElementById( e.target.dataset.for ).value = e.target.value;
		}
		later();
	} );
	form.addEventListener( 'change', later );
	form.addEventListener( 'click', function ( e ) {
		var c = e.target.closest( '[data-clear]' );
		if ( c ) {
			document.getElementById( c.dataset.clear ).value = '';
			later();
		}
	} );
	form.addEventListener( 'submit', function () {
		dirty = false;
	} );
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( dirty ) {
			e.preventDefault();
			e.returnValue = cfg.unsaved;
		}
	} );
	pick.addEventListener( 'change', function () {
		frame.src = url();
	} );
	form.querySelectorAll( '.lkdp-devices .button' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			form.querySelectorAll( '.lkdp-devices .button' ).forEach( function ( x ) {
				x.classList.toggle( 'is-active', x === b );
				x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' );
			} );
			frame.style.width = b.dataset.w;
		} );
	} );
	frame.addEventListener( 'load', function () {
		try {
			var doc = frame.contentDocument;
			var sec = doc.getElementById( 'comments' );
			if ( sec ) {
				sec.scrollIntoView();
			}
			doc.querySelectorAll( 'a' ).forEach( function ( a ) {
				a.addEventListener( 'click', function ( e ) {
					if ( ! a.closest( '.lkdp-section' ) || ! a.getAttribute( 'href' ) || '#' !== a.getAttribute( 'href' ).charAt( 0 ) ) {
						e.preventDefault();
					}
				} );
			} );
		} catch ( e ) {}
	} );
	update();
}() );
