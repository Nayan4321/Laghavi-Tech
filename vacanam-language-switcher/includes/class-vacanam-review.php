<?php
/**
 * Review request: a small card asking for a review on WordPress.org, shown 7 days after install.
 * "Maybe later" brings it back 7 days later; "Rate Vacanam" or "I already did" hide it for good.
 *
 * @package Vacanam
 */

defined( 'ABSPATH' ) || exit;

/**
 * Review request.
 */
class Vacanam_Review {

	const INSTALLED = 'vacanam_installed';
	const META      = 'vacanam_review';
	const WAIT      = 7 * DAY_IN_SECONDS;
	const URL       = 'https://wordpress.org/support/plugin/vacanam-language-switcher/reviews/#new-post';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		if ( ! get_option( self::INSTALLED ) ) {
			update_option( self::INSTALLED, time(), false );
		}
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_footer', array( __CLASS__, 'render' ) );
		add_action( 'wp_ajax_vacanam_review', array( __CLASS__, 'answer' ) );
	}

	/**
	 * Screens where the card may appear: Dashboard, Plugins and Vacanam's own screens (not the setup).
	 *
	 * @return bool
	 */
	private static function right_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return false;
		}
		if ( false !== strpos( (string) $screen->id, 'vacanam-setup' ) ) {
			return false;
		}
		return in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || false !== strpos( (string) $screen->id, Vacanam_Admin::SLUG );
	}

	/**
	 * Should the card show for this user now?
	 *
	 * @return bool
	 */
	public static function due() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		$state = get_user_meta( get_current_user_id(), self::META, true );
		if ( 'done' === $state ) {
			return false;
		}
		$installed = (int) get_option( self::INSTALLED );
		$next      = is_numeric( $state ) ? (int) $state : $installed + self::WAIT;
		/**
		 * Show the review request (return false to never show it).
		 *
		 * @param bool $show Whether it is due.
		 */
		return (bool) apply_filters( 'vacanam_show_review_request', $installed && time() >= $next );
	}

	/**
	 * Number of languages set up, for the message.
	 *
	 * @return int
	 */
	private static function languages() {
		return class_exists( 'Vacanam_Languages' ) && method_exists( 'Vacanam_Languages', 'all' ) ? count( (array) Vacanam_Languages::all() ) : 0;
	}

	/**
	 * Style and script, only when the card shows.
	 */
	public static function assets() {
		if ( ! self::right_screen() || ! self::due() ) {
			return;
		}
		wp_enqueue_style( 'vacanam-review', VACANAM_URL . 'assets/css/review.css', array(), vacanam_asset_version( 'assets/css/review.css' ) );
		wp_enqueue_script( 'vacanam-review', VACANAM_URL . 'assets/js/review.js', array(), vacanam_asset_version( 'assets/js/review.js' ), true );
	}

	/**
	 * The card.
	 */
	public static function render() {
		if ( ! wp_script_is( 'vacanam-review', 'enqueued' ) ) {
			return;
		}
		$count = self::languages();
		?>
		<div class="vacanam-review" id="vacanam-review" role="dialog" aria-labelledby="vacanam-review-title" data-nonce="<?php echo esc_attr( wp_create_nonce( 'vacanam_review' ) ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
			<button type="button" class="vacanam-review__close" data-answer="later" aria-label="<?php esc_attr_e( 'Close', 'vacanam-language-switcher' ); ?>">&times;</button>
			<div class="vacanam-review__stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
			<h2 id="vacanam-review-title"><?php esc_html_e( 'Enjoying Vacanam Language Switcher?', 'vacanam-language-switcher' ); ?></h2>
			<p>
				<?php
				if ( $count > 1 ) {
					/* translators: %s: number of languages. */
					echo esc_html( sprintf( __( 'Your site now speaks %s languages.', 'vacanam-language-switcher' ), number_format_i18n( $count ) ) ) . ' ';
				}
				esc_html_e( 'A 5-star review on WordPress.org takes a minute and helps other businesses reach customers in their own language. Thank you!', 'vacanam-language-switcher' );
				?>
			</p>
			<p class="vacanam-review__actions">
				<a class="button button-primary" href="<?php echo esc_url( self::URL ); ?>" target="_blank" rel="noopener" data-answer="done"><?php esc_html_e( 'Rate Vacanam on WordPress.org', 'vacanam-language-switcher' ); ?></a>
				<button type="button" class="button" data-answer="later"><?php esc_html_e( 'Maybe later', 'vacanam-language-switcher' ); ?></button>
				<button type="button" class="button-link" data-answer="done"><?php esc_html_e( 'I already did', 'vacanam-language-switcher' ); ?></button>
			</p>
		</div>
		<?php
	}

	/**
	 * Save the answer.
	 */
	public static function answer() {
		check_ajax_referer( 'vacanam_review' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$answer = isset( $_POST['answer'] ) ? sanitize_key( wp_unslash( $_POST['answer'] ) ) : '';
		update_user_meta( get_current_user_id(), self::META, 'done' === $answer ? 'done' : (string) ( time() + self::WAIT ) );
		wp_send_json_success();
	}
}
