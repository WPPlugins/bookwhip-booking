<?php
/**
 * Plugin Name:       BookWhip Booking
 * Plugin URI:        https://fekbd.com/plugins/bookwhip-booking/
 * Description:       Appointment booking calendar for service businesses: services, staff with working hours, days off, a step-by-step booking form, email confirmations and a bookings calendar.
 * Version:           1.0.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            FEKBD
 * Author URI:        https://fekbd.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bookwhip-booking
 * Domain Path:       /languages
 *
 * @package BookwhipLite
 */

defined( 'ABSPATH' ) || exit;

define( 'BWLITE_VERSION', '1.0.1' );
define( 'BWLITE_DB_VERSION', '1' );
define( 'BWLITE_FILE', __FILE__ );
define( 'BWLITE_DIR', plugin_dir_path( __FILE__ ) );
define( 'BWLITE_URL', plugin_dir_url( __FILE__ ) );

/*
 * Autoloader: BookwhipLite\Admin\Services_Page -> includes/admin/class-services-page.php
 */
spl_autoload_register(
	function ( $class ) {
		$prefix = 'BookwhipLite\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}
		$parts = explode( '\\', substr( $class, strlen( $prefix ) ) );
		$name  = 'class-' . str_replace( '_', '-', strtolower( array_pop( $parts ) ) ) . '.php';
		$dir   = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$file  = BWLITE_DIR . 'includes/' . $dir . $name;
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook( __FILE__, [ 'BookwhipLite\\Installer', 'on_activate' ] );

add_action( 'plugins_loaded', [ 'BookwhipLite\\Plugin', 'instance' ] );
