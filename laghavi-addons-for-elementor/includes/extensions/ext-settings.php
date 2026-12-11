<?php
/**
 * Site-wide extension settings (reading progress bar, scroll to top, table of contents):
 * one screen under Laghavi Addons › Extensions settings, stored in the lgae_ext_settings option,
 * plus a "Laghavi page extras" section in Elementor's page settings to turn them on or off per page.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

/**
 * Extension settings.
 */
class LGAE_Ext_Settings {

	const OPTION = 'lgae_ext_settings';
	const PAGE   = 'lgae-ext-settings';

	/**
	 * Groups: key => array( title, fields ).
	 *
	 * @var array
	 */
	private static $groups = array();

	/**
	 * Page settings controls: key => callback( $document ).
	 *
	 * @var array
	 */
	private static $doc = array();

	/**
	 * Hooks added.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Hooks (once).
	 */
	private static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'elementor/documents/register_controls', array( __CLASS__, 'document_controls' ) );
	}

	/**
	 * Add a group of fields.
	 *
	 * Field: name => array( type: checkbox|select|color|number|text|multi, label, default, options (select/multi), min, max, help ).
	 *
	 * @param string   $key    Group key.
	 * @param string   $title  Title.
	 * @param array    $fields Fields.
	 * @param callable $doc    Adds the per-page controls to Elementor's page settings.
	 */
	public static function add_group( $key, $title, $fields, $doc = null ) {
		self::boot();
		self::$groups[ $key ] = array(
			'title'  => $title,
			'fields' => $fields,
		);
		if ( $doc ) {
			self::$doc[ $key ] = $doc;
		}
	}

	/**
	 * All stored values with defaults.
	 *
	 * @param string $group Group key.
	 * @return array
	 */
	public static function get( $group ) {
		$all  = get_option( self::OPTION, array() );
		$all  = is_array( $all ) ? $all : array();
		$vals = isset( $all[ $group ] ) && is_array( $all[ $group ] ) ? $all[ $group ] : array();
		$out  = array();
		if ( isset( self::$groups[ $group ] ) ) {
			foreach ( self::$groups[ $group ]['fields'] as $name => $f ) {
				$out[ $name ] = array_key_exists( $name, $vals ) ? $vals[ $name ] : ( isset( $f['default'] ) ? $f['default'] : '' );
			}
		}
		return $out;
	}

	/**
	 * A value from the current page's Elementor page settings.
	 *
	 * @param string $key Setting key.
	 * @return mixed|null
	 */
	public static function page( $key ) {
		if ( ! is_singular() ) {
			return null;
		}
		$s = get_post_meta( get_queried_object_id(), '_elementor_page_settings', true );
		return is_array( $s ) && isset( $s[ $key ] ) && '' !== $s[ $key ] ? $s[ $key ] : null;
	}

	/**
	 * Is the queried page shown in Elementor's editor preview?
	 *
	 * @return bool
	 */
	public static function in_editor() {
		return class_exists( 'LGAE_Ext' ) && LGAE_Ext::is_editor();
	}

	/**
	 * Menu.
	 */
	public static function menu() {
		add_submenu_page( 'lgae', __( 'Extensions settings', 'laghavi-addons-for-elementor' ), __( 'Extensions settings', 'laghavi-addons-for-elementor' ), 'manage_options', self::PAGE, array( __CLASS__, 'screen' ) );
	}

	/**
	 * Settings API.
	 */
	public static function register() {
		register_setting(
			'lgae_ext',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Clean the posted values.
	 *
	 * @param mixed $in Posted.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$old = get_option( self::OPTION, array() );
		$out = is_array( $old ) ? $old : array();
		foreach ( self::$groups as $g => $group ) {
			$vals      = isset( $in[ $g ] ) && is_array( $in[ $g ] ) ? $in[ $g ] : array();
			$out[ $g ] = array();
			foreach ( $group['fields'] as $name => $f ) {
				$v = isset( $vals[ $name ] ) ? $vals[ $name ] : null;
				switch ( $f['type'] ) {
					case 'checkbox':
						$v = $v ? 1 : 0;
						break;
					case 'select':
						$v = ( null !== $v && isset( $f['options'][ $v ] ) ) ? (string) $v : $f['default'];
						break;
					case 'multi':
						$v = array_values( array_intersect( array_keys( $f['options'] ), array_map( 'strval', (array) $v ) ) );
						break;
					case 'color':
						$v = sanitize_hex_color( (string) $v );
						$v = $v ? $v : $f['default'];
						break;
					case 'number':
						$v = is_numeric( $v ) ? (int) $v : (int) $f['default'];
						$v = max( isset( $f['min'] ) ? $f['min'] : 0, min( isset( $f['max'] ) ? $f['max'] : 100000, $v ) );
						break;
					default:
						$v = sanitize_text_field( (string) $v );
				}
				$out[ $g ][ $name ] = $v;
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
		echo '<div class="wrap lgae-wrap"><h1>' . esc_html__( 'Extensions settings', 'laghavi-addons-for-elementor' ) . '</h1>';
		echo '<p class="lgae-intro">' . esc_html__( 'Site-wide extras. Any page built with Elementor can turn each one on or off for itself: open the page settings (cog icon) › Laghavi page extras.', 'laghavi-addons-for-elementor' ) . '</p>';
		if ( ! self::$groups ) {
			echo '<p>' . esc_html__( 'Turn on Reading Progress Bar, Scroll to Top or Table of Contents on the Widgets screen to see their settings here.', 'laghavi-addons-for-elementor' ) . '</p></div>';
			return;
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( 'lgae_ext' );
		foreach ( self::$groups as $g => $group ) {
			$vals = self::get( $g );
			echo '<h2>' . esc_html( $group['title'] ) . '</h2><table class="form-table" role="presentation"><tbody>';
			foreach ( $group['fields'] as $name => $f ) {
				$id    = 'lgae-' . $g . '-' . $name;
				$field = self::OPTION . '[' . $g . '][' . $name . ']';
				$v     = $vals[ $name ];
				echo '<tr><th scope="row">';
				if ( 'multi' !== $f['type'] ) {
					echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . '</label>';
				} else {
					echo esc_html( $f['label'] );
				}
				echo '</th><td>';
				switch ( $f['type'] ) {
					case 'checkbox':
						echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $field ) . '" value="1" ' . checked( ! empty( $v ), true, false ) . ' />';
						break;
					case 'select':
						echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $field ) . '">';
						foreach ( $f['options'] as $k => $label ) {
							echo '<option value="' . esc_attr( $k ) . '" ' . selected( (string) $v, (string) $k, false ) . '>' . esc_html( $label ) . '</option>';
						}
						echo '</select>';
						break;
					case 'multi':
						echo '<fieldset><legend class="screen-reader-text">' . esc_html( $f['label'] ) . '</legend>';
						foreach ( $f['options'] as $k => $label ) {
							echo '<label style="margin-right:14px"><input type="checkbox" name="' . esc_attr( $field ) . '[]" value="' . esc_attr( $k ) . '" ' . checked( in_array( (string) $k, array_map( 'strval', (array) $v ), true ), true, false ) . ' /> ' . esc_html( $label ) . '</label>';
						}
						echo '</fieldset>';
						break;
					case 'color':
						echo '<input type="color" id="' . esc_attr( $id ) . '" name="' . esc_attr( $field ) . '" value="' . esc_attr( $v ) . '" />';
						break;
					case 'number':
						echo '<input type="number" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $field ) . '" value="' . esc_attr( $v ) . '" min="' . esc_attr( isset( $f['min'] ) ? $f['min'] : 0 ) . '" max="' . esc_attr( isset( $f['max'] ) ? $f['max'] : 100000 ) . '" />';
						break;
					default:
						echo '<input type="text" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $field ) . '" value="' . esc_attr( $v ) . '" />';
				}
				if ( ! empty( $f['help'] ) ) {
					echo '<p class="description">' . esc_html( $f['help'] ) . '</p>';
				}
				echo '</td></tr>';
			}
			echo '</tbody></table>';
		}
		submit_button();
		echo '</form></div>';
	}

	/**
	 * "Laghavi page extras" in Elementor's page settings.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 */
	public static function document_controls( $document ) {
		if ( ! self::$doc || ! $document instanceof \Elementor\Core\DocumentTypes\PageBase ) {
			return;
		}
		$document->start_controls_section(
			'lgae_section_page_extras',
			array(
				'label' => __( 'Laghavi page extras', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);
		foreach ( self::$doc as $cb ) {
			call_user_func( $cb, $document );
		}
		$document->end_controls_section();
	}

	/**
	 * A "Site setting / On / Off" select for page settings.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 * @param string                        $key      Control key.
	 * @param string                        $label    Label.
	 */
	public static function switch_control( $document, $key, $label ) {
		$document->add_control(
			$key,
			array(
				'label'   => $label,
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''    => __( 'Site setting', 'laghavi-addons-for-elementor' ),
					'on'  => __( 'On for this page', 'laghavi-addons-for-elementor' ),
					'off' => __( 'Off for this page', 'laghavi-addons-for-elementor' ),
				),
			)
		);
	}

	/**
	 * Decide if a site-wide extra is on for this request.
	 *
	 * @param string $page_key Page setting key (on|off|'').
	 * @param bool   $global   On site-wide here.
	 * @return bool
	 */
	public static function is_on( $page_key, $global ) {
		$p = self::page( $page_key );
		if ( 'on' === $p ) {
			return true;
		}
		if ( 'off' === $p ) {
			return false;
		}
		return (bool) $global;
	}
}
