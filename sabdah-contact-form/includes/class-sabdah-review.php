<?php
/**
 * Review request: a small card on the Sabdah forms list asking for a review on WordPress.org.
 * It shows 14 days after install, once the site has 10 entries. "Maybe later" brings it back
 * 14 days later; "Rate Sabdah" or "I already did" hide it for good.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Review request.
 */
class Sabdah_Review {

	const INSTALLED   = 'sabdah_installed';
	const META        = 'sabdah_review';
	const FIRST       = 14 * DAY_IN_SECONDS;
	const WAIT        = 14 * DAY_IN_SECONDS;
	const MIN_ENTRIES = 10;
	const URL         = 'https://wordpress.org/support/plugin/sabdah-contact-form/reviews/#new-post';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'remember_install' ) );
		add_action( 'wp_ajax_sabdah_review', array( __CLASS__, 'answer' ) );
		add_action( 'admin_post_sabdah_review', array( __CLASS__, 'answer' ) );
	}

	/**
	 * Keep the install time (normally saved on activation).
	 */
	public static function remember_install() {
		if ( ! get_option( self::INSTALLED ) ) {
			update_option( self::INSTALLED, time(), false );
		}
	}

	/**
	 * Number of entries saved (not spam, not trash).
	 *
	 * @return int
	 */
	public static function entries() {
		global $wpdb;
		$cached = wp_cache_get( 'sabdah_review_entries', 'sabdah' );
		if ( false !== $cached ) {
			return (int) $cached;
		}
		$e = Sabdah_Install::table( 'entries' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table, no input.
		$n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$e} WHERE status = 'active'" );
		wp_cache_set( 'sabdah_review_entries', $n, 'sabdah', 300 );
		return $n;
	}

	/**
	 * Should the card show for this user now?
	 *
	 * @return bool
	 */
	public static function due() {
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			return false;
		}
		$state = get_user_meta( get_current_user_id(), self::META, true );
		if ( 'done' === $state ) {
			return false;
		}
		$installed = (int) get_option( self::INSTALLED );
		$next      = is_numeric( $state ) ? (int) $state : $installed + self::FIRST;
		$due       = $installed && time() >= $next && self::entries() >= self::MIN_ENTRIES;
		/**
		 * Show the review request (return false to never show it).
		 *
		 * @param bool $due Whether it is due.
		 */
		return (bool) apply_filters( 'sabdah_show_review_request', $due );
	}

	/**
	 * Answer link (works without JavaScript too).
	 *
	 * @param string $answer later|done.
	 * @return string
	 */
	private static function answer_url( $answer ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=sabdah_review&answer=' . $answer ), 'sabdah_review' );
	}

	/**
	 * The card (printed by the forms list).
	 */
	public static function card() {
		if ( ! self::due() ) {
			return;
		}
		$count = self::entries();
		?>
		<div class="sabdah-review" id="sabdah-review" role="region" aria-labelledby="sabdah-review-title" data-nonce="<?php echo esc_attr( wp_create_nonce( 'sabdah_review' ) ); ?>">
			<div class="sabdah-review__stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
			<div class="sabdah-review__text">
				<h2 id="sabdah-review-title"><?php esc_html_e( 'Enjoying Sabdah Contact Form?', 'sabdah-contact-form' ); ?></h2>
				<p>
					<?php
					/* translators: %s: number of entries. */
					echo esc_html( sprintf( _n( 'Your forms have collected %s entry so far.', 'Your forms have collected %s entries so far.', $count, 'sabdah-contact-form' ), number_format_i18n( $count ) ) ) . ' ';
					esc_html_e( 'A 5-star review on WordPress.org takes a minute and helps other site owners find Sabdah. Thank you!', 'sabdah-contact-form' );
					?>
				</p>
			</div>
			<p class="sabdah-review__actions">
				<a class="sabdah-btn" href="<?php echo esc_url( self::URL ); ?>" target="_blank" rel="noopener" data-sabdah-review="done"><?php esc_html_e( 'Rate Sabdah', 'sabdah-contact-form' ); ?></a>
				<a class="sabdah-btn sabdah-btn--ghost" href="<?php echo esc_url( self::answer_url( 'later' ) ); ?>" data-sabdah-review="later"><?php esc_html_e( 'Maybe later', 'sabdah-contact-form' ); ?></a>
				<a class="sabdah-link" href="<?php echo esc_url( self::answer_url( 'done' ) ); ?>" data-sabdah-review="done"><?php esc_html_e( 'I already did', 'sabdah-contact-form' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Save the answer (AJAX or link).
	 */
	public static function answer() {
		check_admin_referer( 'sabdah_review' );
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sabdah-contact-form' ), '', array( 'response' => 403 ) );
		}
		$answer = isset( $_REQUEST['answer'] ) ? sanitize_key( wp_unslash( $_REQUEST['answer'] ) ) : '';
		update_user_meta( get_current_user_id(), self::META, 'done' === $answer ? 'done' : (string) ( time() + self::WAIT ) );
		if ( wp_doing_ajax() ) {
			wp_send_json_success();
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=sabdah' ) );
		exit;
	}
}
