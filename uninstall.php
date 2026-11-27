<?php
/**
 * Uninstall: data is removed only when "Delete all plugin data when the plugin is
 * deleted" is turned on in Settings (off by default).
 *
 * @package BookwhipLite
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$bwlite_settings = (array) get_option( 'bwlite_settings', [] );
if ( empty( $bwlite_settings['delete_on_remove'] ) ) {
	return;
}

global $wpdb;
foreach ( [ 'service_categories', 'services', 'staff', 'staff_services', 'schedules', 'time_off', 'customers', 'bookings' ] as $bwlite_t ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . 'bwlite_' . $bwlite_t ) . '`' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- fixed table names.
}
delete_option( 'bwlite_settings' );
delete_option( 'bwlite_db_version' );
delete_option( 'bwlite_page_book' );
delete_transient( 'bwlite_activation_redirect' );
$bwlite_admin = get_role( 'administrator' );
if ( $bwlite_admin ) {
	$bwlite_admin->remove_cap( 'bwlite_manage' );
}
