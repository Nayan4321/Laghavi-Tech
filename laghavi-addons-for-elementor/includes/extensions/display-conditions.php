<?php
/**
 * Display Conditions: show or hide any widget, container, section or column by rules.
 * Rules are checked on the server, so a hidden element is not sent at all. Only the device rule
 * works with CSS, because the server cannot know the screen size.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Display Conditions.
 */
class LGAE_Ext_Display_Conditions {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAE_Ext::boot();
		LGAE_Ext::section( 'lgae_section_dc', __( 'Display Conditions', 'laghavi-addons-for-elementor' ), array( __CLASS__, 'controls' ) );
		foreach ( array( 'widget', 'container', 'section', 'column' ) as $type ) {
			add_filter( 'elementor/frontend/' . $type . '/should_render', array( __CLASS__, 'should_render' ), 10, 2 );
		}
		add_action( 'elementor/frontend/before_render', array( __CLASS__, 'before_render' ) );
		add_filter( 'elementor/element/is_dynamic_content', array( __CLASS__, 'is_dynamic' ), 10, 2 );
		LGAE_Ext::want( 'display-conditions', '"lgae_dc_enable":"yes"' );
	}

	/**
	 * Rule types.
	 *
	 * @return array
	 */
	private static function types() {
		$t = array(
			'login'    => __( 'Logged in or out', 'laghavi-addons-for-elementor' ),
			'role'     => __( 'User role', 'laghavi-addons-for-elementor' ),
			'device'   => __( 'Device', 'laghavi-addons-for-elementor' ),
			'date'     => __( 'Date range', 'laghavi-addons-for-elementor' ),
			'day'      => __( 'Day of the week', 'laghavi-addons-for-elementor' ),
			'time'     => __( 'Time of day', 'laghavi-addons-for-elementor' ),
			'page'     => __( 'Page or post', 'laghavi-addons-for-elementor' ),
			'param'    => __( 'URL parameter', 'laghavi-addons-for-elementor' ),
			'language' => __( 'Browser language', 'laghavi-addons-for-elementor' ),
		);
		if ( class_exists( 'WooCommerce' ) ) {
			$t['cart'] = __( 'WooCommerce cart', 'laghavi-addons-for-elementor' );
		}
		return $t;
	}

	/**
	 * User roles.
	 *
	 * @return array
	 */
	private static function roles() {
		$out = array( 'guest' => __( 'Visitor (not logged in)', 'laghavi-addons-for-elementor' ) );
		if ( function_exists( 'wp_roles' ) ) {
			foreach ( wp_roles()->get_names() as $k => $name ) {
				$out[ $k ] = translate_user_role( $name );
			}
		}
		return $out;
	}

	/**
	 * Controls.
	 *
	 * @param \Elementor\Controls_Stack $el Element.
	 */
	public static function controls( $el ) {
		$el->add_control(
			'lgae_dc_enable',
			array(
				'label'        => __( 'Use display conditions', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'render_type'  => 'none',
			)
		);
		$el->add_control(
			'lgae_dc_action',
			array(
				'label'       => __( 'When the rules match', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'show',
				'options'     => array(
					'show' => __( 'Show this element', 'laghavi-addons-for-elementor' ),
					'hide' => __( 'Hide this element', 'laghavi-addons-for-elementor' ),
				),
				'render_type' => 'none',
				'condition'   => array( 'lgae_dc_enable' => 'yes' ),
			)
		);
		$el->add_control(
			'lgae_dc_relation',
			array(
				'label'       => __( 'Rules must match', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'all',
				'options'     => array(
					'all' => __( 'All rules (AND)', 'laghavi-addons-for-elementor' ),
					'any' => __( 'Any rule (OR)', 'laghavi-addons-for-elementor' ),
				),
				'render_type' => 'none',
				'condition'   => array( 'lgae_dc_enable' => 'yes' ),
			)
		);

		$r = new Repeater();
		$r->add_control(
			'type',
			array(
				'label'   => __( 'Rule', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'login',
				'options' => self::types(),
			)
		);
		$r->add_control(
			'not',
			array(
				'label'        => __( 'Turn the rule around (is not)', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$r->add_control(
			'login',
			array(
				'label'     => __( 'Visitor is', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'in',
				'options'   => array(
					'in'  => __( 'Logged in', 'laghavi-addons-for-elementor' ),
					'out' => __( 'Logged out', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'type' => 'login' ),
			)
		);
		$r->add_control(
			'roles',
			array(
				'label'       => __( 'Roles', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => self::roles(),
				'label_block' => true,
				'condition'   => array( 'type' => 'role' ),
			)
		);
		$r->add_control(
			'devices',
			array(
				'label'       => __( 'Devices', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'default'     => array( 'desktop' ),
				'options'     => array(
					'desktop' => __( 'Desktop', 'laghavi-addons-for-elementor' ),
					'tablet'  => __( 'Tablet', 'laghavi-addons-for-elementor' ),
					'mobile'  => __( 'Mobile', 'laghavi-addons-for-elementor' ),
				),
				'label_block' => true,
				'description' => __( 'Uses the screen size (with CSS), so the element is still in the page code.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'type' => 'device' ),
			)
		);
		$r->add_control(
			'date_from',
			array(
				'label'       => __( 'From', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::DATE_TIME,
				'label_block' => true,
				'condition'   => array( 'type' => 'date' ),
			)
		);
		$r->add_control(
			'date_to',
			array(
				'label'       => __( 'To', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::DATE_TIME,
				'label_block' => true,
				'description' => __( 'Uses the time zone in Settings › General. Leave one empty for an open range.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'type' => 'date' ),
			)
		);
		$r->add_control(
			'days',
			array(
				'label'       => __( 'Days', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => array(
					'1' => __( 'Monday', 'laghavi-addons-for-elementor' ),
					'2' => __( 'Tuesday', 'laghavi-addons-for-elementor' ),
					'3' => __( 'Wednesday', 'laghavi-addons-for-elementor' ),
					'4' => __( 'Thursday', 'laghavi-addons-for-elementor' ),
					'5' => __( 'Friday', 'laghavi-addons-for-elementor' ),
					'6' => __( 'Saturday', 'laghavi-addons-for-elementor' ),
					'7' => __( 'Sunday', 'laghavi-addons-for-elementor' ),
				),
				'label_block' => true,
				'condition'   => array( 'type' => 'day' ),
			)
		);
		$time_picker = array(
			'enableTime' => true,
			'noCalendar' => true,
			'dateFormat' => 'H:i',
			'time_24hr'  => true,
		);
		$r->add_control(
			'time_from',
			array(
				'label'          => __( 'From', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => $time_picker,
				'default'        => '09:00',
				'condition'      => array( 'type' => 'time' ),
			)
		);
		$r->add_control(
			'time_to',
			array(
				'label'          => __( 'To', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => $time_picker,
				'default'        => '17:00',
				'description'    => __( 'A range like 22:00 to 06:00 runs over midnight.', 'laghavi-addons-for-elementor' ),
				'condition'      => array( 'type' => 'time' ),
			)
		);
		$r->add_control(
			'posts',
			array(
				'label'       => __( 'Page or post IDs or slugs', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '12, about-us, contact',
				'label_block' => true,
				'description' => __( 'Separate with commas. Use "home" for the front page.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'type' => 'page' ),
			)
		);
		$r->add_control(
			'param_name',
			array(
				'label'       => __( 'Parameter name', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'utm_source',
				'condition'   => array( 'type' => 'param' ),
			)
		);
		$r->add_control(
			'param_value',
			array(
				'label'       => __( 'Parameter value', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Leave empty to match any value. Note: page caching can keep one version of the page.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'type' => 'param' ),
			)
		);
		$r->add_control(
			'languages',
			array(
				'label'       => __( 'Language codes', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'en, de, fr-CA',
				'label_block' => true,
				'description' => __( 'Matches the first language the browser asks for. "en" also matches en-GB and en-US.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'type' => 'language' ),
			)
		);
		$r->add_control(
			'cart',
			array(
				'label'     => __( 'Cart is', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'empty',
				'options'   => array(
					'empty' => __( 'Empty', 'laghavi-addons-for-elementor' ),
					'items' => __( 'Has items', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'type' => 'cart' ),
			)
		);

		$el->add_control(
			'lgae_dc_rules',
			array(
				'label'       => __( 'Rules', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array( array( 'type' => 'login' ) ),
				'title_field' => '{{{ type }}}',
				'render_type' => 'none',
				'condition'   => array( 'lgae_dc_enable' => 'yes' ),
			)
		);
		$el->add_control(
			'lgae_dc_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'In the editor the element always shows. Preview the page to see the rules work.', 'laghavi-addons-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'lgae_dc_enable' => 'yes' ),
			)
		);
	}

	/**
	 * Is the element using conditions?
	 *
	 * @param \Elementor\Element_Base $el Element.
	 * @return array|null Settings when on.
	 */
	private static function settings( $el ) {
		$s = $el->get_settings();
		if ( empty( $s['lgae_dc_enable'] ) || 'yes' !== $s['lgae_dc_enable'] || empty( $s['lgae_dc_rules'] ) || ! is_array( $s['lgae_dc_rules'] ) ) {
			return null;
		}
		return $s;
	}

	/**
	 * Elements with conditions must not be cached by Elementor's element cache.
	 *
	 * @param bool  $dynamic Dynamic already.
	 * @param array $raw     Raw element data.
	 * @return bool
	 */
	public static function is_dynamic( $dynamic, $raw ) {
		if ( ! empty( $raw['settings']['lgae_dc_enable'] ) && 'yes' === $raw['settings']['lgae_dc_enable'] ) {
			return true;
		}
		return $dynamic;
	}

	/**
	 * Server rules: should the element be printed?
	 *
	 * @param bool                    $render Print it.
	 * @param \Elementor\Element_Base $el     Element.
	 * @return bool
	 */
	public static function should_render( $render, $el ) {
		if ( ! $render || LGAE_Ext::is_editor() ) {
			return $render;
		}
		$s = self::settings( $el );
		if ( ! $s ) {
			return $render;
		}
		return (bool) self::visible_on( $s );
	}

	/**
	 * Device rules: hide the element with CSS on the screens where it must not show.
	 *
	 * @param \Elementor\Element_Base $el Element.
	 */
	public static function before_render( $el ) {
		if ( LGAE_Ext::is_editor() ) {
			return;
		}
		$s = self::settings( $el );
		if ( ! $s ) {
			return;
		}
		$show = self::visible_on( $s );
		foreach ( array_diff( array( 'desktop', 'tablet', 'mobile' ), $show ) as $d ) {
			// Elementor's own responsive classes hide the element on that device.
			$el->add_render_attribute( '_wrapper', 'class', 'elementor-hidden-' . $d );
		}
	}

	/**
	 * Devices on which the element shows (empty: nowhere, so it is not printed).
	 *
	 * @param array $s Settings.
	 * @return array desktop, tablet, mobile.
	 */
	private static function visible_on( $s ) {
		$all     = array( 'desktop', 'tablet', 'mobile' );
		$any     = 'any' === $s['lgae_dc_relation'];
		$server  = array();
		$devices = null;
		foreach ( $s['lgae_dc_rules'] as $rule ) {
			$type = isset( $rule['type'] ) ? $rule['type'] : '';
			if ( 'device' === $type ) {
				$list = isset( $rule['devices'] ) ? array_intersect( $all, (array) $rule['devices'] ) : array();
				if ( ! empty( $rule['not'] ) ) {
					$list = array_diff( $all, $list );
				}
				if ( null === $devices ) {
					$devices = $list;
				} else {
					$devices = $any ? array_unique( array_merge( $devices, $list ) ) : array_intersect( $devices, $list );
				}
				continue;
			}
			if ( ! array_key_exists( $type, self::types() ) ) {
				continue;
			}
			$ok = self::check( $type, $rule );
			if ( ! empty( $rule['not'] ) ) {
				$ok = ! $ok;
			}
			$server[] = $ok;
		}
		if ( ! $server && null === $devices ) {
			return $all;
		}
		$s_match = $server ? ( $any ? in_array( true, $server, true ) : ! in_array( false, $server, true ) ) : null;
		$out     = array();
		foreach ( $all as $d ) {
			$d_match = null === $devices ? null : in_array( $d, $devices, true );
			if ( null === $s_match ) {
				$match = $d_match;
			} elseif ( null === $d_match ) {
				$match = $s_match;
			} else {
				$match = $any ? ( $s_match || $d_match ) : ( $s_match && $d_match );
			}
			if ( 'hide' === $s['lgae_dc_action'] ? ! $match : $match ) {
				$out[] = $d;
			}
		}
		return array_values( $out );
	}

	/**
	 * One rule.
	 *
	 * @param string $type Rule type.
	 * @param array  $r    Rule settings.
	 * @return bool
	 */
	private static function check( $type, $r ) {
		switch ( $type ) {
			case 'login':
				return ( 'out' === $r['login'] ) ? ! is_user_logged_in() : is_user_logged_in();

			case 'role':
				$want = isset( $r['roles'] ) ? (array) $r['roles'] : array();
				if ( ! is_user_logged_in() ) {
					return in_array( 'guest', $want, true );
				}
				$user = wp_get_current_user();
				return (bool) array_intersect( $want, (array) $user->roles );

			case 'date':
				$now  = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- Compared with local dates typed in the editor.
				$from = ! empty( $r['date_from'] ) ? strtotime( $r['date_from'] ) : false;
				$to   = ! empty( $r['date_to'] ) ? strtotime( $r['date_to'] ) : false;
				if ( $from && $now < $from ) {
					return false;
				}
				if ( $to && $now > $to ) {
					return false;
				}
				return (bool) ( $from || $to );

			case 'day':
				$days = isset( $r['days'] ) ? array_map( 'strval', (array) $r['days'] ) : array();
				return in_array( (string) current_time( 'N' ), $days, true );

			case 'time':
				$now  = self::minutes( current_time( 'H:i' ) );
				$from = self::minutes( isset( $r['time_from'] ) ? $r['time_from'] : '' );
				$to   = self::minutes( isset( $r['time_to'] ) ? $r['time_to'] : '' );
				if ( null === $from || null === $to ) {
					return false;
				}
				return $from <= $to ? ( $now >= $from && $now < $to ) : ( $now >= $from || $now < $to );

			case 'page':
				$list = array_filter( array_map( 'trim', explode( ',', strtolower( (string) $r['posts'] ) ) ) );
				if ( in_array( 'home', $list, true ) && is_front_page() ) {
					return true;
				}
				$obj = get_queried_object();
				if ( ! $obj instanceof WP_Post ) {
					return false;
				}
				return in_array( (string) $obj->ID, $list, true ) || in_array( strtolower( $obj->post_name ), $list, true );

			case 'param':
				$name = sanitize_key( (string) $r['param_name'] );
				// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only check of a public URL parameter.
				if ( '' === $name || ! isset( $_GET[ $name ] ) ) {
					return false;
				}
				$want = trim( (string) $r['param_value'] );
				$got  = is_string( $_GET[ $name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) : '';
				// phpcs:enable
				return '' === $want || $want === $got;

			case 'language':
				$header = isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) : '';
				$first  = strtolower( trim( (string) strtok( $header, ',;' ) ) );
				if ( '' === $first ) {
					return false;
				}
				foreach ( array_filter( array_map( 'trim', explode( ',', strtolower( (string) $r['languages'] ) ) ) ) as $code ) {
					$code = str_replace( '_', '-', $code );
					if ( $first === $code || 0 === strpos( $first, $code . '-' ) ) {
						return true;
					}
				}
				return false;

			case 'cart':
				if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
					return 'empty' === $r['cart'];
				}
				$empty = WC()->cart->is_empty();
				return 'empty' === $r['cart'] ? $empty : ! $empty;
		}
		return false;
	}

	/**
	 * "HH:MM" to minutes after midnight.
	 *
	 * @param string $t Time.
	 * @return int|null
	 */
	private static function minutes( $t ) {
		if ( ! preg_match( '/(\d{1,2}):(\d{2})/', (string) $t, $m ) ) {
			return null;
		}
		return ( (int) $m[1] ) * 60 + (int) $m[2];
	}
}
