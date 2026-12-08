/**
 * Lekhana Blogger Pro – layout builder CSS generator.
 * Mirrors LKBP_Builder::css() in PHP rule for rule, so the live canvas looks exactly like the saved page.
 * No dependencies. Exposes window.LKBPCss.
 */
( function () {
	'use strict';

	var SIZE_RE = /^-?(\d+\.?\d*|\.\d+)(px|em|rem|%|vw|vh|ch)?$/;

	function num( n ) {
		var s = ( +n || 0 ).toFixed( 4 ).replace( /\.?0+$/, '' );
		return '-0' === s ? '0' : s;
	}

	function cleanSize( v ) {
		v = String( null == v ? '' : v ).trim().toLowerCase();
		return SIZE_RE.test( v ) ? v : '';
	}

	function cleanColor( v ) {
		v = String( null == v ? '' : v ).trim();
		if ( /^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i.test( v ) ) {
			return v.toLowerCase();
		}
		if ( /^(rgba?|hsla?)\(\s*[0-9.,%\s\/deg]+\)$/i.test( v ) ) {
			return v.replace( /\s+/g, '' ).toLowerCase();
		}
		if ( [ 'transparent', 'currentcolor', 'inherit' ].indexOf( v.toLowerCase() ) > -1 ) {
			return v.toLowerCase();
		}
		if ( /^global:[a-z0-9_\-]+$/.test( v ) ) {
			return v;
		}
		if ( /^var\(--[a-z0-9_\-]+\)$/i.test( v ) ) {
			return v;
		}
		return '';
	}

	function cleanFont( v ) {
		v = String( null == v ? '' : v ).trim();
		if ( /^global:[a-z0-9_\-]+$/.test( v ) ) {
			return v;
		}
		if ( /^var\(--[a-z0-9_\-|]+\)$/i.test( v ) ) {
			return v;
		}
		v = v.replace( /[^a-zA-Z0-9 ,'"\-_]/g, '' ).trim();
		return '' === v ? 'inherit' : v;
	}

	function cssColor( v ) {
		v = cleanColor( v );
		return 0 === v.indexOf( 'global:' ) ? 'var(--lkbb-c-' + v.slice( 7 ) + ')' : v;
	}

	function cssFont( v ) {
		v = cleanFont( v );
		return 0 === v.indexOf( 'global:' ) ? 'var(--lkbb-f-' + v.slice( 7 ) + ')' : v;
	}

	function isNumeric( v ) {
		if ( 'number' === typeof v ) {
			return isFinite( v );
		}
		return 'string' === typeof v && '' !== v.trim() && /^\s*-?(\d+\.?\d*|\.\d+)(e[+-]?\d+)?\s*$/i.test( v );
	}

	function isEmpty( v ) {
		if ( null == v || '' === v || false === v ) {
			return true;
		}
		if ( Array.isArray( v ) ) {
			return 0 === v.length;
		}
		return 'object' === typeof v && 0 === Object.keys( v ).length;
	}

	function fill( tpl, v ) {
		var out = String( tpl ).split( '{v}' ).join( v );
		return ';' === out.slice( -1 ) ? out : out + ';';
	}

	var POSITIONS = [ 'center center', 'top center', 'bottom center', 'center left', 'center right', 'top left', 'top right', 'bottom left', 'bottom right' ];

	function dimsCss( prop, v ) {
		if ( ! v || 'object' !== typeof v ) {
			return '';
		}
		var unit = [ 'px', 'em', 'rem', '%', 'vh', 'vw' ].indexOf( v.u ) > -1 ? v.u : 'px';
		var sides = { t: 'top', r: 'right', b: 'bottom', l: 'left' };
		var radii = { t: 'top-left', r: 'top-right', b: 'bottom-right', l: 'bottom-left' };
		var out = '';
		[ 't', 'r', 'b', 'l' ].forEach( function ( k ) {
			if ( null == v[ k ] || '' === v[ k ] || ! isNumeric( v[ k ] ) ) {
				return;
			}
			var val = num( v[ k ] ) + unit;
			if ( 'border-radius' === prop ) {
				out += 'border-' + radii[ k ] + '-radius:' + val + ';';
			} else if ( 'border-width' === prop ) {
				out += 'border-' + sides[ k ] + '-width:' + val + ';';
			} else {
				out += prop + '-' + sides[ k ] + ':' + val + ';';
			}
		} );
		return out;
	}

	function fieldCss( field, tpl, v ) {
		var out = '', c, keys, parts;
		switch ( field.type ) {
			case 'dims':
				return dimsCss( tpl, v );
			case 'typography':
				if ( ! v || 'object' !== typeof v ) {
					return '';
				}
				if ( v.family && 'inherit' !== v.family ) {
					out += 'font-family:' + cssFont( v.family ) + ';';
				}
				if ( v.size && '' !== cleanSize( v.size ) ) {
					out += 'font-size:' + cleanSize( v.size ) + ';';
				}
				if ( v.weight && /^([1-9]00|normal|bold)$/.test( String( v.weight ) ) ) {
					out += 'font-weight:' + v.weight + ';';
				}
				if ( v.lh && '' !== cleanSize( v.lh ) ) {
					out += 'line-height:' + cleanSize( v.lh ) + ';';
				}
				if ( null != v.ls && '' !== String( v.ls ) && '' !== cleanSize( v.ls ) ) {
					out += 'letter-spacing:' + cleanSize( v.ls ) + ';';
				}
				if ( v.transform && [ 'none', 'uppercase', 'lowercase', 'capitalize' ].indexOf( v.transform ) > -1 ) {
					out += 'text-transform:' + v.transform + ';';
				}
				if ( v.style && [ 'normal', 'italic' ].indexOf( v.style ) > -1 ) {
					out += 'font-style:' + v.style + ';';
				}
				if ( v.decoration && [ 'none', 'underline', 'line-through' ].indexOf( v.decoration ) > -1 ) {
					out += 'text-decoration:' + v.decoration + ';';
				}
				return out;
			case 'background':
				if ( ! v || 'object' !== typeof v ) {
					return '';
				}
				if ( 'gradient' === v.type ) {
					var c1 = cssColor( v.color ), c2 = cssColor( v.color2 );
					if ( '' === c1 || '' === c2 ) {
						return '';
					}
					var s1 = isNumeric( v.stop1 ) ? parseInt( v.stop1, 10 ) : 0;
					var s2 = isNumeric( v.stop2 ) ? parseInt( v.stop2, 10 ) : 100;
					if ( 'radial' === v.gtype ) {
						return 'background-image:radial-gradient(circle at center,' + c1 + ' ' + s1 + '%,' + c2 + ' ' + s2 + '%);';
					}
					var angle = isNumeric( v.angle ) ? parseInt( v.angle, 10 ) : 180;
					return 'background-image:linear-gradient(' + angle + 'deg,' + c1 + ' ' + s1 + '%,' + c2 + ' ' + s2 + '%);';
				}
				c = cssColor( v.color );
				if ( '' !== c ) {
					out += 'background-color:' + c + ';';
				}
				var url = v.image && v.image.url ? String( v.image.url ) : '';
				if ( url && /^(https?:\/\/|\/)/i.test( url ) ) {
					url = url.replace( /"/g, '%22' ).replace( /\(/g, '%28' ).replace( /\)/g, '%29' ).replace( / /g, '%20' );
					out += 'background-image:url("' + url + '");';
					var pos = POSITIONS.indexOf( v.position ) > -1 ? v.position : 'center center';
					var size = [ 'cover', 'contain', 'auto' ].indexOf( v.size ) > -1 ? v.size : 'cover';
					var rep = [ 'no-repeat', 'repeat', 'repeat-x', 'repeat-y' ].indexOf( v.repeat ) > -1 ? v.repeat : 'no-repeat';
					out += 'background-position:' + pos + ';background-size:' + size + ';background-repeat:' + rep + ';';
					if ( 'fixed' === v.attachment ) {
						out += 'background-attachment:fixed;';
					}
				}
				return out;
			case 'border':
				if ( ! v || 'object' !== typeof v || ! v.style ) {
					return '';
				}
				if ( 'none' === v.style ) {
					return 'border-style:none;';
				}
				out = 'border-style:' + ( [ 'solid', 'dashed', 'dotted', 'double' ].indexOf( v.style ) > -1 ? v.style : 'solid' ) + ';';
				var dims = dimsCss( 'border-width', v.width && 'object' === typeof v.width ? v.width : {} );
				out += '' !== dims ? dims : 'border-width:1px;';
				c = cssColor( v.color );
				if ( '' !== c ) {
					out += 'border-color:' + c + ';';
				}
				return out;
			case 'shadow':
			case 'text_shadow':
				if ( ! v || 'object' !== typeof v || ! v.on ) {
					return '';
				}
				c = cssColor( v.color );
				c = '' === c ? 'rgba(0,0,0,0.15)' : c;
				keys = 'shadow' === field.type ? [ 'x', 'y', 'blur', 'spread' ] : [ 'x', 'y', 'blur' ];
				parts = keys.map( function ( k ) {
					return num( isNumeric( v[ k ] ) ? v[ k ] : 0 ) + 'px';
				} );
				return ( 'shadow' === field.type ? 'box-shadow:' : 'text-shadow:' ) + ( 'shadow' === field.type && v.inset ? 'inset ' : '' ) + parts.join( ' ' ) + ' ' + c + ';';
			case 'color':
				c = cssColor( v );
				return '' === c ? '' : fill( tpl, c );
			case 'slider':
				if ( isNumeric( v ) ) {
					v = num( v );
				}
				c = cleanSize( v );
				return '' === c ? '' : fill( tpl, c );
			case 'number':
				return isNumeric( v ) ? fill( tpl, num( v ) ) : '';
			case 'switch':
				return v ? fill( tpl, '1' ) : '';
			default:
				if ( 'object' === typeof v ) {
					return '';
				}
				c = String( v ).replace( /[;{}<>"\\]/g, '' );
				return '' === c.trim() ? '' : fill( tpl, c );
		}
	}

	function condNorm( v ) {
		if ( true === v ) {
			return '1';
		}
		if ( false === v || null == v ) {
			return '';
		}
		if ( 'object' === typeof v ) {
			return JSON.stringify( v );
		}
		return String( v );
	}

	function conditionOk( field, s ) {
		if ( ! field.condition || ! field.condition.length ) {
			return true;
		}
		for ( var i = 0; i < field.condition.length; i++ ) {
			var key = field.condition[ i ][ 0 ], want = field.condition[ i ][ 1 ];
			var neg = '!' === key.slice( -1 );
			key = key.replace( /!+$/, '' );
			var val = condNorm( s[ key ] );
			var ok = want.some( function ( w ) {
				return condNorm( w ) === val;
			} );
			if ( neg ? ok : ! ok ) {
				return false;
			}
		}
		return true;
	}

	// Ordered field list of tabs (as exported by LKBP_Builder_Admin::js_tabs).
	function flatten( tabsList, out ) {
		( tabsList || [] ).forEach( function ( tab ) {
			tab.sections.forEach( function ( sec ) {
				sec.fields.forEach( function ( f ) {
					if ( ! out.map.hasOwnProperty( f.key ) ) {
						out.order.push( f.key );
					}
					out.map[ f.key ] = f;
				} );
			} );
		} );
		return out;
	}

	var cache = {};
	function fieldsFor( node, kind, cfg ) {
		var type = node.type || 'widget';
		var ck = 'page' === type ? 'page' : ( 'widget' === type ? 'w:' + node.widget : type );
		if ( cache[ ck ] && cache[ ck ].cfg === cfg ) {
			return cache[ ck ];
		}
		var out = { order: [], map: {}, cfg: cfg };
		if ( 'page' === type ) {
			flatten( cfg.page, out );
		} else if ( 'section' === type ) {
			flatten( cfg.section, out );
		} else if ( 'column' === type ) {
			flatten( cfg.column, out );
		} else {
			var w = cfg.widgets[ node.widget ];
			flatten( w ? w.tabs : [], out );
			flatten( cfg.advWidget, out );
		}
		cache[ ck ] = out;
		return out;
	}

	function settingsOf( node, kind, cfg ) {
		var s = Object.assign( {}, node.settings || {} );
		var extra = 'widget' === node.type && cfg.widgets[ node.widget ] ? cfg.widgets[ node.widget ].defaults || {} : {};
		var f = fieldsFor( node, kind, cfg );
		f.order.forEach( function ( key ) {
			if ( ! s.hasOwnProperty( key ) ) {
				if ( extra.hasOwnProperty( key ) ) {
					s[ key ] = extra[ key ];
				} else if ( f.map[ key ].hasOwnProperty( 'default' ) ) {
					s[ key ] = f.map[ key ][ 'default' ];
				}
			}
		} );
		return s;
	}

	function stripTags( css ) {
		return String( css ).replace( /<(script|style)[^>]*?>.*?<\/\1>/gis, '' ).replace( /<[^>]*>/g, '' ).trim().replace( /</g, '' );
	}

	function nodeCss( node, sel, kind, cfg, rules, custom ) {
		var f = fieldsFor( node, kind, cfg );
		var s = settingsOf( node, kind, cfg );
		var raw = node.settings || {};
		f.order.forEach( function ( key ) {
			var field = f.map[ key ];
			if ( ! field.css || ! field.css.length || ! conditionOk( field, s ) ) {
				return;
			}
			var devices = [ [ 'd', key ] ];
			if ( field.responsive ) {
				devices.push( [ 't', key + '_tablet' ], [ 'm', key + '_mobile' ] );
			}
			devices.forEach( function ( d ) {
				var v = 'd' === d[ 0 ] ? s[ d[ 1 ] ] : raw[ d[ 1 ] ];
				if ( isEmpty( v ) ) {
					return;
				}
				field.css.forEach( function ( pair ) {
					var decl = fieldCss( field, pair[ 1 ], v );
					if ( '' !== decl ) {
						rules[ d[ 0 ] ].push( pair[ 0 ].split( '{w}' ).join( sel ) + '{' + decl + '}' );
					}
				} );
			} );
		} );
		if ( raw._css && 'string' === typeof raw._css && raw._css.trim() ) {
			custom.push( stripTags( raw._css ).split( 'selector' ).join( sel ) );
		}
	}

	function cleanId( id ) {
		return String( id ).toLowerCase().replace( /[^a-z0-9]/g, '' );
	}

	function walk( nodes, root, kind, cfg, rules, custom ) {
		( nodes || [] ).forEach( function ( node ) {
			if ( ! node || ! node.id ) {
				return;
			}
			var sel = root + ' .lkbb-el-' + cleanId( node.id );
			if ( 'section' === node.type ) {
				nodeCss( node, sel, kind, cfg, rules, custom );
				var cols = node.children || [];
				var n = Math.max( 1, cols.length );
				cols.forEach( function ( col ) {
					if ( ! col || ! col.id ) {
						return;
					}
					var csel = root + ' .lkbb-el-' + cleanId( col.id );
					var w = col.settings ? col.settings.width : '';
					if ( isEmpty( w ) ) {
						rules.d.push( csel + '{width:' + num( 100 / n ) + '%;}' );
					}
					nodeCss( col, csel, kind, cfg, rules, custom );
					walk( col.children, root, kind, cfg, rules, custom );
				} );
			} else {
				nodeCss( node, sel, kind, cfg, rules, custom );
			}
		} );
	}

	function build( tree, tid, kind, cfg ) {
		var root = '.lkbb-tpl-' + ( parseInt( tid, 10 ) || 0 );
		var bp = cfg.breakpoints;
		var rules = {
			d: [],
			t: [ root + ' :where(.lkbb-stack-tablet > .lkbb-container > .lkbb-row) > .lkbb-col{width:100%;}', root + ' :where(.lkbb-stack-tablet.lkbb-reverse > .lkbb-container) > .lkbb-row{flex-direction:column-reverse;}' ],
			m: [ root + ' :where(.lkbb-stack-mobile > .lkbb-container > .lkbb-row, .lkbb-stack-tablet > .lkbb-container > .lkbb-row) > .lkbb-col{width:100%;}', root + ' :where(.lkbb-stack-mobile.lkbb-reverse > .lkbb-container) > .lkbb-row{flex-direction:column-reverse;}' ]
		};
		var custom = [];
		nodeCss( { type: 'page', id: 'page', settings: tree.settings && ! Array.isArray( tree.settings ) ? tree.settings : {} }, root, kind, cfg, rules, custom );
		walk( tree.content, root, kind, cfg, rules, custom );
		var out = rules.d.join( '\n' );
		out += '\n@media (max-width:' + bp[ 0 ] + 'px){\n' + rules.t.join( '\n' ) + '\n}';
		out += '\n@media (max-width:' + bp[ 1 ] + 'px){\n' + rules.m.join( '\n' ) + '\n}';
		var hide = [
			[ 'desktop', '(min-width:' + ( bp[ 0 ] + 1 ) + 'px)' ],
			[ 'tablet', '(min-width:' + ( bp[ 1 ] + 1 ) + 'px) and (max-width:' + bp[ 0 ] + 'px)' ],
			[ 'mobile', '(max-width:' + bp[ 1 ] + 'px)' ]
		];
		hide.forEach( function ( h ) {
			out += '\n@media ' + h[ 1 ] + '{' + root + ':not(.lkbb-editing) .lkbb-hide-' + h[ 0 ] + '{display:none !important;}' + root + '.lkbb-editing .lkbb-hide-' + h[ 0 ] + '{opacity:.35;}}';
		} );
		if ( custom.length ) {
			out += '\n' + custom.join( '\n' );
		}
		return out.replace( /^\n+/, '' );
	}

	window.LKBPCss = {
		build: build,
		fieldsFor: fieldsFor,
		settingsOf: settingsOf,
		conditionOk: conditionOk,
		cleanColor: cleanColor,
		cleanSize: cleanSize,
		isEmpty: isEmpty,
		num: num
	};
}() );
