<?php
/**
 * Share Buttons: plain share links (no third-party scripts), copy link, print and the phone's own share menu.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

require_once __DIR__ . '/parts/marketing-helpers.php';

/**
 * Share Buttons widget.
 */
class LGAEP_Widget_Share_Buttons extends LGAE_Widget {

	const LGAE_KEY = 'share-buttons';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-share';
	}

	/**
	 * The page address changes per page, so do not cache the output.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Networks.
	 *
	 * @return array key => label
	 */
	public static function networks() {
		return array(
			'facebook'  => 'Facebook',
			'x'         => 'X',
			'linkedin'  => 'LinkedIn',
			'whatsapp'  => 'WhatsApp',
			'pinterest' => 'Pinterest',
			'reddit'    => 'Reddit',
			'telegram'  => 'Telegram',
			'email'     => __( 'Email', 'laghavi-addons-pro-for-elementor' ),
			'copy'      => __( 'Copy link', 'laghavi-addons-pro-for-elementor' ),
			'print'     => __( 'Print', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_buttons', array( 'label' => __( 'Share buttons', 'laghavi-addons-pro-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'network',
			array(
				'label'   => __( 'Network', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'facebook',
				'options' => self::networks(),
			)
		);
		$r->add_control(
			'label',
			array(
				'label'       => __( 'Label (optional)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Network name', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$items = array();
		foreach ( array( 'facebook', 'x', 'linkedin', 'whatsapp', 'email', 'copy' ) as $n ) {
			$items[] = array( 'network' => $n );
		}
		$this->add_control(
			'buttons',
			array(
				'label'       => __( 'Buttons', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $items,
				'title_field' => '{{{ network }}}',
			)
		);
		$this->add_control(
			'view',
			array(
				'label'   => __( 'Show', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'both',
				'options' => array(
					'both' => __( 'Icon and label', 'laghavi-addons-pro-for-elementor' ),
					'icon' => __( 'Icon only', 'laghavi-addons-pro-for-elementor' ),
					'text' => __( 'Label only', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'native',
			array(
				'label'        => __( 'Phone share menu', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'add',
				'options'      => array(
					''        => __( 'Do not use', 'laghavi-addons-pro-for-elementor' ),
					'add'     => __( 'Add a “Share” button on phones', 'laghavi-addons-pro-for-elementor' ),
					'replace' => __( 'On phones, show only the “Share” button', 'laghavi-addons-pro-for-elementor' ),
				),
				'description'  => __( 'Uses the phone’s own share menu where the browser offers it.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'native_label',
			array(
				'label'     => __( 'Share button label', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Share', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'native!' => '' ),
			)
		);
		$this->add_control(
			'heading',
			array(
				'label'     => __( 'Text before the buttons', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Share this page', 'laghavi-addons-pro-for-elementor' ),
				'separator' => 'before',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_what', array( 'label' => __( 'What is shared', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'url_source',
			array(
				'label'   => __( 'Address', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'current',
				'options' => array(
					'current' => __( 'The page being viewed', 'laghavi-addons-pro-for-elementor' ),
					'custom'  => __( 'Another address', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'custom_url',
			array(
				'label'       => __( 'Address to share', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'dynamic'     => array( 'active' => true ),
				'options'     => false,
				'condition'   => array( 'url_source' => 'custom' ),
			)
		);
		$this->add_control(
			'share_text',
			array(
				'label'       => __( 'Text to share', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'The page title', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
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
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'inline',
				'options' => array(
					'inline'   => __( 'In a row', 'laghavi-addons-pro-for-elementor' ),
					'stretch'  => __( 'Fill the width', 'laghavi-addons-pro-for-elementor' ),
					'vertical' => __( 'Stacked', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'left',
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgaep-share' => '--lgaep-sh-align: {{VALUE}}; text-align: {{VALUE}};' ),
				'condition' => array( 'layout' => 'inline' ),
			)
		);
		$this->add_control(
			'shape',
			array(
				'label'   => __( 'Shape', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'rounded',
				'options' => array(
					'square'  => __( 'Square corners', 'laghavi-addons-pro-for-elementor' ),
					'rounded' => __( 'Rounded', 'laghavi-addons-pro-for-elementor' ),
					'pill'    => __( 'Pill / circle', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'skin',
			array(
				'label'   => __( 'Colours', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'brand',
				'options' => array(
					'brand'   => __( 'Brand colours, filled', 'laghavi-addons-pro-for-elementor' ),
					'outline' => __( 'Brand colours, outline', 'laghavi-addons-pro-for-elementor' ),
					'soft'    => __( 'Brand colours, soft', 'laghavi-addons-pro-for-elementor' ),
					'custom'  => __( 'My colours', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'Button colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => array( '{{WRAPPER}} .lgaep-share--custom' => '--lgaep-sh-custom: {{VALUE}};' ),
				'condition' => array( 'skin' => 'custom' ),
			)
		);
		$this->add_control(
			'btn_text',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgaep-share--custom' => '--lgaep-sh-text: {{VALUE}};' ),
				'condition' => array( 'skin' => 'custom' ),
			)
		);
		$this->add_responsive_control(
			'size',
			array(
				'label'      => __( 'Size', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 28,
						'max' => 72,
					),
				),
				'default'    => array(
					'size' => 42,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-share' => '--lgaep-sh-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space between', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'default'    => array(
					'size' => 8,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-share' => '--lgaep-sh-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_type',
				'label'    => __( 'Label font', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-share__label',
			)
		);
		$this->add_control(
			'heading_color',
			array(
				'label'     => __( 'Text before colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-share__heading' => 'color: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_type',
				'label'    => __( 'Text before font', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-share__heading',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Address of the page being viewed.
	 *
	 * @return string
	 */
	private static function current_url() {
		if ( is_singular() ) {
			return (string) get_permalink();
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		return home_url( $uri );
	}

	/**
	 * Share link for a network.
	 *
	 * @param string $n     Network.
	 * @param string $url   Address.
	 * @param string $text  Text.
	 * @param string $image Image (Pinterest).
	 * @return string
	 */
	public static function share_url( $n, $url, $text, $image = '' ) {
		$u = rawurlencode( $url );
		$t = rawurlencode( $text );
		switch ( $n ) {
			case 'facebook':
				return 'https://www.facebook.com/sharer/sharer.php?u=' . $u;
			case 'x':
				return 'https://x.com/intent/post?url=' . $u . '&text=' . $t;
			case 'linkedin':
				return 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u;
			case 'whatsapp':
				return 'https://wa.me/?text=' . rawurlencode( trim( $text . ' ' . $url ) );
			case 'pinterest':
				return 'https://www.pinterest.com/pin/create/button/?url=' . $u . '&description=' . $t . ( $image ? '&media=' . rawurlencode( $image ) : '' );
			case 'reddit':
				return 'https://www.reddit.com/submit?url=' . $u . '&title=' . $t;
			case 'telegram':
				return 'https://t.me/share/url?url=' . $u . '&text=' . $t;
			case 'email':
				return 'mailto:?subject=' . $t . '&body=' . rawurlencode( trim( $text . "\n\n" . $url ) );
		}
		return '';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$buttons = isset( $s['buttons'] ) && is_array( $s['buttons'] ) ? $s['buttons'] : array();
		$names   = self::networks();
		$view    = in_array( $s['view'], array( 'both', 'icon', 'text' ), true ) ? $s['view'] : 'both';
		$layout  = in_array( $s['layout'], array( 'inline', 'stretch', 'vertical' ), true ) ? $s['layout'] : 'inline';
		$shape   = in_array( $s['shape'], array( 'square', 'rounded', 'pill' ), true ) ? $s['shape'] : 'rounded';
		$skin    = in_array( $s['skin'], array( 'brand', 'outline', 'soft', 'custom' ), true ) ? $s['skin'] : 'brand';
		$native  = in_array( $s['native'], array( '', 'add', 'replace' ), true ) ? $s['native'] : '';

		$url = 'custom' === $s['url_source'] && ! empty( $s['custom_url']['url'] ) ? $s['custom_url']['url'] : self::current_url();
		if ( '' !== trim( (string) $s['share_text'] ) ) {
			$text = (string) $s['share_text'];
		} elseif ( is_singular() ) {
			$text = wp_strip_all_tags( get_the_title() );
		} else {
			$text = wp_strip_all_tags( wp_get_document_title() );
		}
		$image = is_singular() && has_post_thumbnail() ? (string) get_the_post_thumbnail_url( null, 'large' ) : '';

		$cls = array( 'lgaep-share', 'lgaep-share--' . $layout, 'lgaep-share--' . $shape, 'lgaep-share--' . $skin, 'lgaep-share--view-' . $view );
		if ( 'replace' === $native ) {
			$cls[] = 'lgaep-share--native-only';
		}
		$data = array(
			'url'    => $url,
			'title'  => $text,
			'copied' => __( 'Link copied', 'laghavi-addons-pro-for-elementor' ),
		);
		echo '<div class="' . esc_attr( implode( ' ', $cls ) ) . '" data-share="' . esc_attr( wp_json_encode( $data ) ) . '">';
		if ( '' !== trim( (string) $s['heading'] ) ) {
			echo '<p class="lgaep-share__heading">' . esc_html( $s['heading'] ) . '</p>';
		}
		echo '<ul class="lgaep-share__list">';
		if ( '' !== $native ) {
			$label = '' !== (string) $s['native_label'] ? $s['native_label'] : __( 'Share', 'laghavi-addons-pro-for-elementor' );
			echo '<li class="lgaep-share__item lgaep-share__item--native" hidden><button type="button" class="lgaep-share__btn" data-net="share" style="--lgaep-sh-brand:' . esc_attr( LGAEP_Marketing_Icons::brand( 'share' ) ) . '"' . ( 'icon' === $view ? ' aria-label="' . esc_attr( $label ) . '"' : '' ) . '>';
			echo self::inner( 'share', $label, $view ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in inner().
			echo '</button></li>';
		}
		foreach ( $buttons as $b ) {
			$n = isset( $b['network'] ) && isset( $names[ $b['network'] ] ) ? $b['network'] : '';
			if ( '' === $n ) {
				continue;
			}
			$label = '' !== trim( (string) $b['label'] ) ? $b['label'] : $names[ $n ];
			/* translators: %s: network name, e.g. Facebook. */
			$aria  = in_array( $n, array( 'copy', 'print' ), true ) ? $label : sprintf( __( 'Share on %s', 'laghavi-addons-pro-for-elementor' ), $names[ $n ] );
			$style = '--lgaep-sh-brand:' . LGAEP_Marketing_Icons::brand( $n );
			$icon  = 'copy' === $n ? 'link' : $n;
			echo '<li class="lgaep-share__item elementor-repeater-item-' . esc_attr( $b['_id'] ) . '">';
			if ( 'copy' === $n || 'print' === $n ) {
				echo '<button type="button" class="lgaep-share__btn" data-net="' . esc_attr( $n ) . '" style="' . esc_attr( $style ) . '"' . ( 'icon' === $view ? ' aria-label="' . esc_attr( $aria ) . '"' : '' ) . '>';
				echo self::inner( $icon, $label, $view ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in inner().
				echo '</button>';
			} else {
				$href = self::share_url( $n, $url, $text, $image );
				echo '<a class="lgaep-share__btn" data-net="' . esc_attr( $n ) . '" href="' . esc_url( $href ) . '"' . ( 'email' === $n ? '' : ' target="_blank" rel="noopener nofollow"' ) . ' style="' . esc_attr( $style ) . '"' . ( 'icon' === $view || $label !== $names[ $n ] ? ' aria-label="' . esc_attr( $aria ) . '"' : '' ) . '>';
				echo self::inner( $icon, $label, $view ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in inner().
				echo '</a>';
			}
			echo '</li>';
		}
		echo '</ul><span class="lgaep-share__status" role="status" aria-live="polite"></span></div>';
	}

	/**
	 * Icon and label.
	 *
	 * @param string $icon  Icon.
	 * @param string $label Label.
	 * @param string $view  both|icon|text.
	 * @return string
	 */
	private static function inner( $icon, $label, $view ) {
		$out = '';
		if ( 'text' !== $view ) {
			$out .= '<span class="lgaep-share__icon">' . LGAEP_Marketing_Icons::svg( $icon ) . '</span>';
		}
		if ( 'icon' !== $view ) {
			$out .= '<span class="lgaep-share__label">' . esc_html( $label ) . '</span>';
		}
		return $out;
	}
}
