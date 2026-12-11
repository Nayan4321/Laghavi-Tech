<?php
/**
 * Floating Contact Buttons: WhatsApp, call, email, Messenger, Telegram, text message or any link, fixed in a corner.
 * Three styles: a stack of buttons, one button that opens the list, or a chat bubble with a greeting.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

require_once __DIR__ . '/parts/marketing-helpers.php';

/**
 * Floating Contact Buttons widget.
 */
class LGAEP_Widget_Floating_Buttons extends LGAE_Widget {

	const LGAE_KEY = 'floating-buttons';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-commenting-o';
	}

	/**
	 * Channels.
	 *
	 * @return array
	 */
	public static function channels() {
		return array(
			'whatsapp'  => 'WhatsApp',
			'phone'     => __( 'Phone call', 'laghavi-addons-pro-for-elementor' ),
			'email'     => __( 'Email', 'laghavi-addons-pro-for-elementor' ),
			'messenger' => 'Messenger',
			'telegram'  => 'Telegram',
			'sms'       => __( 'Text message', 'laghavi-addons-pro-for-elementor' ),
			'custom'    => __( 'Any link', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_buttons', array( 'label' => __( 'Contact buttons', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'design',
			array(
				'label'   => __( 'Style', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'chat',
				'options' => array(
					'chat'   => __( 'Chat bubble with a greeting', 'laghavi-addons-pro-for-elementor' ),
					'toggle' => __( 'One button that opens the list', 'laghavi-addons-pro-for-elementor' ),
					'stack'  => __( 'All buttons, one above the other', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$r = new Repeater();
		$r->add_control(
			'channel',
			array(
				'label'   => __( 'Type', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'whatsapp',
				'options' => self::channels(),
			)
		);
		$r->add_control(
			'value',
			array(
				'label'       => __( 'Number, user name, email or link', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '+44 7700 900123',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'WhatsApp, phone and text: the number with country code. Messenger and Telegram: the user name. Any link: a full address.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$r->add_control(
			'label',
			array(
				'label'       => __( 'Label (tooltip)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Chat on WhatsApp', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$r->add_control(
			'message',
			array(
				'label'       => __( 'First message (WhatsApp and text) or email subject', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'condition'   => array( 'channel' => array( 'whatsapp', 'sms', 'email' ) ),
			)
		);
		$r->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'link',
				'options'   => LGAEP_Marketing_Icons::names(),
				'condition' => array( 'channel' => 'custom' ),
			)
		);
		$r->add_control(
			'color',
			array(
				'label' => __( 'Colour (empty = brand colour)', 'laghavi-addons-pro-for-elementor' ),
				'type'  => Controls_Manager::COLOR,
			)
		);
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Buttons', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array(
					array(
						'channel' => 'whatsapp',
						'value'   => '+44 7700 900123',
						'label'   => __( 'Chat on WhatsApp', 'laghavi-addons-pro-for-elementor' ),
						'message' => __( 'Hello! I have a question.', 'laghavi-addons-pro-for-elementor' ),
					),
					array(
						'channel' => 'phone',
						'value'   => '+44 20 7946 0000',
						'label'   => __( 'Call us', 'laghavi-addons-pro-for-elementor' ),
					),
					array(
						'channel' => 'email',
						'value'   => 'hello@example.com',
						'label'   => __( 'Send an email', 'laghavi-addons-pro-for-elementor' ),
					),
				),
				'title_field' => '{{{ label || channel }}}',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_chat',
			array(
				'label'     => __( 'Chat bubble', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'design' => 'chat' ),
			)
		);
		$this->add_control(
			'chat_avatar',
			array(
				'label'   => __( 'Photo', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => LGAEP_URL . 'assets/img/marketing-avatar.svg' ),
			)
		);
		$this->add_control(
			'chat_name',
			array(
				'label'   => __( 'Name', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Sophie from Support', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'chat_status',
			array(
				'label'   => __( 'Status line', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Usually replies within an hour', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'chat_greeting',
			array(
				'label'   => __( 'Greeting', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'default' => __( 'Hi there 👋 How can we help you today? Choose how you would like to reach us.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'chat_auto',
			array(
				'label'       => __( 'Open the bubble by itself after (seconds)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 600,
				'default'     => 0,
				'description' => __( '0 = never. Shown once per visit.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_main',
			array(
				'label'     => __( 'Main button', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'design!' => 'stack' ),
			)
		);
		$this->add_control(
			'main_icon',
			array(
				'label'   => __( 'Icon', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'chat',
				'options' => LGAEP_Marketing_Icons::names(),
			)
		);
		$this->add_control(
			'main_label',
			array(
				'label'   => __( 'Text next to it (optional)', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Need help?', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_place', array( 'label' => __( 'Position', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'position',
			array(
				'label'   => __( 'Corner', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'right',
				'options' => array(
					'right' => __( 'Bottom right', 'laghavi-addons-pro-for-elementor' ),
					'left'  => __( 'Bottom left', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'fixed',
			array(
				'label'        => __( 'Float over the page', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'Turn off to show the buttons where the widget is placed (for demos).', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_responsive_control(
			'offset_x',
			array(
				'label'      => __( 'Distance from the side', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 200 ) ),
				'default'    => array(
					'size' => 20,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-fab' => '--lgaep-fab-x: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'offset_y',
			array(
				'label'      => __( 'Distance from the bottom', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 300 ) ),
				'default'    => array(
					'size' => 20,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-fab' => '--lgaep-fab-y: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'tooltips',
			array(
				'label'   => __( 'Labels', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'hover',
				'options' => array(
					'hover'  => __( 'Show on hover and focus', 'laghavi-addons-pro-for-elementor' ),
					'always' => __( 'Always show', 'laghavi-addons-pro-for-elementor' ),
					'none'   => __( 'Hide (screen readers still hear them)', 'laghavi-addons-pro-for-elementor' ),
				),
				'condition' => array( 'design!' => 'chat' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Buttons', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'size',
			array(
				'label'      => __( 'Button size', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 36,
						'max' => 90,
					),
				),
				'default'    => array(
					'size' => 56,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-fab' => '--lgaep-fab-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'main_bg',
			array(
				'label'     => __( 'Main button colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#25d366',
				'selectors' => array( '{{WRAPPER}} .lgaep-fab' => '--lgaep-fab-main: {{VALUE}};' ),
				'condition' => array( 'design!' => 'stack' ),
			)
		);
		$this->add_control(
			'main_color',
			array(
				'label'     => __( 'Main button icon colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgaep-fab' => '--lgaep-fab-main-text: {{VALUE}};' ),
				'condition' => array( 'design!' => 'stack' ),
			)
		);
		$this->add_control(
			'pulse',
			array(
				'label'        => __( 'Gentle pulse on the main button', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'design!' => 'stack' ),
			)
		);
		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Chat card header colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#075e54',
				'selectors' => array( '{{WRAPPER}} .lgaep-fab' => '--lgaep-fab-head: {{VALUE}};' ),
				'condition' => array( 'design' => 'chat' ),
				'separator' => 'before',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_type',
				'label'    => __( 'Label font', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-fab__tip, {{WRAPPER}} .lgaep-fab__main-label, {{WRAPPER}} .lgaep-fab__row-label',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$items  = isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array();
		$design = in_array( $s['design'], array( 'chat', 'toggle', 'stack' ), true ) ? $s['design'] : 'chat';
		$pos    = 'left' === $s['position'] ? 'left' : 'right';
		$tips   = in_array( $s['tooltips'], array( 'hover', 'always', 'none' ), true ) ? $s['tooltips'] : 'hover';
		$list   = array();
		$names  = self::channels();
		foreach ( $items as $it ) {
			$ch  = isset( $names[ $it['channel'] ] ) ? $it['channel'] : 'custom';
			$url = LGAEP_Marketing_Icons::contact_url( $ch, $it['value'], isset( $it['message'] ) ? (string) $it['message'] : '' );
			if ( '' === $url ) {
				continue;
			}
			$icon   = 'custom' === $ch ? ( isset( $it['icon'] ) ? $it['icon'] : 'link' ) : $ch;
			$color  = ! empty( $it['color'] ) ? $it['color'] : LGAEP_Marketing_Icons::brand( $icon );
			$list[] = array(
				'id'       => $it['_id'],
				'url'      => $url,
				'icon'     => $icon,
				'label'    => '' !== trim( (string) $it['label'] ) ? $it['label'] : $names[ $ch ],
				'color'    => $color,
				'external' => in_array( $ch, array( 'whatsapp', 'messenger', 'telegram', 'custom' ), true ) && 0 === strpos( $url, 'http' ),
			);
		}
		if ( ! $list ) {
			return;
		}
		$fixed = 'yes' === $s['fixed'];
		$cls   = array( 'lgaep-fab', 'lgaep-fab--' . $design, 'lgaep-fab--' . $pos, 'lgaep-fab--tips-' . $tips );
		$cls[] = $fixed ? 'lgaep-fab--fixed' : 'lgaep-fab--inline';
		if ( 'yes' === $s['pulse'] ) {
			$cls[] = 'lgaep-fab--pulse';
		}
		$panel = 'lgaep-fab-panel-' . $this->get_id();
		$auto  = 'chat' === $design ? max( 0, (int) $s['chat_auto'] ) : 0;
		echo '<div class="' . esc_attr( implode( ' ', $cls ) ) . '" data-auto="' . esc_attr( $auto ) . '" data-id="' . esc_attr( $this->get_id() ) . '">';

		if ( 'stack' === $design ) {
			echo '<ul class="lgaep-fab__list">';
			foreach ( $list as $b ) {
				self::button( $b );
			}
			echo '</ul></div>';
			return;
		}

		echo '<div class="lgaep-fab__panel" id="' . esc_attr( $panel ) . '" hidden>';
		if ( 'chat' === $design ) {
			$avatar = ! empty( $s['chat_avatar']['url'] ) ? $s['chat_avatar']['url'] : '';
			echo '<div class="lgaep-fab__card" role="dialog" aria-label="' . esc_attr( $s['chat_name'] ? $s['chat_name'] : __( 'Contact us', 'laghavi-addons-pro-for-elementor' ) ) . '">';
			echo '<div class="lgaep-fab__head">';
			if ( $avatar ) {
				echo '<img class="lgaep-fab__avatar" src="' . esc_url( $avatar ) . '" alt="" width="44" height="44" loading="lazy" />';
			}
			echo '<div class="lgaep-fab__who">';
			if ( '' !== (string) $s['chat_name'] ) {
				echo '<p class="lgaep-fab__name">' . esc_html( $s['chat_name'] ) . '</p>';
			}
			if ( '' !== (string) $s['chat_status'] ) {
				echo '<p class="lgaep-fab__status"><span class="lgaep-fab__dot" aria-hidden="true"></span>' . esc_html( $s['chat_status'] ) . '</p>';
			}
			echo '</div>';
			echo '<button type="button" class="lgaep-fab__x" aria-label="' . esc_attr__( 'Close', 'laghavi-addons-pro-for-elementor' ) . '">' . LGAEP_Marketing_Icons::svg( 'close' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
			echo '</div><div class="lgaep-fab__body">';
			if ( '' !== (string) $s['chat_greeting'] ) {
				echo '<p class="lgaep-fab__bubble">' . nl2br( esc_html( $s['chat_greeting'] ) ) . '</p>';
			}
			echo '<ul class="lgaep-fab__rows">';
			foreach ( $list as $b ) {
				echo '<li><a class="lgaep-fab__row" href="' . esc_url( $b['url'] ) . '" style="' . esc_attr( '--lgaep-fab-c:' . $b['color'] ) . '"' . ( $b['external'] ? ' target="_blank" rel="noopener"' : '' ) . '>';
				echo '<span class="lgaep-fab__row-icon">' . LGAEP_Marketing_Icons::svg( $b['icon'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
				echo '<span class="lgaep-fab__row-label">' . esc_html( $b['label'] ) . '</span>';
				echo '<span class="lgaep-fab__row-go">' . LGAEP_Marketing_Icons::svg( 'arrow' ) . '</span></a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
			}
			echo '</ul></div></div>';
		} else {
			echo '<ul class="lgaep-fab__list">';
			foreach ( $list as $b ) {
				self::button( $b );
			}
			echo '</ul>';
		}
		echo '</div>';

		$label = (string) $s['main_label'];
		echo '<button type="button" class="lgaep-fab__main" aria-expanded="false" aria-controls="' . esc_attr( $panel ) . '"' . ( '' === $label ? ' aria-label="' . esc_attr__( 'Contact us', 'laghavi-addons-pro-for-elementor' ) . '"' : '' ) . '>';
		echo '<span class="lgaep-fab__main-icon lgaep-fab__main-icon--open">' . LGAEP_Marketing_Icons::svg( $s['main_icon'] ? $s['main_icon'] : 'chat' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		echo '<span class="lgaep-fab__main-icon lgaep-fab__main-icon--close">' . LGAEP_Marketing_Icons::svg( 'close' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		if ( '' !== $label ) {
			echo '<span class="lgaep-fab__main-label">' . esc_html( $label ) . '</span>';
		}
		echo '</button></div>';
	}

	/**
	 * One round button with its label.
	 *
	 * @param array $b Button.
	 */
	private static function button( $b ) {
		echo '<li class="lgaep-fab__item elementor-repeater-item-' . esc_attr( $b['id'] ) . '"><a class="lgaep-fab__btn" href="' . esc_url( $b['url'] ) . '" style="' . esc_attr( '--lgaep-fab-c:' . $b['color'] ) . '"' . ( $b['external'] ? ' target="_blank" rel="noopener"' : '' ) . '>';
		echo LGAEP_Marketing_Icons::svg( $b['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		echo '<span class="lgaep-fab__tip">' . esc_html( $b['label'] ) . '</span></a></li>';
	}
}
