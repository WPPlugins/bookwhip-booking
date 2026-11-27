<?php
/**
 * Settings screen.
 *
 * @package BookwhipLite
 */

namespace BookwhipLite\Admin;

use BookwhipLite\Util;

defined( 'ABSPATH' ) || exit;

/**
 * Settings page.
 */
class Settings_Page {

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'admin_post_bwlite_save_settings', [ $this, 'save' ] );
	}

	/**
	 * Currencies offered (ISO 4217 code => name).
	 *
	 * @return string[]
	 */
	public static function currencies() {
		return [
			'USD' => __( 'US dollar', 'bookwhip-booking' ),
			'EUR' => __( 'Euro', 'bookwhip-booking' ),
			'GBP' => __( 'Pound sterling', 'bookwhip-booking' ),
			'CAD' => __( 'Canadian dollar', 'bookwhip-booking' ),
			'AUD' => __( 'Australian dollar', 'bookwhip-booking' ),
			'NZD' => __( 'New Zealand dollar', 'bookwhip-booking' ),
			'CHF' => __( 'Swiss franc', 'bookwhip-booking' ),
			'SEK' => __( 'Swedish krona', 'bookwhip-booking' ),
			'NOK' => __( 'Norwegian krone', 'bookwhip-booking' ),
			'DKK' => __( 'Danish krone', 'bookwhip-booking' ),
			'PLN' => __( 'Polish złoty', 'bookwhip-booking' ),
			'INR' => __( 'Indian rupee', 'bookwhip-booking' ),
			'BDT' => __( 'Bangladeshi taka', 'bookwhip-booking' ),
			'PKR' => __( 'Pakistani rupee', 'bookwhip-booking' ),
			'AED' => __( 'UAE dirham', 'bookwhip-booking' ),
			'SAR' => __( 'Saudi riyal', 'bookwhip-booking' ),
			'ZAR' => __( 'South African rand', 'bookwhip-booking' ),
			'NGN' => __( 'Nigerian naira', 'bookwhip-booking' ),
			'BRL' => __( 'Brazilian real', 'bookwhip-booking' ),
			'MXN' => __( 'Mexican peso', 'bookwhip-booking' ),
			'JPY' => __( 'Japanese yen', 'bookwhip-booking' ),
			'SGD' => __( 'Singapore dollar', 'bookwhip-booking' ),
			'MYR' => __( 'Malaysian ringgit', 'bookwhip-booking' ),
			'PHP' => __( 'Philippine peso', 'bookwhip-booking' ),
			'TRY' => __( 'Turkish lira', 'bookwhip-booking' ),
		];
	}

	/**
	 * Save.
	 */
	public function save() {
		Admin::guard();
		check_admin_referer( 'bwlite_save_settings' );
		$s    = Util::settings();
		$cur  = isset( $_POST['currency'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['currency'] ) ) ) : '';
		$step = isset( $_POST['time_step'] ) ? absint( $_POST['time_step'] ) : 15;
		$mail = isset( $_POST['admin_email'] ) ? sanitize_email( wp_unslash( $_POST['admin_email'] ) ) : '';

		$s['business_name']    = isset( $_POST['business_name'] ) ? sanitize_text_field( wp_unslash( $_POST['business_name'] ) ) : $s['business_name'];
		$s['admin_email']      = is_email( $mail ) ? $mail : $s['admin_email'];
		$s['currency']         = isset( self::currencies()[ $cur ] ) ? $cur : $s['currency'];
		$s['currency_symbol']  = isset( $_POST['currency_symbol'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['currency_symbol'] ) ), 0, 8 ) : '';
		$s['time_step']        = in_array( $step, [ 5, 10, 15, 20, 30, 60 ], true ) ? $step : 15;
		$s['min_notice']       = isset( $_POST['min_notice'] ) ? min( 43200, absint( $_POST['min_notice'] ) ) : 60;
		$s['max_advance_days'] = isset( $_POST['max_advance_days'] ) ? max( 1, min( 365, absint( $_POST['max_advance_days'] ) ) ) : 60;
		$s['delete_on_remove'] = empty( $_POST['delete_on_remove'] ) ? 0 : 1;
		update_option( 'bwlite_settings', $s );
		$msg = is_email( $mail ) ? 'saved' : 'bad_email';
		wp_safe_redirect( admin_url( 'admin.php?page=bwlite-settings&msg=' . $msg ) );
		exit;
	}

	/**
	 * One settings row: label + help on the left, control on the right.
	 *
	 * @param string   $label Label.
	 * @param string   $help  Help text.
	 * @param callable $ctrl  Prints the control.
	 */
	private static function row( $label, $help, $ctrl ) {
		echo '<div class="bwlite-set-row"><div class="bwlite-set-l"><b>' . esc_html( $label ) . '</b>' . ( $help ? '<small>' . esc_html( $help ) . '</small>' : '' ) . '</div><div class="bwlite-set-c">';
		$ctrl();
		echo '</div></div>';
	}

	/**
	 * Number field with a unit.
	 *
	 * @param string $name Field.
	 * @param int    $val  Value.
	 * @param int    $min  Min.
	 * @param int    $max  Max.
	 * @param string $unit Unit.
	 */
	private static function num( $name, $val, $min, $max, $unit ) {
		echo '<div class="bwlite-unit"><input type="number" name="' . esc_attr( $name ) . '" min="' . (int) $min . '" max="' . (int) $max . '" value="' . esc_attr( $val ) . '"><span>' . esc_html( $unit ) . '</span></div>';
	}

	/**
	 * Render.
	 */
	public static function render() {
		if ( ! current_user_can( Admin::CAP ) ) {
			return;
		}
		$s = Util::settings();
		?>
		<div class="wrap bwlite-wrap bwlite-settings-wrap">
			<div class="bwlite-head"><div><h1 class="bwlite-title"><?php esc_html_e( 'Settings', 'bookwhip-booking' ); ?></h1><p class="bwlite-sub"><?php esc_html_e( 'Your business, booking rules and data.', 'bookwhip-booking' ); ?></p></div></div>
			<?php
			Admin::notice(
				[
					'saved'     => __( 'Settings saved.', 'bookwhip-booking' ),
					'bad_email' => __( 'Settings saved, but the notification email was not valid and was not changed.', 'bookwhip-booking' ),
				]
			);
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bwlite-settings">
				<?php wp_nonce_field( 'bwlite_save_settings' ); ?><input type="hidden" name="action" value="bwlite_save_settings">
				<section class="bwlite-card bwlite-set-sec">
					<header><h2><?php esc_html_e( 'Business', 'bookwhip-booking' ); ?></h2><p><?php esc_html_e( 'Shown in emails to customers.', 'bookwhip-booking' ); ?></p></header>
					<?php
					self::row(
						__( 'Business name', 'bookwhip-booking' ),
						'',
						function () use ( $s ) {
							echo '<div class="bwlite-field"><input type="text" name="business_name" maxlength="190" value="' . esc_attr( $s['business_name'] ) . '"></div>';
						}
					);
					self::row(
						__( 'Notification email', 'bookwhip-booking' ),
						__( 'New bookings are sent here. Customers can reply to it.', 'bookwhip-booking' ),
						function () use ( $s ) {
							echo '<div class="bwlite-field"><input type="email" name="admin_email" value="' . esc_attr( $s['admin_email'] ) . '"></div>';
						}
					);
					self::row(
						__( 'Currency', 'bookwhip-booking' ),
						__( 'Used to show service prices. The symbol is optional; without it the code is shown.', 'bookwhip-booking' ),
						function () use ( $s ) {
							echo '<div class="bwlite-set-pair"><label class="bwlite-field"><span>' . esc_html__( 'Code', 'bookwhip-booking' ) . '</span><select name="currency">';
							foreach ( self::currencies() as $code => $name ) {
								echo '<option value="' . esc_attr( $code ) . '"' . selected( $s['currency'], $code, false ) . '>' . esc_html( $code . ' — ' . $name ) . '</option>';
							}
							echo '</select></label><label class="bwlite-field"><span>' . esc_html__( 'Symbol', 'bookwhip-booking' ) . '</span><input type="text" name="currency_symbol" maxlength="8" value="' . esc_attr( $s['currency_symbol'] ) . '" placeholder="$"></label></div>';
						}
					);
					?>
				</section>
				<section class="bwlite-card bwlite-set-sec">
					<header><h2><?php esc_html_e( 'Booking rules', 'bookwhip-booking' ); ?></h2><p><?php esc_html_e( 'When customers can book and which start times they see.', 'bookwhip-booking' ); ?></p></header>
					<?php
					self::row(
						__( 'Time step', 'bookwhip-booking' ),
						__( 'How often a start time is offered (9:00, 9:15, 9:30 …).', 'bookwhip-booking' ),
						function () use ( $s ) {
							echo '<select name="time_step">';
							foreach ( [ 5, 10, 15, 20, 30, 60 ] as $m ) {
								/* translators: %d: minutes */
								echo '<option value="' . (int) $m . '"' . selected( (int) $s['time_step'], $m, false ) . '>' . esc_html( sprintf( __( 'Every %d minutes', 'bookwhip-booking' ), $m ) ) . '</option>';
							}
							echo '</select>';
						}
					);
					self::row(
						__( 'Minimum notice', 'bookwhip-booking' ),
						__( 'How soon before the start a customer can still book.', 'bookwhip-booking' ),
						function () use ( $s ) {
							self::num( 'min_notice', (int) $s['min_notice'], 0, 43200, __( 'minutes', 'bookwhip-booking' ) );
						}
					);
					self::row(
						__( 'Booking window', 'bookwhip-booking' ),
						__( 'How far ahead customers can book.', 'bookwhip-booking' ),
						function () use ( $s ) {
							self::num( 'max_advance_days', (int) $s['max_advance_days'], 1, 365, __( 'days ahead', 'bookwhip-booking' ) );
						}
					);
					?>
				</section>
				<section class="bwlite-card bwlite-set-sec">
					<header><h2><?php esc_html_e( 'Data', 'bookwhip-booking' ); ?></h2><p><?php esc_html_e( 'Personal data export and erase work from Tools → Export / Erase Personal Data.', 'bookwhip-booking' ); ?></p></header>
					<?php
					self::row(
						__( 'Uninstall', 'bookwhip-booking' ),
						__( 'Off by default, so your services, staff and bookings are kept if you reinstall.', 'bookwhip-booking' ),
						function () use ( $s ) {
							echo '<label class="bwlite-switch"><input type="checkbox" name="delete_on_remove" value="1"' . checked( 1, (int) $s['delete_on_remove'], false ) . '><span></span><b>' . esc_html__( 'Delete all plugin data when the plugin is deleted', 'bookwhip-booking' ) . '</b></label>';
						}
					);
					?>
				</section>
				<div class="bwlite-savebar"><span><?php esc_html_e( 'Changes apply right away to new bookings.', 'bookwhip-booking' ); ?></span><button type="submit" class="bwlite-btn"><?php esc_html_e( 'Save settings', 'bookwhip-booking' ); ?></button></div>
			</form>
		</div>
		<?php
	}
}
