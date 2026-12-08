<?php
/**
 * Custom editorial statuses (Idea, Research, Writing, Review, Approved by default) and the
 * ordered list of workflow stages used by the calendar and the board.
 *
 * Stages are kept in one option as an ordered list. Core statuses (draft, pending, future, publish,
 * private) are part of the list so custom statuses can sit between them, but they can't be deleted.
 *
 * API: LKBP_Statuses::stages(), ::custom(), ::label( $status ), ::color( $status ), ::is_custom( $status ).
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Statuses.
 */
class LKBP_Statuses {

	const OPTION = 'lkbp_statuses';

	/**
	 * Cached stages.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 6 );
		add_filter( 'lekhana_post_statuses', array( __CLASS__, 'lekhana_statuses' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'post_states' ), 20, 2 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'admin_footer-post.php', array( __CLASS__, 'classic_editor' ) );
		add_action( 'admin_footer-post-new.php', array( __CLASS__, 'classic_editor' ) );
		add_action( 'admin_footer-edit.php', array( __CLASS__, 'quick_edit' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'block_editor' ) );
		add_action( 'lekhana_settings_sections', array( __CLASS__, 'settings_card' ), 20 );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'publish_date' ), 10, 2 );
	}

	/**
	 * A post in a custom status without a date of its own gets "now" as its date when it is published
	 * (WordPress only does this for drafts and pending posts).
	 *
	 * @param array $data    Post data about to be saved.
	 * @param array $postarr Submitted data.
	 * @return array
	 */
	public static function publish_date( $data, $postarr ) {
		if ( empty( $postarr['ID'] ) || 'publish' !== $data['post_status'] ) {
			return $data;
		}
		$old = get_post( (int) $postarr['ID'] );
		if ( ! $old || ! self::is_custom( $old->post_status ) || '0000-00-00 00:00:00' !== $old->post_date_gmt || $data['post_date'] !== $old->post_date ) {
			return $data;
		}
		$data['post_date']     = current_time( 'mysql' );
		$data['post_date_gmt'] = current_time( 'mysql', true );
		return $data;
	}

	/**
	 * Core statuses that take part in the workflow.
	 *
	 * @return array key => label
	 */
	public static function core() {
		return array(
			'draft'   => __( 'Draft', 'lekhana-blogger-pro' ),
			'pending' => __( 'Pending review', 'lekhana-blogger-pro' ),
			'future'  => __( 'Scheduled', 'lekhana-blogger-pro' ),
			'publish' => __( 'Published', 'lekhana-blogger-pro' ),
			'private' => __( 'Private', 'lekhana-blogger-pro' ),
		);
	}

	/**
	 * The stages a new site starts with.
	 *
	 * @return array List of [key, label, color, core].
	 */
	public static function defaults() {
		$core = self::core();
		return array(
			array( 'key' => 'lkbp_idea', 'label' => __( 'Idea', 'lekhana-blogger-pro' ), 'color' => '#a855f7', 'core' => false ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short table of defaults.
			array( 'key' => 'lkbp_research', 'label' => __( 'Research', 'lekhana-blogger-pro' ), 'color' => '#0ea5e9', 'core' => false ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
			array( 'key' => 'draft', 'label' => $core['draft'], 'color' => '#98a2b3', 'core' => true ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
			array( 'key' => 'lkbp_writing', 'label' => __( 'Writing', 'lekhana-blogger-pro' ), 'color' => '#f59e0b', 'core' => false ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
			array( 'key' => 'lkbp_review', 'label' => __( 'Review', 'lekhana-blogger-pro' ), 'color' => '#ec4899', 'core' => false ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
			array( 'key' => 'pending', 'label' => $core['pending'], 'color' => '#f97316', 'core' => true ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
			array( 'key' => 'lkbp_approved', 'label' => __( 'Approved', 'lekhana-blogger-pro' ), 'color' => '#14b8a6', 'core' => false ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
			array( 'key' => 'future', 'label' => $core['future'], 'color' => '#3b82f6', 'core' => true ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
			array( 'key' => 'publish', 'label' => $core['publish'], 'color' => '#12b76a', 'core' => true ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
			array( 'key' => 'private', 'label' => $core['private'], 'color' => '#667085', 'core' => true ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
		);
	}

	/**
	 * All stages in workflow order.
	 *
	 * @return array key => [label, color, core]
	 */
	public static function stages() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$saved = get_option( self::OPTION, null );
		$list  = is_array( $saved ) && $saved ? $saved : self::defaults();
		$core  = self::core();
		$out   = array();
		foreach ( $list as $row ) {
			if ( empty( $row['key'] ) ) {
				continue;
			}
			$key   = sanitize_key( $row['key'] );
			$is_cr = isset( $core[ $key ] );
			if ( ! $is_cr && 0 !== strpos( $key, 'lkbp_' ) ) {
				continue;
			}
			$label = $is_cr ? $core[ $key ] : (string) $row['label'];
			if ( ! $is_cr ) {
				/** This filter is documented in the free plugin: texts the site owner typed. */
				$label = (string) apply_filters( 'lekhana_string', $label, 'status_' . $key );
			}
			$out[ $key ] = array(
				'label' => $label,
				'color' => sanitize_hex_color( isset( $row['color'] ) ? $row['color'] : '' ) ? $row['color'] : '#98a2b3',
				'core'  => $is_cr,
			);
		}
		// Core stages always exist.
		foreach ( self::defaults() as $row ) {
			if ( $row['core'] && ! isset( $out[ $row['key'] ] ) ) {
				$out[ $row['key'] ] = array(
					'label' => $row['label'],
					'color' => $row['color'],
					'core'  => true,
				);
			}
		}
		self::$cache = $out;
		return $out;
	}

	/**
	 * Custom statuses only.
	 *
	 * @return array key => [label, color]
	 */
	public static function custom() {
		return array_filter(
			self::stages(),
			static function ( $s ) {
				return ! $s['core'];
			}
		);
	}

	/**
	 * Is this one of our statuses?
	 *
	 * @param string $status Status.
	 * @return bool
	 */
	public static function is_custom( $status ) {
		$custom = self::custom();
		return isset( $custom[ $status ] );
	}

	/**
	 * Label of a status.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	public static function label( $status ) {
		$all = self::stages();
		if ( isset( $all[ $status ] ) ) {
			return $all[ $status ]['label'];
		}
		if ( class_exists( 'Lekhana_Statuses' ) && method_exists( 'Lekhana_Statuses', 'all' ) ) {
			$free = Lekhana_Statuses::all();
			if ( isset( $free[ $status ]['label'] ) ) {
				return (string) $free[ $status ]['label'];
			}
		}
		$obj = get_post_status_object( $status );
		return $obj ? (string) $obj->label : (string) $status;
	}

	/**
	 * Color of a status.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	public static function color( $status ) {
		$all = self::stages();
		if ( isset( $all[ $status ] ) ) {
			return $all[ $status ]['color'];
		}
		if ( class_exists( 'Lekhana_Statuses' ) && method_exists( 'Lekhana_Statuses', 'all' ) ) {
			$free = Lekhana_Statuses::all();
			if ( ! empty( $free[ $status ]['color'] ) ) {
				return (string) $free[ $status ]['color'];
			}
		}
		return '#98a2b3';
	}

	/**
	 * Register the custom statuses. They behave like drafts: not public, and the date "floats" until
	 * someone sets one.
	 */
	public static function register() {
		foreach ( self::custom() as $key => $s ) {
			register_post_status(
				$key,
				array(
					'label'                     => $s['label'],
					'label_count'               => self::label_count( $s['label'] ),
					'public'                    => false,
					'internal'                  => false,
					'protected'                 => true,
					'private'                   => false,
					'exclude_from_search'       => true,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					'date_floating'             => true,
					'lkbp'                      => true,
				)
			);
		}
	}

	/**
	 * "Writing (3)" for the posts list status links. The label is the site owner's own text.
	 *
	 * @param string $label Label.
	 * @return array Same shape as _n_noop().
	 */
	private static function label_count( $label ) {
		$text = $label . ' <span class="count">(%s)</span>';
		return array(
			0          => $text,
			1          => $text,
			'singular' => $text,
			'plural'   => $text,
			'context'  => null,
			'domain'   => null,
		);
	}

	/**
	 * Our statuses in the free plugin's status list (posts manager, bulk and quick edit).
	 *
	 * @param array $statuses key => [label, color, public].
	 * @return array
	 */
	public static function lekhana_statuses( $statuses ) {
		foreach ( self::custom() as $key => $s ) {
			$statuses[ $key ] = array(
				'label'  => $s['label'],
				'color'  => $s['color'],
				'public' => false,
			);
		}
		return $statuses;
	}

	/**
	 * Show "— Writing" next to titles in the posts list.
	 *
	 * @param array   $states States.
	 * @param WP_Post $post   Post.
	 * @return array
	 */
	public static function post_states( $states, $post ) {
		// The free plugin already shows its own and our statuses (key "lekhana_{status}").
		$filter = isset( $_GET['post_status'] ) ? sanitize_key( wp_unslash( $_GET['post_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which list is shown.
		if ( self::is_custom( $post->post_status ) && $filter !== $post->post_status && ! isset( $states[ 'lekhana_' . $post->post_status ] ) ) {
			$states['lkbp_status'] = self::label( $post->post_status );
		}
		return $states;
	}

	/**
	 * Statuses the current user may move a post to.
	 *
	 * @return array key => label
	 */
	public static function choices_for_editor() {
		$out = array();
		foreach ( self::stages() as $key => $s ) {
			if ( in_array( $key, array( 'future', 'publish', 'private' ), true ) ) {
				continue;
			}
			$out[ $key ] = $s['label'];
		}
		return $out;
	}

	/**
	 * Classic editor: add our statuses to the Status dropdown.
	 */
	public static function classic_editor() {
		global $post;
		if ( ! $post || ! in_array( $post->post_type, self::post_types(), true ) || use_block_editor_for_post( $post ) ) {
			return;
		}
		$data = array(
			'current'  => $post->post_status,
			'statuses' => self::custom_labels(),
		);
		?>
		<script>
		( function () {
			var d = <?php echo wp_json_encode( $data ); ?>;
			var sel = document.getElementById( 'post_status' );
			if ( ! sel ) { return; }
			var after = sel.querySelector( 'option[value="draft"]' );
			Object.keys( d.statuses ).forEach( function ( k ) {
				if ( sel.querySelector( 'option[value="' + k + '"]' ) ) { return; }
				var o = document.createElement( 'option' );
				o.value = k;
				o.textContent = d.statuses[ k ];
				sel.appendChild( o );
			} );
			if ( d.statuses[ d.current ] ) {
				sel.value = d.current;
				var show = document.getElementById( 'post-status-display' );
				if ( show ) { show.textContent = d.statuses[ d.current ]; }
				var hidden = document.getElementById( 'hidden_post_status' );
				if ( hidden ) { hidden.value = d.current; }
			}
		}() );
		</script>
		<?php
	}

	/**
	 * Posts list quick edit and bulk edit: add our statuses to the Status dropdowns.
	 */
	public static function quick_edit() {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, self::post_types(), true ) ) {
			return;
		}
		?>
		<script>
		( function () {
			var s = <?php echo wp_json_encode( self::custom_labels() ); ?>;
			document.querySelectorAll( 'select[name="_status"]' ).forEach( function ( sel ) {
				Object.keys( s ).forEach( function ( k ) {
					if ( sel.querySelector( 'option[value="' + k + '"]' ) ) { return; }
					var o = document.createElement( 'option' );
					o.value = k;
					o.textContent = s[ k ];
					sel.appendChild( o );
				} );
			} );
			// Quick edit reads the status from the hidden row data.
			document.addEventListener( 'click', function ( e ) {
				var b = e.target.closest( 'button.editinline' );
				if ( ! b ) { return; }
				var row = b.closest( 'tr' );
				var id = row ? row.id.replace( 'post-', '' ) : '';
				var st = document.querySelector( '#inline_' + id + ' ._status' );
				setTimeout( function () {
					var sel = document.querySelector( '#edit-' + id + ' select[name="_status"]' );
					if ( sel && st && s[ st.textContent ] ) { sel.value = st.textContent; }
				}, 0 );
			} );
		}() );
		</script>
		<?php
	}

	/**
	 * Custom status labels.
	 *
	 * @return array key => label
	 */
	public static function custom_labels() {
		return wp_list_pluck( self::custom(), 'label' );
	}

	/**
	 * Post types the workflow covers.
	 *
	 * @return string[]
	 */
	public static function post_types() {
		return class_exists( 'Lekhana_Settings' ) ? Lekhana_Settings::post_types() : array( 'post' );
	}

	/**
	 * Block editor: an "Editorial status" select in the post status panel.
	 */
	public static function block_editor() {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, self::post_types(), true ) ) {
			return;
		}
		wp_enqueue_script( 'lkbp-editorial-editor', LKBP_URL . 'assets/js/editorial-editor.js', array( 'wp-plugins', 'wp-element', 'wp-data', 'wp-components', 'wp-editor' ), lkbp_asset_version( 'assets/js/editorial-editor.js' ), true );
		$stages = array();
		foreach ( self::choices_for_editor() as $key => $label ) {
			$stages[] = array(
				'value' => $key,
				'label' => $label,
				'color' => self::color( $key ),
			);
		}
		wp_localize_script(
			'lkbp-editorial-editor',
			'lkbpEditorStatuses',
			array(
				'stages' => $stages,
				'labels' => self::all_labels(),
				'colors' => array_combine( array_keys( self::all_labels() ), array_map( array( __CLASS__, 'color' ), array_keys( self::all_labels() ) ) ),
				'title'  => __( 'Editorial status', 'lekhana-blogger-pro' ),
				'help'   => __( 'Where this article is in your workflow. Save to keep it.', 'lekhana-blogger-pro' ),
			)
		);
	}

	/**
	 * Labels of every status a post can have: the free plugin's list (core, archived and ours), then our stages.
	 *
	 * @return array key => label
	 */
	public static function all_labels() {
		$out = array();
		if ( class_exists( 'Lekhana_Statuses' ) && method_exists( 'Lekhana_Statuses', 'all' ) ) {
			foreach ( Lekhana_Statuses::all() as $key => $s ) {
				$out[ $key ] = isset( $s['label'] ) ? (string) $s['label'] : (string) $key;
			}
		}
		foreach ( self::stages() as $key => $s ) {
			$out[ $key ] = $s['label'];
		}
		return $out;
	}

	/**
	 * A card on the Settings screen that points to the stage editor.
	 */
	public static function settings_card() {
		?>
		<div class="lekhana-card">
			<h2><?php esc_html_e( 'Editorial statuses', 'lekhana-blogger-pro' ); ?></h2>
			<p class="lekhana-muted"><?php esc_html_e( 'Your workflow stages, in order:', 'lekhana-blogger-pro' ); ?></p>
			<p>
				<?php foreach ( self::stages() as $s ) : ?>
					<span class="lekhana-badge" style="background:<?php echo esc_attr( $s['color'] ); ?>1f;color:<?php echo esc_attr( $s['color'] ); ?>"><?php echo esc_html( $s['label'] ); ?></span>
				<?php endforeach; ?>
			</p>
			<p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=lekhana-board&stages=1' ) ); ?>"><?php esc_html_e( 'Edit statuses', 'lekhana-blogger-pro' ); ?></a></p>
		</div>
		<?php
	}

	/**
	 * REST routes.
	 */
	public static function routes() {
		register_rest_route(
			'lkbp/v1',
			'/statuses',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'rest_get' ),
					'permission_callback' => static function () {
						return current_user_can( 'edit_posts' );
					},
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_save' ),
					'permission_callback' => static function () {
						return current_user_can( self::manage_cap() );
					},
				),
			)
		);
	}

	/**
	 * Who may change the statuses.
	 *
	 * @return string
	 */
	public static function manage_cap() {
		return class_exists( 'Lekhana_Admin' ) ? Lekhana_Admin::cap() : 'edit_others_posts';
	}

	/**
	 * Stages for the browser.
	 *
	 * @return array
	 */
	public static function for_js() {
		$out    = array();
		$counts = self::counts();
		foreach ( self::stages() as $key => $s ) {
			$out[] = array(
				'key'   => $key,
				'label' => $s['label'],
				'color' => $s['color'],
				'core'  => $s['core'],
				'count' => isset( $counts[ $key ] ) ? $counts[ $key ] : 0,
			);
		}
		return $out;
	}

	/**
	 * Number of posts per status (Lekhana post types).
	 *
	 * @return array status => count
	 */
	public static function counts() {
		$out = array();
		foreach ( self::post_types() as $type ) {
			foreach ( (array) wp_count_posts( $type ) as $status => $n ) {
				$out[ $status ] = ( isset( $out[ $status ] ) ? $out[ $status ] : 0 ) + (int) $n;
			}
		}
		return $out;
	}

	/**
	 * GET /statuses.
	 *
	 * @return array
	 */
	public static function rest_get() {
		return array( 'stages' => self::for_js() );
	}

	/**
	 * POST /statuses { stages: [ {key?, label, color} ], move_to: draft }.
	 * Stages left out are deleted; their posts move to "move_to".
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_save( $req ) {
		global $wpdb;
		$in   = (array) $req->get_param( 'stages' );
		$core = self::core();
		$list = array();
		$seen = array();
		foreach ( $in as $row ) {
			$row   = (array) $row;
			$key   = isset( $row['key'] ) ? sanitize_key( $row['key'] ) : '';
			$label = isset( $row['label'] ) ? trim( sanitize_text_field( $row['label'] ) ) : '';
			$color = isset( $row['color'] ) ? sanitize_hex_color( $row['color'] ) : '';
			if ( isset( $core[ $key ] ) ) {
				$label = $core[ $key ];
			} else {
				if ( '' === $label ) {
					continue;
				}
				if ( '' === $key || 0 !== strpos( $key, 'lkbp_' ) ) {
					$key = self::new_key( $label, $seen );
				}
			}
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$list[]       = array(
				'key'   => $key,
				'label' => $label,
				'color' => $color ? $color : '#98a2b3',
				'core'  => isset( $core[ $key ] ),
			);
		}
		// Core stages can't be removed.
		foreach ( self::defaults() as $row ) {
			if ( $row['core'] && ! isset( $seen[ $row['key'] ] ) ) {
				$list[] = $row;
			}
		}
		$old     = array_keys( self::custom() );
		$removed = array_diff( $old, array_keys( $seen ) );
		$move_to = sanitize_key( (string) $req->get_param( 'move_to' ) );
		if ( ! in_array( $move_to, array_merge( array( 'draft', 'pending' ), array_keys( $seen ) ), true ) || in_array( $move_to, $removed, true ) ) {
			$move_to = 'draft';
		}
		$moved = 0;
		foreach ( $removed as $key ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One update for every post in a deleted status; caches are cleared below.
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_status = %s", $key ) );
			if ( $ids ) {
				$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} SET post_status = %s WHERE post_status = %s", $move_to, $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				foreach ( $ids as $id ) {
					clean_post_cache( (int) $id );
				}
				$moved += count( $ids );
			}
		}
		update_option( self::OPTION, $list );
		self::$cache = null;
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log(
				0,
				'statuses',
				array(
					'stages'  => wp_list_pluck( $list, 'label' ),
					'removed' => array_values( $removed ),
					'moved'   => $moved,
				),
				'setting'
			);
		}
		self::register();
		return array(
			'stages' => self::for_js(),
			'moved'  => $moved,
		);
	}

	/**
	 * A new status key from a label.
	 *
	 * @param string $label Label.
	 * @param array  $seen  Keys in use.
	 * @return string
	 */
	private static function new_key( $label, $seen ) {
		$base = substr( 'lkbp_' . str_replace( '-', '_', sanitize_title( remove_accents( $label ) ) ), 0, 18 );
		$base = rtrim( $base, '_' );
		if ( 'lkbp' === $base || 'lkbp_' === $base ) {
			$base = 'lkbp_s' . substr( md5( $label ), 0, 6 );
		}
		$key = $base;
		$i   = 2;
		while ( isset( $seen[ $key ] ) || ( get_post_status_object( $key ) && ! self::is_custom( $key ) ) ) {
			$key = substr( $base, 0, 17 ) . $i;
			++$i;
		}
		return $key;
	}
}
