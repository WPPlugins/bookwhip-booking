<?php
/**
 * Welcome screen (first menu item), opened once right after activation.
 *
 * @package BookwhipLite
 */

namespace BookwhipLite\Admin;

use BookwhipLite\Repo\Bookings;
use BookwhipLite\Repo\Services;
use BookwhipLite\Repo\Staff;
use BookwhipLite\Util;

defined( 'ABSPATH' ) || exit;

/**
 * Welcome page.
 */
class Welcome_Page {

	const FLAG = 'bwlite_activation_redirect';

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'admin_init', [ $this, 'maybe_redirect' ] );
	}

	/**
	 * Redirect once after a single activation (not bulk, not network, not AJAX).
	 */
	public function maybe_redirect() {
		if ( ! get_transient( self::FLAG ) ) {
			return;
		}
		delete_transient( self::FLAG );
		if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( Admin::CAP ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=bwlite' ) );
		exit;
	}

	/**
	 * Render.
	 */
	public static function render() {
		if ( ! current_user_can( Admin::CAP ) ) {
			return;
		}
		$has_services = (bool) Services::all();
		$has_staff    = (bool) Staff::all();
		$a            = function ( $page ) {
			return admin_url( 'admin.php?page=' . $page );
		};
		$steps        = [
			[ __( 'Add your services', 'bookwhip-booking' ), __( 'Name, duration, price, and whether bookings are confirmed instantly or on approval.', 'bookwhip-booking' ), $a( 'bwlite-services' ), $has_services ],
			[ __( 'Add staff and working hours', 'bookwhip-booking' ), __( 'Who does the work, on which days, with breaks and days off.', 'bookwhip-booking' ), $a( 'bwlite-staff' ), $has_staff ],
			[ __( 'Put the booking form on your site', 'bookwhip-booking' ), __( 'A “Book an Appointment” page was created for you. You can also use the block or the shortcode anywhere.', 'bookwhip-booking' ), $a( 'bwlite-how-to' ), false ],
		];
		?>
		<div class="wrap bwlite-wrap bwlite-welcome">
			<div class="bwlite-hero">
				<div class="bwlite-hero-in">
					<span class="bwlite-hero-mark"><?php echo Admin::mark( 60 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG built in Admin::mark(). ?></span>
					<p class="bwlite-hero-eb"><?php esc_html_e( 'Free appointment booking', 'bookwhip-booking' ); ?></p>
					<h1><?php esc_html_e( 'Welcome to BookWhip Booking', 'bookwhip-booking' ); ?></h1>
					<p><?php esc_html_e( 'Let customers book appointments on your website: services, staff with working hours, days off, email confirmations and a bookings calendar.', 'bookwhip-booking' ); ?></p>
					<div class="bwlite-hero-cta">
						<a class="bwlite-btn is-light" href="<?php echo esc_url( $has_services ? $a( 'bwlite-staff' ) : add_query_arg( 'action', 'new', $a( 'bwlite-services' ) ) ); ?>"><?php echo $has_services ? esc_html__( 'Set up staff & hours', 'bookwhip-booking' ) : esc_html__( 'Add your first service', 'bookwhip-booking' ); ?></a>
						<a class="bwlite-btn is-ghost" href="<?php echo esc_url( $a( 'bwlite-how-to' ) ); ?>"><?php esc_html_e( 'Add the form to your site', 'bookwhip-booking' ); ?></a>
					</div>
				</div>
			</div>

			<?php self::upcoming(); ?>

			<div class="bwlite-card bwlite-steps">
				<h2><?php esc_html_e( 'Get started in three steps', 'bookwhip-booking' ); ?></h2>
				<ol>
				<?php foreach ( $steps as $i => $st ) : ?>
					<li class="<?php echo $st[3] ? 'is-done' : ''; ?>">
						<span class="bwlite-step-n"><?php echo $st[3] ? '&#10003;' : (int) ( $i + 1 ); ?></span>
						<div><b><?php echo esc_html( $st[0] ); ?></b><p><?php echo esc_html( $st[1] ); ?></p></div>
						<a class="bwlite-arrow" href="<?php echo esc_url( $st[2] ); ?>"><?php echo $st[3] ? esc_html__( 'Edit', 'bookwhip-booking' ) : esc_html__( 'Start', 'bookwhip-booking' ); ?> &rarr;</a>
					</li>
				<?php endforeach; ?>
				</ol>
			</div>

			<div class="bwlite-help-row">
				<a class="bwlite-card bwlite-help-card" href="<?php echo esc_url( $a( 'bwlite-how-to' ) ); ?>"><b><?php esc_html_e( 'How to use', 'bookwhip-booking' ); ?></b><span><?php esc_html_e( 'Put the booking form on any page with the block or a shortcode.', 'bookwhip-booking' ); ?></span></a>
				<a class="bwlite-card bwlite-help-card" href="<?php echo esc_url( $a( 'bwlite-settings' ) ); ?>"><b><?php esc_html_e( 'Settings', 'bookwhip-booking' ); ?></b><span><?php esc_html_e( 'Business name, notification email, currency and booking rules.', 'bookwhip-booking' ); ?></span></a>
			</div>

			<div class="bwlite-card bwlite-pro">
				<div>
					<h2><?php esc_html_e( 'Need more? BookWhip Pro', 'bookwhip-booking' ); ?></h2>
					<p><?php esc_html_e( 'Online payments and deposits, gift cards, memberships, events with QR tickets, SMS reminders, a drag-and-drop team calendar, a staff app and more.', 'bookwhip-booking' ); ?></p>
					<p class="bwlite-pro-note"><?php esc_html_e( 'Moving is one click: Pro copies your services, staff hours, days off, customers and bookings from this plugin, and your booking page keeps working.', 'bookwhip-booking' ); ?></p>
				</div>
				<a class="bwlite-btn" href="<?php echo esc_url( Admin::PRO ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Compare Free and Pro', 'bookwhip-booking' ); ?></a>
			</div>
		</div>
		<?php
	}

	/**
	 * Next upcoming bookings.
	 */
	private static function upcoming() {
		$res = Bookings::query(
			[
				'when' => 'upcoming',
				'per'  => 8,
			]
		);
		if ( ! $res['total'] ) {
			return;
		}
		$tz     = wp_timezone();
		$labels = Util::statuses();
		?>
		<div class="bwlite-card bwlite-upcoming">
			<h2><?php esc_html_e( 'Upcoming bookings', 'bookwhip-booking' ); ?> <a class="bwlite-arrow" href="<?php echo esc_url( Bookings_Page::url() ); ?>"><?php esc_html_e( 'All bookings', 'bookwhip-booking' ); ?> &rarr;</a></h2>
			<ul class="bwlite-agenda">
			<?php foreach ( $res['rows'] as $r ) : ?>
				<?php $ts = strtotime( $r->starts_at . ' UTC' ); ?>
				<li class="is-<?php echo esc_attr( $r->status ); ?>" style="border-left-color:<?php echo esc_attr( $r->color ? $r->color : '#4f46e5' ); ?>">
					<time><?php echo esc_html( wp_date( get_option( 'time_format' ), $ts, $tz ) ); ?><small><?php echo esc_html( wp_date( 'D, M j', $ts, $tz ) ); ?></small></time>
					<div><b><a href="<?php echo esc_url( Bookings_Page::url( [ 'view' => 'detail', 'id' => $r->id ] ) ); ?>"><?php echo esc_html( (string) $r->service ); ?></a></b><span><?php echo esc_html( trim( (string) $r->customer ) . ( $r->staff ? ' · ' . $r->staff : '' ) ); ?></span></div>
					<span class="bwlite-bs is-<?php echo esc_attr( $r->status ); ?>"><?php echo esc_html( $labels[ $r->status ] ?? $r->status ); ?></span>
				</li>
			<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}
}
