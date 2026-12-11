/* Laghavi Addons Pro – Custom Fonts edit screen: add rows and pick files from the media library. */
( function () {
	'use strict';
	var txt = window.LGAEP_FONTS || {};
	var table = document.querySelector( '.lgaep-font-table tbody' );
	var tpl = document.getElementById( 'lgaep-font-row-template' );
	if ( ! table || ! tpl ) {
		return;
	}
	var next = table.querySelectorAll( 'tr' ).length;
	document.addEventListener( 'click', function ( e ) {
		var t = e.target;
		if ( t.classList.contains( 'lgaep-font-add' ) ) {
			var html = tpl.innerHTML.replace( /__i__/g, String( next++ ) );
			var box = document.createElement( 'tbody' );
			box.innerHTML = html.replace( /^[\s\S]*?<tbody>|<\/tbody>[\s\S]*$/g, '' );
			while ( box.firstElementChild ) {
				table.appendChild( box.firstElementChild );
			}
		} else if ( t.classList.contains( 'lgaep-font-remove' ) ) {
			var row = t.closest( 'tr' );
			if ( row && table.querySelectorAll( 'tr' ).length > 1 ) {
				row.parentNode.removeChild( row );
			} else if ( row ) {
				row.querySelectorAll( 'input' ).forEach( function ( i ) {
					i.value = '';
				} );
			}
		} else if ( t.classList.contains( 'lgaep-font-pick' ) && window.wp && window.wp.media ) {
			var input = t.parentNode.querySelector( 'input' );
			var frame = window.wp.media( { title: txt.choose, button: { text: txt.use }, multiple: false } );
			frame.on( 'select', function () {
				var a = frame.state().get( 'selection' ).first().toJSON();
				if ( input && a && a.url ) {
					input.value = a.url;
				}
			} );
			frame.open();
		}
	} );
} )();
