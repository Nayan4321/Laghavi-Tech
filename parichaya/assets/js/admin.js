/* Parichaya – admin: live preview, delete confirmation, copy. */
( function () {
	'use strict';
	var d = ( window.parichayaAdmin || {} ).defaults || {};
	var preview = document.getElementById( 'parichaya-preview' );
	var keys = { title: 'title', message: 'message', allow: 'allow_label', deny: 'deny_label' };
	if ( preview ) {
		document.querySelectorAll( '[data-preview]' ).forEach( function ( input ) {
			var update = function () {
				var k = input.getAttribute( 'data-preview' );
				var v = input.value;
				if ( keys[ k ] ) {
					var target = preview.querySelector( '[data-show="' + k + '"]' );
					if ( target ) {
						target.textContent = v.trim() ? v : d[ keys[ k ] ] || '';
					}
				} else if ( 'accent' === k ) {
					preview.style.setProperty( '--parichaya-accent', v );
				} else if ( 'bg' === k ) {
					preview.style.setProperty( '--parichaya-bg', v );
				} else if ( 'text' === k ) {
					preview.style.setProperty( '--parichaya-text', v );
				} else if ( 'radius' === k ) {
					preview.style.setProperty( '--parichaya-radius', ( parseInt( v, 10 ) || 0 ) + 'px' );
				} else if ( 'position' === k ) {
					preview.setAttribute( 'data-position', v );
				}
			};
			input.addEventListener( 'input', update );
			input.addEventListener( 'change', update );
			if ( 'position' === input.getAttribute( 'data-preview' ) ) {
				update();
			}
		} );
	}
	var showDeny = document.querySelector( 'input[name="parichaya[show_deny]"]' );
	if ( preview && showDeny ) {
		showDeny.addEventListener( 'change', function () {
			var b = preview.querySelector( '[data-show="deny"]' );
			if ( b ) {
				b.hidden = ! showDeny.checked;
			}
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-confirm]' );
		if ( b && ! window.confirm( b.getAttribute( 'data-confirm' ) ) ) {
			e.preventDefault();
		}
		var c = e.target.closest( '.parichaya-copy' );
		if ( c && navigator.clipboard ) {
			navigator.clipboard.writeText( c.textContent.trim() ).then( function () {
				c.classList.add( 'is-copied' );
				setTimeout( function () {
					c.classList.remove( 'is-copied' );
				}, 1500 );
			} );
		}
	} );
} )();
