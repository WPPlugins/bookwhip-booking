<?php
/**
 * Admin menu, top bar and assets.
 *
 * @package BookwhipLite
 */

namespace BookwhipLite\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class Admin {

	const CAP = 'bwlite_manage';

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', [ $this, 'menu' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( BWLITE_FILE ), [ $this, 'links' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'assets' ] );
		add_action( 'in_admin_header', [ $this, 'topbar' ] );
		add_filter( 'admin_body_class', [ $this, 'body_class' ] );
		new Welcome_Page();
		new Bookings_Page();
		new Services_Page();
		new Staff_Page();
		new Settings_Page();
	}

	/**
	 * Menu: Welcome first, Settings second to last, How to use last.
	 */
	public function menu() {
		global $admin_page_hooks;
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="none" stroke="#a7aaad" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="3.5" width="15" height="14" rx="3"/><path d="M2.5 8h15M6.5 2v3M13.5 2v3M7 12.5l2 2 4-4"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- inline SVG menu icon.
		add_menu_page( __( 'BookWhip Booking', 'bookwhip-booking' ), __( 'BookWhip Booking', 'bookwhip-booking' ), self::CAP, 'bwlite', [ Welcome_Page::class, 'render' ], $icon, 26 );
		/* Stable screen ids (bwlite_page_…) whatever the translated menu title is. */
		$admin_page_hooks['bwlite'] = 'bwlite'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		add_submenu_page( 'bwlite', __( 'Welcome to BookWhip Booking', 'bookwhip-booking' ), __( 'Welcome', 'bookwhip-booking' ), self::CAP, 'bwlite', [ Welcome_Page::class, 'render' ] );
		add_submenu_page( 'bwlite', __( 'Bookings', 'bookwhip-booking' ), __( 'Bookings', 'bookwhip-booking' ), self::CAP, 'bwlite-bookings', [ Bookings_Page::class, 'render' ] );
		add_submenu_page( 'bwlite', __( 'Services', 'bookwhip-booking' ), __( 'Services', 'bookwhip-booking' ), self::CAP, 'bwlite-services', [ Services_Page::class, 'render' ] );
		add_submenu_page( 'bwlite', __( 'Staff', 'bookwhip-booking' ), __( 'Staff', 'bookwhip-booking' ), self::CAP, 'bwlite-staff', [ Staff_Page::class, 'render' ] );
		add_submenu_page( 'bwlite', __( 'Days off', 'bookwhip-booking' ), __( 'Days off', 'bookwhip-booking' ), self::CAP, 'bwlite-days-off', [ Days_Off_Page::class, 'render' ] );
		add_submenu_page( 'bwlite', __( 'Settings', 'bookwhip-booking' ), __( 'Settings', 'bookwhip-booking' ), self::CAP, 'bwlite-settings', [ Settings_Page::class, 'render' ] );
		add_submenu_page( 'bwlite', __( 'How to use BookWhip Booking', 'bookwhip-booking' ), __( 'How to use', 'bookwhip-booking' ), self::CAP, 'bwlite-how-to', [ How_To_Page::class, 'render' ] );
	}

	/**
	 * Is this one of our screens?
	 *
	 * @return bool
	 */
	private static function is_screen() {
		$sc = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $sc && false !== strpos( (string) $sc->id, 'bwlite' );
	}

	/**
	 * Body class on our screens.
	 *
	 * @param string $c Classes.
	 * @return string
	 */
	public function body_class( $c ) {
		return self::is_screen() ? $c . ' bwlite-screen' : $c;
	}

	/**
	 * Branded bar on top of every screen of the plugin.
	 */
	public function topbar() {
		if ( ! self::is_screen() || ! current_user_can( self::CAP ) ) {
			return;
		}
		$page  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$title = get_admin_page_title();
		$book  = get_permalink( (int) get_option( 'bwlite_page_book' ) );
		?>
		<div class="bwlite-topbar">
			<a class="bwlite-topbar-brand" href="<?php echo esc_url( admin_url( 'admin.php?page=bwlite' ) ); ?>">
				<span class="bwlite-topbar-mark" aria-hidden="true"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="3.5" width="15" height="14" rx="3"/><path d="M2.5 8h15M6.5 2v3M13.5 2v3M7 12.5l2 2 4-4"/></svg></span>
				<b><?php esc_html_e( 'BookWhip Booking', 'bookwhip-booking' ); ?></b><em><?php echo esc_html( BWLITE_VERSION ); ?></em>
			</a>
			<?php if ( $title && 'bwlite' !== $page ) : ?>
				<span class="bwlite-topbar-crumb"><?php echo esc_html( $title ); ?></span>
			<?php endif; ?>
			<nav class="bwlite-topbar-links">
				<?php if ( $book ) : ?>
					<a href="<?php echo esc_url( $book ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View booking page', 'bookwhip-booking' ); ?></a>
				<?php endif; ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=bwlite-how-to' ) ); ?>" class="<?php echo 'bwlite-how-to' === $page ? 'is-on' : ''; ?>"><?php esc_html_e( 'How to use', 'bookwhip-booking' ); ?></a>
			</nav>
		</div>
		<?php
	}

	/**
	 * Settings + Welcome links on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=bwlite-settings' ) ) . '">' . esc_html__( 'Settings', 'bookwhip-booking' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=bwlite' ) ) . '">' . esc_html__( 'Get started', 'bookwhip-booking' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Assets on our screens only.
	 *
	 * @param string $hook Hook suffix.
	 */
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'bwlite' ) ) {
			return;
		}
		wp_enqueue_style( 'bwlite-admin', BWLITE_URL . 'assets/admin/admin.css', [], BWLITE_VERSION );
		wp_enqueue_script( 'bwlite-admin', BWLITE_URL . 'assets/admin/admin.js', [], BWLITE_VERSION, true );
		wp_localize_script(
			'bwlite-admin',
			'bwliteAdmin',
			[
				'breakLabel'  => __( 'Break', 'bookwhip-booking' ),
				'removeLabel' => __( 'Remove break', 'bookwhip-booking' ),
			]
		);
	}

	/**
	 * Deny when the user lacks the capability.
	 */
	public static function guard() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'bookwhip-booking' ), 403 );
		}
	}

	/**
	 * Redirect message notice (from a fixed list).
	 *
	 * @param array $list key => text.
	 */
	public static function notice( array $list ) {
		$msg = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		if ( 'error' === $msg ) {
			$key = 'bwlite_err_' . get_current_user_id();
			$err = get_transient( $key );
			delete_transient( $key );
			echo '<div class="bwlite-note is-error">' . esc_html( $err ? $err : __( 'Something went wrong.', 'bookwhip-booking' ) ) . '</div>';
		} elseif ( isset( $list[ $msg ] ) ) {
			echo '<div class="bwlite-note is-ok">' . esc_html( $list[ $msg ] ) . '</div>';
		}
	}

	/**
	 * Remember an error message for the next screen.
	 *
	 * @param string $text Message.
	 */
	public static function error( $text ) {
		set_transient( 'bwlite_err_' . get_current_user_id(), $text, 120 );
	}
}
