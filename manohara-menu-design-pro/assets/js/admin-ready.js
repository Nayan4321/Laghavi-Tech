/* Manohara Menu Design Pro – the form of a ready mega menu: add, remove and reorder, live preview. */
( function ( $ ) {
	'use strict';
	var D = window.mnhpReady || {};
	var $ed = $( '.mnhr-editor' );
	if ( ! $ed.length ) {
		return;
	}

	// Field names follow the order on screen: mnhr[groups][0][items][1][title].
	function renumber() {
		$ed.find( '.mnhr-groups-list > .mnhr-group-box' ).each( function ( g ) {
			$( this ).find( '[name]' ).each( function () {
				this.name = this.name.replace( /^mnhr\[groups\]\[[^\]]*\]/, 'mnhr[groups][' + g + ']' );
			} );
			$( this ).find( '.mnhr-items > .mnhr-item-row' ).each( function ( i ) {
				$( this ).find( '[name]' ).each( function () {
					this.name = this.name.replace( /\[items\]\[[^\]]*\]/, '[items][' + i + ']' );
				} );
			} );
		} );
		$ed.find( '.mnhr-tiles-list > .mnhr-item-row' ).each( function ( t ) {
			$( this ).find( '[name]' ).each( function () {
				this.name = this.name.replace( /^mnhr\[tiles\]\[[^\]]*\]/, 'mnhr[tiles][' + t + ']' );
			} );
		} );
	}
	function tpl( cls ) {
		return $( $ed.find( 'template.' + cls ).html() );
	}
	function sortable() {
		$ed.find( '.mnhr-groups-list, .mnhr-tiles-list' ).sortable( { handle: '.mnhr-handle', items: '> div', update: changed } );
		$ed.find( '.mnhr-items' ).sortable( { handle: '.mnhr-handle', items: '> .mnhr-item-row', connectWith: '.mnhr-items', update: changed } );
	}

	$ed.on( 'click', '.mnhr-add-group', function () {
		$ed.find( '.mnhr-groups-list' ).append( tpl( 'mnhr-tpl-group' ) );
		sortable();
		changed();
	} );
	$ed.on( 'click', '.mnhr-add-item', function () {
		$( this ).siblings( '.mnhr-items' ).append( tpl( 'mnhr-tpl-item' ) );
		changed();
	} );
	$ed.on( 'click', '.mnhr-add-tile', function () {
		$ed.find( '.mnhr-tiles-list' ).append( tpl( 'mnhr-tpl-tile' ) );
		changed();
	} );
	$ed.on( 'click', '.mnhr-del-item, .mnhr-del-group', function () {
		var $row = $( this ).closest( $( this ).hasClass( 'mnhr-del-group' ) ? '.mnhr-group-box' : '.mnhr-item-row' );
		if ( $row.find( 'input[type=text], input[type=url]' ).filter( function () { return this.value; } ).length && ! window.confirm( D.i18n.remove ) ) { // eslint-disable-line no-alert
			return;
		}
		$row.remove();
		changed();
	} );

	// Design: show its sections; others stay in the form so switching back keeps them.
	$ed.on( 'change', '.mnhr-ed-design', function () {
		var d = this.value;
		$ed.attr( 'data-design', d );
		$ed.find( '.mnhr-ed-sec' ).each( function () {
			this.hidden = ( ' ' + $( this ).data( 'for' ) + ' ' ).indexOf( ' ' + d + ' ' ) < 0;
		} );
	} );

	// Live preview.
	var timer = null;
	function preview() {
		renumber();
		var data = $ed.closest( 'form' ).find( '[name^="mnhr"]' ).serializeArray();
		data.push( { name: 'action', value: 'mnhp_ready_preview' } );
		data.push( { name: 'nonce', value: D.nonce } );
		$.post( D.ajax, $.param( data ) ).done( function ( r ) {
			if ( r && r.success ) {
				$ed.find( '.mnhr-ed-preview .mnhp-panel-body' ).html( r.data.html );
			}
		} );
	}
	function changed() {
		clearTimeout( timer );
		timer = setTimeout( preview, 450 );
	}
	$ed.on( 'input change', 'input, textarea, select', changed );
	$ed.on( 'click', '.mnhr-replay', function () {
		var $body = $ed.find( '.mnhr-ed-preview .mnhp-panel-body' );
		$body.html( $body.html() );
	} );
	// Preview links do not leave the page.
	$ed.on( 'click', '.mnhr-ed-preview a', function ( e ) {
		e.preventDefault();
	} );
	$ed.on( 'submit', '.mnhr-ed-preview form', function ( e ) {
		e.preventDefault();
	} );

	$ed.find( '.mnhr-color' ).wpColorPicker( { change: changed, clear: changed } );
	sortable();
	$ed.closest( 'form' ).on( 'submit', renumber );
}( jQuery ) );
