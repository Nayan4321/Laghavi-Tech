<?php
/**
 * Conditional layouts: an ordered list of rules "IF … THEN use layout X with design Y". First match wins.
 *
 * Rules live in the "lkbp_conditions" option. Each rule:
 *   id, enabled, on (single|archive), when (array of conditions, all must match), layout ('' = keep),
 *   design (saved design id from LKBP_Elements, '' = keep), force (also posts/terms with their own layout),
 *   css_mobile (for "device is mobile": also simplify with CSS on small screens – works with page caching).
 * A condition: type (category, tag, author, format, post_type, no_image, mobile, field, older, page), value, key, op.
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Conditions.
 */
class LKBP_Conditions {

	const OPTION = 'lkbp_conditions';

	/**
	 * Matches found in this request: cache key => rule|false.
	 *
	 * @var array
	 */
	private static $matched = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'lekhana_single_layout', array( __CLASS__, 'single_layout' ), 20, 3 );
		add_filter( 'lekhana_archive_layout', array( __CLASS__, 'archive_layout' ), 20, 2 );
		add_filter( 'lekhana_design', array( __CLASS__, 'design' ), 30, 4 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Saved rules.
	 *
	 * @return array
	 */
	public static function rules() {
		$rules = get_option( self::OPTION, array() );
		return is_array( $rules ) ? array_values( $rules ) : array();
	}

	/**
	 * Condition types: type => [label, applies to (single, archive or both)].
	 *
	 * @return array
	 */
	public static function types() {
		return array(
			'category'  => array( __( 'Category is', 'lekhana-blogger-pro' ), 'both' ),
			'tag'       => array( __( 'Tag is', 'lekhana-blogger-pro' ), 'both' ),
			'author'    => array( __( 'Author is', 'lekhana-blogger-pro' ), 'both' ),
			'format'    => array( __( 'Post format is', 'lekhana-blogger-pro' ), 'single' ),
			'post_type' => array( __( 'Post type is', 'lekhana-blogger-pro' ), 'both' ),
			'no_image'  => array( __( 'Has no featured image', 'lekhana-blogger-pro' ), 'single' ),
			'mobile'    => array( __( 'Device is a phone or tablet', 'lekhana-blogger-pro' ), 'both' ),
			'field'     => array( __( 'Custom field', 'lekhana-blogger-pro' ), 'single' ),
			'older'     => array( __( 'Older than (days)', 'lekhana-blogger-pro' ), 'single' ),
			'page'      => array( __( 'List page is', 'lekhana-blogger-pro' ), 'archive' ),
		);
	}

	/**
	 * Clean a list of rules.
	 *
	 * @param array $in Rules.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$out   = array();
		$types = self::types();
		foreach ( (array) $in as $r ) {
			if ( ! is_array( $r ) ) {
				continue;
			}
			$on   = isset( $r['on'] ) && 'archive' === $r['on'] ? 'archive' : 'single';
			$when = array();
			foreach ( isset( $r['when'] ) ? (array) $r['when'] : array() as $c ) {
				$type = isset( $c['type'] ) ? sanitize_key( $c['type'] ) : '';
				if ( ! isset( $types[ $type ] ) || ( 'both' !== $types[ $type ][1] && $on !== $types[ $type ][1] ) ) {
					continue;
				}
				$op     = isset( $c['op'] ) ? sanitize_key( $c['op'] ) : 'is';
				$when[] = array(
					'type'  => $type,
					'op'    => in_array( $op, array( 'is', 'not', 'exists', 'empty', 'equals', 'contains' ), true ) ? $op : 'is',
					'key'   => isset( $c['key'] ) ? sanitize_text_field( (string) $c['key'] ) : '',
					'value' => isset( $c['value'] ) ? sanitize_text_field( (string) $c['value'] ) : '',
				);
			}
			if ( ! $when ) {
				continue;
			}
			$layout = isset( $r['layout'] ) ? sanitize_key( $r['layout'] ) : '';
			if ( '' !== $layout && ! Lekhana_Layouts::exists( $layout, $on ) ) {
				$layout = '';
			}
			$out[] = array(
				'id'         => isset( $r['id'] ) && '' !== $r['id'] ? sanitize_key( $r['id'] ) : 'r' . wp_generate_password( 6, false ),
				'name'       => isset( $r['name'] ) ? sanitize_text_field( (string) $r['name'] ) : '',
				'enabled'    => ! empty( $r['enabled'] ),
				'on'         => $on,
				'when'       => $when,
				'layout'     => $layout,
				'design'     => isset( $r['design'] ) ? sanitize_key( $r['design'] ) : '',
				'force'      => ! empty( $r['force'] ),
				'css_mobile' => ! empty( $r['css_mobile'] ),
			);
		}
		return $out;
	}

	/**
	 * Does one condition match?
	 *
	 * @param array $c       Condition.
	 * @param array $subject [ 'post' => WP_Post ] or [ 'ctx' => Lekhana_Layouts::context() ].
	 * @param bool  $mobile  Treat the visitor as mobile.
	 * @return bool
	 */
	public static function test_one( $c, $subject, $mobile ) {
		$post = isset( $subject['post'] ) ? $subject['post'] : null;
		$ctx  = isset( $subject['ctx'] ) ? $subject['ctx'] : null;
		$v    = (string) $c['value'];
		$hit  = false;
		switch ( $c['type'] ) {
			case 'category':
			case 'tag':
				$tax  = 'category' === $c['type'] ? 'category' : 'post_tag';
				$term = (int) $v;
				if ( $post ) {
					$ids = wp_get_post_terms( $post->ID, $tax, array( 'fields' => 'ids' ) );
					$ids = is_wp_error( $ids ) ? array() : array_map( 'intval', $ids );
					$hit = in_array( $term, $ids, true );
					if ( ! $hit && 'category' === $tax ) {
						foreach ( $ids as $id ) {
							if ( term_is_ancestor_of( $term, $id, 'category' ) ) {
								$hit = true;
								break;
							}
						}
					}
				} elseif ( $ctx && $ctx['object'] instanceof WP_Term && $ctx['object']->taxonomy === $tax ) {
					$hit = (int) $ctx['object']->term_id === $term || ( 'category' === $tax && term_is_ancestor_of( $term, $ctx['object']->term_id, 'category' ) );
				}
				break;
			case 'author':
				if ( $post ) {
					$authors = array( (int) $post->post_author );
					$co      = get_post_meta( $post->ID, '_lkbp_coauthors', true );
					if ( is_array( $co ) ) {
						$authors = array_merge( $authors, array_map( 'intval', $co ) );
					}
					$hit = in_array( (int) $v, $authors, true );
				} elseif ( $ctx && $ctx['object'] instanceof WP_User ) {
					$hit = (int) $ctx['object']->ID === (int) $v;
				}
				break;
			case 'format':
				$fmt = $post ? get_post_format( $post ) : false;
				$hit = $post && ( $fmt ? $fmt : 'standard' ) === $v;
				break;
			case 'post_type':
				if ( $post ) {
					$hit = $post->post_type === $v;
				} elseif ( $ctx ) {
					$hit = 'post_type' === $ctx['type'] ? $ctx['object'] === $v : ( 'post' === $v && in_array( $ctx['type'], array( 'home', 'category', 'tag', 'author', 'date' ), true ) );
				}
				break;
			case 'no_image':
				$hit = $post && ! has_post_thumbnail( $post );
				break;
			case 'mobile':
				$hit = $mobile;
				break;
			case 'field':
				if ( $post && '' !== $c['key'] ) {
					$exists = metadata_exists( 'post', $post->ID, $c['key'] );
					$val    = $exists ? get_post_meta( $post->ID, $c['key'], true ) : '';
					$val    = is_scalar( $val ) ? (string) $val : wp_json_encode( $val );
					switch ( $c['op'] ) {
						case 'exists':
							$hit = $exists && '' !== $val;
							break;
						case 'empty':
							$hit = ! $exists || '' === $val;
							break;
						case 'contains':
							$hit = '' !== $v && false !== stripos( $val, $v );
							break;
						default:
							$hit = $val === $v;
					}
					return $hit;
				}
				break;
			case 'older':
				$hit = $post && (int) $v > 0 && ( time() - (int) get_post_time( 'U', true, $post ) ) > (int) $v * DAY_IN_SECONDS;
				break;
			case 'page':
				$hit = $ctx && $ctx['type'] === $v;
				break;
		}
		return 'not' === $c['op'] ? ! $hit : $hit;
	}

	/**
	 * The first rule that matches.
	 *
	 * @param string $on      single or archive.
	 * @param array  $subject See test_one().
	 * @param bool   $has_own The post/term/author has its own layout.
	 * @param bool   $mobile  Visitor is mobile (null = detect).
	 * @return array|null Rule.
	 */
	public static function match( $on, $subject, $has_own = false, $mobile = null ) {
		$mobile = null === $mobile ? wp_is_mobile() : (bool) $mobile;
		foreach ( self::rules() as $rule ) {
			if ( empty( $rule['enabled'] ) || $rule['on'] !== $on || ( $has_own && empty( $rule['force'] ) ) ) {
				continue;
			}
			$ok = true;
			foreach ( $rule['when'] as $c ) {
				if ( ! self::test_one( $c, $subject, $mobile ) ) {
					$ok = false;
					break;
				}
			}
			if ( $ok ) {
				return $rule;
			}
		}
		return null;
	}

	/**
	 * Cached match for a post.
	 *
	 * @param WP_Post $post Post.
	 * @return array|null
	 */
	private static function for_post( $post ) {
		$k = 'p' . $post->ID;
		if ( ! array_key_exists( $k, self::$matched ) ) {
			$own                 = (string) get_post_meta( $post->ID, Lekhana_Layouts::META, true );
			self::$matched[ $k ] = self::match( 'single', array( 'post' => $post ), Lekhana_Layouts::exists( $own, 'single' ) );
		}
		return self::$matched[ $k ];
	}

	/**
	 * Cached match for a list page.
	 *
	 * @param array $ctx Context.
	 * @return array|null
	 */
	private static function for_ctx( $ctx ) {
		$obj = isset( $ctx['object'] ) ? $ctx['object'] : null;
		$k   = 'a' . ( isset( $ctx['type'] ) ? $ctx['type'] : '' ) . ( $obj instanceof WP_Term ? 't' . $obj->term_id : ( $obj instanceof WP_User ? 'u' . $obj->ID : (string) ( is_string( $obj ) ? $obj : '' ) ) );
		if ( ! array_key_exists( $k, self::$matched ) ) {
			$own = '';
			if ( $obj instanceof WP_Term ) {
				$own = (string) get_term_meta( $obj->term_id, Lekhana_Layouts::TERM_META, true );
			} elseif ( $obj instanceof WP_User ) {
				$own = (string) get_user_meta( $obj->ID, Lekhana_Layouts::USER_META, true );
			}
			self::$matched[ $k ] = self::match( 'archive', array( 'ctx' => $ctx ), Lekhana_Layouts::exists( $own, 'archive' ) );
		}
		return self::$matched[ $k ];
	}

	/**
	 * Filter: single layout.
	 *
	 * @param string  $key  Layout.
	 * @param WP_Post $post Post.
	 * @param string  $own  The post's own choice.
	 * @return string
	 */
	public static function single_layout( $key, $post, $own = '' ) {
		if ( ! $post instanceof WP_Post ) {
			return $key;
		}
		$rule = self::for_post( $post );
		return $rule && '' !== $rule['layout'] ? $rule['layout'] : $key;
	}

	/**
	 * Filter: archive layout.
	 *
	 * @param string $key Layout.
	 * @param array  $ctx Context.
	 * @return string
	 */
	public static function archive_layout( $key, $ctx ) {
		$rule = self::for_ctx( (array) $ctx );
		return $rule && '' !== $rule['layout'] ? $rule['layout'] : $key;
	}

	/**
	 * Filter: design of a matching rule.
	 *
	 * @param array  $design  Design.
	 * @param string $scope   archive or single.
	 * @param string $layout  Layout.
	 * @param array  $context Context.
	 * @return array
	 */
	public static function design( $design, $scope, $layout, $context ) {
		$rule = null;
		if ( 'single' === $scope && isset( $context['post'] ) && $context['post'] instanceof WP_Post ) {
			$rule = self::for_post( $context['post'] );
		} elseif ( 'archive' === $scope && isset( $context['type'] ) ) {
			$rule = self::for_ctx( $context );
		}
		if ( $rule && '' !== $rule['design'] && class_exists( 'LKBP_Elements' ) ) {
			$saved = LKBP_Elements::design( $rule['design'] );
			if ( $saved ) {
				$design = array_merge( (array) $design, $saved );
			}
		}
		return $design;
	}

	/**
	 * Body class for the CSS-only mobile simplification (works behind page caches).
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		foreach ( self::rules() as $rule ) {
			if ( empty( $rule['enabled'] ) || empty( $rule['css_mobile'] ) ) {
				continue;
			}
			$is_mobile_rule = false;
			foreach ( $rule['when'] as $c ) {
				$is_mobile_rule = $is_mobile_rule || 'mobile' === $c['type'];
			}
			if ( ! $is_mobile_rule ) {
				continue;
			}
			if ( ( 'single' === $rule['on'] && is_singular() ) || ( 'archive' === $rule['on'] && ( is_home() || is_archive() || is_search() ) ) ) {
				$classes[] = 'lkbp-simplify-mobile';
				break;
			}
		}
		return $classes;
	}

	/**
	 * Admin screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( 'lekhana-conditions', __( 'Conditional layouts', 'lekhana-blogger-pro' ), __( 'Conditional layouts', 'lekhana-blogger-pro' ), 'manage_options', array( __CLASS__, 'screen' ), 35 );
	}

	/**
	 * Data for the screen.
	 *
	 * @return array
	 */
	public static function screen_data() {
		$terms = static function ( $tax ) {
			$out = array();
			foreach ( get_terms(
				array(
					'taxonomy'   => $tax,
					'hide_empty' => false,
					'number'     => 500,
					'orderby'    => 'name',
				)
			) as $t ) {
				$out[] = array( (string) $t->term_id, $t->name );
			}
			return $out;
		};
		$authors = array();
		foreach ( get_users(
			array(
				'capability' => array( 'edit_posts' ),
				'number'     => 300,
				'orderby'    => 'display_name',
				'fields'     => array( 'ID', 'display_name' ),
			)
		) as $u ) {
			$authors[] = array( (string) $u->ID, $u->display_name );
		}
		$types = array();
		foreach ( Lekhana_Settings::post_types() as $t ) {
			$o       = get_post_type_object( $t );
			$types[] = array( $t, $o ? $o->labels->singular_name : $t );
		}
		$formats = array( array( 'standard', __( 'Standard', 'lekhana-blogger-pro' ) ) );
		foreach ( get_post_format_strings() as $k => $label ) {
			if ( 'standard' !== $k ) {
				$formats[] = array( $k, $label );
			}
		}
		$layouts = array();
		foreach ( array( 'single', 'archive' ) as $kind ) {
			$layouts[ $kind ] = array();
			foreach ( 'single' === $kind ? Lekhana_Layouts::single() : Lekhana_Layouts::archive() as $k => $l ) {
				$layouts[ $kind ][] = array( $k, $l['label'] );
			}
		}
		$designs = array();
		if ( class_exists( 'LKBP_Elements' ) ) {
			foreach ( LKBP_Elements::designs() as $id => $d ) {
				$designs[] = array( $id, $d['name'], $d['scope'] );
			}
		}
		$pages = array(
			array( 'home', __( 'Blog page', 'lekhana-blogger-pro' ) ),
			array( 'category', __( 'Any category', 'lekhana-blogger-pro' ) ),
			array( 'tag', __( 'Any tag', 'lekhana-blogger-pro' ) ),
			array( 'author', __( 'Any author page', 'lekhana-blogger-pro' ) ),
			array( 'date', __( 'Date archive', 'lekhana-blogger-pro' ) ),
			array( 'search', __( 'Search results', 'lekhana-blogger-pro' ) ),
			array( 'post_type', __( 'Post type archive', 'lekhana-blogger-pro' ) ),
		);
		$types_l = array();
		foreach ( self::types() as $k => $t ) {
			$types_l[ $k ] = array(
				'label' => $t[0],
				'on'    => $t[1],
			);
		}
		return array(
			'rules'   => self::rules(),
			'types'   => $types_l,
			'options' => array(
				'category'  => $terms( 'category' ),
				'tag'       => $terms( 'post_tag' ),
				'author'    => $authors,
				'format'    => $formats,
				'post_type' => $types,
				'page'      => $pages,
			),
			'layouts' => $layouts,
			'designs' => $designs,
			'rest'    => esc_url_raw( rest_url( 'lkbp/v1/' ) ),
			'i18n'    => array(
				'saved'     => __( 'Rules saved.', 'lekhana-blogger-pro' ),
				'error'     => __( 'Could not save. Please try again.', 'lekhana-blogger-pro' ),
				'rule'      => __( 'Rule', 'lekhana-blogger-pro' ),
				'if'        => __( 'If', 'lekhana-blogger-pro' ),
				'and'       => __( 'and', 'lekhana-blogger-pro' ),
				'then'      => __( 'Then use', 'lekhana-blogger-pro' ),
				'with'      => __( 'with design', 'lekhana-blogger-pro' ),
				'keepL'     => __( 'Keep the layout', 'lekhana-blogger-pro' ),
				'keepD'     => __( 'Keep the design', 'lekhana-blogger-pro' ),
				'articles'  => __( 'Articles', 'lekhana-blogger-pro' ),
				'lists'     => __( 'Lists of posts', 'lekhana-blogger-pro' ),
				'appliesTo' => __( 'Applies to', 'lekhana-blogger-pro' ),
				'addCond'   => __( 'Add condition', 'lekhana-blogger-pro' ),
				'remove'    => __( 'Remove', 'lekhana-blogger-pro' ),
				'up'        => __( 'Move up', 'lekhana-blogger-pro' ),
				'down'      => __( 'Move down', 'lekhana-blogger-pro' ),
				'on'        => __( 'On', 'lekhana-blogger-pro' ),
				'force'     => __( 'Also when the post or page has its own layout', 'lekhana-blogger-pro' ),
				'cssMobile' => __( 'Also simplify with CSS on small screens (works with page caching)', 'lekhana-blogger-pro' ),
				'is'        => __( 'is', 'lekhana-blogger-pro' ),
				'not'       => __( 'is not', 'lekhana-blogger-pro' ),
				'exists'    => __( 'has a value', 'lekhana-blogger-pro' ),
				'empty'     => __( 'is empty', 'lekhana-blogger-pro' ),
				'equals'    => __( 'equals', 'lekhana-blogger-pro' ),
				'contains'  => __( 'contains', 'lekhana-blogger-pro' ),
				'fieldKey'  => __( 'Field name', 'lekhana-blogger-pro' ),
				'value'     => __( 'Value', 'lekhana-blogger-pro' ),
				'days'      => __( 'days', 'lekhana-blogger-pro' ),
				'name'      => __( 'Name (optional)', 'lekhana-blogger-pro' ),
				'empty_l'   => __( 'No rules yet. Add your first rule – for example “If category is News, then use the Newspaper layout”.', 'lekhana-blogger-pro' ),
				'unsaved'   => __( 'You have unsaved changes.', 'lekhana-blogger-pro' ),
				'confirmRm' => __( 'Remove this rule?', 'lekhana-blogger-pro' ),
				'yes'       => __( 'yes', 'lekhana-blogger-pro' ),
				'no'        => __( 'no', 'lekhana-blogger-pro' ),
				'noRule'    => __( 'No rule matches, so the normal layout is used.', 'lekhana-blogger-pro' ),
			),
		);
	}

	/**
	 * Admin assets.
	 */
	public static function assets() {
		if ( ! Lekhana_Admin::is_screen( array( 'lekhana-conditions' ) ) ) {
			return;
		}
		wp_enqueue_style( 'lkbp-pro-admin', LKBP_URL . 'assets/css/pro-admin.css', array( 'lekhana-admin' ), lkbp_asset_version( 'assets/css/pro-admin.css' ) );
		wp_enqueue_script( 'lkbp-pro-conditions', LKBP_URL . 'assets/js/pro-conditions.js', array( 'lekhana-admin' ), lkbp_asset_version( 'assets/js/pro-conditions.js' ), true );
		wp_localize_script( 'lkbp-pro-conditions', 'lkbpConditions', self::screen_data() );
	}

	/**
	 * Screen.
	 */
	public static function screen() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap lekhana-wrap lkbp-conditions">
			<?php
			Lekhana_Admin::header(
				__( 'Conditional layouts', 'lekhana-blogger-pro' ),
				__( 'Use a different layout or design when something is true – for one category, an author, posts without an image, phones… The first rule that matches wins.', 'lekhana-blogger-pro' ),
				'<button type="button" class="button" id="lkbp-cond-add">' . esc_html__( 'Add rule', 'lekhana-blogger-pro' ) . '</button> <button type="button" class="button button-primary" id="lkbp-cond-save">' . esc_html__( 'Save rules', 'lekhana-blogger-pro' ) . '</button>'
			);
			?>
			<div class="lekhana-grid lkbp-cond-grid">
				<div>
					<div id="lkbp-cond-list" class="lkbp-cond-list" aria-live="polite"></div>
					<p class="lekhana-help"><?php esc_html_e( 'A layout chosen on a post, category, tag or author page is kept unless the rule says otherwise. “Device is a phone or tablet” is decided on the server: if your site uses page caching, turn on the CSS option on that rule (or set up separate caching for phones) so visitors always get the right version.', 'lekhana-blogger-pro' ); ?></p>
				</div>
				<div class="lekhana-card lkbp-cond-test">
					<h2><?php esc_html_e( 'Which rule applies?', 'lekhana-blogger-pro' ); ?></h2>
					<p class="lekhana-help"><?php esc_html_e( 'Pick a post or a list page to see the rule, layout and design it gets (with your saved rules).', 'lekhana-blogger-pro' ); ?></p>
					<div class="lekhana-field">
						<label class="lekhana-label" for="lkbp-test-kind"><?php esc_html_e( 'Test', 'lekhana-blogger-pro' ); ?></label>
						<select id="lkbp-test-kind">
							<option value="post"><?php esc_html_e( 'An article', 'lekhana-blogger-pro' ); ?></option>
							<option value="category"><?php esc_html_e( 'A category page', 'lekhana-blogger-pro' ); ?></option>
							<option value="tag"><?php esc_html_e( 'A tag page', 'lekhana-blogger-pro' ); ?></option>
							<option value="author"><?php esc_html_e( 'An author page', 'lekhana-blogger-pro' ); ?></option>
							<option value="home"><?php esc_html_e( 'The blog page', 'lekhana-blogger-pro' ); ?></option>
						</select>
					</div>
					<div class="lekhana-field" id="lkbp-test-post-wrap">
						<label class="lekhana-label" for="lkbp-test-post"><?php esc_html_e( 'Article title or ID', 'lekhana-blogger-pro' ); ?></label>
						<input type="search" id="lkbp-test-post" class="regular-text" list="lkbp-test-posts" autocomplete="off" />
						<datalist id="lkbp-test-posts"></datalist>
					</div>
					<div class="lekhana-field" id="lkbp-test-obj-wrap" hidden>
						<label class="lekhana-label" for="lkbp-test-obj"><?php esc_html_e( 'Which one', 'lekhana-blogger-pro' ); ?></label>
						<select id="lkbp-test-obj"></select>
					</div>
					<label><input type="checkbox" id="lkbp-test-mobile" /> <?php esc_html_e( 'Pretend the visitor is on a phone', 'lekhana-blogger-pro' ); ?></label>
					<p><button type="button" class="button" id="lkbp-test-run"><?php esc_html_e( 'Check', 'lekhana-blogger-pro' ); ?></button></p>
					<div id="lkbp-test-out" class="lkbp-test-out" aria-live="polite"></div>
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
			return current_user_can( 'manage_options' );
		};
		register_rest_route(
			'lkbp/v1',
			'/conditions',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => static function () {
						return self::rules();
					},
					'permission_callback' => $can,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_save' ),
					'permission_callback' => $can,
				),
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/conditions/test',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_test' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/conditions/posts',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_posts' ),
				'permission_callback' => $can,
			)
		);
	}

	/**
	 * Save rules.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_save( $req ) {
		$rules = self::sanitize( (array) $req->get_param( 'rules' ) );
		update_option( self::OPTION, $rules, true );
		self::$matched = array();
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( 0, 'conditions_saved', array( 'rules' => count( $rules ) ), 'layout' );
		}
		return array(
			'ok'    => true,
			'rules' => $rules,
		);
	}

	/**
	 * Find posts for the test tool.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_posts( $req ) {
		$s   = sanitize_text_field( (string) $req->get_param( 's' ) );
		$out = array();
		$q   = new WP_Query(
			array(
				'post_type'      => Lekhana_Settings::post_types(),
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				's'              => $s,
				'posts_per_page' => 15,
				'no_found_rows'  => true,
			)
		);
		foreach ( $q->posts as $p ) {
			$out[] = array(
				'id'    => $p->ID,
				'title' => get_the_title( $p ),
			);
		}
		return $out;
	}

	/**
	 * Which rule applies (uses the rules in the request when given, so unsaved changes can be tested).
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_test( $req ) {
		$kind   = sanitize_key( (string) $req->get_param( 'kind' ) );
		$id     = absint( $req->get_param( 'id' ) );
		$mobile = (bool) $req->get_param( 'mobile' );
		$label  = static function ( $key, $kind ) {
			$all = 'archive' === $kind ? Lekhana_Layouts::archive() : Lekhana_Layouts::single();
			return isset( $all[ $key ] ) ? $all[ $key ]['label'] : $key;
		};
		if ( 'post' === $kind ) {
			$post = get_post( $id );
			if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) {
				return new WP_Error( 'lkbp_no_post', __( 'Article not found.', 'lekhana-blogger-pro' ), array( 'status' => 404 ) );
			}
			$own     = (string) get_post_meta( $post->ID, Lekhana_Layouts::META, true );
			$has_own = Lekhana_Layouts::exists( $own, 'single' );
			$rule    = self::match( 'single', array( 'post' => $post ), $has_own, $mobile );
			$base    = $has_own ? $own : (string) Lekhana_Settings::get( 'single_layout', 'theme' );
			$layout  = $rule && '' !== $rule['layout'] ? $rule['layout'] : $base;
			$scope   = 'single';
			$title   = get_the_title( $post );
		} else {
			$ctx = array(
				'type'   => $kind,
				'object' => null,
			);
			$own = '';
			if ( 'category' === $kind || 'tag' === $kind ) {
				$term = get_term( $id, 'category' === $kind ? 'category' : 'post_tag' );
				if ( ! $term || is_wp_error( $term ) ) {
					return new WP_Error( 'lkbp_no_term', __( 'Not found.', 'lekhana-blogger-pro' ), array( 'status' => 404 ) );
				}
				$ctx['object'] = $term;
				$own           = (string) get_term_meta( $term->term_id, Lekhana_Layouts::TERM_META, true );
				$title         = $term->name;
			} elseif ( 'author' === $kind ) {
				$user = get_userdata( $id );
				if ( ! $user ) {
					return new WP_Error( 'lkbp_no_user', __( 'Not found.', 'lekhana-blogger-pro' ), array( 'status' => 404 ) );
				}
				$ctx['object'] = $user;
				$own           = (string) get_user_meta( $user->ID, Lekhana_Layouts::USER_META, true );
				$title         = $user->display_name;
			} else {
				$title = __( 'Blog page', 'lekhana-blogger-pro' );
			}
			$has_own = Lekhana_Layouts::exists( $own, 'archive' );
			$rule    = self::match( 'archive', array( 'ctx' => $ctx ), $has_own, $mobile );
			$base    = $has_own ? $own : (string) Lekhana_Settings::get( 'archive_layout', 'theme' );
			$layout  = $rule && '' !== $rule['layout'] ? $rule['layout'] : $base;
			$scope   = 'archive';
		}
		$index = null;
		if ( $rule ) {
			foreach ( self::rules() as $i => $r ) {
				if ( $r['id'] === $rule['id'] ) {
					$index = $i + 1;
				}
			}
		}
		$design = '';
		if ( $rule && '' !== $rule['design'] && class_exists( 'LKBP_Elements' ) ) {
			$all    = LKBP_Elements::designs();
			$design = isset( $all[ $rule['design'] ] ) ? $all[ $rule['design'] ]['name'] : '';
		}
		return array(
			'title'   => $title,
			'rule'    => $index,
			'name'    => $rule ? $rule['name'] : '',
			'has_own' => $has_own,
			'layout'  => $label( $layout, $scope ),
			'design'  => $design,
		);
	}
}
