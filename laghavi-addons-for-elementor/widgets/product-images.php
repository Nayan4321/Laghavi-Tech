<?php
/**
 * Product Images: the product gallery with thumbnails, zoom on hover and a full-screen lightbox.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Product images widget.
 */
class LGAE_Widget_Product_Images extends LGAE_Woo_Single_Widget {

	const LGAE_KEY = 'product-images';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-images';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$w = '{{WRAPPER}}';
		$this->start_product_section( __( 'Images', 'laghavi-addons-for-elementor' ) );
		$this->add_control(
			'thumbs',
			array(
				'label'   => __( 'Thumbnails', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bottom',
				'options' => array(
					'bottom' => __( 'Below the image', 'laghavi-addons-for-elementor' ),
					'left'   => __( 'Left of the image', 'laghavi-addons-for-elementor' ),
					'none'   => __( 'Hide', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'thumb_cols',
			array(
				'label'     => __( 'Thumbnails per row', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 2,
				'max'       => 8,
				'default'   => 4,
				'selectors' => array( $w => '--lgae-pi-cols: {{VALUE}};' ),
				'condition' => array( 'thumbs' => 'bottom' ),
			)
		);
		$this->add_control(
			'ratio',
			array(
				'label'     => __( 'Image shape', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '1 / 1',
				'options'   => array(
					'1 / 1' => __( 'Square', 'laghavi-addons-for-elementor' ),
					'4 / 5' => __( 'Portrait 4:5', 'laghavi-addons-for-elementor' ),
					'3 / 4' => __( 'Portrait 3:4', 'laghavi-addons-for-elementor' ),
					'4 / 3' => __( 'Landscape 4:3', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( $w => '--lgae-pi-ratio: {{VALUE}};' ),
			)
		);
		$this->sw( 'zoom', __( 'Zoom on hover', 'laghavi-addons-for-elementor' ), 'yes', array( 'separator' => 'before' ) );
		$this->add_control(
			'zoom_level',
			array(
				'label'     => __( 'Zoom level', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1.2,
				'max'       => 4,
				'step'      => 0.1,
				'default'   => 2,
				'condition' => array( 'zoom' => 'yes' ),
			)
		);
		$this->sw( 'lightbox', __( 'Open full screen on click', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->sw( 'arrows', __( 'Arrows on the image', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->sw( 'badge', __( 'Sale badge', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->add_control(
			'badge_text',
			array(
				'label'     => __( 'Badge text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Sale', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'badge' => 'yes' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Images', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pi-bg: {{VALUE}};' ) );
		$this->slider( 'radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pi-radius: {{SIZE}}{{UNIT}};' ), 40 );
		$this->slider( 'gap', __( 'Space between images', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pi-gap: {{SIZE}}{{UNIT}};' ), 40 );
		$this->slider( 'thumb_width', __( 'Thumbnail width (left)', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pi-thumb-w: {{SIZE}}{{UNIT}};' ), 200, array( 'condition' => array( 'thumbs' => 'left' ) ) );
		$this->colour( 'thumb_active', __( 'Current thumbnail border', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pi-active: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->add_control(
			'thumb_opacity',
			array(
				'label'     => __( 'Other thumbnails opacity', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0.2,
						'max'  => 1,
						'step' => 0.05,
					),
				),
				'selectors' => array( $w => '--lgae-pi-dim: {{SIZE}};' ),
			)
		);
		$this->colour( 'arrow_bg', __( 'Arrow background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pi-arrow-bg: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->colour( 'arrow_color', __( 'Arrow colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pi-arrow: {{VALUE}};' ) );
		$this->colour( 'badge_bg', __( 'Badge background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pi-badge-bg: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->colour( 'badge_color', __( 'Badge text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pi-badge: {{VALUE}};' ) );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->get_product( $s );
		if ( ! $p ) {
			self::editor_note( __( 'Add a product to see its images.', 'laghavi-addons-for-elementor' ) );
			return;
		}
		$ids = array_values( array_filter( array_merge( array( (int) $p->get_image_id() ), array_map( 'intval', $p->get_gallery_image_ids() ) ) ) );
		$ids = array_values( array_unique( $ids ) );

		$thumbs = in_array( $s['thumbs'], array( 'bottom', 'left', 'none' ), true ) ? $s['thumbs'] : 'bottom';
		$count  = count( $ids );
		$zoom   = ! empty( $s['zoom'] ) ? max( 1.2, min( 4, (float) $s['zoom_level'] ) ) : 0;
		$i18n   = array(
			'close' => __( 'Close', 'laghavi-addons-for-elementor' ),
			'prev'  => __( 'Previous image', 'laghavi-addons-for-elementor' ),
			'next'  => __( 'Next image', 'laghavi-addons-for-elementor' ),
			/* translators: 1: image number, 2: number of images. */
			'count' => __( 'Image %1$s of %2$s', 'laghavi-addons-for-elementor' ),
		);

		echo '<div class="lgae-product-images lgae-product-images--thumbs-' . esc_attr( $thumbs ) . '" data-zoom="' . esc_attr( $zoom ) . '" data-lightbox="' . ( ! empty( $s['lightbox'] ) ? '1' : '' ) . '" data-i18n="' . esc_attr( wp_json_encode( $i18n ) ) . '">';
		echo '<div class="lgae-product-images__main">';
		if ( ! empty( $s['badge'] ) && $p->is_on_sale() ) {
			echo '<span class="lgae-product-images__badge">' . esc_html( '' !== (string) $s['badge_text'] ? $s['badge_text'] : __( 'Sale', 'laghavi-addons-for-elementor' ) ) . '</span>';
		}
		echo '<div class="lgae-product-images__stage">';
		if ( ! $ids ) {
			echo '<figure class="lgae-product-images__slide is-active">' . wp_kses_post( wc_placeholder_img( 'woocommerce_single', array( 'class' => 'lgae-product-images__img' ) ) ) . '</figure>';
		}
		foreach ( $ids as $i => $id ) {
			$full = wp_get_attachment_image_src( $id, 'full' );
			$alt  = get_post_meta( $id, '_wp_attachment_image_alt', true );
			$img  = wp_get_attachment_image(
				$id,
				'woocommerce_single',
				false,
				array(
					'class'     => 'lgae-product-images__img',
					'alt'       => '' !== $alt ? $alt : $p->get_name(),
					'loading'   => 0 === $i ? 'eager' : 'lazy',
					'data-full' => $full ? $full[0] : '',
				)
			);
			echo '<figure class="lgae-product-images__slide' . ( 0 === $i ? ' is-active' : '' ) . '"' . ( 0 === $i ? '' : ' hidden' ) . '>' . $img . '</figure>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core image markup.
		}
		echo '</div>';
		if ( $count > 1 && ! empty( $s['arrows'] ) ) {
			echo '<button type="button" class="lgae-product-images__arrow lgae-product-images__arrow--prev" aria-label="' . esc_attr( $i18n['prev'] ) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
			echo '<button type="button" class="lgae-product-images__arrow lgae-product-images__arrow--next" aria-label="' . esc_attr( $i18n['next'] ) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
		}
		if ( ! empty( $s['lightbox'] ) && $ids ) {
			echo '<button type="button" class="lgae-product-images__open" aria-label="' . esc_attr__( 'Show the image full screen', 'laghavi-addons-for-elementor' ) . '" aria-haspopup="dialog"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M15.5 15.5 21 21M10.5 7.5v6M7.5 10.5h6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>';
		}
		echo '</div>';

		if ( 'none' !== $thumbs && $count > 1 ) {
			echo '<div class="lgae-product-images__thumbs" role="group" aria-label="' . esc_attr__( 'Product images', 'laghavi-addons-for-elementor' ) . '">';
			foreach ( $ids as $i => $id ) {
				/* translators: %d: image number. */
				$label = sprintf( __( 'Show image %d', 'laghavi-addons-for-elementor' ), $i + 1 );
				echo '<button type="button" class="lgae-product-images__thumb" data-index="' . esc_attr( $i ) . '" aria-label="' . esc_attr( $label ) . '"' . ( 0 === $i ? ' aria-current="true"' : '' ) . '>';
				echo wp_get_attachment_image( $id, 'woocommerce_gallery_thumbnail', false, array( 'alt' => '' ) );
				echo '</button>';
			}
			echo '</div>';
		}
		if ( ! empty( $s['lightbox'] ) && $ids ) {
			echo '<dialog class="lgae-product-images__lightbox" aria-label="' . esc_attr( $p->get_name() ) . '"></dialog>';
		}
		echo '</div>';
	}
}
