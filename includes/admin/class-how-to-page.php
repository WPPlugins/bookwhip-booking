<?php
/**
 * How to use: put the booking form on the site with the block editor or a shortcode.
 *
 * @package BookwhipLite
 */

namespace BookwhipLite\Admin;

use BookwhipLite\Repo\Services;
use BookwhipLite\Repo\Staff;

defined( 'ABSPATH' ) || exit;

/**
 * How to use page.
 */
class How_To_Page {

	/**
	 * Render.
	 */
	public static function render() {
		if ( ! current_user_can( Admin::CAP ) ) {
			return;
		}
		$services = Services::all( 'active' );
		$staff    = Staff::all( 'active' );
		$copy     = __( 'Copy', 'bookwhip-booking' );
		$page_id  = (int) get_option( 'bwlite_page_book' );
		$post     = $page_id ? get_post( $page_id ) : null;
		$ok       = $post && 'publish' === $post->post_status;
		?>
		<div class="wrap bwlite-wrap bwlite-howto">
			<div class="bwlite-head"><div><h1 class="bwlite-title"><?php esc_html_e( 'How to use BookWhip Booking', 'bookwhip-booking' ); ?></h1><p class="bwlite-sub"><?php esc_html_e( 'Put the booking form on any page with the block editor or a shortcode.', 'bookwhip-booking' ); ?></p></div>
				<a class="bwlite-btn" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=page' ) ); ?>"><?php esc_html_e( 'Create a new page', 'bookwhip-booking' ); ?></a></div>

			<div class="bwlite-ways is-two">
				<section class="bwlite-way is-block">
					<div class="bwlite-way-art" aria-hidden="true">
						<div class="bwlite-mock"><i></i><i></i><i></i><div class="bwlite-mock-ins"><span>+</span><b><?php esc_html_e( 'BookWhip Booking · Booking Form', 'bookwhip-booking' ); ?></b></div><div class="bwlite-mock-form"><em></em><em></em><em></em></div></div>
					</div>
					<span class="bwlite-way-tag"><?php esc_html_e( 'Block editor', 'bookwhip-booking' ); ?></span>
					<h2><?php esc_html_e( 'Add the Booking Form block', 'bookwhip-booking' ); ?></h2>
					<ol class="bwlite-way-steps">
						<li><?php esc_html_e( 'Open or create a page and click the + button.', 'bookwhip-booking' ); ?></li>
						<li><?php echo wp_kses( __( 'Search for <b>BookWhip</b> and choose <b>Booking Form</b>.', 'bookwhip-booking' ), [ 'b' => [] ] ); ?></li>
						<li><?php esc_html_e( 'Optional: in the right sidebar pick a service or specialist to start with.', 'bookwhip-booking' ); ?></li>
						<li><?php esc_html_e( 'Publish the page.', 'bookwhip-booking' ); ?></li>
					</ol>
					<a class="bwlite-btn is-line" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=page' ) ); ?>"><?php esc_html_e( 'Open the block editor', 'bookwhip-booking' ); ?></a>
				</section>

				<section class="bwlite-way is-code">
					<div class="bwlite-way-art" aria-hidden="true">
						<div class="bwlite-mock is-code"><code>[bwlite_booking]</code><code class="is-dim">[bwlite_booking service="1"]</code></div>
					</div>
					<span class="bwlite-way-tag"><?php esc_html_e( 'Shortcode', 'bookwhip-booking' ); ?></span>
					<h2><?php esc_html_e( 'Paste a shortcode', 'bookwhip-booking' ); ?></h2>
					<ol class="bwlite-way-steps">
						<li><?php esc_html_e( 'Build the shortcode below, or copy the plain one.', 'bookwhip-booking' ); ?></li>
						<li><?php esc_html_e( 'Paste it into a Shortcode block, a classic editor page or any page builder.', 'bookwhip-booking' ); ?></li>
						<li><?php esc_html_e( 'Works with every theme.', 'bookwhip-booking' ); ?></li>
					</ol>
					<div class="bwlite-copyrow"><code>[bwlite_booking]</code><button type="button" class="bwlite-copy" data-copy="[bwlite_booking]"><?php echo esc_html( $copy ); ?></button></div>
				</section>
			</div>

			<div class="bwlite-howto-grid">
				<div class="bwlite-card">
					<h2><?php esc_html_e( 'Shortcode builder', 'bookwhip-booking' ); ?></h2>
					<p class="bwlite-help bwlite-help-top"><?php esc_html_e( 'Make a form that starts with one service or one specialist, for example a “Book a massage” form on your Massage page.', 'bookwhip-booking' ); ?></p>
					<div class="bwlite-builder" data-bwlite-builder>
						<label class="bwlite-field"><span><?php esc_html_e( 'Start with service', 'bookwhip-booking' ); ?></span><select data-k="service"><option value=""><?php esc_html_e( 'All services (customer chooses)', 'bookwhip-booking' ); ?></option><?php foreach ( $services as $s ) : ?><option value="<?php echo (int) $s->id; ?>"><?php echo esc_html( $s->name ); ?></option><?php endforeach; ?></select></label>
						<label class="bwlite-field"><span><?php esc_html_e( 'Specialist', 'bookwhip-booking' ); ?></span><select data-k="staff"><option value=""><?php esc_html_e( 'Any available', 'bookwhip-booking' ); ?></option><?php foreach ( $staff as $m ) : ?><option value="<?php echo (int) $m->id; ?>"><?php echo esc_html( $m->name ); ?></option><?php endforeach; ?></select></label>
					</div>
					<div class="bwlite-copyrow is-big"><code data-bwlite-out>[bwlite_booking]</code><button type="button" class="bwlite-copy" data-copy="[bwlite_booking]"><?php echo esc_html( $copy ); ?></button></div>
					<table class="bwlite-table bwlite-sc-table">
						<thead><tr><th><?php esc_html_e( 'Attribute', 'bookwhip-booking' ); ?></th><th><?php esc_html_e( 'What it does', 'bookwhip-booking' ); ?></th></tr></thead>
						<tbody>
							<tr><td><code>service="ID"</code></td><td><?php esc_html_e( 'Skips the service step and starts with this service.', 'bookwhip-booking' ); ?></td></tr>
							<tr><td><code>staff="ID"</code></td><td><?php esc_html_e( 'Books only this specialist and shows only their services.', 'bookwhip-booking' ); ?></td></tr>
						</tbody>
					</table>
				</div>

				<div class="bwlite-card">
					<h2><?php esc_html_e( 'Your booking page', 'bookwhip-booking' ); ?></h2>
					<p class="bwlite-help bwlite-help-top"><?php esc_html_e( 'Created for you on activation. You can rename it, restyle it or move the shortcode anywhere.', 'bookwhip-booking' ); ?></p>
					<ul class="bwlite-pagelist">
						<li>
							<span class="bwlite-pagelist-ic<?php echo $ok ? ' is-ok' : ''; ?>" aria-hidden="true"><?php echo $ok ? '&#10003;' : '!'; ?></span>
							<div><b><?php echo $ok ? esc_html( get_the_title( $post ) ) : esc_html__( 'Book an Appointment', 'bookwhip-booking' ); ?></b><small><?php echo $ok ? esc_html( wp_make_link_relative( get_permalink( $post ) ) ) : esc_html__( 'Missing or not published. Create a page with the shortcode [bwlite_booking].', 'bookwhip-booking' ); ?></small></div>
							<?php if ( $ok ) : ?><span class="bwlite-pagelist-act"><a href="<?php echo esc_url( get_permalink( $post ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'bookwhip-booking' ); ?></a><a href="<?php echo esc_url( get_edit_post_link( $post ) ); ?>"><?php esc_html_e( 'Edit', 'bookwhip-booking' ); ?></a></span><?php endif; ?>
						</li>
					</ul>
					<div class="bwlite-tips">
						<div><b><?php esc_html_e( 'Add it to your menu', 'bookwhip-booking' ); ?></b><span><?php echo wp_kses( __( '<i>Appearance → Menus</i> (or <i>Editor → Navigation</i> in block themes) → add <i>Book an Appointment</i>.', 'bookwhip-booking' ), [ 'i' => [] ] ); ?></span></div>
						<div><b><?php esc_html_e( 'Link any button', 'bookwhip-booking' ); ?></b><span><?php esc_html_e( 'Point “Book now” buttons to the booking page.', 'bookwhip-booking' ); ?></span></div>
						<div><b><?php esc_html_e( 'Fits your theme', 'bookwhip-booking' ); ?></b><span><?php esc_html_e( 'The form uses your theme’s fonts, so it fits any design.', 'bookwhip-booking' ); ?></span></div>
					</div>
				</div>
			</div>

			<div class="bwlite-card bwlite-flow">
				<h2><?php esc_html_e( 'What happens after a customer books', 'bookwhip-booking' ); ?></h2>
				<ol>
					<li><b><?php esc_html_e( 'Booking form', 'bookwhip-booking' ); ?></b><span><?php esc_html_e( 'Service, specialist, time and details. No account needed.', 'bookwhip-booking' ); ?></span></li>
					<li><b><?php esc_html_e( 'Emails', 'bookwhip-booking' ); ?></b><span><?php esc_html_e( 'The customer gets a confirmation (with a calendar file); you get a “new booking” email.', 'bookwhip-booking' ); ?></span></li>
					<li><b><?php esc_html_e( 'On approval services', 'bookwhip-booking' ); ?></b><span><?php esc_html_e( 'The booking waits as Pending until you confirm it under Bookings.', 'bookwhip-booking' ); ?></span></li>
					<li><b><?php esc_html_e( 'After the visit', 'bookwhip-booking' ); ?></b><span><?php esc_html_e( 'Mark it Completed or No-show to keep your list tidy.', 'bookwhip-booking' ); ?></span></li>
				</ol>
			</div>
		</div>
		<?php
	}
}
