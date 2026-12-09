<?php
/**
 * Review request for Parichaya: a small card asking for a review on WordPress.org, shown 3 days after install.
 * "Maybe later" (or closing it) brings it back 7 days later; "Rate Parichaya" or "I already did" hide it for good.
 *
 * @package Parichaya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Review request.
 */
class Parichaya_Review {

	const INSTALLED = 'parichaya_installed';
	const META      = 'parichaya_review';
	const FIRST     = 3 * DAY_IN_SECONDS;
	const WAIT      = 7 * DAY_IN_SECONDS;
	const URL       = 'https://wordpress.org/support/plugin/parichaya/reviews/#new-post';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		if ( ! get_option( self::INSTALLED ) ) {
			update_option( self::INSTALLED, time(), false );
		}
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_footer', array( __CLASS__, 'render' ) );
		add_action( 'wp_ajax_parichaya_review', array( __CLASS__, 'answer' ) );
	}

	/**
	 * Screens where the card may appear: Dashboard, Plugins and the Parichaya visitors screen.
	 *
	 * @return bool
	 */
	private static function right_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return false;
		}
		return in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || 'toplevel_page_' . Parichaya_Admin::SLUG === $screen->id;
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
		$next      = is_numeric( $state ) ? (int) $state : $installed + self::FIRST;
		/**
		 * Show the review request (return false to never show it).
		 *
		 * @param bool $show Whether it is due.
		 */
		return (bool) apply_filters( 'parichaya_show_review_request', $installed && time() >= $next );
	}

	/**
	 * Number of visitors who shared their details, for the message.
	 *
	 * @return int
	 */
	private static function designs() {
		$stats = Parichaya_Store::stats( 3650 );
		return (int) $stats['total'];
	}

	/**
	 * Style and script, only when the card shows.
	 */
	public static function assets() {
		if ( ! self::right_screen() || ! self::due() ) {
			return;
		}
		wp_enqueue_style( 'parichaya-review', PARICHAYA_URL . 'assets/css/review.css', array(), parichaya_asset_version( 'assets/css/review.css' ) );
		wp_enqueue_script( 'parichaya-review', PARICHAYA_URL . 'assets/js/review.js', array(), parichaya_asset_version( 'assets/js/review.js' ), true );
	}

	/**
	 * The card.
	 */
	public static function render() {
		if ( ! wp_script_is( 'parichaya-review', 'enqueued' ) ) {
			return;
		}
		$count = self::designs();
		?>
		<div class="parichaya-review" id="parichaya-review" role="dialog" aria-labelledby="parichaya-review-title" data-nonce="<?php echo esc_attr( wp_create_nonce( 'parichaya_review' ) ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
			<button type="button" class="parichaya-review__close" data-answer="later" aria-label="<?php esc_attr_e( 'Close', 'parichaya' ); ?>">&times;</button>
			<div class="parichaya-review__stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
			<h2 id="parichaya-review-title"><?php esc_html_e( 'Enjoying Parichaya?', 'parichaya' ); ?></h2>
			<p>
				<?php
				if ( $count > 0 ) {
					/* translators: %s: number of visitors. */
					echo esc_html( sprintf( _n( '%s visitor has introduced themselves through Parichaya so far.', '%s visitors have introduced themselves through Parichaya so far.', $count, 'parichaya' ), number_format_i18n( $count ) ) ) . ' ';
				}
				esc_html_e( 'A 5-star review on WordPress.org takes a minute and helps other site owners find it. Thank you!', 'parichaya' );
				?>
			</p>
			<p class="parichaya-review__actions">
				<a class="button button-primary" href="<?php echo esc_url( self::URL ); ?>" target="_blank" rel="noopener" data-answer="done"><?php esc_html_e( 'Rate Parichaya on WordPress.org', 'parichaya' ); ?></a>
				<button type="button" class="button" data-answer="later"><?php esc_html_e( 'Maybe later', 'parichaya' ); ?></button>
				<button type="button" class="button-link" data-answer="done"><?php esc_html_e( 'I already did', 'parichaya' ); ?></button>
			</p>
		</div>
		<?php
	}

	/**
	 * Save the answer.
	 */
	public static function answer() {
		check_ajax_referer( 'parichaya_review' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$answer = isset( $_POST['answer'] ) ? sanitize_key( wp_unslash( $_POST['answer'] ) ) : '';
		update_user_meta( get_current_user_id(), self::META, 'done' === $answer ? 'done' : (string) ( time() + self::WAIT ) );
		wp_send_json_success();
	}
}
