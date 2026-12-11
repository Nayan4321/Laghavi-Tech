<?php
/**
 * Dynamic tags: a "Laghavi" group in Elementor's dynamic tags list (works with the free Elementor).
 *
 * Every tag reads "the post in context": the post being shown, the post of the current Loop Grid item,
 * or a sample post while a loop item template is being edited.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dynamic tags module.
 */
class LGAEP_Dynamic_Tags {

	const GROUP = 'lgaep';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'elementor/dynamic_tags/register', array( __CLASS__, 'register' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( __CLASS__, 'editor_styles' ) );
	}

	/**
	 * Register the group and the tags.
	 *
	 * @param \Elementor\Core\DynamicTags\Manager $manager Dynamic tags manager.
	 */
	public static function register( $manager ) {
		require_once __DIR__ . '/tags.php';
		$manager->register_group( self::GROUP, array( 'title' => __( 'Laghavi', 'laghavi-addons-pro-for-elementor' ) ) );
		$classes = array(
			'LGAEP_Tag_Post_Title',
			'LGAEP_Tag_Post_Excerpt',
			'LGAEP_Tag_Post_Date',
			'LGAEP_Tag_Post_Url',
			'LGAEP_Tag_Featured_Image',
			'LGAEP_Tag_Featured_Image_Url',
			'LGAEP_Tag_Author_Name',
			'LGAEP_Tag_Author_Avatar',
			'LGAEP_Tag_Author_Url',
			'LGAEP_Tag_Post_Terms',
			'LGAEP_Tag_Custom_Field',
			'LGAEP_Tag_Custom_Field_Url',
			'LGAEP_Tag_Custom_Field_Image',
			'LGAEP_Tag_Comments_Count',
			'LGAEP_Tag_Comments_Url',
			'LGAEP_Tag_Site_Title',
			'LGAEP_Tag_Site_Tagline',
			'LGAEP_Tag_Site_Logo',
			'LGAEP_Tag_Site_Url',
			'LGAEP_Tag_Archive_Title',
			'LGAEP_Tag_Archive_Description',
			'LGAEP_Tag_Archive_Url',
			'LGAEP_Tag_Current_Date',
			'LGAEP_Tag_User_Info',
			'LGAEP_Tag_Request_Param',
			'LGAEP_Tag_Shortcode',
		);
		if ( class_exists( 'WooCommerce' ) ) {
			$classes = array_merge(
				$classes,
				array(
					'LGAEP_Tag_Product_Price',
					'LGAEP_Tag_Product_Sku',
					'LGAEP_Tag_Product_Stock',
					'LGAEP_Tag_Product_Rating',
					'LGAEP_Tag_Product_Sale_Badge',
					'LGAEP_Tag_Product_Cart_Url',
				)
			);
		}
		foreach ( $classes as $class ) {
			if ( class_exists( $class ) ) {
				$manager->register( new $class() );
			}
		}
	}

	/**
	 * Hide the free Elementor "go Pro" note under the dynamic tags list: our tags work without it.
	 */
	public static function editor_styles() {
		wp_register_style( 'lgaep-dynamic-tags-editor', false, array(), LGAEP_VERSION );
		wp_enqueue_style( 'lgaep-dynamic-tags-editor' );
		wp_add_inline_style( 'lgaep-dynamic-tags-editor', '.elementor-tags-list .elementor-tags-list__teaser{display:none}' );
	}

	/**
	 * The post the tags talk about.
	 *
	 * @return int Post ID, 0 when there is none.
	 */
	public static function post_id() {
		$id = (int) get_the_ID();
		if ( ! $id && is_singular() ) {
			$id = (int) get_queried_object_id();
		}
		if ( $id && in_array( get_post_type( $id ), array( 'lgaep_loop', 'elementor_library' ), true ) && class_exists( 'LGAEP_Loop_Builder' ) ) {
			// Editing a loop item: show a real post instead of the template itself.
			$sample = LGAEP_Loop_Builder::preview_post_id( $id );
			if ( $sample ) {
				$id = $sample;
			}
		}
		/**
		 * Filters the post that Laghavi dynamic tags read.
		 *
		 * @param int $id Post ID.
		 */
		return (int) apply_filters( 'lgaep_dynamic_post_id', $id );
	}

	/**
	 * The post object in context.
	 *
	 * @return WP_Post|null
	 */
	public static function post() {
		$id = self::post_id();
		$p  = $id ? get_post( $id ) : null;
		return $p instanceof WP_Post ? $p : null;
	}

	/**
	 * The product in context.
	 *
	 * @return WC_Product|null
	 */
	public static function product() {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return null;
		}
		$id = self::post_id();
		if ( ! $id || 'product' !== get_post_type( $id ) ) {
			// In a template preview without a product, use the newest product as a sample.
			if ( ! self::is_preview() ) {
				return null;
			}
			$ids = wc_get_products(
				array(
					'status' => 'publish',
					'limit'  => 1,
					'return' => 'ids',
				)
			);
			$id  = $ids ? (int) $ids[0] : 0;
		}
		$p = $id ? wc_get_product( $id ) : null;
		return $p ? $p : null;
	}

	/**
	 * True in the Elementor editor or its preview.
	 *
	 * @return bool
	 */
	public static function is_preview() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$el = \Elementor\Plugin::$instance;
		if ( ( isset( $el->editor ) && $el->editor->is_edit_mode() ) || ( isset( $el->preview ) && $el->preview->is_preview_mode() ) ) {
			return true;
		}
		return wp_doing_ajax() && current_user_can( 'edit_posts' );
	}

	/**
	 * A meta / custom field value as text.
	 *
	 * @param string $key    Field name.
	 * @param string $source meta|acf|user|option.
	 * @return mixed Raw value.
	 */
	public static function field_raw( $key, $source = 'meta' ) {
		$key = trim( (string) $key );
		if ( '' === $key ) {
			return '';
		}
		$id = self::post_id();
		if ( 'acf' === $source && function_exists( 'get_field' ) ) {
			return get_field( $key, $id ? $id : false );
		}
		if ( 'user' === $source ) {
			$uid = get_current_user_id();
			return $uid ? get_user_meta( $uid, $key, true ) : '';
		}
		if ( 'author' === $source ) {
			$p = self::post();
			return $p ? get_user_meta( (int) $p->post_author, $key, true ) : '';
		}
		// Hidden fields (leading underscore) are private to plugins: never show them.
		if ( 0 === strpos( $key, '_' ) ) {
			return '';
		}
		return $id ? get_post_meta( $id, $key, true ) : '';
	}

	/**
	 * Turn any field value into plain text.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function to_text( $v ) {
		if ( is_bool( $v ) ) {
			return $v ? __( 'Yes', 'laghavi-addons-pro-for-elementor' ) : '';
		}
		if ( is_scalar( $v ) ) {
			return (string) $v;
		}
		if ( $v instanceof WP_Post ) {
			return get_the_title( $v );
		}
		if ( $v instanceof WP_Term ) {
			return $v->name;
		}
		if ( is_array( $v ) ) {
			foreach ( array( 'label', 'title', 'name', 'url' ) as $k ) {
				if ( isset( $v[ $k ] ) && is_scalar( $v[ $k ] ) ) {
					return (string) $v[ $k ];
				}
			}
			$parts = array();
			foreach ( $v as $item ) {
				$t = self::to_text( $item );
				if ( '' !== $t ) {
					$parts[] = $t;
				}
			}
			return implode( ', ', $parts );
		}
		return '';
	}

	/**
	 * An image field value as Elementor image data.
	 *
	 * @param mixed $v Attachment ID, URL or ACF image array.
	 * @return array id, url
	 */
	public static function to_image( $v ) {
		if ( is_array( $v ) ) {
			if ( isset( $v['ID'] ) || isset( $v['id'] ) ) {
				$id = isset( $v['ID'] ) ? absint( $v['ID'] ) : absint( $v['id'] );
				return array(
					'id'  => $id,
					'url' => isset( $v['url'] ) ? esc_url_raw( $v['url'] ) : (string) wp_get_attachment_image_url( $id, 'full' ),
				);
			}
			return array(
				'id'  => '',
				'url' => isset( $v['url'] ) ? esc_url_raw( $v['url'] ) : '',
			);
		}
		if ( is_numeric( $v ) && (int) $v > 0 ) {
			$url = wp_get_attachment_image_url( (int) $v, 'full' );
			return array(
				'id'  => $url ? (int) $v : '',
				'url' => $url ? $url : '',
			);
		}
		if ( is_string( $v ) && preg_match( '#^https?://#i', $v ) ) {
			$id = attachment_url_to_postid( $v );
			return array(
				'id'  => $id ? $id : '',
				'url' => esc_url_raw( $v ),
			);
		}
		return array(
			'id'  => '',
			'url' => '',
		);
	}
}
