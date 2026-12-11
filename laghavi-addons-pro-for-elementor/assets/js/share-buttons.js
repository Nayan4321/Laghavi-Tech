/* Laghavi Addons Pro – Share Buttons: share windows, copy link, print and the phone's share menu. */
( function () {
	'use strict';
	if ( ! window.LGAE || ! window.LGAE.ready ) {
		return;
	}
	function copy( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}
		return new Promise( function ( resolve, reject ) {
			var t = document.createElement( 'textarea' );
			t.value = text;
			t.setAttribute( 'readonly', '' );
			t.style.position = 'fixed';
			t.style.opacity = '0';
			document.body.appendChild( t );
			t.select();
			try {
				document.execCommand( 'copy' );
				resolve();
			} catch ( e ) {
				reject( e );
			}
			document.body.removeChild( t );
		} );
	}
	function isPhone() {
		return !! ( window.matchMedia && window.matchMedia( '(pointer: coarse)' ).matches ) && window.innerWidth < 1025;
	}
	window.LGAE.ready( 'share-buttons', function ( el ) {
		var box = el.querySelector( '.lgaep-share' );
		if ( ! box ) {
			return;
		}
		var data = window.LGAE.data( box, 'share', {} );
		var status = box.querySelector( '.lgaep-share__status' );
		var native = box.querySelector( '.lgaep-share__item--native' );
		if ( native && navigator.share && isPhone() ) {
			native.hidden = false;
			box.classList.add( 'is-native' );
		}
		box.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.lgaep-share__btn' );
			if ( ! btn ) {
				return;
			}
			var net = btn.getAttribute( 'data-net' );
			if ( 'copy' === net ) {
				e.preventDefault();
				copy( data.url || window.location.href ).then( function () {
					status.textContent = data.copied || 'Copied';
					btn.classList.add( 'is-done' );
					setTimeout( function () {
						status.textContent = '';
						btn.classList.remove( 'is-done' );
					}, 2500 );
				} );
				return;
			}
			if ( 'print' === net ) {
				e.preventDefault();
				window.print();
				return;
			}
			if ( 'share' === net ) {
				e.preventDefault();
				if ( navigator.share ) {
					navigator.share( { title: data.title || document.title, url: data.url || window.location.href } ).catch( function () {} );
				}
				return;
			}
			if ( 'email' === net || 'whatsapp' === net && isPhone() ) {
				return;
			}
			// Open the share page in a small window; when blocked, the link opens in a new tab as usual.
			var w = 620;
			var h = 560;
			var left = Math.max( 0, ( window.screenX || 0 ) + ( window.outerWidth - w ) / 2 );
			var top = Math.max( 0, ( window.screenY || 0 ) + ( window.outerHeight - h ) / 2 );
			var win = window.open( btn.href, 'lgaep-share', 'width=' + w + ',height=' + h + ',left=' + left + ',top=' + top );
			if ( win ) {
				win.opener = null;
				e.preventDefault();
			}
		} );
	} );
} )();
