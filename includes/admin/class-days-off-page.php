<?php
/**
 * Days off: holidays for the whole business + everyone's time off in one place.
 *
 * @package BookwhipLite
 */

namespace BookwhipLite\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Days off page.
 */
class Days_Off_Page {

	/**
	 * URL.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'admin.php?page=bwlite-days-off' );
	}

	/**
	 * Render.
	 */
	public static function render() {
		if ( ! current_user_can( Admin::CAP ) ) {
			return;
		}
		echo '<div class="wrap bwlite-wrap">';
		Staff_Page::notices();
		echo '<div class="bwlite-head"><div><h1 class="bwlite-title">' . esc_html__( 'Days off', 'bookwhip-booking' ) . '</h1><p class="bwlite-sub">' . esc_html__( 'Holidays for the whole business and time off for each person. No bookings can be made in these times. Leave the hours empty for whole days.', 'bookwhip-booking' ) . '</p></div></div>';
		echo '<div class="bwlite-card">';
		Staff_Page::off_block( null );
		echo '</div></div>';
	}
}
