<?php
/**
 * Plugin bootstrap.
 *
 * @package BookwhipLite
 */

namespace BookwhipLite;

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class (singleton).
 */
final class Plugin {

	/**
	 * Instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Boot.
	 */
	private function __construct() {
		Installer::maybe_upgrade();
		new Rest();
		new Emails();
		new Privacy();
		new Frontend();
		if ( is_admin() ) {
			new Admin\Admin();
		}
	}
}
