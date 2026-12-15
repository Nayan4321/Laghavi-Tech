/**
 * Sabdah Design screen: controls, presets, live preview, save.
 */
( function ( $ ) {
	'use strict';

	var cfg = window.sabdahDesign;
	if ( ! cfg ) {
		return;
	}

	var form = document.getElementById( 'sabdah-design' );
	var iframe = document.getElementById( 'sabdah-pv-iframe' );
	var stage = document.querySelector( '.sabdah-pv__stage' );
	var toast = document.getElementById( 'sabdah-toast' );
	var saveBtn = document.getElementById( 'sabdah-design-save' );
	var cssArea = document.getElementById( 'sabdah-custom-css' );
	var presetInput = document.getElementById( 'sabdah-design-preset' );

	var state = {
		preset: cfg.design.preset,
		values: clone( cfg.design.values ),
		customCss: cfg.design.customCss || ''
	};
	var saved = snapshot();
	var view = { bg: 'light', state: 'normal' };
	var frameReady = false;
	var cssTimer = null;
	var cssSeq = 0;
	var lastCss = null;
	var silent = false;
	var toastTimer = null;
	var undoState = null;

	function clone( o ) {
		return JSON.parse( JSON.stringify( o ) );
	}

	function snapshot() {
		return JSON.stringify( { p: state.preset, v: state.values, c: state.customCss } );
	}

	function presetValue( key ) {
		var p = cfg.presets[ state.preset ] || cfg.presets[ 'default' ];
		return p[ key ];
	}

	function norm( v ) {
		return String( v || '' ).replace( /\s+/g, '' ).toLowerCase();
	}

	function ctl( key ) {
		return form.querySelector( '.sabdah-ctl[data-key="' + key + '"]' );
	}

	/* ---------- Colour helpers ---------- */

	function parseColor( v ) {
		v = String( v || '' ).trim().toLowerCase();
		var m;
		if ( 'transparent' === v ) {
			return { hex: '#ffffff', a: 0 };
		}
		if ( ( m = v.match( /^#([0-9a-f]{3,8})$/ ) ) ) {
			var h = m[ 1 ];
			var a = 1;
			if ( 3 === h.length || 4 === h.length ) {
				if ( 4 === h.length ) {
					a = parseInt( h[ 3 ] + h[ 3 ], 16 ) / 255;
				}
				h = h[ 0 ] + h[ 0 ] + h[ 1 ] + h[ 1 ] + h[ 2 ] + h[ 2 ];
			} else if ( 8 === h.length ) {
				a = parseInt( h.slice( 6, 8 ), 16 ) / 255;
				h = h.slice( 0, 6 );
			}
			return { hex: '#' + h.slice( 0, 6 ), a: a };
		}
		if ( ( m = v.match( /^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*(?:,\s*([\d.]+)\s*)?\)$/ ) ) ) {
			var hex = '#' + [ m[ 1 ], m[ 2 ], m[ 3 ] ].map( function ( n ) {
				return ( '0' + Math.min( 255, parseInt( n, 10 ) ).toString( 16 ) ).slice( -2 );
			} ).join( '' );
			return { hex: hex, a: undefined === m[ 4 ] ? 1 : Math.max( 0, Math.min( 1, parseFloat( m[ 4 ] ) ) ) };
		}
		return { hex: '#000000', a: 1 };
	}

	function composeColor( hex, a ) {
		if ( a >= 1 ) {
			return hex;
		}
		var r = parseInt( hex.slice( 1, 3 ), 16 );
		var g = parseInt( hex.slice( 3, 5 ), 16 );
		var b = parseInt( hex.slice( 5, 7 ), 16 );
		return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + ( Math.round( a * 100 ) / 100 ) + ')';
	}

	/* ---------- Controls ---------- */

	function initColor( input ) {
		var key = input.closest( '.sabdah-ctl' ).getAttribute( 'data-key' );
		var alpha = '1' === input.getAttribute( 'data-alpha' );
		var proxy = document.createElement( 'input' );
		proxy.type = 'text';
		proxy.className = 'sabdah-color-proxy';
		proxy.id = input.id;
		input.removeAttribute( 'id' );
		input.type = 'hidden';
		input.parentNode.insertBefore( proxy, input );
		var c = parseColor( input.value );
		proxy.value = c.hex;

		var range = null;
		$( proxy ).wpColorPicker( {
			hide: true,
			palettes: [ '#ffffff', '#f4f5f9', '#d8dbe5', '#1d2333', '#5b3df5', '#0f9d58', '#c62828', '#e07a98' ],
			change: function ( e, ui ) {
				if ( silent ) {
					return;
				}
				var hex = ui.color.toString();
				if ( range && '0' === range.value ) {
					/* A colour was picked while fully see-through: make it visible. */
					range.value = 100;
					range.parentNode.querySelector( 'output' ).textContent = '100%';
				}
				var a = range ? parseInt( range.value, 10 ) / 100 : 1;
				setValue( key, composeColor( hex, a ), true );
			},
			clear: function () {
				setValue( key, presetValue( key ) );
			}
		} );
		var wrap = proxy.closest( '.wp-picker-container' );
		wrap.classList.add( 'sabdah-picker' );
		var result = wrap.querySelector( '.wp-color-result' );
		if ( result ) {
			result.setAttribute( 'aria-label', ( input.closest( '.sabdah-ctl' ).querySelector( '.sabdah-ctl__label' ) || {} ).textContent || '' );
		}
		var clearBtn = wrap.querySelector( '.wp-picker-clear, .wp-picker-default' );
		if ( clearBtn ) {
			clearBtn.value = cfg.i18n.resetValue;
			clearBtn.setAttribute( 'aria-label', cfg.i18n.resetValue );
		}
		if ( alpha ) {
			var holder = wrap.querySelector( '.wp-picker-holder' );
			var row = document.createElement( 'div' );
			row.className = 'sabdah-alpha';
			row.innerHTML = '<label><span>' + cfg.i18n.opacity + '</span><input type="range" min="0" max="100" step="1"><output></output></label>';
			holder.appendChild( row );
			range = row.querySelector( 'input' );
			range.value = Math.round( c.a * 100 );
			row.querySelector( 'output' ).textContent = range.value + '%';
			range.addEventListener( 'input', function () {
				row.querySelector( 'output' ).textContent = range.value + '%';
				var hex = $( proxy ).wpColorPicker( 'color' ) || parseColor( input.value ).hex;
				setValue( key, composeColor( hex, parseInt( range.value, 10 ) / 100 ), true );
			} );
		}
		input._sabdahSync = function ( v ) {
			var p = parseColor( v );
			silent = true;
			$( proxy ).wpColorPicker( 'color', p.hex );
			silent = false;
			if ( range ) {
				range.value = Math.round( p.a * 100 );
				range.parentNode.querySelector( 'output' ).textContent = range.value + '%';
			}
			paintSwatch( wrap, v );
		};
		paintSwatch( wrap, input.value );
	}

	function paintSwatch( wrap, v ) {
		var btn = wrap.querySelector( '.wp-color-result' );
		if ( btn ) {
			btn.style.setProperty( '--sabdah-swatch', v );
			btn.style.backgroundColor = '';
			var txt = btn.querySelector( '.wp-color-result-text' );
			if ( txt ) {
				var p = parseColor( v );
				txt.textContent = 'transparent' === String( v ).toLowerCase() ? 'transparent' : p.hex + ( p.a < 1 ? ' · ' + Math.round( p.a * 100 ) + '%' : '' );
			}
		}
	}

	function initSize( box ) {
		var key = box.closest( '.sabdah-ctl' ).getAttribute( 'data-key' );
		var range = box.querySelector( '.sabdah-size__range' );
		var num = box.querySelector( '.sabdah-size__num' );
		var unitSel = box.querySelector( 'select.sabdah-size__unit' );
		var hidden = box.querySelector( '.sabdah-size__value' );
		var max = parseFloat( box.getAttribute( 'data-max' ) );
		var min = parseFloat( box.getAttribute( 'data-min' ) );
		var step = parseFloat( box.getAttribute( 'data-step' ) ) || 1;

		function unit() {
			return unitSel ? unitSel.value : box.querySelector( '.sabdah-size__unit' ).getAttribute( 'data-unit' );
		}
		function limits( u ) {
			if ( '%' === u ) {
				return { min: 0, max: 100, step: 1 };
			}
			if ( 'px' === u ) {
				return { min: min, max: max, step: step };
			}
			return { min: 0, max: Math.round( max / 16 * 100 ) / 100, step: 0.05 };
		}
		function applyLimits() {
			var l = limits( unit() );
			range.min = l.min;
			range.max = l.max;
			range.step = l.step;
			num.max = l.max;
			num.step = l.step;
		}
		function push() {
			var n = parseFloat( num.value );
			if ( isNaN( n ) ) {
				n = 0;
			}
			setValue( key, ( Math.round( n * 1000 ) / 1000 ) + unit(), true );
		}
		range.addEventListener( 'input', function () {
			num.value = range.value;
			push();
		} );
		num.addEventListener( 'input', function () {
			range.value = num.value;
			push();
		} );
		if ( unitSel ) {
			unitSel.addEventListener( 'change', function () {
				var n = parseFloat( num.value ) || 0;
				var from = this.getAttribute( 'data-prev' ) || 'px';
				var to = unitSel.value;
				if ( 'px' === from && ( 'em' === to || 'rem' === to ) ) {
					n = Math.round( n / 16 * 100 ) / 100;
				} else if ( ( 'em' === from || 'rem' === from ) && 'px' === to ) {
					n = Math.round( n * 16 );
				}
				this.setAttribute( 'data-prev', to );
				applyLimits();
				num.value = n;
				range.value = n;
				push();
			} );
			unitSel.setAttribute( 'data-prev', unitSel.value );
		}
		hidden._sabdahSync = function ( v ) {
			var m = String( v ).match( /^(-?[\d.]+)([a-z%]*)$/ );
			if ( ! m ) {
				return;
			}
			if ( unitSel && m[ 2 ] ) {
				unitSel.value = m[ 2 ];
				unitSel.setAttribute( 'data-prev', m[ 2 ] );
			}
			applyLimits();
			num.value = parseFloat( m[ 1 ] );
			range.value = parseFloat( m[ 1 ] );
			paintRange( range );
		};
		range.addEventListener( 'input', function () {
			paintRange( range );
		} );
		applyLimits();
		paintRange( range );
	}

	function paintRange( r ) {
		var pct = ( ( parseFloat( r.value ) - parseFloat( r.min ) ) / ( ( parseFloat( r.max ) - parseFloat( r.min ) ) || 1 ) ) * 100;
		r.style.setProperty( '--sabdah-fill', Math.max( 0, Math.min( 100, pct ) ) + '%' );
	}

	function syncControl( key ) {
		var el = ctl( key );
		if ( ! el ) {
			return;
		}
		var v = state.values[ key ];
		var named = el.querySelectorAll( '[name="vars[' + key + ']"]' );
		named.forEach( function ( input ) {
			if ( 'radio' === input.type ) {
				input.checked = input.value === v;
			} else {
				input.value = v;
				if ( input._sabdahSync ) {
					input._sabdahSync( v );
				}
			}
		} );
	}

	function markChanged( key ) {
		var el = ctl( key );
		if ( el ) {
			el.classList.toggle( 'is-changed', norm( state.values[ key ] ) !== norm( presetValue( key ) ) );
		}
	}

	function updateCounts() {
		form.querySelectorAll( '.sabdah-dgroup' ).forEach( function ( g ) {
			var n = g.querySelectorAll( '.sabdah-ctl.is-changed' ).length;
			var badge = g.querySelector( '.sabdah-dgroup__count' );
			if ( badge ) {
				badge.hidden = ! n;
				badge.textContent = n + ' ' + cfg.i18n.changed;
			}
		} );
	}

	function updateDirty() {
		var dirty = snapshot() !== saved;
		form.classList.toggle( 'is-dirty', dirty );
		saveBtn.classList.toggle( 'is-dirty', dirty );
	}

	function setValue( key, v, fromUi ) {
		state.values[ key ] = v;
		if ( ! fromUi ) {
			syncControl( key );
		} else {
			var el = ctl( key );
			var hidden = el ? el.querySelector( 'input[type="hidden"][name="vars[' + key + ']"]' ) : null;
			if ( hidden ) {
				hidden.value = v;
			}
			if ( el && el.querySelector( '.wp-picker-container' ) ) {
				paintSwatch( el.querySelector( '.wp-picker-container' ), v );
			}
		}
		markChanged( key );
		updateCounts();
		updateDirty();
		pushPreview();
	}

	function applyAll() {
		Object.keys( state.values ).forEach( function ( k ) {
			syncControl( k );
			markChanged( k );
		} );
		presetInput.value = state.preset;
		form.querySelectorAll( '.sabdah-preset' ).forEach( function ( b ) {
			var on = b.getAttribute( 'data-preset' ) === state.preset;
			b.classList.toggle( 'is-selected', on );
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		} );
		var d = document.getElementById( 'sabdah-preset-desc' );
		if ( d && cfg.descs ) {
			d.textContent = cfg.descs[ state.preset ] || '';
		}
		if ( cssArea && cssArea.value !== state.customCss ) {
			cssArea.value = state.customCss;
		}
		updateCounts();
		updateDirty();
		pushPreview();
	}

	/* ---------- Preview ---------- */

	function directVars() {
		var out = {};
		Object.keys( cfg.schema ).forEach( function ( k ) {
			var s = cfg.schema[ k ];
			var v = state.values[ k ];
			if ( undefined === v ) {
				return;
			}
			if ( 'var' === s.out ) {
				out[ '--sabdah-' + k ] = v;
			} else if ( 'map' === s.out && s.map && undefined !== s.map[ v ] ) {
				out[ '--sabdah-' + k ] = s.map[ v ];
			}
		} );
		return out;
	}

	function post( msg ) {
		if ( ! frameReady || ! iframe.contentWindow ) {
			return;
		}
		msg.channel = 'sabdah-design';
		iframe.contentWindow.postMessage( msg, cfg.origin || '*' );
	}

	function designPayload() {
		return JSON.stringify( { preset: state.preset, vars: state.values, customCss: state.customCss } );
	}

	function pushPreview() {
		post( { vars: directVars() } );
		clearTimeout( cssTimer );
		cssTimer = setTimeout( fetchCss, 140 );
	}

	function fetchCss() {
		var seq = ++cssSeq;
		$.post( cfg.ajaxUrl, {
			action: 'sabdah_design_css',
			nonce: cfg.nonce,
			form_id: cfg.formId,
			design: designPayload()
		} ).done( function ( r ) {
			if ( seq !== cssSeq || ! r || ! r.success ) {
				return;
			}
			lastCss = r.data.css;
			post( { css: lastCss } );
		} );
	}

	window.addEventListener( 'message', function ( e ) {
		if ( e.source !== iframe.contentWindow ) {
			return;
		}
		var d = e.data || {};
		if ( 'sabdah-design' === d.channel && d.ready ) {
			frameReady = true;
			stage.classList.remove( 'is-loading' );
			var msg = { bg: view.bg, state: view.state, vars: directVars() };
			if ( null !== lastCss || snapshot() !== saved ) {
				if ( null !== lastCss ) {
					msg.css = lastCss;
				}
				clearTimeout( cssTimer );
				cssTimer = setTimeout( fetchCss, 10 );
			}
			post( msg );
		}
	} );

	function ping() {
		if ( iframe.contentWindow ) {
			iframe.contentWindow.postMessage( { channel: 'sabdah-design', ping: true }, cfg.origin || '*' );
		}
	}
	iframe.addEventListener( 'load', function () {
		stage.classList.remove( 'is-loading' );
		ping();
	} );

	function reloadFrame() {
		frameReady = false;
		stage.classList.add( 'is-loading' );
		var url = cfg.previewUrl + ( document.getElementById( 'sabdah-pv-sample' ).checked ? '&sabdah_sample=1' : '' ) + '&sabdah_bg=' + encodeURIComponent( view.bg );
		iframe.src = url;
	}

	/* ---------- Toast ---------- */

	function showToast( text, withUndo, isError ) {
		clearTimeout( toastTimer );
		toast.querySelector( '.sabdah-toast__text' ).textContent = text;
		var undo = toast.querySelector( '.sabdah-toast__undo' );
		undo.hidden = ! withUndo;
		undo.textContent = cfg.i18n.undo;
		toast.classList.toggle( 'is-error', !! isError );
		toast.hidden = false;
		requestAnimationFrame( function () {
			toast.classList.add( 'is-shown' );
		} );
		toastTimer = setTimeout( function () {
			toast.classList.remove( 'is-shown' );
			setTimeout( function () {
				toast.hidden = true;
			}, 200 );
		}, withUndo ? 6000 : 3200 );
	}

	toast.querySelector( '.sabdah-toast__undo' ).addEventListener( 'click', function () {
		if ( undoState ) {
			state = undoState;
			undoState = null;
			applyAll();
		}
		toast.classList.remove( 'is-shown' );
		toast.hidden = true;
	} );

	/* ---------- Events ---------- */

	form.querySelectorAll( '.sabdah-color' ).forEach( initColor );
	form.querySelectorAll( '.sabdah-size' ).forEach( initSize );

	form.addEventListener( 'change', function ( e ) {
		var t = e.target;
		var m = t.name && t.name.match( /^vars\[([a-z0-9-]+)\]$/ );
		if ( m && ( 'radio' === t.type || 'SELECT' === t.tagName ) ) {
			setValue( m[ 1 ], t.value, true );
		}
	} );

	form.addEventListener( 'click', function ( e ) {
		var reset = e.target.closest( '[data-reset]' );
		if ( reset ) {
			var k = reset.getAttribute( 'data-reset' );
			setValue( k, presetValue( k ) );
			return;
		}
		var preset = e.target.closest( '.sabdah-preset' );
		if ( preset ) {
			var key = preset.getAttribute( 'data-preset' );
			undoState = clone( state );
			state.preset = key;
			state.values = clone( cfg.presets[ key ] );
			applyAll();
			showToast( cfg.i18n.presetApplied + ' ' + ( cfg.labels[ key ] || '' ), true );
			return;
		}
		var toggle = e.target.closest( '.sabdah-dgroup__toggle' );
		if ( toggle ) {
			var g = toggle.closest( '.sabdah-dgroup' );
			var body = g.querySelector( '.sabdah-dgroup__body' );
			var open = 'true' !== toggle.getAttribute( 'aria-expanded' );
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			body.hidden = ! open;
			g.classList.toggle( 'is-open', open );
			try {
				var openGroups = [];
				form.querySelectorAll( '.sabdah-dgroup.is-open' ).forEach( function ( x ) {
					openGroups.push( x.getAttribute( 'data-group' ) );
				} );
				window.localStorage.setItem( 'sabdahDesignOpen', JSON.stringify( openGroups ) );
			} catch ( err ) {}
		}
	} );

	document.getElementById( 'sabdah-design-reset' ).addEventListener( 'click', function () {
		undoState = clone( state );
		state.values = clone( cfg.presets[ state.preset ] );
		applyAll();
		showToast( cfg.i18n.resetDone, true );
	} );

	if ( cssArea ) {
		cssArea.addEventListener( 'input', function () {
			state.customCss = cssArea.value;
			updateDirty();
			clearTimeout( cssTimer );
			cssTimer = setTimeout( fetchCss, 300 );
		} );
		cssArea.addEventListener( 'keydown', function ( e ) {
			if ( 'Tab' === e.key && ! e.shiftKey ) {
				e.preventDefault();
				var s = cssArea.selectionStart;
				cssArea.value = cssArea.value.slice( 0, s ) + '\t' + cssArea.value.slice( cssArea.selectionEnd );
				cssArea.selectionStart = cssArea.selectionEnd = s + 1;
				cssArea.dispatchEvent( new Event( 'input' ) );
			}
		} );
	}

	document.querySelectorAll( '.sabdah-pv__bar [data-device]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			setPressed( b );
			stage.setAttribute( 'data-device', b.getAttribute( 'data-device' ) );
		} );
	} );
	document.querySelectorAll( '.sabdah-pv__bar [data-state]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			setPressed( b );
			view.state = b.getAttribute( 'data-state' );
			post( { state: view.state } );
		} );
	} );
	document.querySelectorAll( '.sabdah-pv__bar [data-bg]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			setPressed( b );
			view.bg = b.getAttribute( 'data-bg' );
			stage.setAttribute( 'data-bg', view.bg );
			post( { bg: view.bg } );
		} );
	} );
	document.getElementById( 'sabdah-pv-sample' ).addEventListener( 'change', reloadFrame );

	function setPressed( b ) {
		b.parentNode.querySelectorAll( 'button' ).forEach( function ( x ) {
			x.classList.toggle( 'is-on', x === b );
			x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' );
		} );
	}

	/* ---------- Save ---------- */

	function formData( action ) {
		var data = $( form ).serializeArray().filter( function ( f ) {
			return 0 !== f.name.indexOf( 'vars[' ) && 'customCss' !== f.name && 'preset' !== f.name;
		} );
		data.push( { name: 'action', value: action } );
		data.push( { name: 'nonce', value: cfg.saveNonce } );
		data.push( { name: 'form_id', value: cfg.formId } );
		data.push( { name: 'preset', value: state.preset } );
		data.push( { name: 'customCss', value: state.customCss } );
		Object.keys( state.values ).forEach( function ( k ) {
			data.push( { name: 'vars[' + k + ']', value: state.values[ k ] } );
		} );
		return $.param( data );
	}

	function save() {
		saveBtn.classList.add( 'is-busy' );
		$.post( cfg.ajaxUrl, formData( 'sabdah_design_save' ) ).done( function ( r ) {
			if ( r && r.success ) {
				saved = snapshot();
				updateDirty();
				showToast( cfg.i18n.saved );
			} else {
				showToast( cfg.i18n.saveError, false, true );
			}
		} ).fail( function () {
			showToast( cfg.i18n.saveError, false, true );
		} ).always( function () {
			saveBtn.classList.remove( 'is-busy' );
		} );
	}

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		var submitter = e.submitter;
		if ( submitter && 'sabdah-design-default' === submitter.id ) {
			if ( ! window.confirm( cfg.i18n.confirmDefault ) ) {
				return;
			}
			$.post( cfg.ajaxUrl, formData( 'sabdah_design_default' ) ).done( function ( r ) {
				showToast( r && r.success ? cfg.i18n.defaultSaved : cfg.i18n.saveError, false, ! ( r && r.success ) );
			} );
			return;
		}
		save();
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( ( e.ctrlKey || e.metaKey ) && 's' === e.key.toLowerCase() ) {
			e.preventDefault();
			save();
		}
	} );

	window.addEventListener( 'beforeunload', function ( e ) {
		if ( snapshot() !== saved ) {
			e.preventDefault();
			e.returnValue = cfg.i18n.unsaved;
			return cfg.i18n.unsaved;
		}
	} );

	/* Open the groups the user had open last time. */
	try {
		var remembered = JSON.parse( window.localStorage.getItem( 'sabdahDesignOpen' ) || 'null' );
		if ( remembered && remembered.length ) {
			form.querySelectorAll( '.sabdah-dgroup' ).forEach( function ( g ) {
				var open = -1 !== remembered.indexOf( g.getAttribute( 'data-group' ) );
				var t = g.querySelector( '.sabdah-dgroup__toggle' );
				t.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				g.querySelector( '.sabdah-dgroup__body' ).hidden = ! open;
				g.classList.toggle( 'is-open', open );
			} );
		}
	} catch ( err ) {}

	Object.keys( state.values ).forEach( markChanged );
	updateCounts();
	updateDirty();
	ping();
} )( jQuery );
