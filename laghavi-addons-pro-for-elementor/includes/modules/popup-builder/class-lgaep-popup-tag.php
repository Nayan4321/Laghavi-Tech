<?php
/**
 * "Popup" dynamic tag: any link field can open or close a popup.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module as Tags;

/**
 * Popup link tag.
 */
class LGAEP_Popup_Tag extends Data_Tag {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lgaep-popup';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Popup', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Group.
	 *
	 * @return string
	 */
	public function get_group() {
		return 'lgaep';
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( Tags::URL_CATEGORY );
	}

	/**
	 * Settings shown in the tag's panel.
	 */
	protected function register_controls() {
		$this->add_control(
			'action',
			array(
				'label'   => __( 'Action', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'open',
				'options' => array(
					'open'  => __( 'Open a popup', 'laghavi-addons-pro-for-elementor' ),
					'close' => __( 'Close the popup this link is in', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'popup',
			array(
				'label'       => __( 'Popup', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array( '' => __( '— Choose —', 'laghavi-addons-pro-for-elementor' ) ) + LGAEP_Popup_Builder::options(),
				'default'     => '',
				'condition'   => array( 'action' => 'open' ),
				'description' => __( 'Make popups under Laghavi Addons › Popups.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
	}

	/**
	 * The link.
	 *
	 * @param array $options Options.
	 * @return string
	 */
	public function get_value( array $options = array() ) {
		if ( 'close' === $this->get_settings( 'action' ) ) {
			return '#lgaep-popup-close';
		}
		$id = absint( $this->get_settings( 'popup' ) );
		if ( ! $id ) {
			return '';
		}
		LGAEP_Popup_Builder::need( $id );
		return '#lgaep-popup-' . $id;
	}
}
