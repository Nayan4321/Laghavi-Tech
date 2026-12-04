/* Transara Pro – Hardening screen: ask before risky switches are saved. */
( function () {
	[].forEach.call( document.querySelectorAll( 'form.trp-hard-form' ), function ( form ) {
		var boxes = [].slice.call( form.querySelectorAll( 'input[data-trp-risky]' ) );
		var selects = [].slice.call( form.querySelectorAll( 'select[data-trp-risky-values]' ) );
		var boxStart = boxes.map( function ( el ) {
			return el.checked;
		} );
		var selStart = selects.map( function ( el ) {
			return el.value;
		} );
		form.addEventListener( 'submit', function ( e ) {
			var i, map;
			for ( i = 0; i < boxes.length; i++ ) {
				if ( boxes[ i ].checked && ! boxStart[ i ] && ! window.confirm( boxes[ i ].getAttribute( 'data-trp-risky' ) ) ) {
					e.preventDefault();
					return;
				}
			}
			for ( i = 0; i < selects.length; i++ ) {
				try {
					map = JSON.parse( selects[ i ].getAttribute( 'data-trp-risky-values' ) ) || {};
				} catch ( err ) {
					map = {};
				}
				if ( selects[ i ].value !== selStart[ i ] && map[ selects[ i ].value ] && ! window.confirm( map[ selects[ i ].value ] ) ) {
					e.preventDefault();
					return;
				}
			}
		} );
	} );
} )();
