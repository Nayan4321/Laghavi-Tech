<?php
/**
 * Post Info: a list of facts about the current post – author (with photo), date, time, categories, tags,
 * comments, reading time and your own text – each with an icon.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;

/**
 * Post Info widget.
 */
class LGAE_Widget_Post_Info extends LGAE_Widget {

	const LGAE_KEY = 'post-info';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-post-info';
	}

	/**
	 * Item types.
	 *
	 * @return array key => label
	 */
	private static function types() {
		return array(
			'author'   => __( 'Author', 'laghavi-addons-for-elementor' ),
			'date'     => __( 'Date', 'laghavi-addons-for-elementor' ),
			'modified' => __( 'Last updated', 'laghavi-addons-for-elementor' ),
			'time'     => __( 'Time', 'laghavi-addons-for-elementor' ),
			'terms'    => __( 'Categories', 'laghavi-addons-for-elementor' ),
			'tags'     => __( 'Tags', 'laghavi-addons-for-elementor' ),
			'comments' => __( 'Comments', 'laghavi-addons-for-elementor' ),
			'reading'  => __( 'Reading time', 'laghavi-addons-for-elementor' ),
			'custom'   => __( 'Custom text', 'laghavi-addons-for-elementor' ),
		);
	}

	/**
	 * Built-in icons.
	 *
	 * @param string $type Item type.
	 * @return string
	 */
	private static function svg( $type ) {
		$p = array(
			'author'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
			'date'     => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
			'modified' => '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>',
			'time'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'terms'    => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/>',
			'tags'     => '<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9Z"/><circle cx="8" cy="8" r="1.5"/>',
			'comments' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"/>',
			'reading'  => '<path d="M2 5h7a3 3 0 0 1 3 3v12a2 2 0 0 0-2-2H2ZM22 5h-7a3 3 0 0 0-3 3v12a2 2 0 0 1 2-2h8Z"/>',
			'custom'   => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/>',
		);
		$d = isset( $p[ $type ] ) ? $p[ $type ] : $p['custom'];
		return '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d . '</svg>';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_items', array( 'label' => __( 'Post info', 'laghavi-addons-for-elementor' ) ) );

		$r = new Repeater();
		$r->add_control(
			'type',
			array(
				'label'   => __( 'Show', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'date',
				'options' => self::types(),
			)
		);
		$r->add_control(
			'before',
			array(
				'label'   => __( 'Text before', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);
		$r->add_control(
			'avatar',
			array(
				'label'        => __( 'Show the author photo', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'condition'    => array( 'type' => 'author' ),
			)
		);
		$r->add_control(
			'date_format',
			array(
				'label'     => __( 'Format', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'default',
				'options'   => array(
					'default' => __( 'Site default', 'laghavi-addons-for-elementor' ),
					'F j, Y'  => wp_date( 'F j, Y' ),
					'j F Y'   => wp_date( 'j F Y' ),
					'Y-m-d'   => wp_date( 'Y-m-d' ),
					'd/m/Y'   => wp_date( 'd/m/Y' ),
					'ago'     => __( 'Time ago (e.g. 3 days ago)', 'laghavi-addons-for-elementor' ),
					'custom'  => __( 'Custom', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'type' => array( 'date', 'modified' ) ),
			)
		);
		$r->add_control(
			'time_format',
			array(
				'label'     => __( 'Format', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'default',
				'options'   => array(
					'default' => __( 'Site default', 'laghavi-addons-for-elementor' ),
					'g:i a'   => wp_date( 'g:i a' ),
					'H:i'     => wp_date( 'H:i' ),
					'custom'  => __( 'Custom', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'type' => 'time' ),
			)
		);
		$r->add_control(
			'custom_format',
			array(
				'label'       => __( 'Custom format', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'F j, Y',
				'description' => __( 'Uses PHP date letters, as in Settings › General.', 'laghavi-addons-for-elementor' ),
				'conditions'  => array(
					'relation' => 'or',
					'terms'    => array(
						array(
							'name'  => 'date_format',
							'value' => 'custom',
						),
						array(
							'name'  => 'time_format',
							'value' => 'custom',
						),
					),
				),
			)
		);
		$r->add_control(
			'taxonomy',
			array(
				'label'     => __( 'Taxonomy', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'category',
				'options'   => $this->taxonomies(),
				'condition' => array( 'type' => 'terms' ),
			)
		);
		$r->add_control(
			'words_per_minute',
			array(
				'label'     => __( 'Words read per minute', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 50,
				'max'       => 600,
				'default'   => 200,
				'condition' => array( 'type' => 'reading' ),
			)
		);
		$r->add_control(
			'custom_text',
			array(
				'label'       => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Custom text', 'laghavi-addons-for-elementor' ),
				'dynamic'     => array( 'active' => true ),
				'label_block' => true,
				'condition'   => array( 'type' => 'custom' ),
			)
		);
		$r->add_control(
			'custom_link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'condition'   => array( 'type' => 'custom' ),
			)
		);
		$r->add_control(
			'linked',
			array(
				'label'        => __( 'Link to the archive', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'type' => array( 'author', 'date', 'terms', 'tags', 'comments' ) ),
			)
		);
		$r->add_control(
			'icon',
			array(
				'label'       => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Leave empty for the built-in icon.', 'laghavi-addons-for-elementor' ),
			)
		);
		$r->add_control(
			'no_icon',
			array(
				'label'        => __( 'Hide the icon', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array(
					array(
						'type'   => 'author',
						'avatar' => 'yes',
					),
					array( 'type' => 'date' ),
					array( 'type' => 'terms' ),
					array( 'type' => 'comments' ),
					array( 'type' => 'reading' ),
				),
				'title_field' => '{{{ type }}}',
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'     => __( 'Layout', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'inline',
				'options'   => array(
					'inline' => __( 'In a row', 'laghavi-addons-for-elementor' ),
					'list'   => __( 'One under another', 'laghavi-addons-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'divider',
			array(
				'label'     => __( 'Divider between items', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'dot',
				'options'   => array(
					'none' => __( 'None', 'laghavi-addons-for-elementor' ),
					'dot'  => __( 'Dot', 'laghavi-addons-for-elementor' ),
					'line' => __( 'Line', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'layout' => 'inline' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-post-info' => '--lgae-pi-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Items', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space between items', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-post-info' => '--lgae-pi-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typo',
				'selector' => '{{WRAPPER}} .lgae-post-info',
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-post-info' => '--lgae-pi-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Link colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-post-info' => '--lgae-pi-link: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'link_hover',
			array(
				'label'     => __( 'Link colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-post-info' => '--lgae-pi-hover: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'divider_color',
			array(
				'label'     => __( 'Divider colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-post-info' => '--lgae-pi-divider: {{VALUE}};' ),
				'condition' => array(
					'layout'   => 'inline',
					'divider!' => 'none',
				),
			)
		);
		$this->add_control(
			'icon_heading',
			array(
				'label'     => __( 'Icons', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-post-info' => '--lgae-pi-icon: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'icon_size',
			array(
				'label'      => __( 'Icon size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 40,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-post-info' => '--lgae-pi-icon-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'avatar_size',
			array(
				'label'      => __( 'Author photo size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 16,
						'max' => 80,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-post-info' => '--lgae-pi-avatar: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Taxonomies used by posts.
	 *
	 * @return array
	 */
	private function taxonomies() {
		$out = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $t ) {
			if ( 'post_format' === $t->name ) {
				continue;
			}
			$out[ $t->name ] = $t->labels->singular_name;
		}
		return $out ? $out : array( 'category' => __( 'Category', 'laghavi-addons-for-elementor' ) );
	}

	/**
	 * Format a date.
	 *
	 * @param array   $it   Item.
	 * @param WP_Post $post Post.
	 * @param string  $kind date|modified|time.
	 * @return string
	 */
	private static function when( $it, $post, $kind ) {
		$ts = 'modified' === $kind ? get_post_modified_time( 'U', true, $post ) : get_post_time( 'U', true, $post );
		if ( 'time' === $kind ) {
			$f = isset( $it['time_format'] ) ? $it['time_format'] : 'default';
			$f = 'default' === $f ? get_option( 'time_format' ) : ( 'custom' === $f ? $it['custom_format'] : $f );
			return wp_date( (string) $f, (int) $ts );
		}
		$f = isset( $it['date_format'] ) ? $it['date_format'] : 'default';
		if ( 'ago' === $f ) {
			/* translators: %s: time span such as "3 days". */
			return sprintf( __( '%s ago', 'laghavi-addons-for-elementor' ), human_time_diff( (int) $ts, time() ) );
		}
		$f = 'default' === $f ? get_option( 'date_format' ) : ( 'custom' === $f ? $it['custom_format'] : $f );
		return wp_date( (string) $f, (int) $ts );
	}

	/**
	 * One item's inner HTML (without icon), or '' when there is nothing to show.
	 *
	 * @param array   $it   Item.
	 * @param WP_Post $post Post.
	 * @param int     $i    Index.
	 * @return string
	 */
	private function value( $it, $post, $i ) {
		$link = 'yes' === $it['linked'];
		switch ( $it['type'] ) {
			case 'author':
				$uid  = (int) $post->post_author;
				$name = get_the_author_meta( 'display_name', $uid );
				if ( '' === (string) $name ) {
					return '';
				}
				$html = esc_html( $name );
				if ( $link ) {
					$html = '<a href="' . esc_url( get_author_posts_url( $uid ) ) . '">' . $html . '</a>';
				}
				if ( 'yes' === $it['avatar'] ) {
					$html = get_avatar(
						$uid,
						48,
						'',
						'',
						array(
							'class'   => 'lgae-post-info__avatar',
							'loading' => 'lazy',
						)
					) . $html;
				}
				return $html;
			case 'date':
			case 'modified':
				$text = esc_html( self::when( $it, $post, $it['type'] ) );
				$iso  = 'modified' === $it['type'] ? get_post_modified_time( 'c', false, $post ) : get_post_time( 'c', false, $post );
				$html = '<time datetime="' . esc_attr( $iso ) . '">' . $text . '</time>';
				if ( $link && 'date' === $it['type'] ) {
					$html = '<a href="' . esc_url( get_day_link( get_post_time( 'Y', false, $post ), get_post_time( 'm', false, $post ), get_post_time( 'j', false, $post ) ) ) . '">' . $html . '</a>';
				}
				return $html;
			case 'time':
				return '<time datetime="' . esc_attr( get_post_time( 'c', false, $post ) ) . '">' . esc_html( self::when( $it, $post, 'time' ) ) . '</time>';
			case 'terms':
			case 'tags':
				$tax = 'tags' === $it['type'] ? ( 'product' === $post->post_type ? 'product_tag' : 'post_tag' ) : ( isset( $it['taxonomy'] ) ? sanitize_key( $it['taxonomy'] ) : 'category' );
				if ( 'terms' === $it['type'] && 'category' === $tax && 'product' === $post->post_type ) {
					$tax = 'product_cat';
				}
				$terms = get_the_terms( $post, $tax );
				if ( ! $terms || is_wp_error( $terms ) ) {
					return '';
				}
				$parts = array();
				foreach ( $terms as $t ) {
					$url     = get_term_link( $t );
					$parts[] = $link && is_string( $url ) ? '<a href="' . esc_url( $url ) . '">' . esc_html( $t->name ) . '</a>' : esc_html( $t->name );
				}
				return implode( '<span class="lgae-post-info__comma">, </span>', $parts );
			case 'comments':
				if ( ! post_type_supports( $post->post_type, 'comments' ) ) {
					return '';
				}
				$n = (int) get_comments_number( $post );
				if ( 0 === $n && ! comments_open( $post ) ) {
					return '';
				}
				/* translators: %s: number of comments. */
				$text = 0 === $n ? __( 'No comments', 'laghavi-addons-for-elementor' ) : sprintf( _n( '%s comment', '%s comments', $n, 'laghavi-addons-for-elementor' ), number_format_i18n( $n ) );
				return $link ? '<a href="' . esc_url( get_comments_link( $post ) ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
			case 'reading':
				$words = str_word_count( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ) );
				$wpm   = max( 50, (int) $it['words_per_minute'] );
				$mins  = max( 1, (int) ceil( $words / $wpm ) );
				/* translators: %s: minutes. */
				return esc_html( sprintf( _n( '%s min read', '%s min read', $mins, 'laghavi-addons-for-elementor' ), number_format_i18n( $mins ) ) );
			case 'custom':
				$text = esc_html( $it['custom_text'] );
				if ( '' === $text ) {
					return '';
				}
				if ( ! empty( $it['custom_link']['url'] ) ) {
					$key = 'custom_link_' . $i;
					$this->add_link_attributes( $key, $it['custom_link'] );
					return '<a ' . $this->get_render_attribute_string( $key ) . '>' . $text . '</a>';
				}
				return $text;
		}
		return '';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$post  = get_post();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array();
		if ( ! $post || ! $items ) {
			return;
		}
		$layout = 'list' === $s['layout'] ? 'list' : 'inline';
		$div    = in_array( $s['divider'], array( 'none', 'dot', 'line' ), true ) ? $s['divider'] : 'dot';
		$out    = '';
		foreach ( $items as $i => $it ) {
			$it    = wp_parse_args(
				$it,
				array(
					'type'   => 'date',
					'before' => '',
					'avatar' => '',
					'linked' => '',
				)
			);
			$value = $this->value( $it, $post, $i );
			if ( '' === $value ) {
				continue;
			}
			$icon = '';
			if ( 'yes' !== ( isset( $it['no_icon'] ) ? $it['no_icon'] : '' ) && ! ( 'author' === $it['type'] && 'yes' === $it['avatar'] ) ) {
				if ( ! empty( $it['icon']['value'] ) ) {
					ob_start();
					Icons_Manager::render_icon( $it['icon'], array( 'aria-hidden' => 'true' ) );
					$icon = '<span class="lgae-post-info__icon">' . ob_get_clean() . '</span>';
				} else {
					$icon = '<span class="lgae-post-info__icon">' . self::svg( $it['type'] ) . '</span>';
				}
			}
			$before = '' !== (string) $it['before'] ? '<span class="lgae-post-info__before">' . esc_html( $it['before'] ) . ' </span>' : '';
			$out   .= '<li class="lgae-post-info__item lgae-post-info__item--' . esc_attr( $it['type'] ) . ' elementor-repeater-item-' . esc_attr( isset( $it['_id'] ) ? $it['_id'] : '' ) . '">' . $icon . '<span class="lgae-post-info__text">' . $before . $value . '</span></li>';
		}
		if ( '' === $out ) {
			return;
		}
		echo '<ul class="lgae-post-info lgae-post-info--' . esc_attr( $layout ) . ' lgae-post-info--divider-' . esc_attr( $div ) . '">' . $out . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
	}
}
