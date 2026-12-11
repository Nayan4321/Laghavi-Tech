/* Laghavi Addons Pro – Form and Mailchimp Subscribe: checks, steps and sending without a page reload. No libraries. */
( function () {
	'use strict';
	var LGAEP = ( window.LGAEP = window.LGAEP || {} );

	function data( el, name, fallback ) {
		try {
			var v = el.getAttribute( 'data-' + name );
			return v ? JSON.parse( v ) : fallback;
		} catch ( e ) {
			return fallback;
		}
	}

	function emit( target, name, detail ) {
		var ev;
		try {
			ev = new CustomEvent( name, { bubbles: true, cancelable: false, detail: detail } );
		} catch ( e ) {
			ev = document.createEvent( 'CustomEvent' );
			ev.initCustomEvent( name, true, false, detail );
		}
		target.dispatchEvent( ev );
	}

	var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
	var TEL = /^[0-9+()\-.\s]{5,30}$/;

	function setup( form ) {
		if ( form.lgaepReady ) {
			return;
		}
		form.lgaepReady = true;
		var cfg = data( form, 'lgaep-form', {} );
		var msgs = cfg.msgs || {};
		var steps = Array.prototype.slice.call( form.querySelectorAll( '.lgaep-form__step' ) );
		var dots = Array.prototype.slice.call( form.querySelectorAll( '.lgaep-form__dot' ) );
		var bar = form.querySelector( '.lgaep-form__bar' );
		var fill = form.querySelector( '.lgaep-form__bar-fill' );
		var barText = form.querySelector( '.lgaep-form__bar-text' );
		var prev = form.querySelector( '.lgaep-form__prev' );
		var next = form.querySelector( '.lgaep-form__next' );
		var submit = form.querySelector( '.lgaep-form__submit' );
		var box = form.querySelector( '.lgaep-form__msg' );
		var current = 0;
		var busy = false;

		function fieldsIn( scope ) {
			return Array.prototype.slice.call( scope.querySelectorAll( '.lgaep-form__field' ) );
		}

		function showError( fw, text ) {
			var err = fw.querySelector( '.lgaep-form__error' );
			fw.classList.toggle( 'is-invalid', !! text );
			fw.querySelectorAll( 'input, select, textarea' ).forEach( function ( i ) {
				if ( text ) {
					i.setAttribute( 'aria-invalid', 'true' );
				} else {
					i.removeAttribute( 'aria-invalid' );
				}
			} );
			if ( err ) {
				err.textContent = text || '';
				err.hidden = ! text;
			}
		}

		function check( fw ) {
			var type = fw.getAttribute( 'data-type' );
			var required = fw.classList.contains( 'is-required' );
			var inputs = fw.querySelectorAll( 'input, select, textarea' );
			var el = inputs[ 0 ];
			var err = '';
			if ( ! el || 'html' === type ) {
				return true;
			}
			if ( 'checkbox' === type || 'radio' === type ) {
				var any = Array.prototype.some.call( inputs, function ( i ) {
					return i.checked;
				} );
				if ( required && ! any ) {
					err = msgs.required;
				}
			} else if ( 'acceptance' === type ) {
				if ( required && ! el.checked ) {
					err = msgs.required;
				}
			} else if ( 'upload' === type ) {
				var files = el.files || [];
				var max = parseInt( el.getAttribute( 'data-max' ), 10 ) || 0;
				var count = parseInt( el.getAttribute( 'data-count' ), 10 ) || 1;
				var types = ( el.getAttribute( 'data-types' ) || '' ).split( ',' ).filter( Boolean );
				if ( required && ! files.length ) {
					err = msgs.required;
				} else if ( files.length > count ) {
					err = msgs.fileMany;
				} else {
					Array.prototype.forEach.call( files, function ( f ) {
						var ext = ( f.name.split( '.' ).pop() || '' ).toLowerCase();
						if ( ! err && types.length && types.indexOf( ext ) < 0 ) {
							err = msgs.fileType;
						} else if ( ! err && max && f.size > max ) {
							err = msgs.fileSize;
						}
					} );
				}
			} else {
				var v = 'SELECT' === el.tagName && el.multiple ? ( el.selectedOptions ? el.selectedOptions.length : 0 ) : String( el.value || '' ).trim();
				if ( el.validity && el.validity.badInput ) {
					err = msgs.invalid;
				} else if ( ! v ) {
					err = required ? msgs.required : '';
				} else if ( 'email' === type && ! EMAIL.test( v ) ) {
					err = msgs.email;
				} else if ( 'url' === type && ! /^https?:\/\/[^\s.]+\.[^\s]+$/i.test( v ) ) {
					err = msgs.url;
				} else if ( 'tel' === type && ( ! TEL.test( v ) || ( v.match( /[0-9]/g ) || [] ).length < 3 ) ) {
					err = msgs.tel;
				} else if ( 'number' === type && ( isNaN( parseFloat( v ) ) || ( el.min !== '' && parseFloat( v ) < parseFloat( el.min ) ) || ( el.max !== '' && parseFloat( v ) > parseFloat( el.max ) ) ) ) {
					err = msgs.number;
				} else if ( 'date' === type && ( ( el.min && v < el.min ) || ( el.max && v > el.max ) ) ) {
					err = msgs.invalid;
				}
			}
			showError( fw, err );
			return ! err;
		}

		function checkAll( scope ) {
			var first = null;
			fieldsIn( scope ).forEach( function ( fw ) {
				if ( ! check( fw ) && ! first ) {
					first = fw;
				}
			} );
			if ( first ) {
				var f = first.querySelector( 'input, select, textarea' );
				if ( f ) {
					f.focus();
				}
			}
			return ! first;
		}

		function say( text, isError ) {
			if ( ! box ) {
				return;
			}
			box.textContent = text || '';
			box.classList.toggle( 'is-error', !! isError );
			box.hidden = ! text;
		}

		function go( i, focus ) {
			if ( ! steps.length ) {
				return;
			}
			i = Math.max( 0, Math.min( steps.length - 1, i ) );
			steps.forEach( function ( st, n ) {
				st.hidden = n !== i;
				st.classList.toggle( 'is-entering', n === i && focus && ! ( window.LGAE && window.LGAE.calm && window.LGAE.calm() ) );
			} );
			current = i;
			var st = steps[ i ];
			var last = i === steps.length - 1;
			if ( prev ) {
				prev.hidden = 0 === i;
				prev.textContent = st.getAttribute( 'data-prev' ) || prev.textContent;
			}
			if ( next ) {
				next.hidden = last;
				next.textContent = st.getAttribute( 'data-next' ) || next.textContent;
			}
			if ( submit ) {
				submit.hidden = ! last;
			}
			dots.forEach( function ( d, n ) {
				d.classList.toggle( 'is-current', n === i );
				d.classList.toggle( 'is-done', n < i );
				if ( n === i ) {
					d.setAttribute( 'aria-current', 'step' );
				} else {
					d.removeAttribute( 'aria-current' );
				}
			} );
			if ( bar && fill ) {
				var pct = Math.round( ( ( i + 1 ) / steps.length ) * 100 );
				fill.style.width = pct + '%';
				bar.setAttribute( 'aria-valuenow', String( i + 1 ) );
				var tpl = barText ? barText.getAttribute( 'data-template' ) || '' : '';
				var txt = tpl.replace( '%1$s', String( i + 1 ) ).replace( '%2$s', String( steps.length ) );
				bar.setAttribute( 'aria-valuetext', txt );
				if ( barText ) {
					barText.textContent = txt;
				}
			}
			if ( focus ) {
				var top = form.getBoundingClientRect().top;
				if ( top < 0 ) {
					form.scrollIntoView( { behavior: window.LGAE && window.LGAE.calm && window.LGAE.calm() ? 'auto' : 'smooth', block: 'start' } );
				}
				var first = st.querySelector( 'input:not([type=hidden]):not([tabindex="-1"]), select, textarea' );
				if ( first ) {
					first.focus( { preventScroll: true } );
				}
			}
		}

		function reset() {
			form.reset();
			fieldsIn( form ).forEach( function ( fw ) {
				showError( fw, '' );
			} );
			go( 0, false );
			if ( window.turnstile && form.querySelector( '.cf-turnstile' ) ) {
				try {
					window.turnstile.reset( form.querySelector( '.cf-turnstile' ) );
				} catch ( e ) {}
			}
		}

		function token() {
			var c = cfg.captcha || {};
			return new Promise( function ( resolve ) {
				if ( 'recaptcha' === c.type && window.grecaptcha && window.grecaptcha.ready ) {
					window.grecaptcha.ready( function () {
						window.grecaptcha.execute( c.key, { action: 'lgaep_form' } ).then( resolve, function () {
							resolve( '' );
						} );
					} );
				} else {
					resolve( '' );
				}
			} );
		}

		function done( json ) {
			say( json.message || msgs.success, false );
			if ( box ) {
				box.focus( { preventScroll: true } );
			}
			var detail = {
				form: cfg.form,
				post: cfg.post,
				element: form,
				popup: json.popup || null,
				redirect: json.redirect || '',
			};
			reset();
			emit( form, 'lgaep:form-sent', detail );
			if ( json.popup ) {
				window.setTimeout( function () {
					// Works with the Pro popup builder (LGAEP.popup); other popup tools can listen to lgaep:popup-request.
					var api = LGAEP.popup;
					var host = form.closest( '.lgaep-popup' );
					var hostId = host && host.id ? parseInt( host.id.replace( 'lgaep-popup-', '' ), 10 ) || 0 : 0;
					var id = 'open' === json.popup.action ? json.popup.id || 0 : hostId;
					emit( form, 'lgaep:popup-request', { action: json.popup.action, id: id, element: form } );
					if ( api && id ) {
						api[ 'open' === json.popup.action ? 'open' : 'close' ]( id );
					}
				}, json.popup.delay || 0 );
			}
			if ( json.redirect ) {
				window.setTimeout( function () {
					window.location.href = json.redirect;
				}, 1200 );
			}
		}

		function failed( json ) {
			var errors = json && json.errors ? json.errors : null;
			var firstStep = -1;
			if ( errors ) {
				Object.keys( errors ).forEach( function ( id ) {
					var fw = form.querySelector( '.lgaep-form__field[data-field="' + id.replace( /"/g, '' ) + '"]' );
					if ( fw ) {
						showError( fw, errors[ id ] );
						var st = fw.closest( '.lgaep-form__step' );
						var n = st ? steps.indexOf( st ) : -1;
						if ( n > -1 && ( firstStep < 0 || n < firstStep ) ) {
							firstStep = n;
						}
					}
				} );
				if ( firstStep > -1 && firstStep !== current ) {
					go( firstStep, true );
				}
			}
			say( ( json && json.message ) || msgs.error, true );
		}

		function send() {
			if ( busy ) {
				return;
			}
			if ( document.body && document.body.classList.contains( 'elementor-editor-active' ) ) {
				say( msgs.error, true );
				return;
			}
			busy = true;
			form.classList.add( 'is-busy' );
			form.setAttribute( 'aria-busy', 'true' );
			say( '', false );
			token().then( function ( t ) {
				var fd = new FormData( form );
				fd.append( 'lgaep_post', String( cfg.post || 0 ) );
				fd.append( 'lgaep_form', String( cfg.form || '' ) );
				fd.append( 'lgaep_page', window.location.href.split( '#' )[ 0 ] );
				if ( t ) {
					fd.append( 'lgaep_captcha', t );
				}
				return fetch( cfg.url, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'X-WP-Nonce': cfg.nonce || '' },
					body: fd,
				} ).then( function ( r ) {
					return r.json().then(
						function ( j ) {
							return { ok: r.ok, json: j || {} };
						},
						function () {
							return { ok: false, json: {} };
						}
					);
				} );
			} ).then( function ( res ) {
				if ( res.ok && res.json.success ) {
					done( res.json );
				} else {
					failed( res.json );
				}
			}, function () {
				failed( null );
			} ).then( function () {
				busy = false;
				form.classList.remove( 'is-busy' );
				form.removeAttribute( 'aria-busy' );
			} );
		}

		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			// Check every step; jump to the first step with a problem.
			if ( steps.length ) {
				for ( var i = 0; i < steps.length; i++ ) {
					if ( ! fieldsIn( steps[ i ] ).every( check ) ) {
						go( i, true );
						checkAll( steps[ i ] );
						say( msgs.fix, true );
						return;
					}
				}
			} else if ( ! checkAll( form ) ) {
				say( msgs.fix, true );
				return;
			}
			send();
		} );

		if ( next ) {
			next.addEventListener( 'click', function () {
				if ( checkAll( steps[ current ] ) ) {
					say( '', false );
					go( current + 1, true );
				}
			} );
		}
		if ( prev ) {
			prev.addEventListener( 'click', function () {
				say( '', false );
				go( current - 1, true );
			} );
		}
		// Enter in a single-line field moves to the next step instead of sending.
		form.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key && steps.length && next && ! next.hidden && e.target && 'INPUT' === e.target.tagName ) {
				e.preventDefault();
				next.click();
			}
		} );
		// Re-check a field once it has been marked, as the visitor fixes it.
		form.addEventListener( 'input', function ( e ) {
			var fw = e.target && e.target.closest ? e.target.closest( '.lgaep-form__field' ) : null;
			if ( fw && fw.classList.contains( 'is-invalid' ) ) {
				check( fw );
			}
		} );
		form.addEventListener( 'change', function ( e ) {
			var fw = e.target && e.target.closest ? e.target.closest( '.lgaep-form__field' ) : null;
			if ( fw && ( fw.classList.contains( 'is-invalid' ) || 'upload' === fw.getAttribute( 'data-type' ) ) ) {
				check( fw );
			}
		} );
		form.addEventListener( 'focusout', function ( e ) {
			var fw = e.target && e.target.closest ? e.target.closest( '.lgaep-form__field' ) : null;
			if ( fw && e.target.value && ! fw.contains( e.relatedTarget ) ) {
				check( fw );
			}
		} );
		go( 0, false );
	}

	function init( wrap ) {
		wrap.querySelectorAll( 'form.lgaep-form' ).forEach( setup );
	}

	LGAEP.form = { init: init };
	if ( window.LGAE && window.LGAE.ready ) {
		window.LGAE.ready( 'form', init );
		window.LGAE.ready( 'mailchimp', init );
	}
} )();
