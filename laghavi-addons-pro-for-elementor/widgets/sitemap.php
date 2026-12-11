<?php
/**
 * Sitemap: lists of the site's pages, posts, any post type and any taxonomy, in columns.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/theme-builder/class-lgaep-theme-widget.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

/**
 * Sitemap widget.
 */
class LGAEP_Widget_Sitemap extends LGAEP_Theme_Widget {

	const LGAE_KEY = 'sitemap';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-sitemap';
	}

	/**
	 * What a list can show.
	 *
	 * @return array value => label
	 */
	private static function sources() {
		$out = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) {
			if ( in_array( $pt->name, array( 'attachment', 'elementor_library', 'lgae_layout', 'lgaep_theme', 'e-landing-page' ), true ) ) {
				continue;
			}
			$out[ 'pt:' . $pt->name ] = $pt->labels->name;
		}
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $tax ) {
			if ( in_array( $tax->name, array( 'post_format', 'product_visibility', 'product_shipping_class' ), true ) ) {
				continue;
			}
			$out[ 'tax:' . $tax->name ] = $tax->labels->name;
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_lists', array( 'label' => __( 'Lists', 'laghavi-addons-pro-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'source',
			array(
				'label'   => __( 'Show', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'pt:page',
				'options' => self::sources(),
			)
		);
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Heading', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Leave empty to use the name of the list.', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
			)
		);
		$r->add_control(
			'orderby',
			array(
				'label'   => __( 'Order by', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'title',
				'options' => array(
					'title' => __( 'Name', 'laghavi-addons-pro-for-elementor' ),
					'date'  => __( 'Newest first', 'laghavi-addons-pro-for-elementor' ),
					'menu'  => __( 'Menu order', 'laghavi-addons-pro-for-elementor' ),
					'count' => __( 'Most used (taxonomies)', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$r->add_control(
			'limit',
			array(
				'label'       => __( 'How many', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( '0 shows all.', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 500,
				'default'     => 0,
			)
		);
		$r->add_control(
			'nested',
			array(
				'label'        => __( 'Show children under their parent', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$r->add_control(
			'counts',
			array(
				'label'        => __( 'Number of posts (taxonomies)', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$r->add_control(
			'exclude_ids',
			array(
				'label'       => __( 'Leave out (IDs, separated by commas)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => '12, 48',
			)
		);
		$this->add_control(
			'lists',
			array(
				'label'       => __( 'Lists', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array(
					array( 'source' => 'pt:page' ),
					array(
						'source'  => 'pt:post',
						'orderby' => 'date',
						'limit'   => 10,
						'title'   => __( 'Latest posts', 'laghavi-addons-pro-for-elementor' ),
					),
					array(
						'source' => 'tax:category',
						'counts' => 'yes',
					),
				),
				'title_field' => '{{{ title || source }}}',
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'laghavi-addons-pro-for-elementor' ),
				'type'           => Controls_Manager::SELECT,
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'devices'        => array( 'desktop', 'tablet', 'mobile' ),
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'selectors'      => array( '{{WRAPPER}} .lgaep-sitemap' => '--lgaep-sm-cols: {{VALUE}};' ),
				'separator'      => 'before',
			)
		);
		$this->add_control(
			'heading_tag',
			array(
				'label'   => __( 'Heading HTML tag', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => self::tags(),
			)
		);
		$this->add_control(
			'marker',
			array(
				'label'   => __( 'Bullets', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'arrow',
				'options' => array(
					'arrow' => __( 'Small arrow', 'laghavi-addons-pro-for-elementor' ),
					'dot'   => __( 'Dot', 'laghavi-addons-pro-for-elementor' ),
					'none'  => __( 'None', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Lists', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space between lists', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 100 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-sitemap' => '--lgaep-sm-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typo',
				'label'    => __( 'Heading typography', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-sitemap__heading',
			)
		);
		$this->add_control(
			'heading_color',
			array(
				'label'     => __( 'Heading colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-sitemap' => '--lgaep-sm-heading: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'link_typo',
				'label'    => __( 'Link typography', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-sitemap__list a',
			)
		);
		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Link colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-sitemap' => '--lgaep-sm-link: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'link_hover',
			array(
				'label'     => __( 'Link colour on hover', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-sitemap' => '--lgaep-sm-hover: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'marker_color',
			array(
				'label'     => __( 'Bullet colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-sitemap' => '--lgaep-sm-marker: {{VALUE}};' ),
				'condition' => array( 'marker!' => 'none' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * One list's items.
	 *
	 * @param array $it List settings.
	 * @return array label, html.
	 */
	private static function build( $it ) {
		$source  = isset( $it['source'] ) ? (string) $it['source'] : 'pt:page';
		$limit   = max( 0, min( 500, (int) ( isset( $it['limit'] ) ? $it['limit'] : 0 ) ) );
		$nested  = isset( $it['nested'] ) && 'yes' === $it['nested'];
		$orderby = isset( $it['orderby'] ) ? (string) $it['orderby'] : 'title';
		$exclude = array_filter( array_map( 'absint', preg_split( '/[\s,]+/', isset( $it['exclude_ids'] ) ? (string) $it['exclude_ids'] : '' ) ) );
		if ( 0 === strpos( $source, 'tax:' ) ) {
			$tax = substr( $source, 4 );
			$obj = get_taxonomy( $tax );
			if ( ! $obj || ! $obj->public ) {
				return array( '', '' );
			}
			$html = wp_list_categories(
				array(
					'taxonomy'         => $tax,
					'title_li'         => '',
					'echo'             => 0,
					'show_count'       => isset( $it['counts'] ) && 'yes' === $it['counts'],
					'hierarchical'     => $nested,
					'orderby'          => 'count' === $orderby ? 'count' : ( 'date' === $orderby ? 'term_id' : 'name' ),
					'order'            => in_array( $orderby, array( 'count', 'date' ), true ) ? 'DESC' : 'ASC',
					'number'           => $limit ? $limit : null,
					'exclude'          => $exclude,
					'hide_empty'       => true,
					'show_option_none' => '',
				)
			);
			return array( $obj->labels->name, (string) $html );
		}
		$pt  = 0 === strpos( $source, 'pt:' ) ? substr( $source, 3 ) : 'page';
		$obj = get_post_type_object( $pt );
		if ( ! $obj || ! $obj->public ) {
			return array( '', '' );
		}
		$sort = array(
			'title' => 'post_title',
			'date'  => 'post_date',
			'menu'  => 'menu_order',
		);
		if ( $obj->hierarchical && $nested ) {
			$html = wp_list_pages(
				array(
					'post_type'   => $pt,
					'title_li'    => '',
					'echo'        => 0,
					'sort_column' => isset( $sort[ $orderby ] ) ? $sort[ $orderby ] . ( 'title' === $orderby ? '' : ', post_title' ) : 'post_title',
					'sort_order'  => 'date' === $orderby ? 'DESC' : 'ASC',
					'number'      => $limit ? $limit : '',
					'exclude'     => implode( ',', $exclude ),
				)
			);
			return array( $obj->labels->name, (string) $html );
		}
		$posts = get_posts(
			array(
				'post_type'        => $pt,
				'posts_per_page'   => $limit ? $limit : 300,
				'post_status'      => 'publish',
				'orderby'          => 'menu' === $orderby ? 'menu_order' : ( 'date' === $orderby ? 'date' : 'title' ),
				'order'            => 'date' === $orderby ? 'DESC' : 'ASC',
				'post__not_in'     => $exclude, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Small, user-chosen list.
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
		$html = '';
		foreach ( $posts as $p ) {
			$html .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( '' !== $p->post_title ? $p->post_title : __( '(no title)', 'laghavi-addons-pro-for-elementor' ) ) . '</a></li>';
		}
		return array( $obj->labels->name, $html );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$lists = isset( $s['lists'] ) && is_array( $s['lists'] ) ? $s['lists'] : array();
		$tag   = self::tag( $s['heading_tag'], 'h3' );
		$mark  = in_array( $s['marker'], array( 'arrow', 'dot', 'none' ), true ) ? $s['marker'] : 'arrow';
		$out   = '';
		foreach ( $lists as $it ) {
			list( $label, $html ) = self::build( $it );
			if ( '' === trim( wp_strip_all_tags( $html ) ) ) {
				continue;
			}
			$title = '' !== (string) ( isset( $it['title'] ) ? $it['title'] : '' ) ? (string) $it['title'] : $label;
			$out  .= '<section class="lgaep-sitemap__section elementor-repeater-item-' . esc_attr( isset( $it['_id'] ) ? $it['_id'] : '' ) . '">';
			if ( '' !== $title ) {
				$out .= '<' . $tag . ' class="lgaep-sitemap__heading">' . esc_html( $title ) . '</' . $tag . '>';
			}
			$out .= '<ul class="lgaep-sitemap__list">' . wp_kses_post( $html ) . '</ul></section>';
		}
		if ( '' === $out ) {
			return;
		}
		echo '<nav class="lgaep-sitemap lgaep-sitemap--' . esc_attr( $mark ) . '" aria-label="' . esc_attr__( 'Sitemap', 'laghavi-addons-pro-for-elementor' ) . '">' . $out . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
	}
}
