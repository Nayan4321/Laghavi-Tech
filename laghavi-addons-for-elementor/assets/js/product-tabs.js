/* Laghavi Addons – Product Tabs: accessible tabs with arrow keys, and opening "Reviews" from #reviews links. */
LGAE.ready( 'product-tabs', function ( el ) {
	'use strict';
	var tabs = Array.prototype.slice.call( el.querySelectorAll( '.lgae-product-tabs__tab' ) );
	if ( ! tabs.length ) {
		return;
	}
	function select( tab, focus ) {
		tabs.forEach( function ( t ) {
			var on = t === tab;
			t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			t.tabIndex = on ? 0 : -1;
			var panel = document.getElementById( t.getAttribute( 'aria-controls' ) );
			if ( panel ) {
				panel.hidden = ! on;
			}
		} );
		if ( focus ) {
			tab.focus();
		}
	}
	tabs.forEach( function ( t, i ) {
		t.addEventListener( 'click', function () {
			select( t );
		} );
		t.addEventListener( 'keydown', function ( e ) {
			var n = null;
			if ( 'ArrowRight' === e.key || 'ArrowDown' === e.key ) {
				n = tabs[ ( i + 1 ) % tabs.length ];
			} else if ( 'ArrowLeft' === e.key || 'ArrowUp' === e.key ) {
				n = tabs[ ( i - 1 + tabs.length ) % tabs.length ];
			} else if ( 'Home' === e.key ) {
				n = tabs[ 0 ];
			} else if ( 'End' === e.key ) {
				n = tabs[ tabs.length - 1 ];
			}
			if ( n ) {
				e.preventDefault();
				select( n, true );
			}
		} );
	} );
	function openReviews() {
		var r = el.querySelector( '.lgae-product-tabs__tab[data-key="reviews"]' );
		if ( r ) {
			select( r );
			var target = document.getElementById( 'reviews' ) || r;
			target.scrollIntoView( { behavior: LGAE.calm() ? 'auto' : 'smooth', block: 'start' } );
		}
	}
	if ( /^#(reviews|comment-\d+|tab-reviews)$/.test( window.location.hash ) ) {
		openReviews();
	}
	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest && e.target.closest( 'a[href$="#reviews"]' );
		if ( a && a.pathname === window.location.pathname ) {
			e.preventDefault();
			openReviews();
		}
	} );
} );
