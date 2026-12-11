<?php
/**
 * Breadcrumbs: a trail from the home page to the current page (parents, categories, archives, search, 404 and the
 * WooCommerce shop), marked up as a schema.org BreadcrumbList.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Breadcrumbs widget.
 */
class LGAE_Widget_Breadcrumbs extends LGAE_Widget {

	const LGAE_KEY = 'breadcrumbs';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-breadcrumbs';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_trail', array( 'label' => __( 'Breadcrumbs', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'prefix',
			array(
				'label'       => __( 'Text before the trail', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'You are here:', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'show_home',
			array(
				'label'        => __( 'Show home', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'home_text',
			array(
				'label'     => __( 'Home text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Home', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'show_home' => 'yes' ),
			)
		);
		$this->add_control(
			'home_icon',
			array(
				'label'        => __( 'Show a house icon', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'show_home' => 'yes' ),
			)
		);
		$this->add_control(
			'separator',
			array(
				'label'     => __( 'Separator', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'chevron',
				'options'   => array(
					'chevron' => __( 'Chevron', 'laghavi-addons-for-elementor' ),
					'slash'   => '/',
					'raquo'   => '»',
					'dot'     => '•',
					'dash'    => '–',
					'custom'  => __( 'Custom text', 'laghavi-addons-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'separator_text',
			array(
				'label'     => __( 'Separator text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '|',
				'condition' => array( 'separator' => 'custom' ),
			)
		);
		$this->add_control(
			'show_current',
			array(
				'label'        => __( 'Show the current page', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'max_chars',
			array(
				'label'       => __( 'Shorten long titles to (characters)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 200,
				'default'     => 0,
				'description' => __( '0 shows the full title.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'show_blog',
			array(
				'label'        => __( 'Show the blog page for posts', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'show_on_front',
			array(
				'label'        => __( 'Show on the front page', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'schema',
			array(
				'label'        => __( 'Add schema.org markup', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'Helps search engines show the trail in results. Turn off if an SEO plugin already adds it.', 'laghavi-addons-for-elementor' ),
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
				'selectors' => array( '{{WRAPPER}} .lgae-breadcrumbs' => '--lgae-bc-align: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Breadcrumbs', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typo',
				'selector' => '{{WRAPPER}} .lgae-breadcrumbs',
			)
		);
		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Link colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-breadcrumbs' => '--lgae-bc-link: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'link_hover',
			array(
				'label'     => __( 'Link colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-breadcrumbs' => '--lgae-bc-hover: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'current_color',
			array(
				'label'     => __( 'Current page colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-breadcrumbs' => '--lgae-bc-current: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'sep_color',
			array(
				'label'     => __( 'Separator colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-breadcrumbs' => '--lgae-bc-sep: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'gap',
			array(
				'label'      => __( 'Space around separators', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 30 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-breadcrumbs' => '--lgae-bc-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-breadcrumbs' => 'background-color: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_responsive_control(
			'padding',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-breadcrumbs' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-breadcrumbs' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Category trail for a term (parents first).
	 *
	 * @param WP_Term $term Term.
	 * @return array of array( label, url )
	 */
	private static function term_trail( $term ) {
		$out = array();
		foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $pid ) {
			$p = get_term( $pid, $term->taxonomy );
			if ( $p && ! is_wp_error( $p ) ) {
				$out[] = array( $p->name, self::link( get_term_link( $p ) ) );
			}
		}
		$out[] = array( $term->name, self::link( get_term_link( $term ) ) );
		return $out;
	}

	/**
	 * A link, or '' for an error.
	 *
	 * @param string|WP_Error|false $url URL.
	 * @return string
	 */
	private static function link( $url ) {
		return is_string( $url ) ? $url : '';
	}

	/**
	 * The main taxonomy term of a post (primary category, or the first one).
	 *
	 * @param WP_Post $post Post.
	 * @return WP_Term|null
	 */
	private static function main_term( $post ) {
		$tax = 'post' === $post->post_type ? 'category' : ( 'product' === $post->post_type ? 'product_cat' : '' );
		if ( '' === $tax ) {
			foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $t ) {
				if ( $t->hierarchical && $t->public ) {
					$tax = $t->name;
					break;
				}
			}
		}
		if ( '' === $tax ) {
			return null;
		}
		$terms = get_the_terms( $post, $tax );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return null;
		}
		// Prefer the deepest term so the trail is as full as possible.
		usort(
			$terms,
			function ( $a, $b ) {
				return count( get_ancestors( $b->term_id, $b->taxonomy, 'taxonomy' ) ) - count( get_ancestors( $a->term_id, $a->taxonomy, 'taxonomy' ) );
			}
		);
		return $terms[0];
	}

	/**
	 * Shop page link (WooCommerce).
	 *
	 * @return array|null label, url
	 */
	private static function shop() {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			return null;
		}
		$id = wc_get_page_id( 'shop' );
		if ( $id <= 0 || (int) get_option( 'page_on_front' ) === $id ) {
			return null;
		}
		return array( get_the_title( $id ), get_permalink( $id ) );
	}

	/**
	 * Build the trail for this request.
	 *
	 * @param array $s Settings.
	 * @return array of array( label, url ) – the last one is the current page.
	 */
	public static function trail( $s ) {
		$items = array();
		$blog  = (int) get_option( 'page_for_posts' );

		if ( is_front_page() ) {
			return $items;
		}
		if ( is_home() ) {
			$items[] = array( $blog ? get_the_title( $blog ) : __( 'Blog', 'laghavi-addons-for-elementor' ), '' );
		} elseif ( is_singular() ) {
			$post = get_queried_object();
			if ( ! $post instanceof WP_Post ) {
				$post = get_post();
			}
			if ( $post ) {
				if ( 'post' === $post->post_type ) {
					if ( $blog && 'yes' === $s['show_blog'] ) {
						$items[] = array( get_the_title( $blog ), get_permalink( $blog ) );
					}
				} elseif ( 'product' === $post->post_type ) {
					$shop = self::shop();
					if ( $shop ) {
						$items[] = $shop;
					}
				} elseif ( 'page' !== $post->post_type && 'attachment' !== $post->post_type ) {
					$pto = get_post_type_object( $post->post_type );
					if ( $pto && $pto->has_archive ) {
						$items[] = array( $pto->labels->name, get_post_type_archive_link( $post->post_type ) );
					}
				}
				if ( is_post_type_hierarchical( $post->post_type ) || 'attachment' === $post->post_type ) {
					$anc = 'attachment' === $post->post_type && $post->post_parent ? array_merge( array( $post->post_parent ), get_post_ancestors( $post->post_parent ) ) : get_post_ancestors( $post );
					foreach ( array_reverse( $anc ) as $aid ) {
						$items[] = array( get_the_title( $aid ), get_permalink( $aid ) );
					}
				} else {
					$term = self::main_term( $post );
					if ( $term ) {
						$items = array_merge( $items, self::term_trail( $term ) );
					}
				}
				$items[] = array( get_the_title( $post ), '' );
			}
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				if ( in_array( $term->taxonomy, array( 'product_cat', 'product_tag' ), true ) ) {
					$shop = self::shop();
					if ( $shop ) {
						$items[] = $shop;
					}
				} elseif ( $blog && 'yes' === $s['show_blog'] && in_array( $term->taxonomy, array( 'category', 'post_tag' ), true ) ) {
					$items[] = array( get_the_title( $blog ), get_permalink( $blog ) );
				}
				$trail                           = self::term_trail( $term );
				$trail[ count( $trail ) - 1 ][1] = '';
				$items                           = array_merge( $items, $trail );
			}
		} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
			$id      = wc_get_page_id( 'shop' );
			$items[] = array( $id > 0 ? get_the_title( $id ) : __( 'Shop', 'laghavi-addons-for-elementor' ), '' );
		} elseif ( is_post_type_archive() ) {
			$items[] = array( post_type_archive_title( '', false ), '' );
		} elseif ( is_author() ) {
			$a = get_queried_object();
			/* translators: %s: author name. */
			$items[] = array( sprintf( __( 'Posts by %s', 'laghavi-addons-for-elementor' ), $a instanceof WP_User ? $a->display_name : '' ), '' );
		} elseif ( is_date() ) {
			$y = get_query_var( 'year' );
			$m = get_query_var( 'monthnum' );
			if ( is_day() || is_month() ) {
				$items[] = array( (string) $y, get_year_link( $y ) );
			}
			if ( is_day() ) {
				$items[] = array( date_i18n( 'F', mktime( 0, 0, 0, (int) $m, 1 ) ), get_month_link( $y, $m ) );
				$items[] = array( (string) get_query_var( 'day' ), '' );
			} elseif ( is_month() ) {
				$items[] = array( date_i18n( 'F', mktime( 0, 0, 0, (int) $m, 1 ) ), '' );
			} else {
				$items[] = array( (string) $y, '' );
			}
		} elseif ( is_search() ) {
			/* translators: %s: search words. */
			$items[] = array( sprintf( __( 'Search results for “%s”', 'laghavi-addons-for-elementor' ), get_search_query( false ) ), '' );
		} elseif ( is_404() ) {
			$items[] = array( __( 'Page not found', 'laghavi-addons-for-elementor' ), '' );
		} elseif ( is_archive() ) {
			$items[] = array( wp_strip_all_tags( get_the_archive_title() ), '' );
		}

		$paged = (int) get_query_var( 'paged' );
		if ( $paged > 1 && $items ) {
			$last              = count( $items ) - 1;
			$items[ $last ][1] = '' === $items[ $last ][1] ? get_pagenum_link( 1 ) : $items[ $last ][1];
			/* translators: %d: page number. */
			$items[] = array( sprintf( __( 'Page %d', 'laghavi-addons-for-elementor' ), $paged ), '' );
		}
		return $items;
	}

	/**
	 * Separator markup.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private static function sep( $s ) {
		$map = array(
			'slash' => '/',
			'raquo' => '»',
			'dot'   => '•',
			'dash'  => '–',
		);
		if ( 'chevron' === $s['separator'] ) {
			$inner = '<svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		} elseif ( 'custom' === $s['separator'] ) {
			$inner = esc_html( $s['separator_text'] );
		} else {
			$inner = esc_html( isset( $map[ $s['separator'] ] ) ? $map[ $s['separator'] ] : '/' );
		}
		return '<li class="lgae-breadcrumbs__sep" aria-hidden="true">' . $inner . '</li>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		if ( is_front_page() && 'yes' !== $s['show_on_front'] && ! \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return;
		}
		$items = self::trail( $s );
		if ( 'yes' === $s['show_home'] ) {
			array_unshift( $items, array( '' !== trim( (string) $s['home_text'] ) ? $s['home_text'] : __( 'Home', 'laghavi-addons-for-elementor' ), home_url( '/' ), 'home' ) );
		}
		if ( 'yes' !== $s['show_current'] && count( $items ) > 1 ) {
			array_pop( $items );
		}
		if ( ! $items ) {
			return;
		}
		$schema = 'yes' === $s['schema'];
		$max    = max( 0, (int) $s['max_chars'] );
		$sep    = self::sep( $s );
		$last   = count( $items ) - 1;
		$pos    = 0;

		echo '<nav class="lgae-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumbs', 'laghavi-addons-for-elementor' ) . '">';
		if ( '' !== trim( (string) $s['prefix'] ) ) {
			echo '<span class="lgae-breadcrumbs__prefix">' . esc_html( $s['prefix'] ) . '</span>';
		}
		echo '<ol class="lgae-breadcrumbs__list"' . ( $schema ? ' itemscope itemtype="https://schema.org/BreadcrumbList"' : '' ) . '>';
		foreach ( $items as $i => $it ) {
			$label = wp_strip_all_tags( (string) $it[0] );
			$full  = $label;
			if ( $max && function_exists( 'mb_strlen' ) && mb_strlen( $label ) > $max ) {
				$label = rtrim( mb_substr( $label, 0, $max ) ) . '…';
			}
			$is_home = isset( $it[2] ) && 'home' === $it[2];
			$icon    = $is_home && 'yes' === $s['home_icon'] ? '<svg class="lgae-breadcrumbs__home" viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1Z" fill="currentColor"/></svg>' : '';
			$current = $i === $last && '' === (string) $it[1];
			if ( $i > 0 ) {
				echo $sep; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in sep().
			}
			++$pos;
			echo '<li class="lgae-breadcrumbs__item' . ( $current ? ' is-current' : '' ) . '"' . ( $schema ? ' itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem"' : '' ) . '>';
			$name = '<span' . ( $schema ? ' itemprop="name"' : '' ) . '>' . esc_html( $label ) . '</span>';
			if ( ! $current && '' !== (string) $it[1] ) {
				echo '<a class="lgae-breadcrumbs__link" href="' . esc_url( $it[1] ) . '"' . ( $schema ? ' itemprop="item"' : '' ) . ( $label !== $full ? ' title="' . esc_attr( $full ) . '"' : '' ) . '>' . $icon . $name . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG and escaped name.
			} else {
				echo '<span class="lgae-breadcrumbs__text" aria-current="page"' . ( $label !== $full ? ' title="' . esc_attr( $full ) . '"' : '' ) . '>' . $icon . $name . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG and escaped name.
				if ( $schema ) {
					echo '<meta itemprop="item" content="' . esc_url( self::current_url() ) . '" />';
				}
			}
			if ( $schema ) {
				echo '<meta itemprop="position" content="' . esc_attr( $pos ) . '" />';
			}
			echo '</li>';
		}
		echo '</ol></nav>';
	}

	/**
	 * URL of the current page.
	 *
	 * @return string
	 */
	private static function current_url() {
		global $wp;
		$path = isset( $wp->request ) ? (string) $wp->request : '';
		return home_url( '' === $path ? '/' : user_trailingslashit( $path ) );
	}
}
