<?php
/**
 * Post groups: series, campaigns and collections (taxonomy "lekhana_group"). Series have an order
 * ("Part 2 of 5") and a navigation box on the site. A screen lists the groups, adds and removes posts
 * and sets the order by drag and drop.
 *
 * Term meta: _lkbp_type (series, campaign or collection).
 * Post meta: _lkbp_series_order (position inside its series, 1, 2, 3…).
 * Option:    lkbp_groups ( box => top | bottom | none ).
 * API:       LKBP_Groups::create( $name, $type, $post_ids ), ::posts( $term_id, $published_only ),
 *            ::set_posts( $term_id, $ids ), ::series_of( $post_id ), ::box( $post ).
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Groups.
 */
class LKBP_Groups {

	const TAX    = 'lekhana_group';
	const SLUG   = 'lekhana-groups';
	const ORDER  = '_lkbp_series_order';
	const OPTION = 'lkbp_groups';

	/**
	 * Posts whose series box was already printed on this page.
	 *
	 * @var array
	 */
	private static $printed = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 9 );
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'admin_post_lkbp_groups_settings', array( __CLASS__, 'save_settings' ) );
		add_action( 'set_object_terms', array( __CLASS__, 'on_terms' ), 10, 6 );
		add_filter( 'lekhana_article_parts', array( __CLASS__, 'article_parts' ) );
		add_filter( 'the_content', array( __CLASS__, 'content_box' ), 20 );
		add_filter( 'manage_edit-' . self::TAX . '_columns', array( __CLASS__, 'term_columns' ) );
		add_filter( 'manage_' . self::TAX . '_custom_column', array( __CLASS__, 'term_column' ), 10, 3 );
	}

	/**
	 * Group types.
	 *
	 * @return array key => label
	 */
	public static function types() {
		return array(
			'series'     => __( 'Series', 'lekhana-blogger-pro' ),
			'campaign'   => __( 'Campaign', 'lekhana-blogger-pro' ),
			'collection' => __( 'Collection', 'lekhana-blogger-pro' ),
		);
	}

	/**
	 * Register the taxonomy.
	 */
	public static function register() {
		register_taxonomy(
			self::TAX,
			LKBP_Statuses::post_types(),
			array(
				'labels'            => array(
					'name'          => __( 'Series & collections', 'lekhana-blogger-pro' ),
					'singular_name' => __( 'Group', 'lekhana-blogger-pro' ),
					'search_items'  => __( 'Search groups', 'lekhana-blogger-pro' ),
					'all_items'     => __( 'All groups', 'lekhana-blogger-pro' ),
					'edit_item'     => __( 'Edit group', 'lekhana-blogger-pro' ),
					'add_new_item'  => __( 'Add a group', 'lekhana-blogger-pro' ),
					'menu_name'     => __( 'Series', 'lekhana-blogger-pro' ),
					'separate_items_with_commas' => __( 'Separate series, campaigns or collections with commas', 'lekhana-blogger-pro' ),
					'choose_from_most_used'      => __( 'Choose from the most used', 'lekhana-blogger-pro' ),
					'not_found'     => __( 'No groups found.', 'lekhana-blogger-pro' ),
				),
				'public'            => true,
				'hierarchical'      => false,
				'show_ui'           => true,
				'show_in_menu'      => false,
				'show_in_nav_menus' => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'show_tagcloud'     => false,
				'rewrite'           => array( 'slug' => 'series' ),
			)
		);
		register_term_meta(
			self::TAX,
			'_lkbp_type',
			array(
				'type'              => 'string',
				'single'            => true,
				'sanitize_callback' => array( __CLASS__, 'clean_type' ),
			)
		);
		// Pretty addresses for the new taxonomy: let the free plugin flush the rules once.
		if ( '1' !== get_option( 'lkbp_groups_rewrite' ) ) {
			update_option( 'lkbp_groups_rewrite', '1', false );
			update_option( 'lekhana_flush_rewrite', 1, false );
		}
	}

	/**
	 * A valid group type.
	 *
	 * @param string $type Type.
	 * @return string
	 */
	public static function clean_type( $type ) {
		return array_key_exists( $type, self::types() ) ? $type : 'series';
	}

	/**
	 * Type of a group.
	 *
	 * @param int $term_id Term.
	 * @return string
	 */
	public static function type( $term_id ) {
		return self::clean_type( (string) get_term_meta( $term_id, '_lkbp_type', true ) );
	}

	/**
	 * Create a group.
	 *
	 * @param string $name     Name.
	 * @param string $type     series, campaign or collection.
	 * @param int[]  $post_ids Posts, in order.
	 * @param string $desc     Description.
	 * @return int|WP_Error Term ID.
	 */
	public static function create( $name, $type = 'series', $post_ids = array(), $desc = '' ) {
		$res = wp_insert_term( $name, self::TAX, array( 'description' => $desc ) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$id = (int) $res['term_id'];
		update_term_meta( $id, '_lkbp_type', self::clean_type( $type ) );
		if ( $post_ids ) {
			self::set_posts( $id, $post_ids );
		}
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log(
				$id,
				'group_created',
				array(
					'name' => $name,
					'type' => $type,
				),
				'term'
			);
		}
		return $id;
	}

	/**
	 * Posts of a group in order.
	 *
	 * @param int  $term_id        Term.
	 * @param bool $published_only Only published posts.
	 * @return WP_Post[]
	 */
	public static function posts( $term_id, $published_only = false ) {
		$posts = get_posts(
			array(
				'post_type'        => LKBP_Statuses::post_types(),
				'post_status'      => $published_only ? array( 'publish' ) : array_keys( LKBP_Statuses::stages() ),
				'posts_per_page'   => 500,
				'no_found_rows'    => true,
				'suppress_filters' => false,
				'orderby'          => 'date',
				'order'            => 'ASC',
				'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- One group.
					array(
						'taxonomy' => self::TAX,
						'terms'    => (int) $term_id,
					),
				),
			)
		);
		usort(
			$posts,
			static function ( $a, $b ) {
				$oa = (int) get_post_meta( $a->ID, self::ORDER, true );
				$ob = (int) get_post_meta( $b->ID, self::ORDER, true );
				$oa = $oa ? $oa : PHP_INT_MAX;
				$ob = $ob ? $ob : PHP_INT_MAX;
				return $oa === $ob ? strcmp( $a->post_date, $b->post_date ) : $oa <=> $ob;
			}
		);
		return $posts;
	}

	/**
	 * Set the posts of a group, in this order (others are removed from the group).
	 *
	 * @param int   $term_id Term.
	 * @param int[] $ids     Post IDs in order.
	 */
	public static function set_posts( $term_id, $ids ) {
		$ids     = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
		$current = wp_list_pluck( self::posts( $term_id ), 'ID' );
		foreach ( array_diff( $current, $ids ) as $id ) {
			if ( current_user_can( 'edit_post', $id ) ) {
				wp_remove_object_terms( $id, (int) $term_id, self::TAX );
				delete_post_meta( $id, self::ORDER );
			}
		}
		$n = 0;
		foreach ( $ids as $id ) {
			if ( ! get_post( $id ) || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			++$n;
			if ( ! in_array( $id, $current, true ) ) {
				wp_add_object_terms( $id, (int) $term_id, self::TAX );
			}
			update_post_meta( $id, self::ORDER, $n );
		}
	}

	/**
	 * A post joined a group: put it at the end of the series if it has no place yet.
	 *
	 * @param int    $object_id Post.
	 * @param array  $terms     Terms.
	 * @param array  $tt_ids    Term taxonomy IDs.
	 * @param string $taxonomy  Taxonomy.
	 * @param bool   $append    Append.
	 * @param array  $old       Old tt IDs.
	 */
	public static function on_terms( $object_id, $terms, $tt_ids, $taxonomy, $append, $old ) {
		if ( self::TAX !== $taxonomy || get_post_meta( $object_id, self::ORDER, true ) ) {
			return;
		}
		$added = array_diff( array_map( 'intval', $tt_ids ), array_map( 'intval', (array) $old ) );
		if ( ! $added ) {
			return;
		}
		$term = get_term_by( 'term_taxonomy_id', (int) reset( $added ), self::TAX );
		if ( ! $term ) {
			return;
		}
		$max = 0;
		foreach ( self::posts( $term->term_id ) as $p ) {
			$max = max( $max, (int) get_post_meta( $p->ID, self::ORDER, true ) );
		}
		update_post_meta( $object_id, self::ORDER, $max + 1 );
	}

	/**
	 * Series a post belongs to.
	 *
	 * @param int $post_id Post.
	 * @return WP_Term[]
	 */
	public static function series_of( $post_id ) {
		$terms = get_the_terms( $post_id, self::TAX );
		$out   = array();
		foreach ( is_array( $terms ) ? $terms : array() as $t ) {
			if ( 'series' === self::type( $t->term_id ) ) {
				$out[] = $t;
			}
		}
		return $out;
	}

	/**
	 * Settings.
	 *
	 * @return array
	 */
	public static function settings() {
		$s = get_option( self::OPTION, array() );
		return wp_parse_args(
			is_array( $s ) ? $s : array(),
			array( 'box' => 'top' )
		);
	}

	/**
	 * The series navigation box for a post.
	 *
	 * @param WP_Post|int $post Post.
	 * @return string HTML ('' when the post is in no series).
	 */
	public static function box( $post ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return '';
		}
		$html = '';
		foreach ( self::series_of( $post->ID ) as $term ) {
			$posts = self::posts( $term->term_id, true );
			$ids   = wp_list_pluck( $posts, 'ID' );
			$pos   = array_search( $post->ID, $ids, true );
			if ( false === $pos || count( $posts ) < 2 ) {
				continue;
			}
			$total = count( $posts );
			$items = '';
			foreach ( $posts as $i => $p ) {
				$title  = get_the_title( $p );
				$items .= $p->ID === $post->ID
					? '<li class="is-current" aria-current="page">' . esc_html( $title ) . '</li>'
					: '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $title ) . '</a></li>';
			}
			$prev = $pos > 0 ? $posts[ $pos - 1 ] : null;
			$next = $pos < $total - 1 ? $posts[ $pos + 1 ] : null;
			$list = '<ol>' . $items . '</ol>';
			if ( $total > 6 ) {
				$list = '<details><summary>' . esc_html__( 'All parts', 'lekhana-blogger-pro' ) . '</summary>' . $list . '</details>';
			}
			$html .= '<nav class="lkbp-series" aria-label="' . esc_attr( $term->name ) . '">' .
				'<div class="lkbp-series__head"><div><span class="lkbp-series__label">' . esc_html__( 'Series', 'lekhana-blogger-pro' ) . '</span>' .
				'<p class="lkbp-series__name"><a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a></p></div>' .
				/* translators: 1: position, 2: number of parts. */
				'<span class="lkbp-series__part">' . esc_html( sprintf( __( 'Part %1$d of %2$d', 'lekhana-blogger-pro' ), $pos + 1, $total ) ) . '</span></div>' .
				$list .
				'<div class="lkbp-series__nav">' .
				( $prev ? '<a rel="prev" href="' . esc_url( get_permalink( $prev ) ) . '">&larr; ' . esc_html( get_the_title( $prev ) ) . '</a>' : '<span></span>' ) .
				( $next ? '<a rel="next" href="' . esc_url( get_permalink( $next ) ) . '">' . esc_html( get_the_title( $next ) ) . ' &rarr;</a>' : '' ) .
				'</div></nav>';
		}
		if ( '' !== $html ) {
			self::$printed[ $post->ID ] = true;
			wp_enqueue_style( 'lkbp-editorial-front', LKBP_URL . 'assets/css/editorial-front.css', array(), lkbp_asset_version( 'assets/css/editorial-front.css' ) );
		}
		/**
		 * Series navigation box.
		 *
		 * @param string  $html HTML.
		 * @param WP_Post $post Post.
		 */
		return apply_filters( 'lkbp_series_box', $html, $post );
	}

	/**
	 * Article part "series" for Lekhana layouts and the builder.
	 *
	 * @param array $parts Parts.
	 * @return array
	 */
	public static function article_parts( $parts ) {
		$parts['series'] = static function ( $post ) {
			return self::box( $post );
		};
		return $parts;
	}

	/**
	 * Add the box to the article text (any theme or layout), unless a layout already printed it.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function content_box( $content ) {
		$s = self::settings();
		if ( 'none' === $s['box'] || is_admin() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$post = get_post();
		if ( ! $post || ! empty( self::$printed[ $post->ID ] ) || ! in_array( $post->post_type, LKBP_Statuses::post_types(), true ) ) {
			return $content;
		}
		$box = self::box( $post );
		if ( '' === $box ) {
			return $content;
		}
		return 'bottom' === $s['box'] ? $content . $box : $box . $content;
	}

	/**
	 * Type column on the term list.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function term_columns( $cols ) {
		$cols['lkbp_type'] = __( 'Type', 'lekhana-blogger-pro' );
		return $cols;
	}

	/**
	 * Type column content.
	 *
	 * @param string $out     Output.
	 * @param string $col     Column.
	 * @param int    $term_id Term.
	 * @return string
	 */
	public static function term_column( $out, $col, $term_id ) {
		if ( 'lkbp_type' === $col ) {
			$types = self::types();
			return esc_html( $types[ self::type( $term_id ) ] );
		}
		return $out;
	}

	// ---------------------------------------------------------------------------------------------
	// Screen.
	// ---------------------------------------------------------------------------------------------

	/**
	 * Screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( self::SLUG, __( 'Series and collections', 'lekhana-blogger-pro' ), __( 'Series', 'lekhana-blogger-pro' ), '', array( __CLASS__, 'page' ), 24 );
	}

	/**
	 * Scripts.
	 */
	public static function assets() {
		if ( ! Lekhana_Admin::is_screen( self::SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'lkbp-editorial', LKBP_URL . 'assets/css/editorial.css', array( 'lekhana-admin' ), lkbp_asset_version( 'assets/css/editorial.css' ) );
		wp_enqueue_script( 'lkbp-drag', LKBP_URL . 'assets/js/editorial-drag.js', array(), lkbp_asset_version( 'assets/js/editorial-drag.js' ), true );
		wp_enqueue_script( 'lkbp-editorial-groups', LKBP_URL . 'assets/js/editorial-groups.js', array( 'lekhana-admin', 'lkbp-drag', 'wp-i18n' ), lkbp_asset_version( 'assets/js/editorial-groups.js' ), true );
		wp_set_script_translations( 'lkbp-editorial-groups', 'lekhana-blogger-pro' );
		wp_localize_script(
			'lkbp-editorial-groups',
			'lkbpGroups',
			array(
				'rest'  => esc_url_raw( rest_url( 'lkbp/v1/' ) ),
				'types' => self::types(),
			)
		);
	}

	/**
	 * The screen (lists are drawn by editorial-groups.js).
	 */
	public static function page() {
		$s = self::settings();
		?>
		<div class="wrap lekhana-wrap lkbp-groups-wrap">
			<?php Lekhana_Admin::header( __( 'Series and collections', 'lekhana-blogger-pro' ), __( 'Group posts into series (read in order), campaigns and collections. Drag posts to set the order of a series.', 'lekhana-blogger-pro' ) ); ?>
			<div class="lkbp-groups">
				<div class="lekhana-card lkbp-groups__list">
					<h2><?php esc_html_e( 'Groups', 'lekhana-blogger-pro' ); ?></h2>
					<div class="lekhana-tabs lkbp-group-tabs" role="tablist">
						<button type="button" class="is-active" data-type=""><?php esc_html_e( 'All', 'lekhana-blogger-pro' ); ?></button>
						<?php foreach ( self::types() as $k => $label ) : ?>
							<button type="button" data-type="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></button>
						<?php endforeach; ?>
					</div>
					<ul class="lkbp-group-items"></ul>
					<form class="lkbp-group-new">
						<h3><?php esc_html_e( 'New group', 'lekhana-blogger-pro' ); ?></h3>
						<p><label class="screen-reader-text" for="lkbp-g-name"><?php esc_html_e( 'Name', 'lekhana-blogger-pro' ); ?></label><input type="text" id="lkbp-g-name" class="widefat" placeholder="<?php esc_attr_e( 'Name, for example “Beginner’s guide”', 'lekhana-blogger-pro' ); ?>" required /></p>
						<p class="lekhana-row">
							<label class="screen-reader-text" for="lkbp-g-type"><?php esc_html_e( 'Type', 'lekhana-blogger-pro' ); ?></label>
							<select id="lkbp-g-type">
								<?php foreach ( self::types() as $k => $label ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Create', 'lekhana-blogger-pro' ); ?></button>
						</p>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="lkbp-group-settings">
						<?php wp_nonce_field( 'lkbp_groups_settings' ); ?>
						<input type="hidden" name="action" value="lkbp_groups_settings" />
						<h3><?php esc_html_e( 'Series box on articles', 'lekhana-blogger-pro' ); ?></h3>
						<p class="lekhana-help"><?php esc_html_e( 'Readers see “Part 2 of 5” with links to every part.', 'lekhana-blogger-pro' ); ?></p>
						<p class="lekhana-row">
							<label class="screen-reader-text" for="lkbp-g-box"><?php esc_html_e( 'Where', 'lekhana-blogger-pro' ); ?></label>
							<select id="lkbp-g-box" name="box">
								<option value="top" <?php selected( 'top', $s['box'] ); ?>><?php esc_html_e( 'Above the article text', 'lekhana-blogger-pro' ); ?></option>
								<option value="bottom" <?php selected( 'bottom', $s['box'] ); ?>><?php esc_html_e( 'Below the article text', 'lekhana-blogger-pro' ); ?></option>
								<option value="none" <?php selected( 'none', $s['box'] ); ?>><?php esc_html_e( 'Only where a layout places it', 'lekhana-blogger-pro' ); ?></option>
							</select>
							<button type="submit" class="button"><?php esc_html_e( 'Save', 'lekhana-blogger-pro' ); ?></button>
						</p>
					</form>
				</div>
				<div class="lekhana-card lkbp-groups__detail">
					<div class="lekhana-empty lkbp-group-empty"><span class="dashicons dashicons-index-card" aria-hidden="true"></span><p><?php esc_html_e( 'Choose a group on the left, or create one.', 'lekhana-blogger-pro' ); ?></p></div>
					<div class="lkbp-group-edit" hidden>
						<div class="lkbp-form-row">
							<p><label class="lekhana-label" for="lkbp-ge-name"><?php esc_html_e( 'Name', 'lekhana-blogger-pro' ); ?></label><br /><input type="text" id="lkbp-ge-name" /></p>
							<p><label class="lekhana-label" for="lkbp-ge-type"><?php esc_html_e( 'Type', 'lekhana-blogger-pro' ); ?></label><br />
								<select id="lkbp-ge-type">
									<?php foreach ( self::types() as $k => $label ) : ?>
										<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
						</div>
						<p><label class="lekhana-label" for="lkbp-ge-desc"><?php esc_html_e( 'Description', 'lekhana-blogger-pro' ); ?></label><br /><textarea id="lkbp-ge-desc" rows="2" class="widefat"></textarea></p>
						<h3><?php esc_html_e( 'Posts', 'lekhana-blogger-pro' ); ?> <span class="lekhana-muted lkbp-ge-count"></span></h3>
						<ol class="lkbp-sort-list lkbp-ge-posts"></ol>
						<div class="lkbp-user-pick lkbp-ge-add">
							<label class="screen-reader-text" for="lkbp-ge-search"><?php esc_html_e( 'Add posts', 'lekhana-blogger-pro' ); ?></label>
							<input type="search" id="lkbp-ge-search" placeholder="<?php esc_attr_e( 'Search posts to add…', 'lekhana-blogger-pro' ); ?>" autocomplete="off" />
							<ul class="lkbp-user-results lkbp-ge-results"></ul>
						</div>
						<p class="lekhana-row" style="justify-content:space-between;margin-top:16px">
							<span class="lekhana-row">
								<button type="button" class="button button-primary lkbp-ge-save"><?php esc_html_e( 'Save group', 'lekhana-blogger-pro' ); ?></button>
								<a class="button lkbp-ge-view" target="_blank" rel="noopener"><?php esc_html_e( 'View on site', 'lekhana-blogger-pro' ); ?></a>
							</span>
							<button type="button" class="button-link lkbp-ge-delete" style="color:#b42318"><?php esc_html_e( 'Delete group', 'lekhana-blogger-pro' ); ?></button>
						</p>
						<p class="lekhana-help"><?php esc_html_e( 'Deleting a group keeps its posts; they just leave the group.', 'lekhana-blogger-pro' ); ?></p>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * REST routes.
	 */
	public static function routes() {
		$can = static function () {
			return current_user_can( 'edit_posts' );
		};
		$man = static function () {
			return current_user_can( 'manage_categories' ) || current_user_can( 'edit_others_posts' );
		};
		register_rest_route(
			'lkbp/v1',
			'/groups',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'rest_list' ),
					'permission_callback' => $can,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_create' ),
					'permission_callback' => $man,
				),
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/groups/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'rest_get' ),
					'permission_callback' => $can,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_update' ),
					'permission_callback' => $man,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'rest_delete' ),
					'permission_callback' => $man,
				),
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/groups/find-posts',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_find' ),
				'permission_callback' => $can,
			)
		);
	}

	/**
	 * Save the box setting.
	 */
	public static function save_settings() {
		if ( ! current_user_can( Lekhana_Admin::cap() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lekhana-blogger-pro' ) );
		}
		check_admin_referer( 'lkbp_groups_settings' );
		$box = isset( $_POST['box'] ) ? sanitize_key( wp_unslash( $_POST['box'] ) ) : 'top';
		update_option( self::OPTION, array( 'box' => in_array( $box, array( 'top', 'bottom', 'none' ), true ) ? $box : 'top' ), false );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '&lekhana_msg=saved' ) );
		exit;
	}

	/**
	 * One group for the browser.
	 *
	 * @param WP_Term $t Term.
	 * @return array
	 */
	private static function group( $t ) {
		return array(
			'id'          => (int) $t->term_id,
			'name'        => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
			'type'        => self::type( $t->term_id ),
			'description' => $t->description,
			'count'       => (int) $t->count,
			'link'        => get_term_link( $t ),
		);
	}

	/**
	 * A post row for the browser.
	 *
	 * @param WP_Post $p Post.
	 * @return array
	 */
	private static function post_row( $p ) {
		return array(
			'id'     => (int) $p->ID,
			'title'  => '' === $p->post_title ? __( '(no title)', 'lekhana-blogger-pro' ) : html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
			'status' => LKBP_Statuses::label( $p->post_status ),
			'color'  => LKBP_Statuses::color( $p->post_status ),
			'date'   => mysql2date( get_option( 'date_format' ), $p->post_date ),
			'edit'   => get_edit_post_link( $p->ID, 'raw' ),
		);
	}

	/**
	 * GET /groups.
	 *
	 * @return array
	 */
	public static function rest_list() {
		$terms = get_terms(
			array(
				'taxonomy'   => self::TAX,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		$out   = array();
		foreach ( is_array( $terms ) ? $terms : array() as $t ) {
			$out[] = self::group( $t );
		}
		return array( 'groups' => $out );
	}

	/**
	 * POST /groups { name, type, description }.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_create( $req ) {
		$name = trim( sanitize_text_field( (string) $req->get_param( 'name' ) ) );
		if ( '' === $name ) {
			return new WP_Error( 'lkbp_name', __( 'Please give the group a name.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		$id = self::create( $name, sanitize_key( (string) $req->get_param( 'type' ) ), array(), sanitize_textarea_field( (string) $req->get_param( 'description' ) ) );
		if ( is_wp_error( $id ) ) {
			$id->add_data( array( 'status' => 400 ) );
			return $id;
		}
		return array( 'group' => self::group( get_term( $id, self::TAX ) ) );
	}

	/**
	 * GET /groups/{id}.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_get( $req ) {
		$t = get_term( (int) $req['id'], self::TAX );
		if ( ! $t || is_wp_error( $t ) ) {
			return new WP_Error( 'lkbp_group', __( 'That group was not found.', 'lekhana-blogger-pro' ), array( 'status' => 404 ) );
		}
		$rows = array();
		foreach ( self::posts( $t->term_id ) as $p ) {
			$rows[] = self::post_row( $p );
		}
		return array(
			'group' => self::group( $t ),
			'posts' => $rows,
		);
	}

	/**
	 * POST /groups/{id} { name, type, description, posts: [ids in order] }.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_update( $req ) {
		$id = (int) $req['id'];
		$t  = get_term( $id, self::TAX );
		if ( ! $t || is_wp_error( $t ) ) {
			return new WP_Error( 'lkbp_group', __( 'That group was not found.', 'lekhana-blogger-pro' ), array( 'status' => 404 ) );
		}
		$args = array();
		if ( null !== $req->get_param( 'name' ) && '' !== trim( (string) $req->get_param( 'name' ) ) ) {
			$args['name'] = sanitize_text_field( (string) $req->get_param( 'name' ) );
		}
		if ( null !== $req->get_param( 'description' ) ) {
			$args['description'] = sanitize_textarea_field( (string) $req->get_param( 'description' ) );
		}
		if ( $args ) {
			$res = wp_update_term( $id, self::TAX, $args );
			if ( is_wp_error( $res ) ) {
				$res->add_data( array( 'status' => 400 ) );
				return $res;
			}
		}
		if ( null !== $req->get_param( 'type' ) ) {
			update_term_meta( $id, '_lkbp_type', self::clean_type( sanitize_key( (string) $req->get_param( 'type' ) ) ) );
		}
		if ( is_array( $req->get_param( 'posts' ) ) ) {
			self::set_posts( $id, $req->get_param( 'posts' ) );
		}
		clean_term_cache( $id, self::TAX );
		return self::rest_get( $req );
	}

	/**
	 * DELETE /groups/{id}.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_delete( $req ) {
		$id = (int) $req['id'];
		foreach ( self::posts( $id ) as $p ) {
			delete_post_meta( $p->ID, self::ORDER );
		}
		$res = wp_delete_term( $id, self::TAX );
		if ( is_wp_error( $res ) || ! $res ) {
			return new WP_Error( 'lkbp_group', __( 'That group could not be deleted.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		return array( 'deleted' => true );
	}

	/**
	 * GET /groups/find-posts?search=.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_find( $req ) {
		$search = trim( sanitize_text_field( (string) $req->get_param( 'search' ) ) );
		$posts  = get_posts(
			array(
				'post_type'        => LKBP_Statuses::post_types(),
				'post_status'      => array_keys( LKBP_Statuses::stages() ),
				's'                => $search,
				'posts_per_page'   => 15,
				'suppress_filters' => false,
				'orderby'          => '' === $search ? 'modified' : 'relevance',
			)
		);
		$out    = array();
		foreach ( $posts as $p ) {
			$out[] = self::post_row( $p );
		}
		return array( 'posts' => $out );
	}
}
