/* Lekhana Discussion Pro – analytics charts: tooltip on hover and keyboard focus. */
( function () {
	'use strict';
	document.querySelectorAll( '[data-lkdp-chart]' ).forEach( function ( box ) {
		var tip = box.querySelector( '.lkdp-an__tip' );
		if ( ! tip ) {
			return;
		}
		function show( col ) {
			var r = col.getBoundingClientRect();
			var b = box.getBoundingClientRect();
			tip.textContent = col.getAttribute( 'data-tip' );
			tip.hidden = false;
			var x = r.left - b.left + r.width / 2;
			x = Math.max( 120, Math.min( b.width - 120, x ) );
			tip.style.left = x + 'px';
			tip.style.top = Math.max( 0, r.top - b.top + 6 ) + 'px';
		}
		function hide() {
			tip.hidden = true;
		}
		box.querySelectorAll( '.lkdp-an__col' ).forEach( function ( col ) {
			// The native <title> would double the tooltip; keep it for screen readers via data-tip instead.
			var t = col.querySelector( 'title' );
			if ( t ) {
				col.setAttribute( 'aria-label', t.textContent );
				t.remove();
			}
			col.setAttribute( 'role', 'img' );
			col.addEventListener( 'mouseenter', function () {
				show( col );
			} );
			col.addEventListener( 'focus', function () {
				show( col );
			} );
			col.addEventListener( 'mouseleave', hide );
			col.addEventListener( 'blur', hide );
		} );
	} );
}() );
