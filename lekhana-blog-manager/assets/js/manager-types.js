/* Lekhana Blog Manager – Post types screen: names fill the key and labels, icon picker, delete confirmation. */
( function () {
	'use strict';

	function slugify( s, max ) {
		return String( s || '' ).toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' )
			.replace( /[^a-z0-9]+/g, '_' ).replace( /^_+|_+$/g, '' ).slice( 0, max );
	}

	document.querySelectorAll( '.lekhana-types__form' ).forEach( function ( form ) {
		var kind = form.getAttribute( 'data-kind' );
		var singular = form.querySelector( '[data-lekhana-singular]' );
		var plural = form.querySelector( '[data-lekhana-plural]' );
		var key = form.querySelector( '[data-lekhana-key]' );
		var labels = form.querySelector( '[data-lekhana-labels]' );
		var pluralTouched = !! plural.value, keyTouched = !! key.value || key.readOnly;

		function preview() {
			var s = singular.value.trim(), p = plural.value.trim() || s;
			if ( ! labels ) {
				return;
			}
			labels.textContent = s ? ( 'type' === kind ?
				'“Add New ' + s + '”, “All ' + p + '”, “Edit ' + s + '”…' :
				'“Add New ' + s + '”, “All ' + p + '”, “Popular ' + p + '”…' ) : '';
		}
		singular.addEventListener( 'input', function () {
			var s = singular.value.trim();
			if ( ! pluralTouched ) {
				plural.value = s ? ( /(s|x|ch|sh)$/i.test( s ) ? s + 'es' : ( /[^aeiou]y$/i.test( s ) ? s.slice( 0, -1 ) + 'ies' : s + 's' ) ) : '';
			}
			if ( ! keyTouched ) {
				key.value = slugify( s, 'tax' === kind ? 32 : 20 );
			}
			preview();
		} );
		plural.addEventListener( 'input', function () {
			pluralTouched = true;
			preview();
		} );
		key.addEventListener( 'input', function () {
			keyTouched = true;
			key.value = key.value.toLowerCase().replace( /[^a-z0-9_-]/g, '' );
		} );
		preview();
	} );

	// Icon picker.
	document.querySelectorAll( '[data-lekhana-icons]' ).forEach( function ( box ) {
		var value = box.querySelector( '[data-lekhana-icon-value]' );
		var prev = box.querySelector( '[data-lekhana-icon-preview]' );
		var search = box.querySelector( '[data-lekhana-icon-search]' );
		box.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( 'button[data-icon]' );
			if ( ! b ) {
				return;
			}
			box.querySelectorAll( 'button[data-icon]' ).forEach( function ( x ) {
				x.classList.remove( 'is-active' );
				x.setAttribute( 'aria-selected', 'false' );
			} );
			b.classList.add( 'is-active' );
			b.setAttribute( 'aria-selected', 'true' );
			value.value = b.getAttribute( 'data-icon' );
			prev.className = 'dashicons ' + value.value;
		} );
		search.addEventListener( 'input', function () {
			var q = search.value.trim().toLowerCase();
			box.querySelectorAll( 'button[data-icon]' ).forEach( function ( b ) {
				b.hidden = q && b.getAttribute( 'data-icon' ).indexOf( q ) === -1;
			} );
		} );
		search.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault();
			}
		} );
	} );

	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest( '[data-lekhana-confirm]' );
		if ( a && ! window.confirm( a.getAttribute( 'data-lekhana-confirm' ) ) ) {
			e.preventDefault();
		}
	} );
}() );
