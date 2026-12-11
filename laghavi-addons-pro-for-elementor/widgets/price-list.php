<?php
/**
 * Price List: items with an image, title, short description, price, a dotted leader between title and price, and badges.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/creative-b-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Price List widget.
 */
class LGAEP_Widget_Price_List extends LGAE_Widget {

	use LGAEP_Creative_B_Helpers;

	const LGAE_KEY = 'price-list';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-price-list';
	}

	/**
	 * Sample items.
	 *
	 * @return array
	 */
	private static function sample() {
		$img = LGAEP_URL . 'assets/img/creative-b-dish-';
		return array(
			array(
				'title'       => __( 'Tomato and basil pasta', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Fresh pasta, slow-cooked tomato sauce, basil and parmesan.', 'laghavi-addons-pro-for-elementor' ),
				'price'       => '$14',
				'badge'       => __( 'Popular', 'laghavi-addons-pro-for-elementor' ),
				'image'       => array( 'url' => $img . '1.svg' ),
			),
			array(
				'title'       => __( 'Buttermilk pancakes', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Three fluffy pancakes with maple syrup and berries.', 'laghavi-addons-pro-for-elementor' ),
				'price'       => '$9',
				'old_price'   => '$11',
				'image'       => array( 'url' => $img . '2.svg' ),
			),
			array(
				'title'       => __( 'Garden salad bowl', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Crisp leaves, cherry tomatoes, egg and lemon dressing.', 'laghavi-addons-pro-for-elementor' ),
				'price'       => '$11',
				'badge'       => __( 'Vegan', 'laghavi-addons-pro-for-elementor' ),
				'image'       => array( 'url' => $img . '3.svg' ),
			),
			array(
				'title'       => __( 'Hot chocolate', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Rich cocoa with steamed milk and a little cinnamon.', 'laghavi-addons-pro-for-elementor' ),
				'price'       => '$5',
				'image'       => array( 'url' => $img . '4.svg' ),
			),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_items', array( 'label' => __( 'Items', 'laghavi-addons-pro-for-elementor' ) ) );

		$r = new Repeater();
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Item name', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'description',
			array(
				'label'   => __( 'Description', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'price',
			array(
				'label'   => __( 'Price', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '$10',
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'old_price',
			array(
				'label'       => __( 'Old price (crossed out)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'badge',
			array(
				'label'       => __( 'Badge', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'New, Popular, Vegan…', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$r->add_control(
			'badge_color',
			array(
				'label'     => __( 'Badge colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .lgaep-price-list__badge' => 'background-color: {{VALUE}};' ),
			)
		);
		$r->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
			)
		);
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => self::sample(),
				'title_field' => '{{{ title }}}',
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML tag', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'leader',
			array(
				'label'   => __( 'Line between title and price', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'dotted',
				'options' => array(
					'dotted' => __( 'Dots', 'laghavi-addons-pro-for-elementor' ),
					'dashed' => __( 'Dashes', 'laghavi-addons-pro-for-elementor' ),
					'solid'  => __( 'Solid line', 'laghavi-addons-pro-for-elementor' ),
					'none'   => __( 'None', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'image_pos',
			array(
				'label'   => __( 'Image position', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'left',
				'options' => array(
					'left'  => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
					'right' => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
					'top'   => __( 'Above', 'laghavi-addons-pro-for-elementor' ),
					'none'  => __( 'Hide images', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'laghavi-addons-pro-for-elementor' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '1',
				'tablet_default' => '1',
				'mobile_default' => '1',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
				),
				'selectors'      => array( '{{WRAPPER}} .lgaep-price-list' => '--lgaep-pl-cols: {{VALUE}};' ),
			)
		);
		$this->lgaep_px( 'col_gap', __( 'Space between columns', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list', '--lgaep-pl-col-gap', 40, 120, true );
		$this->lgaep_px( 'row_gap', __( 'Space between items', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list', '--lgaep-pl-row-gap', 22, 80, true );
		$this->add_control(
			'divider',
			array(
				'label'        => __( 'Line between items', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		/* Style: box */
		$this->lgaep_style_section( 'section_item_style', __( 'Items', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'item_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list__item', 'background-color' );
		$this->lgaep_px( 'item_pad', __( 'Inner space', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list__item', 'padding', null, 60 );
		$this->lgaep_px( 'item_radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list__item', 'border-radius', null, 40 );
		$this->lgaep_color( 'divider_color', __( 'Line between items colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list', '--lgaep-pl-divider', '', array( 'condition' => array( 'divider' => 'yes' ) ) );
		$this->end_controls_section();

		$this->lgaep_style_section(
			'section_image_style',
			__( 'Image', 'laghavi-addons-pro-for-elementor' ),
			array( 'condition' => array( 'image_pos!' => 'none' ) )
		);
		$this->lgaep_px( 'img_size', __( 'Size', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list', '--lgaep-pl-img', 84, 240, true );
		$this->lgaep_px( 'img_radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list', '--lgaep-pl-img-radius', 50, 120 );
		$this->lgaep_px( 'img_gap', __( 'Space next to image', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list', '--lgaep-pl-img-gap', 18, 60 );
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_text_style', __( 'Title, price and text', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'title_color', __( 'Title colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list__title, {{WRAPPER}} .lgaep-price-list__title a', 'color' );
		$this->lgaep_type( 'title_type', __( 'Title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list__title' );
		$this->lgaep_color( 'price_color', __( 'Price colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list__price', 'color', '#E2156B' );
		$this->lgaep_type( 'price_type', __( 'Price font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list__price' );
		$this->lgaep_color( 'desc_color', __( 'Description colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list__desc', 'color' );
		$this->lgaep_type( 'desc_type', __( 'Description font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list__desc' );
		$this->lgaep_color( 'leader_color', __( 'Dots / line colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list', '--lgaep-pl-leader', '', array( 'separator' => 'before' ) );
		$this->lgaep_px( 'leader_weight', __( 'Dots / line thickness', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list', '--lgaep-pl-leader-w', 2, 6 );
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_badge_style', __( 'Badge', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'badge_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list', '--lgaep-pl-badge-bg', '#1B1449' );
		$this->lgaep_color( 'badge_fg', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list', '--lgaep-pl-badge-fg', '#FFFFFF' );
		$this->lgaep_type( 'badge_type', __( 'Font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-list__badge' );
		$this->end_controls_section();
	}

	/**
	 * Image markup.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	private function image( $item ) {
		$alt = isset( $item['title'] ) ? self::lgaep_val( $item, 'title' ) : '';
		$id  = isset( $item['image']['id'] ) ? (int) $item['image']['id'] : 0;
		if ( $id ) {
			$img = wp_get_attachment_image(
				$id,
				'thumbnail',
				false,
				array(
					'class'   => 'lgaep-price-list__img',
					'alt'     => $alt,
					'loading' => 'lazy',
				)
			);
			if ( $img ) {
				return $img;
			}
		}
		if ( empty( $item['image']['url'] ) ) {
			return '';
		}
		return '<img class="lgaep-price-list__img" src="' . esc_url( $item['image']['url'] ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" />';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array();
		if ( ! $items ) {
			return;
		}
		$leader = self::lgaep_pick( $s, 'leader', array( 'dotted', 'dashed', 'solid', 'none' ), 'dotted' );
		$pos    = self::lgaep_pick( $s, 'image_pos', array( 'left', 'right', 'top', 'none' ), 'left' );
		$tag    = self::lgaep_pick( $s, 'title_tag', array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span' ), 'h3' );
		$cls    = 'lgaep-price-list lgaep-price-list--leader-' . $leader . ' lgaep-price-list--img-' . $pos . ( ! empty( $s['divider'] ) ? ' lgaep-price-list--divider' : '' );

		echo '<ul class="' . esc_attr( $cls ) . '">';
		foreach ( $items as $i => $item ) {
			$img      = 'none' === $pos ? '' : $this->image( $item );
			$has_link = ! empty( $item['link']['url'] );
			$lk       = 'link_' . $i;
			if ( $has_link ) {
				$this->add_link_attributes( $lk, $item['link'] );
			}
			echo '<li class="lgaep-price-list__item elementor-repeater-item-' . esc_attr( $item['_id'] ) . ( '' !== $img ? ' has-image' : '' ) . '">';
			if ( '' !== $img ) {
				echo '<div class="lgaep-price-list__media">' . $img . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in image().
			}
			echo '<div class="lgaep-price-list__body"><div class="lgaep-price-list__head">';
			echo '<' . esc_html( $tag ) . ' class="lgaep-price-list__title">';
			if ( $has_link ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
				echo '<a ' . $this->get_render_attribute_string( $lk ) . '>' . esc_html( self::lgaep_val( $item, 'title' ) ) . '</a>';
			} else {
				echo esc_html( self::lgaep_val( $item, 'title' ) );
			}
			if ( '' !== self::lgaep_val( $item, 'badge' ) ) {
				echo ' <span class="lgaep-price-list__badge">' . esc_html( self::lgaep_val( $item, 'badge' ) ) . '</span>';
			}
			echo '</' . esc_html( $tag ) . '>';
			if ( 'none' !== $leader ) {
				echo '<span class="lgaep-price-list__leader" aria-hidden="true"></span>';
			}
			if ( '' !== self::lgaep_val( $item, 'price' ) || '' !== self::lgaep_val( $item, 'old_price' ) ) {
				echo '<span class="lgaep-price-list__price">';
				if ( '' !== self::lgaep_val( $item, 'old_price' ) ) {
					echo '<del class="lgaep-price-list__old"><span class="lgae-sr-only">' . esc_html__( 'Was', 'laghavi-addons-pro-for-elementor' ) . ' </span>' . esc_html( self::lgaep_val( $item, 'old_price' ) ) . '</del> ';
					echo '<span class="lgae-sr-only">' . esc_html__( 'Now', 'laghavi-addons-pro-for-elementor' ) . ' </span>';
				}
				echo esc_html( self::lgaep_val( $item, 'price' ) ) . '</span>';
			}
			echo '</div>';
			if ( '' !== self::lgaep_val( $item, 'description' ) ) {
				echo '<p class="lgaep-price-list__desc">' . esc_html( self::lgaep_val( $item, 'description' ) ) . '</p>';
			}
			echo '</div></li>';
		}
		echo '</ul>';
	}
}
