/**
 * Sabdah Form block (sabdah/form). No build step: plain wp.element.createElement.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var data = window.sabdahBlock || { forms: [] };

	var icon = el(
		'svg',
		{ xmlns: 'http://www.w3.org/2000/svg', viewBox: '0 0 24 24', width: 24, height: 24, 'aria-hidden': true },
		el( 'rect', { x: 3, y: 3, width: 18, height: 18, rx: 4, fill: '#5b3df5' } ),
		el( 'rect', { x: 6.5, y: 7, width: 7, height: 1.6, rx: 0.8, fill: '#fff' } ),
		el( 'rect', { x: 6.5, y: 10.2, width: 11, height: 2.2, rx: 1.1, fill: '#fff', opacity: 0.85 } ),
		el( 'rect', { x: 6.5, y: 14, width: 5.5, height: 3, rx: 1.5, fill: '#fff' } )
	);

	function formOptions() {
		var opts = [ { value: 0, label: __( 'Select a form', 'sabdah-contact-form' ) } ];
		( data.forms || [] ).forEach( function ( f ) {
			opts.push( {
				value: f.id,
				label: f.title + ( f.active ? '' : ' (' + __( 'inactive', 'sabdah-contact-form' ) + ')' )
			} );
		} );
		return opts;
	}

	function findForm( id ) {
		var found = null;
		( data.forms || [] ).forEach( function ( f ) {
			if ( f.id === id ) {
				found = f;
			}
		} );
		return found;
	}

	function placeholder( props ) {
		var hasForms = data.forms && data.forms.length;
		return el(
			c.Placeholder,
			{
				icon: icon,
				label: __( 'Sabdah Form', 'sabdah-contact-form' ),
				instructions: hasForms ? __( 'Choose the form to show here.', 'sabdah-contact-form' ) : __( 'You do not have any forms yet.', 'sabdah-contact-form' ),
				className: 'sabdah-block-placeholder'
			},
			hasForms ? el( c.SelectControl, {
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
				label: __( 'Form', 'sabdah-contact-form' ),
				hideLabelFromVision: true,
				value: props.attributes.formId,
				options: formOptions(),
				onChange: function ( v ) {
					props.setAttributes( { formId: parseInt( v, 10 ) || 0 } );
				}
			} ) : null,
			data.newUrl ? el( c.Button, { variant: hasForms ? 'link' : 'primary', href: data.newUrl, target: '_blank' }, __( 'Create a new form', 'sabdah-contact-form' ) ) : null
		);
	}

	function inspector( props ) {
		var a = props.attributes;
		var form = findForm( a.formId );
		return el(
			be.InspectorControls,
			null,
			el(
				c.PanelBody,
				{ title: __( 'Form', 'sabdah-contact-form' ), initialOpen: true },
				el( c.SelectControl, {
					__nextHasNoMarginBottom: true,
					label: __( 'Form', 'sabdah-contact-form' ),
					value: a.formId,
					options: formOptions(),
					onChange: function ( v ) {
						props.setAttributes( { formId: parseInt( v, 10 ) || 0 } );
					}
				} ),
				el( 'div', { style: { height: 16 } } ),
				el( c.ToggleControl, {
					__nextHasNoMarginBottom: true,
					label: __( 'Show form title', 'sabdah-contact-form' ),
					checked: !! a.title,
					onChange: function ( v ) {
						props.setAttributes( { title: v } );
					}
				} ),
				el( c.ToggleControl, {
					__nextHasNoMarginBottom: true,
					label: __( 'Show form description', 'sabdah-contact-form' ),
					checked: !! a.description,
					onChange: function ( v ) {
						props.setAttributes( { description: v } );
					}
				} ),
				el( c.ToggleControl, {
					__nextHasNoMarginBottom: true,
					label: __( 'Send without page reload (AJAX)', 'sabdah-contact-form' ),
					checked: !! a.ajax,
					onChange: function ( v ) {
						props.setAttributes( { ajax: v } );
					}
				} ),
				form && data.editUrl ? el(
					'p',
					{ style: { display: 'flex', gap: '12px', flexWrap: 'wrap', marginTop: '8px' } },
					el( c.ExternalLink, { href: data.editUrl + form.id }, __( 'Edit form', 'sabdah-contact-form' ) ),
					el( c.ExternalLink, { href: data.designUrl + form.id }, __( 'Change design', 'sabdah-contact-form' ) )
				) : null
			)
		);
	}

	wp.blocks.registerBlockType( 'sabdah/form', {
		apiVersion: 3,
		title: __( 'Sabdah Form', 'sabdah-contact-form' ),
		description: __( 'Show one of your Sabdah forms.', 'sabdah-contact-form' ),
		category: 'widgets',
		icon: icon,
		keywords: [ 'form', 'contact', 'sabdah' ],
		supports: { html: false, align: [ 'wide', 'full' ] },
		attributes: {
			formId: { type: 'number', default: 0 },
			title: { type: 'boolean', default: true },
			description: { type: 'boolean', default: true },
			ajax: { type: 'boolean', default: true }
		},
		edit: function ( props ) {
			var blockProps = be.useBlockProps ? be.useBlockProps() : {};
			var a = props.attributes;
			if ( ! a.formId || ! findForm( a.formId ) ) {
				return el( 'div', blockProps, placeholder( props ) );
			}
			return el(
				Fragment,
				null,
				inspector( props ),
				el(
					'div',
					blockProps,
					el(
						c.Disabled,
						null,
						el( ServerSideRender, {
							block: 'sabdah/form',
							attributes: { formId: a.formId, title: a.title, description: a.description, ajax: a.ajax },
							LoadingResponsePlaceholder: function () {
								return el( c.Placeholder, { icon: icon, label: __( 'Sabdah Form', 'sabdah-contact-form' ) }, el( c.Spinner ) );
							}
						} )
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
