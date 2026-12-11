<?php
/**
 * Wrapper Link: make a whole container, section or column clickable.
 * A real link is placed inside the element and stretched over it, so it works with the keyboard,
 * screen readers and "open in new tab", while links and buttons inside the element still work.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-helpers.php';

use Elementor\Controls_Manager;

/**
 * Wrapper Link.
 */
class LGAE_Ext_Wrapper_Link {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAE_Ext::boot();
		LGAE_Ext::section( 'lgae_section_wl', __( 'Wrapper Link', 'laghavi-addons-for-elementor' ), array( __CLASS__, 'controls' ), array( 'container', 'section', 'column' ) );
		add_action( 'elementor/frontend/before_render', array( __CLASS__, 'before_render' ) );
		LGAE_Ext::want( 'wrapper-link', '"lgae_wl_link":{"url":"' );
	}

	/**
	 * Controls.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		$el->add_control(
			'lgae_wl_link',
			array(
				'label'       => __( 'Link the whole element to', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'render_type' => 'none',
			)
		);
		$el->add_control(
			'lgae_wl_label',
			array(
				'label'       => __( 'Link text for screen readers', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'e.g. Read the case study', 'laghavi-addons-for-elementor' ),
				'description' => __( 'Say where the link goes. Empty: the first heading inside is used.', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'render_type' => 'none',
			)
		);
		$el->add_control(
			'lgae_wl_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'The link works on the live page, not in the editor. Buttons and links inside the element keep their own links.', 'laghavi-addons-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
	}

	/**
	 * Find the first heading text inside an element's data, for the link's name.
	 *
	 * @param array $data Element data.
	 * @return string
	 */
	private static function first_heading( $data ) {
		if ( ! empty( $data['elements'] ) && is_array( $data['elements'] ) ) {
			foreach ( $data['elements'] as $child ) {
				if ( isset( $child['widgetType'] ) && 'heading' === $child['widgetType'] && ! empty( $child['settings']['title'] ) ) {
					return wp_strip_all_tags( $child['settings']['title'] );
				}
				$found = self::first_heading( $child );
				if ( '' !== $found ) {
					return $found;
				}
			}
		}
		return '';
	}

	/**
	 * Add the link.
	 *
	 * @param \Elementor\Element_Base $el Element.
	 */
	public static function before_render( $el ) {
		if ( ! in_array( $el->get_type(), array( 'container', 'section', 'column' ), true ) ) {
			return;
		}
		$s = $el->get_settings_for_display();
		if ( empty( $s['lgae_wl_link']['url'] ) ) {
			return;
		}
		$url = esc_url( $s['lgae_wl_link']['url'] );
		if ( '' === $url ) {
			return;
		}
		$label = isset( $s['lgae_wl_label'] ) ? trim( (string) $s['lgae_wl_label'] ) : '';
		if ( '' === $label ) {
			$label = self::first_heading( $el->get_data() );
		}
		if ( '' === $label ) {
			$label = __( 'Open link', 'laghavi-addons-for-elementor' );
		}
		$attrs = ' href="' . $url . '"';
		if ( ! empty( $s['lgae_wl_link']['is_external'] ) ) {
			$attrs .= ' target="_blank"';
		}
		$rel = array();
		if ( ! empty( $s['lgae_wl_link']['nofollow'] ) ) {
			$rel[] = 'nofollow';
		}
		if ( ! empty( $s['lgae_wl_link']['is_external'] ) ) {
			$rel[] = 'noopener';
		}
		if ( $rel ) {
			$attrs .= ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"';
		}
		$el->add_render_attribute( '_wrapper', 'class', 'lgae-wl' );
		LGAE_Ext::add_html( $el, '<a class="lgae-wl__link"' . $attrs . '><span class="lgae-sr-only">' . esc_html( $label ) . '</span></a>' );
		LGAE_Ext::enqueue( 'wrapper-link' );
	}
}
