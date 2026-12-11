/* Laghavi Addons – Tooltips for any widget. */
( function () {
	'use strict';
	var LGAE = window.LGAE;
	if ( ! LGAE || ! LGAE.ext ) {
		return;
	}
	var count = 0;
	var FOCUSABLE = 'a[href], button, input, select, textarea, [tabindex]:not([tabindex="-1"])';

	LGAE.ext.each( 'lgae-tip-yes', function ( el, s ) {
		var text = ( s.lgae_tip_text || '' ).toString().trim();
		if ( ! text ) {
			return;
		}
		var pos = [ 'top', 'bottom', 'left', 'right' ].indexOf( s.lgae_tip_position ) > -1 ? s.lgae_tip_position : 'top';
		var click = 'click' === s.lgae_tip_trigger;
		var tip = document.createElement( 'span' );
		tip.className = 'lgae-tip lgae-tip--' + pos;
		tip.id = 'lgae-tip-' + ( ++count );
		tip.setAttribute( 'role', 'tooltip' );
		tip.textContent = text;
		el.appendChild( tip );

		var target = el.querySelector( FOCUSABLE );
		var addedTab = false;
		if ( ! target ) {
			target = el;
			if ( ! el.hasAttribute( 'tabindex' ) ) {
				el.setAttribute( 'tabindex', '0' );
				addedTab = true;
			}
			if ( click ) {
				el.setAttribute( 'role', 'button' );
			}
		}
		target.setAttribute( 'aria-describedby', tip.id );
		if ( click ) {
			target.setAttribute( 'aria-expanded', 'false' );
		}

		function show() {
			el.classList.add( 'lgae-tip-open' );
			if ( click ) {
				target.setAttribute( 'aria-expanded', 'true' );
			}
		}
		function hide() {
			el.classList.remove( 'lgae-tip-open' );
			if ( click ) {
				target.setAttribute( 'aria-expanded', 'false' );
			}
		}
		function onKey( e ) {
			if ( 'Escape' === e.key ) {
				hide();
			} else if ( click && target === el && ( 'Enter' === e.key || ' ' === e.key ) ) {
				e.preventDefault();
				toggle();
			}
		}
		function toggle( e ) {
			var link = e && e.target.closest ? e.target.closest( 'a[href]' ) : null;
			if ( link ) {
				var href = link.getAttribute( 'href' );
				if ( href && '#' !== href ) {
					return; // Let real links work.
				}
				e.preventDefault();
			}
			if ( el.classList.contains( 'lgae-tip-open' ) ) {
				hide();
			} else {
				show();
			}
		}
		function outside( e ) {
			if ( ! el.contains( e.target ) ) {
				hide();
			}
		}

		el.addEventListener( 'keydown', onKey );
		if ( click ) {
			el.addEventListener( 'click', toggle );
			document.addEventListener( 'click', outside );
		} else {
			el.addEventListener( 'mouseenter', show );
			el.addEventListener( 'mouseleave', hide );
			el.addEventListener( 'focusin', show );
			el.addEventListener( 'focusout', hide );
		}

		return function () {
			el.removeEventListener( 'keydown', onKey );
			el.removeEventListener( 'click', toggle );
			document.removeEventListener( 'click', outside );
			el.removeEventListener( 'mouseenter', show );
			el.removeEventListener( 'mouseleave', hide );
			el.removeEventListener( 'focusin', show );
			el.removeEventListener( 'focusout', hide );
			target.removeAttribute( 'aria-describedby' );
			if ( addedTab ) {
				el.removeAttribute( 'tabindex' );
			}
			if ( tip.parentNode ) {
				tip.parentNode.removeChild( tip );
			}
			el.classList.remove( 'lgae-tip-open' );
		};
	} );
} )();
