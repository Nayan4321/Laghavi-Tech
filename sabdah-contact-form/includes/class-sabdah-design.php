<?php
/**
 * Form design: controls, presets, sanitizing and the CSS printed for each form.
 *
 * A form keeps its design in $form['design']:
 *   array( 'preset' => 'default', 'vars' => array( 'button-bg' => '#5b3df5', ... ), 'customCss' => '' )
 * 'vars' only holds values that differ from the preset. The CSS is built from
 * defaults + preset + vars, so a preset can be changed without touching the form.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Design.
 */
class Sabdah_Design {

	/**
	 * Form ids that already got their CSS in this request.
	 *
	 * @var array
	 */
	private static $done = array();

	/**
	 * Schema cache.
	 *
	 * @var array|null
	 */
	private static $schema = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'sabdah_enqueue_form', array( __CLASS__, 'enqueue' ), 10, 1 );
		add_action( 'wp_ajax_sabdah_design_css', array( __CLASS__, 'ajax_css' ) );
	}

	/**
	 * Safe local font stacks (no remote fonts).
	 *
	 * @return array key => array( label, css stack )
	 */
	public static function fonts() {
		return array(
			'inherit'   => array( __( 'Same as theme', 'sabdah-contact-form' ), 'inherit' ),
			'system'    => array( __( 'System sans', 'sabdah-contact-form' ), 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif' ),
			'humanist'  => array( __( 'Humanist sans', 'sabdah-contact-form' ), 'Seravek, "Gill Sans Nova", Ubuntu, Calibri, "DejaVu Sans", source-sans-pro, sans-serif' ),
			'geometric' => array( __( 'Geometric sans', 'sabdah-contact-form' ), 'Avenir, Montserrat, Corbel, "URW Gothic", source-sans-pro, sans-serif' ),
			'rounded'   => array( __( 'Rounded sans', 'sabdah-contact-form' ), 'ui-rounded, "Hiragino Maru Gothic ProN", Quicksand, Comfortaa, Manjari, "Arial Rounded MT", "Arial Rounded MT Bold", Calibri, source-sans-pro, sans-serif' ),
			'serif'     => array( __( 'System serif', 'sabdah-contact-form' ), 'Charter, "Bitstream Charter", "Sitka Text", Cambria, Georgia, serif' ),
			'oldstyle'  => array( __( 'Book serif', 'sabdah-contact-form' ), '"Iowan Old Style", "Palatino Linotype", "URW Palladio L", P052, Georgia, serif' ),
			'mono'      => array( __( 'Monospace', 'sabdah-contact-form' ), 'ui-monospace, "Cascadia Code", "Source Code Pro", Menlo, Consolas, "DejaVu Sans Mono", monospace' ),
		);
	}

	/**
	 * Control groups, in screen order.
	 *
	 * @return array key => array( label, dashicon )
	 */
	public static function groups() {
		return array(
			'container'  => array( __( 'Form container', 'sabdah-contact-form' ), 'dashicons-align-wide' ),
			'typography' => array( __( 'Typography', 'sabdah-contact-form' ), 'dashicons-editor-textcolor' ),
			'title'      => array( __( 'Title & description', 'sabdah-contact-form' ), 'dashicons-heading' ),
			'labels'     => array( __( 'Labels', 'sabdah-contact-form' ), 'dashicons-tag' ),
			'fields'     => array( __( 'Fields', 'sabdah-contact-form' ), 'dashicons-edit-large' ),
			'buttons'    => array( __( 'Buttons', 'sabdah-contact-form' ), 'dashicons-button' ),
			'messages'   => array( __( 'Messages', 'sabdah-contact-form' ), 'dashicons-format-status' ),
			'progress'   => array( __( 'Progress bar', 'sabdah-contact-form' ), 'dashicons-chart-bar' ),
		);
	}

	/**
	 * Every design control. Key = CSS variable name without the "--sabdah-" prefix.
	 *
	 * Types: color, size (number + unit), select.
	 * 'out' => 'var' prints --sabdah-{key}: value; 'map' prints the mapped value of a select;
	 * 'none' prints nothing as a variable (used only by the rules in css()).
	 *
	 * @return array
	 */
	public static function schema() {
		if ( null !== self::$schema ) {
			return self::$schema;
		}
		$px     = array( 'px' );
		$pxem   = array( 'px', 'em', 'rem' );
		$align  = array(
			'start'  => __( 'Start', 'sabdah-contact-form' ),
			'center' => __( 'Center', 'sabdah-contact-form' ),
			'end'    => __( 'End', 'sabdah-contact-form' ),
		);
		$weight = array(
			'300' => __( 'Light', 'sabdah-contact-form' ),
			'400' => __( 'Normal', 'sabdah-contact-form' ),
			'500' => __( 'Medium', 'sabdah-contact-form' ),
			'600' => __( 'Semi bold', 'sabdah-contact-form' ),
			'700' => __( 'Bold', 'sabdah-contact-form' ),
			'800' => __( 'Extra bold', 'sabdah-contact-form' ),
		);
		$fonts  = array();
		$stacks = array();
		foreach ( self::fonts() as $k => $f ) {
			$fonts[ $k ]  = $f[0];
			$stacks[ $k ] = $f[1];
		}

		$s = array(
			// Form container.
			'form-bg'             => array( 'container', 'color', __( 'Background', 'sabdah-contact-form' ), array( 'alpha' => true ) ),
			'form-padding'        => array( 'container', 'size', __( 'Inner space', 'sabdah-contact-form' ), array( 'units' => $pxem, 'max' => 120 ) ),
			'form-border-color'   => array( 'container', 'color', __( 'Border colour', 'sabdah-contact-form' ), array( 'alpha' => true, 'out' => 'none' ) ),
			'form-border-width'   => array( 'container', 'size', __( 'Border width', 'sabdah-contact-form' ), array( 'units' => $px, 'max' => 12, 'out' => 'none' ) ),
			'form-radius'         => array( 'container', 'size', __( 'Corner radius', 'sabdah-contact-form' ), array( 'units' => $px, 'max' => 48 ) ),
			'form-shadow'         => array(
				'container',
				'select',
				__( 'Shadow', 'sabdah-contact-form' ),
				array(
					'options' => array(
						'none'   => __( 'None', 'sabdah-contact-form' ),
						'soft'   => __( 'Soft', 'sabdah-contact-form' ),
						'medium' => __( 'Medium', 'sabdah-contact-form' ),
						'strong' => __( 'Strong', 'sabdah-contact-form' ),
					),
					'out'     => 'map',
					'map'     => array(
						'none'   => 'none',
						'soft'   => '0 1px 3px rgba(16, 24, 40, .06), 0 4px 14px rgba(16, 24, 40, .06)',
						'medium' => '0 4px 10px rgba(16, 24, 40, .06), 0 14px 34px rgba(16, 24, 40, .12)',
						'strong' => '0 10px 24px rgba(16, 24, 40, .14), 0 30px 70px rgba(16, 24, 40, .22)',
					),
				),
			),
			'form-max-width'      => array( 'container', 'size', __( 'Max width', 'sabdah-contact-form' ), array( 'units' => array( 'px', '%' ), 'max' => 1600, 'step' => 10, 'help' => __( '0 means full width.', 'sabdah-contact-form' ) ) ),
			'form-align'          => array( 'container', 'select', __( 'Position', 'sabdah-contact-form' ), array( 'options' => $align, 'out' => 'none', 'ui' => 'segment', 'help' => __( 'Used when the form is narrower than the page.', 'sabdah-contact-form' ) ) ),
			'form-blur'           => array( 'container', 'size', __( 'Background blur', 'sabdah-contact-form' ), array( 'units' => $px, 'max' => 40, 'help' => __( 'Frosted glass look. Works with a see-through background.', 'sabdah-contact-form' ) ) ),

			// Typography.
			'font'                => array( 'typography', 'select', __( 'Font', 'sabdah-contact-form' ), array( 'options' => $fonts, 'out' => 'map', 'map' => $stacks, 'help' => __( 'Fonts that are already on the visitor\'s device. Nothing is loaded from other sites.', 'sabdah-contact-form' ) ) ),
			'font-size'           => array( 'typography', 'size', __( 'Base text size', 'sabdah-contact-form' ), array( 'units' => $px, 'min' => 10, 'max' => 24 ) ),

			// Title and description.
			'title-color'         => array( 'title', 'color', __( 'Title colour', 'sabdah-contact-form' ), array() ),
			'title-size'          => array( 'title', 'size', __( 'Title size', 'sabdah-contact-form' ), array( 'units' => $pxem, 'min' => 12, 'max' => 64 ) ),
			'title-weight'        => array( 'title', 'select', __( 'Title weight', 'sabdah-contact-form' ), array( 'options' => $weight ) ),
			'title-align'         => array( 'title', 'select', __( 'Alignment', 'sabdah-contact-form' ), array( 'options' => $align, 'ui' => 'segment' ) ),
			'desc-color'          => array( 'title', 'color', __( 'Description colour', 'sabdah-contact-form' ), array() ),
			'desc-size'           => array( 'title', 'size', __( 'Description size', 'sabdah-contact-form' ), array( 'units' => $pxem, 'min' => 10, 'max' => 32 ) ),

			// Labels.
			'label-color'         => array( 'labels', 'color', __( 'Label colour', 'sabdah-contact-form' ), array() ),
			'label-size'          => array( 'labels', 'size', __( 'Label size', 'sabdah-contact-form' ), array( 'units' => $pxem, 'min' => 10, 'max' => 28 ) ),
			'label-weight'        => array( 'labels', 'select', __( 'Label weight', 'sabdah-contact-form' ), array( 'options' => $weight ) ),
			'label-case'          => array(
				'labels',
				'select',
				__( 'Letter case', 'sabdah-contact-form' ),
				array(
					'options' => array(
						'none'       => __( 'As typed', 'sabdah-contact-form' ),
						'uppercase'  => __( 'UPPERCASE', 'sabdah-contact-form' ),
						'capitalize' => __( 'Capitalize', 'sabdah-contact-form' ),
					),
					'ui'      => 'segment',
				),
			),
			'label-spacing'       => array( 'labels', 'size', __( 'Space below label', 'sabdah-contact-form' ), array( 'units' => $px, 'max' => 32 ) ),
			'required-color'      => array( 'labels', 'color', __( 'Required mark colour', 'sabdah-contact-form' ), array() ),
			'sublabel-color'      => array( 'labels', 'color', __( 'Sub-label colour', 'sabdah-contact-form' ), array() ),
			'sublabel-size'       => array( 'labels', 'size', __( 'Sub-label size', 'sabdah-contact-form' ), array( 'units' => $pxem, 'min' => 9, 'max' => 22 ) ),
			'help-color'          => array( 'labels', 'color', __( 'Field description colour', 'sabdah-contact-form' ), array() ),
			'help-size'           => array( 'labels', 'size', __( 'Field description size', 'sabdah-contact-form' ), array( 'units' => $pxem, 'min' => 9, 'max' => 22 ) ),

			// Fields.
			'input-bg'            => array( 'fields', 'color', __( 'Background', 'sabdah-contact-form' ), array( 'alpha' => true ) ),
			'input-color'         => array( 'fields', 'color', __( 'Text colour', 'sabdah-contact-form' ), array() ),
			'input-size'          => array( 'fields', 'size', __( 'Text size', 'sabdah-contact-form' ), array( 'units' => $pxem, 'min' => 10, 'max' => 28 ) ),
			'placeholder'         => array( 'fields', 'color', __( 'Placeholder colour', 'sabdah-contact-form' ), array( 'alpha' => true ) ),
			'input-border'        => array( 'fields', 'color', __( 'Border colour', 'sabdah-contact-form' ), array( 'alpha' => true ) ),
			'input-border-width'  => array( 'fields', 'size', __( 'Border width', 'sabdah-contact-form' ), array( 'units' => $px, 'max' => 6 ) ),
			'input-border-style'  => array(
				'fields',
				'select',
				__( 'Border style', 'sabdah-contact-form' ),
				array(
					'options' => array(
						'full'   => __( 'Full box', 'sabdah-contact-form' ),
						'bottom' => __( 'Bottom line', 'sabdah-contact-form' ),
						'none'   => __( 'No border', 'sabdah-contact-form' ),
					),
					'out'     => 'none',
					'ui'      => 'segment',
				),
			),
			'input-radius'        => array( 'fields', 'size', __( 'Corner radius', 'sabdah-contact-form' ), array( 'units' => $px, 'max' => 40 ) ),
			'input-pad-y'         => array( 'fields', 'size', __( 'Inner space top/bottom', 'sabdah-contact-form' ), array( 'units' => $pxem, 'max' => 32 ) ),
			'input-pad-x'         => array( 'fields', 'size', __( 'Inner space left/right', 'sabdah-contact-form' ), array( 'units' => $pxem, 'max' => 40 ) ),
			'input-height'        => array( 'fields', 'size', __( 'Single line height', 'sabdah-contact-form' ), array( 'units' => $px, 'max' => 90, 'help' => __( '0 means automatic.', 'sabdah-contact-form' ) ) ),
			'focus'               => array( 'fields', 'color', __( 'Focus colour', 'sabdah-contact-form' ), array() ),
			'focus-ring'          => array(
				'fields',
				'select',
				__( 'Focus ring', 'sabdah-contact-form' ),
				array(
					'options' => array(
						'none'   => __( 'None', 'sabdah-contact-form' ),
						'thin'   => __( 'Thin', 'sabdah-contact-form' ),
						'soft'   => __( 'Soft', 'sabdah-contact-form' ),
						'strong' => __( 'Strong', 'sabdah-contact-form' ),
					),
					'out'     => 'none',
					'ui'      => 'segment',
				),
			),
			'row-gap'             => array( 'fields', 'size', __( 'Space between rows', 'sabdah-contact-form' ), array( 'units' => $pxem, 'max' => 80 ) ),
			'col-gap'             => array( 'fields', 'size', __( 'Space between columns', 'sabdah-contact-form' ), array( 'units' => $pxem, 'max' => 80 ) ),
			'choice-accent'       => array( 'fields', 'color', __( 'Checkbox and radio colour', 'sabdah-contact-form' ), array() ),
			'choice-gap'          => array( 'fields', 'size', __( 'Space between choices', 'sabdah-contact-form' ), array( 'units' => $px, 'max' => 40 ) ),

			// Buttons.
			'button-style'        => array(
				'buttons',
				'select',
				__( 'Button style', 'sabdah-contact-form' ),
				array(
					'options' => array(
						'filled'  => __( 'Filled', 'sabdah-contact-form' ),
						'outline' => __( 'Outline', 'sabdah-contact-form' ),
						'text'    => __( 'Text', 'sabdah-contact-form' ),
					),
					'out'     => 'none',
					'ui'      => 'segment',
				),
			),
			'button-bg'           => array( 'buttons', 'color', __( 'Button colour', 'sabdah-contact-form' ), array( 'alpha' => true ) ),
			'button-color'        => array( 'buttons', 'color', __( 'Text colour', 'sabdah-contact-form' ), array() ),
			'button-hover-bg'     => array( 'buttons', 'color', __( 'Hover colour', 'sabdah-contact-form' ), array( 'alpha' => true ) ),
			'button-hover-color'  => array( 'buttons', 'color', __( 'Hover text colour', 'sabdah-contact-form' ), array() ),
			'button-border-color' => array( 'buttons', 'color', __( 'Border colour', 'sabdah-contact-form' ), array( 'alpha' => true, 'out' => 'none' ) ),
			'button-border-width' => array( 'buttons', 'size', __( 'Border width', 'sabdah-contact-form' ), array( 'units' => $px, 'max' => 6, 'out' => 'none' ) ),
			'button-radius'       => array( 'buttons', 'size', __( 'Corner radius', 'sabdah-contact-form' ), array( 'units' => $px, 'max' => 60 ) ),
			'button-size'         => array( 'buttons', 'size', __( 'Text size', 'sabdah-contact-form' ), array( 'units' => $pxem, 'min' => 10, 'max' => 32 ) ),
			'button-weight'       => array( 'buttons', 'select', __( 'Text weight', 'sabdah-contact-form' ), array( 'options' => $weight ) ),
			'button-pad-y'        => array( 'buttons', 'size', __( 'Inner space top/bottom', 'sabdah-contact-form' ), array( 'units' => $pxem, 'max' => 40 ) ),
			'button-pad-x'        => array( 'buttons', 'size', __( 'Inner space left/right', 'sabdah-contact-form' ), array( 'units' => $pxem, 'max' => 80 ) ),
			'button-width'        => array(
				'buttons',
				'select',
				__( 'Width', 'sabdah-contact-form' ),
				array(
					'options' => array(
						'auto' => __( 'Auto', 'sabdah-contact-form' ),
						'full' => __( 'Full width', 'sabdah-contact-form' ),
					),
					'out'     => 'none',
					'ui'      => 'segment',
				),
			),
			'button-align'        => array( 'buttons', 'select', __( 'Alignment', 'sabdah-contact-form' ), array( 'options' => $align, 'out' => 'none', 'ui' => 'segment' ) ),
			'prev-style'          => array(
				'buttons',
				'select',
				__( 'Previous button', 'sabdah-contact-form' ),
				array(
					'options' => array(
						'outline' => __( 'Outline', 'sabdah-contact-form' ),
						'filled'  => __( 'Filled', 'sabdah-contact-form' ),
						'text'    => __( 'Text', 'sabdah-contact-form' ),
					),
					'out'     => 'none',
					'ui'      => 'segment',
					'help'    => __( 'Used on multi-page forms.', 'sabdah-contact-form' ),
				),
			),

			// Messages.
			'error'               => array( 'messages', 'color', __( 'Error colour', 'sabdah-contact-form' ), array() ),
			'error-bg'            => array( 'messages', 'color', __( 'Error background', 'sabdah-contact-form' ), array( 'alpha' => true ) ),
			'success'             => array( 'messages', 'color', __( 'Success colour', 'sabdah-contact-form' ), array() ),
			'success-bg'          => array( 'messages', 'color', __( 'Success background', 'sabdah-contact-form' ), array( 'alpha' => true ) ),
			'message-style'       => array(
				'messages',
				'select',
				__( 'Message box style', 'sabdah-contact-form' ),
				array(
					'options' => array(
						'soft'    => __( 'Soft box', 'sabdah-contact-form' ),
						'outline' => __( 'Outline', 'sabdah-contact-form' ),
						'bar'     => __( 'Side bar', 'sabdah-contact-form' ),
						'plain'   => __( 'Plain text', 'sabdah-contact-form' ),
					),
					'out'     => 'none',
				),
			),

			// Progress bar.
			'progress'            => array( 'progress', 'color', __( 'Bar colour', 'sabdah-contact-form' ), array() ),
			'progress-track'      => array( 'progress', 'color', __( 'Track colour', 'sabdah-contact-form' ), array( 'alpha' => true ) ),
			'progress-height'     => array( 'progress', 'size', __( 'Bar height', 'sabdah-contact-form' ), array( 'units' => $px, 'min' => 2, 'max' => 30 ) ),
			'steps-style'         => array(
				'progress',
				'select',
				__( 'Steps style', 'sabdah-contact-form' ),
				array(
					'options' => array(
						'pills'   => __( 'Pills', 'sabdah-contact-form' ),
						'circles' => __( 'Numbers', 'sabdah-contact-form' ),
						'plain'   => __( 'Plain text', 'sabdah-contact-form' ),
					),
					'out'     => 'none',
					'ui'      => 'segment',
					'help'    => __( 'Used when the progress indicator is set to "Steps".', 'sabdah-contact-form' ),
				),
			),
		);

		$out = array();
		foreach ( $s as $key => $row ) {
			$extra       = $row[3];
			$out[ $key ] = array_merge(
				array(
					'group' => $row[0],
					'type'  => $row[1],
					'label' => $row[2],
					'out'   => 'var',
					'min'   => 0,
					'max'   => 100,
					'step'  => 1,
					'help'  => '',
				),
				$extra
			);
		}
		/**
		 * Filter the design controls.
		 *
		 * @param array $out Controls.
		 */
		self::$schema = apply_filters( 'sabdah_design_schema', $out );
		return self::$schema;
	}

	/**
	 * Default values (the "Default" preset).
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'form-bg'             => 'transparent',
			'form-padding'        => '0px',
			'form-border-color'   => '#e4e6ee',
			'form-border-width'   => '0px',
			'form-radius'         => '0px',
			'form-shadow'         => 'none',
			'form-max-width'      => '0px',
			'form-align'          => 'start',
			'form-blur'           => '0px',
			'font'                => 'inherit',
			'font-size'           => '16px',
			'title-color'         => '#1d2333',
			'title-size'          => '28px',
			'title-weight'        => '700',
			'title-align'         => 'start',
			'desc-color'          => '#5b6275',
			'desc-size'           => '16px',
			'label-color'         => '#1d2333',
			'label-size'          => '15px',
			'label-weight'        => '600',
			'label-case'          => 'none',
			'label-spacing'       => '8px',
			'required-color'      => '#c62828',
			'sublabel-color'      => '#6b7280',
			'sublabel-size'       => '13px',
			'help-color'          => '#6b7280',
			'help-size'           => '13px',
			'input-bg'            => '#ffffff',
			'input-color'         => '#1d2333',
			'input-size'          => '15px',
			'placeholder'         => '#9aa1b1',
			'input-border'        => '#cfd4df',
			'input-border-width'  => '1px',
			'input-border-style'  => 'full',
			'input-radius'        => '6px',
			'input-pad-y'         => '10px',
			'input-pad-x'         => '14px',
			'input-height'        => '0px',
			'focus'               => '#5b3df5',
			'focus-ring'          => 'soft',
			'row-gap'             => '22px',
			'col-gap'             => '16px',
			'choice-accent'       => '#5b3df5',
			'choice-gap'          => '10px',
			'button-style'        => 'filled',
			'button-bg'           => '#5b3df5',
			'button-color'        => '#ffffff',
			'button-hover-bg'     => '#4527e0',
			'button-hover-color'  => '#ffffff',
			'button-border-color' => 'transparent',
			'button-border-width' => '0px',
			'button-radius'       => '6px',
			'button-size'         => '15px',
			'button-weight'       => '600',
			'button-pad-y'        => '12px',
			'button-pad-x'        => '26px',
			'button-width'        => 'auto',
			'button-align'        => 'start',
			'prev-style'          => 'outline',
			'error'               => '#c62828',
			'error-bg'            => '#fdeeee',
			'success'             => '#0b7a43',
			'success-bg'          => '#e7f6ee',
			'message-style'       => 'soft',
			'progress'            => '#5b3df5',
			'progress-track'      => '#e6e8f0',
			'progress-height'     => '8px',
			'steps-style'         => 'pills',
		);
	}

	/**
	 * Presets. Each preset lists only what differs from the defaults.
	 *
	 * @return array key => array( 'label', 'description', 'vars' )
	 */
	public static function presets() {
		$p = array(
			'default'   => array(
				'label'       => __( 'Default', 'sabdah-contact-form' ),
				'description' => __( 'Clean and simple. Fits most themes.', 'sabdah-contact-form' ),
				'vars'        => array(),
			),
			'minimal'   => array(
				'label'       => __( 'Minimal', 'sabdah-contact-form' ),
				'description' => __( 'Light lines and black buttons.', 'sabdah-contact-form' ),
				'vars'        => array(
					'title-size'      => '24px',
					'title-weight'    => '600',
					'label-size'      => '14px',
					'label-weight'    => '500',
					'label-color'     => '#111827',
					'input-border'    => '#e3e6ec',
					'input-radius'    => '4px',
					'input-pad-y'     => '9px',
					'focus'           => '#111827',
					'focus-ring'      => 'thin',
					'choice-accent'   => '#111827',
					'button-bg'       => '#111827',
					'button-hover-bg' => '#374151',
					'button-radius'   => '4px',
					'button-weight'   => '500',
					'progress'        => '#111827',
				),
			),
			'rounded'   => array(
				'label'       => __( 'Rounded', 'sabdah-contact-form' ),
				'description' => __( 'Soft corners, card and pill button.', 'sabdah-contact-form' ),
				'vars'        => array(
					'form-bg'        => '#ffffff',
					'form-padding'   => '36px',
					'form-radius'    => '22px',
					'form-shadow'    => 'medium',
					'input-bg'       => '#f6f5fb',
					'input-border'   => '#e4e1f2',
					'input-radius'   => '14px',
					'input-pad-y'    => '12px',
					'input-pad-x'    => '16px',
					'button-radius'  => '999px',
					'button-pad-x'   => '34px',
					'button-pad-y'   => '13px',
					'progress-track' => '#ece9f7',
				),
			),
			'bold'      => array(
				'label'       => __( 'Bold', 'sabdah-contact-form' ),
				'description' => __( 'Strong lines and big type.', 'sabdah-contact-form' ),
				'vars'        => array(
					'title-size'         => '34px',
					'title-weight'       => '800',
					'title-color'        => '#120e2e',
					'label-case'         => 'uppercase',
					'label-size'         => '13px',
					'label-weight'       => '700',
					'label-color'        => '#120e2e',
					'input-border'       => '#120e2e',
					'input-border-width' => '2px',
					'input-radius'       => '0px',
					'input-pad-y'        => '12px',
					'focus'              => '#5b3df5',
					'focus-ring'         => 'strong',
					'choice-accent'      => '#120e2e',
					'button-bg'          => '#120e2e',
					'button-hover-bg'    => '#5b3df5',
					'button-radius'      => '0px',
					'button-weight'      => '800',
					'button-pad-y'       => '15px',
					'button-pad-x'       => '34px',
					'progress'           => '#120e2e',
					'progress-height'    => '10px',
				),
			),
			'dark'      => array(
				'label'       => __( 'Dark', 'sabdah-contact-form' ),
				'description' => __( 'Dark card with bright accents.', 'sabdah-contact-form' ),
				'vars'        => array(
					'form-bg'            => '#16132b',
					'form-padding'       => '36px',
					'form-radius'        => '16px',
					'form-shadow'        => 'strong',
					'title-color'        => '#ffffff',
					'desc-color'         => '#b9b5d6',
					'label-color'        => '#ece9ff',
					'required-color'     => '#ff8a80',
					'sublabel-color'     => '#9e9abf',
					'help-color'         => '#9e9abf',
					'input-bg'           => '#221d42',
					'input-color'        => '#ffffff',
					'placeholder'        => '#7d78a3',
					'input-border'       => '#3a3468',
					'focus'              => '#8f7bff',
					'choice-accent'      => '#8f7bff',
					'button-bg'          => '#8f7bff',
					'button-hover-bg'    => '#a998ff',
					'button-color'       => '#120e2e',
					'button-hover-color' => '#120e2e',
					'error'              => '#ff8a80',
					'error-bg'           => 'rgba(255, 99, 99, 0.12)',
					'success'            => '#6ee0a2',
					'success-bg'         => 'rgba(110, 224, 162, 0.12)',
					'progress'           => '#8f7bff',
					'progress-track'     => '#2e2853',
				),
			),
			'soft'      => array(
				'label'       => __( 'Soft', 'sabdah-contact-form' ),
				'description' => __( 'Warm pastel colours.', 'sabdah-contact-form' ),
				'vars'        => array(
					'form-bg'         => '#fff6f2',
					'form-padding'    => '34px',
					'form-radius'     => '20px',
					'font'            => 'rounded',
					'title-color'     => '#5b3a52',
					'desc-color'      => '#8c7385',
					'label-color'     => '#5b3a52',
					'help-color'      => '#9b8496',
					'sublabel-color'  => '#9b8496',
					'required-color'  => '#d9577a',
					'input-border'    => '#f0d6cf',
					'input-radius'    => '12px',
					'input-color'     => '#4a3043',
					'focus'           => '#e07a98',
					'choice-accent'   => '#e07a98',
					'button-bg'       => '#e07a98',
					'button-hover-bg' => '#cc5f80',
					'button-radius'   => '12px',
					'progress'        => '#e07a98',
					'progress-track'  => '#f7e3dd',
				),
			),
			'underline' => array(
				'label'       => __( 'Underline', 'sabdah-contact-form' ),
				'description' => __( 'Fields with only a bottom line.', 'sabdah-contact-form' ),
				'vars'        => array(
					'label-case'         => 'uppercase',
					'label-size'         => '12px',
					'label-color'        => '#6b7280',
					'label-spacing'      => '2px',
					'input-bg'           => 'transparent',
					'input-border'       => '#c9cdd8',
					'input-border-width' => '2px',
					'input-border-style' => 'bottom',
					'input-radius'       => '0px',
					'input-pad-x'        => '0px',
					'input-size'         => '17px',
					'focus-ring'         => 'none',
					'row-gap'            => '30px',
					'col-gap'            => '28px',
					'button-radius'      => '0px',
				),
			),
			'outline'   => array(
				'label'       => __( 'Outline buttons', 'sabdah-contact-form' ),
				'description' => __( 'See-through buttons with a border.', 'sabdah-contact-form' ),
				'vars'        => array(
					'button-style'        => 'outline',
					'button-color'        => '#5b3df5',
					'button-border-color' => '#5b3df5',
					'button-border-width' => '2px',
					'button-hover-bg'     => '#5b3df5',
					'button-hover-color'  => '#ffffff',
					'button-radius'       => '8px',
					'input-radius'        => '8px',
				),
			),
			'glass'     => array(
				'label'       => __( 'Glass', 'sabdah-contact-form' ),
				'description' => __( 'Frosted glass. Best on a photo or colour background.', 'sabdah-contact-form' ),
				'vars'        => array(
					'form-bg'           => 'rgba(255, 255, 255, 0.55)',
					'form-blur'         => '16px',
					'form-border-color' => 'rgba(255, 255, 255, 0.75)',
					'form-border-width' => '1px',
					'form-radius'       => '22px',
					'form-padding'      => '36px',
					'form-shadow'       => 'medium',
					'input-bg'          => 'rgba(255, 255, 255, 0.7)',
					'input-border'      => 'rgba(255, 255, 255, 0.95)',
					'input-radius'      => '12px',
					'button-bg'         => '#1c1640',
					'button-hover-bg'   => '#3a2f80',
					'button-radius'     => '12px',
					'progress'          => '#1c1640',
					'progress-track'    => 'rgba(255, 255, 255, 0.6)',
				),
			),
		);
		/**
		 * Filter the design presets.
		 *
		 * @param array $p Presets.
		 */
		return apply_filters( 'sabdah_design_presets', $p );
	}

	/**
	 * Full values of a preset (defaults + preset).
	 *
	 * @param string $preset Preset key.
	 * @return array
	 */
	public static function preset_vars( $preset ) {
		$presets = self::presets();
		$vars    = isset( $presets[ $preset ]['vars'] ) ? (array) $presets[ $preset ]['vars'] : array();
		return array_merge( self::defaults(), $vars );
	}

	/**
	 * Default design for new forms (global setting).
	 *
	 * @return array
	 */
	public static function default_design() {
		$global = class_exists( 'Sabdah_Settings' ) ? Sabdah_Settings::get( 'default_design' ) : array();
		return self::sanitize( is_array( $global ) ? $global : array() );
	}

	/**
	 * Full values for a design: defaults + preset + own values.
	 *
	 * @param array $design Design array.
	 * @return array
	 */
	public static function resolve( $design ) {
		$design = self::sanitize( $design );
		return array_merge( self::preset_vars( $design['preset'] ), $design['vars'] );
	}

	/**
	 * Keep only the values that differ from the preset.
	 *
	 * @param array $design Design (sanitized or not).
	 * @return array
	 */
	public static function compact( $design ) {
		$design = self::sanitize( $design );
		$base   = self::preset_vars( $design['preset'] );
		$vars   = array();
		foreach ( $design['vars'] as $k => $v ) {
			if ( ! isset( $base[ $k ] ) || self::normalize( $base[ $k ] ) !== self::normalize( $v ) ) {
				$vars[ $k ] = $v;
			}
		}
		$design['vars'] = $vars;
		return $design;
	}

	/**
	 * Compare-friendly value.
	 *
	 * @param string $v Value.
	 * @return string
	 */
	private static function normalize( $v ) {
		return strtolower( preg_replace( '/\s+/', '', (string) $v ) );
	}

	/**
	 * Sanitize a design array.
	 *
	 * @param mixed $design Raw design.
	 * @return array preset, vars, customCss
	 */
	public static function sanitize( $design ) {
		$design  = is_array( $design ) ? $design : array();
		$presets = self::presets();
		$preset  = isset( $design['preset'] ) ? sanitize_key( (string) $design['preset'] ) : 'default';
		if ( ! isset( $presets[ $preset ] ) ) {
			$preset = 'default';
		}
		$schema = self::schema();
		$vars   = array();
		$raw    = isset( $design['vars'] ) && is_array( $design['vars'] ) ? $design['vars'] : array();
		foreach ( $raw as $key => $value ) {
			$key = (string) $key;
			if ( ! isset( $schema[ $key ] ) || is_array( $value ) || is_object( $value ) ) {
				continue;
			}
			$clean = self::sanitize_value( $schema[ $key ], (string) $value );
			if ( null !== $clean ) {
				$vars[ $key ] = $clean;
			}
		}
		return array(
			'preset'    => $preset,
			'vars'      => $vars,
			'customCss' => self::sanitize_css( isset( $design['customCss'] ) ? $design['customCss'] : '' ),
		);
	}

	/**
	 * Sanitize one value by control type. Null when not valid.
	 *
	 * @param array  $control Control from schema().
	 * @param string $value   Value.
	 * @return string|null
	 */
	public static function sanitize_value( $control, $value ) {
		$value = trim( $value );
		switch ( $control['type'] ) {
			case 'color':
				return self::sanitize_color( $value );
			case 'size':
				if ( ! preg_match( '/^(-?\d*\.?\d+)\s*([a-z%]*)$/i', $value, $m ) ) {
					return null;
				}
				$units = isset( $control['units'] ) ? (array) $control['units'] : array( 'px' );
				$unit  = strtolower( $m[2] );
				if ( '' === $unit ) {
					$unit = $units[0];
				}
				if ( ! in_array( $unit, $units, true ) ) {
					return null;
				}
				$num = (float) $m[1];
				$min = isset( $control['min'] ) ? (float) $control['min'] : 0;
				$max = isset( $control['max'] ) ? (float) $control['max'] : 100;
				if ( '%' === $unit ) {
					$max = 100;
					$min = 0;
				} elseif ( 'px' !== $unit ) {
					// em / rem: same range divided by 16.
					$max = $max / 16;
					$min = 0;
				}
				$num = max( $min, min( $max, $num ) );
				return rtrim( rtrim( number_format( $num, 3, '.', '' ), '0' ), '.' ) . $unit;
			case 'select':
				$options = isset( $control['options'] ) ? (array) $control['options'] : array();
				return array_key_exists( $value, $options ) ? $value : null;
		}
		return null;
	}

	/**
	 * Sanitize a colour: #hex, rgb(), rgba() or transparent.
	 *
	 * @param string $value Colour.
	 * @return string|null
	 */
	public static function sanitize_color( $value ) {
		$value = strtolower( trim( (string) $value ) );
		if ( 'transparent' === $value ) {
			return $value;
		}
		if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/', $value ) ) {
			return $value;
		}
		if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*(\d*\.?\d+)\s*)?\)$/', $value, $m ) ) {
			$r = min( 255, (int) $m[1] );
			$g = min( 255, (int) $m[2] );
			$b = min( 255, (int) $m[3] );
			if ( isset( $m[4] ) && '' !== $m[4] ) {
				$a = max( 0, min( 1, (float) $m[4] ) );
				if ( $a < 1 ) {
					return sprintf( 'rgba(%d, %d, %d, %s)', $r, $g, $b, rtrim( rtrim( number_format( $a, 2, '.', '' ), '0' ), '.' ) );
				}
			}
			return sprintf( '#%02x%02x%02x', $r, $g, $b );
		}
		return null;
	}

	/**
	 * Sanitize custom CSS: no tags, no "<" at all.
	 *
	 * @param string $css CSS.
	 * @return string
	 */
	public static function sanitize_css( $css ) {
		$css = is_string( $css ) ? $css : '';
		$css = wp_check_invalid_utf8( $css );
		$css = preg_replace( '#</?style#i', '', $css );
		$css = str_replace( array( '<', "\0" ), '', $css );
		return trim( substr( $css, 0, 30000 ) );
	}

	/**
	 * Colour with opacity, from #hex or rgb(a).
	 *
	 * @param string $color Colour.
	 * @param float  $alpha Opacity 0-1.
	 * @return string
	 */
	public static function with_alpha( $color, $alpha ) {
		$color = (string) $color;
		if ( preg_match( '/^#([0-9a-f]{3,8})$/i', $color, $m ) ) {
			$h = $m[1];
			if ( strlen( $h ) <= 4 ) {
				$h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
			}
			return sprintf( 'rgba(%d, %d, %d, %s)', hexdec( substr( $h, 0, 2 ) ), hexdec( substr( $h, 2, 2 ) ), hexdec( substr( $h, 4, 2 ) ), $alpha );
		}
		if ( preg_match( '/^rgba?\((\d+),\s*(\d+),\s*(\d+)/', $color, $m ) ) {
			return sprintf( 'rgba(%d, %d, %d, %s)', $m[1], $m[2], $m[3], $alpha );
		}
		return $color;
	}

	/**
	 * Is a size value zero.
	 *
	 * @param string $v Size.
	 * @return bool
	 */
	private static function is_zero( $v ) {
		return 0.0 === (float) $v;
	}

	/**
	 * CSS variables for a design (name => value, with the --sabdah- prefix).
	 *
	 * @param array $vars Resolved values.
	 * @return array
	 */
	public static function css_vars( $vars ) {
		$schema = self::schema();
		$out    = array();
		foreach ( $schema as $key => $c ) {
			if ( ! isset( $vars[ $key ] ) ) {
				continue;
			}
			$v = $vars[ $key ];
			if ( 'map' === $c['out'] ) {
				$v = isset( $c['map'][ $v ] ) ? $c['map'][ $v ] : null;
			} elseif ( 'none' === $c['out'] ) {
				$v = null;
			}
			if ( null !== $v ) {
				$out[ '--sabdah-' . $key ] = $v;
			}
		}
		// Combined values.
		$out['--sabdah-form-border']   = self::is_zero( $vars['form-border-width'] ) ? 'none' : $vars['form-border-width'] . ' solid ' . $vars['form-border-color'];
		$out['--sabdah-button-border'] = self::is_zero( $vars['button-border-width'] ) ? '0 solid transparent' : $vars['button-border-width'] . ' solid ' . $vars['button-border-color'];
		$rings                         = array(
			'none'   => 'none',
			'thin'   => '0 0 0 1px ' . $vars['focus'],
			'soft'   => '0 0 0 3px ' . self::with_alpha( $vars['focus'], 0.22 ),
			'strong' => '0 0 0 4px ' . self::with_alpha( $vars['focus'], 0.4 ),
		);
		$out['--sabdah-focus-ring']    = isset( $rings[ $vars['focus-ring'] ] ) ? $rings[ $vars['focus-ring'] ] : 'none';
		$out['--sabdah-form-max-width'] = self::is_zero( $vars['form-max-width'] ) ? 'none' : $vars['form-max-width'];
		return $out;
	}

	/**
	 * The CSS for one form.
	 *
	 * @param array|int $form Form array or id.
	 * @return string
	 */
	public static function css( $form ) {
		if ( ! is_array( $form ) ) {
			$form = class_exists( 'Sabdah_Forms' ) ? Sabdah_Forms::get( $form ) : null;
		}
		if ( ! $form || empty( $form['id'] ) ) {
			return '';
		}
		$id     = absint( $form['id'] );
		$design = self::sanitize( isset( $form['design'] ) ? $form['design'] : array() );
		$v      = array_merge( self::preset_vars( $design['preset'] ), $design['vars'] );
		$w      = '.sabdah-wrap--' . $id;
		$s      = '.sabdah-wrap' . $w;

		$lines = array();
		foreach ( self::css_vars( $v ) as $name => $value ) {
			$lines[] = "\t" . $name . ': ' . $value . ';';
		}
		$css = $w . " {\n" . implode( "\n", $lines ) . "\n}\n";

		$rules = array();

		// Container.
		$rules[] = $s . ' { font-family: var(--sabdah-font); font-size: var(--sabdah-font-size); background: var(--sabdah-form-bg); padding: var(--sabdah-form-padding); border: var(--sabdah-form-border); border-radius: var(--sabdah-form-radius); box-shadow: var(--sabdah-form-shadow); max-width: var(--sabdah-form-max-width); box-sizing: border-box; }';
		$margins = array(
			'start'  => 'margin-inline-start: 0; margin-inline-end: auto;',
			'center' => 'margin-inline-start: auto; margin-inline-end: auto;',
			'end'    => 'margin-inline-start: auto; margin-inline-end: 0;',
		);
		if ( ! self::is_zero( $v['form-max-width'] ) && isset( $margins[ $v['form-align'] ] ) ) {
			$rules[] = $s . ' { ' . $margins[ $v['form-align'] ] . ' }';
		}
		if ( ! self::is_zero( $v['form-blur'] ) ) {
			$rules[] = $s . ' { -webkit-backdrop-filter: blur(' . $v['form-blur'] . '); backdrop-filter: blur(' . $v['form-blur'] . '); }';
		}

		// Title.
		$rules[] = $s . ' .sabdah-heading { text-align: ' . $v['title-align'] . '; }';

		// Labels.
		$rules[] = $s . ' .sabdah-label { margin-bottom: var(--sabdah-label-spacing); text-transform: ' . $v['label-case'] . ';' . ( 'uppercase' === $v['label-case'] ? ' letter-spacing: .06em;' : '' ) . ' }';

		// Fields.
		$inputs  = $s . ' .sabdah-input:not([type="checkbox"]):not([type="radio"]):not([type="file"]), ' . $s . ' select.sabdah-input, ' . $s . ' textarea.sabdah-input';
		$single  = $s . ' input.sabdah-input:not([type="checkbox"]):not([type="radio"]):not([type="file"]), ' . $s . ' select.sabdah-input:not([multiple])';
		$focused = $s . ' .sabdah-input:not([type="checkbox"]):not([type="radio"]):focus';
		$rules[] = $focused . ' { outline: none; border-color: var(--sabdah-focus); box-shadow: var(--sabdah-focus-ring); }';
		if ( 'bottom' === $v['input-border-style'] ) {
			$rules[] = $inputs . ' { border-width: 0 0 var(--sabdah-input-border-width) 0; border-radius: var(--sabdah-input-radius) var(--sabdah-input-radius) 0 0; }';
			$rules[] = $focused . ' { box-shadow: 0 1px 0 0 var(--sabdah-focus); }';
		} elseif ( 'none' === $v['input-border-style'] ) {
			$rules[] = $inputs . ' { border-width: 0; }';
		}
		if ( ! self::is_zero( $v['input-height'] ) ) {
			$rules[] = $single . ' { height: ' . $v['input-height'] . '; min-height: 0; padding-top: 0; padding-bottom: 0; }';
		}
		$rules[] = $s . ' .sabdah-choices { gap: var(--sabdah-choice-gap); }';
		$rules[] = $s . ' .sabdah-choice input[type="checkbox"], ' . $s . ' .sabdah-choice input[type="radio"], ' . $s . ' .sabdah-field--consent input[type="checkbox"] { accent-color: var(--sabdah-choice-accent); }';

		// Buttons.
		$btn     = $s . ' .sabdah-button:not(.sabdah-button--prev)';
		$prev    = $s . ' .sabdah-button.sabdah-button--prev';
		$rules[] = $s . ' .sabdah-button { border: var(--sabdah-button-border); }';
		$rules[] = self::button_rules( $btn, $v['button-style'], $v );
		$rules[] = self::button_rules( $prev, $v['prev-style'], $v );
		$justify = array(
			'start'  => 'flex-start',
			'center' => 'center',
			'end'    => 'flex-end',
		);
		$rules[] = $s . ' .sabdah-footer { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; justify-content: ' . ( isset( $justify[ $v['button-align'] ] ) ? $justify[ $v['button-align'] ] : 'flex-start' ) . '; }';
		if ( 'full' === $v['button-width'] ) {
			$rules[] = $s . ' .sabdah-footer .sabdah-button { flex: 1 1 0; width: 100%; justify-content: center; }';
		}

		// Messages.
		$boxes = array(
			'error'   => $s . ' .sabdah-message--error',
			'success' => $s . ' .sabdah-confirmation',
		);
		foreach ( $boxes as $kind => $sel ) {
			$c  = 'var(--sabdah-' . $kind . ')';
			$bg = 'var(--sabdah-' . $kind . '-bg)';
			switch ( $v['message-style'] ) {
				case 'outline':
					$rules[] = $sel . ' { color: ' . $c . '; background: transparent; border: 1px solid ' . $c . '; border-radius: var(--sabdah-input-radius); }';
					break;
				case 'bar':
					$rules[] = $sel . ' { color: ' . $c . '; background: ' . $bg . '; border: 0; border-inline-start: 4px solid ' . $c . '; border-radius: 0; }';
					break;
				case 'plain':
					$rules[] = $sel . ' { color: ' . $c . '; background: transparent; border: 0; padding-inline: 0; }';
					break;
				default:
					$rules[] = $sel . ' { color: ' . $c . '; background: ' . $bg . '; border: 1px solid ' . self::with_alpha( 'success' === $kind ? $v['success'] : $v['error'], 0.25 ) . '; border-radius: var(--sabdah-input-radius); }';
			}
		}

		// Progress.
		$rules[] = $s . ' .sabdah-progress__bar { height: var(--sabdah-progress-height); background: var(--sabdah-progress-track); border-radius: 999px; overflow: hidden; }';
		$rules[] = $s . ' .sabdah-progress__fill { background: var(--sabdah-progress); }';
		$rules[] = self::steps_rules( $s, $v['steps-style'] );

		$css .= implode( "\n", array_filter( $rules ) ) . "\n";

		if ( '' !== $design['customCss'] ) {
			$css .= "/* Custom CSS */\n" . $design['customCss'] . "\n";
		}

		/**
		 * Filter the design CSS of a form.
		 *
		 * @param string $css  CSS.
		 * @param array  $form Form.
		 * @param array  $v    Resolved design values.
		 */
		return (string) apply_filters( 'sabdah_design_css', $css, $form, $v );
	}

	/**
	 * Rules for a button style.
	 *
	 * @param string $sel   Selector.
	 * @param string $style filled|outline|text.
	 * @param array  $v     Resolved values.
	 * @return string
	 */
	private static function button_rules( $sel, $style, $v ) {
		$hover = $sel . ':hover, ' . $sel . ':focus-visible';
		$bw    = self::is_zero( $v['button-border-width'] ) ? '2px' : $v['button-border-width'];
		switch ( $style ) {
			case 'outline':
				return $sel . ' { background: transparent; color: var(--sabdah-button-bg); border: ' . $bw . ' solid var(--sabdah-button-bg); box-shadow: none; }'
					. "\n" . $hover . ' { background: var(--sabdah-button-hover-bg); color: var(--sabdah-button-hover-color); border-color: var(--sabdah-button-hover-bg); }';
			case 'text':
				return $sel . ' { background: transparent; color: var(--sabdah-button-bg); border-color: transparent; box-shadow: none; padding-inline: .25em; text-decoration: none; }'
					. "\n" . $hover . ' { background: transparent; color: var(--sabdah-button-hover-bg); text-decoration: underline; text-underline-offset: .2em; }';
			default:
				return $sel . ' { background: var(--sabdah-button-bg); color: var(--sabdah-button-color); }'
					. "\n" . $hover . ' { background: var(--sabdah-button-hover-bg); color: var(--sabdah-button-hover-color); }';
		}
	}

	/**
	 * Rules for the "steps" progress indicator.
	 *
	 * @param string $s     Scope selector.
	 * @param string $style pills|circles|plain.
	 * @return string
	 */
	private static function steps_rules( $s, $style ) {
		$step   = $s . ' .sabdah-step';
		$active = $s . ' .sabdah-step.is-active';
		$done   = $s . ' .sabdah-step.is-done';
		switch ( $style ) {
			case 'plain':
				return $step . ' { background: transparent; border: 0; padding: 0; opacity: .6; }' . "\n" . $active . ' { opacity: 1; color: var(--sabdah-progress); font-weight: 600; }';
			case 'circles':
				return $s . ' .sabdah-step__num { display: inline-flex; align-items: center; justify-content: center; width: 2em; height: 2em; border-radius: 50%; background: var(--sabdah-progress-track); }'
					. "\n" . $active . ' .sabdah-step__num, ' . $done . ' .sabdah-step__num { background: var(--sabdah-progress); color: #fff; }'
					. "\n" . $step . ' { background: transparent; border: 0; }';
			default:
				return $step . ' { border-radius: 999px; background: var(--sabdah-progress-track); }'
					. "\n" . $active . ', ' . $done . ' { background: var(--sabdah-progress); color: #fff; }';
		}
	}

	/**
	 * Add the form's design CSS to the page (once per form).
	 *
	 * @param array|int $form Form or id.
	 */
	public static function enqueue( $form ) {
		if ( class_exists( 'Sabdah_Settings' ) && Sabdah_Settings::get( 'disable_css' ) ) {
			return;
		}
		if ( ! is_array( $form ) ) {
			$form = class_exists( 'Sabdah_Forms' ) ? Sabdah_Forms::get( $form ) : null;
		}
		if ( ! $form || empty( $form['id'] ) ) {
			return;
		}
		$id = absint( $form['id'] );
		if ( isset( self::$done[ $id ] ) ) {
			return;
		}
		self::$done[ $id ] = true;
		$css               = self::css( $form );
		if ( '' === $css ) {
			return;
		}
		// Markers let the Design preview swap this CSS live.
		$css = '/* sabdah-design-' . $id . " */\n" . $css . '/* /sabdah-design-' . $id . " */\n";
		if ( wp_style_is( 'sabdah-form', 'registered' ) && ! wp_style_is( 'sabdah-form', 'done' ) ) {
			wp_enqueue_style( 'sabdah-form' );
			wp_add_inline_style( 'sabdah-form', $css );
			return;
		}
		// The main style was printed already (or is missing): use a small extra handle.
		$handle = 'sabdah-design-' . $id;
		wp_register_style( $handle, false, wp_style_is( 'sabdah-form', 'registered' ) ? array( 'sabdah-form' ) : array(), SABDAH_VERSION );
		wp_enqueue_style( $handle );
		wp_add_inline_style( $handle, $css );
	}

	/**
	 * Forget which forms got CSS (used by previews that render twice).
	 */
	public static function reset() {
		self::$done = array();
	}

	/**
	 * AJAX: CSS for an unsaved design (live preview).
	 */
	public static function ajax_css() {
		check_ajax_referer( 'sabdah_design', 'nonce' );
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_send_json_error( null, 403 );
		}
		$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
		$raw     = isset( $_POST['design'] ) ? json_decode( wp_unslash( $_POST['design'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by self::sanitize().
		$form    = array(
			'id'     => $form_id,
			'design' => self::sanitize( $raw ),
		);
		wp_send_json_success( array( 'css' => self::css( $form ) ) );
	}
}
