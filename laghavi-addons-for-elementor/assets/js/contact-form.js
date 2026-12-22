/* Contact Form: send without reloading the page. */
( function () {
	'use strict';

	function setup( form ) {
		if ( form.dataset.lgaeCfReady ) {
			return;
		}
		form.dataset.lgaeCfReady = '1';
		var msg = form.querySelector( '.lgae-cf__msg' );
		var btn = form.querySelector( '.lgae-cf__button' );

		function show( text, ok ) {
			msg.textContent = text || '';
			msg.className = 'lgae-cf__msg ' + ( ok ? 'lgae-cf__msg--ok' : 'lgae-cf__msg--error' );
			msg.hidden = ! text;
		}

		function clearErrors() {
			form.querySelectorAll( '.lgae-cf__input' ).forEach( function ( el ) {
				el.removeAttribute( 'aria-invalid' );
				el.removeAttribute( 'aria-describedby' );
			} );
			form.querySelectorAll( '.lgae-cf__error' ).forEach( function ( el ) {
				el.hidden = true;
				el.textContent = '';
			} );
		}

		function fieldError( name, text ) {
			var input = form.querySelector( '[name="lgae_f[' + name + ']"]' );
			if ( ! input ) {
				return null;
			}
			var err = input.parentNode.querySelector( '.lgae-cf__error' );
			input.setAttribute( 'aria-invalid', 'true' );
			if ( err ) {
				err.id = input.id + '-error';
				err.textContent = text;
				err.hidden = false;
				input.setAttribute( 'aria-describedby', err.id );
			}
			return input;
		}

		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
				return;
			}
			clearErrors();
			show( '', true );
			btn.disabled = true;
			fetch( form.dataset.lgaeCf, { method: 'POST', body: new FormData( form ), credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( r ) {
					var data = ( r && r.data ) || {};
					if ( r && r.success ) {
						form.reset();
						show( data.message, true );
						return;
					}
					var first = null;
					Object.keys( data.fields || {} ).forEach( function ( k ) {
						var el = fieldError( k, data.fields[ k ] );
						first = first || el;
					} );
					show( data.message, false );
					if ( first ) {
						first.focus();
					}
				} )
				.catch( function () {
					show( form.dataset.lgaeCfError || 'Sorry, the message could not be sent.', false );
				} )
				.then( function () {
					btn.disabled = false;
				} );
		} );
	}

	function init( root ) {
		( root || document ).querySelectorAll( 'form[data-lgae-cf]' ).forEach( setup );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}
	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/lgae-contact-form.default', function ( $scope ) {
				init( $scope[ 0 ] );
			} );
		}
	} );
}() );
