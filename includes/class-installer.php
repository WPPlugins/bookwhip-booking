<?php
/**
 * Install, upgrade (dbDelta) and capability.
 *
 * @package BookwhipLite
 */

namespace BookwhipLite;

defined( 'ABSPATH' ) || exit;

/**
 * Installer.
 */
class Installer {

	const OPTION = 'bwlite_db_version';

	/**
	 * Activation hook: install, create the booking page, open the welcome screen once.
	 */
	public static function on_activate() {
		self::activate();
		self::page();
		set_transient( 'bwlite_activation_redirect', 1, 60 );
	}

	/**
	 * Create the "Book an Appointment" page once and remember its id.
	 */
	public static function page() {
		$id = (int) get_option( 'bwlite_page_book' );
		if ( $id && get_post( $id ) && 'trash' !== get_post_status( $id ) ) {
			return;
		}
		$id = (int) wp_insert_post(
			[
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Book an Appointment', 'bookwhip-booking' ),
				'post_content' => '<!-- wp:shortcode -->[bwlite_booking]<!-- /wp:shortcode -->',
			]
		);
		if ( $id ) {
			update_option( 'bwlite_page_book', $id, false );
		}
	}

	/**
	 * Install / upgrade.
	 */
	public static function activate() {
		self::create_tables();
		self::add_caps();
		update_option( self::OPTION, BWLITE_DB_VERSION );
		if ( false === get_option( 'bwlite_settings' ) ) {
			add_option( 'bwlite_settings', self::default_settings() );
		}
	}

	/**
	 * Run the installer when the stored schema version is older than the code.
	 */
	public static function maybe_upgrade() {
		if ( (string) get_option( self::OPTION ) !== (string) BWLITE_DB_VERSION ) {
			self::activate();
		}
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function default_settings() {
		return [
			'business_name'    => get_bloginfo( 'name' ),
			'admin_email'      => get_option( 'admin_email' ),
			'currency'         => 'USD',
			'currency_symbol'  => '$',
			'time_step'        => 15,
			'min_notice'       => 60,
			'max_advance_days' => 60,
			'delete_on_remove' => 0,
		];
	}

	/**
	 * Capability bwlite_manage for administrators.
	 */
	public static function add_caps() {
		$role = get_role( 'administrator' );
		if ( $role && ! $role->has_cap( 'bwlite_manage' ) ) {
			$role->add_cap( 'bwlite_manage' );
		}
	}

	/**
	 * Table names (without prefix).
	 *
	 * @return string[]
	 */
	public static function tables() {
		return [ 'service_categories', 'services', 'staff', 'staff_services', 'schedules', 'time_off', 'customers', 'bookings' ];
	}

	/**
	 * Create / update every table with dbDelta.
	 */
	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		$p = $wpdb->prefix . 'bwlite_';

		$sql = [];

		$sql[] = "CREATE TABLE {$p}service_categories (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(190) NOT NULL,
  slug varchar(190) NOT NULL,
  PRIMARY KEY  (id),
  KEY slug (slug)
) $c;";

		$sql[] = "CREATE TABLE {$p}services (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  category_id bigint(20) unsigned NOT NULL DEFAULT 0,
  name varchar(190) NOT NULL,
  description text NULL,
  duration int(11) NOT NULL DEFAULT 60,
  price decimal(12,2) NOT NULL DEFAULT 0.00,
  mode varchar(20) NOT NULL DEFAULT 'instant',
  buffer_before int(11) NOT NULL DEFAULT 0,
  buffer_after int(11) NOT NULL DEFAULT 0,
  color varchar(20) NOT NULL DEFAULT '',
  status varchar(20) NOT NULL DEFAULT 'active',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY status (status)
) $c;";

		$sql[] = "CREATE TABLE {$p}staff (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(190) NOT NULL,
  email varchar(190) NOT NULL DEFAULT '',
  phone varchar(40) NOT NULL DEFAULT '',
  color varchar(20) NOT NULL DEFAULT '',
  status varchar(20) NOT NULL DEFAULT 'active',
  PRIMARY KEY  (id)
) $c;";

		$sql[] = "CREATE TABLE {$p}staff_services (
  staff_id bigint(20) unsigned NOT NULL,
  service_id bigint(20) unsigned NOT NULL,
  PRIMARY KEY  (staff_id,service_id),
  KEY service_id (service_id)
) $c;";

		$sql[] = "CREATE TABLE {$p}schedules (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  staff_id bigint(20) unsigned NOT NULL,
  weekday tinyint(1) NOT NULL,
  start_time time NOT NULL,
  end_time time NOT NULL,
  type varchar(10) NOT NULL DEFAULT 'work',
  PRIMARY KEY  (id),
  KEY staff_day (staff_id,weekday)
) $c;";

		$sql[] = "CREATE TABLE {$p}time_off (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  staff_id bigint(20) unsigned NOT NULL DEFAULT 0,
  starts_at datetime NOT NULL,
  ends_at datetime NOT NULL,
  note varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY staff_range (staff_id,starts_at)
) $c;";

		$sql[] = "CREATE TABLE {$p}customers (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  first_name varchar(100) NOT NULL DEFAULT '',
  last_name varchar(100) NOT NULL DEFAULT '',
  email varchar(190) NOT NULL DEFAULT '',
  phone varchar(40) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY email (email)
) $c;";

		$sql[] = "CREATE TABLE {$p}bookings (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  number varchar(30) NOT NULL DEFAULT '',
  service_id bigint(20) unsigned NOT NULL,
  staff_id bigint(20) unsigned NOT NULL DEFAULT 0,
  customer_id bigint(20) unsigned NOT NULL,
  starts_at datetime NOT NULL,
  ends_at datetime NOT NULL,
  timezone varchar(64) NOT NULL DEFAULT '',
  status varchar(20) NOT NULL DEFAULT 'pending',
  price decimal(12,2) NOT NULL DEFAULT 0.00,
  notes text NULL,
  source varchar(20) NOT NULL DEFAULT 'online',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY staff_time (staff_id,starts_at),
  KEY customer_id (customer_id),
  KEY status (status)
) $c;";

		dbDelta( $sql );
	}
}
