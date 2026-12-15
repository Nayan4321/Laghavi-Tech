/**
 * Sabdah form editor.
 *
 * Also exposes window.SabdahLogicUI (conditional logic rule builder) so other
 * Sabdah screens can reuse the same UI: enqueue the 'sabdah-editor' script and style.
 */
( function () {
	'use strict';

	/* ------------------------------------------------------------------ *
	 * Small helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Create an element.
	 *
	 * @param {string} tag   Tag name, with optional classes: 'div.a.b'.
	 * @param {Object} attrs Attributes; 'text' sets textContent, 'html' is not supported on purpose,
	 *                       keys starting with 'on' add listeners, 'props' sets properties.
	 * @param {Array}  kids  Children (nodes or strings).
	 * @return {HTMLElement}
	 */
	function el( tag, attrs, kids ) {
		var parts = tag.split( '.' );
		var node = document.createElement( parts[ 0 ] || 'div' );
		if ( parts.length > 1 ) {
			node.className = parts.slice( 1 ).join( ' ' );
		}
		attrs = attrs || {};
		Object.keys( attrs ).forEach( function ( k ) {
			var v = attrs[ k ];
			if ( null === v || undefined === v || false === v ) {
				return;
			}
			if ( 'text' === k ) {
				node.textContent = v;
			} else if ( 'props' === k ) {
				Object.keys( v ).forEach( function ( p ) {
					node[ p ] = v[ p ];
				} );
			} else if ( 0 === k.indexOf( 'on' ) && 'function' === typeof v ) {
				node.addEventListener( k.slice( 2 ), v );
			} else if ( 'class' === k ) {
				node.className = ( node.className ? node.className + ' ' : '' ) + v;
			} else {
				node.setAttribute( k, true === v ? '' : String( v ) );
			}
		} );
		( kids || [] ).forEach( function ( c ) {
			if ( null === c || undefined === c || false === c ) {
				return;
			}
			node.appendChild( 'string' === typeof c || 'number' === typeof c ? document.createTextNode( String( c ) ) : c );
		} );
		return node;
	}

	function clone( v ) {
		return undefined === v ? v : JSON.parse( JSON.stringify( v ) );
	}

	function debounce( fn, ms ) {
		var t;
		return function () {
			var args = arguments, self = this;
			clearTimeout( t );
			t = setTimeout( function () {
				fn.apply( self, args );
			}, ms );
		};
	}

	function fmt( str, n ) {
		return String( str ).replace( '%d', n ).replace( '%s', n );
	}

	var uidCounter = 0;
	function uid( prefix ) {
		uidCounter++;
		return ( prefix || 'sabdah-ed-' ) + uidCounter;
	}

	function icon( name ) {
		return el( 'span.dashicons.' + name, { 'aria-hidden': 'true' } );
	}

	/* ------------------------------------------------------------------ *
	 * Conditional logic UI (reusable)
	 * ------------------------------------------------------------------ */

	var LDEF = {
		enable: 'Enable Conditional Logic',
		show: 'Show',
		hide: 'Hide',
		all: 'All',
		any: 'Any',
		subject: 'this field if',
		match: 'of the following match:',
		addRule: 'Add a rule',
		removeRule: 'Remove this rule',
		enterValue: 'Enter a value',
		noFields: 'Add a field first.',
		field: 'Field',
		operator: 'Operator',
		value: 'Value',
		action: 'Action',
		logicType: 'Match type',
		empty: '(empty)',
		operators: { is: 'is', isnot: 'is not', '>': 'greater than', '<': 'less than', contains: 'contains', starts_with: 'starts with', ends_with: 'ends with' }
	};

	function logicStrings() {
		var src = ( window.sabdahEditorData && window.sabdahEditorData.logic ) || window.sabdahLogicL10n || {};
		var out = {};
		Object.keys( LDEF ).forEach( function ( k ) {
			out[ k ] = src[ k ] || LDEF[ k ];
		} );
		return out;
	}

	var NO_VALUE_TYPES = [ 'html', 'section', 'page', 'fileupload', 'list' ];

	var LogicUI = {
		/**
		 * Rule targets of a form: fields with values, sub inputs for multi-input fields.
		 *
		 * @param {Object} form      Form with a fields array.
		 * @param {*}      excludeId Field id to leave out (the field being edited).
		 * @return {Array} [ { key, label, choices: [ {text, value} ] | null } ]
		 */
		fieldOptions: function ( form, excludeId ) {
			var out = [];
			( ( form && form.fields ) || [] ).forEach( function ( f ) {
				if ( ! f || NO_VALUE_TYPES.indexOf( f.type ) !== -1 || String( f.id ) === String( excludeId ) ) {
					return;
				}
				var label = f.adminLabel || f.label || f.type;
				if ( 'consent' === f.type ) {
					out.push( { key: String( f.id ), label: label, choices: [ { text: '✓', value: '1' } ] } );
					return;
				}
				if ( f.choices && f.choices.length ) {
					out.push( {
						key: String( f.id ),
						label: label,
						choices: f.choices.map( function ( c ) {
							return { text: c.text, value: ( undefined !== c.value && '' !== c.value ) ? c.value : c.text };
						} )
					} );
					return;
				}
				if ( f.inputs && f.inputs.length && ( 'name' === f.type || 'address' === f.type ) && 'simple' !== f.nameFormat ) {
					f.inputs.forEach( function ( inp ) {
						if ( inp.isHidden ) {
							return;
						}
						out.push( { key: String( inp.id ), label: label + ' (' + ( inp.customLabel || inp.label || inp.id ) + ')', choices: null } );
					} );
					return;
				}
				out.push( { key: String( f.id ), label: label, choices: null } );
			} );
			return out;
		},

		/**
		 * Draw the logic editor into a container.
		 *
		 * @param {HTMLElement} container Element to fill (emptied first).
		 * @param {Object|null} logic     { actionType, logicType, rules: [ { fieldId, operator, value } ] } or null.
		 * @param {Object}      form      Form ({ fields: [] }).
		 * @param {Function}    onChange  Called with the new logic object, or null when turned off.
		 * @param {Object}      opts      excludeId, subject (text after Show/Hide), showAction (default true),
		 *                                actionLabels {show, hide}, enableLabel, alwaysOn (no toggle), idPrefix.
		 */
		render: function ( container, logic, form, onChange, opts ) {
			var L = logicStrings();
			opts = opts || {};
			var state = logic && logic.rules ? clone( logic ) : null;
			var options = LogicUI.fieldOptions( form, opts.excludeId );
			var showAction = false !== opts.showAction;
			var actionLabels = opts.actionLabels || { show: L.show, hide: L.hide };

			container.innerHTML = '';
			container.classList.add( 'sabdah-logic' );

			function emit() {
				if ( 'function' === typeof onChange ) {
					onChange( state ? clone( state ) : null );
				}
			}

			function defaultRule() {
				var o = options[ 0 ];
				return { fieldId: o ? o.key : '', operator: 'is', value: o && o.choices && o.choices.length ? o.choices[ 0 ].value : '' };
			}

			var body = el( 'div.sabdah-logic__body' );

			if ( ! opts.alwaysOn ) {
				var cbId = uid( ( opts.idPrefix || 'sabdah-logic-' ) );
				var cb = el( 'input', { type: 'checkbox', id: cbId } );
				cb.checked = !! state;
				cb.addEventListener( 'change', function () {
					state = cb.checked ? { actionType: 'show', logicType: 'all', rules: [ defaultRule() ] } : null;
					draw();
					emit();
				} );
				container.appendChild( el( 'label.sabdah-toggle.sabdah-logic__toggle', { 'for': cbId }, [ cb, el( 'span.sabdah-toggle__ui' ), el( 'span', { text: opts.enableLabel || L.enable } ) ] ) );
			} else if ( ! state ) {
				state = { actionType: 'show', logicType: 'all', rules: [ defaultRule() ] };
			}
			container.appendChild( body );

			function optionFor( key ) {
				for ( var i = 0; i < options.length; i++ ) {
					if ( options[ i ].key === String( key ) ) {
						return options[ i ];
					}
				}
				return null;
			}

			function selectEl( values, current, label, onPick, cls ) {
				var s = el( 'select.' + ( cls || 'sabdah-logic__select' ), { 'aria-label': label } );
				values.forEach( function ( v ) {
					var o = el( 'option', { value: v[ 0 ], text: v[ 1 ] } );
					if ( String( v[ 0 ] ) === String( current ) ) {
						o.selected = true;
					}
					s.appendChild( o );
				} );
				s.addEventListener( 'change', function () {
					onPick( s.value );
				} );
				return s;
			}

			function draw() {
				body.innerHTML = '';
				body.hidden = ! state;
				if ( ! state ) {
					return;
				}
				if ( ! options.length ) {
					body.appendChild( el( 'p.sabdah-logic__note', { text: L.noFields } ) );
					return;
				}
				var head = el( 'div.sabdah-logic__head' );
				if ( showAction ) {
					head.appendChild( selectEl( [ [ 'show', actionLabels.show ], [ 'hide', actionLabels.hide ] ], state.actionType, L.action, function ( v ) {
						state.actionType = v;
						emit();
					} ) );
				}
				if ( opts.subject ) {
					head.appendChild( el( 'span.sabdah-logic__text', { text: opts.subject } ) );
				} else if ( showAction ) {
					head.appendChild( el( 'span.sabdah-logic__text', { text: L.subject } ) );
				}
				head.appendChild( selectEl( [ [ 'all', L.all ], [ 'any', L.any ] ], state.logicType, L.logicType, function ( v ) {
					state.logicType = v;
					emit();
				} ) );
				head.appendChild( el( 'span.sabdah-logic__text', { text: L.match } ) );
				body.appendChild( head );

				var list = el( 'div.sabdah-logic__rules' );
				state.rules.forEach( function ( rule, i ) {
					var row = el( 'div.sabdah-logic__rule' );
					var fieldVals = options.map( function ( o ) {
						return [ o.key, o.label ];
					} );
					if ( ! optionFor( rule.fieldId ) ) {
						fieldVals.unshift( [ rule.fieldId, rule.fieldId ? '#' + rule.fieldId : '—' ] );
					}
					row.appendChild( selectEl( fieldVals, rule.fieldId, L.field, function ( v ) {
						rule.fieldId = v;
						var o = optionFor( v );
						rule.value = o && o.choices && o.choices.length ? o.choices[ 0 ].value : '';
						draw();
						emit();
					}, 'sabdah-logic__select sabdah-logic__field' ) );
					var ops = Object.keys( L.operators ).map( function ( k ) {
						return [ k, L.operators[ k ] ];
					} );
					row.appendChild( selectEl( ops, rule.operator, L.operator, function ( v ) {
						rule.operator = v;
						draw();
						emit();
					}, 'sabdah-logic__select sabdah-logic__op' ) );
					var opt = optionFor( rule.fieldId );
					var useSelect = opt && opt.choices && opt.choices.length && ( 'is' === rule.operator || 'isnot' === rule.operator );
					if ( useSelect ) {
						var vals = opt.choices.map( function ( c ) {
							return [ c.value, c.text ];
						} );
						vals.unshift( [ '', L.empty ] );
						if ( '' !== rule.value && ! opt.choices.some( function ( c ) {
							return String( c.value ) === String( rule.value );
						} ) ) {
							vals.push( [ rule.value, rule.value ] );
						}
						row.appendChild( selectEl( vals, rule.value, L.value, function ( v ) {
							rule.value = v;
							emit();
						}, 'sabdah-logic__select sabdah-logic__value' ) );
					} else {
						var inp = el( 'input.sabdah-logic__value', { type: 'text', 'aria-label': L.value, placeholder: L.enterValue } );
						inp.value = rule.value || '';
						inp.addEventListener( 'input', function () {
							rule.value = inp.value;
							emit();
						} );
						row.appendChild( inp );
					}
					row.appendChild( el( 'button.sabdah-logic__btn', {
						type: 'button',
						'aria-label': L.addRule,
						title: L.addRule,
						onclick: function () {
							state.rules.splice( i + 1, 0, defaultRule() );
							draw();
							emit();
							var next = list.children[ i + 1 ];
							if ( next ) {
								next.querySelector( 'select' ).focus();
							}
						}
					}, [ icon( 'dashicons-plus' ) ] ) );
					if ( state.rules.length > 1 ) {
						row.appendChild( el( 'button.sabdah-logic__btn', {
							type: 'button',
							'aria-label': L.removeRule,
							title: L.removeRule,
							onclick: function () {
								state.rules.splice( i, 1 );
								draw();
								emit();
							}
						}, [ icon( 'dashicons-minus' ) ] ) );
					}
					list.appendChild( row );
				} );
				body.appendChild( list );
			}
			draw();
			return {
				get: function () {
					return state ? clone( state ) : null;
				}
			};
		}
	};
	window.SabdahLogicUI = LogicUI;

	/* ------------------------------------------------------------------ *
	 * Editor
	 * ------------------------------------------------------------------ */

	var D = window.sabdahEditorData;
	var root = document.getElementById( 'sabdah-editor' );
	if ( ! D || ! root ) {
		return;
	}
	var T = D.i18n;
	var types = D.types || {};
	var controls = D.controls || {};
	var DISPLAY = D.displayTypes || [ 'html', 'section', 'page' ];

	var S = {
		form: D.form,
		selected: null,
		dirty: false,
		nextId: D.nextId || 1,
		previews: D.previews || {},
		withEntries: ( D.withEntries || [] ).map( String ),
		openPanels: { general: true },
		nodes: {},
		saving: false
	};
	S.form.fields = Array.isArray( S.form.fields ) ? S.form.fields : [];
	S.form.fields.forEach( function ( f ) {
		S.nextId = Math.max( S.nextId, ( parseInt( f.id, 10 ) || 0 ) + 1 );
	} );

	var $ = function ( id ) {
		return document.getElementById( id );
	};
	var fieldsBox = $( 'sabdah-ed-fields' );
	var canvas = $( 'sabdah-ed-canvas' );
	var canvasWrap = $( 'sabdah-ed-canvas-wrap' );
	var settingsBox = $( 'sabdah-ed-settings' );
	var live = $( 'sabdah-ed-live' );
	var toastBox = $( 'sabdah-ed-toast' );
	var saveBtn = $( 'sabdah-ed-save' );
	var statusEl = $( 'sabdah-ed-status' );

	/* ---------- generic state helpers ---------- */

	function fieldById( id ) {
		for ( var i = 0; i < S.form.fields.length; i++ ) {
			if ( String( S.form.fields[ i ].id ) === String( id ) ) {
				return S.form.fields[ i ];
			}
		}
		return null;
	}

	function indexOfField( id ) {
		for ( var i = 0; i < S.form.fields.length; i++ ) {
			if ( String( S.form.fields[ i ].id ) === String( id ) ) {
				return i;
			}
		}
		return -1;
	}

	function spanOf( f ) {
		if ( 'page' === f.type ) {
			return 12;
		}
		var s = parseInt( f.columnSpan, 10 );
		return s >= 1 && s <= 12 ? s : 12;
	}

	/**
	 * Rows like the front grid: consecutive fields whose spans fit in 12.
	 *
	 * @return {Array} Array of arrays of field ids.
	 */
	function rows() {
		var out = [], cur = [], sum = 0;
		S.form.fields.forEach( function ( f ) {
			var s = spanOf( f );
			if ( 'page' === f.type ) {
				if ( cur.length ) {
					out.push( cur );
				}
				out.push( [ f.id ] );
				cur = [];
				sum = 0;
				return;
			}
			if ( sum + s > 12 && cur.length ) {
				out.push( cur );
				cur = [];
				sum = 0;
			}
			cur.push( f.id );
			sum += s;
		} );
		if ( cur.length ) {
			out.push( cur );
		}
		return out;
	}

	function rowOf( id ) {
		var r = rows();
		for ( var i = 0; i < r.length; i++ ) {
			for ( var j = 0; j < r[ i ].length; j++ ) {
				if ( String( r[ i ][ j ] ) === String( id ) ) {
					return r[ i ];
				}
			}
		}
		return [];
	}

	/** Spread 12 columns evenly over the given ids. */
	function spread( ids ) {
		var n = ids.length;
		if ( ! n ) {
			return;
		}
		var each = Math.max( 3, Math.floor( 12 / n ) );
		ids.forEach( function ( id, i ) {
			var f = fieldById( id );
			if ( f ) {
				f.columnSpan = i === n - 1 ? Math.max( 3, 12 - each * ( n - 1 ) ) : each;
			}
		} );
	}

	function typeTitle( type ) {
		return types[ type ] ? types[ type ].title : type;
	}

	function fieldName( f ) {
		if ( 'page' === f.type ) {
			return T.pageBreak;
		}
		return f.adminLabel || f.label || typeTitle( f.type );
	}

	function pageCount() {
		var n = 1;
		S.form.fields.forEach( function ( f ) {
			if ( 'page' === f.type ) {
				n++;
			}
		} );
		return n;
	}

	function announce( msg ) {
		live.textContent = '';
		setTimeout( function () {
			live.textContent = msg;
		}, 30 );
	}

	var toastTimer;
	function toast( msg, undoFn, isError ) {
		clearTimeout( toastTimer );
		toastBox.innerHTML = '';
		toastBox.className = 'sabdah-ed-toast' + ( isError ? ' is-error' : '' );
		toastBox.appendChild( el( 'span', { text: msg } ) );
		if ( undoFn ) {
			toastBox.appendChild( el( 'button.sabdah-ed-toast__undo', {
				type: 'button',
				text: T.undo,
				onclick: function () {
					toastBox.hidden = true;
					undoFn();
				}
			} ) );
		}
		toastBox.hidden = false;
		toastTimer = setTimeout( function () {
			toastBox.hidden = true;
		}, undoFn ? 9000 : 3500 );
	}

	function markDirty() {
		if ( ! S.dirty ) {
			S.dirty = true;
		}
		statusEl.textContent = T.unsaved;
		statusEl.classList.add( 'is-dirty' );
	}

	/* ---------- previews ---------- */

	var pendingPreview = {};
	var previewSeq = {};

	var flushPreviews = debounce( function () {
		requestPreviews( Object.keys( pendingPreview ) );
		pendingPreview = {};
	}, 280 );

	function queuePreview( id, now ) {
		var f = fieldById( id );
		if ( ! f || 'page' === f.type ) {
			return;
		}
		if ( now ) {
			requestPreviews( [ String( id ) ] );
			return;
		}
		pendingPreview[ String( id ) ] = true;
		flushPreviews();
	}

	function post( action, data ) {
		var body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', D.nonce );
		body.append( 'form_id', S.form.id );
		Object.keys( data ).forEach( function ( k ) {
			body.append( k, data[ k ] );
		} );
		return fetch( D.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) {
			return r.json().catch( function () {
				return { success: false };
			} );
		} );
	}

	function requestPreviews( ids ) {
		var list = [];
		var seqs = {};
		ids.forEach( function ( id ) {
			var f = fieldById( id );
			if ( f && 'page' !== f.type ) {
				list.push( f );
				previewSeq[ id ] = ( previewSeq[ id ] || 0 ) + 1;
				seqs[ id ] = previewSeq[ id ];
				var n = S.nodes[ id ];
				if ( n ) {
					n.classList.add( 'is-loading' );
				}
			}
		} );
		if ( ! list.length ) {
			return;
		}
		post( 'sabdah_editor_render_field', { fields: JSON.stringify( list ) } ).then( function ( res ) {
			var html = res && res.success && res.data && res.data.html ? res.data.html : {};
			Object.keys( seqs ).forEach( function ( id ) {
				var n = S.nodes[ id ];
				if ( seqs[ id ] !== previewSeq[ id ] ) {
					return;
				}
				if ( n ) {
					n.classList.remove( 'is-loading' );
				}
				if ( undefined !== html[ id ] ) {
					S.previews[ id ] = html[ id ];
					setPreview( id );
				}
			} );
		} ).catch( function () {
			Object.keys( seqs ).forEach( function ( id ) {
				if ( S.nodes[ id ] ) {
					S.nodes[ id ].classList.remove( 'is-loading' );
				}
			} );
		} );
	}

	function placeholderPreview( f ) {
		return el( 'div.sabdah-ed-placeholder', {}, [
			el( 'span.sabdah-ed-placeholder__label', { text: fieldName( f ) } ),
			el( 'span.sabdah-ed-placeholder__box' )
		] );
	}

	function setPreview( id ) {
		var n = S.nodes[ id ];
		var f = fieldById( id );
		if ( ! n || ! f ) {
			return;
		}
		var box = n.querySelector( '.sabdah-ed-field__preview' );
		box.innerHTML = '';
		if ( 'page' === f.type ) {
			box.appendChild( pageBreakMarkup( f ) );
			return;
		}
		var html = S.previews[ String( id ) ];
		if ( 'string' === typeof html && '' !== html ) {
			// Markup comes from the server-side field renderer (escaped there).
			box.innerHTML = html;
			// Keep the preview read only.
			box.querySelectorAll( 'input, select, textarea, button' ).forEach( function ( i ) {
				i.setAttribute( 'tabindex', '-1' );
				i.setAttribute( 'aria-hidden', 'true' );
			} );
			box.querySelectorAll( '[id]' ).forEach( function ( i ) {
				i.setAttribute( 'data-preview-id', i.id );
				i.removeAttribute( 'id' );
			} );
			box.querySelectorAll( 'a' ).forEach( function ( a ) {
				a.setAttribute( 'tabindex', '-1' );
			} );
		} else {
			box.appendChild( placeholderPreview( f ) );
		}
	}

	function pageBreakMarkup( f ) {
		var idx = 0;
		S.form.fields.some( function ( x ) {
			if ( 'page' === x.type ) {
				idx++;
			}
			return x === f;
		} );
		// Page field N ends page N: its Previous button (shown from page 2) and Next button sit in that page's footer.
		var prev = f.previousButton || {};
		var next = f.nextButton || {};
		function btn( b, fallback, cls ) {
			if ( 'image' === b.type && b.imageUrl ) {
				return el( 'span.sabdah-ed-pagebtn.sabdah-ed-pagebtn--img.' + cls, {}, [ el( 'img', { src: b.imageUrl, alt: b.text || fallback } ) ] );
			}
			return el( 'span.sabdah-ed-pagebtn.' + cls, { text: b.text || fallback } );
		}
		return el( 'div.sabdah-ed-pagebreak', {}, [
			el( 'div.sabdah-ed-pagebreak__buttons', {}, [
				idx > 1 ? btn( prev, T.previous, 'is-prev' ) : null,
				btn( next, T.next, 'is-next' ),
				next.conditionalLogic ? el( 'span.sabdah-ed-badge', { title: D.logic.enable }, [ icon( 'dashicons-randomize' ) ] ) : null
			] ),
			el( 'div.sabdah-ed-pagebreak__line', {}, [
				el( 'span.sabdah-ed-pagebreak__label', {}, [ icon( 'dashicons-media-default' ), ' ' + T.pageBreak ] )
			] ),
			el( 'div.sabdah-ed-pagebreak__pages', {}, [
				el( 'span', { text: fmt( T.endOfPage, idx ) } ),
				el( 'span', { text: fmt( T.startOfPage, idx + 1 ) } )
			] )
		] );
	}

	/* ---------- canvas ---------- */

	function toolButton( cls, label, iconName, handler ) {
		return el( 'button.sabdah-ed-tool.' + cls, {
			type: 'button',
			title: label,
			'aria-label': label,
			onclick: function ( e ) {
				e.stopPropagation();
				handler( e );
			}
		}, [ icon( iconName ) ] );
	}

	function buildNode( f ) {
		var id = String( f.id );
		var drag = toolButton( 'sabdah-ed-tool--drag', T.dragField, 'dashicons-move', function () {} );
		drag.addEventListener( 'keydown', function ( e ) {
			if ( 'ArrowUp' === e.key || 'ArrowDown' === e.key ) {
				e.preventDefault();
				moveByKey( id, 'ArrowUp' === e.key ? -1 : 1 );
			}
		} );
		drag.addEventListener( 'pointerdown', function ( e ) {
			startDrag( e, { kind: 'field', id: id } );
		} );
		var tools = el( 'div.sabdah-ed-field__tools', { role: 'toolbar', 'aria-label': fieldName( f ) }, [
			drag,
			toolButton( 'sabdah-ed-tool--up', T.moveUp, 'dashicons-arrow-up-alt2', function () {
				moveByKey( id, -1 );
			} ),
			toolButton( 'sabdah-ed-tool--down', T.moveDown, 'dashicons-arrow-down-alt2', function () {
				moveByKey( id, 1 );
			} ),
			toolButton( 'sabdah-ed-tool--copy', T.duplicate, 'dashicons-admin-page', function () {
				duplicateField( id );
			} ),
			toolButton( 'sabdah-ed-tool--settings', T.settings, 'dashicons-admin-generic', function () {
				select( id, true );
				var first = settingsBox.querySelector( 'input, select, textarea, button' );
				if ( first ) {
					first.focus();
				}
			} ),
			toolButton( 'sabdah-ed-tool--delete', T['delete'], 'dashicons-trash', function () {
				deleteField( id );
			} )
		] );
		tools.addEventListener( 'keydown', function ( e ) {
			// Roving arrows between toolbar buttons.
			if ( 'ArrowLeft' !== e.key && 'ArrowRight' !== e.key ) {
				return;
			}
			var btns = Array.prototype.slice.call( tools.querySelectorAll( 'button' ) );
			var i = btns.indexOf( document.activeElement );
			if ( i < 0 ) {
				return;
			}
			e.preventDefault();
			btns[ ( i + ( 'ArrowRight' === e.key ? 1 : -1 ) + btns.length ) % btns.length ].focus();
		} );
		var resize = el( 'button.sabdah-ed-field__resize', { type: 'button', 'aria-label': T.resize, title: T.resize } );
		resize.addEventListener( 'pointerdown', function ( e ) {
			startResize( e, id );
		} );
		resize.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
		} );
		resize.addEventListener( 'keydown', function ( e ) {
			if ( 'ArrowLeft' === e.key || 'ArrowRight' === e.key ) {
				e.preventDefault();
				var fx = fieldById( id );
				applyResize( id, spanOf( fx ) + ( 'ArrowRight' === e.key ? 1 : -1 ), rowContext( id ) );
				announce( T.fieldResized + ' ' + spanOf( fx ) + '/12' );
			}
		} );
		var node = el( 'div.sabdah-ed-field', {
			role: 'listitem',
			tabindex: '0',
			'data-id': id
		}, [
			el( 'div.sabdah-ed-field__preview', { inert: '' } ),
			el( 'div.sabdah-ed-field__badges' ),
			tools,
			resize,
			el( 'span.sabdah-ed-field__spanlabel', { 'aria-hidden': 'true' } )
		] );
		node.addEventListener( 'click', function () {
			select( id, true );
		} );
		node.addEventListener( 'keydown', function ( e ) {
			if ( e.target !== node ) {
				return;
			}
			if ( 'Enter' === e.key || ' ' === e.key ) {
				e.preventDefault();
				select( id, true );
			} else if ( 'Delete' === e.key ) {
				e.preventDefault();
				deleteField( id );
			}
		} );
		node.addEventListener( 'pointerdown', function ( e ) {
			if ( e.target.closest( 'button' ) ) {
				return;
			}
			startDrag( e, { kind: 'field', id: id } );
		} );
		return node;
	}

	function updateNode( f ) {
		var id = String( f.id );
		var n = S.nodes[ id ];
		if ( ! n ) {
			return;
		}
		var span = spanOf( f );
		n.style.gridColumn = 'span ' + span;
		n.className = 'sabdah-ed-field sabdah-ed-field--' + f.type + ( String( S.selected ) === id ? ' is-selected' : '' ) + ( span < 12 ? ' is-partial' : '' ) + ( n.classList.contains( 'is-loading' ) ? ' is-loading' : '' );
		n.setAttribute( 'aria-label', fieldName( f ) + ', ' + typeTitle( f.type ) );
		n.setAttribute( 'data-span', span );
		n.querySelector( '.sabdah-ed-field__spanlabel' ).textContent = span + '/12';
		var badges = n.querySelector( '.sabdah-ed-field__badges' );
		badges.innerHTML = '';
		if ( f.conditionalLogic ) {
			badges.appendChild( el( 'span.sabdah-ed-badge', { title: D.logic.enable }, [ icon( 'dashicons-randomize' ) ] ) );
		}
		if ( 'hidden' === f.visibility || 'administrative' === f.visibility ) {
			badges.appendChild( el( 'span.sabdah-ed-badge', { text: controls.visibility && controls.visibility.options ? controls.visibility.options[ f.visibility ] : f.visibility } ) );
		}
		n.querySelector( '.sabdah-ed-field__resize' ).hidden = 'page' === f.type;
		var counter = n.querySelector( '.sabdah-ed-field__counter' );
		var max = parseInt( f.maxLength, 10 );
		var showCounter = ( 'text' === f.type || 'textarea' === f.type ) && max > 0;
		if ( showCounter && ! counter ) {
			counter = el( 'div.sabdah-ed-field__counter', { 'aria-hidden': 'true' } );
			n.insertBefore( counter, n.querySelector( '.sabdah-ed-field__badges' ) );
		}
		if ( counter ) {
			counter.hidden = ! showCounter;
			counter.textContent = showCounter ? T.counter.replace( '%1$s', '0' ).replace( '%2$s', String( max ) ) : '';
			counter.classList.toggle( 'has-links-rule', showCounter && f.linkRule && 'allow' !== f.linkRule );
		}
	}

	function renderFields() {
		var seen = {};
		S.form.fields.forEach( function ( f ) {
			var id = String( f.id );
			seen[ id ] = true;
			if ( ! S.nodes[ id ] ) {
				S.nodes[ id ] = buildNode( f );
				setPreview( id );
			}
			fieldsBox.appendChild( S.nodes[ id ] );
			updateNode( f );
		} );
		Object.keys( S.nodes ).forEach( function ( id ) {
			if ( ! seen[ id ] ) {
				S.nodes[ id ].remove();
				delete S.nodes[ id ];
			}
		} );
		// Page breaks show page numbers: refresh them.
		S.form.fields.forEach( function ( f ) {
			if ( 'page' === f.type ) {
				setPreview( f.id );
			}
		} );
		$( 'sabdah-ed-empty' ).hidden = S.form.fields.length > 0;
		fieldsBox.hidden = ! S.form.fields.length;
		renderPaging();
		renderSubmit();
	}

	function renderHeading() {
		$( 'sabdah-ed-title' ).textContent = S.form.title || T.untitled;
		var d = $( 'sabdah-ed-desc' );
		d.textContent = S.form.description || '';
		d.classList.toggle( 'is-empty', ! S.form.description );
		if ( ! S.form.description ) {
			d.textContent = T.addDescription;
		}
		$( 'sabdah-ed-heading' ).classList.toggle( 'is-selected', 'form' === S.selected );
	}

	function renderPaging() {
		var has = pageCount() > 1;
		var start = $( 'sabdah-ed-paging-start' );
		var end = $( 'sabdah-ed-paging-end' );
		start.hidden = ! has;
		end.hidden = ! has;
		if ( ! has ) {
			return;
		}
		var p = S.form.pagination || {};
		var typeLabel = { percentage: T.progressBar, steps: T.steps, none: T.none }[ p.type || 'percentage' ];
		start.innerHTML = '';
		start.setAttribute( 'aria-label', T.editPaging );
		start.appendChild( el( 'span.sabdah-ed-paging__title', {}, [ icon( 'dashicons-media-document' ), ' ' + T.startPaging ] ) );
		start.appendChild( el( 'span.sabdah-ed-paging__meta', { text: T.progressType + ': ' + typeLabel } ) );
		end.innerHTML = '';
		end.setAttribute( 'aria-label', T.editPaging );
		end.appendChild( el( 'span.sabdah-ed-paging__title', {}, [ icon( 'dashicons-media-document' ), ' ' + T.endPaging ] ) );
		var lb = S.form.lastPageButton || {};
		end.appendChild( el( 'span.sabdah-ed-pagebtn.is-prev', { text: ( 'image' === lb.type ? T.image : ( lb.text || T.previous ) ) } ) );
		start.classList.toggle( 'is-selected', 'pagination' === S.selected );
		end.classList.toggle( 'is-selected', 'pagination' === S.selected );
	}

	function renderSubmit() {
		var b = S.form.button || {};
		var box = $( 'sabdah-ed-submit' );
		box.innerHTML = '';
		var inner;
		if ( 'image' === b.type && b.imageUrl ) {
			inner = el( 'span.sabdah-ed-submit__img', {}, [ el( 'img', { src: b.imageUrl, alt: b.text || '' } ) ] );
		} else {
			inner = el( 'span.sabdah-button.sabdah-button--submit.sabdah-ed-submit__btn', { text: b.text || 'Submit' } );
		}
		box.appendChild( inner );
		box.classList.toggle( 'is-full', 'full' === b.width );
		box.classList.toggle( 'is-selected', 'button' === S.selected );
		if ( 'inline' === b.location ) {
			box.appendChild( el( 'span.sabdah-ed-submit__note', { text: T.locInline } ) );
		}
		if ( b.conditionalLogic ) {
			box.appendChild( el( 'span.sabdah-ed-badge', { title: D.logic.enable }, [ icon( 'dashicons-randomize' ) ] ) );
		}
	}

	/* ---------- selection & tabs ---------- */

	function setTab( name ) {
		var add = 'add' === name;
		$( 'sabdah-ed-tab-add' ).classList.toggle( 'is-active', add );
		$( 'sabdah-ed-tab-settings' ).classList.toggle( 'is-active', ! add );
		$( 'sabdah-ed-tab-add' ).setAttribute( 'aria-selected', add ? 'true' : 'false' );
		$( 'sabdah-ed-tab-settings' ).setAttribute( 'aria-selected', add ? 'false' : 'true' );
		$( 'sabdah-ed-tab-add' ).tabIndex = add ? 0 : -1;
		$( 'sabdah-ed-tab-settings' ).tabIndex = add ? -1 : 0;
		$( 'sabdah-ed-panel-add' ).hidden = ! add;
		$( 'sabdah-ed-panel-settings' ).hidden = add;
	}

	function select( what, openTab ) {
		S.selected = null === what ? null : String( what );
		Object.keys( S.nodes ).forEach( function ( id ) {
			S.nodes[ id ].classList.toggle( 'is-selected', id === S.selected );
		} );
		renderHeading();
		renderPaging();
		renderSubmit();
		renderSettings();
		if ( openTab ) {
			setTab( 'settings' );
			if ( window.matchMedia && window.matchMedia( '(max-width: 1024px)' ).matches ) {
				toggleSide( true );
			}
		}
	}

	/* ---------- field operations ---------- */

	function regenChoiceInputs( f ) {
		var multi = 'checkbox' === f.type || ( 'image_choice' === f.type && parseInt( f.multiple, 10 ) );
		if ( ! multi ) {
			if ( 'image_choice' === f.type && f.inputs ) {
				delete f.inputs;
			}
			return;
		}
		var n = 0;
		f.inputs = ( f.choices || [] ).map( function ( c ) {
			n++;
			if ( 0 === n % 10 ) {
				n++;
			}
			return { id: f.id + '.' + n, label: c.text };
		} );
	}

	function reIdInputs( f ) {
		if ( Array.isArray( f.inputs ) ) {
			f.inputs = f.inputs.map( function ( inp ) {
				var copy = clone( inp );
				var suf = String( inp.id ).split( '.' ).pop();
				copy.id = f.id + '.' + suf;
				return copy;
			} );
		}
	}

	function newField( type ) {
		var t = types[ type ];
		var f = clone( ( t && t.defaults ) || {} );
		f.id = S.nextId++;
		f.type = type;
		if ( undefined === f.label && 'page' !== type ) {
			f.label = t ? t.title : type;
		}
		f.columnSpan = 12;
		if ( 'textarea' === type || 'text' === type ) {
			if ( undefined === f.maxLength || '' === f.maxLength ) {
				f.maxLength = 'textarea' === type ? 1000 : 255;
			}
			if ( undefined === f.linkRule || '' === f.linkRule ) {
				f.linkRule = 'textarea' === type ? 'block' : 'allow';
			}
		}
		if ( 'page' === type ) {
			f.nextButton = f.nextButton || { type: 'text', text: T.next, imageUrl: '', conditionalLogic: null };
			f.previousButton = f.previousButton || { type: 'text', text: T.previous, imageUrl: '' };
		}
		if ( 'phone' === type && undefined === f.phonePreferred ) {
			f.phonePreferred = [ 'AE', 'IN', 'US', 'GB', 'SA' ];
		}
		reIdInputs( f );
		if ( 'checkbox' === type || 'image_choice' === type ) {
			regenChoiceInputs( f );
		}
		return f;
	}

	/**
	 * Insert a new field of a type.
	 *
	 * @param {string} type  Field type.
	 * @param {Object} where { index } or { targetId, zone } (zone before|after|left|right).
	 */
	function addField( type, where ) {
		if ( ! types[ type ] ) {
			toast( T.notFound, null, true );
			return;
		}
		var f = newField( type );
		if ( where && where.targetId ) {
			placeField( f, where.targetId, where.zone );
		} else {
			var idx = S.form.fields.length;
			if ( where && 'number' === typeof where.index ) {
				idx = where.index;
			} else if ( S.selected && fieldById( S.selected ) ) {
				var r = rowOf( S.selected );
				idx = indexOfField( r[ r.length - 1 ] ) + 1;
			}
			S.form.fields.splice( idx, 0, f );
		}
		syncPagination();
		S.previews[ String( f.id ) ] = '';
		renderFields();
		queuePreview( f.id, true );
		markDirty();
		select( f.id, true );
		var n = S.nodes[ String( f.id ) ];
		if ( n ) {
			n.scrollIntoView( { block: 'nearest', behavior: 'smooth' } );
			n.classList.add( 'is-new' );
			setTimeout( function () {
				n.classList.remove( 'is-new' );
			}, 900 );
		}
		announce( T.fieldAdded + ' ' + fieldName( f ) );
	}

	/**
	 * Remove a field from the list and spread its row mates.
	 */
	function takeOut( id ) {
		var mates = rowOf( id ).filter( function ( x ) {
			return String( x ) !== String( id );
		} );
		var i = indexOfField( id );
		var f = S.form.fields.splice( i, 1 )[ 0 ];
		if ( mates.length ) {
			spread( mates );
		}
		return f;
	}

	/**
	 * Put a field next to a target.
	 */
	function placeField( f, targetId, zone ) {
		var r = rowOf( targetId );
		var idx;
		if ( 'left' === zone || 'right' === zone ) {
			idx = indexOfField( targetId ) + ( 'right' === zone ? 1 : 0 );
			S.form.fields.splice( idx, 0, f );
			var ids = r.slice();
			var at = ids.indexOf( targetId ) + ( 'right' === zone ? 1 : 0 );
			ids.splice( at, 0, f.id );
			spread( ids );
			return;
		}
		f.columnSpan = 12;
		if ( 'before' === zone ) {
			idx = indexOfField( r[ 0 ] );
		} else {
			idx = indexOfField( r[ r.length - 1 ] ) + 1;
		}
		S.form.fields.splice( idx, 0, f );
	}

	function moveField( id, targetId, zone ) {
		if ( String( id ) === String( targetId ) ) {
			return;
		}
		var f = takeOut( id );
		if ( null === targetId ) {
			f.columnSpan = 12;
			S.form.fields.push( f );
		} else {
			placeField( f, targetId, zone );
		}
		syncPagination();
		renderFields();
		markDirty();
		announce( T.fieldMoved );
	}

	function moveByKey( id, dir ) {
		var r = rows();
		var ri = -1;
		r.forEach( function ( row, i ) {
			if ( row.some( function ( x ) {
				return String( x ) === String( id );
			} ) ) {
				ri = i;
			}
		} );
		if ( ri < 0 ) {
			return;
		}
		var row = r[ ri ];
		var f;
		if ( row.length > 1 ) {
			// Leave the row: go above or below it as a full-width field.
			f = takeOut( id );
			f.columnSpan = 12;
			var mates = row.filter( function ( x ) {
				return String( x ) !== String( id );
			} );
			var idx = dir < 0 ? indexOfField( mates[ 0 ] ) : indexOfField( mates[ mates.length - 1 ] ) + 1;
			S.form.fields.splice( idx, 0, f );
		} else {
			var other = r[ ri + dir ];
			if ( ! other ) {
				return;
			}
			f = takeOut( id );
			var pos = dir < 0 ? indexOfField( other[ 0 ] ) : indexOfField( other[ other.length - 1 ] ) + 1;
			S.form.fields.splice( pos, 0, f );
		}
		syncPagination();
		renderFields();
		markDirty();
		announce( T.fieldMoved );
		var n = S.nodes[ String( id ) ];
		if ( n ) {
			var b = n.querySelector( '.sabdah-ed-tool--' + ( dir < 0 ? 'up' : 'down' ) );
			if ( document.activeElement && document.activeElement.classList.contains( 'sabdah-ed-tool--drag' ) ) {
				b = n.querySelector( '.sabdah-ed-tool--drag' );
			}
			( b || n ).focus();
			n.scrollIntoView( { block: 'nearest' } );
		}
	}

	function duplicateField( id ) {
		var src = fieldById( id );
		if ( ! src ) {
			return;
		}
		var copy = clone( src );
		copy.id = S.nextId++;
		reIdInputs( copy );
		var r = rowOf( id );
		var sum = 0;
		r.forEach( function ( x ) {
			sum += spanOf( fieldById( x ) );
		} );
		var idx;
		if ( sum + spanOf( src ) <= 12 && 'page' !== src.type ) {
			idx = indexOfField( r[ r.length - 1 ] ) + 1;
		} else {
			copy.columnSpan = 12;
			idx = indexOfField( r[ r.length - 1 ] ) + 1;
		}
		S.form.fields.splice( idx, 0, copy );
		S.previews[ String( copy.id ) ] = S.previews[ String( id ) ] || '';
		syncPagination();
		renderFields();
		queuePreview( copy.id, true );
		markDirty();
		select( copy.id, true );
		announce( T.fieldCopied );
	}

	function deleteField( id ) {
		var f = fieldById( id );
		if ( ! f ) {
			return;
		}
		var msg = S.withEntries.indexOf( String( id ) ) !== -1 ? T.confirmDeleteEntries : T.confirmDelete;
		if ( ! window.confirm( msg ) ) {
			return;
		}
		var idx = indexOfField( id );
		var spans = {};
		S.form.fields.forEach( function ( x ) {
			spans[ x.id ] = x.columnSpan;
		} );
		var removed = takeOut( id );
		syncPagination();
		if ( String( S.selected ) === String( id ) ) {
			S.selected = null;
		}
		renderFields();
		select( S.selected, false );
		markDirty();
		announce( T.fieldDeleted );
		// Focus a neighbour so keyboard users keep their place.
		var neighbour = S.form.fields[ Math.min( idx, S.form.fields.length - 1 ) ];
		if ( neighbour && S.nodes[ String( neighbour.id ) ] ) {
			S.nodes[ String( neighbour.id ) ].focus();
		}
		toast( T.fieldDeleted, function () {
			S.form.fields.splice( Math.min( idx, S.form.fields.length ), 0, removed );
			S.form.fields.forEach( function ( x ) {
				if ( undefined !== spans[ x.id ] ) {
					x.columnSpan = spans[ x.id ];
				}
			} );
			syncPagination();
			renderFields();
			markDirty();
			select( removed.id, true );
			announce( T.fieldRestored );
		} );
	}

	/** Keep pagination.pages as long as the number of pages. */
	function syncPagination() {
		var p = S.form.pagination = S.form.pagination || { type: 'percentage', pages: [] };
		p.pages = Array.isArray( p.pages ) ? p.pages : [];
		var n = pageCount();
		while ( p.pages.length < n ) {
			p.pages.push( '' );
		}
		if ( p.pages.length > n ) {
			p.pages.length = n;
		}
	}

	/**
	 * Change field properties from a control.
	 *
	 * @param {Object} f       Field.
	 * @param {Object} changes Props to set (undefined value deletes).
	 * @param {Object} opts    rerender: redraw the settings panel; nopreview.
	 */
	function update( f, changes, opts ) {
		opts = opts || {};
		Object.keys( changes ).forEach( function ( k ) {
			if ( undefined === changes[ k ] ) {
				delete f[ k ];
			} else {
				f[ k ] = changes[ k ];
			}
		} );
		markDirty();
		updateNode( f );
		if ( 'page' === f.type ) {
			setPreview( f.id );
			// Next page break shows this page's Previous button.
			S.form.fields.forEach( function ( x ) {
				if ( 'page' === x.type ) {
					setPreview( x.id );
				}
			} );
		} else if ( ! opts.nopreview ) {
			queuePreview( f.id );
		}
		if ( opts.rerender ) {
			renderSettings();
		}
		if ( undefined !== changes.columnSpan ) {
			renderFields();
		}
	}

	/* ---------- drag and drop ---------- */

	var drag = null;
	var suppressClick = false;
	var indicator = el( 'div.sabdah-ed-indicator', { 'aria-hidden': 'true', hidden: '' } );
	canvas.appendChild( indicator );

	function startDrag( e, src ) {
		if ( 0 !== e.button ) {
			return;
		}
		drag = { src: src, x: e.clientX, y: e.clientY, active: false, target: null, pointerId: e.pointerId };
		document.addEventListener( 'pointermove', onDragMove );
		document.addEventListener( 'pointerup', onDragEnd );
		document.addEventListener( 'pointercancel', onDragCancel );
	}

	function activateDrag() {
		drag.active = true;
		var label;
		if ( 'field' === drag.src.kind ) {
			var f = fieldById( drag.src.id );
			label = fieldName( f );
			if ( S.nodes[ drag.src.id ] ) {
				S.nodes[ drag.src.id ].classList.add( 'is-dragging' );
			}
		} else {
			label = typeTitle( drag.src.type );
		}
		drag.ghost = el( 'div.sabdah-ed-ghost', { 'aria-hidden': 'true' }, [ icon( 'dashicons-move' ), ' ' + label ] );
		document.body.appendChild( drag.ghost );
		root.classList.add( 'is-dragging' );
		window.getSelection && window.getSelection().removeAllRanges();
	}

	function dragType() {
		return 'field' === drag.src.kind ? ( fieldById( drag.src.id ) || {} ).type : drag.src.type;
	}

	function hitTest( x, y ) {
		var wrapRect = canvasWrap.getBoundingClientRect();
		if ( x < wrapRect.left || x > wrapRect.right || y < wrapRect.top || y > wrapRect.bottom ) {
			return null;
		}
		var list = S.form.fields.filter( function ( f ) {
			return ! ( 'field' === drag.src.kind && String( f.id ) === String( drag.src.id ) );
		} );
		if ( ! list.length ) {
			return { targetId: null, zone: 'end' };
		}
		var dtype = dragType();
		var best = null, bestDist = Infinity;
		for ( var i = 0; i < list.length; i++ ) {
			var f = list[ i ];
			var n = S.nodes[ String( f.id ) ];
			if ( ! n ) {
				continue;
			}
			var r = n.getBoundingClientRect();
			var inside = x >= r.left - 8 && x <= r.right + 8 && y >= r.top - 10 && y <= r.bottom + 10;
			if ( inside ) {
				var rel = ( x - r.left ) / r.width;
				var sideOk = 'page' !== f.type && 'page' !== dtype;
				if ( sideOk ) {
					var mates = rowOf( f.id ).filter( function ( m ) {
						return ! ( 'field' === drag.src.kind && String( m ) === String( drag.src.id ) );
					} );
					sideOk = mates.length < 4;
				}
				if ( sideOk && rel < 0.22 ) {
					return { targetId: f.id, zone: 'left', rect: r };
				}
				if ( sideOk && rel > 0.78 ) {
					return { targetId: f.id, zone: 'right', rect: r };
				}
				return { targetId: f.id, zone: y < r.top + r.height / 2 ? 'before' : 'after', rect: r };
			}
			var dy = y < r.top ? r.top - y : ( y > r.bottom ? y - r.bottom : 0 );
			var dx = x < r.left ? r.left - x : ( x > r.right ? x - r.right : 0 );
			var d = dy * 3 + dx;
			if ( d < bestDist ) {
				bestDist = d;
				best = { targetId: f.id, zone: y < r.top + r.height / 2 ? 'before' : 'after', rect: r };
			}
		}
		return best;
	}

	function showIndicator( t ) {
		if ( ! t ) {
			indicator.hidden = true;
			$( 'sabdah-ed-empty' ).classList.remove( 'is-over' );
			return;
		}
		if ( null === t.targetId ) {
			indicator.hidden = true;
			$( 'sabdah-ed-empty' ).classList.add( 'is-over' );
			return;
		}
		var c = canvas.getBoundingClientRect();
		var r = t.rect;
		indicator.hidden = false;
		if ( 'left' === t.zone || 'right' === t.zone ) {
			indicator.className = 'sabdah-ed-indicator is-vertical';
			indicator.style.left = ( ( 'left' === t.zone ? r.left - 6 : r.right + 4 ) - c.left ) + 'px';
			indicator.style.top = ( r.top - c.top ) + 'px';
			indicator.style.width = '3px';
			indicator.style.height = r.height + 'px';
		} else {
			// Line across the whole row.
			var ids = rowOf( t.targetId );
			var first = S.nodes[ String( ids[ 0 ] ) ].getBoundingClientRect();
			var lastR = S.nodes[ String( ids[ ids.length - 1 ] ) ].getBoundingClientRect();
			var left = Math.min( first.left, r.left );
			var right = Math.max( lastR.right, r.right );
			var top = 'before' === t.zone ? Math.min( first.top, r.top ) - 8 : Math.max( lastR.bottom, r.bottom ) + 5;
			indicator.className = 'sabdah-ed-indicator';
			indicator.style.left = ( left - c.left ) + 'px';
			indicator.style.top = ( top - c.top ) + 'px';
			indicator.style.width = ( right - left ) + 'px';
			indicator.style.height = '3px';
		}
	}

	function onDragMove( e ) {
		if ( ! drag ) {
			return;
		}
		if ( ! drag.active ) {
			if ( Math.abs( e.clientX - drag.x ) + Math.abs( e.clientY - drag.y ) < 6 ) {
				return;
			}
			activateDrag();
		}
		e.preventDefault();
		drag.ghost.style.left = ( e.clientX + 12 ) + 'px';
		drag.ghost.style.top = ( e.clientY + 12 ) + 'px';
		drag.target = hitTest( e.clientX, e.clientY );
		showIndicator( drag.target );
		// Auto scroll the canvas near its edges.
		var wr = canvasWrap.getBoundingClientRect();
		if ( e.clientY < wr.top + 50 ) {
			canvasWrap.scrollTop -= 12;
		} else if ( e.clientY > wr.bottom - 50 ) {
			canvasWrap.scrollTop += 12;
		}
	}

	function endDragCleanup() {
		document.removeEventListener( 'pointermove', onDragMove );
		document.removeEventListener( 'pointerup', onDragEnd );
		document.removeEventListener( 'pointercancel', onDragCancel );
		if ( drag && drag.ghost ) {
			drag.ghost.remove();
		}
		if ( drag && 'field' === drag.src.kind && S.nodes[ drag.src.id ] ) {
			S.nodes[ drag.src.id ].classList.remove( 'is-dragging' );
		}
		root.classList.remove( 'is-dragging' );
		showIndicator( null );
	}

	function onDragCancel() {
		endDragCleanup();
		drag = null;
	}

	function onDragEnd() {
		var d = drag;
		endDragCleanup();
		drag = null;
		if ( ! d || ! d.active ) {
			return;
		}
		suppressClick = true;
		setTimeout( function () {
			suppressClick = false;
		}, 50 );
		var t = d.target;
		if ( ! t ) {
			return;
		}
		if ( 'new' === d.src.kind ) {
			if ( null === t.targetId ) {
				addField( d.src.type, { index: S.form.fields.length } );
			} else {
				addField( d.src.type, { targetId: t.targetId, zone: t.zone } );
			}
		} else {
			moveField( d.src.id, t.targetId, t.zone );
			select( d.src.id, false );
		}
	}

	document.addEventListener( 'click', function ( e ) {
		if ( suppressClick ) {
			e.stopPropagation();
			e.preventDefault();
			suppressClick = false;
		}
	}, true );

	/* ---------- resize ---------- */

	function rowContext( id ) {
		var r = rowOf( id );
		var i = -1;
		r.forEach( function ( x, j ) {
			if ( String( x ) === String( id ) ) {
				i = j;
			}
		} );
		var f = fieldById( id );
		var nb = i >= 0 && i < r.length - 1 ? fieldById( r[ i + 1 ] ) : null;
		var others = 0;
		r.forEach( function ( x ) {
			if ( String( x ) !== String( id ) ) {
				others += spanOf( fieldById( x ) );
			}
		} );
		return { span0: spanOf( f ), neighbour: nb, nb0: nb ? spanOf( nb ) : 0, others: others };
	}

	function applyResize( id, want, ctx ) {
		var f = fieldById( id );
		if ( ! f || 'page' === f.type ) {
			return;
		}
		var span;
		if ( ctx.neighbour ) {
			var total = ctx.span0 + ctx.nb0;
			span = Math.max( 3, Math.min( total - 3, want ) );
			ctx.neighbour.columnSpan = total - span;
		} else {
			span = Math.max( 3, Math.min( 12 - ( ctx.others ), want ) );
			if ( 12 - ctx.others < 3 ) {
				span = Math.max( 3, Math.min( 12, want ) );
			}
		}
		f.columnSpan = span;
		renderFields();
		markDirty();
		if ( String( S.selected ) === String( id ) ) {
			var sel = settingsBox.querySelector( '[data-control="column_span"] select' );
			if ( sel ) {
				sel.value = String( span );
			}
		}
	}

	function startResize( e, id ) {
		if ( 0 !== e.button ) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		var ctx = rowContext( id );
		var colW = fieldsBox.getBoundingClientRect().width / 12;
		var x0 = e.clientX;
		var last = ctx.span0;
		root.classList.add( 'is-resizing' );
		function move( ev ) {
			var want = ctx.span0 + Math.round( ( ev.clientX - x0 ) / colW );
			if ( want !== last ) {
				last = want;
				applyResize( id, want, ctx );
				var n = S.nodes[ String( id ) ];
				if ( n ) {
					n.classList.add( 'is-resizing' );
				}
			}
		}
		function up() {
			document.removeEventListener( 'pointermove', move );
			document.removeEventListener( 'pointerup', up );
			root.classList.remove( 'is-resizing' );
			Object.keys( S.nodes ).forEach( function ( k ) {
				S.nodes[ k ].classList.remove( 'is-resizing' );
			} );
			if ( last !== ctx.span0 ) {
				announce( T.fieldResized );
			}
		}
		document.addEventListener( 'pointermove', move );
		document.addEventListener( 'pointerup', up );
	}

	/* ------------------------------------------------------------------ *
	 * Settings panel
	 * ------------------------------------------------------------------ */

	function tip( text ) {
		if ( ! text ) {
			return null;
		}
		return el( 'span.sabdah-tip', { tabindex: '0', role: 'img', 'aria-label': text }, [ '?', el( 'span.sabdah-tip__text', { text: text, 'aria-hidden': 'true' } ) ] );
	}

	function row( label, help, control, forId, cls ) {
		var lab = forId ? el( 'label.sabdah-ed-label', { 'for': forId }, [ label ] ) : el( 'span.sabdah-ed-label', {}, [ label ] );
		return el( 'div.sabdah-ed-setting' + ( cls ? '.' + cls : '' ), {}, [ el( 'div.sabdah-ed-setting__head', {}, [ lab, tip( help ) ] ), control ] );
	}

	function textInput( value, onInput, attrs ) {
		var a = Object.assign( { type: 'text' }, attrs || {} );
		var i = el( 'input.sabdah-ed-input', a );
		i.value = undefined === value || null === value ? '' : value;
		i.addEventListener( 'input', function () {
			onInput( i.value, i );
		} );
		return i;
	}

	function selectInput( options, value, onPick, attrs ) {
		var s = el( 'select.sabdah-ed-input', attrs || {} );
		Object.keys( options ).forEach( function ( k ) {
			var o = el( 'option', { value: k, text: options[ k ] } );
			if ( String( value ) === k ) {
				o.selected = true;
			}
			s.appendChild( o );
		} );
		s.addEventListener( 'change', function () {
			onPick( s.value );
		} );
		return s;
	}

	function orderedSelect( pairs, value, onPick, attrs ) {
		var s = el( 'select.sabdah-ed-input', attrs || {} );
		pairs.forEach( function ( p ) {
			var o = el( 'option', { value: p[ 0 ], text: p[ 1 ] } );
			if ( String( value ) === String( p[ 0 ] ) ) {
				o.selected = true;
			}
			s.appendChild( o );
		} );
		s.addEventListener( 'change', function () {
			onPick( s.value );
		} );
		return s;
	}

	function toggle( label, checked, onChange, help ) {
		var id = uid();
		var cb = el( 'input', { type: 'checkbox', id: id } );
		cb.checked = !! checked;
		cb.addEventListener( 'change', function () {
			onChange( cb.checked );
		} );
		return el( 'div.sabdah-ed-setting.sabdah-ed-setting--toggle', {}, [
			el( 'label.sabdah-toggle', { 'for': id }, [ cb, el( 'span.sabdah-toggle__ui' ), el( 'span', { text: label } ) ] ),
			tip( help )
		] );
	}

	function radios( name, options, value, onPick, label ) {
		var g = el( 'div.sabdah-ed-radios', { role: 'radiogroup', 'aria-label': label || '' } );
		var gname = uid( name );
		Object.keys( options ).forEach( function ( k ) {
			var id = uid();
			var r = el( 'input', { type: 'radio', name: gname, id: id, value: k } );
			r.checked = String( value ) === k;
			r.addEventListener( 'change', function () {
				if ( r.checked ) {
					onPick( k );
				}
			} );
			g.appendChild( el( 'label.sabdah-ed-radio', { 'for': id }, [ r, el( 'span', { text: options[ k ] } ) ] ) );
		} );
		return g;
	}

	function mediaPick( onPick ) {
		if ( ! window.wp || ! window.wp.media ) {
			var url = window.prompt( T.imageUrl );
			if ( url ) {
				onPick( { url: url, id: 0 } );
			}
			return;
		}
		var frame = window.wp.media( { title: T.chooseImage, button: { text: T.useImage }, library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			onPick( { url: a.url, id: a.id } );
		} );
		frame.open();
	}

	/**
	 * Text / image button editor (submit, next, previous, last page previous).
	 */
	function buttonEditor( b, onChange, opts ) {
		opts = opts || {};
		var wrap = el( 'div.sabdah-ed-buttoned' );
		function draw() {
			wrap.innerHTML = '';
			wrap.appendChild( row( T.buttonType, null, radios( 'btype', { text: T.text, image: T.image }, b.type || 'text', function ( v ) {
				b.type = v;
				onChange();
				draw();
			}, T.buttonType ) ) );
			var tid = uid();
			wrap.appendChild( row( 'image' === b.type ? T.text + ' (alt)' : T.buttonText, null, textInput( b.text, function ( v ) {
				b.text = v;
				onChange();
			}, { id: tid } ), tid ) );
			if ( 'image' === b.type ) {
				var iid = uid();
				var urlIn = textInput( b.imageUrl, function ( v ) {
					b.imageUrl = v;
					onChange();
				}, { id: iid, type: 'url', placeholder: 'https://' } );
				wrap.appendChild( row( T.imageUrl, null, el( 'div.sabdah-ed-inline', {}, [
					urlIn,
					el( 'button.sabdah-btn.sabdah-btn--ghost.sabdah-btn--small', {
						type: 'button',
						onclick: function () {
							mediaPick( function ( a ) {
								b.imageUrl = a.url;
								urlIn.value = a.url;
								onChange();
							} );
						}
					}, [ T.chooseImage ] )
				] ), iid ) );
			}
			if ( opts.extra ) {
				opts.extra( wrap );
			}
		}
		draw();
		return wrap;
	}

	/* ---------- control renderers ---------- */

	var R = {};

	R.text = function ( f, c ) {
		var id = uid();
		var attrs = { id: id };
		if ( c.placeholder ) {
			attrs.placeholder = c.placeholder;
		}
		return row( c.label, c.help, textInput( f[ c.prop ], function ( v ) {
			var ch = {};
			ch[ c.prop ] = v;
			update( f, ch );
			if ( 'label' === c.prop || 'adminLabel' === c.prop ) {
				var t = settingsBox.querySelector( '.sabdah-ed-fhead__label' );
				if ( t ) {
					t.textContent = fieldName( f );
				}
			}
		}, attrs ), id );
	};

	R.textarea = function ( f, c ) {
		var id = uid();
		var t = el( 'textarea.sabdah-ed-input', { id: id, rows: '3' } );
		t.value = f[ c.prop ] || '';
		t.addEventListener( 'input', function () {
			var ch = {};
			ch[ c.prop ] = t.value;
			update( f, ch );
		} );
		return row( c.label, c.help, t, id );
	};

	R.code = function ( f, c ) {
		var id = uid();
		var t = el( 'textarea.sabdah-ed-input.sabdah-ed-code', { id: id, rows: '8', spellcheck: 'false' } );
		t.value = f[ c.prop ] || '';
		t.addEventListener( 'input', function () {
			var ch = {};
			ch[ c.prop ] = t.value;
			update( f, ch );
		} );
		return row( c.label, c.help, t, id );
	};

	R.number = function ( f, c ) {
		var id = uid();
		return row( c.label, c.help, textInput( f[ c.prop ], function ( v ) {
			var ch = {};
			ch[ c.prop ] = '' === v ? '' : Math.max( 0, parseInt( v, 10 ) || 0 );
			update( f, ch );
		}, { id: id, type: 'number', min: '0', step: '1' } ), id );
	};

	R.toggle = function ( f, c ) {
		return toggle( c.label, parseInt( f[ c.prop ], 10 ) === 1 || true === f[ c.prop ], function ( on ) {
			var ch = {};
			ch[ c.prop ] = on ? 1 : 0;
			if ( 'multiple' === c.prop && 'image_choice' === f.type ) {
				update( f, ch, { nopreview: true } );
				regenChoiceInputs( f );
				queuePreview( f.id );
				renderSettings();
				return;
			}
			update( f, ch );
		}, c.help );
	};

	R.select = function ( f, c ) {
		var id = uid();
		var first = Object.keys( c.options || {} )[ 0 ];
		var val = undefined !== f[ c.prop ] && null !== f[ c.prop ] ? f[ c.prop ] : first;
		return row( c.label, c.help, selectInput( c.options || {}, val, function ( v ) {
			var ch = {};
			ch[ c.prop ] = v;
			var structural = [ 'nameFormat', 'addressType', 'dateType' ].indexOf( c.prop ) !== -1;
			update( f, ch, { rerender: structural } );
		}, { id: id } ), id );
	};

	R.radio = function ( f, c ) {
		var keys = Object.keys( c.options || {} );
		return row( c.label, c.help, radios( c.prop, c.options || {}, f[ c.prop ] || keys[ 0 ], function ( v ) {
			var ch = {};
			ch[ c.prop ] = v;
			update( f, ch );
		}, c.label ) );
	};

	R.span = function ( f, c ) {
		var id = uid();
		var opts = c.options || {};
		var pairs = Object.keys( opts ).map( function ( k ) {
			return [ k, opts[ k ] + ' (' + k + '/12)' ];
		} );
		pairs.sort( function ( a, b ) {
			return parseInt( b[ 0 ], 10 ) - parseInt( a[ 0 ], 10 );
		} );
		var cur = String( spanOf( f ) );
		if ( ! opts[ cur ] ) {
			pairs.push( [ cur, cur + '/12' ] );
		}
		return row( c.label, c.help, orderedSelect( pairs, cur, function ( v ) {
			update( f, { columnSpan: parseInt( v, 10 ) }, { nopreview: true } );
		}, { id: id } ), id );
	};

	R.linkrule = function ( f, c ) {
		var id = uid();
		var box = el( 'div' );
		box.appendChild( row( c.label, c.help, selectInput( c.options || {}, f.linkRule || 'allow', function ( v ) {
			update( f, { linkRule: v }, { rerender: true, nopreview: true } );
		}, { id: id } ), id ) );
		if ( 'block' === f.linkRule ) {
			var eid = uid();
			box.appendChild( row( T.linkError, null, textInput( f.linkErrorMessage, function ( v ) {
				update( f, { linkErrorMessage: v }, { nopreview: true } );
			}, { id: eid, placeholder: T.linkErrorDefault } ), eid, 'sabdah-ed-setting--nested' ) );
		}
		return box;
	};

	function flag( code ) {
		if ( ! /^[A-Z]{2}$/.test( code || '' ) ) {
			return '';
		}
		return String.fromCodePoint( 0x1F1E6 + code.charCodeAt( 0 ) - 65, 0x1F1E6 + code.charCodeAt( 1 ) - 65 );
	}

	function phoneCountry( code ) {
		var list = D.phoneCountries || [];
		for ( var i = 0; i < list.length; i++ ) {
			if ( list[ i ].code === code ) {
				return list[ i ];
			}
		}
		return null;
	}

	R.phonecountry = function ( f, c ) {
		var id = uid();
		var pairs = [ [ '', T.noCountry ], [ 'auto', T.detectCountry ] ].concat( ( D.phoneCountries || [] ).map( function ( x ) {
			return [ x.code, flag( x.code ) + ' ' + x.name + ' (+' + x.dial + ')' ];
		} ) );
		return row( c.label, c.help, orderedSelect( pairs, f.phoneCountry || '', function ( v ) {
			update( f, { phoneCountry: v } );
		}, { id: id } ), id );
	};

	R.countrymulti = function ( f, c ) {
		var picked = Array.isArray( f[ c.prop ] ) ? f[ c.prop ].slice() : [];
		var box = el( 'div.sabdah-ed-cmulti' );
		var chips = el( 'div.sabdah-ed-cmulti__chips' );
		var sid = uid();
		var search = el( 'input.sabdah-ed-input.sabdah-ed-cmulti__search', { type: 'search', id: sid, placeholder: T.searchCountry, autocomplete: 'off' } );
		var list = el( 'div.sabdah-ed-cmulti__list', { role: 'group', 'aria-label': c.label } );
		function save() {
			var ch = {};
			ch[ c.prop ] = picked.slice();
			update( f, ch );
		}
		function drawChips() {
			chips.innerHTML = '';
			if ( ! picked.length ) {
				chips.appendChild( el( 'span.sabdah-ed-cmulti__none', { text: T.noneSelected } ) );
				return;
			}
			picked.forEach( function ( code ) {
				var pc = phoneCountry( code );
				chips.appendChild( el( 'span.sabdah-ed-chip', {}, [
					el( 'span', { text: flag( code ) + ' ' + ( pc ? pc.name : code ) } ),
					el( 'button.sabdah-ed-chip__x', {
						type: 'button',
						'aria-label': T.removeCountry + ': ' + ( pc ? pc.name : code ),
						onclick: function () {
							picked = picked.filter( function ( x ) {
								return x !== code;
							} );
							var cb = list.querySelector( 'input[value="' + code + '"]' );
							if ( cb ) {
								cb.checked = false;
							}
							drawChips();
							save();
						}
					}, [ icon( 'dashicons-no-alt' ) ] )
				] ) );
			} );
		}
		( D.phoneCountries || [] ).forEach( function ( x ) {
			var cb = el( 'input', { type: 'checkbox', value: x.code } );
			cb.checked = picked.indexOf( x.code ) !== -1;
			cb.addEventListener( 'change', function () {
				if ( cb.checked ) {
					picked.push( x.code );
				} else {
					picked = picked.filter( function ( y ) {
						return y !== x.code;
					} );
				}
				drawChips();
				save();
			} );
			list.appendChild( el( 'label.sabdah-ed-cmulti__item', { 'data-search': ( x.name + ' ' + x.code + ' +' + x.dial ).toLowerCase() }, [ cb, el( 'span', { text: flag( x.code ) + ' ' + x.name } ), el( 'span.sabdah-ed-cmulti__dial', { text: '+' + x.dial } ) ] ) );
		} );
		search.addEventListener( 'input', function () {
			var q = search.value.trim().toLowerCase();
			list.querySelectorAll( '.sabdah-ed-cmulti__item' ).forEach( function ( it ) {
				it.hidden = !! q && it.getAttribute( 'data-search' ).indexOf( q ) === -1;
			} );
		} );
		drawChips();
		box.appendChild( chips );
		box.appendChild( search );
		box.appendChild( list );
		return row( c.label, c.help, box, sid );
	};

	R.autocomplete = function ( f, c ) {
		var id = uid();
		var listId = uid( 'sabdah-ac-' );
		var dl = el( 'datalist', { id: listId } );
		( D.autocomplete || [] ).forEach( function ( t ) {
			dl.appendChild( el( 'option', { value: t } ) );
		} );
		var wrap = el( 'div', {}, [ textInput( f[ c.prop ], function ( v ) {
			update( f, { autocomplete: v }, { nopreview: true } );
		}, { id: id, list: listId } ), dl ] );
		return row( c.label, c.help, wrap, id );
	};

	R.country = function ( f, c ) {
		var id = uid();
		var pairs = [ [ '', T.noCountry ] ].concat( ( D.countries || [] ).map( function ( n ) {
			return [ n, n ];
		} ) );
		var box = el( 'div' );
		box.appendChild( row( c.label, c.help, orderedSelect( pairs, f.defaultCountry || '', function ( v ) {
			update( f, { defaultCountry: v } );
		}, { id: id } ), id ) );
		if ( 'us' === f.addressType || 'canadian' === f.addressType ) {
			var sid = uid();
			box.appendChild( row( T.state, null, textInput( f.defaultState, function ( v ) {
				update( f, { defaultState: v } );
			}, { id: sid } ), sid ) );
		}
		return box;
	};

	R.range = function ( f, c ) {
		var a = uid(), b = uid();
		return row( c.label, c.help, el( 'div.sabdah-ed-pair', {}, [
			el( 'div', {}, [ el( 'label.sabdah-ed-sublabel', { 'for': a, text: T.min } ), textInput( f.rangeMin, function ( v ) {
				update( f, { rangeMin: v } );
			}, { id: a, type: 'number', step: 'any' } ) ] ),
			el( 'div', {}, [ el( 'label.sabdah-ed-sublabel', { 'for': b, text: T.max } ), textInput( f.rangeMax, function ( v ) {
				update( f, { rangeMax: v } );
			}, { id: b, type: 'number', step: 'any' } ) ] )
		] ) );
	};

	R.daterange = function ( f, c ) {
		var a = uid(), b = uid();
		return row( c.label, c.help, el( 'div.sabdah-ed-pair', {}, [
			el( 'div', {}, [ el( 'label.sabdah-ed-sublabel', { 'for': a, text: T.firstDate } ), textInput( f.dateMin, function ( v ) {
				update( f, { dateMin: v }, { nopreview: true } );
			}, { id: a, type: 'date' } ) ] ),
			el( 'div', {}, [ el( 'label.sabdah-ed-sublabel', { 'for': b, text: T.lastDate } ), textInput( f.dateMax, function ( v ) {
				update( f, { dateMax: v }, { nopreview: true } );
			}, { id: b, type: 'date' } ) ] )
		] ) );
	};

	R.mask = function ( f, c ) {
		var box = el( 'div.sabdah-ed-group-box' );
		S.maskOn = S.maskOn || {};
		var on = !! f.inputMask || !! S.maskOn[ f.id ];
		box.appendChild( toggle( T.maskOn, on, function ( v ) {
			S.maskOn[ f.id ] = v;
			if ( ! v ) {
				update( f, { inputMask: '' } );
			}
			renderSettings();
		}, c.help ) );
		if ( on ) {
			var pairs = ( D.masks || [] ).map( function ( m ) {
				return [ m.mask, m.label + ' — ' + m.mask ];
			} );
			var known = ( D.masks || [] ).some( function ( m ) {
				return m.mask === f.inputMask;
			} );
			pairs.unshift( [ '', '—' ] );
			pairs.push( [ '__custom', T.maskCustom ] );
			var cid = uid(), sid = uid();
			var custom = textInput( f.inputMask, function ( v ) {
				update( f, { inputMask: v } );
			}, { id: cid, placeholder: '(999) 999-9999' } );
			var sel = orderedSelect( pairs, known ? f.inputMask : ( f.inputMask ? '__custom' : '' ), function ( v ) {
				if ( '__custom' !== v ) {
					custom.value = v;
					update( f, { inputMask: v } );
				} else {
					custom.focus();
				}
			}, { id: sid } );
			box.appendChild( row( T.maskPick, null, sel, sid ) );
			box.appendChild( row( T.maskCustom, null, custom, cid ) );
		}
		return box;
	};

	function numberFieldTags( exclude ) {
		return S.form.fields.filter( function ( x ) {
			return 'number' === x.type && String( x.id ) !== String( exclude );
		} ).map( function ( x ) {
			return { tag: '{' + ( x.label || T.unnamed ) + ':' + x.id + '}', label: ( x.label || T.unnamed ) + ' (ID ' + x.id + ')' };
		} );
	}

	/**
	 * Check a calculation formula. Returns '' when fine, else a message.
	 */
	function checkFormula( formula, selfId ) {
		var numbers = {};
		S.form.fields.forEach( function ( x ) {
			if ( 'number' === x.type && String( x.id ) !== String( selfId ) ) {
				numbers[ String( x.id ) ] = true;
			}
		} );
		var bad = '';
		var expr = String( formula || '' ).replace( /\{[^{}]*:(\d+(?:\.\d+)?)\}/g, function ( m, id ) {
			if ( ! numbers[ id.split( '.' )[ 0 ] ] ) {
				bad = bad || m;
			}
			return ' 1 ';
		} );
		if ( bad ) {
			return T.formulaUnknown + ' ' + bad;
		}
		if ( ! /^[\d\s.+\-*/()]*$/.test( expr ) || ! expr.trim() ) {
			return T.formulaBad;
		}
		// Tiny recursive descent parser: expr := term (('+'|'-') term)*.
		var toks = expr.match( /\d*\.?\d+|[+\-*/()]/g ) || [];
		var p = 0;
		function peek() {
			return toks[ p ];
		}
		function factor() {
			var t = toks[ p++ ];
			if ( undefined === t ) {
				throw new Error( 'end' );
			}
			if ( '-' === t || '+' === t ) {
				return factor();
			}
			if ( '(' === t ) {
				expression();
				if ( ')' !== toks[ p++ ] ) {
					throw new Error( 'paren' );
				}
				return;
			}
			if ( ! /^\d*\.?\d+$/.test( t ) ) {
				throw new Error( 'token' );
			}
		}
		function term() {
			factor();
			while ( '*' === peek() || '/' === peek() ) {
				p++;
				factor();
			}
		}
		function expression() {
			term();
			while ( '+' === peek() || '-' === peek() ) {
				p++;
				term();
			}
		}
		try {
			expression();
			if ( p !== toks.length ) {
				return T.formulaBad;
			}
		} catch ( err ) {
			return T.formulaBad;
		}
		return '';
	}

	R.calculation = function ( f, c ) {
		var box = el( 'div.sabdah-ed-group-box' );
		box.appendChild( toggle( c.label, parseInt( f.enableCalculation, 10 ) === 1, function ( on ) {
			update( f, { enableCalculation: on ? 1 : 0 }, { rerender: true } );
		}, c.help ) );
		if ( parseInt( f.enableCalculation, 10 ) !== 1 ) {
			return box;
		}
		var id = uid();
		var ta = el( 'textarea.sabdah-ed-input.sabdah-ed-code', { id: id, rows: '3', spellcheck: 'false' } );
		ta.value = f.calculationFormula || '';
		var msg = el( 'p.sabdah-ed-msg', { role: 'status' } );
		ta.addEventListener( 'input', function () {
			update( f, { calculationFormula: ta.value }, { nopreview: true } );
			msg.textContent = '';
			msg.className = 'sabdah-ed-msg';
		} );
		var tags = numberFieldTags( f.id );
		var pairs = [ [ '', T.insertMergeTag ] ].concat( tags.map( function ( t ) {
			return [ t.tag, t.label ];
		} ) );
		var ins = orderedSelect( pairs, '', function ( v ) {
			if ( ! v ) {
				return;
			}
			var s = ta.selectionStart || ta.value.length;
			var e2 = ta.selectionEnd || s;
			ta.value = ta.value.slice( 0, s ) + v + ta.value.slice( e2 );
			ta.focus();
			ta.selectionStart = ta.selectionEnd = s + v.length;
			update( f, { calculationFormula: ta.value }, { nopreview: true } );
			ins.value = '';
		}, { 'aria-label': T.insertMergeTag } );
		if ( ! tags.length ) {
			ins.disabled = true;
			ins.options[ 0 ].textContent = T.noNumberFields;
		}
		var check = el( 'button.sabdah-btn.sabdah-btn--ghost.sabdah-btn--small', {
			type: 'button',
			onclick: function () {
				var err = checkFormula( ta.value, f.id );
				msg.textContent = err || T.formulaOk;
				msg.className = 'sabdah-ed-msg ' + ( err ? 'is-error' : 'is-ok' );
			}
		}, [ T.validateFormula ] );
		box.appendChild( row( T.formula, null, el( 'div', {}, [ ta, el( 'div.sabdah-ed-inline.sabdah-ed-inline--split', {}, [ ins, check ] ), msg ] ), id ) );
		var rid = uid();
		var roundOpts = [ [ '', T.noRounding ] ];
		for ( var i = 0; i <= 4; i++ ) {
			roundOpts.push( [ String( i ), fmt( T.decimals, i ) ] );
		}
		box.appendChild( row( T.rounding, null, orderedSelect( roundOpts, undefined === f.calculationRounding ? '' : String( f.calculationRounding ), function ( v ) {
			update( f, { calculationRounding: v }, { nopreview: true } );
		}, { id: rid } ), rid ) );
		return box;
	};

	R.multifiles = function ( f, c ) {
		var box = el( 'div.sabdah-ed-group-box' );
		box.appendChild( toggle( c.label, parseInt( f.multipleFiles, 10 ) === 1, function ( on ) {
			update( f, { multipleFiles: on ? 1 : 0 }, { rerender: true } );
		}, c.help ) );
		if ( parseInt( f.multipleFiles, 10 ) === 1 ) {
			var id = uid();
			box.appendChild( row( T.maxFiles, null, textInput( f.maxFiles, function ( v ) {
				update( f, { maxFiles: '' === v ? '' : Math.max( 0, parseInt( v, 10 ) || 0 ) } );
			}, { id: id, type: 'number', min: '1' } ), id ) );
		}
		return box;
	};

	R.listcolumns = function ( f, c ) {
		var box = el( 'div.sabdah-ed-group-box' );
		box.appendChild( toggle( c.label, parseInt( f.enableColumns, 10 ) === 1, function ( on ) {
			var ch = { enableColumns: on ? 1 : 0 };
			if ( on && ( ! f.listColumns || ! f.listColumns.length ) ) {
				ch.listColumns = [ { text: fmt( T.columnN, 1 ) }, { text: fmt( T.columnN, 2 ) }, { text: fmt( T.columnN, 3 ) } ];
			}
			update( f, ch, { rerender: true } );
		}, c.help ) );
		if ( parseInt( f.enableColumns, 10 ) !== 1 ) {
			return box;
		}
		var list = el( 'div.sabdah-ed-rows' );
		( f.listColumns || [] ).forEach( function ( col, i ) {
			list.appendChild( el( 'div.sabdah-ed-rowline', {}, [
				textInput( col.text, function ( v ) {
					f.listColumns[ i ].text = v;
					update( f, {} );
				}, { 'aria-label': T.column + ' ' + ( i + 1 ) } ),
				el( 'button.sabdah-ed-iconbtn', {
					type: 'button',
					'aria-label': T.addColumn,
					title: T.addColumn,
					onclick: function () {
						f.listColumns.splice( i + 1, 0, { text: fmt( T.columnN, f.listColumns.length + 1 ) } );
						update( f, {}, { rerender: true } );
					}
				}, [ icon( 'dashicons-plus' ) ] ),
				f.listColumns.length > 1 ? el( 'button.sabdah-ed-iconbtn', {
					type: 'button',
					'aria-label': T.removeColumn,
					title: T.removeColumn,
					onclick: function () {
						f.listColumns.splice( i, 1 );
						update( f, {}, { rerender: true } );
					}
				}, [ icon( 'dashicons-minus' ) ] ) : null
			] ) );
		} );
		box.appendChild( list );
		return box;
	};

	R.prepopulate = function ( f, c ) {
		var box = el( 'div.sabdah-ed-group-box' );
		box.appendChild( toggle( c.label, parseInt( f.allowsPrepopulate, 10 ) === 1, function ( on ) {
			update( f, { allowsPrepopulate: on ? 1 : 0 }, { rerender: true, nopreview: true } );
		}, c.help ) );
		if ( parseInt( f.allowsPrepopulate, 10 ) !== 1 ) {
			return box;
		}
		var multi = Array.isArray( f.inputs ) && f.inputs.length && 'checkbox' !== f.type && 'image_choice' !== f.type && 'simple' !== f.nameFormat;
		if ( multi ) {
			var tbl = el( 'div.sabdah-ed-rows' );
			f.inputs.forEach( function ( inp ) {
				var id = uid();
				tbl.appendChild( el( 'div.sabdah-ed-rowline.sabdah-ed-rowline--labelled', {}, [
					el( 'label.sabdah-ed-sublabel', { 'for': id, text: inp.label || inp.id } ),
					textInput( inp.name, function ( v ) {
						inp.name = v.replace( /[^A-Za-z0-9_\-]/g, '' );
						update( f, {}, { nopreview: true } );
					}, { id: id } )
				] ) );
			} );
			box.appendChild( row( T.paramName, T.paramHelp, tbl ) );
		} else {
			var pid = uid();
			box.appendChild( row( T.paramName, T.paramHelp, textInput( f.inputName, function ( v ) {
				update( f, { inputName: v.replace( /[^A-Za-z0-9_\-]/g, '' ) }, { nopreview: true } );
			}, { id: pid } ), pid ) );
		}
		return box;
	};

	R.inputs = function ( f, c ) {
		var mode = c.mode || 'labels';
		if ( ! Array.isArray( f.inputs ) || ! f.inputs.length || ( 'name' === f.type && 'simple' === f.nameFormat ) ) {
			return row( c.label, c.help, el( 'p.sabdah-ed-note', { text: T.noParts } ) );
		}
		var tbl = el( 'div.sabdah-ed-inputs.sabdah-ed-inputs--' + mode );
		f.inputs.forEach( function ( inp ) {
			var line = el( 'div.sabdah-ed-inputs__row' );
			var id = uid();
			if ( 'labels' === mode ) {
				var cb = el( 'input', { type: 'checkbox', id: id, 'aria-label': T.show + ': ' + ( inp.label || inp.id ) } );
				cb.checked = ! parseInt( inp.isHidden, 10 );
				cb.addEventListener( 'change', function () {
					inp.isHidden = cb.checked ? 0 : 1;
					line.classList.toggle( 'is-off', ! cb.checked );
					update( f, {} );
				} );
				line.appendChild( el( 'label.sabdah-ed-inputs__name', { 'for': id }, [ cb, el( 'span', { text: inp.label || inp.id } ) ] ) );
				line.appendChild( textInput( inp.customLabel, function ( v ) {
					inp.customLabel = v;
					update( f, {} );
				}, { placeholder: inp.label || '', 'aria-label': T.subLabel + ': ' + ( inp.label || inp.id ) } ) );
				line.classList.toggle( 'is-off', !! parseInt( inp.isHidden, 10 ) );
			} else {
				line.appendChild( el( 'label.sabdah-ed-inputs__name', { 'for': id, text: inp.customLabel || inp.label || inp.id } ) );
				var key = 'placeholders' === mode ? 'placeholder' : 'defaultValue';
				line.appendChild( textInput( inp[ key ], function ( v ) {
					inp[ key ] = v;
					update( f, {} );
				}, { id: id } ) );
				if ( parseInt( inp.isHidden, 10 ) ) {
					line.classList.add( 'is-off' );
				}
			}
			tbl.appendChild( line );
		} );
		var head = 'labels' === mode ? el( 'div.sabdah-ed-inputs__head', {}, [ el( 'span', { text: T.subInput } ), el( 'span', { text: T.subLabel } ) ] ) : null;
		return row( c.label, c.help, el( 'div', {}, [ head, tbl ] ) );
	};

	R.imagestyle = function ( f, c ) {
		var box = el( 'div' );
		var id = uid();
		box.appendChild( row( c.label, c.help, selectInput( c.options || {}, f.imageChoiceStyle || 'square', function ( v ) {
			update( f, { imageChoiceStyle: v } );
		}, { id: id } ), id ) );
		box.appendChild( toggle( T.showLabel, undefined === f.imageChoiceShowLabel ? true : parseInt( f.imageChoiceShowLabel, 10 ) === 1, function ( on ) {
			update( f, { imageChoiceShowLabel: on ? 1 : 0 } );
		} ) );
		return box;
	};

	R.pagebutton = function ( f, c ) {
		var b = f[ c.prop ] = f[ c.prop ] || { type: 'text', text: 'nextButton' === c.prop ? T.next : T.previous, imageUrl: '' };
		var section = el( 'div.sabdah-ed-group-box' );
		section.appendChild( el( 'div.sabdah-ed-subhead', {}, [ el( 'span', { text: c.label } ), tip( c.help ) ] ) );
		section.appendChild( buttonEditor( b, function () {
			update( f, {} );
		}, {
			extra: c.logic ? function ( wrap ) {
				var lbox = el( 'div.sabdah-ed-logicwrap' );
				LogicUI.render( lbox, b.conditionalLogic || null, S.form, function ( logic ) {
					b.conditionalLogic = logic;
					update( f, {} );
				}, { subject: T.logicNextSubject } );
				wrap.appendChild( lbox );
			} : null
		} ) );
		return section;
	};

	R.logic = function ( f, c ) {
		var box = el( 'div.sabdah-ed-logicwrap' );
		box.appendChild( el( 'p.sabdah-ed-note', { text: c.help } ) );
		var holder = el( 'div' );
		box.appendChild( holder );
		LogicUI.render( holder, f.conditionalLogic || null, S.form, function ( logic ) {
			update( f, { conditionalLogic: logic }, { nopreview: true } );
		}, { excludeId: f.id, enableLabel: c.label } );
		return box;
	};

	/* Choices editor */
	R.choices = function ( f, c ) {
		f.choices = Array.isArray( f.choices ) ? f.choices : [];
		var multi = 'checkbox' === f.type || 'multiselect' === f.type || ( 'image_choice' === f.type && parseInt( f.multiple, 10 ) === 1 );
		var showValues = parseInt( f.enableChoiceValue, 10 ) === 1;
		var withImages = 'image_choice' === f.type;
		var box = el( 'div.sabdah-ed-choices' + ( showValues ? '.has-values' : '' ) + ( withImages ? '.has-images' : '' ) );
		var list = el( 'ul.sabdah-ed-choices__list' );

		function changed( rerender ) {
			if ( 'checkbox' === f.type || 'image_choice' === f.type ) {
				regenChoiceInputs( f );
			}
			update( f, {}, { rerender: !! rerender } );
		}

		function moveChoice( from, to ) {
			if ( to < 0 || to >= f.choices.length || from === to ) {
				return;
			}
			var item = f.choices.splice( from, 1 )[ 0 ];
			f.choices.splice( to, 0, item );
			changed( true );
			var h = settingsBox.querySelectorAll( '.sabdah-ed-choices__drag' )[ to ];
			if ( h ) {
				h.focus();
			}
		}

		f.choices.forEach( function ( ch, i ) {
			var li = el( 'li.sabdah-ed-choice', { 'data-index': i } );
			var handle = el( 'button.sabdah-ed-choices__drag', { type: 'button', 'aria-label': T.dragChoice + ': ' + ch.text, title: T.dragChoice }, [ icon( 'dashicons-menu' ) ] );
			handle.addEventListener( 'keydown', function ( e ) {
				if ( 'ArrowUp' === e.key || 'ArrowDown' === e.key ) {
					e.preventDefault();
					moveChoice( i, i + ( 'ArrowUp' === e.key ? -1 : 1 ) );
				}
			} );
			handle.addEventListener( 'pointerdown', function ( e ) {
				startChoiceDrag( e, li, list, function ( to ) {
					moveChoice( i, to );
				} );
			} );
			var def = el( 'input.sabdah-ed-choice__default', { type: multi ? 'checkbox' : 'radio', name: 'sabdah-def-' + f.id, 'aria-label': T.defaultChoice + ': ' + ch.text, title: T.defaultChoice } );
			def.checked = !! parseInt( ch.isSelected, 10 );
			def.addEventListener( 'click', function () {
				if ( multi ) {
					ch.isSelected = def.checked ? 1 : 0;
				} else {
					var was = !! parseInt( ch.isSelected, 10 );
					f.choices.forEach( function ( x ) {
						x.isSelected = 0;
					} );
					ch.isSelected = was ? 0 : 1;
					def.checked = ! was;
				}
				changed( false );
			} );
			var txt = textInput( ch.text, function ( v ) {
				if ( ! showValues ) {
					ch.value = v;
				}
				ch.text = v;
				changed( false );
			}, { 'aria-label': T.choiceText + ' ' + ( i + 1 ), 'class': 'sabdah-ed-choice__text' } );
			li.appendChild( handle );
			li.appendChild( def );
			if ( withImages ) {
				var imgBtn = el( 'button.sabdah-ed-choice__img', {
					type: 'button',
					'aria-label': T.choiceImage + ': ' + ch.text,
					title: T.choiceImage,
					onclick: function () {
						mediaPick( function ( a ) {
							ch.imageUrl = a.url;
							ch.imageId = a.id;
							changed( true );
						} );
					}
				}, [ ch.imageUrl ? el( 'img', { src: ch.imageUrl, alt: '' } ) : icon( 'dashicons-format-image' ) ] );
				li.appendChild( imgBtn );
			}
			li.appendChild( txt );
			if ( showValues ) {
				li.appendChild( textInput( ch.value, function ( v ) {
					ch.value = v;
					changed( false );
				}, { 'aria-label': T.choiceValue + ' ' + ( i + 1 ), placeholder: T.choiceValue, 'class': 'sabdah-ed-choice__value' } ) );
			}
			if ( withImages && ch.imageUrl ) {
				li.appendChild( el( 'button.sabdah-ed-iconbtn', {
					type: 'button',
					'aria-label': T.removeImage,
					title: T.removeImage,
					onclick: function () {
						delete ch.imageUrl;
						delete ch.imageId;
						changed( true );
					}
				}, [ icon( 'dashicons-format-image' ), icon( 'dashicons-no-alt' ) ] ) );
			}
			li.appendChild( el( 'button.sabdah-ed-iconbtn', {
				type: 'button',
				'aria-label': T.addChoice,
				title: T.addChoice,
				onclick: function () {
					f.choices.splice( i + 1, 0, { text: T.newChoice, value: T.newChoice, isSelected: 0 } );
					changed( true );
					var inputs = settingsBox.querySelectorAll( '.sabdah-ed-choice__text' );
					if ( inputs[ i + 1 ] ) {
						inputs[ i + 1 ].focus();
						inputs[ i + 1 ].select();
					}
				}
			}, [ icon( 'dashicons-plus' ) ] ) );
			if ( f.choices.length > 1 ) {
				li.appendChild( el( 'button.sabdah-ed-iconbtn', {
					type: 'button',
					'aria-label': T.removeChoice + ': ' + ch.text,
					title: T.removeChoice,
					onclick: function () {
						f.choices.splice( i, 1 );
						changed( true );
					}
				}, [ icon( 'dashicons-minus' ) ] ) );
			}
			list.appendChild( li );
		} );
		box.appendChild( list );
		if ( ! f.choices.length ) {
			box.appendChild( el( 'button.sabdah-btn.sabdah-btn--ghost.sabdah-btn--small', {
				type: 'button',
				onclick: function () {
					f.choices.push( { text: T.newChoice, value: T.newChoice, isSelected: 0 } );
					changed( true );
				}
			}, [ icon( 'dashicons-plus' ), T.addChoice ] ) );
		}
		var foot = el( 'div.sabdah-ed-choices__foot' );
		foot.appendChild( el( 'label.sabdah-ed-check', {}, [
			( function () {
				var cb = el( 'input', { type: 'checkbox' } );
				cb.checked = showValues;
				cb.addEventListener( 'change', function () {
					update( f, { enableChoiceValue: cb.checked ? 1 : 0 }, { rerender: true } );
				} );
				return cb;
			}() ),
			el( 'span', { text: T.showValues } ),
			tip( T.showValuesHelp )
		] ) );
		foot.appendChild( el( 'button.sabdah-btn.sabdah-btn--ghost.sabdah-btn--small', {
			type: 'button',
			onclick: function () {
				openBulk( f, changed );
			}
		}, [ T.bulkAdd ] ) );
		box.appendChild( foot );
		return row( c.label, c.help, box );
	};

	function startChoiceDrag( e, li, list, done ) {
		if ( 0 !== e.button ) {
			return;
		}
		e.preventDefault();
		var items = Array.prototype.slice.call( list.children );
		var from = items.indexOf( li );
		var to = from;
		li.classList.add( 'is-dragging' );
		function move( ev ) {
			to = from;
			var y = ev.clientY;
			items.forEach( function ( it, i ) {
				var r = it.getBoundingClientRect();
				if ( y > r.top + r.height / 2 && i > from ) {
					to = i;
				}
				if ( y < r.top + r.height / 2 && i < from && i < to ) {
					to = i;
				}
			} );
			items.forEach( function ( it, i ) {
				it.classList.toggle( 'is-drop-before', i === to && to < from );
				it.classList.toggle( 'is-drop-after', i === to && to > from );
			} );
		}
		function up() {
			document.removeEventListener( 'pointermove', move );
			document.removeEventListener( 'pointerup', up );
			items.forEach( function ( it ) {
				it.classList.remove( 'is-drop-before', 'is-drop-after', 'is-dragging' );
			} );
			if ( to !== from ) {
				done( to );
			}
		}
		document.addEventListener( 'pointermove', move );
		document.addEventListener( 'pointerup', up );
	}

	/* Bulk add modal */
	function openBulk( f, changed ) {
		var prev = document.activeElement;
		var taId = uid();
		var ta = el( 'textarea.sabdah-ed-input.sabdah-ed-bulk__text', { id: taId, rows: '14' } );
		ta.value = f.choices.map( function ( ch ) {
			return ch.value !== ch.text && parseInt( f.enableChoiceValue, 10 ) ? ch.text + '|' + ch.value : ch.text;
		} ).join( '\n' );
		var lists = el( 'ul.sabdah-ed-bulk__lists' );
		( D.bulk || [] ).forEach( function ( l ) {
			lists.appendChild( el( 'li', {}, [ el( 'button.sabdah-ed-bulk__list', {
				type: 'button',
				text: l.label,
				onclick: function ( e ) {
					lists.querySelectorAll( 'button' ).forEach( function ( b ) {
						b.classList.remove( 'is-active' );
					} );
					e.currentTarget.classList.add( 'is-active' );
					ta.value = l.items.join( '\n' );
				}
			} ) ] ) );
		} );
		var replaceCb = el( 'input', { type: 'checkbox' } );
		replaceCb.checked = true;
		var titleId = uid();
		var modal = el( 'div.sabdah-modal.sabdah-ed-bulk', { role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': titleId } );
		function close() {
			modal.remove();
			document.removeEventListener( 'keydown', onKey, true );
			if ( prev ) {
				prev.focus();
			}
		}
		function onKey( e ) {
			if ( 'Escape' === e.key ) {
				e.stopPropagation();
				close();
			}
		}
		var box = el( 'div.sabdah-modal__box.sabdah-ed-bulk__box', {}, [
			el( 'div.sabdah-modal__head', {}, [
				el( 'h2.sabdah-modal__title', { id: titleId, text: T.bulkAdd } ),
				el( 'button.sabdah-modal__close', { type: 'button', 'aria-label': T.close, onclick: close }, [ icon( 'dashicons-no-alt' ) ] )
			] ),
			el( 'div.sabdah-modal__body', {}, [
				el( 'p.sabdah-ed-note', { text: T.bulkHelp } ),
				el( 'div.sabdah-ed-bulk__grid', {}, [ lists, el( 'div', {}, [ el( 'label.screen-reader-text', { 'for': taId, text: T.choices || T.bulkAdd } ), ta ] ) ] )
			] ),
			el( 'div.sabdah-modal__foot', {}, [
				el( 'label.sabdah-ed-check.sabdah-ed-bulk__replace', {}, [ replaceCb, el( 'span', { text: T.bulkReplace } ) ] ),
				el( 'button.sabdah-btn.sabdah-btn--ghost', { type: 'button', text: T.cancel, onclick: close } ),
				el( 'button.sabdah-btn', {
					type: 'button',
					text: T.bulkInsert,
					onclick: function () {
						var items = ta.value.split( /\r?\n/ ).map( function ( s ) {
							return s.trim();
						} ).filter( Boolean ).map( function ( s ) {
							var parts = s.split( '|' );
							var text = parts[ 0 ].trim();
							var value = parts.length > 1 ? parts.slice( 1 ).join( '|' ).trim() : text;
							return { text: text, value: value, isSelected: 0 };
						} );
						var hasValues = items.some( function ( x ) {
							return x.value !== x.text;
						} );
						f.choices = replaceCb.checked ? items : f.choices.concat( items );
						if ( hasValues ) {
							f.enableChoiceValue = 1;
						}
						close();
						changed( true );
					}
				} )
			] )
		] );
		modal.appendChild( box );
		modal.addEventListener( 'click', function ( e ) {
			if ( e.target === modal ) {
				close();
			}
		} );
		document.body.appendChild( modal );
		document.addEventListener( 'keydown', onKey, true );
		ta.focus();
	}

	/* ---------- settings panel views ---------- */

	function panelHead( iconName, title, desc, badge ) {
		return el( 'div.sabdah-ed-fhead', {}, [
			el( 'span.sabdah-ed-fhead__icon', {}, [ icon( iconName ) ] ),
			el( 'div.sabdah-ed-fhead__text', {}, [
				el( 'strong.sabdah-ed-fhead__title', { text: title } ),
				desc ? el( 'span.sabdah-ed-fhead__desc', { text: desc } ) : null
			] ),
			badge ? el( 'span.sabdah-ed-fhead__badge', { text: badge } ) : null
		] );
	}

	function accordion( key, title, content ) {
		var open = !! S.openPanels[ key ];
		var bodyId = uid( 'sabdah-ed-acc-' );
		var btn = el( 'button.sabdah-ed-acc__toggle', { type: 'button', 'aria-expanded': open ? 'true' : 'false', 'aria-controls': bodyId }, [
			el( 'span', { text: title } ),
			icon( 'dashicons-arrow-down-alt2' )
		] );
		var body = el( 'div.sabdah-ed-acc__body', { id: bodyId } );
		body.hidden = ! open;
		body.appendChild( content );
		var sec = el( 'section.sabdah-ed-acc' + ( open ? '.is-open' : '' ), { 'data-panel': key }, [ el( 'h3.sabdah-ed-acc__head', {}, [ btn ] ), body ] );
		btn.addEventListener( 'click', function () {
			var now = body.hidden;
			body.hidden = ! now;
			S.openPanels[ key ] = now;
			sec.classList.toggle( 'is-open', now );
			btn.setAttribute( 'aria-expanded', now ? 'true' : 'false' );
		} );
		return sec;
	}

	function renderFieldSettings( f ) {
		var t = types[ f.type ] || { title: f.type, icon: 'dashicons-editor-textcolor', description: '', settings: [] };
		var allowed = t.settings || [];
		settingsBox.appendChild( panelHead( t.icon, t.title, t.description, T.id + ': ' + f.id ) );
		var label = el( 'p.sabdah-ed-fhead__label', { text: fieldName( f ) } );
		label.hidden = true;
		settingsBox.appendChild( label );
		var panels = {};
		var lastGroup = {};
		Object.keys( controls ).forEach( function ( key ) {
			var c = controls[ key ];
			if ( allowed.indexOf( key ) === -1 || ! R[ c.control ] ) {
				return;
			}
			panels[ c.panel ] = panels[ c.panel ] || el( 'div.sabdah-ed-panelbody' );
			if ( c.group && lastGroup[ c.panel ] !== c.group ) {
				panels[ c.panel ].appendChild( el( 'div.sabdah-ed-subhead' + ( c.groupHelp ? '.sabdah-ed-subhead--spam' : '' ), {}, [ c.groupHelp ? icon( 'dashicons-shield' ) : null, el( 'span', { text: c.group } ), tip( c.groupHelp ) ] ) );
			}
			lastGroup[ c.panel ] = c.group || '';
			var node = R[ c.control ]( f, c, key );
			node.setAttribute( 'data-control', key );
			panels[ c.panel ].appendChild( node );
		} );
		Object.keys( D.panels ).forEach( function ( p ) {
			if ( panels[ p ] ) {
				var title = D.panels[ p ];
				var acc = accordion( p, title, panels[ p ] );
				if ( 'logic' === p && f.conditionalLogic ) {
					acc.querySelector( '.sabdah-ed-acc__toggle span' ).appendChild( el( 'span.sabdah-ed-pill', { text: '●' } ) );
				}
				settingsBox.appendChild( acc );
			}
		} );
	}

	function renderFormSettings() {
		settingsBox.appendChild( panelHead( 'dashicons-feedback', T.formSettings, T.formSettingsDesc ) );
		var body = el( 'div.sabdah-ed-panelbody.sabdah-ed-panelbody--flat' );
		var tid = uid(), did = uid();
		body.appendChild( row( T.formTitle, null, textInput( S.form.title, function ( v ) {
			S.form.title = v;
			markDirty();
			renderHeading();
		}, { id: tid } ), tid ) );
		var ta = el( 'textarea.sabdah-ed-input', { id: did, rows: '4' } );
		ta.value = S.form.description || '';
		ta.addEventListener( 'input', function () {
			S.form.description = ta.value;
			markDirty();
			renderHeading();
		} );
		body.appendChild( row( T.formDescription, null, ta, did ) );
		settingsBox.appendChild( body );
	}

	function renderButtonSettings() {
		var b = S.form.button = S.form.button || { type: 'text', text: 'Submit', imageUrl: '', width: 'auto', location: 'bottom', conditionalLogic: null };
		settingsBox.appendChild( panelHead( 'dashicons-button', T.submitButton, T.submitButtonDesc ) );
		var body = el( 'div.sabdah-ed-panelbody' );
		body.appendChild( buttonEditor( b, function () {
			markDirty();
			renderSubmit();
		} ) );
		body.appendChild( row( T.buttonWidth, null, radios( 'bwidth', { auto: T.widthAuto, full: T.widthFull }, b.width || 'auto', function ( v ) {
			b.width = v;
			markDirty();
			renderSubmit();
		}, T.buttonWidth ) ) );
		body.appendChild( row( T.buttonLocation, null, radios( 'bloc', { bottom: T.locBottom, inline: T.locInline }, b.location || 'bottom', function ( v ) {
			b.location = v;
			markDirty();
			renderSubmit();
		}, T.buttonLocation ) ) );
		if ( undefined === S.openPanels[ 'button-general' ] ) {
			S.openPanels[ 'button-general' ] = true;
		}
		settingsBox.appendChild( accordion( 'button-general', D.panels.general, body ) );
		var lbox = el( 'div.sabdah-ed-logicwrap', {}, [ el( 'p.sabdah-ed-note', { text: T.buttonLogicHelp } ) ] );
		var holder = el( 'div' );
		lbox.appendChild( holder );
		LogicUI.render( holder, b.conditionalLogic || null, S.form, function ( logic ) {
			b.conditionalLogic = logic;
			markDirty();
			renderSubmit();
		}, { subject: T.logicSubmitSubject } );
		settingsBox.appendChild( accordion( 'logic', D.panels.logic, lbox ) );
	}

	function renderPaginationSettings( focusLast ) {
		syncPagination();
		var p = S.form.pagination;
		settingsBox.appendChild( panelHead( 'dashicons-media-document', T.pagination, T.paginationDesc ) );
		var body = el( 'div.sabdah-ed-panelbody' );
		body.appendChild( row( T.progressType, T.progressHelp, radios( 'ptype', { percentage: T.progressBar, steps: T.steps, none: T.none }, p.type || 'percentage', function ( v ) {
			p.type = v;
			markDirty();
			renderPaging();
			renderSettings();
		}, T.progressType ) ) );
		if ( 'none' !== p.type ) {
			var names = el( 'div.sabdah-ed-rows' );
			p.pages.forEach( function ( name, i ) {
				var id = uid();
				names.appendChild( el( 'div.sabdah-ed-rowline.sabdah-ed-rowline--labelled', {}, [
					el( 'label.sabdah-ed-sublabel', { 'for': id, text: fmt( T.pageN, i + 1 ) } ),
					textInput( name, function ( v ) {
						p.pages[ i ] = v;
						markDirty();
					}, { id: id } )
				] ) );
			} );
			body.appendChild( row( T.pageNames, T.pageNamesHelp, names ) );
		}
		if ( 'percentage' === p.type || ! p.type ) {
			var cid = uid();
			var colorText = textInput( p.color, function ( v ) {
				p.color = v;
				if ( /^#[0-9a-f]{6}$/i.test( v ) ) {
					colorPick.value = v;
				}
				markDirty();
			}, { id: cid, placeholder: '#5b3df5', maxlength: '7' } );
			var colorPick = el( 'input.sabdah-ed-color', { type: 'color', 'aria-label': T.progressColor } );
			colorPick.value = /^#[0-9a-f]{6}$/i.test( p.color || '' ) ? p.color : '#5b3df5';
			colorPick.addEventListener( 'input', function () {
				p.color = colorPick.value;
				colorText.value = colorPick.value;
				markDirty();
			} );
			body.appendChild( row( T.progressColor, T.progressColorHelp, el( 'div.sabdah-ed-inline', {}, [ colorPick, colorText ] ), cid ) );
			var ctid = uid();
			body.appendChild( row( T.completionText, T.completionHelp, textInput( p.completionText, function ( v ) {
				p.completionText = v;
				markDirty();
			}, { id: ctid } ), ctid ) );
			body.appendChild( toggle( T.showOnConfirm, parseInt( p.showOnConfirmation, 10 ) === 1, function ( on ) {
				p.showOnConfirmation = on ? 1 : 0;
				markDirty();
			} ) );
		}
		if ( undefined === S.openPanels[ 'paging-general' ] ) {
			S.openPanels[ 'paging-general' ] = true;
		}
		settingsBox.appendChild( accordion( 'paging-general', D.panels.general, body ) );
		var lb = S.form.lastPageButton = S.form.lastPageButton || { type: 'text', text: T.previous, imageUrl: '' };
		var last = el( 'div.sabdah-ed-panelbody', {}, [ el( 'p.sabdah-ed-note', { text: T.lastPageHelp } ), buttonEditor( lb, function () {
			markDirty();
			renderPaging();
		} ) ] );
		if ( focusLast ) {
			S.openPanels[ 'paging-last' ] = true;
		}
		var acc = accordion( 'paging-last', T.lastPageButton, last );
		settingsBox.appendChild( acc );
		if ( focusLast ) {
			setTimeout( function () {
				acc.scrollIntoView( { block: 'start' } );
			}, 0 );
		}
	}

	var pagingFocusLast = false;

	function renderSettings() {
		var scroll = $( 'sabdah-ed-panel-settings' ).scrollTop;
		var active = document.activeElement;
		var activeKey = active && settingsBox.contains( active ) ? active.closest( '[data-control]' ) : null;
		settingsBox.innerHTML = '';
		var sel = S.selected;
		if ( 'form' === sel ) {
			renderFormSettings();
		} else if ( 'button' === sel ) {
			renderButtonSettings();
		} else if ( 'pagination' === sel ) {
			renderPaginationSettings( pagingFocusLast );
			pagingFocusLast = false;
		} else if ( sel && fieldById( sel ) ) {
			renderFieldSettings( fieldById( sel ) );
		} else {
			settingsBox.appendChild( el( 'div.sabdah-ed-noselect', {}, [ icon( 'dashicons-admin-generic' ), el( 'p', { text: T.selectField } ) ] ) );
		}
		$( 'sabdah-ed-panel-settings' ).scrollTop = scroll;
		if ( activeKey ) {
			var again = settingsBox.querySelector( '[data-control="' + activeKey.getAttribute( 'data-control' ) + '"]' );
			var target = again ? again.querySelector( 'input, select, textarea, button' ) : null;
			if ( target ) {
				target.focus( { preventScroll: true } );
			}
		}
	}

	/* ------------------------------------------------------------------ *
	 * Save
	 * ------------------------------------------------------------------ */

	function save() {
		if ( S.saving ) {
			return;
		}
		S.saving = true;
		saveBtn.classList.add( 'is-busy' );
		saveBtn.setAttribute( 'aria-busy', 'true' );
		saveBtn.querySelector( '.sabdah-ed-save__text' ).textContent = T.saving;
		var payload = {
			title: S.form.title,
			description: S.form.description,
			fields: S.form.fields.map( function ( f ) {
				return clone( f );
			} ),
			button: S.form.button,
			pagination: S.form.pagination,
			lastPageButton: S.form.lastPageButton
		};
		post( 'sabdah_save_form', { form: JSON.stringify( payload ) } ).then( function ( res ) {
			if ( res && res.success ) {
				S.dirty = false;
				statusEl.textContent = '';
				statusEl.classList.remove( 'is-dirty' );
				var opt = document.querySelector( '#sabdah-switcher option[selected], #sabdah-switcher option:checked' );
				if ( opt && res.data && res.data.title ) {
					opt.textContent = res.data.title;
				}
				toast( T.saved );
				announce( T.saved );
			} else {
				toast( ( res && res.data && res.data.message ) || T.saveError, null, true );
				announce( T.saveError );
			}
		} ).catch( function () {
			toast( T.saveError, null, true );
		} ).then( function () {
			S.saving = false;
			saveBtn.classList.remove( 'is-busy' );
			saveBtn.removeAttribute( 'aria-busy' );
			saveBtn.querySelector( '.sabdah-ed-save__text' ).textContent = T.saveForm;
		} );
	}

	/* ------------------------------------------------------------------ *
	 * Sidebar: tabs, search, palette
	 * ------------------------------------------------------------------ */

	function toggleSide( force ) {
		var open = 'boolean' === typeof force ? force : ! root.classList.contains( 'is-side-open' );
		root.classList.toggle( 'is-side-open', open );
		var b = $( 'sabdah-ed-sidetoggle' );
		b.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		b.querySelector( '.screen-reader-text' ).textContent = open ? T.collapseSidebar : T.showSidebar;
	}

	function bindSidebar() {
		$( 'sabdah-ed-tab-add' ).addEventListener( 'click', function () {
			setTab( 'add' );
		} );
		$( 'sabdah-ed-tab-settings' ).addEventListener( 'click', function () {
			setTab( 'settings' );
		} );
		[ $( 'sabdah-ed-tab-add' ), $( 'sabdah-ed-tab-settings' ) ].forEach( function ( tab ) {
			tab.addEventListener( 'keydown', function ( e ) {
				if ( 'ArrowLeft' === e.key || 'ArrowRight' === e.key ) {
					e.preventDefault();
					var toAdd = 'sabdah-ed-tab-settings' === tab.id;
					setTab( toAdd ? 'add' : 'settings' );
					$( toAdd ? 'sabdah-ed-tab-add' : 'sabdah-ed-tab-settings' ).focus();
				}
			} );
		} );
		$( 'sabdah-ed-sidetoggle' ).addEventListener( 'click', function () {
			toggleSide();
		} );

		var search = $( 'sabdah-ed-search' );
		search.addEventListener( 'input', function () {
			var q = search.value.trim().toLowerCase();
			setTab( 'add' );
			var any = false;
			root.querySelectorAll( '.sabdah-ed-group' ).forEach( function ( g ) {
				var shown = 0;
				g.querySelectorAll( '.sabdah-ed-add' ).forEach( function ( b ) {
					var ok = ! q || b.getAttribute( 'data-search' ).indexOf( q ) !== -1;
					b.hidden = ! ok;
					if ( ok ) {
						shown++;
					}
				} );
				g.hidden = ! shown;
				if ( q && shown ) {
					g.classList.add( 'is-open' );
					g.querySelector( '.sabdah-ed-group__body' ).hidden = false;
					g.querySelector( '.sabdah-ed-group__toggle' ).setAttribute( 'aria-expanded', 'true' );
				}
				any = any || shown > 0;
			} );
			$( 'sabdah-ed-nomatch' ).hidden = any;
		} );
		search.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault();
				var first = root.querySelector( '.sabdah-ed-add:not([hidden])' );
				if ( first && search.value.trim() ) {
					addField( first.getAttribute( 'data-type' ) );
				}
			}
		} );

		root.querySelectorAll( '.sabdah-ed-group__toggle' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				var g = b.closest( '.sabdah-ed-group' );
				var body = g.querySelector( '.sabdah-ed-group__body' );
				var open = body.hidden;
				body.hidden = ! open;
				g.classList.toggle( 'is-open', open );
				b.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			} );
		} );

		root.querySelectorAll( '.sabdah-ed-add' ).forEach( function ( b ) {
			var type = b.getAttribute( 'data-type' );
			b.addEventListener( 'click', function () {
				addField( type );
			} );
			b.addEventListener( 'pointerdown', function ( e ) {
				startDrag( e, { kind: 'new', type: type } );
			} );
		} );
	}

	/* ------------------------------------------------------------------ *
	 * Canvas blocks: heading, paging, submit
	 * ------------------------------------------------------------------ */

	function bindBlock( id, what ) {
		var n = $( id );
		function go() {
			if ( 'pagination-last' === what ) {
				pagingFocusLast = true;
				select( 'pagination', true );
				return;
			}
			select( what, true );
		}
		n.addEventListener( 'click', go );
		n.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key || ' ' === e.key ) {
				e.preventDefault();
				go();
			}
		} );
	}

	/* ------------------------------------------------------------------ *
	 * Boot
	 * ------------------------------------------------------------------ */

	bindSidebar();
	bindBlock( 'sabdah-ed-heading', 'form' );
	bindBlock( 'sabdah-ed-submit', 'button' );
	bindBlock( 'sabdah-ed-paging-start', 'pagination' );
	bindBlock( 'sabdah-ed-paging-end', 'pagination-last' );
	$( 'sabdah-ed-empty' ).addEventListener( 'click', function () {
		setTab( 'add' );
		toggleSide( true );
		var first = root.querySelector( '.sabdah-ed-add' );
		if ( first ) {
			first.focus();
		}
	} );
	saveBtn.addEventListener( 'click', save );

	document.addEventListener( 'keydown', function ( e ) {
		if ( ( e.ctrlKey || e.metaKey ) && ! e.altKey && ( 's' === e.key || 'S' === e.key ) ) {
			e.preventDefault();
			save();
		}
	} );

	window.addEventListener( 'beforeunload', function ( e ) {
		if ( S.dirty ) {
			e.preventDefault();
			e.returnValue = T.leave;
			return T.leave;
		}
	} );

	// Do not warn when the user saves and then leaves through our own links.
	syncPagination();
	renderHeading();
	renderFields();
	renderSettings();

	// Small API for other scripts and tests.
	window.SabdahEditor = {
		state: S,
		addField: addField,
		select: select,
		save: save,
		rows: rows
	};
}() );
