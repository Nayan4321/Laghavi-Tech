/**
 * Sabdah design preview (runs inside the preview iframe of the Design screen).
 * Receives unsaved design values from the admin page with postMessage.
 */
( function () {
	'use strict';

	var cfg = window.sabdahPreview || {};
	var formId = parseInt( cfg.formId, 10 ) || 0;
	var state = 'normal';
	var live = null;

	function wraps() {
		return document.querySelectorAll( '.sabdah-wrap--' + formId );
	}

	function liveStyle() {
		if ( ! live ) {
			live = document.createElement( 'style' );
			live.id = 'sabdah-design-live';
			document.head.appendChild( live );
		}
		return live;
	}

	/* Remove this form's design CSS printed by the server, so old rules do not stay. */
	function muteServerCss() {
		var start = '/* sabdah-design-' + formId + ' */';
		var end = '/* /sabdah-design-' + formId + ' */';
		document.querySelectorAll( 'style' ).forEach( function ( el ) {
			if ( el === live ) {
				return;
			}
			var t = el.textContent;
			var a = t.indexOf( start );
			var b = t.indexOf( end );
			if ( a !== -1 && b > a ) {
				el.textContent = t.slice( 0, a ) + t.slice( b + end.length );
			}
		} );
	}

	function setVars( vars ) {
		wraps().forEach( function ( w ) {
			Object.keys( vars ).forEach( function ( k ) {
				w.style.setProperty( k, vars[ k ] );
			} );
		} );
	}

	function setCss( css ) {
		muteServerCss();
		liveStyle().textContent = css;
	}

	function setBg( bg ) {
		var b = document.body;
		[ 'light', 'white', 'dark', 'gradient' ].forEach( function ( k ) {
			b.classList.remove( 'sabdah-preview--' + k );
		} );
		b.classList.add( 'sabdah-preview--' + bg );
	}

	function clearState() {
		document.querySelectorAll( '[data-sabdah-fake]' ).forEach( function ( el ) {
			el.parentNode.removeChild( el );
		} );
		document.querySelectorAll( '.sabdah-field--error[data-sabdah-fake-error]' ).forEach( function ( el ) {
			el.classList.remove( 'sabdah-field--error' );
			el.removeAttribute( 'data-sabdah-fake-error' );
		} );
		document.querySelectorAll( '[data-sabdah-hidden-by-preview]' ).forEach( function ( el ) {
			/* "1" = we hid it (show again), "0" = we showed it (hide again). */
			el.hidden = '0' === el.getAttribute( 'data-sabdah-hidden-by-preview' );
			el.removeAttribute( 'data-sabdah-hidden-by-preview' );
		} );
	}

	function make( tag, cls, text ) {
		var el = document.createElement( tag );
		el.className = cls;
		el.setAttribute( 'data-sabdah-fake', '1' );
		if ( text ) {
			el.textContent = text;
		}
		return el;
	}

	function showErrors() {
		wraps().forEach( function ( w ) {
			var form = w.querySelector( 'form' ) || w;
			var box = w.querySelector( '.sabdah-message--error' );
			if ( box && box.hidden && ! box.textContent.trim() ) {
				box.hidden = false;
				box.setAttribute( 'data-sabdah-hidden-by-preview', '0' );
				box.appendChild( make( 'p', 'sabdah-message__text', cfg.errTop ) );
			} else if ( ! box ) {
				box = make( 'div', 'sabdah-message sabdah-message--error' );
				box.appendChild( make( 'p', 'sabdah-message__text', cfg.errTop ) );
				form.insertBefore( box, form.firstChild );
			}
			var fields = w.querySelectorAll( '.sabdah-field' );
			var picked = [];
			fields.forEach( function ( f ) {
				if ( f.classList.contains( 'sabdah-field--required' ) ) {
					picked.push( f );
				}
			} );
			if ( ! picked.length ) {
				fields.forEach( function ( f ) {
					if ( picked.length < 2 && f.querySelector( 'input, textarea, select' ) ) {
						picked.push( f );
					}
				} );
			}
			picked.forEach( function ( f ) {
				if ( ! f.classList.contains( 'sabdah-field--error' ) ) {
					f.classList.add( 'sabdah-field--error' );
					f.setAttribute( 'data-sabdah-fake-error', '1' );
				}
				if ( ! f.querySelector( '.sabdah-field-error' ) ) {
					var err = make( 'div', 'sabdah-field-error', cfg.errText );
					var wrap = f.querySelector( '.sabdah-input-wrap' );
					if ( wrap && wrap.parentNode === f ) {
						wrap.parentNode.insertBefore( err, wrap.nextSibling );
					} else {
						f.appendChild( err );
					}
				}
			} );
		} );
	}

	function showSuccess() {
		wraps().forEach( function ( w ) {
			var form = w.querySelector( 'form' );
			var box = make( 'div', 'sabdah-confirmation', cfg.okText );
			if ( form ) {
				form.hidden = true;
				form.setAttribute( 'data-sabdah-hidden-by-preview', '1' );
				form.parentNode.insertBefore( box, form );
			} else {
				w.appendChild( box );
			}
		} );
	}

	function setState( s ) {
		clearState();
		state = s;
		if ( 'errors' === s ) {
			showErrors();
		} else if ( 'success' === s ) {
			showSuccess();
		}
	}

	window.addEventListener( 'message', function ( e ) {
		if ( e.source !== window.parent || ( cfg.origin && e.origin !== cfg.origin ) ) {
			return;
		}
		var d = e.data || {};
		if ( 'sabdah-design' !== d.channel ) {
			return;
		}
		if ( d.ping ) {
			ready();
			return;
		}
		if ( d.vars ) {
			setVars( d.vars );
		}
		if ( 'string' === typeof d.css ) {
			setCss( d.css );
		}
		if ( d.bg ) {
			setBg( d.bg );
		}
		if ( d.state && d.state !== state ) {
			setState( d.state );
		}
	} );

	/* No real submits or page changes from inside the design preview. */
	document.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		e.stopImmediatePropagation();
	}, true );
	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest ? e.target.closest( 'a[href]' ) : null;
		if ( a ) {
			e.preventDefault();
		}
	}, true );

	function ready() {
		if ( window.parent && window.parent !== window ) {
			window.parent.postMessage( { channel: 'sabdah-design', ready: true }, cfg.origin || '*' );
		}
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', ready );
	} else {
		ready();
	}
} )();
