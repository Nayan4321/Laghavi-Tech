<?php
/**
 * Product Filter: price range, categories, attributes, rating, stock and sale filters for the shop
 * and for Laghavi product grids on the same page. Choices travel in the address, so filtered
 * pages can be shared and bookmarked.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Product Filter widget.
 */
class LGAEP_Widget_Product_Filter extends LGAE_Woo_Widget {

	const LGAE_KEY = 'product-filter';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-filter';
	}

	/**
	 * The output depends on the address.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Help link in the panel.
	 *
	 * @return string
	 */
	public function get_custom_help_url() {
		return 'https://laghavi.site/laghavi-addons-pro-for-elementor/';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Filters', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Filters the shop page and every Laghavi Product Grid, Carousel or List on the same page (except ones showing hand-picked products).', 'laghavi-addons-pro-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->add_control(
			'target',
			array(
				'label'   => __( 'Show results on', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'here',
				'options' => array(
					'here' => __( 'This page', 'laghavi-addons-pro-for-elementor' ),
					'shop' => __( 'The shop page', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'stack',
				'options' => array(
					'stack' => __( 'Stacked (sidebar)', 'laghavi-addons-pro-for-elementor' ),
					'bar'   => __( 'In a row (drop-downs)', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'apply',
			array(
				'label'   => __( 'Apply', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => array(
					'auto'   => __( 'As soon as something changes', 'laghavi-addons-pro-for-elementor' ),
					'button' => __( 'With a button', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Button text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Show products', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'apply' => 'button' ),
			)
		);
		$this->sw( 'show_active', __( 'Chosen filters with a reset link', 'laghavi-addons-pro-for-elementor' ) );
		$this->sw( 'open_groups', __( 'Groups open at first', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'condition' => array( 'layout' => 'stack' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_groups', array( 'label' => __( 'Filter groups', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->sw( 'show_price', __( 'Price', 'laghavi-addons-pro-for-elementor' ) );
		$this->add_control(
			'price_title',
			array(
				'label'     => __( 'Price title', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Price', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'show_price' => 'yes' ),
			)
		);
		$this->sw( 'show_cat', __( 'Categories', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'separator' => 'before' ) );
		$this->add_control(
			'cat_title',
			array(
				'label'     => __( 'Categories title', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Category', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'show_cat' => 'yes' ),
			)
		);
		$this->sw( 'cat_count', __( 'Number of products', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'condition' => array( 'show_cat' => 'yes' ) ) );
		$this->sw( 'cat_top', __( 'Top-level categories only', 'laghavi-addons-pro-for-elementor' ), '', array( 'condition' => array( 'show_cat' => 'yes' ) ) );
		$attrs = class_exists( 'LGAEP_Woo_Pro' ) && function_exists( 'wc_get_attribute_taxonomies' ) ? LGAEP_Woo_Pro::attribute_taxonomies() : array();
		$this->add_control(
			'attributes',
			array(
				'label'       => __( 'Attributes', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $attrs,
				'description' => $attrs ? __( 'Leave empty to show all.', 'laghavi-addons-pro-for-elementor' ) : __( 'Your shop has no product attributes yet (Products > Attributes).', 'laghavi-addons-pro-for-elementor' ),
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'attr_style',
			array(
				'label'   => __( 'Attribute choices look like', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'pills',
				'options' => array(
					'pills' => __( 'Pills', 'laghavi-addons-pro-for-elementor' ),
					'boxes' => __( 'Tick boxes', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->sw( 'show_rating', __( 'Rating', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'separator' => 'before' ) );
		$this->add_control(
			'rating_title',
			array(
				'label'     => __( 'Rating title', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Rating', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'show_rating' => 'yes' ),
			)
		);
		$this->sw( 'show_stock', __( 'In stock only', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'separator' => 'before' ) );
		$this->sw( 'show_sale', __( 'On sale only', 'laghavi-addons-pro-for-elementor' ) );
		$this->add_control(
			'avail_title',
			array(
				'label'      => __( 'Availability title', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::TEXT,
				'default'    => __( 'Availability', 'laghavi-addons-pro-for-elementor' ),
				'conditions' => array(
					'relation' => 'or',
					'terms'    => array(
						array(
							'name'  => 'show_stock',
							'value' => 'yes',
						),
						array(
							'name'  => 'show_sale',
							'value' => 'yes',
						),
					),
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Filters', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'accent', __( 'Accent', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-pf-accent: {{VALUE}};' ) );
		$this->colour( 'accent_text', __( 'Text on accent', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-pf-accent-text: {{VALUE}};' ) );
		$this->colour( 'text', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-pf-text: {{VALUE}};' ) );
		$this->colour( 'line', __( 'Lines', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-pf-line: {{VALUE}};' ) );
		$this->colour( 'bg', __( 'Group background', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-pf-bg: {{VALUE}};' ) );
		$this->slider( 'gap', __( 'Space between groups', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-pf-gap: {{SIZE}}{{UNIT}};' ), 60 );
		$this->slider( 'radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-pf-radius: {{SIZE}}{{UNIT}};' ), 30 );
		$this->typo( 'title_type', __( 'Group title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-product-filter__summary' );
		$this->typo( 'option_type', __( 'Choice font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-product-filter__option, {{WRAPPER}} .lgaep-product-filter__price' );
		$this->end_controls_section();
	}

	/**
	 * Address the form sends to (without page numbers and query string).
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private static function action_url( $s ) {
		if ( 'shop' === $s['target'] ) {
			return (string) wc_get_page_permalink( 'shop' );
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$path = (string) strtok( $uri, '?' );
		$path = preg_replace( '#/page/\d+/?$#', '/', $path );
		return home_url( $path );
	}

	/**
	 * Other parameters of the current address worth keeping (search, sort order, post type).
	 *
	 * @return array name => value
	 */
	private static function kept_params() {
		$out = array();
		foreach ( array( 's', 'post_type', 'orderby' ) as $k ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only shop filter.
			if ( isset( $_GET[ $k ] ) && is_string( $_GET[ $k ] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only shop filter.
				$out[ $k ] = sanitize_text_field( wp_unslash( $_GET[ $k ] ) );
			}
		}
		return $out;
	}

	/**
	 * Our parameter names.
	 *
	 * @return string[]
	 */
	private static function param_names() {
		$names = array( LGAEP_Woo_Pro::P_MIN, LGAEP_Woo_Pro::P_MAX, LGAEP_Woo_Pro::P_CAT, LGAEP_Woo_Pro::P_RATING, LGAEP_Woo_Pro::P_STOCK, LGAEP_Woo_Pro::P_SALE );
		foreach ( array_keys( LGAEP_Woo_Pro::attribute_taxonomies() ) as $tax ) {
			$names[] = LGAEP_Woo_Pro::P_ATTR . substr( $tax, 3 );
		}
		return $names;
	}

	/**
	 * Address with one chosen value taken away.
	 *
	 * @param string      $param Parameter.
	 * @param string|null $value List value to take away, or null for the whole parameter.
	 * @param array       $list  Current list values.
	 * @return string
	 */
	private static function without( $param, $value = null, $list = array() ) {
		$url = remove_query_arg( array( $param, 'paged', 'product-page' ) );
		$url = preg_replace( '#/page/\d+/?(?=\?|$)#', '/', $url );
		if ( null !== $value ) {
			$rest = array_values( array_diff( $list, array( $value ) ) );
			if ( $rest ) {
				$url = add_query_arg( $param, implode( ',', $rest ), $url );
			}
		}
		return $url;
	}

	/**
	 * One collapsible group.
	 *
	 * @param string $key   Key.
	 * @param string $title Title.
	 * @param string $body  Inner HTML (escaped).
	 * @param bool   $open  Open at first.
	 * @param bool   $used  A choice in this group is active.
	 */
	private static function group( $key, $title, $body, $open, $used ) {
		echo '<details class="lgaep-product-filter__group lgaep-product-filter__group--' . esc_attr( $key ) . '"' . ( $open ? ' open' : '' ) . '>';
		echo '<summary class="lgaep-product-filter__summary"><span>' . esc_html( $title ) . '</span>' . ( $used ? '<span class="lgaep-product-filter__dot" aria-hidden="true"></span>' : '' ) . '<svg class="lgaep-product-filter__chev" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></summary>';
		echo '<fieldset class="lgaep-product-filter__body"><legend class="lgae-sr-only">' . esc_html( $title ) . '</legend>' . $body . '</fieldset></details>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
	}

	/**
	 * Tick boxes for terms.
	 *
	 * @param string $name   Field name.
	 * @param array  $terms  WP_Term list.
	 * @param array  $chosen Chosen slugs.
	 * @param bool   $count  Show product counts.
	 * @param string $style  boxes|pills.
	 * @return string
	 */
	private function choice_list( $name, $terms, $chosen, $count, $style ) {
		$o = '<ul class="lgaep-product-filter__options lgaep-product-filter__options--' . esc_attr( $style ) . '">';
		foreach ( $terms as $t ) {
			$id = 'lgaep-pf-' . $this->get_id() . '-' . $name . '-' . $t->term_id;
			$o .= '<li class="lgaep-product-filter__option"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $t->slug ) . '"' . checked( in_array( $t->slug, $chosen, true ), true, false ) . '>';
			$o .= '<label for="' . esc_attr( $id ) . '"><span class="lgaep-product-filter__mark" aria-hidden="true"></span><span class="lgaep-product-filter__name">' . esc_html( $t->name ) . '</span>';
			if ( $count ) {
				$o .= '<span class="lgaep-product-filter__count">' . esc_html( number_format_i18n( $t->count ) ) . '</span>';
			}
			$o .= '</label></li>';
		}
		return $o . '</ul>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		if ( ! class_exists( 'LGAEP_Woo_Pro' ) || ! function_exists( 'wc_get_page_permalink' ) ) {
			return;
		}
		$s      = $this->get_settings_for_display();
		$c      = LGAEP_Woo_Pro::chosen();
		$open   = 'stack' === $s['layout'] && 'yes' === $s['open_groups'];
		$wid    = $this->get_id();
		$chips  = array();
		$groups = 0;
		$cls    = 'lgaep-product-filter lgaep-product-filter--' . ( 'bar' === $s['layout'] ? 'bar' : 'stack' );
		$opts   = array(
			'auto'  => 'auto' === $s['apply'],
			'names' => self::param_names(),
		);
		echo '<form class="' . esc_attr( $cls ) . '" method="get" action="' . esc_url( self::action_url( $s ) ) . '" role="search" aria-label="' . esc_attr__( 'Filter products', 'laghavi-addons-pro-for-elementor' ) . '" data-lgaep="' . esc_attr( wp_json_encode( $opts ) ) . '">';
		foreach ( self::kept_params() as $k => $v ) {
			echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
		}
		echo '<div class="lgaep-product-filter__groups">';

		// Price.
		if ( 'yes' === $s['show_price'] ) {
			$b   = LGAEP_Woo_Pro::price_bounds();
			$lo  = null !== $c['min'] ? max( $b['min'], min( $c['min'], $b['max'] ) ) : $b['min'];
			$hi  = null !== $c['max'] ? min( $b['max'], max( $c['max'], $lo ) ) : $b['max'];
			$cur = get_woocommerce_currency_symbol();
			$p   = 'lgaep-pf-' . $wid . '-price';
			$h   = '<div class="lgaep-product-filter__price" data-min="' . esc_attr( (string) $b['min'] ) . '" data-max="' . esc_attr( (string) $b['max'] ) . '">';
			$h  .= '<div class="lgaep-product-filter__range" aria-hidden="true"><span class="lgaep-product-filter__track"></span>';
			$h  .= '<input type="range" class="lgaep-product-filter__slider lgaep-product-filter__slider--min" min="' . esc_attr( (string) $b['min'] ) . '" max="' . esc_attr( (string) $b['max'] ) . '" step="1" value="' . esc_attr( (string) $lo ) . '" tabindex="-1">';
			$h  .= '<input type="range" class="lgaep-product-filter__slider lgaep-product-filter__slider--max" min="' . esc_attr( (string) $b['min'] ) . '" max="' . esc_attr( (string) $b['max'] ) . '" step="1" value="' . esc_attr( (string) $hi ) . '" tabindex="-1"></div>';
			$h  .= '<div class="lgaep-product-filter__inputs">';
			$h  .= '<label for="' . esc_attr( $p ) . '-min"><span>' . esc_html__( 'From', 'laghavi-addons-pro-for-elementor' ) . '</span><span class="lgaep-product-filter__money"><span aria-hidden="true">' . esc_html( html_entity_decode( $cur, ENT_QUOTES ) ) . '</span><input type="number" id="' . esc_attr( $p ) . '-min" name="' . esc_attr( LGAEP_Woo_Pro::P_MIN ) . '" min="' . esc_attr( (string) $b['min'] ) . '" max="' . esc_attr( (string) $b['max'] ) . '" step="1" inputmode="numeric" value="' . esc_attr( (string) $lo ) . '"></span></label>';
			$h  .= '<label for="' . esc_attr( $p ) . '-max"><span>' . esc_html__( 'To', 'laghavi-addons-pro-for-elementor' ) . '</span><span class="lgaep-product-filter__money"><span aria-hidden="true">' . esc_html( html_entity_decode( $cur, ENT_QUOTES ) ) . '</span><input type="number" id="' . esc_attr( $p ) . '-max" name="' . esc_attr( LGAEP_Woo_Pro::P_MAX ) . '" min="' . esc_attr( (string) $b['min'] ) . '" max="' . esc_attr( (string) $b['max'] ) . '" step="1" inputmode="numeric" value="' . esc_attr( (string) $hi ) . '"></span></label>';
			$h  .= '</div></div>';
			$used = null !== $c['min'] || null !== $c['max'];
			self::group( 'price', $s['price_title'], $h, $open, $used );
			++$groups;
			if ( $used ) {
				$chips[] = array(
					/* translators: 1: lowest price, 2: highest price. */
					sprintf( __( 'Price %1$s – %2$s', 'laghavi-addons-pro-for-elementor' ), wp_strip_all_tags( wc_price( $lo, array( 'decimals' => 0 ) ) ), wp_strip_all_tags( wc_price( $hi, array( 'decimals' => 0 ) ) ) ),
					remove_query_arg( array( LGAEP_Woo_Pro::P_MIN, LGAEP_Woo_Pro::P_MAX, 'paged', 'product-page' ) ),
				);
			}
		}

		// Categories.
		if ( 'yes' === $s['show_cat'] ) {
			$args = array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'orderby'    => 'name',
				'number'     => 60,
			);
			if ( 'yes' === $s['cat_top'] ) {
				$args['parent'] = 0;
			}
			$terms = get_terms( $args );
			$terms = is_array( $terms ) ? array_values(
				array_filter(
					$terms,
					function ( $t ) {
						return 'uncategorized' !== $t->slug || $t->count > 0;
					}
				)
			) : array();
			if ( $terms ) {
				self::group( 'cat', $s['cat_title'], $this->choice_list( LGAEP_Woo_Pro::P_CAT, $terms, $c['cat'], 'yes' === $s['cat_count'], 'boxes' ), $open, (bool) $c['cat'] );
				++$groups;
				foreach ( $terms as $t ) {
					if ( in_array( $t->slug, $c['cat'], true ) ) {
						$chips[] = array( $t->name, self::without( LGAEP_Woo_Pro::P_CAT, $t->slug, $c['cat'] ) );
					}
				}
			}
		}

		// Attributes.
		$all  = LGAEP_Woo_Pro::attribute_taxonomies();
		$pick = is_array( $s['attributes'] ) && $s['attributes'] ? array_intersect_key( $all, array_flip( $s['attributes'] ) ) : $all;
		foreach ( $pick as $tax => $label ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $tax,
					'hide_empty' => true,
					'number'     => 60,
				)
			);
			if ( ! is_array( $terms ) || ! $terms ) {
				continue;
			}
			$param  = LGAEP_Woo_Pro::P_ATTR . substr( $tax, 3 );
			$chosen = isset( $c['attr'][ $tax ] ) ? $c['attr'][ $tax ] : array();
			self::group( 'attr', $label, $this->choice_list( $param, $terms, $chosen, false, 'boxes' === $s['attr_style'] ? 'boxes' : 'pills' ), $open, (bool) $chosen );
			++$groups;
			foreach ( $terms as $t ) {
				if ( in_array( $t->slug, $chosen, true ) ) {
					$chips[] = array( $label . ': ' . $t->name, self::without( $param, $t->slug, $chosen ) );
				}
			}
		}

		// Rating.
		if ( 'yes' === $s['show_rating'] ) {
			$h = '<ul class="lgaep-product-filter__options lgaep-product-filter__options--rating">';
			for ( $r = 4; $r >= 1; $r-- ) {
				$id = 'lgaep-pf-' . $wid . '-rating-' . $r;
				/* translators: %d: number of stars. */
				$txt = sprintf( _n( '%d star or more', '%d stars or more', $r, 'laghavi-addons-pro-for-elementor' ), $r );
				$h  .= '<li class="lgaep-product-filter__option"><input type="radio" id="' . esc_attr( $id ) . '" name="' . esc_attr( LGAEP_Woo_Pro::P_RATING ) . '" value="' . esc_attr( (string) $r ) . '"' . checked( $c['rating'], $r, false ) . '>';
				$h  .= '<label for="' . esc_attr( $id ) . '"><span class="lgaep-product-filter__mark lgaep-product-filter__mark--radio" aria-hidden="true"></span><span class="lgaep-product-filter__stars" aria-hidden="true">' . str_repeat( '★', $r ) . '<span>' . str_repeat( '★', 5 - $r ) . '</span></span><span class="lgae-sr-only">' . esc_html( $txt ) . '</span><span class="lgaep-product-filter__up" aria-hidden="true">' . esc_html__( '& up', 'laghavi-addons-pro-for-elementor' ) . '</span></label></li>';
			}
			$h .= '</ul>';
			self::group( 'rating', $s['rating_title'], $h, $open, (bool) $c['rating'] );
			++$groups;
			if ( $c['rating'] ) {
				/* translators: %d: number of stars. */
				$chips[] = array( sprintf( _n( '%d star or more', '%d stars or more', $c['rating'], 'laghavi-addons-pro-for-elementor' ), $c['rating'] ), self::without( LGAEP_Woo_Pro::P_RATING ) );
			}
		}

		// Availability.
		if ( 'yes' === $s['show_stock'] || 'yes' === $s['show_sale'] ) {
			$h = '<ul class="lgaep-product-filter__options lgaep-product-filter__options--boxes">';
			foreach ( array(
				'stock' => array( 'show_stock', LGAEP_Woo_Pro::P_STOCK, __( 'In stock', 'laghavi-addons-pro-for-elementor' ) ),
				'sale'  => array( 'show_sale', LGAEP_Woo_Pro::P_SALE, __( 'On sale', 'laghavi-addons-pro-for-elementor' ) ),
			) as $k => $row ) {
				if ( 'yes' !== $s[ $row[0] ] ) {
					continue;
				}
				$id = 'lgaep-pf-' . $wid . '-' . $k;
				$h .= '<li class="lgaep-product-filter__option"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $row[1] ) . '" value="1"' . checked( $c[ $k ], true, false ) . '>';
				$h .= '<label for="' . esc_attr( $id ) . '"><span class="lgaep-product-filter__mark" aria-hidden="true"></span><span class="lgaep-product-filter__name">' . esc_html( $row[2] ) . '</span></label></li>';
				if ( $c[ $k ] ) {
					$chips[] = array( $row[2], self::without( $row[1] ) );
				}
			}
			$h .= '</ul>';
			self::group( 'avail', $s['avail_title'], $h, $open, $c['stock'] || $c['sale'] );
			++$groups;
		}
		echo '</div>';

		if ( ! $groups ) {
			self::editor_note( __( 'Turn on at least one filter group.', 'laghavi-addons-pro-for-elementor' ) );
		}
		echo '<div class="lgaep-product-filter__actions">';
		if ( 'button' === $s['apply'] ) {
			echo '<button type="submit" class="lgaep-product-filter__submit">' . esc_html( $s['button_text'] ) . '</button>';
		} else {
			echo '<noscript><button type="submit" class="lgaep-product-filter__submit">' . esc_html__( 'Filter', 'laghavi-addons-pro-for-elementor' ) . '</button></noscript>';
		}
		echo '</div>';

		if ( 'yes' === $s['show_active'] && $chips ) {
			$reset = remove_query_arg( array_merge( self::param_names(), array( 'paged', 'product-page' ) ) );
			$reset = preg_replace( '#/page/\d+/?(?=\?|$)#', '/', $reset );
			echo '<div class="lgaep-product-filter__active"><span class="lgaep-product-filter__active-title">' . esc_html__( 'Chosen:', 'laghavi-addons-pro-for-elementor' ) . '</span><ul class="lgaep-product-filter__chips">';
			foreach ( $chips as $chip ) {
				/* translators: %s: filter name. */
				echo '<li><a class="lgaep-product-filter__chip" href="' . esc_url( $chip[1] ) . '" aria-label="' . esc_attr( sprintf( __( 'Remove filter: %s', 'laghavi-addons-pro-for-elementor' ), $chip[0] ) ) . '">' . esc_html( $chip[0] ) . '<svg viewBox="0 0 24 24" width="12" height="12" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></a></li>';
			}
			echo '</ul><a class="lgaep-product-filter__reset" href="' . esc_url( $reset ) . '">' . esc_html__( 'Clear all', 'laghavi-addons-pro-for-elementor' ) . '</a></div>';
		}
		echo '</form>';
	}
}
