/* Product Categories carousel arrows. */
LGAE.ready( 'product-categories', function ( el ) {
	'use strict';
	var list = el.querySelector( '.lgaep-product-categories--carousel .lgaep-product-categories__list' );
	if ( ! list ) {
		return;
	}
	var arrows = el.querySelectorAll( '.lgaep-product-categories__arrow' );
	function step() {
		var items = list.children;
		return items.length > 1 ? items[ 1 ].offsetLeft - items[ 0 ].offsetLeft : list.clientWidth;
	}
	function update() {
		var max = list.scrollWidth - list.clientWidth;
		var x = Math.abs( list.scrollLeft );
		arrows.forEach( function ( a ) {
			a.disabled = '-1' === a.getAttribute( 'data-dir' ) ? x <= 2 : x >= max - 2;
			a.hidden = max < 4;
		} );
	}
	arrows.forEach( function ( a ) {
		a.addEventListener( 'click', function () {
			var dir = parseInt( a.getAttribute( 'data-dir' ), 10 ) || 1;
			var rtl = 'rtl' === getComputedStyle( list ).direction ? -1 : 1;
			var view = Math.max( 1, Math.floor( ( list.clientWidth + 2 ) / Math.max( 1, step() ) ) );
			list.scrollBy( { left: dir * rtl * step() * view, behavior: LGAE.calm() ? 'auto' : 'smooth' } );
		} );
	} );
	list.addEventListener( 'scroll', update, { passive: true } );
	window.addEventListener( 'resize', update );
	update();
} );
