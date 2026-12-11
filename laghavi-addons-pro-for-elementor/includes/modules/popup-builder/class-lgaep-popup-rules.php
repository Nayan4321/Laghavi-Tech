<?php
/**
 * Popup builder: popup settings (defaults, cleaning) and the server-side "where does it show" rules.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Popup settings and rules.
 */
class LGAEP_Popup_Rules {

	const META = '_lgaep_popup';

	/**
	 * Layouts.
	 *
	 * @return array key => label
	 */
	public static function layouts() {
		return array(
			'modal'       => __( 'Centred box (modal)', 'laghavi-addons-pro-for-elementor' ),
			'slide'       => __( 'Slide-in in a corner', 'laghavi-addons-pro-for-elementor' ),
			'bar-top'     => __( 'Bar at the top', 'laghavi-addons-pro-for-elementor' ),
			'bar-bottom'  => __( 'Bar at the bottom', 'laghavi-addons-pro-for-elementor' ),
			'fullscreen'  => __( 'Full screen', 'laghavi-addons-pro-for-elementor' ),
			'panel-left'  => __( 'Side panel on the left', 'laghavi-addons-pro-for-elementor' ),
			'panel-right' => __( 'Side panel on the right', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Corners for the slide-in.
	 *
	 * @return array
	 */
	public static function corners() {
		return array(
			'bottom-right' => __( 'Bottom right', 'laghavi-addons-pro-for-elementor' ),
			'bottom-left'  => __( 'Bottom left', 'laghavi-addons-pro-for-elementor' ),
			'top-right'    => __( 'Top right', 'laghavi-addons-pro-for-elementor' ),
			'top-left'     => __( 'Top left', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Animations.
	 *
	 * @return array
	 */
	public static function animations() {
		return array(
			'none'        => __( 'None', 'laghavi-addons-pro-for-elementor' ),
			'fade'        => __( 'Fade', 'laghavi-addons-pro-for-elementor' ),
			'zoom'        => __( 'Zoom', 'laghavi-addons-pro-for-elementor' ),
			'slide-up'    => __( 'Slide up', 'laghavi-addons-pro-for-elementor' ),
			'slide-down'  => __( 'Slide down', 'laghavi-addons-pro-for-elementor' ),
			'slide-left'  => __( 'Slide from the right', 'laghavi-addons-pro-for-elementor' ),
			'slide-right' => __( 'Slide from the left', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Frequencies.
	 *
	 * @return array
	 */
	public static function frequencies() {
		return array(
			'always'  => __( 'Every time the triggers fire', 'laghavi-addons-pro-for-elementor' ),
			'session' => __( 'Once per visit (browser session)', 'laghavi-addons-pro-for-elementor' ),
			'days'    => __( 'Once every few days', 'laghavi-addons-pro-for-elementor' ),
			'once'    => __( 'Only once, ever', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Referrer rules.
	 *
	 * @return array
	 */
	public static function referrers() {
		return array(
			''         => __( 'Any (no rule)', 'laghavi-addons-pro-for-elementor' ),
			'external' => __( 'Came from another website', 'laghavi-addons-pro-for-elementor' ),
			'search'   => __( 'Came from a search engine', 'laghavi-addons-pro-for-elementor' ),
			'direct'   => __( 'Came directly (typed or bookmark)', 'laghavi-addons-pro-for-elementor' ),
			'contains' => __( 'Referring address contains…', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Places a popup can show on (or be kept off).
	 *
	 * @return array key => label
	 */
	public static function locations() {
		$out = array(
			'entire'   => __( 'Entire site', 'laghavi-addons-pro-for-elementor' ),
			'front'    => __( 'Front page', 'laghavi-addons-pro-for-elementor' ),
			'blog'     => __( 'Blog posts page', 'laghavi-addons-pro-for-elementor' ),
			'posts'    => __( 'All posts', 'laghavi-addons-pro-for-elementor' ),
			'pages'    => __( 'All pages', 'laghavi-addons-pro-for-elementor' ),
			'singular' => __( 'All single items (any post type)', 'laghavi-addons-pro-for-elementor' ),
			'archives' => __( 'All archives', 'laghavi-addons-pro-for-elementor' ),
			'category' => __( 'Category archives', 'laghavi-addons-pro-for-elementor' ),
			'tag'      => __( 'Tag archives', 'laghavi-addons-pro-for-elementor' ),
			'author'   => __( 'Author archives', 'laghavi-addons-pro-for-elementor' ),
			'search'   => __( 'Search results', 'laghavi-addons-pro-for-elementor' ),
			'404'      => __( '404 page', 'laghavi-addons-pro-for-elementor' ),
		);
		foreach ( get_post_types(
			array(
				'public'   => true,
				'_builtin' => false,
			),
			'objects'
		) as $pt ) {
			if ( 0 === strpos( $pt->name, 'lgae' ) || 'elementor_library' === $pt->name || 'e-landing-page' === $pt->name ) {
				continue;
			}
			/* translators: %s: post type name, e.g. Products. */
			$out[ 'pt-' . $pt->name ] = sprintf( __( 'Single: %s', 'laghavi-addons-pro-for-elementor' ), $pt->labels->name );
		}
		$out['specific'] = __( 'Specific pages or posts (IDs below)', 'laghavi-addons-pro-for-elementor' );
		return $out;
	}

	/**
	 * Default settings of a popup.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			// Layout.
			'layout'         => 'modal',
			'corner'         => 'bottom-right',
			'width'          => 600,
			'width_unit'     => 'px',
			'height'         => 0,
			'height_unit'    => 'px',
			'bg'             => '#ffffff',
			'radius'         => 12,
			'padding'        => 0,
			'shadow'         => 'yes',
			'overlay'        => 'yes',
			'overlay_color'  => '#0f172a',
			'overlay_alpha'  => 60,
			'close_button'   => 'yes',
			'close_position' => 'inside',
			'close_color'    => '#111827',
			'close_delay'    => 0,
			'anim_in'        => 'zoom',
			'anim_out'       => 'fade',
			'anim_speed'     => 300,
			'close_esc'      => 'yes',
			'close_overlay'  => 'yes',
			'lock_scroll'    => 'yes',
			'auto_close'     => 0,
			// Triggers.
			't_load'         => 'yes',
			't_load_delay'   => 3,
			't_scroll'       => '',
			't_scroll_pct'   => 50,
			't_element'      => '',
			't_element_sel'  => '',
			't_click'        => '',
			't_click_sel'    => '',
			't_idle'         => '',
			't_idle_secs'    => 30,
			't_exit'         => '',
			// Where (server).
			'display'        => array( 'entire' ),
			'display_ids'    => '',
			'exclude'        => array(),
			'exclude_ids'    => '',
			'users'          => 'all',
			'roles'          => array(),
			// Advanced rules (browser).
			'devices'        => array( 'desktop', 'tablet', 'mobile' ),
			'r_views'        => 0,
			'r_sessions'     => 0,
			'r_param'        => '',
			'r_param_value'  => '',
			'r_ref'          => '',
			'r_ref_text'     => '',
			// How often.
			'freq'           => 'always',
			'freq_days'      => 7,
			'stop_closed'    => '',
			'stop_sent'      => 'yes',
		);
	}

	/**
	 * Settings of one popup, merged with the defaults.
	 *
	 * @param int $id Popup ID.
	 * @return array
	 */
	public static function get( $id ) {
		$raw = get_post_meta( $id, self::META, true );
		return self::clean( is_array( $raw ) ? $raw : array(), ! is_array( $raw ) );
	}

	/**
	 * Clean settings (from the form or from the database).
	 *
	 * @param array $in        Raw values.
	 * @param bool  $use_empty When true, missing keys take the default; when false (a submitted form),
	 *                         a missing tick box means "off".
	 * @return array
	 */
	public static function clean( $in, $use_empty = true ) {
		$d   = self::defaults();
		$out = array();
		$yes = array( 'shadow', 'overlay', 'close_button', 'close_esc', 'close_overlay', 'lock_scroll', 't_load', 't_scroll', 't_element', 't_click', 't_idle', 't_exit', 'stop_closed', 'stop_sent' );
		foreach ( $yes as $k ) {
			if ( array_key_exists( $k, $in ) ) {
				$out[ $k ] = 'yes' === $in[ $k ] ? 'yes' : '';
			} else {
				$out[ $k ] = $use_empty ? $d[ $k ] : '';
			}
		}
		$pick = function ( $k, $list ) use ( $in, $d ) {
			$v = isset( $in[ $k ] ) ? (string) $in[ $k ] : $d[ $k ];
			return array_key_exists( $v, $list ) ? $v : $d[ $k ];
		};
		$out['layout']         = $pick( 'layout', self::layouts() );
		$out['corner']         = $pick( 'corner', self::corners() );
		$out['anim_in']        = $pick( 'anim_in', self::animations() );
		$out['anim_out']       = $pick( 'anim_out', self::animations() );
		$out['freq']           = $pick( 'freq', self::frequencies() );
		$out['r_ref']          = $pick( 'r_ref', self::referrers() );
		$out['width_unit']     = $pick(
			'width_unit',
			array(
				'px' => 1,
				'%'  => 1,
				'vw' => 1,
			)
		);
		$out['height_unit']    = $pick(
			'height_unit',
			array(
				'px' => 1,
				'vh' => 1,
			)
		);
		$out['close_position'] = $pick(
			'close_position',
			array(
				'inside'  => 1,
				'outside' => 1,
			)
		);
		$out['users']          = $pick(
			'users',
			array(
				'all' => 1,
				'in'  => 1,
				'out' => 1,
			)
		);
		$num = array(
			'width'         => array( 0, 3000 ),
			'height'        => array( 0, 3000 ),
			'radius'        => array( 0, 200 ),
			'padding'       => array( 0, 200 ),
			'overlay_alpha' => array( 0, 100 ),
			'close_delay'   => array( 0, 600 ),
			'anim_speed'    => array( 0, 3000 ),
			'auto_close'    => array( 0, 3600 ),
			't_load_delay'  => array( 0, 3600 ),
			't_scroll_pct'  => array( 1, 100 ),
			't_idle_secs'   => array( 1, 3600 ),
			'r_views'       => array( 0, 1000 ),
			'r_sessions'    => array( 0, 1000 ),
			'freq_days'     => array( 1, 3650 ),
		);
		foreach ( $num as $k => $range ) {
			$v         = isset( $in[ $k ] ) && '' !== $in[ $k ] ? (float) $in[ $k ] : $d[ $k ];
			$out[ $k ] = (int) round( max( $range[0], min( $range[1], $v ) ) );
		}
		foreach ( array( 'bg', 'overlay_color', 'close_color' ) as $k ) {
			$c         = isset( $in[ $k ] ) ? sanitize_hex_color( (string) $in[ $k ] ) : '';
			$out[ $k ] = $c ? $c : $d[ $k ];
		}
		foreach ( array( 't_element_sel', 't_click_sel', 'r_param', 'r_param_value', 'r_ref_text' ) as $k ) {
			$out[ $k ] = isset( $in[ $k ] ) ? trim( sanitize_text_field( (string) $in[ $k ] ) ) : '';
		}
		$loc = array_keys( self::locations() );
		foreach ( array( 'display', 'exclude' ) as $k ) {
			$v         = isset( $in[ $k ] ) ? (array) $in[ $k ] : ( $use_empty ? $d[ $k ] : array() );
			$out[ $k ] = array_values( array_intersect( array_map( 'sanitize_key', array_map( 'strval', $v ) ), array_map( 'sanitize_key', $loc ) ) );
			// Post type keys may hold characters sanitize_key keeps (letters, numbers, - and _), so they survive.
		}
		foreach ( array( 'display_ids', 'exclude_ids' ) as $k ) {
			$out[ $k ] = implode( ',', self::ids( isset( $in[ $k ] ) ? $in[ $k ] : '' ) );
		}
		$roles        = isset( $in['roles'] ) ? array_map( 'sanitize_key', (array) $in['roles'] ) : array();
		$out['roles'] = array_values( array_intersect( $roles, array_keys( self::roles() ) ) );
		$devices      = isset( $in['devices'] ) ? array_map( 'sanitize_key', (array) $in['devices'] ) : ( $use_empty ? $d['devices'] : array() );
		$out['devices'] = array_values( array_intersect( $devices, array( 'desktop', 'tablet', 'mobile' ) ) );
		return $out;
	}

	/**
	 * User roles.
	 *
	 * @return array key => name
	 */
	public static function roles() {
		$out = array();
		if ( function_exists( 'wp_roles' ) ) {
			foreach ( wp_roles()->get_names() as $k => $name ) {
				$out[ $k ] = translate_user_role( $name );
			}
		}
		return $out;
	}

	/**
	 * Turn "12, 40 7" into array( 12, 40, 7 ).
	 *
	 * @param string|array $raw Raw value.
	 * @return int[]
	 */
	public static function ids( $raw ) {
		if ( is_array( $raw ) ) {
			$raw = implode( ',', $raw );
		}
		$out = array_filter( array_map( 'absint', preg_split( '/[\s,]+/', (string) $raw ) ) );
		return array_values( array_unique( $out ) );
	}

	/**
	 * Does one location match the current request?
	 *
	 * @param string $loc Location key.
	 * @param int[]  $ids Specific IDs.
	 * @return bool
	 */
	public static function is( $loc, $ids ) {
		if ( 0 === strpos( $loc, 'pt-' ) ) {
			return is_singular( substr( $loc, 3 ) );
		}
		switch ( $loc ) {
			case 'entire':
				return true;
			case 'front':
				return is_front_page();
			case 'blog':
				return is_home();
			case 'posts':
				return is_singular( 'post' );
			case 'pages':
				return is_page();
			case 'singular':
				return is_singular();
			case 'archives':
				return is_archive() || ( is_home() && ! is_front_page() );
			case 'category':
				return is_category();
			case 'tag':
				return is_tag();
			case 'author':
				return is_author();
			case 'search':
				return is_search();
			case '404':
				return is_404();
			case 'specific':
				if ( ! $ids ) {
					return false;
				}
				$current = (int) get_queried_object_id();
				if ( is_home() && ! is_front_page() ) {
					$current = (int) get_option( 'page_for_posts' );
				}
				return $current && ( is_singular() || is_home() ) && in_array( $current, $ids, true );
		}
		return false;
	}

	/**
	 * Whether a popup may be printed on this request (pages, login state and roles).
	 * Devices, referrer, URL parameter and visit counts are checked in the browser, so cached pages stay right.
	 *
	 * @param array $m Popup settings.
	 * @return bool
	 */
	public static function matches( $m ) {
		if ( 'in' === $m['users'] && ! is_user_logged_in() ) {
			return false;
		}
		if ( 'out' === $m['users'] && is_user_logged_in() ) {
			return false;
		}
		if ( $m['roles'] ) {
			$user = wp_get_current_user();
			if ( ! is_user_logged_in() || ! array_intersect( $m['roles'], (array) $user->roles ) ) {
				return false;
			}
		}
		if ( ! $m['devices'] ) {
			return false;
		}
		// IDs typed in the box count even when "Specific pages or posts" is not ticked.
		$exclude_ids = self::ids( $m['exclude_ids'] );
		if ( $exclude_ids && ! in_array( 'specific', $m['exclude'], true ) ) {
			$m['exclude'][] = 'specific';
		}
		$display_ids = self::ids( $m['display_ids'] );
		if ( $display_ids && ! in_array( 'specific', $m['display'], true ) ) {
			$m['display'][] = 'specific';
		}
		foreach ( $m['exclude'] as $loc ) {
			if ( self::is( $loc, $exclude_ids ) ) {
				return false;
			}
		}
		foreach ( $m['display'] as $loc ) {
			if ( self::is( $loc, $display_ids ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a popup has at least one automatic trigger.
	 *
	 * @param array $m Popup settings.
	 * @return bool
	 */
	public static function has_trigger( $m ) {
		foreach ( array( 't_load', 't_scroll', 't_element', 't_click', 't_idle', 't_exit' ) as $k ) {
			if ( 'yes' === $m[ $k ] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Settings the browser script needs.
	 *
	 * @param int   $id Popup ID.
	 * @param array $m  Popup settings.
	 * @return array
	 */
	public static function for_js( $id, $m ) {
		$t = array();
		if ( 'yes' === $m['t_load'] ) {
			$t['load'] = $m['t_load_delay'];
		}
		if ( 'yes' === $m['t_scroll'] ) {
			$t['scroll'] = $m['t_scroll_pct'];
		}
		if ( 'yes' === $m['t_element'] && '' !== $m['t_element_sel'] ) {
			$t['element'] = $m['t_element_sel'];
		}
		if ( 'yes' === $m['t_click'] && '' !== $m['t_click_sel'] ) {
			$t['click'] = $m['t_click_sel'];
		}
		if ( 'yes' === $m['t_idle'] ) {
			$t['idle'] = $m['t_idle_secs'];
		}
		if ( 'yes' === $m['t_exit'] ) {
			$t['exit'] = 1;
		}
		$modal = in_array( $m['layout'], array( 'modal', 'fullscreen', 'panel-left', 'panel-right' ), true );
		return array(
			'id'         => (int) $id,
			'modal'      => $modal,
			'triggers'   => $t,
			'closeEsc'   => 'yes' === $m['close_esc'],
			'closeOver'  => 'yes' === $m['close_overlay'],
			'lock'       => $modal && 'yes' === $m['lock_scroll'],
			'closeDelay' => $m['close_delay'],
			'autoClose'  => $m['auto_close'],
			'speed'      => $m['anim_speed'],
			'devices'    => $m['devices'],
			'views'      => $m['r_views'],
			'sessions'   => $m['r_sessions'],
			'param'      => $m['r_param'],
			'paramValue' => $m['r_param_value'],
			'ref'        => $m['r_ref'],
			'refText'    => $m['r_ref_text'],
			'freq'       => $m['freq'],
			'days'       => $m['freq_days'],
			'stopClosed' => 'yes' === $m['stop_closed'],
			'stopSent'   => 'yes' === $m['stop_sent'],
		);
	}
}
