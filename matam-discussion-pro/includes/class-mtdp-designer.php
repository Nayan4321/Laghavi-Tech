<?php
/**
 * Comment designer: screen "Comment design" (matam-comment-design) with a live preview of a real article.
 * Six display styles (traditional threaded, compact list, modern conversation cards, forum, minimal editorial,
 * social feed) and controls for layout, cards, avatars, typography, buttons, spacing, thread lines, colours,
 * badges, date format, pagination, sticky form and light/dark/auto. Output is CSS custom properties + classes on
 * the comment section, styled by assets/css/comments.css.
 *
 * API: MTDP_Designer::current(), ::defaults(), ::schema(), ::styles(), ::wrapper_attrs( $design = null ),
 *      ::style_avatar( $style ), ::with_design( $overrides, $callback ). Filter 'mtdp_design' ($design).
 * With Blogger Pro: the builder's "Comments" widget gets a "Design" choice and renders this comment area.
 *
 * @package MatamDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Designer.
 */
class MTDP_Designer {

	const OPTION = 'mtdp_design';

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
		add_action( 'matam_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'admin_post_mtdp_design', array( __CLASS__, 'save' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'mtbp_builder_widgets', array( __CLASS__, 'builder_widget' ), 20 );
	}

	/**
	 * The six styles: key => [label, description].
	 *
	 * @return array
	 */
	public static function styles() {
		return array(
			'traditional' => array( __( 'Traditional threaded', 'matam-discussion-pro' ), __( 'Classic nested replies with clear lines.', 'matam-discussion-pro' ) ),
			'compact'     => array( __( 'Compact list', 'matam-discussion-pro' ), __( 'Dense and quick to scan.', 'matam-discussion-pro' ) ),
			'cards'       => array( __( 'Conversation cards', 'matam-discussion-pro' ), __( 'Each discussion in its own card.', 'matam-discussion-pro' ) ),
			'forum'       => array( __( 'Forum', 'matam-discussion-pro' ), __( 'Author column with level and points.', 'matam-discussion-pro' ) ),
			'editorial'   => array( __( 'Minimal editorial', 'matam-discussion-pro' ), __( 'Quiet, typographic, magazine-like.', 'matam-discussion-pro' ) ),
			'social'      => array( __( 'Social feed', 'matam-discussion-pro' ), __( 'Chat bubbles and quick reactions.', 'matam-discussion-pro' ) ),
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
		$key   = class_exists( 'MTDP_Discussion' ) ? MTDP_Discussion::preview_key() : '';
		if ( $key ) {
			$p = get_transient( 'mtdp_dp_' . get_current_user_id() . '_' . $key );
			if ( is_array( $p ) ) {
				$d = self::sanitize( $p );
			}
		}
		if ( self::$override ) {
			$d = self::sanitize( array_merge( $d, self::$override ) );
		}
		return (array) apply_filters( 'mtdp_design', $d );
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
			'mtdp',
			'mtdp-s-' . $d['style'],
			'mtdp-t-' . $d['theme'],
			'mtdp-card-' . ( '' === $d['card_style'] ? 'auto' : $d['card_style'] ),
			'mtdp-av-' . $d['avatar_shape'],
			'mtdp-f-' . $d['font'],
			'mtdp-rb-' . $d['reply_style'],
			'mtdp-vb-' . $d['vote_style'],
			'mtdp-sp-' . $d['spacing'],
			'mtdp-con-' . $d['connectors'],
			'mtdp-bs-' . $d['badge_style'],
			'mtdp-h-' . $d['heading'],
			'mtdp-form-' . $d['form_position'],
		);
		if ( $d['sticky_form'] ) {
			$classes[] = 'mtdp-sticky';
		}
		if ( '' !== $d['bg'] ) {
			$classes[] = 'mtdp-has-bg';
		}
		if ( 'off' === $d['badges'] ) {
			$classes[] = 'mtdp-no-badges';
		}
		$avatar = '' === $d['avatar_size'] ? self::style_avatar( $d['style'] ) : (int) $d['avatar_size'];
		$vars   = array(
			'--mtdp-accent' => $d['accent'],
			'--mtdp-avatar' => $avatar . 'px',
		);
		$map    = array(
			'max_width'    => array( '--mtdp-maxw', 'px' ),
			'radius'       => array( '--mtdp-radius', 'px' ),
			'font_size'    => array( '--mtdp-fs', 'px' ),
			'indent'       => array( '--mtdp-indent', 'px' ),
			'name_weight'  => array( '--mtdp-name-w', '' ),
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
		Matam_Admin::add_page( 'matam-comment-design', __( 'Comment design', 'matam-discussion-pro' ), __( 'Comment design', 'matam-discussion-pro' ), 'manage_options', array( __CLASS__, 'screen' ), 56 );
	}

	/**
	 * Assets.
	 */
	public static function admin_assets() {
		if ( ! Matam_Admin::is_screen( array( 'matam-comment-design' ) ) ) {
			return;
		}
		wp_enqueue_style( 'mtdp-designer', MTDP_URL . 'assets/css/designer-admin.css', array( 'matam-admin' ), mtdp_asset_version( 'assets/css/designer-admin.css' ) );
		wp_enqueue_script( 'mtdp-designer', MTDP_URL . 'assets/js/designer-admin.js', array( 'matam-admin' ), mtdp_asset_version( 'assets/js/designer-admin.js' ), true );
		wp_localize_script(
			'mtdp-designer',
			'mtdpDesigner',
			array(
				'rest'       => esc_url_raw( rest_url( 'mtdp/v1/' ) ),
				'structural' => self::structural(),
				'saved'      => __( 'Design saved.', 'matam-discussion-pro' ),
				'unsaved'    => __( 'You have unsaved changes.', 'matam-discussion-pro' ),
			)
		);
	}

	/**
	 * Save.
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'matam-discussion-pro' ) );
		}
		check_admin_referer( 'mtdp_design' );
		$in = isset( $_POST['d'] ) && is_array( $_POST['d'] ) ? map_deep( wp_unslash( $_POST['d'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep, then by the schema.
		if ( ! empty( $_POST['reset'] ) ) {
			$in = array( 'style' => isset( $in['style'] ) ? $in['style'] : 'cards' );
		}
		update_option( self::OPTION, self::sanitize( $in ) );
		wp_safe_redirect( add_query_arg( array( 'page' => 'matam-comment-design', 'matam_msg' => 'saved' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * REST: preview a design without saving.
	 */
	public static function routes() {
		register_rest_route(
			'mtdp/v1',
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
		set_transient( 'mtdp_dp_' . get_current_user_id() . '_' . $key, $d, HOUR_IN_SECONDS );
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
		$types = class_exists( 'MTDP_Discussion' ) ? (array) MTDP_Discussion::get( 'post_types' ) : array( 'post' );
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
				'light' => __( 'Light', 'matam-discussion-pro' ),
				'dark'  => __( 'Dark', 'matam-discussion-pro' ),
				'auto'  => __( 'Auto (follows the visitor\'s device)', 'matam-discussion-pro' ),
			),
			'heading'       => array(
				'large'  => __( 'Large title with count', 'matam-discussion-pro' ),
				'small'  => __( 'Small title', 'matam-discussion-pro' ),
				'hidden' => __( 'No title', 'matam-discussion-pro' ),
			),
			'form_position' => array(
				'top'    => __( 'Above the comments', 'matam-discussion-pro' ),
				'bottom' => __( 'Below the comments', 'matam-discussion-pro' ),
			),
			'card_style'    => array(
				''       => __( 'Style default', 'matam-discussion-pro' ),
				'flat'   => __( 'Flat (no box)', 'matam-discussion-pro' ),
				'border' => __( 'Border', 'matam-discussion-pro' ),
				'shadow' => __( 'Shadow', 'matam-discussion-pro' ),
				'filled' => __( 'Filled background', 'matam-discussion-pro' ),
			),
			'avatar_shape'  => array(
				'circle'  => __( 'Circle', 'matam-discussion-pro' ),
				'rounded' => __( 'Rounded square', 'matam-discussion-pro' ),
				'square'  => __( 'Square', 'matam-discussion-pro' ),
				'hidden'  => __( 'No avatars', 'matam-discussion-pro' ),
			),
			'font'          => array(
				'inherit' => __( 'Same as the theme', 'matam-discussion-pro' ),
				'system'  => __( 'System sans-serif', 'matam-discussion-pro' ),
				'serif'   => __( 'Serif', 'matam-discussion-pro' ),
				'mono'    => __( 'Monospace', 'matam-discussion-pro' ),
				'rounded' => __( 'Rounded', 'matam-discussion-pro' ),
			),
			'name_weight'   => array(
				''    => __( 'Style default', 'matam-discussion-pro' ),
				'400' => __( 'Regular', 'matam-discussion-pro' ),
				'500' => __( 'Medium', 'matam-discussion-pro' ),
				'600' => __( 'Semi-bold', 'matam-discussion-pro' ),
				'700' => __( 'Bold', 'matam-discussion-pro' ),
				'800' => __( 'Extra bold', 'matam-discussion-pro' ),
			),
			'reply_style'   => array(
				'text'    => __( 'Text link', 'matam-discussion-pro' ),
				'pill'    => __( 'Filled pill', 'matam-discussion-pro' ),
				'outline' => __( 'Outlined button', 'matam-discussion-pro' ),
				'icon'    => __( 'Icon only', 'matam-discussion-pro' ),
			),
			'vote_style'    => array(
				'pill'    => __( 'Pills', 'matam-discussion-pro' ),
				'plain'   => __( 'Plain', 'matam-discussion-pro' ),
				'outline' => __( 'Outlined', 'matam-discussion-pro' ),
			),
			'spacing'       => array(
				'compact' => __( 'Compact', 'matam-discussion-pro' ),
				'normal'  => __( 'Normal', 'matam-discussion-pro' ),
				'relaxed' => __( 'Relaxed', 'matam-discussion-pro' ),
			),
			'connectors'    => array(
				'none'  => __( 'None', 'matam-discussion-pro' ),
				'line'  => __( 'Straight line', 'matam-discussion-pro' ),
				'curve' => __( 'Curved line', 'matam-discussion-pro' ),
			),
			'badges'        => array(
				'on'  => __( 'Show author, team and community badges', 'matam-discussion-pro' ),
				'off' => __( 'Hide badges', 'matam-discussion-pro' ),
			),
			'badge_style'   => array(
				'soft'    => __( 'Soft', 'matam-discussion-pro' ),
				'solid'   => __( 'Solid', 'matam-discussion-pro' ),
				'outline' => __( 'Outline', 'matam-discussion-pro' ),
			),
			'date_format'   => array(
				'relative' => __( 'Relative ("3 hours ago")', 'matam-discussion-pro' ),
				'absolute' => __( 'Date and time', 'matam-discussion-pro' ),
				'custom'   => __( 'Custom format', 'matam-discussion-pro' ),
			),
			'pagination'    => array(
				'load_more' => __( '"Load more" button', 'matam-discussion-pro' ),
				'lazy'      => __( 'Load more while scrolling', 'matam-discussion-pro' ),
				'numbers'   => __( 'Page numbers', 'matam-discussion-pro' ),
				'all'       => __( 'Everything at once', 'matam-discussion-pro' ),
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
		$id  = 'mtdp-d-' . $key;
		$lab = self::labels();
		echo '<div class="mtdp-ctl">';
		if ( 'bool' === $s[1] ) {
			echo '<label class="mtdp-ctl__check"><input type="hidden" name="d[' . esc_attr( $key ) . ']" value="0" /><input type="checkbox" id="' . esc_attr( $id ) . '" name="d[' . esc_attr( $key ) . ']" value="1" ' . checked( $d[ $key ], 1, false ) . ' /> ' . esc_html( $label ) . '</label>';
		} else {
			echo '<label class="mtdp-ctl__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
			if ( 'choice' === $s[1] ) {
				echo '<select id="' . esc_attr( $id ) . '" name="d[' . esc_attr( $key ) . ']">';
				foreach ( $s[2] as $v ) {
					$text = isset( $lab[ $key ][ $v ] ) ? $lab[ $key ][ $v ] : $v;
					echo '<option value="' . esc_attr( $v ) . '" ' . selected( (string) $d[ $key ], (string) $v, false ) . '>' . esc_html( $text ) . '</option>';
				}
				echo '</select>';
			} elseif ( 'color' === $s[1] ) {
				echo '<span class="mtdp-color"><input type="color" value="' . esc_attr( '' !== $d[ $key ] ? $d[ $key ] : '#ffffff' ) . '" data-for="' . esc_attr( $id ) . '" aria-label="' . esc_attr( $label ) . '" /><input type="text" id="' . esc_attr( $id ) . '" name="d[' . esc_attr( $key ) . ']" value="' . esc_attr( $d[ $key ] ) . '" placeholder="' . esc_attr__( 'Default', 'matam-discussion-pro' ) . '" pattern="#[0-9a-fA-F]{3,6}" size="8" />';
				if ( 'accent' !== $key ) {
					echo '<button type="button" class="button-link" data-clear="' . esc_attr( $id ) . '">' . esc_html__( 'Clear', 'matam-discussion-pro' ) . '</button>';
				}
				echo '</span>';
			} elseif ( 'num' === $s[1] ) {
				echo '<span class="mtdp-num"><input type="number" id="' . esc_attr( $id ) . '" name="d[' . esc_attr( $key ) . ']" value="' . esc_attr( $d[ $key ] ) . '" min="' . (int) $s[2][0] . '" max="' . (int) $s[2][1] . '" placeholder="' . esc_attr__( 'Auto', 'matam-discussion-pro' ) . '" /> px</span>';
			} else {
				echo '<input type="text" id="' . esc_attr( $id ) . '" name="d[' . esc_attr( $key ) . ']" value="' . esc_attr( $d[ $key ] ) . '" />';
			}
		}
		if ( '' !== $help ) {
			echo '<p class="matam-help">' . esc_html( $help ) . '</p>';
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
		echo '<div class="wrap matam-wrap mtdp-admin">';
		Matam_Admin::header( __( 'Comment design', 'matam-discussion-pro' ), __( 'How comments look on your site and which discussion tools readers get.', 'matam-discussion-pro' ) );
		echo '<nav class="matam-tabs"><a class="' . ( 'design' === $tab ? 'is-active' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=matam-comment-design' ) ) . '">' . esc_html__( 'Design', 'matam-discussion-pro' ) . '</a><a class="' . ( 'features' === $tab ? 'is-active' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=matam-comment-design&tab=features' ) ) . '">' . esc_html__( 'Features', 'matam-discussion-pro' ) . '</a></nav>';
		if ( 'features' === $tab ) {
			MTDP_Discussion::settings_form();
			echo '</div>';
			return;
		}
		$saved = get_option( self::OPTION, array() );
		$d     = self::sanitize( wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() ) );
		$posts = self::preview_posts();
		if ( ! MTDP_Discussion::get( 'enabled' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Matam comments are turned off on the Features tab, so your site still shows the theme\'s comments. The preview shows how they would look.', 'matam-discussion-pro' ) . '</p></div>';
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="mtdp-designer" class="mtdp-designer">
			<?php wp_nonce_field( 'mtdp_design' ); ?>
			<input type="hidden" name="action" value="mtdp_design" />
			<div class="mtdp-designer__side">
				<fieldset class="mtdp-styles">
					<legend class="mtdp-group__title"><?php esc_html_e( 'Style', 'matam-discussion-pro' ); ?></legend>
					<?php foreach ( self::styles() as $k => $st ) : ?>
						<label class="mtdp-style">
							<input type="radio" name="d[style]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $d['style'], $k ); ?> />
							<span class="mtdp-style__art mtdp-art-<?php echo esc_attr( $k ); ?>" aria-hidden="true"><i></i><i></i><i></i></span>
							<span class="mtdp-style__name"><?php echo esc_html( $st[0] ); ?></span>
							<span class="mtdp-style__desc"><?php echo esc_html( $st[1] ); ?></span>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<details class="mtdp-group" open><summary><?php esc_html_e( 'Colours and theme', 'matam-discussion-pro' ); ?></summary>
					<?php
					self::control( 'theme', __( 'Light or dark', 'matam-discussion-pro' ), $d );
					self::control( 'accent', __( 'Accent colour', 'matam-discussion-pro' ), $d, __( 'Buttons, links, active votes.', 'matam-discussion-pro' ) );
					self::control( 'bg', __( 'Section background', 'matam-discussion-pro' ), $d );
					self::control( 'card_bg', __( 'Comment background', 'matam-discussion-pro' ), $d );
					self::control( 'border_color', __( 'Lines and borders', 'matam-discussion-pro' ), $d );
					self::control( 'text_color', __( 'Text', 'matam-discussion-pro' ), $d );
					self::control( 'muted_color', __( 'Secondary text', 'matam-discussion-pro' ), $d, __( 'Custom colours are used in light mode; dark mode keeps its own readable palette.', 'matam-discussion-pro' ) );
					?>
				</details>
				<details class="mtdp-group"><summary><?php esc_html_e( 'Section layout', 'matam-discussion-pro' ); ?></summary>
					<?php
					self::control( 'heading', __( 'Title', 'matam-discussion-pro' ), $d );
					self::control( 'form_position', __( 'Comment form', 'matam-discussion-pro' ), $d );
					self::control( 'sticky_form', __( 'Keep a "Write a comment" bar in view while reading', 'matam-discussion-pro' ), $d );
					self::control( 'max_width', __( 'Maximum width', 'matam-discussion-pro' ), $d, __( 'Empty = the width of the article.', 'matam-discussion-pro' ) );
					?>
				</details>
				<details class="mtdp-group"><summary><?php esc_html_e( 'Comments', 'matam-discussion-pro' ); ?></summary>
					<?php
					self::control( 'card_style', __( 'Card', 'matam-discussion-pro' ), $d );
					self::control( 'radius', __( 'Corner radius', 'matam-discussion-pro' ), $d );
					self::control( 'spacing', __( 'Spacing', 'matam-discussion-pro' ), $d );
					self::control( 'indent', __( 'Reply indentation', 'matam-discussion-pro' ), $d );
					self::control( 'connectors', __( 'Thread lines', 'matam-discussion-pro' ), $d );
					?>
				</details>
				<details class="mtdp-group"><summary><?php esc_html_e( 'Avatars and names', 'matam-discussion-pro' ); ?></summary>
					<?php
					self::control( 'avatar_shape', __( 'Avatar shape', 'matam-discussion-pro' ), $d );
					self::control( 'avatar_size', __( 'Avatar size', 'matam-discussion-pro' ), $d );
					self::control( 'name_weight', __( 'Name weight', 'matam-discussion-pro' ), $d );
					self::control( 'badges', __( 'Badges', 'matam-discussion-pro' ), $d );
					self::control( 'badge_style', __( 'Badge look', 'matam-discussion-pro' ), $d );
					?>
				</details>
				<details class="mtdp-group"><summary><?php esc_html_e( 'Typography', 'matam-discussion-pro' ); ?></summary>
					<?php
					self::control( 'font', __( 'Font', 'matam-discussion-pro' ), $d );
					self::control( 'font_size', __( 'Text size', 'matam-discussion-pro' ), $d );
					?>
				</details>
				<details class="mtdp-group"><summary><?php esc_html_e( 'Buttons', 'matam-discussion-pro' ); ?></summary>
					<?php
					self::control( 'reply_style', __( 'Reply button', 'matam-discussion-pro' ), $d );
					self::control( 'vote_style', __( 'Votes and reactions', 'matam-discussion-pro' ), $d );
					?>
				</details>
				<details class="mtdp-group"><summary><?php esc_html_e( 'Dates and loading', 'matam-discussion-pro' ); ?></summary>
					<?php
					self::control( 'date_format', __( 'Date', 'matam-discussion-pro' ), $d );
					self::control( 'date_custom', __( 'Custom date format', 'matam-discussion-pro' ), $d, __( 'PHP date format, for example "j M Y, H:i".', 'matam-discussion-pro' ) );
					self::control( 'pagination', __( 'More comments', 'matam-discussion-pro' ), $d, __( 'How many per page is set on the Features tab.', 'matam-discussion-pro' ) );
					?>
				</details>
				<div class="mtdp-designer__save">
					<button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save design', 'matam-discussion-pro' ); ?></button>
					<button type="submit" name="reset" value="1" class="button" onclick="return confirm(this.dataset.q)" data-q="<?php esc_attr_e( 'Go back to the defaults of the chosen style?', 'matam-discussion-pro' ); ?>"><?php esc_html_e( 'Reset', 'matam-discussion-pro' ); ?></button>
				</div>
			</div>
			<div class="mtdp-designer__main">
				<div class="mtdp-designer__bar">
					<label class="screen-reader-text" for="mtdp-preview-post"><?php esc_html_e( 'Preview on', 'matam-discussion-pro' ); ?></label>
					<select id="mtdp-preview-post">
						<?php foreach ( $posts as $p ) : ?>
							<option value="<?php echo esc_url( get_permalink( $p ) ); ?>">
							<?php
							/* translators: 1: title, 2: number of comments. */
							echo esc_html( sprintf( __( '%1$s (%2$s comments)', 'matam-discussion-pro' ), wp_html_excerpt( get_the_title( $p ), 60, '…' ), number_format_i18n( $p->comment_count ) ) );
							?>
							</option>
						<?php endforeach; ?>
					</select>
					<div class="mtdp-devices" role="group" aria-label="<?php esc_attr_e( 'Preview size', 'matam-discussion-pro' ); ?>">
						<button type="button" class="button is-active" data-w="100%" aria-pressed="true"><?php esc_html_e( 'Desktop', 'matam-discussion-pro' ); ?></button>
						<button type="button" class="button" data-w="768px" aria-pressed="false"><?php esc_html_e( 'Tablet', 'matam-discussion-pro' ); ?></button>
						<button type="button" class="button" data-w="390px" aria-pressed="false"><?php esc_html_e( 'Phone', 'matam-discussion-pro' ); ?></button>
					</div>
					<span class="mtdp-designer__status matam-muted" role="status"></span>
				</div>
				<div class="mtdp-designer__frame">
					<?php if ( $posts ) : ?>
						<iframe id="mtdp-preview" title="<?php esc_attr_e( 'Preview', 'matam-discussion-pro' ); ?>" src="about:blank"></iframe>
					<?php else : ?>
						<div class="matam-empty"><?php esc_html_e( 'Publish a post to see the preview.', 'matam-discussion-pro' ); ?></div>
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
		if ( ! class_exists( 'MTBP_Builder' ) || ! method_exists( 'MTBP_Builder', 'f' ) ) {
			return $w;
		}
		$choices = array( '' => __( 'Site comment design', 'matam-discussion-pro' ) );
		foreach ( self::styles() as $k => $s ) {
			$choices[ $k ] = $s[0];
		}
		$fields = array(
			'mtdp_style' => MTBP_Builder::f( 'select', __( 'Design', 'matam-discussion-pro' ), array( 'choices' => $choices, 'default' => '' ) ),
			'mtdp_theme' => MTBP_Builder::f(
				'select',
				__( 'Light or dark', 'matam-discussion-pro' ),
				array(
					'choices' => array(
						''      => __( 'Site setting', 'matam-discussion-pro' ),
						'light' => __( 'Light', 'matam-discussion-pro' ),
						'dark'  => __( 'Dark', 'matam-discussion-pro' ),
						'auto'  => __( 'Auto', 'matam-discussion-pro' ),
					),
					'default' => '',
				)
			),
			'mtdp_note'  => MTBP_Builder::f( 'note', '', array( 'help' => __( 'Everything else comes from Matam Blog → Comment design.', 'matam-discussion-pro' ) ) ),
		);
		$base = isset( $w['comments'] ) ? $w['comments'] : array(
			'label' => __( 'Comments', 'matam-discussion-pro' ),
			'icon'  => 'comment',
			'cat'   => 'article',
			'kinds' => array( 'single' ),
		);
		$base['controls']            = isset( $base['controls'] ) ? $base['controls'] : array();
		$base['controls']['content'] = array(
			array(
				'label'  => __( 'Comments', 'matam-discussion-pro' ),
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
			'style' => isset( $settings['mtdp_style'] ) ? (string) $settings['mtdp_style'] : '',
			'theme' => isset( $settings['mtdp_theme'] ) ? (string) $settings['mtdp_theme'] : '',
		);
		return self::with_design(
			$over,
			static function () use ( $post ) {
				if ( MTDP_Discussion::enabled_for( $post ) ) {
					return '<div class="mtbp-part mtbp-part--comments">' . MTDP_Discussion::render_section( $post ) . '</div>';
				}
				ob_start();
				$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- comments_template() reads the global post.
				setup_postdata( $post );
				comments_template();
				wp_reset_postdata();
				return '<div class="mtbp-part mtbp-part--comments">' . ob_get_clean() . '</div>';
			}
		);
	}
}
