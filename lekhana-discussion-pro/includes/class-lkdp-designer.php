<?php
/**
 * Comment designer: screen "Comment design" (lekhana-comment-design) with a live preview of a real article.
 * Six display styles (traditional threaded, compact list, modern conversation cards, forum, minimal editorial,
 * social feed) and controls for layout, cards, avatars, typography, buttons, spacing, thread lines, colours,
 * badges, date format, pagination, sticky form and light/dark/auto. Output is CSS custom properties + classes on
 * the comment section, styled by assets/css/comments.css.
 *
 * API: LKDP_Designer::current(), ::defaults(), ::schema(), ::styles(), ::wrapper_attrs( $design = null ),
 *      ::style_avatar( $style ), ::with_design( $overrides, $callback ). Filter 'lkdp_design' ($design).
 * With Blogger Pro: the builder's "Comments" widget gets a "Design" choice and renders this comment area.
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Designer.
 */
class LKDP_Designer {

	const OPTION = 'lkdp_design';

	/**
	 * Temporary overrides (builder widget).
	 *
	 * @var array
	 */
	private static $override = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'admin_post_lkdp_design', array( __CLASS__, 'save' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'lkbp_builder_widgets', array( __CLASS__, 'builder_widget' ), 20 );
	}

	/**
	 * The six styles: key => [label, description].
	 *
	 * @return array
	 */
	public static function styles() {
		return array(
			'traditional' => array( __( 'Traditional threaded', 'lekhana-discussion-pro' ), __( 'Classic nested replies with clear lines.', 'lekhana-discussion-pro' ) ),
			'compact'     => array( __( 'Compact list', 'lekhana-discussion-pro' ), __( 'Dense and quick to scan.', 'lekhana-discussion-pro' ) ),
			'cards'       => array( __( 'Conversation cards', 'lekhana-discussion-pro' ), __( 'Each discussion in its own card.', 'lekhana-discussion-pro' ) ),
			'forum'       => array( __( 'Forum', 'lekhana-discussion-pro' ), __( 'Author column with level and points.', 'lekhana-discussion-pro' ) ),
			'editorial'   => array( __( 'Minimal editorial', 'lekhana-discussion-pro' ), __( 'Quiet, typographic, magazine-like.', 'lekhana-discussion-pro' ) ),
			'social'      => array( __( 'Social feed', 'lekhana-discussion-pro' ), __( 'Chat bubbles and quick reactions.', 'lekhana-discussion-pro' ) ),
		);
	}

	/**
	 * Default avatar size per style.
	 *
	 * @param string $style Style.
	 * @return int
	 */
	public static function style_avatar( $style ) {
		$map = array(
			'traditional' => 48,
			'compact'     => 28,
			'cards'       => 42,
			'forum'       => 72,
			'editorial'   => 36,
			'social'      => 36,
		);
		return isset( $map[ $style ] ) ? $map[ $style ] : 44;
	}

	/**
	 * Schema: key => [default, type, choices|range].
	 * Types: choice, color, num (empty = style default), text, bool.
	 *
	 * @return array
	 */
	public static function schema() {
		return array(
			'style'         => array( 'cards', 'choice', array_keys( self::styles() ) ),
			'theme'         => array( 'light', 'choice', array( 'light', 'dark', 'auto' ) ),
			'accent'        => array( '#4f46e5', 'color' ),
			'heading'       => array( 'large', 'choice', array( 'large', 'small', 'hidden' ) ),
			'form_position' => array( 'top', 'choice', array( 'top', 'bottom' ) ),
			'max_width'     => array( '', 'num', array( 320, 1600 ) ),
			'card_style'    => array( '', 'choice', array( '', 'flat', 'border', 'shadow', 'filled' ) ),
			'radius'        => array( '', 'num', array( 0, 32 ) ),
			'avatar_size'   => array( '', 'num', array( 16, 120 ) ),
			'avatar_shape'  => array( 'circle', 'choice', array( 'circle', 'rounded', 'square', 'hidden' ) ),
			'font'          => array( 'inherit', 'choice', array( 'inherit', 'system', 'serif', 'mono', 'rounded' ) ),
			'font_size'     => array( '', 'num', array( 12, 24 ) ),
			'name_weight'   => array( '', 'choice', array( '', '400', '500', '600', '700', '800' ) ),
			'reply_style'   => array( 'text', 'choice', array( 'text', 'pill', 'outline', 'icon' ) ),
			'vote_style'    => array( 'pill', 'choice', array( 'pill', 'plain', 'outline' ) ),
			'spacing'       => array( 'normal', 'choice', array( 'compact', 'normal', 'relaxed' ) ),
			'indent'        => array( '', 'num', array( 0, 96 ) ),
			'connectors'    => array( 'line', 'choice', array( 'none', 'line', 'curve' ) ),
			'bg'            => array( '', 'color' ),
			'card_bg'       => array( '', 'color' ),
			'border_color'  => array( '', 'color' ),
			'text_color'    => array( '', 'color' ),
			'muted_color'   => array( '', 'color' ),
			'badges'        => array( 'on', 'choice', array( 'on', 'off' ) ),
			'badge_style'   => array( 'soft', 'choice', array( 'soft', 'solid', 'outline' ) ),
			'date_format'   => array( 'relative', 'choice', array( 'relative', 'absolute', 'custom' ) ),
			'date_custom'   => array( 'j M Y, H:i', 'text' ),
			'pagination'    => array( 'load_more', 'choice', array( 'load_more', 'numbers', 'lazy', 'all' ) ),
			'sticky_form'   => array( 0, 'bool' ),
		);
	}

	/**
	 * Keys whose change needs a page reload in the preview (markup changes).
	 *
	 * @return string[]
	 */
	public static function structural() {
		return array( 'date_format', 'date_custom', 'pagination', 'form_position', 'badges', 'avatar_size', 'style' );
	}

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		$out = array();
		foreach ( self::schema() as $k => $s ) {
			$out[ $k ] = $s[0];
		}
		return $out;
	}

	/**
	 * Clean a design.
	 *
	 * @param array $in Input.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$out = array();
		foreach ( self::schema() as $k => $s ) {
			$v = isset( $in[ $k ] ) ? $in[ $k ] : $s[0];
			switch ( $s[1] ) {
				case 'choice':
					$v = in_array( (string) $v, array_map( 'strval', $s[2] ), true ) ? (string) $v : $s[0];
					break;
				case 'color':
					$v = (string) sanitize_hex_color( (string) $v );
					if ( '' === $v && 'accent' === $k ) {
						$v = $s[0];
					}
					break;
				case 'num':
					$v = ( '' === $v || null === $v ) ? '' : min( $s[2][1], max( $s[2][0], (int) $v ) );
					break;
				case 'bool':
					$v = empty( $v ) ? 0 : 1;
					break;
				default:
					$v = mb_substr( sanitize_text_field( (string) $v ), 0, 60 );
			}
			$out[ $k ] = $v;
		}
		return $out;
	}

	/**
	 * Saved design (+ preview / overrides).
	 *
	 * @return array
	 */
	public static function current() {
		$saved = get_option( self::OPTION, array() );
		$d     = self::sanitize( wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() ) );
		$key   = class_exists( 'LKDP_Discussion' ) ? LKDP_Discussion::preview_key() : '';
		if ( $key ) {
			$p = get_transient( 'lkdp_dp_' . get_current_user_id() . '_' . $key );
			if ( is_array( $p ) ) {
				$d = self::sanitize( $p );
			}
		}
		if ( self::$override ) {
			$d = self::sanitize( array_merge( $d, self::$override ) );
		}
		return (array) apply_filters( 'lkdp_design', $d );
	}

	/**
	 * Run a callback with some design keys changed.
	 *
	 * @param array    $overrides Keys.
	 * @param callable $callback  Callback.
	 * @return mixed
	 */
	public static function with_design( $overrides, $callback ) {
		$prev           = self::$override;
		self::$override = array_filter( (array) $overrides, 'strlen' );
		$out            = call_user_func( $callback );
		self::$override = $prev;
		return $out;
	}

	/**
	 * Class and style attributes of the comment section.
	 *
	 * @param array|null $d Design.
	 * @return array{class:string, style:string}
	 */
	public static function wrapper_attrs( $d = null ) {
		$d       = $d ? $d : self::current();
		$classes = array(
			'lkdp',
			'lkdp-s-' . $d['style'],
			'lkdp-t-' . $d['theme'],
			'lkdp-card-' . ( '' === $d['card_style'] ? 'auto' : $d['card_style'] ),
			'lkdp-av-' . $d['avatar_shape'],
			'lkdp-f-' . $d['font'],
			'lkdp-rb-' . $d['reply_style'],
			'lkdp-vb-' . $d['vote_style'],
			'lkdp-sp-' . $d['spacing'],
			'lkdp-con-' . $d['connectors'],
			'lkdp-bs-' . $d['badge_style'],
			'lkdp-h-' . $d['heading'],
			'lkdp-form-' . $d['form_position'],
		);
		if ( $d['sticky_form'] ) {
			$classes[] = 'lkdp-sticky';
		}
		if ( '' !== $d['bg'] ) {
			$classes[] = 'lkdp-has-bg';
		}
		if ( 'off' === $d['badges'] ) {
			$classes[] = 'lkdp-no-badges';
		}
		$avatar = '' === $d['avatar_size'] ? self::style_avatar( $d['style'] ) : (int) $d['avatar_size'];
		$vars   = array(
			'--lkdp-accent' => $d['accent'],
			'--lkdp-avatar' => $avatar . 'px',
		);
		$map    = array(
			'max_width'    => array( '--lkdp-maxw', 'px' ),
			'radius'       => array( '--lkdp-radius', 'px' ),
			'font_size'    => array( '--lkdp-fs', 'px' ),
			'indent'       => array( '--lkdp-indent', 'px' ),
			'name_weight'  => array( '--lkdp-name-w', '' ),
			'bg'           => array( '--u-bg', '' ),
			'card_bg'      => array( '--u-card', '' ),
			'border_color' => array( '--u-line', '' ),
			'text_color'   => array( '--u-text', '' ),
			'muted_color'  => array( '--u-muted', '' ),
		);
		foreach ( $map as $k => $m ) {
			if ( '' !== (string) $d[ $k ] ) {
				$vars[ $m[0] ] = $d[ $k ] . $m[1];
			}
		}
		$style = '';
		foreach ( $vars as $k => $v ) {
			$style .= $k . ':' . $v . ';';
		}
		return array(
			'class' => implode( ' ', $classes ),
			'style' => $style,
		);
	}

	/* ---------------------------------------------------------------------------------------------
	 * Admin screen
	 * ------------------------------------------------------------------------------------------- */

	/**
	 * Screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( 'lekhana-comment-design', __( 'Comment design', 'lekhana-discussion-pro' ), __( 'Comment design', 'lekhana-discussion-pro' ), 'manage_options', array( __CLASS__, 'screen' ), 56 );
	}

	/**
	 * Assets.
	 */
	public static function admin_assets() {
		if ( ! Lekhana_Admin::is_screen( array( 'lekhana-comment-design' ) ) ) {
			return;
		}
		wp_enqueue_style( 'lkdp-designer', LKDP_URL . 'assets/css/designer-admin.css', array( 'lekhana-admin' ), lkdp_asset_version( 'assets/css/designer-admin.css' ) );
		wp_enqueue_script( 'lkdp-designer', LKDP_URL . 'assets/js/designer-admin.js', array( 'lekhana-admin' ), lkdp_asset_version( 'assets/js/designer-admin.js' ), true );
		wp_localize_script(
			'lkdp-designer',
			'lkdpDesigner',
			array(
				'rest'       => esc_url_raw( rest_url( 'lkdp/v1/' ) ),
				'structural' => self::structural(),
				'saved'      => __( 'Design saved.', 'lekhana-discussion-pro' ),
				'unsaved'    => __( 'You have unsaved changes.', 'lekhana-discussion-pro' ),
			)
		);
	}

	/**
	 * Save.
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lekhana-discussion-pro' ) );
		}
		check_admin_referer( 'lkdp_design' );
		$in = isset( $_POST['d'] ) && is_array( $_POST['d'] ) ? map_deep( wp_unslash( $_POST['d'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep, then by the schema.
		if ( ! empty( $_POST['reset'] ) ) {
			$in = array( 'style' => isset( $in['style'] ) ? $in['style'] : 'cards' );
		}
		update_option( self::OPTION, self::sanitize( $in ) );
		wp_safe_redirect( add_query_arg( array( 'page' => 'lekhana-comment-design', 'lekhana_msg' => 'saved' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * REST: preview a design without saving.
	 */
	public static function routes() {
		register_rest_route(
			'lkdp/v1',
			'/design/preview',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_preview' ),
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
			)
		);
	}

	/**
	 * Store the design for the preview frame and return its classes/vars.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_preview( $req ) {
		$d   = self::sanitize( (array) $req['design'] );
		$key = substr( md5( wp_json_encode( $d ) ), 0, 12 );
		set_transient( 'lkdp_dp_' . get_current_user_id() . '_' . $key, $d, HOUR_IN_SECONDS );
		$a = self::wrapper_attrs( $d );
		return array(
			'key'   => $key,
			'class' => $a['class'],
			'style' => $a['style'],
		);
	}

	/**
	 * Posts to preview (most comments first).
	 *
	 * @return WP_Post[]
	 */
	private static function preview_posts() {
		$types = class_exists( 'LKDP_Discussion' ) ? (array) LKDP_Discussion::get( 'post_types' ) : array( 'post' );
		return get_posts(
			array(
				'post_type'      => $types ? $types : array( 'post' ),
				'post_status'    => 'publish',
				'posts_per_page' => 20,
				'orderby'        => 'comment_count',
				'order'          => 'DESC',
				'has_password'   => false,
			)
		);
	}

	/**
	 * Labels for choices.
	 *
	 * @return array key => [value => label]
	 */
	private static function labels() {
		return array(
			'theme'         => array(
				'light' => __( 'Light', 'lekhana-discussion-pro' ),
				'dark'  => __( 'Dark', 'lekhana-discussion-pro' ),
				'auto'  => __( 'Auto (follows the visitor\'s device)', 'lekhana-discussion-pro' ),
			),
			'heading'       => array(
				'large'  => __( 'Large title with count', 'lekhana-discussion-pro' ),
				'small'  => __( 'Small title', 'lekhana-discussion-pro' ),
				'hidden' => __( 'No title', 'lekhana-discussion-pro' ),
			),
			'form_position' => array(
				'top'    => __( 'Above the comments', 'lekhana-discussion-pro' ),
				'bottom' => __( 'Below the comments', 'lekhana-discussion-pro' ),
			),
			'card_style'    => array(
				''       => __( 'Style default', 'lekhana-discussion-pro' ),
				'flat'   => __( 'Flat (no box)', 'lekhana-discussion-pro' ),
				'border' => __( 'Border', 'lekhana-discussion-pro' ),
				'shadow' => __( 'Shadow', 'lekhana-discussion-pro' ),
				'filled' => __( 'Filled background', 'lekhana-discussion-pro' ),
			),
			'avatar_shape'  => array(
				'circle'  => __( 'Circle', 'lekhana-discussion-pro' ),
				'rounded' => __( 'Rounded square', 'lekhana-discussion-pro' ),
				'square'  => __( 'Square', 'lekhana-discussion-pro' ),
				'hidden'  => __( 'No avatars', 'lekhana-discussion-pro' ),
			),
			'font'          => array(
				'inherit' => __( 'Same as the theme', 'lekhana-discussion-pro' ),
				'system'  => __( 'System sans-serif', 'lekhana-discussion-pro' ),
				'serif'   => __( 'Serif', 'lekhana-discussion-pro' ),
				'mono'    => __( 'Monospace', 'lekhana-discussion-pro' ),
				'rounded' => __( 'Rounded', 'lekhana-discussion-pro' ),
			),
			'name_weight'   => array(
				''    => __( 'Style default', 'lekhana-discussion-pro' ),
				'400' => __( 'Regular', 'lekhana-discussion-pro' ),
				'500' => __( 'Medium', 'lekhana-discussion-pro' ),
				'600' => __( 'Semi-bold', 'lekhana-discussion-pro' ),
				'700' => __( 'Bold', 'lekhana-discussion-pro' ),
				'800' => __( 'Extra bold', 'lekhana-discussion-pro' ),
			),
			'reply_style'   => array(
				'text'    => __( 'Text link', 'lekhana-discussion-pro' ),
				'pill'    => __( 'Filled pill', 'lekhana-discussion-pro' ),
				'outline' => __( 'Outlined button', 'lekhana-discussion-pro' ),
				'icon'    => __( 'Icon only', 'lekhana-discussion-pro' ),
			),
			'vote_style'    => array(
				'pill'    => __( 'Pills', 'lekhana-discussion-pro' ),
				'plain'   => __( 'Plain', 'lekhana-discussion-pro' ),
				'outline' => __( 'Outlined', 'lekhana-discussion-pro' ),
			),
			'spacing'       => array(
				'compact' => __( 'Compact', 'lekhana-discussion-pro' ),
				'normal'  => __( 'Normal', 'lekhana-discussion-pro' ),
				'relaxed' => __( 'Relaxed', 'lekhana-discussion-pro' ),
			),
			'connectors'    => array(
				'none'  => __( 'None', 'lekhana-discussion-pro' ),
				'line'  => __( 'Straight line', 'lekhana-discussion-pro' ),
				'curve' => __( 'Curved line', 'lekhana-discussion-pro' ),
			),
			'badges'        => array(
				'on'  => __( 'Show author, team and community badges', 'lekhana-discussion-pro' ),
				'off' => __( 'Hide badges', 'lekhana-discussion-pro' ),
			),
			'badge_style'   => array(
				'soft'    => __( 'Soft', 'lekhana-discussion-pro' ),
				'solid'   => __( 'Solid', 'lekhana-discussion-pro' ),
				'outline' => __( 'Outline', 'lekhana-discussion-pro' ),
			),
			'date_format'   => array(
				'relative' => __( 'Relative ("3 hours ago")', 'lekhana-discussion-pro' ),
				'absolute' => __( 'Date and time', 'lekhana-discussion-pro' ),
				'custom'   => __( 'Custom format', 'lekhana-discussion-pro' ),
			),
			'pagination'    => array(
				'load_more' => __( '"Load more" button', 'lekhana-discussion-pro' ),
				'lazy'      => __( 'Load more while scrolling', 'lekhana-discussion-pro' ),
				'numbers'   => __( 'Page numbers', 'lekhana-discussion-pro' ),
				'all'       => __( 'Everything at once', 'lekhana-discussion-pro' ),
			),
		);
	}

	/**
	 * One control.
	 *
	 * @param string $key   Key.
	 * @param string $label Label.
	 * @param array  $d     Design.
	 * @param string $help  Help.
	 */
	private static function control( $key, $label, $d, $help = '' ) {
		$s   = self::schema()[ $key ];
		$id  = 'lkdp-d-' . $key;
		$lab = self::labels();
		echo '<div class="lkdp-ctl">';
		if ( 'bool' === $s[1] ) {
			echo '<label class="lkdp-ctl__check"><input type="hidden" name="d[' . esc_attr( $key ) . ']" value="0" /><input type="checkbox" id="' . esc_attr( $id ) . '" name="d[' . esc_attr( $key ) . ']" value="1" ' . checked( $d[ $key ], 1, false ) . ' /> ' . esc_html( $label ) . '</label>';
		} else {
			echo '<label class="lkdp-ctl__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
			if ( 'choice' === $s[1] ) {
				echo '<select id="' . esc_attr( $id ) . '" name="d[' . esc_attr( $key ) . ']">';
				foreach ( $s[2] as $v ) {
					$text = isset( $lab[ $key ][ $v ] ) ? $lab[ $key ][ $v ] : $v;
					echo '<option value="' . esc_attr( $v ) . '" ' . selected( (string) $d[ $key ], (string) $v, false ) . '>' . esc_html( $text ) . '</option>';
				}
				echo '</select>';
			} elseif ( 'color' === $s[1] ) {
				echo '<span class="lkdp-color"><input type="color" value="' . esc_attr( '' !== $d[ $key ] ? $d[ $key ] : '#ffffff' ) . '" data-for="' . esc_attr( $id ) . '" aria-label="' . esc_attr( $label ) . '" /><input type="text" id="' . esc_attr( $id ) . '" name="d[' . esc_attr( $key ) . ']" value="' . esc_attr( $d[ $key ] ) . '" placeholder="' . esc_attr__( 'Default', 'lekhana-discussion-pro' ) . '" pattern="#[0-9a-fA-F]{3,6}" size="8" />';
				if ( 'accent' !== $key ) {
					echo '<button type="button" class="button-link" data-clear="' . esc_attr( $id ) . '">' . esc_html__( 'Clear', 'lekhana-discussion-pro' ) . '</button>';
				}
				echo '</span>';
			} elseif ( 'num' === $s[1] ) {
				echo '<span class="lkdp-num"><input type="number" id="' . esc_attr( $id ) . '" name="d[' . esc_attr( $key ) . ']" value="' . esc_attr( $d[ $key ] ) . '" min="' . (int) $s[2][0] . '" max="' . (int) $s[2][1] . '" placeholder="' . esc_attr__( 'Auto', 'lekhana-discussion-pro' ) . '" /> px</span>';
			} else {
				echo '<input type="text" id="' . esc_attr( $id ) . '" name="d[' . esc_attr( $key ) . ']" value="' . esc_attr( $d[ $key ] ) . '" />';
			}
		}
		if ( '' !== $help ) {
			echo '<p class="lekhana-help">' . esc_html( $help ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * The screen.
	 */
	public static function screen() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tab = isset( $_GET['tab'] ) && 'features' === $_GET['tab'] ? 'features' : 'design'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab choice.
		echo '<div class="wrap lekhana-wrap lkdp-admin">';
		Lekhana_Admin::header( __( 'Comment design', 'lekhana-discussion-pro' ), __( 'How comments look on your site and which discussion tools readers get.', 'lekhana-discussion-pro' ) );
		echo '<nav class="lekhana-tabs"><a class="' . ( 'design' === $tab ? 'is-active' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=lekhana-comment-design' ) ) . '">' . esc_html__( 'Design', 'lekhana-discussion-pro' ) . '</a><a class="' . ( 'features' === $tab ? 'is-active' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=lekhana-comment-design&tab=features' ) ) . '">' . esc_html__( 'Features', 'lekhana-discussion-pro' ) . '</a></nav>';
		if ( 'features' === $tab ) {
			LKDP_Discussion::settings_form();
			echo '</div>';
			return;
		}
		$saved = get_option( self::OPTION, array() );
		$d     = self::sanitize( wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() ) );
		$posts = self::preview_posts();
		if ( ! LKDP_Discussion::get( 'enabled' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Lekhana comments are turned off on the Features tab, so your site still shows the theme\'s comments. The preview shows how they would look.', 'lekhana-discussion-pro' ) . '</p></div>';
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="lkdp-designer" class="lkdp-designer">
			<?php wp_nonce_field( 'lkdp_design' ); ?>
			<input type="hidden" name="action" value="lkdp_design" />
			<div class="lkdp-designer__side">
				<fieldset class="lkdp-styles">
					<legend class="lkdp-group__title"><?php esc_html_e( 'Style', 'lekhana-discussion-pro' ); ?></legend>
					<?php foreach ( self::styles() as $k => $st ) : ?>
						<label class="lkdp-style">
							<input type="radio" name="d[style]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $d['style'], $k ); ?> />
							<span class="lkdp-style__art lkdp-art-<?php echo esc_attr( $k ); ?>" aria-hidden="true"><i></i><i></i><i></i></span>
							<span class="lkdp-style__name"><?php echo esc_html( $st[0] ); ?></span>
							<span class="lkdp-style__desc"><?php echo esc_html( $st[1] ); ?></span>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<details class="lkdp-group" open><summary><?php esc_html_e( 'Colours and theme', 'lekhana-discussion-pro' ); ?></summary>
					<?php
					self::control( 'theme', __( 'Light or dark', 'lekhana-discussion-pro' ), $d );
					self::control( 'accent', __( 'Accent colour', 'lekhana-discussion-pro' ), $d, __( 'Buttons, links, active votes.', 'lekhana-discussion-pro' ) );
					self::control( 'bg', __( 'Section background', 'lekhana-discussion-pro' ), $d );
					self::control( 'card_bg', __( 'Comment background', 'lekhana-discussion-pro' ), $d );
					self::control( 'border_color', __( 'Lines and borders', 'lekhana-discussion-pro' ), $d );
					self::control( 'text_color', __( 'Text', 'lekhana-discussion-pro' ), $d );
					self::control( 'muted_color', __( 'Secondary text', 'lekhana-discussion-pro' ), $d, __( 'Custom colours are used in light mode; dark mode keeps its own readable palette.', 'lekhana-discussion-pro' ) );
					?>
				</details>
				<details class="lkdp-group"><summary><?php esc_html_e( 'Section layout', 'lekhana-discussion-pro' ); ?></summary>
					<?php
					self::control( 'heading', __( 'Title', 'lekhana-discussion-pro' ), $d );
					self::control( 'form_position', __( 'Comment form', 'lekhana-discussion-pro' ), $d );
					self::control( 'sticky_form', __( 'Keep a "Write a comment" bar in view while reading', 'lekhana-discussion-pro' ), $d );
					self::control( 'max_width', __( 'Maximum width', 'lekhana-discussion-pro' ), $d, __( 'Empty = the width of the article.', 'lekhana-discussion-pro' ) );
					?>
				</details>
				<details class="lkdp-group"><summary><?php esc_html_e( 'Comments', 'lekhana-discussion-pro' ); ?></summary>
					<?php
					self::control( 'card_style', __( 'Card', 'lekhana-discussion-pro' ), $d );
					self::control( 'radius', __( 'Corner radius', 'lekhana-discussion-pro' ), $d );
					self::control( 'spacing', __( 'Spacing', 'lekhana-discussion-pro' ), $d );
					self::control( 'indent', __( 'Reply indentation', 'lekhana-discussion-pro' ), $d );
					self::control( 'connectors', __( 'Thread lines', 'lekhana-discussion-pro' ), $d );
					?>
				</details>
				<details class="lkdp-group"><summary><?php esc_html_e( 'Avatars and names', 'lekhana-discussion-pro' ); ?></summary>
					<?php
					self::control( 'avatar_shape', __( 'Avatar shape', 'lekhana-discussion-pro' ), $d );
					self::control( 'avatar_size', __( 'Avatar size', 'lekhana-discussion-pro' ), $d );
					self::control( 'name_weight', __( 'Name weight', 'lekhana-discussion-pro' ), $d );
					self::control( 'badges', __( 'Badges', 'lekhana-discussion-pro' ), $d );
					self::control( 'badge_style', __( 'Badge look', 'lekhana-discussion-pro' ), $d );
					?>
				</details>
				<details class="lkdp-group"><summary><?php esc_html_e( 'Typography', 'lekhana-discussion-pro' ); ?></summary>
					<?php
					self::control( 'font', __( 'Font', 'lekhana-discussion-pro' ), $d );
					self::control( 'font_size', __( 'Text size', 'lekhana-discussion-pro' ), $d );
					?>
				</details>
				<details class="lkdp-group"><summary><?php esc_html_e( 'Buttons', 'lekhana-discussion-pro' ); ?></summary>
					<?php
					self::control( 'reply_style', __( 'Reply button', 'lekhana-discussion-pro' ), $d );
					self::control( 'vote_style', __( 'Votes and reactions', 'lekhana-discussion-pro' ), $d );
					?>
				</details>
				<details class="lkdp-group"><summary><?php esc_html_e( 'Dates and loading', 'lekhana-discussion-pro' ); ?></summary>
					<?php
					self::control( 'date_format', __( 'Date', 'lekhana-discussion-pro' ), $d );
					self::control( 'date_custom', __( 'Custom date format', 'lekhana-discussion-pro' ), $d, __( 'PHP date format, for example "j M Y, H:i".', 'lekhana-discussion-pro' ) );
					self::control( 'pagination', __( 'More comments', 'lekhana-discussion-pro' ), $d, __( 'How many per page is set on the Features tab.', 'lekhana-discussion-pro' ) );
					?>
				</details>
				<div class="lkdp-designer__save">
					<button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save design', 'lekhana-discussion-pro' ); ?></button>
					<button type="submit" name="reset" value="1" class="button" onclick="return confirm(this.dataset.q)" data-q="<?php esc_attr_e( 'Go back to the defaults of the chosen style?', 'lekhana-discussion-pro' ); ?>"><?php esc_html_e( 'Reset', 'lekhana-discussion-pro' ); ?></button>
				</div>
			</div>
			<div class="lkdp-designer__main">
				<div class="lkdp-designer__bar">
					<label class="screen-reader-text" for="lkdp-preview-post"><?php esc_html_e( 'Preview on', 'lekhana-discussion-pro' ); ?></label>
					<select id="lkdp-preview-post">
						<?php foreach ( $posts as $p ) : ?>
							<option value="<?php echo esc_url( get_permalink( $p ) ); ?>">
							<?php
							/* translators: 1: title, 2: number of comments. */
							echo esc_html( sprintf( __( '%1$s (%2$s comments)', 'lekhana-discussion-pro' ), wp_html_excerpt( get_the_title( $p ), 60, '…' ), number_format_i18n( $p->comment_count ) ) );
							?>
							</option>
						<?php endforeach; ?>
					</select>
					<div class="lkdp-devices" role="group" aria-label="<?php esc_attr_e( 'Preview size', 'lekhana-discussion-pro' ); ?>">
						<button type="button" class="button is-active" data-w="100%" aria-pressed="true"><?php esc_html_e( 'Desktop', 'lekhana-discussion-pro' ); ?></button>
						<button type="button" class="button" data-w="768px" aria-pressed="false"><?php esc_html_e( 'Tablet', 'lekhana-discussion-pro' ); ?></button>
						<button type="button" class="button" data-w="390px" aria-pressed="false"><?php esc_html_e( 'Phone', 'lekhana-discussion-pro' ); ?></button>
					</div>
					<span class="lkdp-designer__status lekhana-muted" role="status"></span>
				</div>
				<div class="lkdp-designer__frame">
					<?php if ( $posts ) : ?>
						<iframe id="lkdp-preview" title="<?php esc_attr_e( 'Preview', 'lekhana-discussion-pro' ); ?>" src="about:blank"></iframe>
					<?php else : ?>
						<div class="lekhana-empty"><?php esc_html_e( 'Publish a post to see the preview.', 'lekhana-discussion-pro' ); ?></div>
					<?php endif; ?>
				</div>
			</div>
		</form>
		<?php
		echo '</div>';
	}

	/* ---------------------------------------------------------------------------------------------
	 * Blogger Pro builder
	 * ------------------------------------------------------------------------------------------- */

	/**
	 * Give the builder's "Comments" widget the six designs.
	 *
	 * @param array $w Widgets.
	 * @return array
	 */
	public static function builder_widget( $w ) {
		if ( ! class_exists( 'LKBP_Builder' ) || ! method_exists( 'LKBP_Builder', 'f' ) ) {
			return $w;
		}
		$choices = array( '' => __( 'Site comment design', 'lekhana-discussion-pro' ) );
		foreach ( self::styles() as $k => $s ) {
			$choices[ $k ] = $s[0];
		}
		$fields = array(
			'lkdp_style' => LKBP_Builder::f( 'select', __( 'Design', 'lekhana-discussion-pro' ), array( 'choices' => $choices, 'default' => '' ) ),
			'lkdp_theme' => LKBP_Builder::f(
				'select',
				__( 'Light or dark', 'lekhana-discussion-pro' ),
				array(
					'choices' => array(
						''      => __( 'Site setting', 'lekhana-discussion-pro' ),
						'light' => __( 'Light', 'lekhana-discussion-pro' ),
						'dark'  => __( 'Dark', 'lekhana-discussion-pro' ),
						'auto'  => __( 'Auto', 'lekhana-discussion-pro' ),
					),
					'default' => '',
				)
			),
			'lkdp_note'  => LKBP_Builder::f( 'note', '', array( 'help' => __( 'Everything else comes from Lekhana Blog → Comment design.', 'lekhana-discussion-pro' ) ) ),
		);
		$base = isset( $w['comments'] ) ? $w['comments'] : array(
			'label' => __( 'Comments', 'lekhana-discussion-pro' ),
			'icon'  => 'comment',
			'cat'   => 'article',
			'kinds' => array( 'single' ),
		);
		$base['controls']            = isset( $base['controls'] ) ? $base['controls'] : array();
		$base['controls']['content'] = array(
			array(
				'label'  => __( 'Comments', 'lekhana-discussion-pro' ),
				'fields' => $fields,
			),
		);
		$base['render']              = array( __CLASS__, 'builder_render' );
		$w['comments']               = $base;
		return $w;
	}

	/**
	 * Builder widget output.
	 *
	 * @param array $settings Widget settings.
	 * @param array $node     Node.
	 * @param array $ctx      Context.
	 * @return string
	 */
	public static function builder_render( $settings, $node = array(), $ctx = array() ) {
		unset( $node );
		$post = isset( $ctx['post'] ) ? get_post( $ctx['post'] ) : get_post();
		if ( ! $post ) {
			return '';
		}
		$over = array(
			'style' => isset( $settings['lkdp_style'] ) ? (string) $settings['lkdp_style'] : '',
			'theme' => isset( $settings['lkdp_theme'] ) ? (string) $settings['lkdp_theme'] : '',
		);
		return self::with_design(
			$over,
			static function () use ( $post ) {
				if ( LKDP_Discussion::enabled_for( $post ) ) {
					return '<div class="lkbp-part lkbp-part--comments">' . LKDP_Discussion::render_section( $post ) . '</div>';
				}
				ob_start();
				$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- comments_template() reads the global post.
				setup_postdata( $post );
				comments_template();
				wp_reset_postdata();
				return '<div class="lkbp-part lkbp-part--comments">' . ob_get_clean() . '</div>';
			}
		);
	}
}
