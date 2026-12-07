/* Manohara Menu Design – review request */
( function () {
	var box = document.getElementById( 'manohara-review' );
	if ( ! box ) {
		return;
	}
	box.addEventListener( 'click', function ( e ) {
		var el = e.target.closest( '[data-answer]' );
		if ( ! el ) {
			return;
		}
		var body = new FormData();
		body.append( 'action', 'manohara_review' );
		body.append( 'answer', el.getAttribute( 'data-answer' ) );
		body.append( '_ajax_nonce', box.getAttribute( 'data-nonce' ) );
		fetch( box.getAttribute( 'data-ajax' ), { method: 'POST', credentials: 'same-origin', body: body } );
		box.classList.add( 'manohara-review--gone' );
	} );
} )();
