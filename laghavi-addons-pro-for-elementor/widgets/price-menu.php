<?php
/**
 * Restaurant Menu: dishes grouped in categories, shown one after another or with category tabs, with diet tags and prices.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/creative-b-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Restaurant Menu widget.
 */
class LGAEP_Widget_Price_Menu extends LGAE_Widget {

	use LGAEP_Creative_B_Helpers;

	const LGAE_KEY = 'price-menu';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-menu-card';
	}

	/**
	 * Diet and dish tags: key => array( short code, label ).
	 *
	 * @return array
	 */
	private static function tags() {
		return array(
			'v'     => array( 'V', __( 'Vegetarian', 'laghavi-addons-pro-for-elementor' ) ),
			'vg'    => array( 'VG', __( 'Vegan', 'laghavi-addons-pro-for-elementor' ) ),
			'gf'    => array( 'GF', __( 'Gluten free', 'laghavi-addons-pro-for-elementor' ) ),
			'df'    => array( 'DF', __( 'Dairy free', 'laghavi-addons-pro-for-elementor' ) ),
			'n'     => array( 'N', __( 'Contains nuts', 'laghavi-addons-pro-for-elementor' ) ),
			'spicy' => array( '', __( 'Spicy', 'laghavi-addons-pro-for-elementor' ) ),
		);
	}

	/**
	 * Sample dishes.
	 *
	 * @return array
	 */
	private static function sample_items() {
		$img  = LGAEP_URL . 'assets/img/creative-b-dish-';
		$rows = array(
			array( 'Starters', 'Garden salad bowl', 'Crisp leaves, cherry tomatoes, egg and a lemon dressing.', '$11', array( 'v', 'gf' ), 3, '' ),
			array( 'Starters', 'Spicy tomato soup', 'Roasted tomatoes, chilli and toasted sourdough.', '$8', array( 'vg', 'spicy' ), 1, '' ),
			array( 'Mains', 'Tomato and basil pasta', 'Fresh pasta, slow-cooked sauce, basil and parmesan.', '$14', array( 'v' ), 1, 'yes' ),
			array( 'Mains', 'Buttermilk pancakes', 'Three fluffy pancakes with maple syrup and berries.', '$12', array( 'v' ), 2, '' ),
			array( 'Drinks', 'Hot chocolate', 'Rich cocoa with steamed milk and a little cinnamon.', '$5', array( 'gf' ), 4, '' ),
			array( 'Drinks', 'Fresh lemonade', 'Lemons, mint and sparkling water.', '$4', array( 'vg', 'gf' ), 4, '' ),
		);
		$out  = array();
		foreach ( $rows as $r ) {
			$out[] = array(
				'category'    => $r[0],
				'title'       => $r[1],
				'description' => $r[2],
				'price'       => $r[3],
				'tags'        => $r[4],
				'image'       => array( 'url' => $img . $r[5] . '.svg' ),
				'highlight'   => $r[6],
			);
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_categories', array( 'label' => __( 'Categories', 'laghavi-addons-pro-for-elementor' ) ) );
		$c = new Repeater();
		$c->add_control(
			'name',
			array(
				'label'       => __( 'Name', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Category', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$c->add_control(
			'note',
			array(
				'label'       => __( 'Note under the name', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => __( 'Served from 12 to 3 pm', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'categories',
			array(
				'label'       => __( 'Categories', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $c->get_controls(),
				'default'     => array(
					array(
						'name' => 'Starters',
						'note' => __( 'Small plates to share', 'laghavi-addons-pro-for-elementor' ),
					),
					array(
						'name' => 'Mains',
						'note' => '',
					),
					array(
						'name' => 'Drinks',
						'note' => '',
					),
				),
				'title_field' => '{{{ name }}}',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_items', array( 'label' => __( 'Dishes', 'laghavi-addons-pro-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'category',
			array(
				'label'       => __( 'Category', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Type the category name exactly as in the Categories list.', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Dish name', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Dish name', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'description',
			array(
				'label'   => __( 'Description', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 2,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'price',
			array(
				'label'   => __( 'Price', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '$10',
			)
		);
		$r->add_control(
			'price_note',
			array(
				'label'       => __( 'Text after price', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'per glass', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$tag_opts = array();
		foreach ( self::tags() as $k => $t ) {
			$tag_opts[ $k ] = $t[1];
		}
		$r->add_control(
			'tags',
			array(
				'label'       => __( 'Tags', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => $tag_opts,
				'label_block' => true,
			)
		);
		$r->add_control(
			'highlight',
			array(
				'label'        => __( 'Chef\'s pick', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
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
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Dishes', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => self::sample_items(),
				'title_field' => '{{{ category }}} – {{{ title }}}',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'mode',
			array(
				'label'   => __( 'Show categories', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'tabs',
				'options' => array(
					'tabs' => __( 'As tabs', 'laghavi-addons-pro-for-elementor' ),
					'list' => __( 'One after another', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'all_tab',
			array(
				'label'        => __( '"All" tab', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'mode' => 'tabs' ),
			)
		);
		$this->add_control(
			'all_label',
			array(
				'label'     => __( '"All" tab text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'All', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array(
					'mode'    => 'tabs',
					'all_tab' => 'yes',
				),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'laghavi-addons-pro-for-elementor' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '2',
				'tablet_default' => '1',
				'mobile_default' => '1',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
				),
				'selectors'      => array( '{{WRAPPER}} .lgaep-price-menu' => '--lgaep-pm-cols: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'show_images',
			array(
				'label'        => __( 'Show images', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'leader',
			array(
				'label'        => __( 'Dots between name and price', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'legend',
			array(
				'label'        => __( 'Explain the tags below the menu', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'pick_label',
			array(
				'label'   => __( 'Chef\'s pick label', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Chef\'s pick', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		/* Style */
		$this->lgaep_style_section( 'section_tabs_style', __( 'Tabs and category names', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'accent', __( 'Accent colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu', '--lgaep-pm-accent', '#E2156B' );
		$this->lgaep_color( 'tab_color', __( 'Tab text colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu', '--lgaep-pm-tab', '', array( 'condition' => array( 'mode' => 'tabs' ) ) );
		$this->lgaep_color( 'tab_active_fg', __( 'Active tab text colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu', '--lgaep-pm-tab-active', '#FFFFFF', array( 'condition' => array( 'mode' => 'tabs' ) ) );
		$this->lgaep_type( 'tab_type', __( 'Tab font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu button.lgaep-price-menu__tab:not(#lgaep)', array( 'condition' => array( 'mode' => 'tabs' ) ) );
		$this->lgaep_color( 'cat_color', __( 'Category name colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu__cat-title', 'color' );
		$this->lgaep_type( 'cat_type', __( 'Category name font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu__cat-title' );
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_dish_style', __( 'Dishes', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'dish_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu__dish', 'background-color' );
		$this->lgaep_px( 'gap', __( 'Space between dishes', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu', '--lgaep-pm-gap', 20, 80, true );
		$this->lgaep_px( 'img_size', __( 'Image size', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu', '--lgaep-pm-img', 72, 200, true, array( 'condition' => array( 'show_images' => 'yes' ) ) );
		$this->lgaep_px( 'img_radius', __( 'Image roundness', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu', '--lgaep-pm-img-radius', 14, 100, false, array( 'condition' => array( 'show_images' => 'yes' ) ) );
		$this->lgaep_color( 'title_color', __( 'Name colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu__title', 'color' );
		$this->lgaep_type( 'title_type', __( 'Name font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu__title' );
		$this->lgaep_color( 'price_color', __( 'Price colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu__price', 'color' );
		$this->lgaep_type( 'price_type', __( 'Price font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu__price' );
		$this->lgaep_color( 'desc_color', __( 'Description colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu__desc', 'color' );
		$this->lgaep_type( 'desc_type', __( 'Description font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-price-menu__desc' );
		$this->end_controls_section();
	}

	/**
	 * Small SVG for the spicy tag.
	 *
	 * @return string
	 */
	private static function chilli() {
		return '<svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M17.5 3c-.6 0-1 .4-1 1v1.1c-1.4.2-2.5 1.2-2.9 2.6-.8 3-2.6 5.9-6.8 7.6-1.5.6-2.7 1.4-3.6 2.6-.6.8.1 2 1.1 1.9 7.6-.5 13.6-5 14.5-11.4.2-1.4-.4-2.7-1.4-3.4V4c0-.6-.4-1-.9-1Z"/></svg>';
	}

	/**
	 * Tag pills for a dish.
	 *
	 * @param array $keys Tag keys.
	 * @return string
	 */
	private static function tag_html( $keys ) {
		$all = self::tags();
		$out = '';
		foreach ( (array) $keys as $k ) {
			if ( ! isset( $all[ $k ] ) ) {
				continue;
			}
			$inner = 'spicy' === $k ? self::chilli() : esc_html( $all[ $k ][0] );
			$out  .= '<li class="lgaep-price-menu__tag lgaep-price-menu__tag--' . esc_attr( $k ) . '" title="' . esc_attr( $all[ $k ][1] ) . '"><span aria-hidden="true">' . $inner . '</span><span class="lgae-sr-only">' . esc_html( $all[ $k ][1] ) . '</span></li>';
		}
		return '' === $out ? '' : '<ul class="lgaep-price-menu__tags">' . $out . '</ul>';
	}

	/**
	 * One dish.
	 *
	 * @param array $item Settings row.
	 * @param array $s    Widget settings.
	 * @return string
	 */
	private function dish( $item, $s ) {
		$html = '<li class="lgaep-price-menu__dish elementor-repeater-item-' . esc_attr( $item['_id'] ) . ( 'yes' === self::lgaep_val( $item, 'highlight' ) ? ' is-pick' : '' ) . '">';
		if ( 'yes' === self::lgaep_val( $s, 'show_images' ) ) {
			$id  = isset( $item['image']['id'] ) ? (int) $item['image']['id'] : 0;
			$img = $id ? wp_get_attachment_image(
				$id,
				'thumbnail',
				false,
				array(
					'class'   => 'lgaep-price-menu__img',
					'alt'     => '',
					'loading' => 'lazy',
				)
			) : '';
			if ( ! $img && ! empty( $item['image']['url'] ) ) {
				$img = '<img class="lgaep-price-menu__img" src="' . esc_url( $item['image']['url'] ) . '" alt="" loading="lazy" />';
			}
			if ( $img ) {
				$html .= '<div class="lgaep-price-menu__media">' . $img . '</div>';
			}
		}
		$html .= '<div class="lgaep-price-menu__body"><div class="lgaep-price-menu__head">';
		$html .= '<h4 class="lgaep-price-menu__title">' . esc_html( self::lgaep_val( $item, 'title' ) ) . '</h4>';
		if ( 'yes' === self::lgaep_val( $s, 'leader' ) ) {
			$html .= '<span class="lgaep-price-menu__leader" aria-hidden="true"></span>';
		}
		$price = self::lgaep_val( $item, 'price' );
		if ( '' !== $price ) {
			$html .= '<span class="lgaep-price-menu__price">' . esc_html( $price );
			if ( '' !== self::lgaep_val( $item, 'price_note' ) ) {
				$html .= ' <small>' . esc_html( self::lgaep_val( $item, 'price_note' ) ) . '</small>';
			}
			$html .= '</span>';
		}
		$html .= '</div>';
		if ( 'yes' === self::lgaep_val( $item, 'highlight' ) && '' !== self::lgaep_val( $s, 'pick_label' ) ) {
			$html .= '<span class="lgaep-price-menu__pick">' . esc_html( self::lgaep_val( $s, 'pick_label' ) ) . '</span>';
		}
		if ( '' !== self::lgaep_val( $item, 'description' ) ) {
			$html .= '<p class="lgaep-price-menu__desc">' . esc_html( self::lgaep_val( $item, 'description' ) ) . '</p>';
		}
		$html .= self::tag_html( isset( $item['tags'] ) ? $item['tags'] : array() );
		$html .= '</div></li>';
		return $html;
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array();
		$cats  = isset( $s['categories'] ) && is_array( $s['categories'] ) ? $s['categories'] : array();
		if ( ! $items ) {
			return;
		}
		$mode = self::lgaep_pick( $s, 'mode', array( 'tabs', 'list' ), 'tabs' );
		$uid  = 'lgaep-pm-' . $this->get_id();

		// Group dishes by category (case-insensitive match); dishes without a known category go in "Other".
		$groups = array();
		foreach ( $cats as $c ) {
			$key = strtolower( trim( self::lgaep_val( $c, 'name' ) ) );
			if ( '' === $key || isset( $groups[ $key ] ) ) {
				continue;
			}
			$groups[ $key ] = array(
				'name'  => trim( self::lgaep_val( $c, 'name' ) ),
				'note'  => self::lgaep_val( $c, 'note' ),
				'items' => array(),
			);
		}
		$used_tags = array();
		foreach ( $items as $item ) {
			$key = strtolower( trim( self::lgaep_val( $item, 'category' ) ) );
			if ( ! isset( $groups[ $key ] ) ) {
				$key = '__other';
				if ( ! isset( $groups[ $key ] ) ) {
					$groups[ $key ] = array(
						'name'  => $cats ? __( 'More', 'laghavi-addons-pro-for-elementor' ) : '',
						'note'  => '',
						'items' => array(),
					);
				}
			}
			$groups[ $key ]['items'][] = $item;
			foreach ( isset( $item['tags'] ) ? (array) $item['tags'] : array() as $t ) {
				$used_tags[ $t ] = true;
			}
		}
		$groups = array_filter(
			$groups,
			function ( $g ) {
				return ! empty( $g['items'] );
			}
		);
		if ( ! $groups ) {
			return;
		}
		$tabs = 'tabs' === $mode && count( $groups ) > 1;

		echo '<div class="lgaep-price-menu lgaep-price-menu--' . ( $tabs ? 'tabs' : 'list' ) . '">';
		if ( $tabs ) {
			echo '<div class="lgaep-price-menu__tabs" role="tablist" aria-label="' . esc_attr__( 'Menu categories', 'laghavi-addons-pro-for-elementor' ) . '">';
			$n = 0;
			if ( 'yes' === self::lgaep_val( $s, 'all_tab' ) ) {
				echo '<button type="button" class="lgaep-price-menu__tab" role="tab" id="' . esc_attr( $uid . '-tab-all' ) . '" aria-selected="true" aria-controls="' . esc_attr( $uid . '-panel' ) . '" data-cat="*">' . esc_html( '' !== self::lgaep_val( $s, 'all_label' ) ? self::lgaep_val( $s, 'all_label' ) : __( 'All', 'laghavi-addons-pro-for-elementor' ) ) . '</button>';
				++$n;
			}
			$i = 0;
			foreach ( $groups as $g ) {
				$sel = 0 === $n && 0 === $i;
				echo '<button type="button" class="lgaep-price-menu__tab" role="tab" id="' . esc_attr( $uid . '-tab-' . $i ) . '" aria-selected="' . ( $sel ? 'true' : 'false' ) . '"' . ( $sel ? '' : ' tabindex="-1"' ) . ' aria-controls="' . esc_attr( $uid . '-panel' ) . '" data-cat="' . esc_attr( (string) $i ) . '">' . esc_html( '' !== $g['name'] ? $g['name'] : __( 'Menu', 'laghavi-addons-pro-for-elementor' ) ) . '</button>';
				++$i;
			}
			echo '</div>';
		}
		echo '<div class="lgaep-price-menu__panel" id="' . esc_attr( $uid . '-panel' ) . '"' . ( $tabs ? ' role="tabpanel" tabindex="0" aria-labelledby="' . esc_attr( $uid . ( 'yes' === self::lgaep_val( $s, 'all_tab' ) ? '-tab-all' : '-tab-0' ) ) . '"' : '' ) . '>';
		$i = 0;
		foreach ( $groups as $g ) {
			echo '<section class="lgaep-price-menu__cat" data-cat="' . esc_attr( (string) $i ) . '">';
			if ( '' !== $g['name'] ) {
				echo '<h3 class="lgaep-price-menu__cat-title">' . esc_html( $g['name'] ) . '</h3>';
			}
			if ( '' !== $g['note'] ) {
				echo '<p class="lgaep-price-menu__cat-note">' . esc_html( $g['note'] ) . '</p>';
			}
			echo '<ul class="lgaep-price-menu__list">';
			foreach ( $g['items'] as $item ) {
				echo $this->dish( $item, $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in dish().
			}
			echo '</ul></section>';
			++$i;
		}
		echo '</div>';
		if ( 'yes' === self::lgaep_val( $s, 'legend' ) && $used_tags ) {
			$all = self::tags();
			echo '<ul class="lgaep-price-menu__legend">';
			foreach ( $all as $k => $t ) {
				if ( empty( $used_tags[ $k ] ) ) {
					continue;
				}
				$inner = 'spicy' === $k ? self::chilli() : esc_html( $t[0] );
				echo '<li><span class="lgaep-price-menu__tag lgaep-price-menu__tag--' . esc_attr( $k ) . '" aria-hidden="true">' . $inner . '</span> ' . esc_html( $t[1] ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG or escaped text.
			}
			echo '</ul>';
		}
		echo '</div>';
	}
}
