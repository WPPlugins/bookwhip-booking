<?php
/**
 * Staff screen: list + profile form (details, services, weekly hours, time off).
 *
 * @package BookwhipLite
 */

namespace BookwhipLite\Admin;

use BookwhipLite\Repo\Services;
use BookwhipLite\Repo\Staff;

defined( 'ABSPATH' ) || exit;

/**
 * Staff page.
 */
class Staff_Page {

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'admin_post_bwlite_save_staff', [ $this, 'save' ] );
		add_action( 'admin_post_bwlite_delete_staff', [ $this, 'delete' ] );
		add_action( 'admin_post_bwlite_add_time_off', [ $this, 'add_off' ] );
		add_action( 'admin_post_bwlite_delete_time_off', [ $this, 'delete_off' ] );
	}

	/**
	 * URL.
	 *
	 * @param array $args Args.
	 * @return string
	 */
	public static function url( $args = [] ) {
		return add_query_arg( array_merge( [ 'page' => 'bwlite-staff' ], $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Save.
	 */
	public function save() {
		Admin::guard();
		check_admin_referer( 'bwlite_save_staff' );
		$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$in  = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field is cleaned in Staff::save().
		$res = Staff::save( (array) $in, $id );
		if ( is_wp_error( $res ) ) {
			Admin::error( $res->get_error_message() );
			wp_safe_redirect( self::url( [ 'action' => $id ? 'edit' : 'new', 'id' => $id, 'msg' => 'error' ] ) );
			exit;
		}
		wp_safe_redirect( self::url( [ 'action' => 'edit', 'id' => $res, 'msg' => 'saved' ] ) );
		exit;
	}

	/**
	 * Delete.
	 */
	public function delete() {
		Admin::guard();
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		check_admin_referer( 'bwlite_delete_staff_' . $id );
		Staff::delete( $id );
		wp_safe_redirect( self::url( [ 'msg' => 'deleted' ] ) );
		exit;
	}

	/**
	 * Add time off.
	 */
	public function add_off() {
		Admin::guard();
		check_admin_referer( 'bwlite_add_time_off' );
		$in    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned in Staff::add_time_off().
		$res   = Staff::add_time_off( (array) $in );
		$staff = isset( $_POST['back_staff'] ) ? absint( $_POST['back_staff'] ) : 0;
		$back  = $staff ? self::url( [ 'action' => 'edit', 'id' => $staff ] ) : Days_Off_Page::url();
		if ( is_wp_error( $res ) ) {
			Admin::error( $res->get_error_message() );
		}
		wp_safe_redirect( add_query_arg( 'msg', is_wp_error( $res ) ? 'error' : 'off_added', $back ) );
		exit;
	}

	/**
	 * Delete time off.
	 */
	public function delete_off() {
		Admin::guard();
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		check_admin_referer( 'bwlite_delete_time_off_' . $id );
		Staff::delete_time_off( $id );
		$staff = isset( $_GET['back_staff'] ) ? absint( $_GET['back_staff'] ) : 0;
		$back  = $staff ? self::url( [ 'action' => 'edit', 'id' => $staff ] ) : Days_Off_Page::url();
		wp_safe_redirect( add_query_arg( 'msg', 'off_deleted', $back ) );
		exit;
	}

	/**
	 * Notices after redirects.
	 */
	public static function notices() {
		Admin::notice(
			[
				'saved'       => __( 'Saved.', 'bookwhip-booking' ),
				'deleted'     => __( 'Staff member deleted.', 'bookwhip-booking' ),
				'off_added'   => __( 'Time off added.', 'bookwhip-booking' ),
				'off_deleted' => __( 'Time off removed.', 'bookwhip-booking' ),
			]
		);
	}

	/**
	 * Render.
	 */
	public static function render() {
		if ( ! current_user_can( Admin::CAP ) ) {
			return;
		}
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="wrap bwlite-wrap">';
		self::notices();
		if ( 'edit' === $action || 'new' === $action ) {
			self::form( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		} else {
			self::table();
		}
		echo '</div>';
	}

	/**
	 * Avatar circle with initials.
	 *
	 * @param object $s Staff.
	 */
	private static function avatar( $s ) {
		$parts = preg_split( '/\s+/', trim( $s->name ) );
		$ini   = strtoupper( mb_substr( $parts[0], 0, 1 ) . ( count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '' ) );
		echo '<span class="bwlite-avatar" style="background:' . esc_attr( $s->color ? $s->color : '#4f46e5' ) . '">' . esc_html( $ini ) . '</span>';
	}

	/**
	 * Short weekly summary like "Mon, Tue, Wed".
	 *
	 * @param array $hours Hours.
	 * @return string
	 */
	private static function summary( array $hours ) {
		global $wp_locale;
		$days = [];
		foreach ( [ 1, 2, 3, 4, 5, 6, 0 ] as $d ) {
			if ( $hours[ $d ]['work'] ) {
				$days[] = $wp_locale->get_weekday_abbrev( $wp_locale->get_weekday( $d ) );
			}
		}
		return $days ? implode( ', ', $days ) : __( 'No hours set', 'bookwhip-booking' );
	}

	/**
	 * List.
	 */
	private static function table() {
		$items = Staff::all();
		?>
		<div class="bwlite-head">
			<div><h1 class="bwlite-title"><?php esc_html_e( 'Staff', 'bookwhip-booking' ); ?></h1><p class="bwlite-sub"><?php esc_html_e( 'The people customers book, with their services and working hours.', 'bookwhip-booking' ); ?></p></div>
			<a class="bwlite-btn" href="<?php echo esc_url( self::url( [ 'action' => 'new' ] ) ); ?>"><?php esc_html_e( 'Add staff member', 'bookwhip-booking' ); ?></a>
		</div>
		<?php if ( ! $items ) : ?>
			<div class="bwlite-empty"><h2><?php esc_html_e( 'No staff yet', 'bookwhip-booking' ); ?></h2><p><?php esc_html_e( 'Add yourself first. Even a one-person business needs working hours.', 'bookwhip-booking' ); ?></p><a class="bwlite-btn" href="<?php echo esc_url( self::url( [ 'action' => 'new' ] ) ); ?>"><?php esc_html_e( 'Add staff member', 'bookwhip-booking' ); ?></a></div>
			<?php
			return;
		endif;
		?>
		<div class="bwlite-card bwlite-table-card"><table class="bwlite-table">
			<thead><tr><th><?php esc_html_e( 'Name', 'bookwhip-booking' ); ?></th><th><?php esc_html_e( 'Contact', 'bookwhip-booking' ); ?></th><th><?php esc_html_e( 'Services', 'bookwhip-booking' ); ?></th><th><?php esc_html_e( 'Works on', 'bookwhip-booking' ); ?></th><th><?php esc_html_e( 'Status', 'bookwhip-booking' ); ?></th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $items as $s ) : ?>
				<tr>
					<td><?php self::avatar( $s ); ?><a class="bwlite-name" href="<?php echo esc_url( self::url( [ 'action' => 'edit', 'id' => $s->id ] ) ); ?>"><?php echo esc_html( $s->name ); ?></a></td>
					<td><?php echo esc_html( $s->email ); ?><span class="bwlite-muted bwlite-nomargin"><?php echo esc_html( $s->phone ); ?></span></td>
					<td><?php echo (int) count( Staff::services( $s->id ) ); ?></td>
					<td><?php echo esc_html( self::summary( Staff::hours( $s->id ) ) ); ?></td>
					<td><span class="bwlite-status is-<?php echo esc_attr( $s->status ); ?>"><?php echo esc_html( 'active' === $s->status ? __( 'Active', 'bookwhip-booking' ) : __( 'Inactive', 'bookwhip-booking' ) ); ?></span></td>
					<td class="bwlite-actions"><a href="<?php echo esc_url( self::url( [ 'action' => 'edit', 'id' => $s->id ] ) ); ?>"><?php esc_html_e( 'Edit', 'bookwhip-booking' ); ?></a><a class="is-danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bwlite_delete_staff&id=' . (int) $s->id ), 'bwlite_delete_staff_' . (int) $s->id ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this staff member with their hours and time off? Existing bookings are kept.', 'bookwhip-booking' ) ); ?>');"><?php esc_html_e( 'Delete', 'bookwhip-booking' ); ?></a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table></div>
		<?php
	}

	/**
	 * Profile form.
	 *
	 * @param int $id Id.
	 */
	private static function form( $id ) {
		global $wp_locale;
		$s     = $id ? Staff::get( $id ) : null;
		$d     = $s ? (array) $s : [
			'color'  => '#4f46e5',
			'status' => 'active',
		];
		$hours = $s ? Staff::hours( $id ) : Staff::default_hours();
		$mine  = $s ? Staff::services( $id ) : [];
		$v     = function ( $k, $def = '' ) use ( $d ) {
			return $d[ $k ] ?? $def;
		};
		$all   = Services::all();
		?>
		<div class="bwlite-head"><div><a class="bwlite-back" href="<?php echo esc_url( self::url() ); ?>">&larr; <?php esc_html_e( 'Staff', 'bookwhip-booking' ); ?></a><h1 class="bwlite-title"><?php echo $s ? esc_html( $s->name ) : esc_html__( 'New staff member', 'bookwhip-booking' ); ?></h1></div></div>
		<form class="bwlite-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'bwlite_save_staff' ); ?>
			<input type="hidden" name="action" value="bwlite_save_staff"><input type="hidden" name="id" value="<?php echo (int) $id; ?>">
			<div class="bwlite-grid">
				<div class="bwlite-main">
					<div class="bwlite-card">
						<h2><?php esc_html_e( 'Weekly hours', 'bookwhip-booking' ); ?></h2>
						<p class="bwlite-help">
						<?php
						/* translators: %s: timezone */
						echo esc_html( sprintf( __( 'Times are in %s.', 'bookwhip-booking' ), wp_timezone_string() ) );
						?>
						</p>
						<div class="bwlite-week">
						<?php
						foreach ( [ 1, 2, 3, 4, 5, 6, 0 ] as $day ) :
							$w  = $hours[ $day ]['work'][0] ?? null;
							$on = (bool) $w;
							?>
							<div class="bwlite-day<?php echo $on ? ' is-on' : ''; ?>" data-day="<?php echo (int) $day; ?>">
								<label class="bwlite-switch"><input type="checkbox" name="hours[<?php echo (int) $day; ?>][on]" value="1" <?php checked( $on ); ?>><span></span><b><?php echo esc_html( $wp_locale->get_weekday( $day ) ); ?></b></label>
								<div class="bwlite-day-times">
									<div class="bwlite-range"><input type="time" name="hours[<?php echo (int) $day; ?>][start]" value="<?php echo esc_attr( $w[0] ?? '09:00' ); ?>" aria-label="<?php esc_attr_e( 'Start', 'bookwhip-booking' ); ?>"><span>–</span><input type="time" name="hours[<?php echo (int) $day; ?>][end]" value="<?php echo esc_attr( $w[1] ?? '17:00' ); ?>" aria-label="<?php esc_attr_e( 'End', 'bookwhip-booking' ); ?>"></div>
									<div class="bwlite-breaks">
									<?php foreach ( $hours[ $day ]['break'] as $i => $b ) : ?>
										<div class="bwlite-range is-break"><small><?php esc_html_e( 'Break', 'bookwhip-booking' ); ?></small><input type="time" name="hours[<?php echo (int) $day; ?>][breaks][<?php echo (int) $i; ?>][start]" value="<?php echo esc_attr( $b[0] ); ?>"><span>–</span><input type="time" name="hours[<?php echo (int) $day; ?>][breaks][<?php echo (int) $i; ?>][end]" value="<?php echo esc_attr( $b[1] ); ?>"><button type="button" class="bwlite-x" aria-label="<?php esc_attr_e( 'Remove break', 'bookwhip-booking' ); ?>">&times;</button></div>
									<?php endforeach; ?>
									</div>
									<button type="button" class="bwlite-link bwlite-add-break"><?php esc_html_e( '+ Add break', 'bookwhip-booking' ); ?></button>
								</div>
								<span class="bwlite-off-label"><?php esc_html_e( 'Day off', 'bookwhip-booking' ); ?></span>
							</div>
						<?php endforeach; ?>
						</div>
					</div>
					<div class="bwlite-card">
						<h2><?php esc_html_e( 'Services', 'bookwhip-booking' ); ?></h2>
						<?php if ( ! $all ) : ?>
							<p><a href="<?php echo esc_url( Services_Page::url( [ 'action' => 'new' ] ) ); ?>"><?php esc_html_e( 'Add services first.', 'bookwhip-booking' ); ?></a></p>
						<?php endif; ?>
						<div class="bwlite-svc-list">
						<?php foreach ( $all as $sv ) : ?>
							<label class="bwlite-check"><input type="checkbox" name="services[]" value="<?php echo (int) $sv->id; ?>" <?php checked( in_array( (int) $sv->id, $mine, true ) ); ?>><span class="bwlite-dot" style="background:<?php echo esc_attr( $sv->color ? $sv->color : '#4f46e5' ); ?>"></span><?php echo esc_html( $sv->name ); ?></label>
						<?php endforeach; ?>
						</div>
					</div>
				</div>
				<div class="bwlite-side">
					<div class="bwlite-card">
						<h2><?php esc_html_e( 'Profile', 'bookwhip-booking' ); ?></h2>
						<label class="bwlite-field"><span><?php esc_html_e( 'Name', 'bookwhip-booking' ); ?> *</span><input type="text" name="name" required maxlength="190" value="<?php echo esc_attr( $v( 'name' ) ); ?>"></label>
						<label class="bwlite-field"><span><?php esc_html_e( 'Email', 'bookwhip-booking' ); ?></span><input type="email" name="email" maxlength="190" value="<?php echo esc_attr( $v( 'email' ) ); ?>"></label>
						<label class="bwlite-field"><span><?php esc_html_e( 'Phone', 'bookwhip-booking' ); ?></span><input type="text" name="phone" maxlength="40" value="<?php echo esc_attr( $v( 'phone' ) ); ?>"></label>
						<div class="bwlite-row">
							<label class="bwlite-field"><span><?php esc_html_e( 'Color', 'bookwhip-booking' ); ?></span><input type="color" name="color" value="<?php echo esc_attr( $v( 'color' ) ? $v( 'color' ) : '#4f46e5' ); ?>"></label>
							<label class="bwlite-field"><span><?php esc_html_e( 'Status', 'bookwhip-booking' ); ?></span><select name="status"><option value="active" <?php selected( $v( 'status' ), 'active' ); ?>><?php esc_html_e( 'Active', 'bookwhip-booking' ); ?></option><option value="inactive" <?php selected( $v( 'status' ), 'inactive' ); ?>><?php esc_html_e( 'Inactive', 'bookwhip-booking' ); ?></option></select></label>
						</div>
					</div>
					<button type="submit" class="bwlite-btn is-block"><?php echo $s ? esc_html__( 'Save changes', 'bookwhip-booking' ) : esc_html__( 'Create staff member', 'bookwhip-booking' ); ?></button>
				</div>
			</div>
		</form>
		<?php if ( $s ) : ?>
			<div class="bwlite-card bwlite-mt"><h2><?php esc_html_e( 'Time off', 'bookwhip-booking' ); ?></h2><?php self::off_block( (int) $s->id ); ?></div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Time-off list + add form (also used by the Days off page with $staff = null).
	 *
	 * @param int|null $staff Staff id; null = everything with a "who" picker.
	 */
	public static function off_block( $staff ) {
		$rows = Staff::time_off( $staff );
		$fmt  = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		if ( $rows ) {
			echo '<ul class="bwlite-offs">';
			foreach ( $rows as $r ) {
				$a   = wp_date( $fmt, strtotime( $r->starts_at . ' UTC' ) );
				$b   = wp_date( $fmt, strtotime( $r->ends_at . ' UTC' ) );
				$del = admin_url( 'admin-post.php?action=bwlite_delete_time_off&id=' . (int) $r->id . ( $staff ? '&back_staff=' . (int) $staff : '' ) );
				echo '<li><span><b>' . esc_html( $r->note ? $r->note : __( 'Time off', 'bookwhip-booking' ) ) . '</b>';
				if ( null === $staff ) {
					echo ' · ' . esc_html( (int) $r->staff_id ? (string) $r->staff_name : __( 'Whole business', 'bookwhip-booking' ) );
				}
				echo '<small>' . esc_html( $a . ' → ' . $b ) . '</small></span><a class="is-danger" href="' . esc_url( wp_nonce_url( $del, 'bwlite_delete_time_off_' . (int) $r->id ) ) . '">' . esc_html__( 'Remove', 'bookwhip-booking' ) . '</a></li>';
			}
			echo '</ul>';
		} else {
			echo '<p class="bwlite-help">' . esc_html__( 'Nothing planned.', 'bookwhip-booking' ) . '</p>';
		}
		?>
		<form class="bwlite-off-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'bwlite_add_time_off' ); ?>
			<input type="hidden" name="action" value="bwlite_add_time_off">
			<?php if ( null === $staff ) : ?>
				<label class="bwlite-field"><span><?php esc_html_e( 'Who', 'bookwhip-booking' ); ?></span><select name="staff_id"><option value="0"><?php esc_html_e( 'Whole business (holiday)', 'bookwhip-booking' ); ?></option><?php foreach ( Staff::all() as $m ) : ?><option value="<?php echo (int) $m->id; ?>"><?php echo esc_html( $m->name ); ?></option><?php endforeach; ?></select></label>
			<?php else : ?>
				<input type="hidden" name="staff_id" value="<?php echo (int) $staff; ?>"><input type="hidden" name="back_staff" value="<?php echo (int) $staff; ?>">
			<?php endif; ?>
			<label class="bwlite-field"><span><?php esc_html_e( 'From', 'bookwhip-booking' ); ?></span><input type="date" name="start_date" required></label>
			<label class="bwlite-field"><span><?php esc_html_e( 'To', 'bookwhip-booking' ); ?></span><input type="date" name="end_date"></label>
			<label class="bwlite-field"><span><?php esc_html_e( 'Hours (optional)', 'bookwhip-booking' ); ?></span><span class="bwlite-range"><input type="time" name="start_time" aria-label="<?php esc_attr_e( 'Start', 'bookwhip-booking' ); ?>"><span>–</span><input type="time" name="end_time" aria-label="<?php esc_attr_e( 'End', 'bookwhip-booking' ); ?>"></span></label>
			<label class="bwlite-field"><span><?php esc_html_e( 'Note', 'bookwhip-booking' ); ?></span><input type="text" name="note" maxlength="120" placeholder="<?php esc_attr_e( 'e.g. Vacation', 'bookwhip-booking' ); ?>"></label>
			<button type="submit" class="bwlite-btn"><?php esc_html_e( 'Add', 'bookwhip-booking' ); ?></button>
		</form>
		<?php
	}
}
