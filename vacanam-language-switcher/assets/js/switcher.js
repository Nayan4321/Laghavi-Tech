/* Vacanam Language Switcher – dropdowns close on outside click / Escape, open on hover if set, stay on screen; long lists can be searched; select boxes go to the chosen language. */
( function () {
	'use strict';
	function dropdowns() {
		return document.querySelectorAll( '.vacanam-dropdown' );
	}
	document.addEventListener( 'click', function ( e ) {
		Array.prototype.forEach.call( dropdowns(), function ( d ) {
			if ( d.open && ! d.contains( e.target ) ) {
				d.open = false;
			}
		} );
	} );
	// Keep an open dropdown on screen: shift it sideways, or open it upward when there is no room below.
	function place( d ) {
		var box = d.querySelector( ':scope > .vacanam-panel' ) || d.querySelector( ':scope > .vacanam-list' );
		if ( ! box || ! d.open ) {
			return;
		}
		box.style.transform = '';
		if ( 'fixed' === window.getComputedStyle( box ).position ) {
			return;
		}
		var floating = d.closest( '.vacanam-floating' );
		if ( ! floating ) {
			d.classList.remove( 'vacanam-open-up' );
		}
		var r = box.getBoundingClientRect(),
			vw = document.documentElement.clientWidth,
			vh = window.innerHeight,
			gap = 8,
			dx = 0;
		if ( ! floating && r.bottom > vh - gap ) {
			var top = d.getBoundingClientRect().top;
			if ( top - gap > vh - r.top ) {
				d.classList.add( 'vacanam-open-up' );
				r = box.getBoundingClientRect();
			}
		}
		if ( r.right > vw - gap ) {
			dx = vw - gap - r.right;
		}
		if ( r.left + dx < gap ) {
			dx = gap - r.left;
		}
		if ( dx ) {
			box.style.transform = 'translateX(' + Math.round( dx ) + 'px)';
		}
	}
	function filter( input ) {
		var panel = input.closest( '.vacanam-panel' ),
			words = input.value.toLowerCase().trim().split( /\s+/ ).filter( Boolean ),
			shown = 0;
		Array.prototype.forEach.call( panel.querySelectorAll( '.vacanam-item' ), function ( li ) {
			var text = li.getAttribute( 'data-search' ) || li.textContent.toLowerCase(),
				hit = words.every( function ( w ) {
					return -1 !== text.indexOf( w );
				} );
			li.hidden = ! hit;
			shown += hit ? 1 : 0;
		} );
		var none = panel.querySelector( '.vacanam-none' );
		if ( none ) {
			none.hidden = shown > 0;
		}
	}
	document.addEventListener( 'toggle', function ( e ) {
		var d = e.target;
		if ( ! d.classList || ! d.classList.contains( 'vacanam-dropdown' ) ) {
			return;
		}
		if ( d.open ) {
			place( d );
			var search = d.querySelector( '.vacanam-search' );
			if ( search && window.matchMedia( '(hover: hover) and (pointer: fine)' ).matches && 'hover' !== d.getAttribute( 'data-open-on' ) ) {
				search.focus( { preventScroll: true } );
			}
		} else {
			var input = d.querySelector( '.vacanam-search' );
			if ( input && input.value ) {
				input.value = '';
				filter( input );
			}
		}
	}, true );
	document.addEventListener( 'input', function ( e ) {
		if ( e.target && e.target.classList && e.target.classList.contains( 'vacanam-search' ) ) {
			filter( e.target );
		}
	} );
	window.addEventListener( 'resize', function () {
		Array.prototype.forEach.call( dropdowns(), place );
	} );
	document.addEventListener( 'keydown', function ( e ) {
		var t = e.target;
		if ( t && t.classList && t.classList.contains( 'vacanam-search' ) ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault();
				var first = t.closest( '.vacanam-panel' ).querySelector( '.vacanam-item:not([hidden]) .vacanam-link' );
				if ( first ) {
					window.location.href = first.href;
				}
				return;
			}
			if ( 'ArrowDown' === e.key ) {
				e.preventDefault();
				var link = t.closest( '.vacanam-panel' ).querySelector( '.vacanam-item:not([hidden]) .vacanam-link' );
				if ( link ) {
					link.focus();
				}
				return;
			}
			if ( 'Escape' === e.key && t.value ) {
				t.value = '';
				filter( t );
				return;
			}
		}
		if ( 'Escape' === e.key ) {
			Array.prototype.forEach.call( dropdowns(), function ( d ) {
				if ( d.open ) {
					d.open = false;
					d.querySelector( 'summary' ).focus();
				}
			} );
		}
	} );
	function setup() {
		Array.prototype.forEach.call( dropdowns(), function ( d ) {
			if ( 'hover' !== d.getAttribute( 'data-open-on' ) || d.vacanamReady || ! window.matchMedia( '(hover: hover)' ).matches ) {
				return;
			}
			d.vacanamReady = true;
			var timer;
			d.addEventListener( 'mouseenter', function () {
				clearTimeout( timer );
				d.open = true;
			} );
			d.addEventListener( 'mouseleave', function () {
				timer = setTimeout( function () {
					d.open = false;
				}, 250 );
			} );
		} );
	}
	document.addEventListener( 'change', function ( e ) {
		if ( e.target && e.target.classList && e.target.classList.contains( 'vacanam-select' ) && e.target.value ) {
			window.location.href = e.target.value;
		}
	} );
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', setup );
	} else {
		setup();
	}
	// Elementor editor and other builders add switchers later.
	window.addEventListener( 'load', setup );
}() );
