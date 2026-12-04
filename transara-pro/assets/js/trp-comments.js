/**
 * Transara Pro: comment time trap. When the visitor starts writing a comment, a signed time is fetched
 * from the site and put in a hidden field (this works on cached pages too). Comments sent less than a
 * few seconds later are treated as spam.
 */
( function () {
	'use strict';
	var forms = document.querySelectorAll( 'form#commentform, form.comment-form' );
	if ( ! forms.length || ! window.trpCts || ! window.fetch ) {
		return;
	}
	Array.prototype.forEach.call( forms, function ( form ) {
		var field = form.querySelector( 'input[name="trp_cts"]' );
		var asked = false;
		if ( ! field ) {
			return;
		}
		function ask() {
			if ( asked ) {
				return;
			}
			asked = true;
			fetch( window.trpCts.url, { credentials: 'same-origin', cache: 'no-store' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( j ) {
					if ( j && j.success && 'string' === typeof j.data ) {
						field.value = j.data;
					}
				} )
				.catch( function () {} );
		}
		form.addEventListener( 'focusin', ask );
		form.addEventListener( 'input', ask );
	} );
} )();
