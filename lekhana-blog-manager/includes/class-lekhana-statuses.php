<?php
/**
 * Post statuses: WordPress's own plus "Archived" (and any statuses add-ons add with the
 * "lekhana_post_statuses" filter). The posts manager, bulk changes and quick edit read them
 * from Lekhana_Statuses::all().
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Statuses.
 */
class Lekhana_Statuses {

	/**
	 * The archived status key.
	 */
	const ARCHIVED = 'lekhana_archived';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 9 );
		add_action( 'init', array( __CLASS__, 'register_extra' ), 99 );
		add_filter( 'display_post_states', array( __CLASS__, 'states' ), 10, 2 );
		add_action( 'admin_footer-post.php', array( __CLASS__, 'classic_editor_script' ) );
		add_action( 'admin_footer-edit.php', array( __CLASS__, 'list_script' ) );
	}

	/**
	 * Register "Archived": kept for the team, hidden from the site.
	 */
	public static function register() {
		register_post_status(
			self::ARCHIVED,
			array(
				'label'                     => _x( 'Archived', 'post status', 'lekhana-blog-manager' ),
				'public'                    => false,
				'internal'                  => false,
				'protected'                 => true,
				'private'                   => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				'date_floating'             => false,
				/* translators: %s: number of posts. */
				'label_count'               => _n_noop( 'Archived <span class="count">(%s)</span>', 'Archived <span class="count">(%s)</span>', 'lekhana-blog-manager' ),
			)
		);
	}

	/**
	 * Register statuses that add-ons listed but did not register themselves.
	 */
	public static function register_extra() {
		foreach ( self::custom() as $key => $s ) {
			if ( get_post_status_object( $key ) ) {
				continue;
			}
			register_post_status(
				$key,
				array(
					'label'                     => $s['label'],
					'public'                    => ! empty( $s['public'] ),
					'protected'                 => empty( $s['public'] ),
					'exclude_from_search'       => empty( $s['public'] ),
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					/* translators: %s: number of posts. */
					'label_count'               => array(
						0          => $s['label'] . ' <span class="count">(%s)</span>',
						1          => $s['label'] . ' <span class="count">(%s)</span>',
						'singular' => $s['label'] . ' <span class="count">(%s)</span>',
						'plural'   => $s['label'] . ' <span class="count">(%s)</span>',
						'context'  => null,
						'domain'   => null,
					),
				)
			);
		}
	}

	/**
	 * Statuses beyond WordPress's own (Archived + add-ons).
	 *
	 * @return array key => [label, color, public]
	 */
	public static function custom() {
		$list = array(
			self::ARCHIVED => array(
				'label'  => _x( 'Archived', 'post status', 'lekhana-blog-manager' ),
				'color'  => '#667085',
				'public' => false,
			),
		);
		/**
		 * Extra post statuses Lekhana shows in the posts manager, quick edit and bulk changes.
		 *
		 * @param array $list key => array( 'label' => Name, 'color' => '#hex', 'public' => bool ).
		 */
		$list = (array) apply_filters( 'lekhana_post_statuses', $list );
		$out  = array();
		foreach ( $list as $key => $s ) {
			$key = sanitize_key( $key );
			if ( '' === $key || ! is_array( $s ) ) {
				continue;
			}
			$out[ $key ] = array(
				'label'  => isset( $s['label'] ) ? (string) $s['label'] : $key,
				'color'  => isset( $s['color'] ) ? (string) $s['color'] : '#667085',
				'public' => ! empty( $s['public'] ),
			);
		}
		return $out;
	}

	/**
	 * Every status Lekhana offers: WordPress's own first, then the custom ones.
	 *
	 * @return array key => [label, color, public, core]
	 */
	public static function all() {
		$core = array(
			'publish' => array( __( 'Published', 'lekhana-blog-manager' ), '#12b76a', true ),
			'future'  => array( __( 'Scheduled', 'lekhana-blog-manager' ), '#4f46e5', false ),
			'draft'   => array( __( 'Draft', 'lekhana-blog-manager' ), '#98a2b3', false ),
			'pending' => array( __( 'Pending review', 'lekhana-blog-manager' ), '#f79009', false ),
			'private' => array( __( 'Private', 'lekhana-blog-manager' ), '#7c3aed', false ),
		);
		$all  = array();
		foreach ( $core as $key => $c ) {
			$all[ $key ] = array(
				'label'  => $c[0],
				'color'  => $c[1],
				'public' => $c[2],
				'core'   => true,
			);
		}
		foreach ( self::custom() as $key => $s ) {
			if ( isset( $all[ $key ] ) ) {
				continue;
			}
			$s['core']   = false;
			$all[ $key ] = $s;
		}
		return $all;
	}

	/**
	 * Status keys the "All" list shows (no trash, no auto-drafts).
	 *
	 * @return string[]
	 */
	public static function listed() {
		return array_keys( self::all() );
	}

	/**
	 * Label of one status (also trash and unknown ones).
	 *
	 * @param string $status Key.
	 * @return string
	 */
	public static function label( $status ) {
		$all = self::all();
		if ( isset( $all[ $status ] ) ) {
			return $all[ $status ]['label'];
		}
		if ( 'trash' === $status ) {
			return __( 'Trash', 'lekhana-blog-manager' );
		}
		$obj = get_post_status_object( $status );
		return $obj ? (string) $obj->label : $status;
	}

	/**
	 * Is it a status Lekhana may set?
	 *
	 * @param string $status Key.
	 * @return bool
	 */
	public static function valid( $status ) {
		return isset( self::all()[ $status ] );
	}

	/**
	 * "Archived" (and custom statuses) after the title in the WordPress posts list.
	 *
	 * @param array   $states States.
	 * @param WP_Post $post   Post.
	 * @return array
	 */
	public static function states( $states, $post ) {
		$custom = self::custom();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which list is shown.
		$filter = isset( $_GET['post_status'] ) ? sanitize_key( wp_unslash( $_GET['post_status'] ) ) : '';
		if ( isset( $custom[ $post->post_status ] ) && $filter !== $post->post_status ) {
			$states[ 'lekhana_' . $post->post_status ] = $custom[ $post->post_status ]['label'];
		}
		return $states;
	}

	/**
	 * Status options for the small scripts below.
	 *
	 * @return array key => label
	 */
	private static function script_options() {
		$out = array();
		foreach ( self::custom() as $key => $s ) {
			$out[ $key ] = $s['label'];
		}
		return $out;
	}

	/**
	 * Classic editor: add the custom statuses to the status dropdown in the Publish box.
	 */
	public static function classic_editor_script() {
		global $post;
		if ( ! $post || ! in_array( $post->post_type, Lekhana_Settings::post_types(), true ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}
		$data = array(
			'options' => self::script_options(),
			'current' => $post->post_status,
		);
		wp_print_inline_script_tag(
			'(function(d){var s=document.getElementById("post_status");if(!s){return;}Object.keys(d.options).forEach(function(k){if(s.querySelector("option[value=\""+k+"\"]")){return;}var o=document.createElement("option");o.value=k;o.textContent=d.options[k];if(k===d.current){o.selected=true;var l=document.getElementById("post-status-display");if(l){l.textContent=d.options[k];}}s.appendChild(o);});})(' . wp_json_encode( $data ) . ');'
		);
	}

	/**
	 * WordPress posts list: add the custom statuses to the Quick Edit / Bulk Edit status dropdowns.
	 */
	public static function list_script() {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, Lekhana_Settings::post_types(), true ) ) {
			return;
		}
		wp_print_inline_script_tag(
			'(function(o){document.querySelectorAll("select[name=\"_status\"]").forEach(function(s){Object.keys(o).forEach(function(k){if(s.querySelector("option[value=\""+k+"\"]")){return;}var e=document.createElement("option");e.value=k;e.textContent=o[k];s.appendChild(e);});});})(' . wp_json_encode( self::script_options() ) . ');'
		);
	}
}
