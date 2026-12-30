<?php
/**
 * Front end: the popup script and the [parichaya_privacy] box.
 * The page HTML is the same for every visitor, so it works with page caching; the script decides.
 *
 * @package Parichaya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front end.
 */
class Parichaya_Front {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_shortcode( 'parichaya_privacy', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Show on this page?
	 *
	 * @return bool
	 */
	private static function wanted() {
		if ( ! Parichaya_Settings::get( 'enabled' ) || is_admin() || is_feed() || is_robots() || is_trackback() || is_embed() ) {
			return false;
		}
		$exclude = array_filter( array_map( 'absint', explode( ',', (string) Parichaya_Settings::get( 'exclude' ) ) ) );
		if ( $exclude && is_singular() && in_array( (int) get_queried_object_id(), $exclude, true ) ) {
			return false;
		}
		/**
		 * Show the Parichaya popup on this page.
		 *
		 * @param bool $show Show it.
		 */
		return (bool) apply_filters( 'parichaya_show_popup', true );
	}

	/**
	 * Script data.
	 *
	 * @return array
	 */
	public static function config() {
		$s       = Parichaya_Settings::all();
		$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
		return array(
			'rest'        => esc_url_raw( rest_url( Parichaya_Rest::NS . '/' ) ),
			'nonce'       => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
			'delay'       => (int) $s['delay'],
			'reask'       => (int) $s['reask_days'],
			'gpc'         => (bool) $s['respect_gpc'],
			'position'    => $s['position'],
			'version'     => Parichaya_Settings::consent_version(),
			'emailParam'  => $s['src_email_link'] ? $s['email_param'] : '',
			'nameParam'   => $s['src_email_link'] ? $s['name_param'] : '',
			'firstParam'  => $s['src_email_link'] ? $s['first_param'] : '',
			'lastParam'   => $s['src_email_link'] ? $s['last_param'] : '',
			'phoneParam'  => $s['src_email_link'] ? $s['phone_param'] : '',
			'privacyUrl'  => $s['privacy_link'] && $privacy && 'publish' === get_post_status( $privacy ) ? get_permalink( $privacy ) : '',
			'sync'        => (bool) $s['sync_return'],
			'othersWait'  => (int) apply_filters( 'parichaya_others_wait', 60 ),
			// One question only: after Allow, go straight on to Microsoft, Apple or Yahoo when no Google
			// account is found, instead of asking again with "Continue with …" buttons.
			'autoOthers'  => (bool) apply_filters( 'parichaya_auto_others', true ),
			'cookiePath'  => COOKIEPATH ? COOKIEPATH : '/',
			'secure'      => is_ssl(),
			'text'        => array(
				'title'       => Parichaya_Settings::text( 'title' ),
				'message'     => Parichaya_Settings::text( 'message' ),
				'allow'       => Parichaya_Settings::text( 'allow_label' ),
				'deny'        => Parichaya_Settings::text( 'deny_label' ),
				'thanks'      => Parichaya_Settings::text( 'thanks' ),
				'privacy'     => __( 'Privacy policy', 'parichaya' ),
				'working'     => __( 'One moment…', 'parichaya' ),
				'nogoogle'    => __( 'Thank you! We could not find an account to share from in this browser. Your choice is saved, and we will match it with your details if you share them with us later.', 'parichaya' ),
				'others'      => __( 'No Google account was found in this browser. You can share your name and email through another account, or skip.', 'parichaya' ),
				'othersWorking' => __( 'Please finish in the window that opened.', 'parichaya' ),
				/* translators: %s: Microsoft, Apple or Yahoo. */
				'othersGo'    => __( 'Thank you! Taking you to %s to share your name and email…', 'parichaya' ),
				'othersNone'  => __( 'Nothing was shared. You can try another account, or skip.', 'parichaya' ),
				'skip'        => __( 'Skip', 'parichaya' ),
				'pending'     => __( 'Thank you! Your choice is saved. Nothing else was shared for now.', 'parichaya' ),
				'error'       => __( 'Something went wrong, nothing was saved. Please try again later.', 'parichaya' ),
				'denied'      => __( 'No problem, nothing was shared.', 'parichaya' ),
				'nothing'     => __( 'Thank you! Your choice is saved. There were no details to share for now.', 'parichaya' ),
				'google'      => __( 'Please choose your Google account in the window that opened.', 'parichaya' ),
				'meTitle'     => __( 'Your details on this website', 'parichaya' ),
				'meNone'      => __( 'This website holds no details about you through Parichaya.', 'parichaya' ),
				/* translators: 1: name, 2: email, 3: where it came from, 4: date. */
				'meKnown'     => __( 'We hold your name (%1$s) and email (%2$s), shared from: %3$s, since %4$s.', 'parichaya' ),
				'mePhone'     => __( 'Phone', 'parichaya' ),
				'meCompany'   => __( 'Company website', 'parichaya' ),
				'meLocation'  => __( 'Approximate location', 'parichaya' ),
				'meIp'        => __( 'IP address', 'parichaya' ),
				'remove'      => __( 'Remove my details', 'parichaya' ),
				'removed'     => __( 'Your details were removed.', 'parichaya' ),
				'askAgain'    => __( 'Ask me again', 'parichaya' ),
				'askAgainOk'  => __( 'Done. You will be asked again on your next page.', 'parichaya' ),
				'noJs'        => __( 'This box needs JavaScript.', 'parichaya' ),
			),
		);
	}

	/**
	 * Style and script.
	 */
	public static function assets() {
		if ( ! self::wanted() ) {
			return;
		}
		$s = Parichaya_Settings::all();
		wp_enqueue_style( 'parichaya', PARICHAYA_URL . 'assets/css/parichaya.css', array(), parichaya_asset_version( 'assets/css/parichaya.css' ) );
		wp_add_inline_style(
			'parichaya',
			sprintf(
				':root{--parichaya-accent:%1$s;--parichaya-bg:%2$s;--parichaya-text:%3$s;--parichaya-radius:%4$dpx}',
				esc_attr( $s['accent'] ),
				esc_attr( $s['background'] ),
				esc_attr( $s['text_color'] ),
				(int) $s['radius']
			)
		);
		wp_enqueue_script( 'parichaya', PARICHAYA_URL . 'assets/js/parichaya.js', array(), parichaya_asset_version( 'assets/js/parichaya.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_add_inline_script( 'parichaya', 'window.parichayaConfig = ' . wp_json_encode( self::config() ) . ';', 'before' );
	}

	/**
	 * [parichaya_privacy]: shows visitors what is held about them, with "Remove my details" and "Ask me again".
	 *
	 * @return string
	 */
	public static function shortcode() {
		if ( ! wp_script_is( 'parichaya', 'enqueued' ) ) {
			// The popup is off or excluded on this page; the box still needs the script.
			wp_enqueue_style( 'parichaya', PARICHAYA_URL . 'assets/css/parichaya.css', array(), parichaya_asset_version( 'assets/css/parichaya.css' ) );
			wp_enqueue_script( 'parichaya', PARICHAYA_URL . 'assets/js/parichaya.js', array(), parichaya_asset_version( 'assets/js/parichaya.js' ), true );
			$cfg            = self::config();
			$cfg['boxOnly'] = true;
			wp_add_inline_script( 'parichaya', 'window.parichayaConfig = ' . wp_json_encode( $cfg ) . ';', 'before' );
		}
		return '<div class="parichaya-me" data-parichaya-me><p>' . esc_html__( 'Loading your privacy details…', 'parichaya' ) . '</p></div>';
	}
}
