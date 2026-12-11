<?php
/**
 * Small helpers shared by the Creative (part A) widgets: control shortcuts, images and star ratings.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Helpers for a widget.
 */
trait LGAEP_Creative_A {

	/**
	 * Colour control.
	 *
	 * @param string $name      Control name.
	 * @param string $label     Label.
	 * @param array  $selectors Selectors.
	 * @param array  $extra     More arguments.
	 */
	protected function lgaep_colour( $name, $label, $selectors, $extra = array() ) {
		$this->add_control(
			$name,
			array_merge(
				array(
					'label'     => $label,
					'type'      => Controls_Manager::COLOR,
					'selectors' => $selectors,
				),
				$extra
			)
		);
	}

	/**
	 * Typography group control.
	 *
	 * @param string $name     Control name.
	 * @param string $label    Label.
	 * @param string $selector CSS selector.
	 * @param array  $extra    More arguments.
	 */
	protected function lgaep_type( $name, $label, $selector, $extra = array() ) {
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array_merge(
				array(
					'name'     => $name,
					'label'    => $label,
					'selector' => $selector,
				),
				$extra
			)
		);
	}

	/**
	 * Responsive slider control.
	 *
	 * @param string   $name      Control name.
	 * @param string   $label     Label.
	 * @param array    $selectors Selectors.
	 * @param int      $max       Largest value.
	 * @param int|null $default   Default size (px or the first unit), null for none.
	 * @param array    $units     Units.
	 * @param array    $extra     More arguments.
	 */
	protected function lgaep_slider( $name, $label, $selectors, $max, $default = null, $units = array( 'px' ), $extra = array() ) {
		$range = array();
		foreach ( $units as $u ) {
			$range[ $u ] = array(
				'min' => 0,
				'max' => 'px' === $u ? $max : 100,
			);
		}
		$args = array(
			'label'      => $label,
			'type'       => Controls_Manager::SLIDER,
			'size_units' => $units,
			'range'      => $range,
			'selectors'  => $selectors,
		);
		if ( null !== $default ) {
			$args['default'] = array(
				'size' => $default,
				'unit' => $units[0],
			);
		}
		$this->add_responsive_control( $name, array_merge( $args, $extra ) );
	}

	/**
	 * On/off switch.
	 *
	 * @param string $name    Control name.
	 * @param string $label   Label.
	 * @param string $default 'yes' or ''.
	 * @param array  $extra   More arguments.
	 */
	protected function lgaep_switch( $name, $label, $default = 'yes', $extra = array() ) {
		$this->add_control(
			$name,
			array_merge(
				array(
					'label'        => $label,
					'type'         => Controls_Manager::SWITCHER,
					'default'      => $default,
					'return_value' => 'yes',
				),
				$extra
			)
		);
	}

	/**
	 * Select control.
	 *
	 * @param string $name    Control name.
	 * @param string $label   Label.
	 * @param array  $options Options.
	 * @param string $default Default.
	 * @param array  $extra   More arguments.
	 */
	protected function lgaep_select( $name, $label, $options, $default, $extra = array() ) {
		$this->add_control(
			$name,
			array_merge(
				array(
					'label'   => $label,
					'type'    => Controls_Manager::SELECT,
					'default' => $default,
					'options' => $options,
				),
				$extra
			)
		);
	}

	/**
	 * A value from a fixed list.
	 *
	 * @param array  $s       Settings.
	 * @param string $key     Setting.
	 * @param array  $allowed Allowed values.
	 * @return string
	 */
	protected function lgaep_pick( $s, $key, $allowed ) {
		return isset( $s[ $key ] ) && in_array( $s[ $key ], $allowed, true ) ? $s[ $key ] : $allowed[0];
	}

	/**
	 * Heading tag options.
	 *
	 * @return array
	 */
	protected static function lgaep_tags() {
		return array(
			'h2'  => 'H2',
			'h3'  => 'H3',
			'h4'  => 'H4',
			'h5'  => 'H5',
			'h6'  => 'H6',
			'div' => 'div',
			'p'   => 'p',
		);
	}

	/**
	 * Sample image URL from this plugin.
	 *
	 * @param string $name File name without "creative-a-" and ".svg".
	 * @return string
	 */
	protected static function lgaep_sample( $name ) {
		return LGAEP_URL . 'assets/img/creative-a-' . $name . '.svg';
	}

	/**
	 * An image from a media control, or a fallback URL.
	 *
	 * @param array  $media    Media control value.
	 * @param string $size     Image size.
	 * @param string $class    CSS class.
	 * @param string $alt      Alt text.
	 * @param string $fallback Fallback image URL.
	 * @param bool   $lazy     Lazy load.
	 * @return string
	 */
	protected function lgaep_img( $media, $size, $class, $alt, $fallback = '', $lazy = true ) {
		$id = isset( $media['id'] ) ? (int) $media['id'] : 0;
		if ( $id ) {
			$attr = array(
				'class' => $class,
				'alt'   => $alt,
			);
			if ( $lazy ) {
				$attr['loading'] = 'lazy';
			}
			$img = wp_get_attachment_image( $id, $size, false, $attr );
			if ( $img ) {
				return $img;
			}
		}
		$url = ! empty( $media['url'] ) ? $media['url'] : $fallback;
		if ( '' === (string) $url ) {
			return '';
		}
		return '<img class="' . esc_attr( $class ) . '" src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '"' . ( $lazy ? ' loading="lazy"' : '' ) . ' decoding="async" />';
	}

	/**
	 * Star rating markup (0 to 5, halves allowed).
	 *
	 * @param float $rating Rating.
	 * @param string $class CSS class.
	 * @return string
	 */
	protected function lgaep_stars( $rating, $class ) {
		$rating = max( 0, min( 5, round( (float) $rating * 2 ) / 2 ) );
		/* translators: %s: rating number out of five. */
		$label = sprintf( __( 'Rated %s out of 5', 'laghavi-addons-pro-for-elementor' ), number_format_i18n( $rating, floor( $rating ) === $rating ? 0 : 1 ) );
		$out   = '<div class="' . esc_attr( $class ) . '" role="img" aria-label="' . esc_attr( $label ) . '" style="--lgaep-rating:' . esc_attr( (string) ( $rating * 20 ) ) . '%">';
		$star  = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6-4.9-4.6 6.6-.8z"/></svg>';
		$out  .= '<span class="lgaep-stars__base">' . str_repeat( $star, 5 ) . '</span><span class="lgaep-stars__fill">' . str_repeat( $star, 5 ) . '</span></div>';
		return $out;
	}

	/**
	 * Review platforms.
	 *
	 * @return array key => label
	 */
	protected static function lgaep_platforms() {
		return array(
			''          => __( 'None', 'laghavi-addons-pro-for-elementor' ),
			'google'    => 'Google',
			'facebook'  => 'Facebook',
			'x'         => 'X (Twitter)',
			'linkedin'  => 'LinkedIn',
			'instagram' => 'Instagram',
			'star'      => __( 'Review site (star)', 'laghavi-addons-pro-for-elementor' ),
			'quote'     => __( 'Quote mark', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Small inline icon for a review platform, in its own colour.
	 *
	 * @param string $key Platform key.
	 * @return string
	 */
	protected static function lgaep_platform_svg( $key ) {
		$open = '<svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false">';
		switch ( $key ) {
			case 'google':
				return $open . '<path fill="#4285F4" d="M21.6 12.2c0-.7-.1-1.4-.2-2H12v3.9h5.4a4.6 4.6 0 0 1-2 3v2.5h3.2c1.9-1.7 3-4.3 3-7.4Z"/><path fill="#34A853" d="M12 22c2.7 0 5-.9 6.6-2.4l-3.2-2.5c-.9.6-2 1-3.4 1-2.6 0-4.8-1.8-5.6-4.1H3.1v2.6A10 10 0 0 0 12 22Z"/><path fill="#FBBC05" d="M6.4 14a6 6 0 0 1 0-3.9V7.5H3.1a10 10 0 0 0 0 9.1Z"/><path fill="#EA4335" d="M12 5.9c1.5 0 2.8.5 3.8 1.5l2.9-2.9A10 10 0 0 0 3.1 7.5l3.3 2.6C7.2 7.7 9.4 5.9 12 5.9Z"/></svg>';
			case 'star':
				return $open . '<rect width="24" height="24" rx="5" fill="#00a67e"/><path fill="#fff" d="M12 4.8l2.1 4.6 5 .5-3.8 3.4 1.1 4.9L12 15.7l-4.4 2.5 1.1-4.9L4.9 9.9l5-.5Z"/></svg>';
			case 'quote':
				return $open . '<path fill="currentColor" d="M3.5 18.5c0-5 2.3-9 6.2-11.3l1.1 1.7C8.6 10.5 7.4 12.3 7.3 14.4h3.2v6.1h-7Zm10 0c0-5 2.3-9 6.2-11.3l1.1 1.7c-2.2 1.6-3.4 3.4-3.5 5.5h3.2v6.1h-7Z"/></svg>';
			case 'facebook':
			case 'x':
			case 'linkedin':
			case 'instagram':
				$colours = array(
					'facebook'  => '#1877F2',
					'x'         => '#111111',
					'linkedin'  => '#0A66C2',
					'instagram' => '#E4405F',
				);
				return str_replace( 'fill="currentColor"', 'fill="' . $colours[ $key ] . '"', LGAE_Widget::social_svg( $key ) );
		}
		return '';
	}

	/**
	 * A colour from a repeater item (its own value, or the Elementor global colour picked for it), safe for inline CSS.
	 *
	 * @param array  $item Repeater item.
	 * @param string $key  Control name.
	 * @return string Empty when not set or not a plain colour.
	 */
	protected static function lgaep_item_colour( $item, $key ) {
		if ( ! empty( $item['__globals__'][ $key ] ) && preg_match( '/id=([a-zA-Z0-9_-]+)/', (string) $item['__globals__'][ $key ], $m ) ) {
			return 'var(--e-global-color-' . $m[1] . ')';
		}
		$v = isset( $item[ $key ] ) ? trim( (string) $item[ $key ] ) : '';
		return preg_match( '/^(#[0-9a-fA-F]{3,8}|(rgb|rgba|hsl|hsla)\([0-9.,%\s\/]+\)|[a-zA-Z]{3,20})$/', $v ) ? $v : '';
	}

	/**
	 * Inline style attribute from CSS custom properties, leaving out empty ones.
	 *
	 * @param array $vars name => value.
	 * @return string ' style="…"' or ''.
	 */
	protected static function lgaep_style_attr( $vars ) {
		$css = '';
		foreach ( $vars as $k => $v ) {
			if ( '' !== (string) $v ) {
				$css .= $k . ':' . $v . ';';
			}
		}
		return '' === $css ? '' : ' style="' . esc_attr( $css ) . '"';
	}
}
