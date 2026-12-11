<?php
/**
 * Role Manager: for each user role, choose full Elementor access, content only (no Style or Advanced tabs, and
 * style changes are not saved), or no access to the Elementor editor at all. Administrators always keep full access.
 *
 * Works with Elementor's own access checks: "no access" roles are added to Elementor's excluded roles list
 * (without changing the stored option) and "content only" roles get Elementor's "design" restriction.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-pro-helpers.php';

/**
 * Role Manager.
 */
class LGAEP_Ext_Role_Manager {

	const OPTION = 'lgaep_role_manager';
	const SLUG   = 'lgaep-role-manager';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'elementor/editor/user/restrictions', array( __CLASS__, 'restrictions' ), 20 );
		add_filter( 'option_elementor_exclude_user_roles', array( __CLASS__, 'excluded' ) );
		add_filter( 'default_option_elementor_exclude_user_roles', array( __CLASS__, 'excluded' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 40 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Stored choices: role => full|content|none.
	 *
	 * @return array
	 */
	public static function choices() {
		$v = get_option( self::OPTION, array() );
		return is_array( $v ) ? $v : array();
	}

	/**
	 * Roles with a given level (administrators never).
	 *
	 * @param string $level content|none.
	 * @return string[]
	 */
	public static function roles_with( $level ) {
		$out = array();
		foreach ( self::choices() as $role => $v ) {
			if ( $level === $v && 'administrator' !== $role ) {
				$out[] = (string) $role;
			}
		}
		return $out;
	}

	/**
	 * Content-only roles get Elementor's "design" restriction.
	 *
	 * @param array $restrictions role => list of restrictions.
	 * @return array
	 */
	public static function restrictions( $restrictions ) {
		$restrictions = is_array( $restrictions ) ? $restrictions : array();
		foreach ( self::roles_with( 'content' ) as $role ) {
			$restrictions[ $role ]   = isset( $restrictions[ $role ] ) ? (array) $restrictions[ $role ] : array();
			$restrictions[ $role ][] = 'design';
			$restrictions[ $role ]   = array_values( array_unique( $restrictions[ $role ] ) );
		}
		return $restrictions;
	}

	/**
	 * "No access" roles join Elementor's excluded roles.
	 *
	 * @param mixed $roles Stored excluded roles.
	 * @return array
	 */
	public static function excluded( $roles ) {
		$roles = is_array( $roles ) ? $roles : array();
		return array_values( array_unique( array_merge( $roles, self::roles_with( 'none' ) ) ) );
	}

	/**
	 * Menu item.
	 */
	public static function menu() {
		add_submenu_page( 'lgae', __( 'Role Manager', 'laghavi-addons-pro-for-elementor' ), __( 'Role Manager', 'laghavi-addons-pro-for-elementor' ), 'manage_options', self::SLUG, array( __CLASS__, 'screen' ) );
	}

	/**
	 * Settings API.
	 */
	public static function register() {
		register_setting(
			'lgaep_role_manager',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Clean the posted choices.
	 *
	 * @param mixed $in Posted.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$out   = array();
		$roles = wp_roles()->get_names();
		foreach ( (array) $in as $role => $v ) {
			$role = sanitize_key( $role );
			if ( isset( $roles[ $role ] ) && 'administrator' !== $role && in_array( $v, array( 'content', 'none' ), true ) ) {
				$out[ $role ] = $v;
			}
		}
		return $out;
	}

	/**
	 * The screen.
	 */
	public static function screen() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$choices = self::choices();
		$levels  = array(
			'full'    => __( 'Full access', 'laghavi-addons-pro-for-elementor' ),
			'content' => __( 'Content only', 'laghavi-addons-pro-for-elementor' ),
			'none'    => __( 'No access to Elementor', 'laghavi-addons-pro-for-elementor' ),
		);
		echo '<div class="wrap lgae-wrap"><h1>' . esc_html__( 'Role Manager', 'laghavi-addons-pro-for-elementor' ) . '</h1>';
		echo '<p>' . esc_html__( 'Content only: the user can change texts, images and links but not the Style and Advanced tabs; style changes they try to save are put back. No access: the user cannot open the Elementor editor (they can still use the WordPress editor if their role allows it). Administrators always have full access.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( 'lgaep_role_manager' );
		echo '<table class="widefat striped" style="max-width:820px"><thead><tr><th scope="col">' . esc_html__( 'Role', 'laghavi-addons-pro-for-elementor' ) . '</th>';
		foreach ( $levels as $label ) {
			echo '<th scope="col">' . esc_html( $label ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( wp_roles()->get_names() as $role => $name ) {
			if ( 'administrator' === $role ) {
				continue;
			}
			$cur = isset( $choices[ $role ] ) ? $choices[ $role ] : 'full';
			echo '<tr><th scope="row">' . esc_html( translate_user_role( $name ) ) . '</th>';
			foreach ( array_keys( $levels ) as $level ) {
				echo '<td><label><input type="radio" name="' . esc_attr( self::OPTION . '[' . $role . ']' ) . '" value="' . esc_attr( $level ) . '" ' . checked( $cur, $level, false ) . ' /> <span class="screen-reader-text">' . esc_html( $levels[ $level ] ) . '</span></label></td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table>';
		submit_button();
		echo '</form></div>';
	}
}
