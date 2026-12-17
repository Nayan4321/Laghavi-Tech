/**
 * Sabdah shared admin script: form switcher and small helpers used on every Sabdah screen
 * (confirm links, click-to-copy buttons and chips, dismissible notes).
 */
( function () {
	'use strict';
	document.addEventListener( 'change', function ( e ) {
		var s = e.target;
		if ( s && s.matches && s.matches( '[data-sabdah-switcher]' ) && s.value ) {
			window.location.href = s.value;
		}
	} );
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest ? e.target.closest( '[data-sabdah-confirm]' ) : null;
		if ( b && ! window.confirm( b.getAttribute( 'data-sabdah-confirm' ) ) ) {
			e.preventDefault();
		}
	} );

	/* Copy: [data-sabdah-copy="text"] or [data-sabdah-copy-target="element id"] ------------- */

	var live;
	function announce( text ) {
		if ( ! live ) {
			live = document.createElement( 'span' );
			live.className = 'screen-reader-text';
			live.setAttribute( 'aria-live', 'polite' );
			document.body.appendChild( live );
		}
		live.textContent = '';
		window.setTimeout( function () {
			live.textContent = text;
		}, 50 );
	}

	function selectText( el ) {
		if ( ! el || ! window.getSelection ) {
			return;
		}
		var range = document.createRange();
		range.selectNodeContents( el );
		var sel = window.getSelection();
		sel.removeAllRanges();
		sel.addRange( range );
	}

	function legacyCopy( text ) {
		var ta = document.createElement( 'textarea' );
		ta.value = text;
		ta.setAttribute( 'readonly', '' );
		ta.style.cssText = 'position:fixed;top:0;left:0;opacity:0;pointer-events:none;';
		document.body.appendChild( ta );
		ta.select();
		var ok = false;
		try {
			ok = document.execCommand( 'copy' );
		} catch ( err ) {
			ok = false;
		}
		document.body.removeChild( ta );
		return ok;
	}

	function copied( btn ) {
		var word = btn.getAttribute( 'data-sabdah-copied' ) || 'Copied';
		var label = btn.querySelector( '.sabdah-copy__label' );
		btn.classList.add( 'is-copied' );
		if ( label ) {
			if ( ! label.hasAttribute( 'data-text' ) ) {
				label.setAttribute( 'data-text', label.textContent );
			}
			label.textContent = word;
		}
		announce( word );
		window.clearTimeout( btn.__sabdahCopyTimer );
		btn.__sabdahCopyTimer = window.setTimeout( function () {
			btn.classList.remove( 'is-copied' );
			if ( label ) {
				label.textContent = label.getAttribute( 'data-text' );
			}
		}, 1800 );
	}

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest ? e.target.closest( '[data-sabdah-copy], [data-sabdah-copy-target]' ) : null;
		if ( ! btn ) {
			return;
		}
		e.preventDefault();
		var target = btn.hasAttribute( 'data-sabdah-copy-target' ) ? document.getElementById( btn.getAttribute( 'data-sabdah-copy-target' ) ) : btn.querySelector( 'code' );
		var text = btn.hasAttribute( 'data-sabdah-copy' ) ? btn.getAttribute( 'data-sabdah-copy' ) : ( target ? target.textContent : '' );
		if ( ! text ) {
			return;
		}
		var fallback = function () {
			if ( legacyCopy( text ) ) {
				copied( btn );
			} else {
				// Clipboard blocked: select the text so it can be copied with Ctrl+C.
				selectText( target );
			}
		};
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( function () {
				copied( btn );
			}, fallback );
		} else {
			fallback();
		}
	} );

	/* Dismissible notes: [data-sabdah-dismiss] closes its .sabdah-dismissible box ------------ */

	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest ? e.target.closest( '[data-sabdah-dismiss]' ) : null;
		var box = b ? b.closest( '.sabdah-dismissible' ) : null;
		if ( box ) {
			box.parentNode.removeChild( box );
		}
	} );

	// One-time flags in the address (?created=1): remove them so a reload does not show the note again.
	if ( window.history && window.history.replaceState && /[?&]created=1/.test( window.location.search ) ) {
		var url = new window.URL( window.location.href );
		url.searchParams.delete( 'created' );
		window.history.replaceState( window.history.state, '', url.href );
	}
} )();
