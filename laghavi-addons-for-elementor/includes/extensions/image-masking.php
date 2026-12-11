<?php
/**
 * Image Masking: cut the Image widget into a shape (built-in SVG shapes or your own SVG file). Pure CSS mask.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-helpers.php';

use Elementor\Controls_Manager;

/**
 * Image Masking.
 */
class LGAE_Ext_Image_Masking {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'elementor/element/image/section_style_image/after_section_end', array( __CLASS__, 'controls' ) );
	}

	/**
	 * Built-in shapes: key => array( label, SVG inner markup in a 200 × 200 box ).
	 *
	 * @return array
	 */
	public static function shapes() {
		$flower = '<circle cx="100" cy="100" r="58"/>';
		for ( $i = 0; $i < 8; $i++ ) {
			$a       = $i * M_PI / 4;
			$flower .= '<circle cx="' . round( 100 + 60 * cos( $a ), 1 ) . '" cy="' . round( 100 + 60 * sin( $a ), 1 ) . '" r="38"/>';
		}
		return array(
			'blob-1'   => array( __( 'Blob 1', 'laghavi-addons-for-elementor' ), '<path d="M100 4C142 4 192 30 196 84c4 50-24 100-80 110C60 204 8 172 4 114 0 58 46 4 100 4Z"/>' ),
			'blob-2'   => array( __( 'Blob 2', 'laghavi-addons-for-elementor' ), '<path d="M60 10c40-18 96-8 122 30s16 98-18 128-94 36-128 8S-6 98 8 62 34 22 60 10Z"/>' ),
			'blob-3'   => array( __( 'Blob 3', 'laghavi-addons-for-elementor' ), '<path d="M104 2c36 0 58 26 78 52s22 62 4 92-52 52-88 50S24 172 10 140-4 66 22 36 68 2 104 2Z"/>' ),
			'arch'     => array( __( 'Arch', 'laghavi-addons-for-elementor' ), '<path d="M0 200V100a100 100 0 0 1 200 0v100Z"/>' ),
			'squircle' => array( __( 'Soft square', 'laghavi-addons-for-elementor' ), '<path d="M100 0C180 0 200 20 200 100s-20 100-100 100S0 180 0 100 20 0 100 0Z"/>' ),
			'circle'   => array( __( 'Circle', 'laghavi-addons-for-elementor' ), '<circle cx="100" cy="100" r="100"/>' ),
			'hexagon'  => array( __( 'Hexagon', 'laghavi-addons-for-elementor' ), '<path d="M100 0l86.6 50v100L100 200l-86.6-50V50Z"/>' ),
			'diamond'  => array( __( 'Diamond', 'laghavi-addons-for-elementor' ), '<path d="M100 0l100 100-100 100L0 100Z"/>' ),
			'triangle' => array( __( 'Triangle', 'laghavi-addons-for-elementor' ), '<path d="M100 0l100 200H0Z"/>' ),
			'slant'    => array( __( 'Slanted', 'laghavi-addons-for-elementor' ), '<path d="M40 0h160l-40 200H0Z"/>' ),
			'star'     => array( __( 'Star', 'laghavi-addons-for-elementor' ), '<path d="M100 0l24.7 66 70.4 3.1-55.2 43.9 18.9 67.9L100 142l-58.8 38.9 18.9-67.9L4.9 69.1 75.3 66Z"/>' ),
			'heart'    => array( __( 'Heart', 'laghavi-addons-for-elementor' ), '<path d="M100 186C40 140 0 106 0 62 0 26 28 0 60 0c18 0 32 8 40 22C108 8 122 0 140 0c32 0 60 26 60 62 0 44-40 78-100 124Z"/>' ),
			'leaf'     => array( __( 'Leaf', 'laghavi-addons-for-elementor' ), '<path d="M0 200C0 90 90 0 200 0c0 110-90 200-200 200Z"/>' ),
			'flower'   => array( __( 'Flower', 'laghavi-addons-for-elementor' ), $flower ),
		);
	}

	/**
	 * A shape as a CSS url() with an SVG data URI.
	 *
	 * @param string $inner SVG inner markup.
	 * @return string
	 */
	private static function css_url( $inner ) {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" preserveAspectRatio="none">' . $inner . '</svg>';
		$svg = str_replace( array( '"', '<', '>', '#' ), array( "'", '%3C', '%3E', '%23' ), $svg );
		return 'url("data:image/svg+xml,' . $svg . '")';
	}

	/**
	 * Controls in the Image widget's Style tab.
	 *
	 * @param \Elementor\Controls_Stack $el Image widget.
	 */
	public static function controls( $el ) {
		$options = array( '' => __( 'None', 'laghavi-addons-for-elementor' ) );
		$dict    = array( 'custom' => 'var(--lgae-mask-own, none)' );
		foreach ( self::shapes() as $k => $s ) {
			$options[ $k ] = $s[0];
			$dict[ $k ]    = self::css_url( $s[1] );
		}
		$options['custom'] = __( 'My own SVG file', 'laghavi-addons-for-elementor' );

		$el->start_controls_section(
			'lgae_section_mask',
			array(
				'label' => __( 'Image Mask', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$el->add_control(
			'lgae_mask',
			array(
				'label'                => __( 'Shape', 'laghavi-addons-for-elementor' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => '',
				'options'              => $options,
				'selectors_dictionary' => $dict,
				'selectors'            => array( '{{WRAPPER}} img' => '-webkit-mask-image: {{VALUE}}; mask-image: {{VALUE}}; -webkit-mask-repeat: no-repeat; mask-repeat: no-repeat; -webkit-mask-position: center; mask-position: center; -webkit-mask-size: 100% 100%; mask-size: 100% 100%;' ),
			)
		);
		$el->add_control(
			'lgae_mask_svg',
			array(
				'label'       => __( 'SVG file', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'svg', 'image' ),
				'description' => __( 'Black (or any solid) areas stay visible, empty areas are cut away. A PNG with transparency also works.', 'laghavi-addons-for-elementor' ),
				'selectors'   => array( '{{WRAPPER}} img' => '--lgae-mask-own: url("{{URL}}");' ),
				'condition'   => array( 'lgae_mask' => 'custom' ),
			)
		);
		$el->add_control(
			'lgae_mask_fit',
			array(
				'label'                => __( 'Fit', 'laghavi-addons-for-elementor' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'stretch',
				'options'              => array(
					'stretch' => __( 'Stretch to the image', 'laghavi-addons-for-elementor' ),
					'contain' => __( 'Whole shape, keep its proportions', 'laghavi-addons-for-elementor' ),
					'cover'   => __( 'Fill, keep its proportions', 'laghavi-addons-for-elementor' ),
					'custom'  => __( 'Custom size', 'laghavi-addons-for-elementor' ),
				),
				'selectors_dictionary' => array(
					'stretch' => '100% 100%',
					'contain' => 'contain',
					'cover'   => 'cover',
					'custom'  => 'var(--lgae-mask-size, 100%)',
				),
				'selectors'            => array( '{{WRAPPER}} img' => '-webkit-mask-size: {{VALUE}}; mask-size: {{VALUE}};' ),
				'condition'            => array( 'lgae_mask!' => '' ),
			)
		);
		$el->add_responsive_control(
			'lgae_mask_size',
			array(
				'label'      => __( 'Shape size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array(
					'%' => array(
						'min' => 10,
						'max' => 200,
					),
				),
				'default'    => array(
					'size' => 100,
					'unit' => '%',
				),
				'selectors'  => array( '{{WRAPPER}} img' => '--lgae-mask-size: {{SIZE}}%;' ),
				'condition'  => array(
					'lgae_mask!'    => '',
					'lgae_mask_fit' => 'custom',
				),
			)
		);
		$el->add_control(
			'lgae_mask_position',
			array(
				'label'     => __( 'Position', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'center center',
				'options'   => array(
					'center center' => __( 'Centre', 'laghavi-addons-for-elementor' ),
					'center top'    => __( 'Top', 'laghavi-addons-for-elementor' ),
					'center bottom' => __( 'Bottom', 'laghavi-addons-for-elementor' ),
					'left center'   => __( 'Left', 'laghavi-addons-for-elementor' ),
					'right center'  => __( 'Right', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}} img' => '-webkit-mask-position: {{VALUE}}; mask-position: {{VALUE}};' ),
				'condition' => array(
					'lgae_mask!'     => '',
					'lgae_mask_fit!' => 'stretch',
				),
			)
		);
		$el->add_control(
			'lgae_mask_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Tip: a square image (Image size or Width and Height) keeps round shapes round.', 'laghavi-addons-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'lgae_mask!' => '' ),
			)
		);
		$el->end_controls_section();
	}
}
