<?php
/**
 * Shared helpers for the Popups and marketing widgets: small inline SVG icons (no icon font).
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'LGAEP_Marketing_Icons' ) ) {

	/**
	 * Icons.
	 */
	class LGAEP_Marketing_Icons {

		/**
		 * Filled icons drawn for this plugin: name => path.
		 *
		 * @return array
		 */
		private static function filled() {
			return array(
				'telegram'  => 'M21.4 3.6 2.9 10.8c-1 .4-.9 1.8.1 2.1l4.6 1.4 1.8 5.5c.2.7 1.1.9 1.6.4l2.6-2.4 4.7 3.5c.6.4 1.4.1 1.6-.6l3-15.3c.2-.9-.7-1.6-1.6-1.3Zm-11.8 11-.5 3.4-1.2-4 9.6-6.4Z',
				'messenger' => 'M12 2C6.4 2 2 6.1 2 11.3c0 2.9 1.4 5.5 3.7 7.2V22l3.4-1.9c.9.3 1.9.4 2.9.4 5.6 0 10-4.1 10-9.2S17.6 2 12 2Zm1 12.4-2.5-2.7-5 2.7 5.5-5.9 2.6 2.7 4.9-2.7Z',
				'pinterest' => 'M12 2a10 10 0 0 0-3.6 19.3c-.1-.8-.2-2 0-2.9l1.2-5s-.3-.6-.3-1.5c0-1.4.8-2.5 1.8-2.5.9 0 1.3.6 1.3 1.4 0 .9-.5 2.2-.8 3.4-.2 1 .5 1.8 1.5 1.8 1.8 0 3.2-1.9 3.2-4.7 0-2.4-1.8-4.2-4.3-4.2-2.9 0-4.6 2.2-4.6 4.4 0 .9.3 1.8.8 2.3l.1.3-.3 1.2c0 .2-.2.2-.4.1-1.3-.6-2.1-2.5-2.1-4 0-3.3 2.4-6.3 6.9-6.3 3.6 0 6.4 2.6 6.4 6 0 3.6-2.3 6.5-5.4 6.5-1.1 0-2.1-.6-2.4-1.2l-.7 2.5c-.2.9-.9 2.1-1.3 2.8A10 10 0 1 0 12 2Z',
				'reddit'    => 'M22 12.1a2.2 2.2 0 0 0-3.7-1.6 10.8 10.8 0 0 0-5.8-1.8l1-4.6 3.2.7a1.6 1.6 0 1 0 .2-1l-3.7-.8a.5.5 0 0 0-.6.4l-1.1 5.3a10.8 10.8 0 0 0-5.9 1.8 2.2 2.2 0 1 0-2.4 3.6v.6c0 3.3 3.8 6 8.6 6s8.6-2.7 8.6-6v-.6a2.2 2.2 0 0 0 1.2-2ZM7 13.6a1.6 1.6 0 1 1 1.6 1.6A1.6 1.6 0 0 1 7 13.6Zm8.9 4.2a5.6 5.6 0 0 1-3.9 1.2 5.6 5.6 0 0 1-3.9-1.2.4.4 0 0 1 .6-.6 4.8 4.8 0 0 0 3.3 1 4.8 4.8 0 0 0 3.3-1 .4.4 0 0 1 .6.6Zm-.4-2.6a1.6 1.6 0 1 1 1.6-1.6 1.6 1.6 0 0 1-1.6 1.6Z',
				'sms'       => 'M4 3h16a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H9l-5 4v-4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm3.5 7a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6Zm4.5 0a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6Zm4.5 0a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6Z',
			);
		}

		/**
		 * Line icons drawn for this plugin: name => path.
		 *
		 * @return array
		 */
		private static function lines() {
			return array(
				'link'   => 'M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1.2 1.2M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1.2-1.2',
				'print'  => 'M7 9V3h10v6M7 18H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M7 14h10v7H7Z',
				'share'  => 'M21 5a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM9 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm12 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM8.6 13.5l6.8 4m0-11-6.8 4',
				'check'  => 'M5 12.5 9.5 17 19 7.5',
				'chat'   => 'M21 11.5a8.5 8.5 0 0 1-12.3 7.6L3.5 20.5l1.4-4.6A8.5 8.5 0 1 1 21 11.5Z',
				'close'  => 'M6 6l12 12M18 6 6 18',
				'lock'   => 'M6 11h12v10H6ZM8.5 11V7.5a3.5 3.5 0 0 1 7 0V11',
				'arrow'  => 'M5 12h14m-6-6 6 6-6 6',
				'menu'   => 'M4 7h16M4 12h16M4 17h16',
				'user'   => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0',
				'gift'   => 'M4 11h16v10H4ZM3 7h18v4H3Zm9 0v14M12 7S10.5 3 8 3a2 2 0 0 0 0 4m4 0s1.5-4 4-4a2 2 0 0 1 0 4',
				'globe'  => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm-9-9h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18',
				'mail'   => 'M3 6h18v12H3Zm0 0 9 7 9-7',
			);
		}

		/**
		 * All icon names with labels (for choosers).
		 *
		 * @return array
		 */
		public static function names() {
			return array(
				'whatsapp'  => 'WhatsApp',
				'phone'     => __( 'Phone', 'laghavi-addons-pro-for-elementor' ),
				'email'     => __( 'Email', 'laghavi-addons-pro-for-elementor' ),
				'messenger' => 'Messenger',
				'telegram'  => 'Telegram',
				'sms'       => __( 'Text message', 'laghavi-addons-pro-for-elementor' ),
				'facebook'  => 'Facebook',
				'instagram' => 'Instagram',
				'x'         => 'X (Twitter)',
				'linkedin'  => 'LinkedIn',
				'youtube'   => 'YouTube',
				'tiktok'    => 'TikTok',
				'pinterest' => 'Pinterest',
				'reddit'    => 'Reddit',
				'website'   => __( 'Website', 'laghavi-addons-pro-for-elementor' ),
				'link'      => __( 'Link', 'laghavi-addons-pro-for-elementor' ),
				'chat'      => __( 'Chat bubble', 'laghavi-addons-pro-for-elementor' ),
				'gift'      => __( 'Gift', 'laghavi-addons-pro-for-elementor' ),
				'mail'      => __( 'Envelope', 'laghavi-addons-pro-for-elementor' ),
				'globe'     => __( 'Globe', 'laghavi-addons-pro-for-elementor' ),
				'user'      => __( 'Person', 'laghavi-addons-pro-for-elementor' ),
				'arrow'     => __( 'Arrow', 'laghavi-addons-pro-for-elementor' ),
			);
		}

		/**
		 * Inline SVG.
		 *
		 * @param string $name Icon name.
		 * @return string SVG markup ('' when unknown).
		 */
		public static function svg( $name ) {
			$name   = (string) $name;
			$filled = self::filled();
			$lines  = self::lines();
			if ( isset( $filled[ $name ] ) ) {
				return '<svg class="lgaep-ico" viewBox="0 0 24 24" width="1em" height="1em" fill="currentColor" aria-hidden="true" focusable="false"><path d="' . esc_attr( $filled[ $name ] ) . '"/></svg>';
			}
			if ( isset( $lines[ $name ] ) ) {
				return '<svg class="lgaep-ico" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr( $lines[ $name ] ) . '"/></svg>';
			}
			if ( class_exists( 'LGAE_Widget' ) ) {
				$svg = LGAE_Widget::social_svg( $name );
				if ( '' !== $svg ) {
					return str_replace( '<svg ', '<svg class="lgaep-ico" ', $svg );
				}
			}
			return '';
		}

		/**
		 * Brand colours.
		 *
		 * @param string $name Network.
		 * @return string
		 */
		public static function brand( $name ) {
			$c = array(
				'whatsapp'  => '#25d366',
				'phone'     => '#2563eb',
				'email'     => '#475569',
				'mail'      => '#475569',
				'messenger' => '#0a7cff',
				'telegram'  => '#229ed9',
				'sms'       => '#16a34a',
				'facebook'  => '#1877f2',
				'instagram' => '#d62976',
				'x'         => '#111111',
				'linkedin'  => '#0a66c2',
				'youtube'   => '#ff0000',
				'tiktok'    => '#111111',
				'pinterest' => '#e60023',
				'reddit'    => '#ff4500',
				'link'      => '#334155',
				'copy'      => '#334155',
				'print'     => '#334155',
				'share'     => '#334155',
			);
			return isset( $c[ $name ] ) ? $c[ $name ] : '#334155';
		}

		/**
		 * Link for a contact channel.
		 *
		 * @param string $type    whatsapp|phone|email|messenger|telegram|sms|custom.
		 * @param string $value   Number, user name, address or URL.
		 * @param string $message Optional first message.
		 * @return string URL ('' when the value does not fit).
		 */
		public static function contact_url( $type, $value, $message = '' ) {
			$value = trim( (string) $value );
			if ( '' === $value ) {
				return '';
			}
			switch ( $type ) {
				case 'whatsapp':
					$digits = preg_replace( '/\D+/', '', $value );
					return $digits ? 'https://wa.me/' . $digits . ( '' !== $message ? '?text=' . rawurlencode( $message ) : '' ) : '';
				case 'phone':
					$num = preg_replace( '/[^\d+]/', '', $value );
					return $num ? 'tel:' . $num : '';
				case 'sms':
					$num = preg_replace( '/[^\d+]/', '', $value );
					return $num ? 'sms:' . $num . ( '' !== $message ? '?body=' . rawurlencode( $message ) : '' ) : '';
				case 'email':
					return is_email( $value ) ? 'mailto:' . $value . ( '' !== $message ? '?subject=' . rawurlencode( $message ) : '' ) : '';
				case 'messenger':
					return preg_match( '#^https?://#', $value ) ? $value : 'https://m.me/' . rawurlencode( ltrim( $value, '@' ) );
				case 'telegram':
					return preg_match( '#^https?://#', $value ) ? $value : 'https://t.me/' . rawurlencode( ltrim( $value, '@' ) );
				default:
					return $value;
			}
		}
	}
}
