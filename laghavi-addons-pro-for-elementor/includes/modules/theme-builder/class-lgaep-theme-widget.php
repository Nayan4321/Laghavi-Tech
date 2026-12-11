<?php
/**
 * Base class for the theme widgets: finds the post, term or author to show.
 *
 * Inside a theme template the query is the real page (or, in the editor, the chosen sample).
 * Anywhere else – a normal page, a section template – the widgets fall back to the newest post,
 * so they never render empty while you design.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme widget base.
 */
abstract class LGAEP_Theme_Widget extends LGAE_Widget {

	/**
	 * Post types that are templates, not content.
	 *
	 * @return string[]
	 */
	protected static function template_types() {
		return array( 'lgaep_theme', 'elementor_library', 'lgae_layout', 'e-landing-page' );
	}

	/**
	 * Is the widget being designed (editor, editor preview or a template's sample preview)?
	 *
	 * @return bool
	 */
	protected function designing() {
		if ( class_exists( 'LGAEP_Theme_Builder' ) && LGAEP_Theme_Builder::in_preview() ) {
			return true;
		}
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$el = \Elementor\Plugin::$instance;
		return $el->editor->is_edit_mode() || ( isset( $el->preview ) && $el->preview->is_preview_mode() );
	}

	/**
	 * The post to show.
	 *
	 * @return WP_Post|null
	 */
	protected function post() {
		$post = get_post();
		if ( $post && ! in_array( $post->post_type, self::template_types(), true ) ) {
			return $post;
		}
		return $this->sample_post();
	}

	/**
	 * Newest published post (or page) – the fallback while designing outside a theme template.
	 *
	 * @return WP_Post|null
	 */
	protected function sample_post() {
		static $sample = false;
		if ( false === $sample ) {
			$sample = null;
			foreach ( array( 'post', 'page' ) as $pt ) {
				$found = get_posts(
					array(
						'post_type'      => $pt,
						'posts_per_page' => 1,
						'post_status'    => 'publish',
						'no_found_rows'  => true,
					)
				);
				if ( $found ) {
					$sample = $found[0];
					break;
				}
			}
		}
		return $sample;
	}

	/**
	 * Run a callback with the global post set to $post (restored afterwards).
	 *
	 * @param WP_Post  $post Post.
	 * @param callable $fn   Callback.
	 * @return mixed
	 */
	protected function with_post( $post, $fn ) {
		global $wp_query;
		$swap = get_post() !== $post && $post instanceof WP_Post;
		$old  = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
		if ( $swap ) {
			$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.
			setup_postdata( $post );
		}
		try {
			return call_user_func( $fn, $post );
		} finally {
			if ( $swap ) {
				$GLOBALS['post'] = $old; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring.
				if ( $old instanceof WP_Post ) {
					setup_postdata( $old );
				} elseif ( isset( $wp_query ) ) {
					wp_reset_postdata();
				}
			}
		}
	}

	/**
	 * Heading tag choices.
	 *
	 * @return array
	 */
	protected static function tags() {
		return array(
			'h1'   => 'H1',
			'h2'   => 'H2',
			'h3'   => 'H3',
			'h4'   => 'H4',
			'h5'   => 'H5',
			'h6'   => 'H6',
			'div'  => 'div',
			'p'    => 'p',
			'span' => 'span',
		);
	}

	/**
	 * A safe tag from the choices.
	 *
	 * @param string $tag      Tag.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	protected static function tag( $tag, $fallback = 'h2' ) {
		return array_key_exists( (string) $tag, self::tags() ) ? (string) $tag : $fallback;
	}

	/**
	 * Left / centre / right (/ justify) choices for an alignment control.
	 *
	 * @param bool $justify Add "justify".
	 * @return array
	 */
	protected static function align_options( $justify = false ) {
		$o = array(
			'left'   => array(
				'title' => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
				'icon'  => 'eicon-text-align-left',
			),
			'center' => array(
				'title' => __( 'Centre', 'laghavi-addons-pro-for-elementor' ),
				'icon'  => 'eicon-text-align-center',
			),
			'right'  => array(
				'title' => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
				'icon'  => 'eicon-text-align-right',
			),
		);
		if ( $justify ) {
			$o['justify'] = array(
				'title' => __( 'Justify', 'laghavi-addons-pro-for-elementor' ),
				'icon'  => 'eicon-text-align-justify',
			);
		}
		return $o;
	}

	/**
	 * Help link in the panel.
	 *
	 * @return string
	 */
	public function get_custom_help_url() {
		return 'https://laghavi.site/laghavi-addons-for-elementor/';
	}
}
