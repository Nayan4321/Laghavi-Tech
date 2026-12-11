<?php
/**
 * Base class for every Laghavi widget.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Widget_Base;

/**
 * Base widget. A child sets LGAE_KEY (registry key) and gets its name, category and files from it.
 */
abstract class LGAE_Widget extends Widget_Base {

	/**
	 * Registry key, e.g. 'team'. Children override.
	 */
	const LGAE_KEY = '';

	/**
	 * Registry entry.
	 *
	 * @return array
	 */
	protected function spec() {
		$w = LGAE_Registry::widgets();
		return isset( $w[ static::LGAE_KEY ] ) ? $w[ static::LGAE_KEY ] : array();
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lgae-' . static::LGAE_KEY;
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		$s = $this->spec();
		return isset( $s['title'] ) ? $s['title'] : static::LGAE_KEY;
	}

	/**
	 * Category.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( LGAE_Plugin::CATEGORY );
	}

	/**
	 * Search words.
	 *
	 * @return array
	 */
	public function get_keywords() {
		$s = $this->spec();
		return array_merge( array( 'laghavi' ), isset( $s['keywords'] ) ? (array) $s['keywords'] : array() );
	}

	/**
	 * Styles this widget needs.
	 *
	 * @return array
	 */
	public function get_style_depends(): array {
		LGAE_Plugin::register_assets();
		$out = array( 'lgae-common' );
		if ( wp_style_is( 'lgae-' . static::LGAE_KEY, 'registered' ) ) {
			$out[] = 'lgae-' . static::LGAE_KEY;
		}
		return $out;
	}

	/**
	 * Scripts this widget needs.
	 *
	 * @return array
	 */
	public function get_script_depends(): array {
		LGAE_Plugin::register_assets();
		return wp_script_is( 'lgae-' . static::LGAE_KEY, 'registered' ) ? array( 'lgae-' . static::LGAE_KEY ) : array();
	}

	/**
	 * Lighter markup: no extra inner wrapper div (Elementor 3.24+). Style selectors use {{WRAPPER}} directly.
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/**
	 * Help link in the panel.
	 *
	 * @return string
	 */
	public function get_custom_help_url() {
		return 'https://laghavi.site/laghavi-addons-for-elementor/';
	}

	/**
	 * Small inline SVG social icons (no icon font needed).
	 *
	 * @param string $name facebook|x|linkedin|instagram|youtube|email|phone|website|tiktok|whatsapp.
	 * @return string SVG markup.
	 */
	public static function social_svg( $name ) {
		$p = array(
			'facebook'  => 'M14 8h3V4h-3c-2.8 0-4 1.7-4 4.3V10H7v4h3v10h4V14h3l1-4h-4V8.6c0-.4.3-.6.6-.6Z',
			'x'         => 'M17.8 3h3.3l-7.2 8.2L22.3 21h-6.6l-5.2-6.8L4.6 21H1.3l7.7-8.8L1 3h6.8l4.7 6.2Zm-1.2 16h1.8L6.6 4.9H4.7Z',
			'linkedin'  => 'M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5ZM3 9.5h4V21H3Zm7 0h3.8v1.7c.5-1 1.9-2 3.9-2 4.1 0 4.8 2.6 4.8 6.1V21h-4v-5c0-1.2 0-2.8-1.7-2.8S14 14.6 14 15.9V21h-4Z',
			'instagram' => 'M12 7.4a4.6 4.6 0 1 0 0 9.2 4.6 4.6 0 0 0 0-9.2Zm0 7.6a3 3 0 1 1 0-6 3 3 0 0 1 0 6Zm4.8-8.9a1.1 1.1 0 1 0 0 2.2 1.1 1.1 0 0 0 0-2.2ZM12 2c-2.7 0-3 0-4.1.1C4.3 2.2 2.2 4.3 2.1 7.9 2 9 2 9.3 2 12s0 3 .1 4.1c.1 3.6 2.2 5.7 5.8 5.8 1.1.1 1.4.1 4.1.1s3 0 4.1-.1c3.6-.1 5.7-2.2 5.8-5.8.1-1.1.1-1.4.1-4.1s0-3-.1-4.1c-.1-3.6-2.2-5.7-5.8-5.8C15 2 14.7 2 12 2Zm0 1.8c2.7 0 3 0 4 .1 2.6.1 3.9 1.4 4 4 .1 1 .1 1.3.1 4s0 3-.1 4c-.1 2.6-1.4 3.9-4 4-1 .1-1.3.1-4 .1s-3 0-4-.1c-2.6-.1-3.9-1.4-4-4-.1-1-.1-1.3-.1-4s0-3 .1-4c.1-2.6 1.4-3.9 4-4 1-.1 1.3-.1 4-.1Z',
			'youtube'   => 'M23 7.2a3 3 0 0 0-2.1-2.1C19 4.6 12 4.6 12 4.6s-7 0-8.9.5A3 3 0 0 0 1 7.2 31 31 0 0 0 .5 12a31 31 0 0 0 .5 4.8 3 3 0 0 0 2.1 2.1c1.9.5 8.9.5 8.9.5s7 0 8.9-.5a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .5-4.8 31 31 0 0 0-.5-4.8ZM9.8 15V9l5.8 3Z',
			'tiktok'    => 'M16.6 2h-3.4v13.4a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V9.1a6.4 6.4 0 1 0 5.4 6.3V8.6a7.9 7.9 0 0 0 4.6 1.5V6.7a4.6 4.6 0 0 1-4.6-4.7Z',
			'whatsapp'  => 'M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 11.9 11.9 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7a2.8 2.8 0 0 0 1.8-1.3 2.3 2.3 0 0 0 .2-1.3c-.1-.1-.2-.2-.5-.3Z',
			'email'     => 'M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Zm9 7.6L4.4 7H4v.8l8 6 8-6V7h-.4Z',
			'phone'     => 'M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.2 11.4 11.4 0 0 0 3.6.6 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11.4 11.4 0 0 0 .6 3.6 1 1 0 0 1-.3 1Z',
			'website'   => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm6.9 6h-3a15.7 15.7 0 0 0-1.4-3.6A8 8 0 0 1 18.9 8ZM12 4a14 14 0 0 1 1.9 4h-3.8A14 14 0 0 1 12 4ZM4.3 14a8.2 8.2 0 0 1 0-4h3.4a16.5 16.5 0 0 0 0 4Zm.8 2h3a15.7 15.7 0 0 0 1.4 3.6A8 8 0 0 1 5.1 16Zm3-8h-3a8 8 0 0 1 4.4-3.6A15.7 15.7 0 0 0 8.1 8ZM12 20a14 14 0 0 1-1.9-4h3.8A14 14 0 0 1 12 20Zm2.3-6H9.7a14.7 14.7 0 0 1 0-4h4.6a14.7 14.7 0 0 1 0 4Zm.3 5.6a15.7 15.7 0 0 0 1.3-3.6h3a8 8 0 0 1-4.3 3.6Zm1.7-5.6a16.5 16.5 0 0 0 0-4h3.4a8.2 8.2 0 0 1 0 4Z',
		);
		if ( ! isset( $p[ $name ] ) ) {
			return '';
		}
		return '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="currentColor" aria-hidden="true" focusable="false"><path d="' . esc_attr( $p[ $name ] ) . '"/></svg>';
	}
}
