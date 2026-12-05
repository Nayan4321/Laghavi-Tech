/* Manohara Menu Design Pro – Appearance › Header & Footer: set cards, colour pickers, logo. */
( function ( $ ) {
	'use strict';
	var D = window.mnhsAdmin || {};
	var $form = $( '.mnhs-form' );
	if ( ! $form.length ) {
		return;
	}

	// Colour pickers show the chosen set's colour as the empty value's hint.
	function hints() {
		var set = $form.find( 'input[name="mnhs[set]"]:checked' ).val();
		var def = ( D.sets && D.sets[ set ] ) || {};
		$form.find( '.mnhs-color' ).each( function () {
			var key = $( this ).data( 'key' );
			$( this ).attr( 'placeholder', def[ key ] || '' );
			$( this ).closest( '.mnhs-f' ).find( '.wp-color-result' ).css( 'background-color', this.value || def[ key ] || '' );
		} );
	}
	$form.find( '.mnhs-color' ).wpColorPicker( {
		clear: function () {
			setTimeout( hints, 0 );
		},
	} );

	$form.on( 'change', 'input[name="mnhs[set]"]', function () {
		$form.find( '.mnhs-set' ).removeClass( 'is-on' );
		$( this ).closest( '.mnhs-set' ).addClass( 'is-on' );
		hints();
	} );
	// The preview link opens the site without choosing the card.
	$form.on( 'click', '.mnhs-set-tx a', function ( e ) {
		e.stopPropagation();
	} );
	hints();

	// Logos (header and footer): each picker fills its own field.
	var frame = null;
	var $pick = null;
	$form.on( 'click', '.mnhs-logo-choose', function () {
		$pick = $( this ).closest( '.mnhs-logo-pick' );
		if ( ! frame ) {
			frame = wp.media( {
				title: D.pick,
				button: { text: D.use },
				library: { type: 'image' },
				multiple: false,
			} );
			frame.on( 'select', function () {
				var a = frame.state().get( 'selection' ).first().toJSON();
				var url = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
				$pick.find( '.mnhs-logo-id' ).val( a.id );
				$pick.find( '.mnhs-logo-prev' ).html( $( '<img alt="" />' ).attr( 'src', url ) );
			} );
		}
		frame.open();
	} );
	$form.on( 'click', '.mnhs-logo-remove', function () {
		var $p = $( this ).closest( '.mnhs-logo-pick' );
		$p.find( '.mnhs-logo-id' ).val( '' );
		$p.find( '.mnhs-logo-prev' ).empty();
	} );
}( jQuery ) );
