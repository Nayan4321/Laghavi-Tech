/* Pricing Slider: the range picks a step, the switch picks monthly or yearly; price, plan, features and link follow. */
LGAE.ready( 'pricing-slider', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgaep-pricing-slider' );
	if ( ! root ) {
		return;
	}
	var opts = LGAE.data( root, 'lgaep', {} );
	var steps = opts.steps || [];
	var range = root.querySelector( '.lgaep-pricing-slider__range' );
	var sw = root.querySelector( '.lgaep-pricing-slider__switch' );
	var q = function ( c ) {
		return root.querySelector( '.lgaep-pricing-slider__' + c );
	};
	var out = q( 'value' );
	var num = q( 'num' );
	var text = q( 'text' );
	var plan = q( 'plan' );
	var list = q( 'features' );
	var btn = q( 'btn' );
	var timer = 0;
	if ( ! range || ! steps.length ) {
		return;
	}
	function update() {
		var i = Math.max( 0, Math.min( steps.length - 1, parseInt( range.value, 10 ) || 0 ) );
		var st = steps[ i ];
		var yearly = sw ? 'true' === sw.getAttribute( 'aria-checked' ) : false;
		var label = ( st.label + ' ' + ( opts.unit || '' ) ).trim();
		var max = steps.length - 1;
		root.style.setProperty( '--lgaep-ps-pct', ( max ? ( i / max ) * 100 : 100 ) + '%' );
		root.classList.toggle( 'is-yearly', yearly );
		root.classList.toggle( 'is-text', !! st.text );
		range.setAttribute( 'aria-valuetext', label );
		if ( out ) {
			out.textContent = label;
		}
		var price = yearly ? st.y : st.m;
		if ( num && num.textContent !== price ) {
			num.textContent = price;
			if ( ! LGAE.calm() ) {
				root.classList.add( 'is-bump' );
				window.clearTimeout( timer );
				timer = window.setTimeout( function () {
					root.classList.remove( 'is-bump' );
				}, 160 );
			}
		}
		if ( text ) {
			text.textContent = st.text || '';
		}
		if ( plan ) {
			plan.textContent = st.plan || '';
		}
		if ( list ) {
			list.textContent = '';
			( st.f || [] ).forEach( function ( f ) {
				var li = document.createElement( 'li' );
				li.textContent = f;
				list.appendChild( li );
			} );
		}
		if ( btn ) {
			btn.setAttribute( 'href', st.url || '#' );
			if ( st.ext ) {
				btn.setAttribute( 'target', '_blank' );
				btn.setAttribute( 'rel', 'noopener' );
			} else {
				btn.removeAttribute( 'target' );
				btn.removeAttribute( 'rel' );
			}
		}
	}
	range.addEventListener( 'input', update );
	if ( sw ) {
		var flip = function ( to ) {
			sw.setAttribute( 'aria-checked', to ? 'true' : 'false' );
			update();
		};
		sw.addEventListener( 'click', function () {
			flip( 'true' !== sw.getAttribute( 'aria-checked' ) );
		} );
		var labels = root.querySelectorAll( '.lgaep-pricing-slider__bill-label' );
		if ( labels[ 0 ] ) {
			labels[ 0 ].addEventListener( 'click', function () {
				flip( false );
			} );
		}
		if ( labels[ 1 ] ) {
			labels[ 1 ].addEventListener( 'click', function () {
				flip( true );
			} );
		}
	}
	update();
} );
