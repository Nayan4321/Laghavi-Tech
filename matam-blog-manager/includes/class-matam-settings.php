<?php
/**
 * Settings, kept in one option. Modules read values with Matam_Settings::get( 'key' ).
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings.
 */
class Matam_Settings {

	const OPTION = 'matam_settings';

	/**
	 * Cached values.
	 *
	 * @var array|null
	 */
	private static $values = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_matam_settings', array( __CLASS__, 'save' ) );
	}

	/**
	 * Defaults. Add-ons add theirs with the "matam_default_settings" filter.
	 *
	 * @return array
	 */
	public static function defaults() {
		return apply_filters(
			'matam_default_settings',
			array(
				// Which post types the manager, layouts and health checks cover.
				'post_types'       => array( 'post' ),
				// Layout of the blog page, categories, tags, authors, date archives and search (key from Matam_Layouts::archive()).
				'archive_layout'   => 'theme',
				// Layout of single posts when a post has none of its own.
				'single_layout'    => 'theme',
				// Where Matam's archive layout is used.
				'archive_contexts' => array( 'home', 'category', 'tag', 'author', 'date', 'search' ),
				// Health and freshness.
				'stale_days'       => 365,
				'min_words'        => 600,
				'check_links'      => 1,
				'outdated_years'   => 2,
				// Activity log.
				'log_days'         => 180,
				// Delete everything when the plugin is deleted.
				'delete_data'      => 0,
			)
		);
	}

	/**
	 * All values.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$values ) {
			$saved        = get_option( self::OPTION, array() );
			self::$values = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$values;
	}

	/**
	 * One value.
	 *
	 * @param string $key     Key.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Save some values (already sanitized by the caller).
	 *
	 * @param array $values Key => value.
	 */
	public static function update( $values ) {
		$saved = get_option( self::OPTION, array() );
		$saved = array_merge( is_array( $saved ) ? $saved : array(), (array) $values );
		update_option( self::OPTION, $saved );
		self::$values = null;
	}

	/**
	 * Post types Matam works with (only ones that exist).
	 *
	 * @return string[]
	 */
	public static function post_types() {
		$types = array_values( array_filter( (array) self::get( 'post_types' ), 'post_type_exists' ) );
		return $types ? $types : array( 'post' );
	}

	/**
	 * Save the Settings screen.
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'matam-blog-manager' ) );
		}
		check_admin_referer( 'matam_settings' );
		$in    = isset( $_POST['matam'] ) && is_array( $_POST['matam'] ) ? map_deep( wp_unslash( $_POST['matam'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep.
		$types = array_values( array_filter( array_map( 'sanitize_key', isset( $in['post_types'] ) ? (array) $in['post_types'] : array() ), 'post_type_exists' ) );
		$values = array(
			'post_types'       => $types ? $types : array( 'post' ),
			'stale_days'       => max( 30, absint( isset( $in['stale_days'] ) ? $in['stale_days'] : 365 ) ),
			'min_words'        => max( 50, absint( isset( $in['min_words'] ) ? $in['min_words'] : 600 ) ),
			'outdated_years'   => max( 1, absint( isset( $in['outdated_years'] ) ? $in['outdated_years'] : 2 ) ),
			'check_links'      => empty( $in['check_links'] ) ? 0 : 1,
			'log_days'         => max( 7, absint( isset( $in['log_days'] ) ? $in['log_days'] : 180 ) ),
			'delete_data'      => empty( $in['delete_data'] ) ? 0 : 1,
		);
		/**
		 * Settings being saved: add-ons add their own fields from the same form.
		 *
		 * @param array $values Clean values.
		 * @param array $in     Submitted values (text-sanitized).
		 */
		self::update( apply_filters( 'matam_save_settings', $values, $in ) );
		wp_safe_redirect( add_query_arg( 'matam_msg', 'saved', wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=matam-settings' ) ) );
		exit;
	}
}
