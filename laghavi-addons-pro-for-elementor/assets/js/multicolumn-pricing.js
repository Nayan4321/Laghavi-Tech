/* Pricing Comparison Table: monthly / yearly prices, plan buttons on small widths and a header that shrinks when it sticks. */
LGAE.ready( 'multicolumn-pricing', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgaep-mcp' );
	if ( ! root ) {
		return;
	}
	var opts = LGAE.data( root, 'lgaep', {} );
	var table = root.querySelector( '.lgaep-mcp__table' );
	var head = table ? table.querySelector( 'thead' ) : null;

	/* Monthly / yearly */
	var bills = Array.prototype.slice.call( root.querySelectorAll( '.lgaep-mcp__bill' ) );
	bills.forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			var y = 'y' === b.getAttribute( 'data-bill' );
			bills.forEach( function ( o ) {
				o.setAttribute( 'aria-pressed', o === b ? 'true' : 'false' );
			} );
			root.querySelectorAll( '.lgaep-mcp__num' ).forEach( function ( n ) {
				n.textContent = n.getAttribute( y ? 'data-y' : 'data-m' );
			} );
		} );
	} );

	/* Plan buttons (small widths) */
	var picks = Array.prototype.slice.call( root.querySelectorAll( '.lgaep-mcp__pick' ) );
	picks.forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			root.setAttribute( 'data-active', b.getAttribute( 'data-col' ) );
			picks.forEach( function ( o ) {
				o.setAttribute( 'aria-pressed', o === b ? 'true' : 'false' );
			} );
		} );
	} );

	/* Compact layout follows the widget's own width */
	var bp = opts.bp || 700;
	function measure() {
		root.classList.toggle( 'is-compact', root.clientWidth < bp );
	}
	measure();
	if ( 'ResizeObserver' in window ) {
		new ResizeObserver( measure ).observe( root );
	} else {
		window.addEventListener( 'resize', measure );
	}

	/* Sticky header: add the admin bar height, shrink while stuck */
	if ( opts.sticky && head ) {
		var bar = document.getElementById( 'wpadminbar' );
		var top = ( opts.offset || 0 ) + ( bar && 'fixed' === window.getComputedStyle( bar ).position ? bar.offsetHeight : 0 );
		root.style.setProperty( '--lgaep-mcp-top', top + 'px' );
		var ticking = false;
		var check = function () {
			ticking = false;
			var r = table.getBoundingClientRect();
			var off = root.classList.contains( 'lgaep-mcp--scroll' ) && root.classList.contains( 'is-compact' );
			var stuck = ! off && r.top < top - 1 && r.bottom > top + head.offsetHeight + 40;
			root.classList.toggle( 'is-stuck', stuck );
		};
		window.addEventListener( 'scroll', function () {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( check );
			}
		}, { passive: true } );
		check();
	}
} );
