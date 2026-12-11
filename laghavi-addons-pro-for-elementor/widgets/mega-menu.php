<?php
/**
 * Mega Menu: a horizontal menu whose items can open a full-width, container-width or fixed-width panel holding
 * a saved Elementor template or columns of links. Hover or click, full keyboard support, and an accordion on phones.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/creative-b-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;

/**
 * Mega Menu widget.
 */
class LGAEP_Widget_Mega_Menu extends LGAE_Widget {

	use LGAEP_Creative_B_Helpers;

	const LGAE_KEY = 'mega-menu';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-mega-menu';
	}

	/**
	 * Sample items.
	 *
	 * @return array
	 */
	private static function sample() {
		$products = "# Build\nPage builder | #\nTheme parts | #\nPopups | #\n# Grow\nForms | #\nNewsletters | #\nReports | #\n# Learn\nGuides | #\nVideos | #\nCommunity | #";
		return array(
			array(
				'label' => __( 'Home', 'laghavi-addons-pro-for-elementor' ),
				'link'  => array( 'url' => '#' ),
				'drop'  => 'none',
			),
			array(
				'label' => __( 'Products', 'laghavi-addons-pro-for-elementor' ),
				'link'  => array( 'url' => '' ),
				'drop'  => 'links',
				'links' => $products,
				'width' => 'full',
			),
			array(
				'label' => __( 'Company', 'laghavi-addons-pro-for-elementor' ),
				'link'  => array( 'url' => '#' ),
				'drop'  => 'links',
				'links' => "About us | #\nCareers | #\nPress | #",
				'width' => 'custom',
			),
			array(
				'label' => __( 'Pricing', 'laghavi-addons-pro-for-elementor' ),
				'link'  => array( 'url' => '#' ),
				'drop'  => 'none',
				'badge' => __( 'New', 'laghavi-addons-pro-for-elementor' ),
			),
			array(
				'label' => __( 'Contact', 'laghavi-addons-pro-for-elementor' ),
				'link'  => array( 'url' => '#' ),
				'drop'  => 'none',
			),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_items', array( 'label' => __( 'Menu items', 'laghavi-addons-pro-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'label',
			array(
				'label'   => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Menu item', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$r->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Leave empty to make the item only open its panel.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$r->add_control(
			'icon',
			array(
				'label'       => __( 'Icon', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);
		$r->add_control(
			'badge',
			array(
				'label' => __( 'Badge', 'laghavi-addons-pro-for-elementor' ),
				'type'  => Controls_Manager::TEXT,
			)
		);
		$r->add_control(
			'drop',
			array(
				'label'     => __( 'Dropdown', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'none',
				'separator' => 'before',
				'options'   => array(
					'none'     => __( 'None', 'laghavi-addons-pro-for-elementor' ),
					'template' => __( 'Saved template', 'laghavi-addons-pro-for-elementor' ),
					'links'    => __( 'Columns of links', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$r->add_control(
			'template',
			array(
				'label'     => __( 'Template', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => self::lgaep_templates(),
				'default'   => '',
				'condition' => array( 'drop' => 'template' ),
			)
		);
		$r->add_control(
			'links',
			array(
				'label'       => __( 'Links', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 8,
				'description' => __( 'One link per line: Text | https://address. A line starting with # is a column heading and starts a new column.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'drop' => 'links' ),
			)
		);
		$r->add_control(
			'width',
			array(
				'label'     => __( 'Panel width', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'container',
				'options'   => array(
					'full'      => __( 'Full screen width', 'laghavi-addons-pro-for-elementor' ),
					'container' => __( 'Same as the menu', 'laghavi-addons-pro-for-elementor' ),
					'custom'    => __( 'Fixed width', 'laghavi-addons-pro-for-elementor' ),
				),
				'condition' => array( 'drop!' => 'none' ),
			)
		);
		$r->add_control(
			'custom_width',
			array(
				'label'     => __( 'Fixed width (px)', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 160,
				'max'       => 1600,
				'default'   => 260,
				'condition' => array(
					'drop!' => 'none',
					'width' => 'custom',
				),
			)
		);
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => self::sample(),
				'title_field' => '{{{ label }}}',
			)
		);
		$this->add_control(
			'menu_label',
			array(
				'label'       => __( 'Menu name (for screen readers)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Main menu', 'laghavi-addons-pro-for-elementor' ),
				'separator'   => 'before',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_behaviour', array( 'label' => __( 'Layout and behaviour', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'trigger',
			array(
				'label'   => __( 'Open panels on', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'hover',
				'options' => array(
					'hover' => __( 'Hover', 'laghavi-addons-pro-for-elementor' ),
					'click' => __( 'Click', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Items position', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => array(
					'flex-start'    => array(
						'title' => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'        => array(
						'title' => __( 'Centre', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					),
					'flex-end'      => array(
						'title' => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
					'space-between' => array(
						'title' => __( 'Spread', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-h-align-stretch',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgaep-mega-menu' => '--lgaep-mm-justify: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'breakpoint',
			array(
				'label'   => __( 'Phone menu (button and accordion) from', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'tablet',
				'options' => array(
					'tablet' => __( 'Tablets and phones (below 1025 px)', 'laghavi-addons-pro-for-elementor' ),
					'mobile' => __( 'Phones only (below 768 px)', 'laghavi-addons-pro-for-elementor' ),
					'none'   => __( 'Never', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'toggle_text',
			array(
				'label'   => __( 'Menu button text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Menu', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		/* Style */
		$this->lgaep_style_section( 'section_items_style', __( 'Menu items', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_type( 'item_type', __( 'Font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu__link, {{WRAPPER}} .lgaep-mega-menu button.lgaep-mega-menu__link:not(#lgaep)' );
		$this->lgaep_color( 'item_color', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu', '--lgaep-mm-color' );
		$this->lgaep_color( 'item_hover', __( 'Hover and open colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu', '--lgaep-mm-hover', '#E2156B' );
		$this->lgaep_color( 'bar_bg', __( 'Menu background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu', '--lgaep-mm-bar' );
		$this->lgaep_px( 'item_gap', __( 'Space between items', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu', '--lgaep-mm-gap', 4, 60 );
		$this->lgaep_px( 'item_pad', __( 'Item side space', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu', '--lgaep-mm-pad-x', 16, 40 );
		$this->lgaep_px( 'item_height', __( 'Item height', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu', '--lgaep-mm-h', 56, 120 );
		$this->lgaep_color( 'badge_bg', __( 'Badge colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu', '--lgaep-mm-badge', '#E2156B' );
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_drop_style', __( 'Panels', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'drop_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu', '--lgaep-mm-drop-bg', '#FFFFFF' );
		$this->lgaep_color( 'drop_color', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu', '--lgaep-mm-drop-color', '#1B1449' );
		$this->lgaep_px( 'drop_pad', __( 'Inner space', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu', '--lgaep-mm-drop-pad', 28, 80 );
		$this->lgaep_px( 'drop_radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu', '--lgaep-mm-drop-radius', 14, 40 );
		$this->lgaep_px( 'drop_inner', __( 'Content width inside a full-width panel', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu', '--lgaep-mm-inner', 1140, 1800 );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'drop_shadow',
				'selector' => '{{WRAPPER}} .lgaep-mega-menu__drop',
			)
		);
		$this->lgaep_type( 'heading_type', __( 'Column heading font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu__col-title' );
		$this->lgaep_type( 'sublink_type', __( 'Link font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu__sublink' );
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_toggle_style', __( 'Phone menu', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'toggle_color', __( 'Menu button colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu', '--lgaep-mm-toggle' );
		$this->lgaep_color( 'panel_bg', __( 'Phone menu background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mega-menu', '--lgaep-mm-panel-bg', '#FFFFFF' );
		$this->end_controls_section();
	}

	/**
	 * Columns of links from the textarea.
	 *
	 * @param string $text Lines.
	 * @return string
	 */
	private static function links_html( $text ) {
		$cols = array();
		$cur  = null;
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			if ( 0 === strpos( $line, '#' ) && false === strpos( $line, '|' ) ) {
				$cols[] = array(
					'title' => trim( substr( $line, 1 ) ),
					'links' => array(),
				);
				$cur    = count( $cols ) - 1;
				continue;
			}
			if ( null === $cur ) {
				$cols[] = array(
					'title' => '',
					'links' => array(),
				);
				$cur    = count( $cols ) - 1;
			}
			$parts                    = array_map( 'trim', explode( '|', $line, 2 ) );
			$cols[ $cur ]['links'][] = array( $parts[0], isset( $parts[1] ) && '' !== $parts[1] ? $parts[1] : '#' );
		}
		if ( ! $cols ) {
			return '';
		}
		$html = '<div class="lgaep-mega-menu__cols" style="--lgaep-mm-cols:' . esc_attr( (string) count( $cols ) ) . '">';
		foreach ( $cols as $c ) {
			$html .= '<div class="lgaep-mega-menu__col">';
			if ( '' !== $c['title'] ) {
				$html .= '<p class="lgaep-mega-menu__col-title">' . esc_html( $c['title'] ) . '</p>';
			}
			$html .= '<ul class="lgaep-mega-menu__sublist">';
			foreach ( $c['links'] as $l ) {
				$html .= '<li><a class="lgaep-mega-menu__sublink" href="' . esc_url( $l[1] ) . '">' . esc_html( $l[0] ) . '</a></li>';
			}
			$html .= '</ul></div>';
		}
		return $html . '</div>';
	}

	/**
	 * Chevron SVG.
	 *
	 * @return string
	 */
	private static function chevron() {
		return '<svg class="lgaep-mega-menu__chev" viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? array_values( $s['items'] ) : array();
		if ( ! $items ) {
			return;
		}
		$uid  = 'lgaep-mm-' . $this->get_id();
		$bp   = self::lgaep_pick( $s, 'breakpoint', array( 'tablet', 'mobile', 'none' ), 'tablet' );
		$trig = self::lgaep_pick( $s, 'trigger', array( 'hover', 'click' ), 'hover' );
		$name = '' !== self::lgaep_val( $s, 'menu_label' ) ? self::lgaep_val( $s, 'menu_label' ) : __( 'Main menu', 'laghavi-addons-pro-for-elementor' );
		$data = array(
			'bp'      => array(
				'tablet' => 1024,
				'mobile' => 767,
				'none'   => 0,
			)[ $bp ],
			'trigger' => $trig,
		);
		echo '<nav class="lgaep-mega-menu lgaep-mega-menu--' . esc_attr( $trig ) . ' lgaep-mega-menu--bp-' . esc_attr( $bp ) . '" aria-label="' . esc_attr( $name ) . '" data-lgaep="' . esc_attr( wp_json_encode( $data ) ) . '">';
		if ( 'none' !== $bp ) {
			echo '<button type="button" class="lgaep-mega-menu__toggle" aria-expanded="false" aria-controls="' . esc_attr( $uid . '-panel' ) . '">';
			echo '<span class="lgaep-mega-menu__burger" aria-hidden="true"><span></span><span></span><span></span></span>';
			echo '<span class="lgaep-mega-menu__toggle-text">' . esc_html( '' !== self::lgaep_val( $s, 'toggle_text' ) ? self::lgaep_val( $s, 'toggle_text' ) : __( 'Menu', 'laghavi-addons-pro-for-elementor' ) ) . '</span>';
			echo '</button>';
		}
		echo '<div class="lgaep-mega-menu__panel" id="' . esc_attr( $uid . '-panel' ) . '"><ul class="lgaep-mega-menu__list">';
		foreach ( $items as $i => $it ) {
			$drop    = self::lgaep_pick( $it, 'drop', array( 'none', 'template', 'links' ), 'none' );
			$content = '';
			if ( 'template' === $drop ) {
				$content = self::lgaep_template_html( self::lgaep_val( $it, 'template' ) );
				if ( '' === $content && $this->lgaep_is_editor() ) {
					$content = '<p class="lgaep-muted">' . esc_html__( 'Choose a saved template for this panel.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
				}
			} elseif ( 'links' === $drop ) {
				$content = self::links_html( self::lgaep_val( $it, 'links' ) );
			}
			$has   = '' !== $content;
			$width = self::lgaep_pick( $it, 'width', array( 'full', 'container', 'custom' ), 'container' );
			$did   = $uid . '-drop-' . $i;
			$label = self::lgaep_val( $it, 'label' );
			$icon  = self::lgaep_icon( isset( $it['icon'] ) ? $it['icon'] : array(), 'lgaep-mega-menu__icon' );
			$badge = '' !== self::lgaep_val( $it, 'badge' ) ? '<span class="lgaep-mega-menu__badge">' . esc_html( self::lgaep_val( $it, 'badge' ) ) . '</span>' : '';
			$inner = $icon . '<span class="lgaep-mega-menu__text">' . esc_html( $label ) . '</span>' . $badge;
			$link  = ! empty( $it['link']['url'] );

			echo '<li class="lgaep-mega-menu__item elementor-repeater-item-' . esc_attr( $it['_id'] ) . ( $has ? ' has-drop' : '' ) . '"' . ( $has ? ' data-width="' . esc_attr( $width ) . '" data-w="' . esc_attr( (string) max( 160, min( 1600, (int) self::lgaep_val( $it, 'custom_width' ) ) ) ) . '"' : '' ) . '>';
			if ( $link ) {
				$lk = 'mm_link_' . $i;
				$this->add_link_attributes( $lk, $it['link'] );
				$this->add_render_attribute( $lk, 'class', 'lgaep-mega-menu__link' );
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes; $inner is escaped above.
				echo '<a ' . $this->get_render_attribute_string( $lk ) . '>' . $inner . '</a>';
				if ( $has ) {
					/* translators: %s: menu item text. */
					echo '<button type="button" class="lgaep-mega-menu__sub" aria-expanded="false" aria-controls="' . esc_attr( $did ) . '"><span class="lgae-sr-only">' . esc_html( sprintf( __( '%s submenu', 'laghavi-addons-pro-for-elementor' ), $label ) ) . '</span>' . self::chevron() . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
				}
			} elseif ( $has ) {
				echo '<button type="button" class="lgaep-mega-menu__link lgaep-mega-menu__sub lgaep-mega-menu__sub--label" aria-expanded="false" aria-controls="' . esc_attr( $did ) . '">' . $inner . self::chevron() . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above; static SVG.
			} else {
				echo '<span class="lgaep-mega-menu__link">' . $inner . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			}
			if ( $has ) {
				echo '<div class="lgaep-mega-menu__drop lgaep-mega-menu__drop--' . esc_attr( $width ) . '" id="' . esc_attr( $did ) . '"><div class="lgaep-mega-menu__drop-inner">';
				echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in links_html() or rendered by Elementor.
				echo '</div></div>';
			}
			echo '</li>';
		}
		echo '</ul></div></nav>';
	}
}
