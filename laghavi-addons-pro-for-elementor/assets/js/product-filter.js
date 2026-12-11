/* Product Filter: price slider, tidy addresses and applying choices as they change. */
LGAE.ready( 'product-filter', function ( el ) {
	'use strict';
	var form = el.querySelector( 'form.lgaep-product-filter' );
	if ( ! form ) {
		return;
	}
	var opts = {};
	try {
		opts = JSON.parse( form.getAttribute( 'data-lgaep' ) || '{}' );
	} catch ( e ) {}
	var editor = document.body.classList.contains( 'elementor-editor-active' );
	var timer = 0;

	/* Price range ---------------------------------------------------------- */
	var price = form.querySelector( '.lgaep-product-filter__price' );
	var bounds = price ? { min: parseFloat( price.getAttribute( 'data-min' ) ) || 0, max: parseFloat( price.getAttribute( 'data-max' ) ) || 0 } : null;
	if ( price ) {
		var sMin = price.querySelector( '.lgaep-product-filter__slider--min' );
		var sMax = price.querySelector( '.lgaep-product-filter__slider--max' );
		var nums = price.querySelectorAll( 'input[type="number"]' );
		var nMin = nums[ 0 ];
		var nMax = nums[ 1 ];
		var paint = function () {
			var span = bounds.max - bounds.min || 1;
			var a = ( ( parseFloat( sMin.value ) - bounds.min ) / span ) * 100;
			var b = ( ( parseFloat( sMax.value ) - bounds.min ) / span ) * 100;
			price.style.setProperty( '--lgaep-pf-from', a + '%' );
			price.style.setProperty( '--lgaep-pf-to', b + '%' );
		};
		var fromSlider = function ( which ) {
			var lo = parseFloat( sMin.value );
			var hi = parseFloat( sMax.value );
			if ( lo > hi ) {
				if ( 'min' === which ) {
					sMin.value = hi;
					lo = hi;
				} else {
					sMax.value = lo;
					hi = lo;
				}
			}
			nMin.value = lo;
			nMax.value = hi;
			paint();
		};
		var fromNumber = function () {
			var lo = Math.max( bounds.min, Math.min( parseFloat( nMin.value ) || bounds.min, bounds.max ) );
			var hi = Math.max( lo, Math.min( parseFloat( nMax.value ) || bounds.max, bounds.max ) );
			sMin.value = lo;
			sMax.value = hi;
			paint();
		};
		sMin.addEventListener( 'input', function () {
			fromSlider( 'min' );
		} );
		sMax.addEventListener( 'input', function () {
			fromSlider( 'max' );
		} );
		[ sMin, sMax ].forEach( function ( s ) {
			s.addEventListener( 'change', function () {
				changed( 600 );
			} );
		} );
		[ nMin, nMax ].forEach( function ( n ) {
			n.addEventListener( 'input', fromNumber );
		} );
		paint();
	}

	/* Building the address --------------------------------------------------- */
	function target() {
		var url = new URL( form.getAttribute( 'action' ) || window.location.href, window.location.href );
		var data = new FormData( form );
		var lists = {};
		data.forEach( function ( value, name ) {
			if ( 'string' !== typeof value || '' === value ) {
				return;
			}
			var key = name.replace( /\[\]$/, '' );
			( lists[ key ] = lists[ key ] || [] ).push( value );
		} );
		if ( bounds && lists.lgaep_min && lists.lgaep_max ) {
			if ( parseFloat( lists.lgaep_min[ 0 ] ) <= bounds.min ) {
				delete lists.lgaep_min;
			}
			if ( parseFloat( lists.lgaep_max[ 0 ] ) >= bounds.max ) {
				delete lists.lgaep_max;
			}
		}
		Object.keys( lists ).forEach( function ( k ) {
			url.searchParams.set( k, lists[ k ].join( ',' ) );
		} );
		return url.toString();
	}

	function go() {
		if ( editor ) {
			return;
		}
		form.classList.add( 'is-busy' );
		window.location.assign( target() );
	}

	function changed( wait ) {
		if ( ! opts.auto ) {
			return;
		}
		window.clearTimeout( timer );
		timer = window.setTimeout( go, wait || 0 );
	}

	form.addEventListener( 'change', function ( e ) {
		if ( e.target.matches( 'input[type="checkbox"], input[type="radio"]' ) ) {
			changed( 150 );
		} else if ( e.target.matches( 'input[type="number"]' ) ) {
			changed( 800 );
		}
	} );
	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		go();
	} );
	form.addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' === e.key && e.target.matches( 'input[type="number"]' ) ) {
			e.preventDefault();
			window.clearTimeout( timer );
			go();
		}
	} );

	/* Drop-downs in the row layout close when clicking elsewhere or pressing Escape. */
	if ( form.classList.contains( 'lgaep-product-filter--bar' ) ) {
		var groups = form.querySelectorAll( '.lgaep-product-filter__group' );
		document.addEventListener( 'click', function ( e ) {
			groups.forEach( function ( g ) {
				if ( g.open && ! g.contains( e.target ) ) {
					g.open = false;
				}
			} );
		} );
		form.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' !== e.key ) {
				return;
			}
			var g = e.target.closest( '.lgaep-product-filter__group' );
			if ( g && g.open ) {
				g.open = false;
				g.querySelector( 'summary' ).focus();
			}
		} );
		groups.forEach( function ( g ) {
			g.addEventListener( 'toggle', function () {
				if ( g.open ) {
					groups.forEach( function ( o ) {
						if ( o !== g ) {
							o.open = false;
						}
					} );
				}
			} );
		} );
	}
} );
