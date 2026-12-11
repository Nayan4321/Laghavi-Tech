<?php
/**
 * Checklist: a list of steps with tick boxes. Visitors can tick items (crossed out when done), see how many are done,
 * and keep their ticks in this browser. Or show a fixed list with tick and cross icons.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/creative-b-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Checklist widget.
 */
class LGAEP_Widget_Checklist extends LGAE_Widget {

	use LGAEP_Creative_B_Helpers;

	const LGAE_KEY = 'checklist';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-check-circle';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_items', array( 'label' => __( 'Checklist', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Launch checklist', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$r = new Repeater();
		$r->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Checklist item', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'note',
			array(
				'label'   => __( 'Small note', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'done',
			array(
				'label'        => __( 'Ticked', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$items = array();
		foreach ( array(
			array( __( 'Choose a domain name', 'laghavi-addons-pro-for-elementor' ), '', 'yes' ),
			array( __( 'Write the home page text', 'laghavi-addons-pro-for-elementor' ), __( 'Keep it short and clear', 'laghavi-addons-pro-for-elementor' ), 'yes' ),
			array( __( 'Add a contact form', 'laghavi-addons-pro-for-elementor' ), '', '' ),
			array( __( 'Test on a phone', 'laghavi-addons-pro-for-elementor' ), '', '' ),
			array( __( 'Tell your friends', 'laghavi-addons-pro-for-elementor' ), '', '' ),
		) as $row ) {
			$items[] = array(
				'text' => $row[0],
				'note' => $row[1],
				'done' => $row[2],
			);
		}
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $items,
				'title_field' => '{{{ text }}}',
			)
		);
		$this->add_control(
			'mode',
			array(
				'label'     => __( 'Visitors can tick items', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'separator' => 'before',
			)
		);
		$this->add_control(
			'save',
			array(
				'label'       => __( 'Remember ticks in this browser', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Saved only on the visitor\'s device (local storage), never sent to the site.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'mode' => 'yes' ),
			)
		);
		$this->add_control(
			'strike',
			array(
				'label'   => __( 'Cross out ticked items', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'progress',
			array(
				'label'     => __( 'Show how many are done', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => array( 'mode' => 'yes' ),
			)
		);
		$this->add_control(
			'reset',
			array(
				'label'     => __( 'Reset button', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => array( 'mode' => 'yes' ),
			)
		);
		$this->add_control(
			'shape',
			array(
				'label'   => __( 'Box shape', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'round',
				'options' => array(
					'round'  => __( 'Circle', 'laghavi-addons-pro-for-elementor' ),
					'square' => __( 'Rounded square', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'undone_icon',
			array(
				'label'     => __( 'Fixed list: icon for items not ticked', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'empty',
				'options'   => array(
					'empty' => __( 'Empty box', 'laghavi-addons-pro-for-elementor' ),
					'cross' => __( 'Cross', 'laghavi-addons-pro-for-elementor' ),
				),
				'condition' => array( 'mode!' => 'yes' ),
			)
		);
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_style', __( 'Checklist', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'accent', __( 'Tick colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-checklist', '--lgaep-cl-accent', '#10B981' );
		$this->lgaep_color( 'box_color', __( 'Empty box colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-checklist', '--lgaep-cl-box', '#CBD5E1' );
		$this->lgaep_color( 'item_bg', __( 'Item background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-checklist', '--lgaep-cl-bg' );
		$this->lgaep_color( 'text_color', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-checklist__text', 'color' );
		$this->lgaep_type( 'title_type', __( 'Title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-checklist__title' );
		$this->lgaep_type( 'text_type', __( 'Item font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-checklist__text' );
		$this->lgaep_px( 'gap', __( 'Space between items', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-checklist', '--lgaep-cl-gap', 10, 40 );
		$this->lgaep_px( 'box_size', __( 'Box size', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-checklist', '--lgaep-cl-size', 24, 48 );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? array_values( $s['items'] ) : array();
		if ( ! $items ) {
			return;
		}
		$live  = 'yes' === self::lgaep_val( $s, 'mode' );
		$shape = self::lgaep_pick( $s, 'shape', array( 'round', 'square' ), 'round' );
		$uid   = 'lgaep-cl-' . $this->get_id();
		$done  = 0;
		foreach ( $items as $it ) {
			if ( 'yes' === self::lgaep_val( $it, 'done' ) ) {
				++$done;
			}
		}
		$data = array(
			'save' => $live && 'yes' === self::lgaep_val( $s, 'save' ),
			'key'  => 'lgaep-checklist-' . get_the_ID() . '-' . $this->get_id(),
			/* translators: 1: items done, 2: all items. */
			'msg'  => __( '%1$d of %2$d done', 'laghavi-addons-pro-for-elementor' ),
		);
		$cls  = 'lgaep-checklist lgaep-checklist--' . $shape . ( 'yes' === self::lgaep_val( $s, 'strike' ) ? ' lgaep-checklist--strike' : '' ) . ( $live ? ' lgaep-checklist--live' : ' lgaep-checklist--fixed lgaep-checklist--undone-' . self::lgaep_pick( $s, 'undone_icon', array( 'empty', 'cross' ), 'empty' ) );
		echo '<div class="' . esc_attr( $cls ) . '"' . ( $live ? ' data-lgaep="' . esc_attr( wp_json_encode( $data ) ) . '"' : '' ) . '>';
		$title = self::lgaep_val( $s, 'title' );
		if ( '' !== $title || ( $live && 'yes' === self::lgaep_val( $s, 'progress' ) ) ) {
			echo '<div class="lgaep-checklist__head">';
			if ( '' !== $title ) {
				echo '<h3 class="lgaep-checklist__title" id="' . esc_attr( $uid . '-t' ) . '">' . esc_html( $title ) . '</h3>';
			}
			if ( $live && 'yes' === self::lgaep_val( $s, 'progress' ) ) {
				$pct = round( $done / count( $items ) * 100 );
				echo '<span class="lgaep-checklist__count" aria-live="polite">' . esc_html( sprintf( $data['msg'], $done, count( $items ) ) ) . '</span>';
				echo '<span class="lgaep-checklist__bar" aria-hidden="true"><span style="width:' . esc_attr( (string) $pct ) . '%"></span></span>';
			}
			echo '</div>';
		}
		echo '<ul class="lgaep-checklist__list"' . ( '' !== $title ? ' aria-labelledby="' . esc_attr( $uid . '-t' ) . '"' : '' ) . '>';
		foreach ( $items as $i => $it ) {
			$on   = 'yes' === self::lgaep_val( $it, 'done' );
			$note = self::lgaep_val( $it, 'note' );
			echo '<li class="lgaep-checklist__item elementor-repeater-item-' . esc_attr( $it['_id'] ) . ( $on ? ' is-done' : '' ) . '">';
			if ( $live ) {
				$id = $uid . '-' . $i;
				echo '<input class="lgaep-checklist__input" type="checkbox" id="' . esc_attr( $id ) . '" data-id="' . esc_attr( $i . '-' . substr( md5( self::lgaep_val( $it, 'text' ) ), 0, 8 ) ) . '"' . checked( $on, true, false ) . ( '' !== $note ? ' aria-describedby="' . esc_attr( $id . '-n' ) . '"' : '' ) . ' />';
				echo '<label class="lgaep-checklist__label" for="' . esc_attr( $id ) . '">';
			} else {
				echo '<span class="lgaep-checklist__label">';
			}
			echo '<span class="lgaep-checklist__box" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path class="lgaep-checklist__tick" d="M6 12.5l4 4L18 8.5" /><path class="lgaep-checklist__cross" d="M8 8l8 8M16 8l-8 8" /></svg></span>';
			echo '<span class="lgaep-checklist__text">' . esc_html( self::lgaep_val( $it, 'text' ) );
			if ( ! $live ) {
				echo '<span class="lgae-sr-only"> (' . esc_html( $on ? __( 'done', 'laghavi-addons-pro-for-elementor' ) : __( 'not done', 'laghavi-addons-pro-for-elementor' ) ) . ')</span>';
			}
			echo '</span>';
			echo $live ? '</label>' : '</span>';
			if ( '' !== $note ) {
				echo '<span class="lgaep-checklist__note"' . ( $live ? ' id="' . esc_attr( $uid . '-' . $i . '-n' ) . '"' : '' ) . '>' . esc_html( $note ) . '</span>';
			}
			echo '</li>';
		}
		echo '</ul>';
		if ( $live && 'yes' === self::lgaep_val( $s, 'reset' ) ) {
			echo '<button type="button" class="lgaep-checklist__reset">' . esc_html__( 'Clear all ticks', 'laghavi-addons-pro-for-elementor' ) . '</button>';
		}
		echo '</div>';
	}
}
