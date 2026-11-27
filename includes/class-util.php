<?php
/**
 * Small helpers.
 *
 * @package BookwhipLite
 */

namespace BookwhipLite;

defined( 'ABSPATH' ) || exit;

/**
 * Utilities.
 */
class Util {

	/**
	 * Current UTC time in MySQL format.
	 *
	 * @return string
	 */
	public static function now() {
		return gmdate( 'Y-m-d H:i:s' );
	}

	/**
	 * Amount from user input: "1,234.50" -> "1234.50" (never negative).
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function amount( $v ) {
		$v = preg_replace( '/[^0-9.]/', '', str_replace( ',', '', (string) $v ) );
		return number_format( max( 0, (float) $v ), 2, '.', '' );
	}

	/**
	 * Price for display: symbol (or code) + amount.
	 *
	 * @param float|string $v Amount.
	 * @return string
	 */
	public static function price( $v ) {
		$s   = self::settings();
		$num = number_format_i18n( (float) $v, 2 );
		return '' !== $s['currency_symbol'] ? $s['currency_symbol'] . $num : $s['currency'] . ' ' . $num;
	}

	/**
	 * Full table name.
	 *
	 * @param string $t Short name.
	 * @return string
	 */
	public static function table( $t ) {
		global $wpdb;
		return $wpdb->prefix . 'bwlite_' . $t;
	}

	/**
	 * Settings with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		return wp_parse_args( (array) get_option( 'bwlite_settings', [] ), Installer::default_settings() );
	}

	/**
	 * Status labels.
	 *
	 * @return array
	 */
	public static function statuses() {
		return [
			'pending'   => __( 'Pending', 'bookwhip-booking' ),
			'confirmed' => __( 'Confirmed', 'bookwhip-booking' ),
			'completed' => __( 'Completed', 'bookwhip-booking' ),
			'cancelled' => __( 'Cancelled', 'bookwhip-booking' ),
			'no_show'   => __( 'No-show', 'bookwhip-booking' ),
		];
	}
}
