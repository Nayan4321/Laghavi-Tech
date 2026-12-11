/* Post Timeline: fade posts in on scroll and "Load more" without a page reload. */
( function () {
	'use strict';

	var LGAE = window.LGAE;

	LGAE.ready( 'post-timeline', function ( el ) {
		var root = el.querySelector( '.lgae-post-timeline' );
		var list = root && root.querySelector( '.lgae-post-timeline__list' );
		if ( ! list ) {
			return;
		}
		var cfg = LGAE.data( root, 'lgae', {} );
		var reveal = root.classList.contains( 'lgae-post-timeline--reveal' ) && ! LGAE.calm();
		var editing = !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );

		function watch( items ) {
			items.forEach( function ( it ) {
				if ( ! reveal ) {
					it.classList.add( 'is-in' );
					return;
				}
				LGAE.inView( it, function () {
					it.classList.add( 'is-in' );
				}, { threshold: 0.15 } );
			} );
		}
		if ( reveal ) {
			root.classList.add( 'is-ready' );
		}
		watch( Array.prototype.slice.call( list.children ) );

		var btn = root.querySelector( '.lgae-post-timeline__load' );
		if ( ! btn ) {
			return;
		}
		var busy = false;

		function nextUrl( page ) {
			var u = new URL( window.location.href );
			u.searchParams.set( 'lgae-page-' + cfg.el, page );
			return u.toString();
		}

		function fail() {
			if ( ! editing ) {
				window.location.href = btn.href;
			}
		}

		btn.addEventListener( 'keydown', function ( e ) {
			if ( ' ' === e.key ) {
				e.preventDefault();
				btn.click();
			}
		} );

		btn.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			if ( busy ) {
				return;
			}
			if ( ! cfg.live ) {
				fail();
				return;
			}
			busy = true;
			btn.classList.add( 'is-loading' );
			var u = new URL( cfg.rest, window.location.href );
			u.searchParams.set( 'doc', cfg.doc );
			u.searchParams.set( 'el', cfg.el );
			u.searchParams.set( 'page', cfg.page + 1 );
			u.searchParams.set( 'cur', cfg.cur || 0 );
			fetch( u.toString(), { credentials: 'omit', headers: { Accept: 'application/json' } } ).then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( 'HTTP ' + r.status );
				}
				return r.json();
			} ).then( function ( res ) {
				var tpl = document.createElement( 'template' );
				tpl.innerHTML = res.html || '';
				var items = Array.prototype.slice.call( tpl.content.children );
				items.forEach( function ( it ) {
					list.appendChild( it );
				} );
				watch( items );
				cfg.page = res.page;
				cfg.pages = res.pages;
				if ( cfg.page >= cfg.pages ) {
					btn.parentNode.hidden = true;
				} else {
					btn.href = nextUrl( cfg.page + 1 );
				}
				var a = items[ 0 ] && items[ 0 ].querySelector( '.lgae-post-timeline__title a' );
				if ( a ) {
					a.focus( { preventScroll: true } );
				}
			} ).catch( fail ).then( function () {
				busy = false;
				btn.classList.remove( 'is-loading' );
			} );
		} );
	} );
} )();
