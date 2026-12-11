<?php
/**
 * Live search results for the Live Search widget: a read-only REST route that returns published, public content.
 *
 * GET /wp-json/lgaep/v1/search?q=word&types=post,page&n=6&thumb=1&excerpt=1
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Live search REST route.
 */
class LGAEP_Live_Search_API {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Post types visitors may search: public and not excluded from search.
	 *
	 * @return array name => label
	 */
	public static function types() {
		$out = array();
		foreach ( get_post_types(
			array(
				'public'              => true,
				'exclude_from_search' => false,
			),
			'objects'
		) as $name => $obj ) {
			if ( 'attachment' === $name || 'elementor_library' === $name ) {
				continue;
			}
			$out[ $name ] = $obj->labels->singular_name;
		}
		return $out;
	}

	/**
	 * Register the route.
	 */
	public static function routes() {
		register_rest_route(
			'lgaep/v1',
			'/search',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'search' ),
				// Public: it only returns what the normal site search shows to visitors.
				'permission_callback' => '__return_true',
				'args'                => array(
					'q'       => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => static function ( $v ) {
							return is_string( $v ) && strlen( trim( $v ) ) > 0 && strlen( $v ) <= 100;
						},
					),
					'types'   => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'n'       => array(
						'type'    => 'integer',
						'default' => 6,
						'minimum' => 1,
						'maximum' => 20,
					),
					'thumb'   => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'excerpt' => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
			)
		);
	}

	/**
	 * Results.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response
	 */
	public static function search( $req ) {
		$allowed = self::types();
		$types   = array_values( array_intersect( array_map( 'sanitize_key', explode( ',', (string) $req['types'] ) ), array_keys( $allowed ) ) );
		if ( ! $types ) {
			$types = array_keys( $allowed );
		}
		$n    = max( 1, min( 20, (int) $req['n'] ) );
		$args = array(
			's'                   => (string) $req['q'],
			'post_type'           => $types,
			'post_status'         => 'publish',
			'posts_per_page'      => $n,
			'has_password'        => false,
			'ignore_sticky_posts' => true,
		);
		if ( in_array( 'product', $types, true ) && taxonomy_exists( 'product_visibility' ) ) {
			// Products the shop hides from search stay hidden here too.
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Needed to respect the shop's search visibility.
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => array( 'exclude-from-search' ),
					'operator' => 'NOT IN',
				),
			);
		}
		$q     = new WP_Query( $args );
		$items = array();
		foreach ( $q->posts as $p ) {
			$item = array(
				'id'    => (int) $p->ID,
				'title' => html_entity_decode( wp_strip_all_tags( get_the_title( $p ) ), ENT_QUOTES, 'UTF-8' ),
				'url'   => esc_url_raw( get_permalink( $p ) ),
				'type'  => isset( $allowed[ $p->post_type ] ) ? $allowed[ $p->post_type ] : $p->post_type,
			);
			if ( $req['thumb'] ) {
				$thumb         = get_the_post_thumbnail_url( $p, 'thumbnail' );
				$item['thumb'] = $thumb ? esc_url_raw( $thumb ) : '';
			}
			if ( $req['excerpt'] ) {
				$text            = has_excerpt( $p ) ? $p->post_excerpt : $p->post_content;
				$text            = wp_strip_all_tags( strip_shortcodes( $text ) );
				$item['excerpt'] = html_entity_decode( wp_trim_words( $text, 16, '…' ), ENT_QUOTES, 'UTF-8' );
			}
			if ( 'product' === $p->post_type && function_exists( 'wc_get_product' ) ) {
				$prod = wc_get_product( $p );
				if ( $prod ) {
					// Drop the screen-reader-only copy WooCommerce adds, then keep the plain text.
					$price         = preg_replace( '#<span class="screen-reader-text">.*?</span>#s', '', $prod->get_price_html() );
					$item['price'] = trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $price ), ENT_QUOTES, 'UTF-8' ) ) );
				}
			}
			$items[] = $item;
		}
		$args = array( 's' => (string) $req['q'] );
		if ( 1 === count( $types ) ) {
			$args['post_type'] = $types[0];
		}
		return rest_ensure_response(
			array(
				'results' => $items,
				'total'   => (int) $q->found_posts,
				'all'     => esc_url_raw( add_query_arg( $args, home_url( '/' ) ) ),
			)
		);
	}
}
