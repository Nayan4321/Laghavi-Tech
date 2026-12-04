/* Vacanam Language Switcher – review request */
( function () {
	var box = document.getElementById( 'vacanam-review' );
	if ( ! box ) {
		return;
	}
	box.addEventListener( 'click', function ( e ) {
		var el = e.target.closest( '[data-answer]' );
		if ( ! el ) {
			return;
		}
		var body = new FormData();
		body.append( 'action', 'vacanam_review' );
		body.append( 'answer', el.getAttribute( 'data-answer' ) );
		body.append( '_ajax_nonce', box.getAttribute( 'data-nonce' ) );
		fetch( box.getAttribute( 'data-ajax' ), { method: 'POST', credentials: 'same-origin', body: body } );
		box.classList.add( 'vacanam-review--gone' );
	} );
} )();
