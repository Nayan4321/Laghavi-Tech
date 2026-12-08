/**
 * Lekhana Blogger Pro – layout builder controls (the inputs in the settings panel).
 * Each control is built by LKBPControls.render( field, ctx ) and calls ctx.onChange( value, { live } ).
 * ctx: value, inherited (value shown as placeholder), device, setDevice(), cfg (globals, fonts, icons, i18n, rest, nonce).
 * Vanilla JS, no dependencies besides wp.media for the image picker.
 */
( function () {
	'use strict';

	var C = window.LKBPControls = {};
	var cfg = {};
	var t = function ( k ) {
		return ( cfg.i18n && cfg.i18n[ k ] ) || k;
	};

	C.setup = function ( config ) {
		cfg = config;
	};

	function el( tag, attrs, kids ) {
		var n = document.createElement( tag );
		if ( attrs ) {
			Object.keys( attrs ).forEach( function ( k ) {
				var v = attrs[ k ];
				if ( null == v || false === v ) {
					return;
				}
				if ( 'class' === k ) {
					n.className = v;
				} else if ( 'text' === k ) {
					n.textContent = v;
				} else if ( 'html' === k ) {
					n.innerHTML = v;
				} else if ( 0 === k.indexOf( 'on' ) && 'function' === typeof v ) {
					n.addEventListener( k.slice( 2 ), v );
				} else if ( true === v ) {
					n.setAttribute( k, '' );
				} else {
					n.setAttribute( k, v );
				}
			} );
		}
		( kids || [] ).forEach( function ( k ) {
			if ( null == k ) {
				return;
			}
			n.appendChild( 'string' === typeof k ? document.createTextNode( k ) : k );
		} );
		return n;
	}
	C.el = el;

	var uid = 0;
	function nextId() {
		uid += 1;
		return 'lkbb-c' + uid;
	}

	function svg( paths, size ) {
		size = size || 16;
		return '<svg width="' + size + '" height="' + size + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + paths + '</svg>';
	}
	C.svg = svg;
	C.icon = function ( key, size ) {
		return svg( ( cfg.icons && cfg.icons[ key ] ) || '<circle cx="12" cy="12" r="5"/>', size || 18 );
	};
	var DEVICE_ICONS = {
		desktop: '<rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>',
		tablet: '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M11 18h2"/>',
		mobile: '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>'
	};
	var RESET_ICON = '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>';

	function clone( v ) {
		return null == v ? v : JSON.parse( JSON.stringify( v ) );
	}
	function obj( v ) {
		return v && 'object' === typeof v && ! Array.isArray( v ) ? clone( v ) : {};
	}

	/* ------------------------------------------------------------------ */
	/* Wrapper: label, device switch, reset.                                */
	/* ------------------------------------------------------------------ */

	C.render = function ( field, ctx ) {
		var maker = C.types[ field.type ] || C.types.text;
		var id = nextId();
		var wrap = el( 'div', { 'class': 'lkbb-ctl lkbb-ctl--' + field.type, 'data-key': field.key } );
		if ( 'note' !== field.type ) {
			var head = el( 'div', { 'class': 'lkbb-ctl__head' } );
			if ( field.label ) {
				head.appendChild( el( 'label', { 'class': 'lkbb-ctl__label', 'for': id, text: field.label } ) );
			}
			if ( field.responsive ) {
				var dev = el( 'button', { type: 'button', 'class': 'lkbb-ctl__device', title: t( ctx.device ) + ' – ' + t( 'inherited' ), html: svg( DEVICE_ICONS[ ctx.device ], 14 ) } );
				dev.addEventListener( 'click', function () {
					var order = [ 'desktop', 'tablet', 'mobile' ];
					ctx.setDevice( order[ ( order.indexOf( ctx.device ) + 1 ) % 3 ] );
				} );
				head.appendChild( dev );
			}
			if ( ctx.isSet && 'repeater' !== field.type ) {
				var reset = el( 'button', { type: 'button', 'class': 'lkbb-ctl__reset', title: t( 'useDefault' ), html: svg( RESET_ICON, 13 ) } );
				reset.addEventListener( 'click', function () {
					ctx.onChange( undefined, { reset: true } );
				} );
				head.appendChild( reset );
			}
			wrap.appendChild( head );
		}
		var body = el( 'div', { 'class': 'lkbb-ctl__body' } );
		body.appendChild( maker( field, ctx, id ) );
		wrap.appendChild( body );
		if ( field.help ) {
			wrap.appendChild( el( 'p', { 'class': 'lkbb-ctl__help', text: field.help } ) );
		}
		return wrap;
	};

	/* ------------------------------------------------------------------ */
	/* Simple types.                                                        */
	/* ------------------------------------------------------------------ */

	C.types = {};

	C.types.note = function () {
		return el( 'span' );
	};

	C.types.text = function ( field, ctx, id ) {
		var v = ctx.value;
		var inp = el( 'input', { type: 'text', id: id, 'class': 'lkbb-input', placeholder: field.placeholder || ( null != ctx.inherited && 'object' !== typeof ctx.inherited ? String( ctx.inherited ) : '' ) } );
		inp.value = null == v ? '' : ( Array.isArray( v ) ? v.join( ', ' ) : String( v ) );
		inp.addEventListener( 'input', function () {
			ctx.onChange( field.list ? inp.value.split( ',' ).map( function ( s ) {
				return s.trim();
			} ).filter( Boolean ) : inp.value, { live: true } );
		} );
		return inp;
	};

	C.types.textarea = function ( field, ctx, id ) {
		var ta = el( 'textarea', { id: id, 'class': 'lkbb-input', rows: 3, placeholder: field.placeholder || '' } );
		ta.value = null == ctx.value ? '' : String( ctx.value );
		ta.addEventListener( 'input', function () {
			ctx.onChange( ta.value, { live: true } );
		} );
		return ta;
	};

	C.types.code = function ( field, ctx, id ) {
		var ta = el( 'textarea', { id: id, 'class': 'lkbb-input lkbb-code', rows: 8, spellcheck: 'false', placeholder: 'css' === field.lang ? 'selector { }' : '<div>…</div>' } );
		ta.value = null == ctx.value ? '' : String( ctx.value );
		ta.addEventListener( 'keydown', function ( e ) {
			if ( 'Tab' === e.key && ! e.shiftKey ) {
				e.preventDefault();
				var s = ta.selectionStart;
				ta.value = ta.value.slice( 0, s ) + '\t' + ta.value.slice( ta.selectionEnd );
				ta.selectionStart = ta.selectionEnd = s + 1;
				ctx.onChange( ta.value, { live: true } );
			}
		} );
		ta.addEventListener( 'input', function () {
			ctx.onChange( ta.value, { live: true } );
		} );
		return ta;
	};

	C.types.number = function ( field, ctx, id ) {
		var inp = el( 'input', { type: 'number', id: id, 'class': 'lkbb-input lkbb-input--num', min: null != field.min ? field.min : null, max: null != field.max ? field.max : null, step: field.step || 'any', placeholder: null != ctx.inherited && '' !== ctx.inherited ? String( ctx.inherited ) : ( field.placeholder || '' ) } );
		inp.value = null == ctx.value ? '' : String( ctx.value );
		inp.addEventListener( 'input', function () {
			ctx.onChange( '' === inp.value ? '' : inp.value, { live: true } );
		} );
		return inp;
	};

	function splitSize( v, units ) {
		var m = String( null == v ? '' : v ).match( /^(-?(?:\d+\.?\d*|\.\d+))([a-z%]*)$/i );
		if ( ! m ) {
			return { n: '', u: units[ 0 ] };
		}
		return { n: m[ 1 ], u: units.indexOf( m[ 2 ] ) > -1 ? m[ 2 ] : ( '' === m[ 2 ] && units.indexOf( '' ) > -1 ? '' : units[ 0 ] ) };
	}

	C.types.slider = function ( field, ctx, id ) {
		var units = field.units && field.units.length ? field.units : [ 'px' ];
		var cur = splitSize( ctx.value, units );
		var inh = splitSize( ctx.inherited, units );
		var maxFor = function ( u ) {
			if ( '%' === u || 'vw' === u || 'vh' === u ) {
				return 100;
			}
			if ( 'em' === u || 'rem' === u ) {
				return Math.max( 10, Math.round( ( field.max || 100 ) / 16 ) );
			}
			return field.max || 100;
		};
		var box = el( 'div', { 'class': 'lkbb-slider' } );
		var range = el( 'input', { type: 'range', 'class': 'lkbb-range', min: field.min || 0, max: maxFor( cur.u ), step: field.step || ( 'em' === cur.u || 'rem' === cur.u ? 0.1 : 1 ), 'aria-label': field.label } );
		range.value = '' !== cur.n ? cur.n : ( '' !== inh.n ? inh.n : ( field.min || 0 ) );
		var numIn = el( 'input', { type: 'number', id: id, 'class': 'lkbb-input lkbb-input--num', step: 'any', placeholder: inh.n } );
		numIn.value = cur.n;
		var unitSel = null;
		var unit = cur.u;
		var push = function ( n, live ) {
			ctx.onChange( '' === n ? '' : n + unit, { live: live } );
		};
		range.addEventListener( 'input', function () {
			numIn.value = range.value;
			push( range.value, true );
		} );
		numIn.addEventListener( 'input', function () {
			if ( '' !== numIn.value ) {
				range.value = numIn.value;
			}
			push( numIn.value, true );
		} );
		box.appendChild( range );
		box.appendChild( numIn );
		if ( units.length > 1 || '' !== units[ 0 ] ) {
			unitSel = el( 'select', { 'class': 'lkbb-unit', 'aria-label': t( 'cssUnit' ) } );
			units.forEach( function ( u ) {
				unitSel.appendChild( el( 'option', { value: u, text: u || '–' } ) );
			} );
			unitSel.value = unit;
			if ( units.length < 2 ) {
				unitSel.disabled = true;
			}
			unitSel.addEventListener( 'change', function () {
				unit = unitSel.value;
				range.max = maxFor( unit );
				range.step = 'em' === unit || 'rem' === unit ? 0.1 : 1;
				if ( '' !== numIn.value ) {
					push( numIn.value, false );
				}
			} );
			box.appendChild( unitSel );
		}
		return box;
	};

	C.types.select = function ( field, ctx, id ) {
		var sel = el( 'select', { id: id, 'class': 'lkbb-input' } );
		var hasEmpty = ( field.choices || [] ).some( function ( c ) {
			return '' === c[ 0 ];
		} );
		if ( ! hasEmpty && ( null == field[ 'default' ] || '' === field[ 'default' ] ) ) {
			sel.appendChild( el( 'option', { value: '', text: '— ' + t( 'default' ) + ' —' } ) );
		}
		( field.choices || [] ).forEach( function ( c ) {
			sel.appendChild( el( 'option', { value: c[ 0 ], text: c[ 1 ] } ) );
		} );
		sel.value = null == ctx.value ? '' : String( ctx.value );
		if ( sel.selectedIndex < 0 ) {
			sel.value = '';
		}
		sel.addEventListener( 'change', function () {
			ctx.onChange( sel.value );
		} );
		return sel;
	};

	var CHOOSE_ICONS = {
		left: '<path d="M4 6h16M4 10h10M4 14h16M4 18h10"/>',
		center: '<path d="M4 6h16M7 10h10M4 14h16M7 18h10"/>',
		right: '<path d="M4 6h16M10 10h10M4 14h16M10 18h10"/>',
		justify: '<path d="M4 6h16M4 10h16M4 14h16M4 18h16"/>',
		'flex-start': '<path d="M4 4v16"/><rect x="7" y="8" width="8" height="8" rx="1"/>',
		'flex-end': '<path d="M20 4v16"/><rect x="9" y="8" width="8" height="8" rx="1"/>',
		stretch: '<path d="M4 4v16M20 4v16"/><rect x="7" y="8" width="10" height="8" rx="1"/>'
	};

	C.types.choose = function ( field, ctx, id ) {
		var box = el( 'div', { 'class': 'lkbb-choose', role: 'group', id: id } );
		var useIcons = ( field.choices || [] ).every( function ( c ) {
			return CHOOSE_ICONS[ c[ 0 ] ];
		} ) && /align|halign/i.test( field.key ) && ! /valign/.test( field.key );
		( field.choices || [] ).forEach( function ( c ) {
			var on = String( ctx.value ) === c[ 0 ];
			var inh = null == ctx.value || '' === ctx.value ? String( ctx.inherited ) === c[ 0 ] : false;
			var b = el( 'button', {
				type: 'button',
				'class': 'lkbb-choose__btn' + ( on ? ' is-on' : '' ) + ( inh ? ' is-inherited' : '' ),
				title: c[ 1 ],
				'aria-pressed': on ? 'true' : 'false',
				html: useIcons ? svg( CHOOSE_ICONS[ c[ 0 ] ], 16 ) + '<span class="screen-reader-text">' + C.esc( c[ 1 ] ) + '</span>' : C.esc( c[ 1 ] )
			} );
			b.addEventListener( 'click', function () {
				var next = on && ( null == field[ 'default' ] || '' === field[ 'default' ] ) ? '' : c[ 0 ];
				ctx.onChange( next );
			} );
			box.appendChild( b );
		} );
		return box;
	};

	C.types[ 'switch' ] = function ( field, ctx, id ) {
		var lab = el( 'label', { 'class': 'lkbb-switch' } );
		var inp = el( 'input', { type: 'checkbox', id: id } );
		inp.checked = !! ctx.value;
		inp.addEventListener( 'change', function () {
			ctx.onChange( inp.checked );
		} );
		lab.appendChild( inp );
		lab.appendChild( el( 'span', { 'class': 'lkbb-switch__track', 'aria-hidden': 'true' } ) );
		return lab;
	};

	/* ------------------------------------------------------------------ */
	/* Color.                                                               */
	/* ------------------------------------------------------------------ */

	function hexToRgb( hex ) {
		hex = hex.replace( '#', '' );
		if ( 3 === hex.length || 4 === hex.length ) {
			hex = hex.split( '' ).map( function ( c ) {
				return c + c;
			} ).join( '' );
		}
		return [ parseInt( hex.slice( 0, 2 ), 16 ), parseInt( hex.slice( 2, 4 ), 16 ), parseInt( hex.slice( 4, 6 ), 16 ), hex.length > 6 ? parseInt( hex.slice( 6, 8 ), 16 ) / 255 : 1 ];
	}
	function parseColor( v ) {
		v = String( v || '' );
		if ( 0 === v.indexOf( 'global:' ) ) {
			var g = ( cfg.globals.colors || [] ).filter( function ( c ) {
				return 'global:' + c.id === v;
			} )[ 0 ];
			v = g ? g.value : '';
		}
		if ( /^#[0-9a-f]{3,8}$/i.test( v ) ) {
			return hexToRgb( v );
		}
		var m = v.match( /^rgba?\(([\d.]+),([\d.]+),([\d.]+)(?:,([\d.]+))?\)$/i );
		if ( m ) {
			return [ +m[ 1 ], +m[ 2 ], +m[ 3 ], null == m[ 4 ] ? 1 : +m[ 4 ] ];
		}
		return null;
	}
	function toHex( rgb ) {
		return '#' + rgb.slice( 0, 3 ).map( function ( n ) {
			return ( '0' + Math.round( n ).toString( 16 ) ).slice( -2 );
		} ).join( '' );
	}
	C.swatch = function ( v ) {
		var rgb = parseColor( v );
		return rgb ? 'rgba(' + rgb[ 0 ] + ',' + rgb[ 1 ] + ',' + rgb[ 2 ] + ',' + rgb[ 3 ] + ')' : 'transparent';
	};

	var openPop = null;
	function closePop() {
		if ( openPop ) {
			openPop.remove();
			openPop = null;
		}
	}
	document.addEventListener( 'mousedown', function ( e ) {
		if ( openPop && ! openPop.contains( e.target ) && ! e.target.closest( '.lkbb-color__swatch, .lkbb-icon-pick' ) ) {
			closePop();
		}
	} );
	C.closePop = closePop;

	C.types.color = function ( field, ctx, id ) {
		var box = el( 'div', { 'class': 'lkbb-color' } );
		var val = null == ctx.value ? '' : String( ctx.value );
		var sw = el( 'button', { type: 'button', 'class': 'lkbb-color__swatch', 'aria-label': t( 'choose' ) } );
		var swFill = el( 'span' );
		swFill.style.background = C.swatch( val || ctx.inherited );
		sw.appendChild( swFill );
		var inp = el( 'input', { type: 'text', id: id, 'class': 'lkbb-input lkbb-color__text', placeholder: ctx.inherited ? String( ctx.inherited ) : '#rrggbb' } );
		var globalName = function ( v ) {
			var g = ( cfg.globals.colors || [] ).filter( function ( c ) {
				return 'global:' + c.id === v;
			} )[ 0 ];
			return g ? g.name : v;
		};
		inp.value = 0 === val.indexOf( 'global:' ) ? globalName( val ) : val;
		if ( 0 === val.indexOf( 'global:' ) ) {
			inp.classList.add( 'is-global' );
		}
		var set = function ( v, live ) {
			swFill.style.background = C.swatch( v );
			inp.value = 0 === String( v ).indexOf( 'global:' ) ? globalName( v ) : v;
			inp.classList.toggle( 'is-global', 0 === String( v ).indexOf( 'global:' ) );
			ctx.onChange( v, { live: live } );
		};
		inp.addEventListener( 'input', function () {
			var v = inp.value.trim();
			if ( '' === v || window.LKBPCss.cleanColor( v ) ) {
				swFill.style.background = C.swatch( v );
				inp.classList.remove( 'is-global' );
				ctx.onChange( v, { live: true } );
			}
		} );
		sw.addEventListener( 'click', function () {
			if ( openPop && openPop.__owner === box ) {
				closePop();
				return;
			}
			closePop();
			var pop = el( 'div', { 'class': 'lkbb-pop lkbb-color-pop' } );
			pop.__owner = box;
			var rgb = parseColor( val ) || parseColor( ctx.inherited ) || [ 79, 70, 229, 1 ];
			if ( ! field.plain && cfg.globals && cfg.globals.colors && cfg.globals.colors.length ) {
				pop.appendChild( el( 'p', { 'class': 'lkbb-pop__title', text: t( 'globalColors' ) } ) );
				var gl = el( 'div', { 'class': 'lkbb-globals-row' } );
				cfg.globals.colors.forEach( function ( c ) {
					var b = el( 'button', { type: 'button', 'class': 'lkbb-gswatch' + ( val === 'global:' + c.id ? ' is-on' : '' ), title: c.name } );
					b.style.background = c.value;
					b.addEventListener( 'click', function () {
						val = 'global:' + c.id;
						set( val );
						closePop();
					} );
					gl.appendChild( b );
				} );
				pop.appendChild( gl );
			}
			var native = el( 'input', { type: 'color', 'class': 'lkbb-native-color', 'aria-label': t( 'color' ) } );
			native.value = toHex( rgb );
			var alpha = el( 'input', { type: 'range', min: 0, max: 1, step: 0.01, 'class': 'lkbb-range', 'aria-label': 'Opacity' } );
			alpha.value = rgb[ 3 ];
			var apply = function ( live ) {
				var c = hexToRgb( native.value );
				var a = parseFloat( alpha.value );
				val = a >= 1 ? native.value : 'rgba(' + c[ 0 ] + ',' + c[ 1 ] + ',' + c[ 2 ] + ',' + ( Math.round( a * 100 ) / 100 ) + ')';
				set( val, live );
			};
			native.addEventListener( 'input', function () {
				apply( true );
			} );
			alpha.addEventListener( 'input', function () {
				apply( true );
			} );
			pop.appendChild( el( 'div', { 'class': 'lkbb-pop__row' }, [ native, el( 'span', { 'class': 'lkbb-pop__label', text: '◐' } ), alpha ] ) );
			var clr = el( 'button', { type: 'button', 'class': 'button button-small', text: t( 'clear' ) } );
			clr.addEventListener( 'click', function () {
				val = '';
				set( '' );
				closePop();
			} );
			pop.appendChild( el( 'div', { 'class': 'lkbb-pop__foot' }, [ clr ] ) );
			document.body.appendChild( pop );
			var r = sw.getBoundingClientRect();
			pop.style.top = Math.min( window.innerHeight - pop.offsetHeight - 8, r.bottom + 6 ) + 'px';
			pop.style.left = Math.max( 8, r.left ) + 'px';
			openPop = pop;
		} );
		box.appendChild( sw );
		box.appendChild( inp );
		return box;
	};

	/* ------------------------------------------------------------------ */
	/* Groups.                                                              */
	/* ------------------------------------------------------------------ */

	// A sub-control inside a group (no reset, no device switch).
	function sub( field, value, onChange, extra ) {
		var w = el( 'div', { 'class': 'lkbb-subctl' } );
		var id = nextId();
		if ( field.label ) {
			w.appendChild( el( 'label', { 'class': 'lkbb-subctl__label', 'for': id, text: field.label } ) );
		}
		w.appendChild( C.types[ field.type ]( field, Object.assign( { value: value, onChange: onChange, device: 'desktop', inherited: '' }, extra || {} ), id ) );
		return w;
	}

	C.types.dims = function ( field, ctx, id ) {
		var v = obj( ctx.value );
		var inh = obj( ctx.inherited );
		var units = field.units || [ 'px' ];
		if ( ! v.u ) {
			v.u = inh.u || units[ 0 ];
		}
		var box = el( 'div', { 'class': 'lkbb-dims' } );
		var inputs = {};
		var linked = !! v.linked;
		var push = function ( live ) {
			ctx.onChange( Object.assign( {}, v, { linked: linked } ), { live: live } );
		};
		[ [ 't', 'top' ], [ 'r', 'right' ], [ 'b', 'bottom' ], [ 'l', 'left' ] ].forEach( function ( s, i ) {
			var inp = el( 'input', { type: 'number', step: 'any', 'class': 'lkbb-input lkbb-input--num', id: 0 === i ? id : null, 'aria-label': t( s[ 1 ] ), placeholder: null != inh[ s[ 0 ] ] ? inh[ s[ 0 ] ] : '' } );
			if ( ! field.allow_neg ) {
				inp.min = 0;
			}
			inp.value = null == v[ s[ 0 ] ] ? '' : v[ s[ 0 ] ];
			inp.addEventListener( 'input', function () {
				if ( linked ) {
					[ 't', 'r', 'b', 'l' ].forEach( function ( k ) {
						v[ k ] = inp.value;
						inputs[ k ].value = inp.value;
					} );
				} else {
					v[ s[ 0 ] ] = inp.value;
				}
				push( true );
			} );
			inputs[ s[ 0 ] ] = inp;
			box.appendChild( el( 'span', { 'class': 'lkbb-dims__cell' }, [ inp, el( 'small', { text: t( s[ 1 ] ) } ) ] ) );
		} );
		var link = el( 'button', { type: 'button', 'class': 'lkbb-dims__link' + ( linked ? ' is-on' : '' ), title: t( 'linked' ), 'aria-pressed': linked ? 'true' : 'false', html: svg( '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>', 14 ) } );
		link.addEventListener( 'click', function () {
			linked = ! linked;
			link.classList.toggle( 'is-on', linked );
			link.setAttribute( 'aria-pressed', linked ? 'true' : 'false' );
			if ( linked && '' !== ( v.t || '' ) ) {
				[ 'r', 'b', 'l' ].forEach( function ( k ) {
					v[ k ] = v.t;
					inputs[ k ].value = v.t;
				} );
			}
			push( false );
		} );
		box.appendChild( link );
		var us = el( 'select', { 'class': 'lkbb-unit', 'aria-label': t( 'cssUnit' ) } );
		units.forEach( function ( u ) {
			us.appendChild( el( 'option', { value: u, text: u } ) );
		} );
		us.value = v.u;
		us.addEventListener( 'change', function () {
			v.u = us.value;
			push( false );
		} );
		box.appendChild( us );
		return box;
	};

	// Collapsible group with a summary line.
	function group( summary, build, open ) {
		var box = el( 'div', { 'class': 'lkbb-group' + ( open ? ' is-open' : '' ) } );
		var btn = el( 'button', { type: 'button', 'class': 'lkbb-group__toggle', 'aria-expanded': open ? 'true' : 'false' } );
		btn.appendChild( el( 'span', { 'class': 'lkbb-group__sum', text: summary } ) );
		btn.insertAdjacentHTML( 'beforeend', svg( '<path d="M6 9l6 6 6-6"/>', 14 ) );
		var inner = el( 'div', { 'class': 'lkbb-group__body' } );
		var built = false;
		var toggle = function ( on ) {
			box.classList.toggle( 'is-open', on );
			btn.setAttribute( 'aria-expanded', on ? 'true' : 'false' );
			if ( on && ! built ) {
				built = true;
				build( inner );
			}
		};
		btn.addEventListener( 'click', function () {
			toggle( ! box.classList.contains( 'is-open' ) );
		} );
		box.appendChild( btn );
		box.appendChild( inner );
		if ( open ) {
			toggle( true );
		}
		return box;
	}

	C.types.typography = function ( field, ctx ) {
		var v = obj( ctx.value );
		var inh = obj( ctx.inherited );
		var fontChoices = Object.keys( cfg.fonts || {} ).map( function ( k ) {
			return [ k, cfg.fonts[ k ] ];
		} );
		var parts = [];
		if ( v.family ) {
			parts.push( ( cfg.fonts[ v.family ] || v.family ).split( ',' )[ 0 ] );
		}
		if ( v.size ) {
			parts.push( v.size );
		}
		if ( v.weight ) {
			parts.push( v.weight );
		}
		var summary = parts.length ? parts.join( ' · ' ) : t( 'default' );
		var push = function ( k, val, opts ) {
			if ( null == val || '' === val ) {
				delete v[ k ];
			} else {
				v[ k ] = val;
			}
			ctx.onChange( Object.keys( v ).length ? clone( v ) : undefined, opts || {} );
		};
		return group( summary, function ( inner ) {
			if ( 'desktop' === ctx.device ) {
				inner.appendChild( sub( { type: 'select', label: t( 'family' ), choices: [ [ '', '— ' + t( 'default' ) + ' —' ] ].concat( fontChoices ) }, v.family || '', function ( x ) {
					push( 'family', x );
				} ) );
			}
			inner.appendChild( sub( { type: 'slider', label: t( 'size' ), units: [ 'px', 'em', 'rem', 'vw' ], max: 120 }, v.size || '', function ( x, o ) {
				push( 'size', x, o );
			}, { inherited: inh.size } ) );
			inner.appendChild( sub( { type: 'select', label: t( 'weight' ), choices: [ [ '', '— ' + t( 'default' ) + ' —' ], [ '300', '300 Light' ], [ '400', '400 Normal' ], [ '500', '500 Medium' ], [ '600', '600 Semi-bold' ], [ '700', '700 Bold' ], [ '800', '800 Extra-bold' ], [ '900', '900 Black' ] ] }, v.weight || '', function ( x ) {
				push( 'weight', x );
			} ) );
			inner.appendChild( sub( { type: 'slider', label: t( 'lineHeight' ), units: [ '', 'px', 'em' ], max: 3, step: 0.05 }, v.lh || '', function ( x, o ) {
				push( 'lh', x, o );
			}, { inherited: inh.lh } ) );
			inner.appendChild( sub( { type: 'slider', label: t( 'letter' ), units: [ 'px', 'em' ], min: -5, max: 20, step: 0.1 }, v.ls || '', function ( x, o ) {
				push( 'ls', x, o );
			} ) );
			if ( 'desktop' === ctx.device ) {
				inner.appendChild( sub( { type: 'select', label: t( 'transform' ), choices: [ [ '', '— ' + t( 'default' ) + ' —' ], [ 'none', 'Aa' ], [ 'uppercase', 'AA' ], [ 'lowercase', 'aa' ], [ 'capitalize', 'Aa Bb' ] ] }, v.transform || '', function ( x ) {
					push( 'transform', x );
				} ) );
				inner.appendChild( sub( { type: 'select', label: t( 'fontStyle' ), choices: [ [ '', '— ' + t( 'default' ) + ' —' ], [ 'normal', 'Normal' ], [ 'italic', 'Italic' ] ] }, v.style || '', function ( x ) {
					push( 'style', x );
				} ) );
				inner.appendChild( sub( { type: 'select', label: t( 'decoration' ), choices: [ [ '', '— ' + t( 'default' ) + ' —' ], [ 'none', t( 'none' ) ], [ 'underline', 'Underline' ], [ 'line-through', 'Line-through' ] ] }, v.decoration || '', function ( x ) {
					push( 'decoration', x );
				} ) );
			}
		}, false );
	};

	C.types.background = function ( field, ctx ) {
		var v = obj( ctx.value );
		var box = el( 'div', { 'class': 'lkbb-bg' } );
		var push = function ( k, val, opts ) {
			if ( null == val || '' === val || ( 'object' === typeof val && ! Object.keys( val ).length ) ) {
				delete v[ k ];
			} else {
				v[ k ] = val;
			}
			var keys = Object.keys( v ).filter( function ( x ) {
				return 'type' !== x;
			} );
			ctx.onChange( keys.length ? clone( v ) : undefined, opts || {} );
		};
		var render = function () {
			box.innerHTML = '';
			var tabs = el( 'div', { 'class': 'lkbb-choose lkbb-choose--small' } );
			[ [ 'classic', t( 'classic' ) ], [ 'gradient', t( 'gradient' ) ] ].forEach( function ( c ) {
				var on = ( v.type || 'classic' ) === c[ 0 ];
				var b = el( 'button', { type: 'button', 'class': 'lkbb-choose__btn' + ( on ? ' is-on' : '' ), text: c[ 1 ] } );
				b.addEventListener( 'click', function () {
					v.type = c[ 0 ];
					push( 'type', c[ 0 ] );
					render();
				} );
				tabs.appendChild( b );
			} );
			box.appendChild( tabs );
			box.appendChild( sub( { type: 'color', label: t( 'color' ) }, v.color || '', function ( x, o ) {
				push( 'color', x, o );
			} ) );
			if ( 'gradient' === v.type ) {
				box.appendChild( sub( { type: 'slider', label: t( 'color' ) + ' %', units: [ '' ], max: 100 }, null != v.stop1 ? String( v.stop1 ) : '', function ( x, o ) {
					push( 'stop1', '' === x ? '' : parseInt( x, 10 ), o );
				} ) );
				box.appendChild( sub( { type: 'color', label: t( 'color2' ) }, v.color2 || '', function ( x, o ) {
					push( 'color2', x, o );
				} ) );
				box.appendChild( sub( { type: 'slider', label: t( 'color2' ) + ' %', units: [ '' ], max: 100 }, null != v.stop2 ? String( v.stop2 ) : '', function ( x, o ) {
					push( 'stop2', '' === x ? '' : parseInt( x, 10 ), o );
				} ) );
				box.appendChild( sub( { type: 'select', label: t( 'type' ), choices: [ [ 'linear', t( 'linear' ) ], [ 'radial', t( 'radial' ) ] ], 'default': 'linear' }, v.gtype || 'linear', function ( x ) {
					push( 'gtype', 'radial' === x ? 'radial' : '' );
				} ) );
				box.appendChild( sub( { type: 'slider', label: t( 'angle' ), units: [ '' ], max: 360 }, null != v.angle ? String( v.angle ) : '', function ( x, o ) {
					push( 'angle', '' === x ? '' : parseInt( x, 10 ), o );
				} ) );
				return;
			}
			box.appendChild( sub( { type: 'image', label: t( 'image' ) }, v.image || {}, function ( x ) {
				push( 'image', x );
				render();
			} ) );
			if ( v.image && v.image.url ) {
				box.appendChild( sub( { type: 'select', label: t( 'position' ), choices: ( cfg.bgPositions || [] ).map( function ( p ) {
					return [ p, p ];
				} ), 'default': 'center center' }, v.position || 'center center', function ( x ) {
					push( 'position', x );
				} ) );
				box.appendChild( sub( { type: 'select', label: t( 'bgSize' ), choices: [ [ 'cover', 'Cover' ], [ 'contain', 'Contain' ], [ 'auto', 'Auto' ] ], 'default': 'cover' }, v.size || 'cover', function ( x ) {
					push( 'size', x );
				} ) );
				box.appendChild( sub( { type: 'select', label: t( 'repeat' ), choices: [ [ 'no-repeat', 'No' ], [ 'repeat', 'Yes' ], [ 'repeat-x', '↔' ], [ 'repeat-y', '↕' ] ], 'default': 'no-repeat' }, v.repeat || 'no-repeat', function ( x ) {
					push( 'repeat', x );
				} ) );
				box.appendChild( sub( { type: 'switch', label: t( 'fixed' ) }, 'fixed' === v.attachment, function ( x ) {
					push( 'attachment', x ? 'fixed' : '' );
				} ) );
			}
		};
		render();
		return box;
	};

	C.types.border = function ( field, ctx ) {
		var v = obj( ctx.value );
		var box = el( 'div', { 'class': 'lkbb-border' } );
		var push = function ( opts ) {
			ctx.onChange( v.style ? clone( v ) : undefined, opts || {} );
		};
		var render = function () {
			box.innerHTML = '';
			box.appendChild( sub( { type: 'select', label: t( 'borderStyle' ), choices: [ [ '', '— ' + t( 'default' ) + ' —' ], [ 'none', t( 'none' ) ], [ 'solid', 'Solid' ], [ 'dashed', 'Dashed' ], [ 'dotted', 'Dotted' ], [ 'double', 'Double' ] ] }, v.style || '', function ( x ) {
				v.style = x;
				if ( x && 'none' !== x && ! v.width ) {
					v.width = { t: '1', r: '1', b: '1', l: '1', u: 'px', linked: true };
				}
				push();
				render();
			} ) );
			if ( v.style && 'none' !== v.style ) {
				box.appendChild( sub( { type: 'dims', label: t( 'width' ), units: [ 'px' ] }, v.width || {}, function ( x, o ) {
					v.width = x;
					push( o );
				} ) );
				box.appendChild( sub( { type: 'color', label: t( 'color' ) }, v.color || '', function ( x, o ) {
					v.color = x;
					push( o );
				} ) );
			}
		};
		render();
		return box;
	};

	function shadowType( withSpread ) {
		return function ( field, ctx ) {
			var v = obj( ctx.value );
			var box = el( 'div', { 'class': 'lkbb-shadow' } );
			var push = function ( opts ) {
				ctx.onChange( v.on ? clone( v ) : undefined, opts || {} );
			};
			var render = function () {
				box.innerHTML = '';
				box.appendChild( sub( { type: 'switch', label: t( 'shadowOn' ) }, !! v.on, function ( x ) {
					v.on = x;
					if ( x && null == v.y ) {
						v.x = '0';
						v.y = withSpread ? '8' : '1';
						v.blur = withSpread ? '24' : '2';
						v.spread = withSpread ? '-4' : '';
						v.color = withSpread ? 'rgba(16,24,40,0.16)' : 'rgba(0,0,0,0.3)';
					}
					push();
					render();
				} ) );
				if ( ! v.on ) {
					return;
				}
				var keys = withSpread ? [ [ 'x', 'X' ], [ 'y', 'Y' ], [ 'blur', t( 'blur' ) ], [ 'spread', t( 'spread' ) ] ] : [ [ 'x', 'X' ], [ 'y', 'Y' ], [ 'blur', t( 'blur' ) ] ];
				keys.forEach( function ( k ) {
					box.appendChild( sub( { type: 'slider', label: k[ 1 ], units: [ 'px' ], min: 'blur' === k[ 0 ] ? 0 : -50, max: 'blur' === k[ 0 ] ? 100 : 50 }, null != v[ k[ 0 ] ] && '' !== v[ k[ 0 ] ] ? v[ k[ 0 ] ] + 'px' : '', function ( x, o ) {
						v[ k[ 0 ] ] = String( x ).replace( 'px', '' );
						push( o );
					} ) );
				} );
				box.appendChild( sub( { type: 'color', label: t( 'color' ) }, v.color || '', function ( x, o ) {
					v.color = x;
					push( o );
				} ) );
				if ( withSpread ) {
					box.appendChild( sub( { type: 'switch', label: t( 'inset' ) }, !! v.inset, function ( x ) {
						v.inset = x;
						push();
					} ) );
				}
			};
			render();
			return box;
		};
	}
	C.types.shadow = shadowType( true );
	C.types.text_shadow = shadowType( false );

	/* ------------------------------------------------------------------ */
	/* Media, links, icons.                                                 */
	/* ------------------------------------------------------------------ */

	C.types.image = function ( field, ctx, id ) {
		var v = obj( ctx.value );
		var box = el( 'div', { 'class': 'lkbb-image' + ( v.url ? ' has-image' : '' ) } );
		var prev = el( 'button', { type: 'button', id: id, 'class': 'lkbb-image__preview', 'aria-label': t( 'chooseImage' ) } );
		if ( v.url ) {
			prev.style.backgroundImage = 'url("' + String( v.url ).replace( /"/g, '%22' ) + '")';
		} else {
			prev.innerHTML = svg( '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 17l-5-5-9 8"/>', 28 ) + '<span>' + C.esc( t( 'chooseImage' ) ) + '</span>';
		}
		var pick = function () {
			if ( ! window.wp || ! wp.media ) {
				var url = window.prompt( t( 'chooseImage' ) + ' (URL)', v.url || '' );
				if ( url ) {
					ctx.onChange( { id: 0, url: url } );
				}
				return;
			}
			var frame = wp.media( { title: t( 'chooseImage' ), library: { type: 'image' }, multiple: false } );
			frame.on( 'select', function () {
				var a = frame.state().get( 'selection' ).first().toJSON();
				var url = a.sizes && a.sizes.large ? a.sizes.large.url : a.url;
				ctx.onChange( { id: a.id, url: a.sizes && a.sizes.full ? a.sizes.full.url : url } );
			} );
			frame.open();
		};
		prev.addEventListener( 'click', pick );
		box.appendChild( prev );
		if ( v.url ) {
			var acts = el( 'div', { 'class': 'lkbb-image__acts' } );
			var rep = el( 'button', { type: 'button', 'class': 'button button-small', text: t( 'replace' ) } );
			rep.addEventListener( 'click', pick );
			var rm = el( 'button', { type: 'button', 'class': 'button button-small', text: t( 'remove2' ) } );
			rm.addEventListener( 'click', function () {
				ctx.onChange( {} );
			} );
			acts.appendChild( rep );
			acts.appendChild( rm );
			box.appendChild( acts );
		}
		return box;
	};

	C.types.url = function ( field, ctx, id ) {
		var v = obj( ctx.value );
		var box = el( 'div', { 'class': 'lkbb-url' } );
		var push = function ( live ) {
			ctx.onChange( clone( v ), { live: live } );
		};
		if ( field.dynamic && field.dynamic.length ) {
			var sel = el( 'select', { 'class': 'lkbb-input', 'aria-label': t( 'linkTo' ) } );
			sel.appendChild( el( 'option', { value: '', text: t( 'customUrl' ) } ) );
			field.dynamic.forEach( function ( d ) {
				sel.appendChild( el( 'option', { value: d[ 0 ], text: d[ 1 ] } ) );
			} );
			sel.value = v.dynamic || '';
			sel.addEventListener( 'change', function () {
				v.dynamic = sel.value;
				inp.hidden = '' !== sel.value;
				push( false );
			} );
			box.appendChild( sel );
		}
		var inp = el( 'input', { type: 'url', id: id, 'class': 'lkbb-input', placeholder: 'https://' } );
		inp.value = v.url || '';
		inp.hidden = !! v.dynamic;
		inp.addEventListener( 'input', function () {
			v.url = inp.value;
			push( true );
		} );
		box.appendChild( inp );
		var opts = el( 'div', { 'class': 'lkbb-url__opts' } );
		[ [ 'blank', t( 'openNewTab' ) ], [ 'nofollow', t( 'nofollow' ) ] ].forEach( function ( o ) {
			var cb = el( 'input', { type: 'checkbox' } );
			cb.checked = !! v[ o[ 0 ] ];
			cb.addEventListener( 'change', function () {
				v[ o[ 0 ] ] = cb.checked;
				push( false );
			} );
			opts.appendChild( el( 'label', {}, [ cb, ' ' + o[ 1 ] ] ) );
		} );
		box.appendChild( opts );
		return box;
	};

	C.types.icon = function ( field, ctx, id ) {
		var v = null == ctx.value ? '' : String( ctx.value );
		var btn = el( 'button', { type: 'button', id: id, 'class': 'lkbb-icon-pick', html: ( v ? C.icon( v, 18 ) : '' ) + '<span>' + C.esc( v || t( 'noIcon' ) ) + '</span>' } );
		btn.addEventListener( 'click', function () {
			if ( openPop && openPop.__owner === btn ) {
				closePop();
				return;
			}
			closePop();
			var pop = el( 'div', { 'class': 'lkbb-pop lkbb-icon-pop' } );
			pop.__owner = btn;
			var none = el( 'button', { type: 'button', 'class': 'lkbb-icon-cell' + ( '' === v ? ' is-on' : '' ), title: t( 'noIcon' ), text: '∅' } );
			none.addEventListener( 'click', function () {
				ctx.onChange( '' );
				closePop();
			} );
			pop.appendChild( none );
			Object.keys( cfg.icons || {} ).forEach( function ( k ) {
				var b = el( 'button', { type: 'button', 'class': 'lkbb-icon-cell' + ( k === v ? ' is-on' : '' ), title: k, html: C.icon( k, 18 ) } );
				b.addEventListener( 'click', function () {
					ctx.onChange( k );
					closePop();
				} );
				pop.appendChild( b );
			} );
			document.body.appendChild( pop );
			var r = btn.getBoundingClientRect();
			pop.style.top = Math.min( window.innerHeight - pop.offsetHeight - 8, r.bottom + 6 ) + 'px';
			pop.style.left = Math.max( 8, r.left ) + 'px';
			openPop = pop;
		} );
		return btn;
	};

	/* ------------------------------------------------------------------ */
	/* Lists.                                                               */
	/* ------------------------------------------------------------------ */

	// Reorder rows of a list with the pointer (handle = .lkbb-handle).
	function sortableList( list, onDone ) {
		list.addEventListener( 'pointerdown', function ( e ) {
			var handle = e.target.closest( '.lkbb-handle' );
			if ( ! handle || 0 !== e.button ) {
				return;
			}
			var row = handle.closest( '[data-row]' );
			if ( ! row ) {
				return;
			}
			e.preventDefault();
			row.classList.add( 'is-dragging' );
			handle.setPointerCapture( e.pointerId );
			var move = function ( ev ) {
				var rows = Array.prototype.slice.call( list.querySelectorAll( ':scope > [data-row]' ) );
				for ( var i = 0; i < rows.length; i++ ) {
					var r = rows[ i ].getBoundingClientRect();
					if ( rows[ i ] !== row && ev.clientY > r.top && ev.clientY < r.bottom ) {
						if ( ev.clientY < r.top + r.height / 2 ) {
							list.insertBefore( row, rows[ i ] );
						} else {
							list.insertBefore( row, rows[ i ].nextSibling );
						}
						break;
					}
				}
			};
			var up = function () {
				row.classList.remove( 'is-dragging' );
				handle.removeEventListener( 'pointermove', move );
				handle.removeEventListener( 'pointerup', up );
				handle.removeEventListener( 'pointercancel', up );
				onDone();
			};
			handle.addEventListener( 'pointermove', move );
			handle.addEventListener( 'pointerup', up );
			handle.addEventListener( 'pointercancel', up );
		} );
	}
	C.sortableList = sortableList;
	var HANDLE = '<path d="M9 5h.01M15 5h.01M9 12h.01M15 12h.01M9 19h.01M15 19h.01" stroke-width="3"/>';

	C.types.sortable = function ( field, ctx, id ) {
		var chosen = Array.isArray( ctx.value ) ? ctx.value.slice() : null;
		var all = ( field.choices || [] ).map( function ( c ) {
			return c[ 0 ];
		} );
		var label = {};
		( field.choices || [] ).forEach( function ( c ) {
			label[ c[ 0 ] ] = c[ 1 ];
		} );
		var box = el( 'div', { 'class': 'lkbb-sortable', id: id } );
		if ( field.inherit && null === chosen ) {
			box.appendChild( el( 'p', { 'class': 'lkbb-ctl__help', text: t( 'default' ) + ' – ' + ( ctx.inheritedLabel || '' ) } ) );
		}
		var order = ( chosen || [] ).concat( all.filter( function ( k ) {
			return ! chosen || chosen.indexOf( k ) < 0;
		} ) );
		var list = el( 'ul', { 'class': 'lkbb-sortlist' } );
		var collect = function () {
			var out = [];
			list.querySelectorAll( '[data-row]' ).forEach( function ( row ) {
				if ( row.querySelector( 'input' ).checked ) {
					out.push( row.getAttribute( 'data-row' ) );
				}
			} );
			ctx.onChange( out );
		};
		order.forEach( function ( k ) {
			var cb = el( 'input', { type: 'checkbox' } );
			cb.checked = !! chosen && chosen.indexOf( k ) > -1;
			cb.addEventListener( 'change', collect );
			list.appendChild( el( 'li', { 'data-row': k, 'class': 'lkbb-sortlist__row' }, [ el( 'span', { 'class': 'lkbb-handle', html: svg( HANDLE, 16 ), title: t( 'move' ) } ), el( 'label', {}, [ cb, ' ' + ( label[ k ] || k ) ] ) ] ) );
		} );
		sortableList( list, collect );
		box.appendChild( list );
		return box;
	};

	C.types.checklist = function ( field, ctx, id ) {
		var chosen = Array.isArray( ctx.value ) ? ctx.value.slice() : [];
		var box = el( 'div', { 'class': 'lkbb-checklist', id: id } );
		( field.choices || [] ).forEach( function ( c ) {
			var cb = el( 'input', { type: 'checkbox', value: c[ 0 ] } );
			cb.checked = chosen.indexOf( c[ 0 ] ) > -1;
			cb.addEventListener( 'change', function () {
				var out = [];
				box.querySelectorAll( 'input:checked' ).forEach( function ( x ) {
					out.push( x.value );
				} );
				ctx.onChange( out );
			} );
			box.appendChild( el( 'label', {}, [ cb, ' ' + c[ 1 ] ] ) );
		} );
		return box;
	};

	C.types.query = function ( field, ctx, id ) {
		var ids = Array.isArray( ctx.value ) ? ctx.value.map( Number ) : [];
		var labels = {};
		var box = el( 'div', { 'class': 'lkbb-query' } );
		var chips = el( 'div', { 'class': 'lkbb-chips' } );
		var inp = el( 'input', { type: 'search', id: id, 'class': 'lkbb-input', placeholder: t( 'searchHere' ), autocomplete: 'off' } );
		var results = el( 'ul', { 'class': 'lkbb-query__results', hidden: true } );
		var drawChips = function () {
			chips.innerHTML = '';
			ids.forEach( function ( x ) {
				var chip = el( 'span', { 'class': 'lkbb-chip' }, [ labels[ x ] || '#' + x ] );
				var rm = el( 'button', { type: 'button', 'aria-label': t( 'remove2' ), text: '×' } );
				rm.addEventListener( 'click', function () {
					ids = ids.filter( function ( y ) {
						return y !== x;
					} );
					drawChips();
					ctx.onChange( ids.slice() );
				} );
				chip.appendChild( rm );
				chips.appendChild( chip );
			} );
		};
		var api = function ( params ) {
			var url = cfg.rest + 'search?' + Object.keys( params ).map( function ( k ) {
				return k + '=' + encodeURIComponent( params[ k ] );
			} ).join( '&' );
			return fetch( url, { credentials: 'same-origin', headers: { 'X-WP-Nonce': cfg.nonce } } ).then( function ( r ) {
				return r.json();
			} );
		};
		if ( ids.length ) {
			api( { what: field.source, ids: ids.join( ',' ) } ).then( function ( list ) {
				( list || [] ).forEach( function ( r ) {
					labels[ r.id ] = r.label;
				} );
				drawChips();
			} );
		}
		var timer = null;
		var search = function () {
			api( { what: field.source, q: inp.value } ).then( function ( list ) {
				results.innerHTML = '';
				( list || [] ).forEach( function ( r ) {
					labels[ r.id ] = r.label;
					var li = el( 'li', {}, [ el( 'button', { type: 'button', text: r.label + ( r.note ? ' (' + r.note + ')' : '' ) } ) ] );
					li.firstChild.addEventListener( 'mousedown', function ( e ) {
						e.preventDefault();
						if ( ids.indexOf( r.id ) < 0 ) {
							ids.push( r.id );
							drawChips();
							ctx.onChange( ids.slice() );
						}
						inp.value = '';
						results.hidden = true;
					} );
					results.appendChild( li );
				} );
				results.hidden = ! list || ! list.length;
			} );
		};
		inp.addEventListener( 'input', function () {
			clearTimeout( timer );
			timer = setTimeout( search, 250 );
		} );
		inp.addEventListener( 'focus', search );
		inp.addEventListener( 'blur', function () {
			setTimeout( function () {
				results.hidden = true;
			}, 150 );
		} );
		drawChips();
		box.appendChild( chips );
		box.appendChild( inp );
		box.appendChild( results );
		return box;
	};

	C.types.repeater = function ( field, ctx, id ) {
		var rows = Array.isArray( ctx.value ) ? clone( ctx.value ) : [];
		var box = el( 'div', { 'class': 'lkbb-repeater', id: id } );
		var list = el( 'ul', { 'class': 'lkbb-replist' } );
		var openIndex = -1;
		var push = function ( live ) {
			ctx.onChange( clone( rows ), { live: live } );
		};
		var draw = function () {
			list.innerHTML = '';
			rows.forEach( function ( row, i ) {
				var li = el( 'li', { 'class': 'lkbb-reprow' + ( openIndex === i ? ' is-open' : '' ), 'data-row': String( i ) } );
				var title = row[ field.title_field ] || ( t( 'item' ) + ' ' + ( i + 1 ) );
				var head = el( 'div', { 'class': 'lkbb-reprow__head' } );
				head.appendChild( el( 'span', { 'class': 'lkbb-handle', html: svg( HANDLE, 16 ) } ) );
				var tbtn = el( 'button', { type: 'button', 'class': 'lkbb-reprow__title', text: title } );
				tbtn.addEventListener( 'click', function () {
					openIndex = openIndex === i ? -1 : i;
					draw();
				} );
				head.appendChild( tbtn );
				var dup = el( 'button', { type: 'button', 'class': 'lkbb-iconbtn lkbb-iconbtn--sm', title: t( 'duplicate' ), html: svg( '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>', 14 ) } );
				dup.addEventListener( 'click', function () {
					rows.splice( i + 1, 0, clone( row ) );
					push();
					draw();
				} );
				var rm = el( 'button', { type: 'button', 'class': 'lkbb-iconbtn lkbb-iconbtn--sm', title: t( 'remove2' ), html: svg( '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>', 14 ) } );
				rm.addEventListener( 'click', function () {
					rows.splice( i, 1 );
					openIndex = -1;
					push();
					draw();
				} );
				head.appendChild( dup );
				head.appendChild( rm );
				li.appendChild( head );
				if ( openIndex === i ) {
					var body = el( 'div', { 'class': 'lkbb-reprow__body' } );
					( field.fields || [] ).forEach( function ( sf ) {
						body.appendChild( sub( sf, row[ sf.key ], function ( v, o ) {
							row[ sf.key ] = v;
							if ( sf.key === field.title_field ) {
								tbtn.textContent = v || ( t( 'item' ) + ' ' + ( i + 1 ) );
							}
							push( o && o.live );
						} ) );
					} );
					li.appendChild( body );
				}
				list.appendChild( li );
			} );
		};
		sortableList( list, function () {
			var next = [];
			list.querySelectorAll( ':scope > [data-row]' ).forEach( function ( li ) {
				next.push( rows[ parseInt( li.getAttribute( 'data-row' ), 10 ) ] );
			} );
			rows = next;
			openIndex = -1;
			push();
			draw();
		} );
		var add = el( 'button', { type: 'button', 'class': 'button lkbb-repeater__add', text: '+ ' + t( 'addItem' ) } );
		add.addEventListener( 'click', function () {
			var row = {};
			( field.fields || [] ).forEach( function ( sf ) {
				if ( null != sf[ 'default' ] ) {
					row[ sf.key ] = clone( sf[ 'default' ] );
				}
			} );
			row[ field.title_field || 'text' ] = t( 'item' ) + ' ' + ( rows.length + 1 );
			rows.push( row );
			openIndex = rows.length - 1;
			push();
			draw();
		} );
		draw();
		box.appendChild( list );
		box.appendChild( add );
		return box;
	};

	/* ------------------------------------------------------------------ */
	/* Rich text (Text editor widget).                                      */
	/* ------------------------------------------------------------------ */

	C.types.wysiwyg = function ( field, ctx, id ) {
		var box = el( 'div', { 'class': 'lkbb-rte' } );
		var bar = el( 'div', { 'class': 'lkbb-rte__bar', role: 'toolbar' } );
		var area = el( 'div', { 'class': 'lkbb-rte__area', id: id, contenteditable: 'true', role: 'textbox', 'aria-multiline': 'true' } );
		area.innerHTML = null == ctx.value ? '' : String( ctx.value );
		var cmds = [
			[ 'bold', '<path d="M7 5h6a3.5 3.5 0 0 1 0 7H7zM7 12h7a3.5 3.5 0 0 1 0 7H7z"/>' ],
			[ 'italic', '<path d="M10 5h8M6 19h8M14 5l-4 14"/>' ],
			[ 'underline', '<path d="M7 4v7a5 5 0 0 0 10 0V4M5 20h14"/>' ],
			[ 'insertUnorderedList', '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>' ],
			[ 'insertOrderedList', '<path d="M10 6h10M10 12h10M10 18h10M4 4v4M3 16h3l-3 4h3"/>' ],
			[ 'h3', '<path d="M4 5v14M12 5v14M4 12h8M16 9h4l-2 3a2.5 2.5 0 1 1-2 4"/>' ],
			[ 'createLink', '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>' ],
			[ 'removeFormat', '<path d="M5 5h14M10 5l-3 14M14 5l2 6M4 20L20 4"/>' ]
		];
		cmds.forEach( function ( c ) {
			var b = el( 'button', { type: 'button', 'class': 'lkbb-rte__btn', title: c[ 0 ], html: svg( c[ 1 ], 16 ) } );
			b.addEventListener( 'mousedown', function ( e ) {
				e.preventDefault();
			} );
			b.addEventListener( 'click', function () {
				area.focus();
				if ( 'createLink' === c[ 0 ] ) {
					var url = window.prompt( 'URL', 'https://' );
					if ( url ) {
						document.execCommand( 'createLink', false, url );
					}
				} else if ( 'h3' === c[ 0 ] ) {
					document.execCommand( 'formatBlock', false, 'h3' );
				} else {
					document.execCommand( c[ 0 ], false, null );
				}
				ctx.onChange( area.innerHTML, { live: true } );
			} );
			bar.appendChild( b );
		} );
		area.addEventListener( 'input', function () {
			ctx.onChange( area.innerHTML, { live: true } );
		} );
		area.addEventListener( 'paste', function ( e ) {
			// Paste as plain text to keep the markup clean.
			e.preventDefault();
			var text = ( e.clipboardData || window.clipboardData ).getData( 'text/plain' );
			document.execCommand( 'insertText', false, text );
		} );
		box.appendChild( bar );
		box.appendChild( area );
		return box;
	};

	C.esc = function ( s ) {
		return String( null == s ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	};
}() );
