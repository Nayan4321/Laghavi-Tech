/* Laghavi Addons – Before and After: drag, click, follow the mouse, or use the keyboard. */
( function () {
	'use strict';

	LGAE.ready( 'image-compare', function ( el ) {
		var root = el.querySelector( '.lgae-image-compare' );
		if ( ! root ) {
			return;
		}
		var o = LGAE.data( root, 'lgae', {} );
		var handle = root.querySelector( '.lgae-image-compare__handle' );
		var vert = root.classList.contains( 'lgae-image-compare--vertical' );
		var pos = parseFloat( root.style.getPropertyValue( '--lgae-pos' ) ) || 50;
		var down = false;

		function set( p, animate ) {
			pos = Math.max( 0, Math.min( 100, p ) );
			root.classList.toggle( 'is-animating', !! animate && ! LGAE.calm() );
			root.style.setProperty( '--lgae-pos', pos + '%' );
			var r = Math.round( pos );
			handle.setAttribute( 'aria-valuenow', String( r ) );
			handle.setAttribute( 'aria-valuetext', r + '%' );
		}
		function fromEvent( e ) {
			var b = root.getBoundingClientRect();
			return vert ? ( ( e.clientY - b.top ) / b.height ) * 100 : ( ( e.clientX - b.left ) / b.width ) * 100;
		}

		root.addEventListener( 'pointerdown', function ( e ) {
			if ( 'mouse' === e.pointerType && 0 !== e.button ) {
				return;
			}
			down = true;
			root.classList.add( 'is-dragging' );
			// On touch, only take over the gesture when it starts on the handle, so the page can still scroll.
			if ( 'touch' !== e.pointerType || handle.contains( e.target ) ) {
				try {
					root.setPointerCapture( e.pointerId );
				} catch ( err ) {}
			}
			set( fromEvent( e ), ! handle.contains( e.target ) );
			if ( 'mouse' === e.pointerType ) {
				e.preventDefault();
				handle.focus( { preventScroll: true } );
			}
		} );
		root.addEventListener( 'pointermove', function ( e ) {
			if ( down || ( o.hover && 'mouse' === e.pointerType ) ) {
				set( fromEvent( e ), false );
			}
		} );
		var stop = function () {
			down = false;
			root.classList.remove( 'is-dragging' );
		};
		root.addEventListener( 'pointerup', stop );
		root.addEventListener( 'pointercancel', stop );

		handle.addEventListener( 'keydown', function ( e ) {
			var step = e.shiftKey ? 10 : 2;
			var map = { ArrowLeft: -step, ArrowDown: vert ? step : -step, ArrowRight: step, ArrowUp: vert ? -step : step, PageDown: 10, PageUp: -10 };
			if ( 'Home' === e.key ) {
				e.preventDefault();
				set( 0, true );
			} else if ( 'End' === e.key ) {
				e.preventDefault();
				set( 100, true );
			} else if ( Object.prototype.hasOwnProperty.call( map, e.key ) ) {
				e.preventDefault();
				set( pos + map[ e.key ], false );
			}
		} );
	} );
} )();
