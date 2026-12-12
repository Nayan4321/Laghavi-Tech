<?php
/**
 * Shared helpers for the post widgets (query controls and query building) and the
 * front-end requests they need: "load more" / category filter (REST, read-only) and the
 * login / register form (POST handler with nonce, honeypot and an IP rate limit).
 *
 * The helpers are always available to the widgets (they require this file). The hooks are
 * only added when the extension is on (init()).
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

/**
 * Post widget helpers and request handlers.
 */
class LGAE_Posts_Requests {

	const REST_NS = 'lgae/v1';

	/**
	 * Widgets that may be asked for another page of posts.
	 */
	const PAGED_WIDGETS = array( 'lgae-post-grid', 'lgae-post-timeline' );

	/**
	 * Failed attempts allowed per IP address in RATE_WINDOW seconds.
	 */
	const RATE_LIMIT  = 5;
	const RATE_WINDOW = 900;

	/**
	 * Whether the hooks are on.
	 *
	 * @var bool
	 */
	private static $active = false;

	/**
	 * Hooks (called by the extension loader when this extension is on).
	 */
	public static function init() {
		self::$active = true;
		add_action( 'rest_api_init', array( __CLASS__, 'rest_routes' ) );
		add_action( 'wp_loaded', array( __CLASS__, 'handle_auth' ) );
	}

	/**
	 * Whether load more / filters / the login handler are available.
	 *
	 * @return bool
	 */
	public static function active() {
		return self::$active;
	}

	/* ---------- Query controls ---------- */

	/**
	 * Public post types.
	 *
	 * @return array name => label
	 */
	public static function post_types() {
		$out = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $name => $obj ) {
			if ( in_array( $name, array( 'attachment', 'elementor_library', 'e-landing-page' ), true ) ) {
				continue;
			}
			$out[ $name ] = $obj->labels->name;
		}
		return $out;
	}

	/**
	 * Terms of a taxonomy for a select box.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @return array term_id => name
	 */
	public static function term_options( $taxonomy ) {
		$out = array();
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return $out;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'number'     => 300,
			)
		);
		if ( is_wp_error( $terms ) ) {
			return $out;
		}
		foreach ( $terms as $t ) {
			$out[ (string) $t->term_id ] = $t->name;
		}
		return $out;
	}

	/**
	 * Public taxonomies with a label.
	 *
	 * @return array name => label
	 */
	public static function taxonomies() {
		$out = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $name => $obj ) {
			if ( 'post_format' === $name ) {
				continue;
			}
			$out[ $name ] = $obj->labels->name;
		}
		return $out;
	}

	/**
	 * People who can write posts.
	 *
	 * @return array ID => name
	 */
	public static function author_options() {
		$out   = array();
		$users = get_users(
			array(
				'capability' => array( 'edit_posts' ),
				'number'     => 200,
				'fields'     => array( 'ID', 'display_name' ),
			)
		);
		foreach ( $users as $u ) {
			$out[ (string) $u->ID ] = $u->display_name;
		}
		return $out;
	}

	/**
	 * Add the "Query" section to a widget.
	 *
	 * @param \Elementor\Widget_Base $w        Widget.
	 * @param int                    $per_page Default posts per page.
	 */
	public static function add_query_controls( $w, $per_page = 6 ) {
		$w->start_controls_section( 'section_query', array( 'label' => __( 'Query', 'laghavi-addons-for-elementor' ) ) );
		$w->add_control(
			'post_type',
			array(
				'label'   => __( 'Show', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'post',
				'options' => self::post_types(),
			)
		);
		$w->add_control(
			'q_categories',
			array(
				'label'       => __( 'Categories', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => self::term_options( 'category' ),
				'description' => __( 'Leave empty for all.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'post_type' => 'post' ),
			)
		);
		$w->add_control(
			'q_tags',
			array(
				'label'       => __( 'Tags', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => self::term_options( 'post_tag' ),
				'condition'   => array( 'post_type' => 'post' ),
			)
		);
		$w->add_control(
			'q_taxonomy',
			array(
				'label'     => __( 'Filter by taxonomy', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array( '' => __( 'None', 'laghavi-addons-for-elementor' ) ) + self::taxonomies(),
				'condition' => array( 'post_type!' => 'post' ),
			)
		);
		$w->add_control(
			'q_terms',
			array(
				'label'       => __( 'Term IDs or slugs', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '12, shoes, 31',
				'label_block' => true,
				'condition'   => array(
					'post_type!'  => 'post',
					'q_taxonomy!' => '',
				),
			)
		);
		$w->add_control(
			'q_authors',
			array(
				'label'       => __( 'Authors', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => self::author_options(),
			)
		);
		$w->add_control(
			'q_include',
			array(
				'label'       => __( 'Only these post IDs', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '12, 45, 78',
				'label_block' => true,
			)
		);
		$w->add_control(
			'q_exclude',
			array(
				'label'       => __( 'Leave out these post IDs', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '12, 45, 78',
				'label_block' => true,
			)
		);
		$w->add_control(
			'q_exclude_current',
			array(
				'label'        => __( 'Leave out the post being viewed', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$w->add_control(
			'per_page',
			array(
				'label'   => __( 'Posts per page', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 100,
				'default' => $per_page,
			)
		);
		$w->add_control(
			'q_offset',
			array(
				'label'   => __( 'Skip the first', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 100,
				'default' => 0,
			)
		);
		$w->add_control(
			'q_orderby',
			array(
				'label'   => __( 'Order by', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'date',
				'options' => array(
					'date'          => __( 'Date', 'laghavi-addons-for-elementor' ),
					'modified'      => __( 'Last updated', 'laghavi-addons-for-elementor' ),
					'title'         => __( 'Title', 'laghavi-addons-for-elementor' ),
					'comment_count' => __( 'Number of comments', 'laghavi-addons-for-elementor' ),
					'menu_order'    => __( 'Menu order', 'laghavi-addons-for-elementor' ),
					'rand'          => __( 'Random', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$w->add_control(
			'q_order',
			array(
				'label'   => __( 'Order', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'DESC',
				'options' => array(
					'DESC' => __( 'Newest / Z–A first', 'laghavi-addons-for-elementor' ),
					'ASC'  => __( 'Oldest / A–Z first', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$w->add_control(
			'q_sticky',
			array(
				'label'        => __( 'Sticky posts first', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'condition'    => array( 'post_type' => 'post' ),
			)
		);
		$w->end_controls_section();
	}

	/**
	 * Comma separated numbers to an array of IDs.
	 *
	 * @param mixed $v Value.
	 * @return int[]
	 */
	public static function ids( $v ) {
		if ( is_array( $v ) ) {
			return array_values( array_filter( array_map( 'absint', $v ) ) );
		}
		return array_values( array_filter( array_map( 'absint', explode( ',', (string) $v ) ) ) );
	}

	/**
	 * WP_Query arguments from the widget settings.
	 *
	 * @param array $s    Settings.
	 * @param int   $page Page number (1 based).
	 * @param int   $term Extra category / term ID to narrow to (filter button), 0 for none.
	 * @return array
	 */
	public static function query_args( $s, $page = 1, $term = 0 ) {
		$types    = self::post_types();
		$type     = isset( $s['post_type'] ) && isset( $types[ $s['post_type'] ] ) ? $s['post_type'] : 'post';
		$per_page = isset( $s['per_page'] ) ? max( 1, min( 100, absint( $s['per_page'] ) ) ) : 6;
		$offset   = isset( $s['q_offset'] ) ? min( 100, absint( $s['q_offset'] ) ) : 0;
		$orderby  = isset( $s['q_orderby'] ) && in_array( $s['q_orderby'], array( 'date', 'modified', 'title', 'comment_count', 'menu_order', 'rand' ), true ) ? $s['q_orderby'] : 'date';
		$page     = max( 1, absint( $page ) );
		$args     = array(
			'post_type'           => $type,
			'post_status'         => 'publish',
			'posts_per_page'      => $per_page,
			'orderby'             => $orderby,
			'order'               => isset( $s['q_order'] ) && 'ASC' === $s['q_order'] ? 'ASC' : 'DESC',
			'ignore_sticky_posts' => ! ( 'post' === $type && ! empty( $s['q_sticky'] ) && 1 === $page ),
			'no_found_rows'       => false,
			'has_password'        => false,
		);
		// Offset and paging do not mix in WP_Query, so work it out ourselves.
		if ( $offset ) {
			$args['offset'] = $offset + ( $page - 1 ) * $per_page;
		} else {
			$args['paged'] = $page;
		}
		if ( 'post' === $type ) {
			$cats = self::ids( isset( $s['q_categories'] ) ? $s['q_categories'] : array() );
			$tags = self::ids( isset( $s['q_tags'] ) ? $s['q_tags'] : array() );
			if ( $cats ) {
				$args['category__in'] = $cats;
			}
			if ( $tags ) {
				$args['tag__in'] = $tags;
			}
		} elseif ( ! empty( $s['q_taxonomy'] ) && taxonomy_exists( $s['q_taxonomy'] ) && ! empty( $s['q_terms'] ) ) {
			$ids   = array();
			$slugs = array();
			foreach ( explode( ',', (string) $s['q_terms'] ) as $t ) {
				$t = trim( $t );
				if ( ctype_digit( $t ) ) {
					$ids[] = (int) $t;
				} elseif ( '' !== $t ) {
					$slugs[] = sanitize_title( $t );
				}
			}
			$tax = array( 'relation' => 'OR' );
			if ( $ids ) {
				$tax[] = array(
					'taxonomy' => $s['q_taxonomy'],
					'field'    => 'term_id',
					'terms'    => $ids,
				);
			}
			if ( $slugs ) {
				$tax[] = array(
					'taxonomy' => $s['q_taxonomy'],
					'field'    => 'slug',
					'terms'    => $slugs,
				);
			}
			$args['tax_query'] = array( $tax ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Needed to filter by the chosen terms.
		}
		if ( $term ) {
			$t = get_term( $term );
			if ( $t && ! is_wp_error( $t ) ) {
				$args['tax_query']   = isset( $args['tax_query'] ) ? $args['tax_query'] : array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Filter button.
				$args['tax_query'][] = array(
					'taxonomy' => $t->taxonomy,
					'field'    => 'term_id',
					'terms'    => array( (int) $t->term_id ),
				);
				if ( isset( $args['tax_query'][0]['relation'] ) || count( $args['tax_query'] ) > 1 ) {
					$args['tax_query']['relation'] = 'AND';
				}
			}
		}
		$authors = self::ids( isset( $s['q_authors'] ) ? $s['q_authors'] : array() );
		if ( $authors ) {
			$args['author__in'] = $authors;
		}
		$include = self::ids( isset( $s['q_include'] ) ? $s['q_include'] : '' );
		if ( $include ) {
			$args['post__in'] = $include;
		}
		$exclude = self::ids( isset( $s['q_exclude'] ) ? $s['q_exclude'] : '' );
		if ( ! empty( $s['q_exclude_current'] ) && isset( $s['_lgae_current'] ) && $s['_lgae_current'] ) {
			$exclude[] = (int) $s['_lgae_current'];
		}
		if ( $exclude ) {
			$args['post__not_in'] = array_values( array_unique( $exclude ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Small list chosen by the site owner.
		}
		return apply_filters( 'lgae_posts_query_args', $args, $s );
	}

	/**
	 * Number of pages for a query, taking "skip the first" into account.
	 *
	 * @param WP_Query $q Query.
	 * @param array    $s Settings.
	 * @return int
	 */
	public static function max_pages( $q, $s ) {
		$per    = max( 1, (int) $q->get( 'posts_per_page' ) );
		$offset = isset( $s['q_offset'] ) ? min( 100, absint( $s['q_offset'] ) ) : 0;
		return (int) max( 0, ceil( max( 0, (int) $q->found_posts - $offset ) / $per ) );
	}

	/**
	 * Short plain text for a post.
	 *
	 * @param WP_Post $p     Post.
	 * @param int     $words Words.
	 * @return string
	 */
	public static function excerpt( $p, $words ) {
		$text = has_excerpt( $p ) ? $p->post_excerpt : $p->post_content;
		$text = wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $text ) ) );
		return wp_trim_words( $text, $words, '…' );
	}

	/**
	 * ID of the post being viewed (to leave out), 0 if none.
	 *
	 * @return int
	 */
	public static function current_post_id() {
		return is_singular() ? (int) get_queried_object_id() : 0;
	}

	/**
	 * ID of the Elementor document that holds the widget being rendered.
	 *
	 * @return int
	 */
	public static function document_id() {
		if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->documents ) {
			$doc = \Elementor\Plugin::$instance->documents->get_current();
			if ( $doc ) {
				return (int) $doc->get_main_id();
			}
		}
		return (int) get_the_ID();
	}

	/**
	 * Page number asked for in the address for one widget (link fallback for pagination).
	 *
	 * @param string $id Widget ID.
	 * @return int
	 */
	public static function url_page( $id ) {
		$key = 'lgae-page-' . $id;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only page number.
		return isset( $_GET[ $key ] ) ? max( 1, min( 1000, absint( wp_unslash( $_GET[ $key ] ) ) ) ) : 1;
	}

	/**
	 * Filter term asked for in the address for one widget (link fallback for the filter).
	 *
	 * @param string $id Widget ID.
	 * @return int
	 */
	public static function url_term( $id ) {
		$key = 'lgae-term-' . $id;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only term ID.
		return isset( $_GET[ $key ] ) ? absint( wp_unslash( $_GET[ $key ] ) ) : 0;
	}

	/* ---------- REST: another page of posts ---------- */

	/**
	 * Routes.
	 */
	public static function rest_routes() {
		register_rest_route(
			self::REST_NS,
			'/posts',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_posts' ),
				// Public and read-only: it only returns published posts the widget already shows.
				'permission_callback' => '__return_true',
				'args'                => array(
					'doc'  => array(
						'type'              => 'integer',
						'required'          => true,
						'minimum'           => 1,
						'validate_callback' => 'rest_validate_request_arg',
						'sanitize_callback' => 'absint',
					),
					'el'   => array(
						'type'              => 'string',
						'required'          => true,
						'pattern'           => '^[a-z0-9]{1,16}$',
						'validate_callback' => 'rest_validate_request_arg',
						'sanitize_callback' => 'sanitize_key',
					),
					'page' => array(
						'type'              => 'integer',
						'default'           => 1,
						'minimum'           => 1,
						'maximum'           => 1000,
						'validate_callback' => 'rest_validate_request_arg',
						'sanitize_callback' => 'absint',
					),
					'term' => array(
						'type'              => 'integer',
						'default'           => 0,
						'minimum'           => 0,
						'validate_callback' => 'rest_validate_request_arg',
						'sanitize_callback' => 'absint',
					),
					'cur'  => array(
						'type'              => 'integer',
						'default'           => 0,
						'minimum'           => 0,
						'validate_callback' => 'rest_validate_request_arg',
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Find an element by ID in Elementor data.
	 *
	 * @param array  $elements Elements.
	 * @param string $id       ID.
	 * @return array|null
	 */
	private static function find_element( $elements, $id ) {
		foreach ( (array) $elements as $el ) {
			if ( isset( $el['id'] ) && $el['id'] === $id ) {
				return $el;
			}
			if ( ! empty( $el['elements'] ) ) {
				$found = self::find_element( $el['elements'], $id );
				if ( $found ) {
					return $found;
				}
			}
		}
		return null;
	}

	/**
	 * Load a saved, public widget by document and element ID.
	 *
	 * @param int    $doc_id   Document (post) ID.
	 * @param string $el_id    Element ID.
	 * @param array  $allowed  Allowed widget types.
	 * @return \Elementor\Widget_Base|null
	 */
	public static function load_widget( $doc_id, $el_id, $allowed ) {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return null;
		}
		$post = get_post( $doc_id );
		if ( ! $post || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return null;
		}
		if ( 'elementor_library' !== $post->post_type && ! is_post_type_viewable( $post->post_type ) ) {
			return null;
		}
		$doc = \Elementor\Plugin::$instance->documents->get( $doc_id );
		if ( ! $doc ) {
			return null;
		}
		$data = self::find_element( $doc->get_json_meta( '_elementor_data' ), $el_id );
		if ( ! $data || empty( $data['widgetType'] ) || ! in_array( $data['widgetType'], $allowed, true ) ) {
			return null;
		}
		$widget = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $data );
		return $widget ? $widget : null;
	}

	/**
	 * Return one more page of posts as HTML.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_posts( $req ) {
		$widget = self::load_widget( (int) $req['doc'], (string) $req['el'], self::PAGED_WIDGETS );
		if ( ! $widget || ! method_exists( $widget, 'lgae_page' ) ) {
			return new WP_Error( 'lgae_not_found', __( 'Not found.', 'laghavi-addons-for-elementor' ), array( 'status' => 404 ) );
		}
		$out = $widget->lgae_page( (int) $req['page'], (int) $req['term'], (int) $req['cur'] );
		if ( null === $out ) {
			return new WP_Error( 'lgae_bad_term', __( 'Not found.', 'laghavi-addons-for-elementor' ), array( 'status' => 404 ) );
		}
		$res = new WP_REST_Response( $out );
		$res->header( 'Cache-Control', 'public, max-age=300' );
		return $res;
	}

	/* ---------- Login and registration ---------- */

	/**
	 * Visitor IP address (only REMOTE_ADDR: headers can be faked).
	 *
	 * @return string
	 */
	private static function ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	}

	/**
	 * Transient key for the rate limit.
	 *
	 * @return string
	 */
	private static function rate_key() {
		return 'lgae_auth_' . md5( self::ip() . wp_salt( 'nonce' ) );
	}

	/**
	 * Too many failed tries from this address?
	 *
	 * @return bool
	 */
	public static function rate_limited() {
		return (int) get_transient( self::rate_key() ) >= self::RATE_LIMIT;
	}

	/**
	 * Count a failed try.
	 */
	private static function rate_hit() {
		set_transient( self::rate_key(), (int) get_transient( self::rate_key() ) + 1, self::RATE_WINDOW );
	}

	/**
	 * Send the visitor back to the form with a message code.
	 *
	 * @param string $code     Message code.
	 * @param string $back     Page to go back to.
	 * @param string $el       Widget ID.
	 */
	private static function back( $code, $back, $el ) {
		$url = add_query_arg(
			array(
				'lgae-auth' => $code,
				'lgae-form' => $el,
			),
			$back
		);
		wp_safe_redirect( $url . '#lgae-auth-' . $el );
		exit;
	}

	/**
	 * Handle a login or registration form post.
	 */
	public static function handle_auth() {
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] || empty( $_POST['lgae_auth'] ) ) {
			return;
		}
		$action = sanitize_key( wp_unslash( $_POST['lgae_auth'] ) );
		$el     = isset( $_POST['lgae_el'] ) ? sanitize_key( wp_unslash( $_POST['lgae_el'] ) ) : '';
		$doc_id = isset( $_POST['lgae_doc'] ) ? absint( $_POST['lgae_doc'] ) : 0;
		// Page the form was on (checked to be on this site).
		$back = isset( $_POST['lgae_back'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['lgae_back'] ) ), home_url( '/' ) ) : home_url( '/' );
		$back = remove_query_arg( array( 'lgae-auth', 'lgae-form' ), $back );
		if ( ! in_array( $action, array( 'login', 'register' ), true ) || '' === $el ) {
			return;
		}
		if ( ! isset( $_POST['lgae_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lgae_nonce'] ) ), 'lgae_auth_' . $action . '_' . $el ) ) {
			self::back( 'expired', $back, $el );
		}
		// Honeypot: people never see or fill this field.
		if ( ! empty( $_POST['lgae_website'] ) ) {
			self::rate_hit();
			self::back( 'login' === $action ? 'login_failed' : 'reg_failed', $back, $el );
		}
		if ( self::rate_limited() ) {
			self::back( 'too_many', $back, $el );
		}
		$widget = self::load_widget( $doc_id, $el, array( 'lgae-login-register' ) );
		if ( ! $widget ) {
			self::back( 'expired', $back, $el );
		}
		$s = $widget->get_settings();
		if ( 'login' === $action ) {
			self::do_login( $s, $back, $el );
		}
		self::do_register( $s, $back, $el );
	}

	/**
	 * Where to go after logging in or registering.
	 *
	 * @param array  $s    Widget settings.
	 * @param string $back Form page.
	 * @return string
	 */
	private static function after_url( $s, $back ) {
		if ( isset( $s['redirect'] ) && 'custom' === $s['redirect'] && ! empty( $s['redirect_url']['url'] ) ) {
			return wp_validate_redirect( esc_url_raw( $s['redirect_url']['url'] ), $back );
		}
		if ( isset( $s['redirect'] ) && 'home' === $s['redirect'] ) {
			return home_url( '/' );
		}
		return $back;
	}

	/**
	 * Log in.
	 *
	 * @param array  $s    Settings.
	 * @param string $back Form page.
	 * @param string $el   Widget ID.
	 */
	private static function do_login( $s, $back, $el ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in handle_auth().
		$login = isset( $_POST['lgae_user'] ) ? sanitize_user( wp_unslash( $_POST['lgae_user'] ) ) : '';
		// Passwords are used as typed (WordPress does the same).
		$pass = isset( $_POST['lgae_pass'] ) ? (string) wp_unslash( $_POST['lgae_pass'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$keep = ! empty( $_POST['lgae_remember'] );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		if ( '' === $login || '' === $pass ) {
			self::back( 'login_failed', $back, $el );
		}
		if ( is_email( $login ) ) {
			$u = get_user_by( 'email', $login );
			if ( $u ) {
				$login = $u->user_login;
			}
		}
		$user = wp_signon(
			array(
				'user_login'    => $login,
				'user_password' => $pass,
				'remember'      => $keep,
			),
			is_ssl()
		);
		if ( is_wp_error( $user ) ) {
			self::rate_hit();
			self::back( 'login_failed', $back, $el );
		}
		wp_safe_redirect( self::after_url( $s, $back ) );
		exit;
	}

	/**
	 * Register.
	 *
	 * @param array  $s    Settings.
	 * @param string $back Form page.
	 * @param string $el   Widget ID.
	 */
	private static function do_register( $s, $back, $el ) {
		if ( ! get_option( 'users_can_register' ) || empty( $s['show_register'] ) ) {
			self::back( 'reg_closed', $back, $el );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in handle_auth().
		$email = isset( $_POST['lgae_email'] ) ? sanitize_email( wp_unslash( $_POST['lgae_email'] ) ) : '';
		$login = isset( $_POST['lgae_user'] ) ? sanitize_user( wp_unslash( $_POST['lgae_user'] ), true ) : '';
		$pass  = isset( $_POST['lgae_pass'] ) ? (string) wp_unslash( $_POST['lgae_pass'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Passwords are used as typed.
		$pass2 = isset( $_POST['lgae_pass2'] ) ? (string) wp_unslash( $_POST['lgae_pass2'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Passwords are used as typed.
		$terms = ! empty( $_POST['lgae_terms'] );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$own_pass = ! empty( $s['reg_password'] );
		if ( ! is_email( $email ) ) {
			self::rate_hit();
			self::back( 'reg_email', $back, $el );
		}
		if ( '' === $login ) {
			$login = sanitize_user( current( explode( '@', $email ) ), true );
		}
		if ( '' === $login || ! validate_username( $login ) ) {
			self::rate_hit();
			self::back( 'reg_failed', $back, $el );
		}
		if ( $own_pass && ( strlen( $pass ) < 8 || $pass !== $pass2 ) ) {
			self::back( 'reg_pass', $back, $el );
		}
		if ( ! empty( $s['reg_terms'] ) && ! $terms ) {
			self::back( 'reg_terms', $back, $el );
		}
		// Same message whether the name or the email is taken, so the form cannot be used to find accounts.
		if ( username_exists( $login ) || email_exists( $email ) ) {
			self::rate_hit();
			self::back( 'reg_failed', $back, $el );
		}
		// Core filter, so anti-spam plugins can check this registration too.
		$errors = apply_filters( 'registration_errors', new WP_Error(), $login, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
		if ( is_wp_error( $errors ) && $errors->has_errors() ) {
			self::rate_hit();
			self::back( 'reg_failed', $back, $el );
		}
		$id = wp_create_user( $login, $own_pass ? $pass : wp_generate_password( 24 ), $email );
		if ( is_wp_error( $id ) ) {
			self::back( 'reg_failed', $back, $el );
		}
		// wp_create_user() gives the site's default role. Make sure it never is a powerful one.
		$user = get_userdata( $id );
		if ( $user && ( user_can( $user, 'manage_options' ) || user_can( $user, 'edit_others_posts' ) ) ) {
			$user->set_role( 'subscriber' );
		}
		if ( $own_pass ) {
			wp_new_user_notification( $id, null, 'admin' );
		} else {
			// Core's own hook: sends the "set your password" email to the new user and a note to the admin.
			do_action( 'register_new_user', $id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
		}
		if ( $own_pass && ! empty( $s['reg_autologin'] ) && $user && ! user_can( $user, 'edit_others_posts' ) ) {
			wp_set_current_user( $id );
			wp_set_auth_cookie( $id, false, is_ssl() );
			wp_safe_redirect( self::after_url( $s, $back ) );
			exit;
		}
		self::back( $own_pass ? 'reg_done_login' : 'reg_done', $back, $el );
	}
}
