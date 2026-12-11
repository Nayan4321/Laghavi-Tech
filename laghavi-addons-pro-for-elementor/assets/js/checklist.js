/* Checklist: tick items, count them and (optionally) remember ticks in this browser only. */
LGAE.ready( 'checklist', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgaep-checklist--live' );
	if ( ! root ) {
		return;
	}
	var opts = LGAE.data( root, 'lgaep', {} );
	var boxes = Array.prototype.slice.call( root.querySelectorAll( '.lgaep-checklist__input' ) );
	var count = root.querySelector( '.lgaep-checklist__count' );
	var bar = root.querySelector( '.lgaep-checklist__bar span' );
	var reset = root.querySelector( '.lgaep-checklist__reset' );
	var store = null;
	try {
		store = opts.save ? window.localStorage : null;
	} catch ( e ) {
		store = null;
	}
	function save() {
		if ( ! store ) {
			return;
		}
		var state = {};
		boxes.forEach( function ( b ) {
			state[ b.getAttribute( 'data-id' ) ] = b.checked ? 1 : 0;
		} );
		try {
			store.setItem( opts.key, JSON.stringify( state ) );
		} catch ( e ) {}
	}
	function update() {
		var done = 0;
		boxes.forEach( function ( b ) {
			b.closest( '.lgaep-checklist__item' ).classList.toggle( 'is-done', b.checked );
			if ( b.checked ) {
				done++;
			}
		} );
		if ( count ) {
			count.textContent = String( opts.msg || '%1$d / %2$d' ).replace( '%1$d', done ).replace( '%2$d', boxes.length );
		}
		if ( bar ) {
			bar.style.width = ( boxes.length ? ( done / boxes.length ) * 100 : 0 ) + '%';
		}
	}
	if ( store && opts.key ) {
		try {
			var saved = JSON.parse( store.getItem( opts.key ) || 'null' );
			if ( saved && 'object' === typeof saved ) {
				boxes.forEach( function ( b ) {
					var id = b.getAttribute( 'data-id' );
					if ( Object.prototype.hasOwnProperty.call( saved, id ) ) {
						b.checked = !! saved[ id ];
					}
				} );
			}
		} catch ( e ) {}
	}
	boxes.forEach( function ( b ) {
		b.addEventListener( 'change', function () {
			var item = b.closest( '.lgaep-checklist__item' );
			if ( b.checked && ! LGAE.calm() ) {
				item.classList.add( 'is-pop' );
				window.setTimeout( function () {
					item.classList.remove( 'is-pop' );
				}, 200 );
			}
			update();
			save();
		} );
	} );
	if ( reset ) {
		reset.addEventListener( 'click', function () {
			boxes.forEach( function ( b ) {
				b.checked = false;
			} );
			update();
			if ( store ) {
				try {
					store.removeItem( opts.key );
				} catch ( e ) {}
			}
		} );
	}
	update();
} );
