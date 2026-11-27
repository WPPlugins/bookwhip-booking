<?php
/**
 * Bookings screen: list (filters + search) and week calendar, booking detail with
 * status change, and "Add booking" for phone bookings.
 *
 * @package BookwhipLite
 */

namespace BookwhipLite\Admin;

use BookwhipLite\Repo\Bookings;
use BookwhipLite\Repo\Services;
use BookwhipLite\Repo\Staff;
use BookwhipLite\Util;

defined( 'ABSPATH' ) || exit;

/**
 * Bookings page.
 */
class Bookings_Page {

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'admin_post_bwlite_booking', [ $this, 'handle' ] );
	}

	/**
	 * URL.
	 *
	 * @param array $args Args.
	 * @return string
	 */
	public static function url( $args = [] ) {
		return add_query_arg( array_merge( [ 'page' => 'bwlite-bookings' ], $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Actions: status change, manual create.
	 */
	public function handle() {
		Admin::guard();
		check_admin_referer( 'bwlite_booking' );
		$do  = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$res = new \WP_Error( 'do', __( 'Unknown action.', 'bookwhip-booking' ) );
		if ( 'status' === $do ) {
			$res = Bookings::set_status( $id, isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '' );
		} elseif ( 'create' === $do ) {
			$date  = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
			$time  = isset( $_POST['time'] ) ? sanitize_text_field( wp_unslash( $_POST['time'] ) ) : '';
			$start = '';
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) && preg_match( '/^\d{2}:\d{2}$/', $time ) ) {
				try {
					$start = ( new \DateTimeImmutable( $date . ' ' . $time, wp_timezone() ) )->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:00' );
				} catch ( \Exception $e ) {
					$start = '';
				}
			}
			$r = Bookings::create(
				[
					'service_id' => isset( $_POST['service'] ) ? absint( $_POST['service'] ) : 0,
					'staff_id'   => isset( $_POST['staff'] ) ? absint( $_POST['staff'] ) : 0,
					'start'      => $start,
					'first_name' => isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '',
					'last_name'  => isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '',
					'email'      => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
					'phone'      => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
					'notes'      => isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '',
					'source'     => 'admin',
					'confirm'    => ! empty( $_POST['confirm'] ),
				]
			);
			if ( ! is_wp_error( $r ) ) {
				$id = (int) $r['id'];
			}
			$res = $r;
		}
		if ( is_wp_error( $res ) ) {
			Admin::error( $res->get_error_message() );
			wp_safe_redirect( self::url( 'create' === $do ? [ 'view' => 'new', 'msg' => 'error' ] : [ 'view' => 'detail', 'id' => $id, 'msg' => 'error' ] ) );
			exit;
		}
		wp_safe_redirect( self::url( [ 'view' => 'detail', 'id' => $id, 'msg' => $do ] ) );
		exit;
	}

	/**
	 * Render.
	 */
	public static function render() {
		if ( ! current_user_can( Admin::CAP ) ) {
			return;
		}
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'list'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="wrap bwlite-wrap bwlite-bks">';
		Admin::notice(
			[
				'status' => __( 'Status updated.', 'bookwhip-booking' ),
				'create' => __( 'Booking added.', 'bookwhip-booking' ),
			]
		);
		if ( 'detail' === $view ) {
			self::detail( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		} elseif ( 'new' === $view ) {
			self::create_form();
		} elseif ( 'week' === $view ) {
			self::week();
		} else {
			self::table();
		}
		echo '</div>';
	}

	/**
	 * Header with view switch.
	 *
	 * @param string $view  Current view.
	 * @param string $sub   Subtitle.
	 * @param string $tools Extra tool links HTML (escaped).
	 */
	private static function header( $view, $sub, $tools = '' ) {
		$tabs = [
			'list' => __( 'List', 'bookwhip-booking' ),
			'week' => __( 'Week', 'bookwhip-booking' ),
		];
		?>
		<div class="bwlite-head"><div><h1 class="bwlite-title"><?php esc_html_e( 'Bookings', 'bookwhip-booking' ); ?></h1><p class="bwlite-sub"><?php echo esc_html( $sub ); ?></p></div>
			<div class="bwlite-cal-tools">
				<?php echo $tools; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts by the caller. ?>
				<span class="bwlite-seg">
				<?php foreach ( $tabs as $k => $l ) : ?>
					<a class="<?php echo $k === $view ? 'is-on' : ''; ?>" href="<?php echo esc_url( self::url( [ 'view' => $k ] ) ); ?>"><?php echo esc_html( $l ); ?></a>
				<?php endforeach; ?>
				</span>
				<a class="bwlite-btn" href="<?php echo esc_url( self::url( [ 'view' => 'new' ] ) ); ?>"><?php esc_html_e( 'Add booking', 'bookwhip-booking' ); ?></a>
			</div>
		</div>
		<?php
	}

	/**
	 * List with filters, search and pages.
	 */
	private static function table() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
		$when   = isset( $_GET['when'] ) ? sanitize_key( wp_unslash( $_GET['when'] ) ) : 'upcoming';
		$when   = in_array( $when, [ 'upcoming', 'past', 'all' ], true ) ? $when : 'upcoming';
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable
		$per    = 20;
		$res    = Bookings::query(
			[
				'when'   => $when,
				'status' => $status,
				's'      => $search,
				'page'   => $paged,
				'per'    => $per,
			]
		);
		$labels = Util::statuses();
		$tz     = wp_timezone();
		/* translators: %d: number of bookings */
		self::header( 'list', sprintf( _n( '%d booking', '%d bookings', $res['total'], 'bookwhip-booking' ), $res['total'] ) );
		?>
		<form class="bwlite-filters" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
			<input type="hidden" name="page" value="bwlite-bookings">
			<span class="bwlite-seg">
			<?php
			foreach ( [ 'upcoming' => __( 'Upcoming', 'bookwhip-booking' ), 'past' => __( 'Past', 'bookwhip-booking' ), 'all' => __( 'All', 'bookwhip-booking' ) ] as $k => $l ) :
				$args = array_filter(
					[
						'when'   => $k,
						'status' => $status,
						's'      => $search,
					]
				);
				?>
				<a class="<?php echo $k === $when ? 'is-on' : ''; ?>" href="<?php echo esc_url( self::url( $args ) ); ?>"><?php echo esc_html( $l ); ?></a>
			<?php endforeach; ?>
			</span>
			<input type="hidden" name="when" value="<?php echo esc_attr( $when ); ?>">
			<select name="status" aria-label="<?php esc_attr_e( 'Status', 'bookwhip-booking' ); ?>">
				<option value=""><?php esc_html_e( 'All statuses', 'bookwhip-booking' ); ?></option>
				<?php foreach ( $labels as $k => $l ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $status, $k ); ?>><?php echo esc_html( $l ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Name, email, phone, number…', 'bookwhip-booking' ); ?>" aria-label="<?php esc_attr_e( 'Search bookings', 'bookwhip-booking' ); ?>">
			<button type="submit" class="bwlite-btn is-line"><?php esc_html_e( 'Filter', 'bookwhip-booking' ); ?></button>
		</form>
		<div class="bwlite-card bwlite-table-card"><table class="bwlite-table">
			<thead><tr><th><?php esc_html_e( 'When', 'bookwhip-booking' ); ?></th><th><?php esc_html_e( 'Service', 'bookwhip-booking' ); ?></th><th><?php esc_html_e( 'Customer', 'bookwhip-booking' ); ?></th><th><?php esc_html_e( 'Staff', 'bookwhip-booking' ); ?></th><th><?php esc_html_e( 'Status', 'bookwhip-booking' ); ?></th></tr></thead>
			<tbody>
			<?php if ( ! $res['rows'] ) : ?>
				<tr><td colspan="5" class="bwlite-muted bwlite-nomargin"><?php esc_html_e( 'No bookings found.', 'bookwhip-booking' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $res['rows'] as $r ) : ?>
				<tr>
					<td><a class="bwlite-name" href="<?php echo esc_url( self::url( [ 'view' => 'detail', 'id' => $r->id ] ) ); ?>"><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' · ' . get_option( 'time_format' ), strtotime( $r->starts_at . ' UTC' ), $tz ) ); ?></a><span class="bwlite-muted bwlite-nomargin"><?php echo esc_html( $r->number ); ?></span></td>
					<td><span class="bwlite-dot" style="background:<?php echo esc_attr( $r->color ? $r->color : '#4f46e5' ); ?>"></span><?php echo esc_html( (string) $r->service ); ?></td>
					<td><?php echo esc_html( trim( (string) $r->customer ) ); ?><span class="bwlite-muted bwlite-nomargin"><?php echo esc_html( (string) $r->email ); ?></span></td>
					<td><?php echo esc_html( (string) $r->staff ); ?></td>
					<td><span class="bwlite-bs is-<?php echo esc_attr( $r->status ); ?>"><?php echo esc_html( $labels[ $r->status ] ?? $r->status ); ?></span></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table></div>
		<?php
		$pages = (int) ceil( $res['total'] / $per );
		if ( $pages > 1 ) {
			echo '<div class="bwlite-pages">';
			echo wp_kses_post(
				paginate_links(
					[
						'base'      => add_query_arg( 'paged', '%#%' ),
						'format'    => '',
						'current'   => $paged,
						'total'     => $pages,
						'prev_text' => '&larr;',
						'next_text' => '&rarr;',
					]
				)
			);
			echo '</div>';
		}
	}

	/**
	 * Week calendar.
	 */
	private static function week() {
		$tz    = wp_timezone();
		$date  = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$base  = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? new \DateTimeImmutable( $date, $tz ) : new \DateTimeImmutable( 'today', $tz );
		$sow   = (int) get_option( 'start_of_week', 1 );
		$utc   = new \DateTimeZone( 'UTC' );
		$from  = $base->modify( '-' . ( ( (int) $base->format( 'w' ) - $sow + 7 ) % 7 ) . ' days' );
		$to    = $from->modify( '+7 days' );
		$title = wp_date( 'M j', $from->getTimestamp(), $tz ) . ' – ' . wp_date( 'M j, Y', $to->modify( '-1 day' )->getTimestamp(), $tz );
		$rows  = Bookings::range( $from->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), $to->setTimezone( $utc )->format( 'Y-m-d H:i:s' ) );
		$tools = '<a class="bwlite-btn is-line" href="' . esc_url( self::url( [ 'view' => 'week', 'date' => $from->modify( '-7 days' )->format( 'Y-m-d' ) ] ) ) . '" aria-label="' . esc_attr__( 'Previous week', 'bookwhip-booking' ) . '">&larr;</a>'
			. '<a class="bwlite-btn is-line" href="' . esc_url( self::url( [ 'view' => 'week' ] ) ) . '">' . esc_html__( 'Today', 'bookwhip-booking' ) . '</a>'
			. '<a class="bwlite-btn is-line" href="' . esc_url( self::url( [ 'view' => 'week', 'date' => $to->format( 'Y-m-d' ) ] ) ) . '" aria-label="' . esc_attr__( 'Next week', 'bookwhip-booking' ) . '">&rarr;</a>';
		self::header( 'week', $title, $tools );
		/* Grid 7:00–20:00, wider when bookings fall outside. */
		$h0 = 7;
		$h1 = 20;
		foreach ( $rows as $r ) {
			$h0 = min( $h0, (int) wp_date( 'G', strtotime( $r->starts_at . ' UTC' ), $tz ) );
			$h1 = max( $h1, min( 24, (int) wp_date( 'G', strtotime( $r->ends_at . ' UTC' ), $tz ) + 1 ) );
		}
		$px = 52;
		echo '<div class="bwlite-wk" style="--h:' . (int) ( ( $h1 - $h0 ) * $px ) . 'px"><div class="bwlite-week-times"><span></span>';
		for ( $h = $h0; $h < $h1; $h++ ) {
			echo '<span style="height:' . (int) $px . 'px">' . esc_html( gmdate( get_option( 'time_format' ), $h * HOUR_IN_SECONDS ) ) . '</span>';
		}
		echo '</div>';
		$today = wp_date( 'Y-m-d' );
		for ( $i = 0; $i < 7; $i++ ) {
			$d   = $from->modify( "+$i days" );
			$key = $d->format( 'Y-m-d' );
			echo '<div class="bwlite-week-col' . ( $today === $key ? ' is-today' : '' ) . '"><a class="bwlite-week-h" href="' . esc_url( self::url( [ 'view' => 'week', 'date' => $key ] ) ) . '"><small>' . esc_html( wp_date( 'D', $d->getTimestamp(), $tz ) ) . '</small><b>' . esc_html( $d->format( 'j' ) ) . '</b></a><div class="bwlite-week-body">';
			foreach ( $rows as $r ) {
				$s = strtotime( $r->starts_at . ' UTC' );
				if ( wp_date( 'Y-m-d', $s, $tz ) !== $key ) {
					continue;
				}
				$top = ( (int) wp_date( 'G', $s, $tz ) - $h0 + (int) wp_date( 'i', $s, $tz ) / 60 ) * $px;
				$hgt = max( 22, ( strtotime( $r->ends_at . ' UTC' ) - $s ) / 3600 * $px - 2 );
				echo '<a class="bwlite-wev is-' . esc_attr( $r->status ) . '" style="top:' . (int) $top . 'px;height:' . (int) $hgt . 'px;--c:' . esc_attr( $r->color ? $r->color : '#4f46e5' ) . '" href="' . esc_url( self::url( [ 'view' => 'detail', 'id' => $r->id ] ) ) . '"><b>' . esc_html( wp_date( get_option( 'time_format' ), $s, $tz ) . ' ' . $r->service ) . '</b><span>' . esc_html( trim( (string) $r->customer ) . ( $r->staff ? ' · ' . $r->staff : '' ) ) . '</span></a>';
			}
			echo '</div></div>';
		}
		echo '</div>';
	}

	/**
	 * Booking detail.
	 *
	 * @param int $id Id.
	 */
	private static function detail( $id ) {
		$b = Bookings::get( $id );
		if ( ! $b ) {
			echo '<div class="bwlite-note is-error">' . esc_html__( 'Booking not found.', 'bookwhip-booking' ) . '</div>';
			return;
		}
		$s      = Services::get( $b->service_id );
		$m      = $b->staff_id ? Staff::get( $b->staff_id ) : null;
		$c      = Bookings::get_customer( $b->customer_id );
		$tz     = wp_timezone();
		$ts     = strtotime( $b->starts_at . ' UTC' );
		$labels = Util::statuses();
		?>
		<div class="bwlite-head"><div><a class="bwlite-back" href="<?php echo esc_url( self::url() ); ?>">&larr; <?php esc_html_e( 'Bookings', 'bookwhip-booking' ); ?></a><h1 class="bwlite-title"><?php echo esc_html( $b->number . ' · ' . ( $s->name ?? __( '(deleted service)', 'bookwhip-booking' ) ) ); ?> <span class="bwlite-bs is-<?php echo esc_attr( $b->status ); ?>"><?php echo esc_html( $labels[ $b->status ] ?? $b->status ); ?></span></h1></div></div>
		<div class="bwlite-grid">
			<div class="bwlite-main">
				<div class="bwlite-card">
					<h2><?php esc_html_e( 'Appointment', 'bookwhip-booking' ); ?></h2>
					<dl class="bwlite-dl">
						<dt><?php esc_html_e( 'When', 'bookwhip-booking' ); ?></dt><dd><?php echo esc_html( wp_date( 'l, ' . get_option( 'date_format' ) . ' · ' . get_option( 'time_format' ), $ts, $tz ) . ' – ' . wp_date( get_option( 'time_format' ), strtotime( $b->ends_at . ' UTC' ), $tz ) ); ?></dd>
						<dt><?php esc_html_e( 'With', 'bookwhip-booking' ); ?></dt><dd><?php echo esc_html( $m->name ?? '—' ); ?></dd>
						<dt><?php esc_html_e( 'Price', 'bookwhip-booking' ); ?></dt><dd><?php echo esc_html( Util::price( $b->price ) ); ?></dd>
						<?php if ( '' !== (string) $b->notes ) : ?>
							<dt><?php esc_html_e( 'Notes', 'bookwhip-booking' ); ?></dt><dd><?php echo nl2br( esc_html( $b->notes ) ); ?></dd>
						<?php endif; ?>
						<dt><?php esc_html_e( 'Booked', 'bookwhip-booking' ); ?></dt><dd><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $b->created_at . ' UTC' ), $tz ) . ' · ' . ( 'admin' === $b->source ? __( 'added by staff', 'bookwhip-booking' ) : __( 'online', 'bookwhip-booking' ) ) ); ?></dd>
						<?php if ( $b->timezone ) : ?>
							<dt><?php esc_html_e( 'Customer timezone', 'bookwhip-booking' ); ?></dt><dd><?php echo esc_html( $b->timezone ); ?></dd>
						<?php endif; ?>
					</dl>
				</div>
			</div>
			<div class="bwlite-side">
				<form class="bwlite-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'bwlite_booking' ); ?><input type="hidden" name="action" value="bwlite_booking"><input type="hidden" name="id" value="<?php echo (int) $b->id; ?>"><input type="hidden" name="do" value="status">
					<h2><?php esc_html_e( 'Status', 'bookwhip-booking' ); ?></h2>
					<div class="bwlite-status-btns">
					<?php foreach ( $labels as $x => $label ) : ?>
						<button type="submit" name="status" value="<?php echo esc_attr( $x ); ?>" class="bwlite-sbtn is-<?php echo esc_attr( $x ); ?>" <?php disabled( $b->status, $x ); ?>><?php echo esc_html( $label ); ?></button>
					<?php endforeach; ?>
					</div>
					<p class="bwlite-help bwlite-mt"><?php esc_html_e( 'The customer gets an email when a pending booking is confirmed or a booking is cancelled.', 'bookwhip-booking' ); ?></p>
				</form>
				<div class="bwlite-card"><h2><?php esc_html_e( 'Customer', 'bookwhip-booking' ); ?></h2>
					<p class="bwlite-cust"><b><?php echo esc_html( trim( ( $c->first_name ?? '' ) . ' ' . ( $c->last_name ?? '' ) ) ); ?></b><a href="<?php echo esc_url( 'mailto:' . ( $c->email ?? '' ) ); ?>"><?php echo esc_html( $c->email ?? '' ); ?></a><span><?php echo esc_html( $c->phone ?? '' ); ?></span></p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Manual booking form (times are checked like online bookings).
	 */
	private static function create_form() {
		$svcs = Services::all( 'active' );
		?>
		<div class="bwlite-head"><div><a class="bwlite-back" href="<?php echo esc_url( self::url() ); ?>">&larr; <?php esc_html_e( 'Bookings', 'bookwhip-booking' ); ?></a><h1 class="bwlite-title"><?php esc_html_e( 'Add booking', 'bookwhip-booking' ); ?></h1></div></div>
		<?php if ( ! $svcs ) : ?>
			<div class="bwlite-empty"><h2><?php esc_html_e( 'No active services', 'bookwhip-booking' ); ?></h2><p><?php esc_html_e( 'Add a service and a staff member with working hours first.', 'bookwhip-booking' ); ?></p><a class="bwlite-btn" href="<?php echo esc_url( Services_Page::url( [ 'action' => 'new' ] ) ); ?>"><?php esc_html_e( 'Add service', 'bookwhip-booking' ); ?></a></div>
			<?php
			return;
		endif;
		?>
		<form class="bwlite-card bwlite-newbk" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'bwlite_booking' ); ?><input type="hidden" name="action" value="bwlite_booking"><input type="hidden" name="do" value="create">
			<div class="bwlite-row">
				<label class="bwlite-field"><span><?php esc_html_e( 'Service', 'bookwhip-booking' ); ?></span><select name="service" required>
				<?php foreach ( $svcs as $s ) : ?>
					<option value="<?php echo (int) $s->id; ?>">
					<?php
					/* translators: 1: service name, 2: minutes */
					echo esc_html( sprintf( __( '%1$s · %2$d min', 'bookwhip-booking' ), $s->name, (int) $s->duration ) );
					?>
					</option>
				<?php endforeach; ?>
				</select></label>
				<label class="bwlite-field"><span><?php esc_html_e( 'Staff', 'bookwhip-booking' ); ?></span><select name="staff"><option value="0"><?php esc_html_e( 'Any available', 'bookwhip-booking' ); ?></option><?php foreach ( Staff::all( 'active' ) as $m ) : ?><option value="<?php echo (int) $m->id; ?>"><?php echo esc_html( $m->name ); ?></option><?php endforeach; ?></select></label>
				<label class="bwlite-field"><span><?php esc_html_e( 'Date', 'bookwhip-booking' ); ?></span><input type="date" name="date" required value="<?php echo esc_attr( wp_date( 'Y-m-d', time() + DAY_IN_SECONDS ) ); ?>"></label>
				<label class="bwlite-field"><span><?php esc_html_e( 'Time', 'bookwhip-booking' ); ?></span><input type="time" name="time" step="300" required value="10:00"></label>
			</div>
			<div class="bwlite-row">
				<label class="bwlite-field"><span><?php esc_html_e( 'First name', 'bookwhip-booking' ); ?> *</span><input type="text" name="first_name" required maxlength="100"></label>
				<label class="bwlite-field"><span><?php esc_html_e( 'Last name', 'bookwhip-booking' ); ?></span><input type="text" name="last_name" maxlength="100"></label>
				<label class="bwlite-field"><span><?php esc_html_e( 'Email', 'bookwhip-booking' ); ?> *</span><input type="email" name="email" required maxlength="190"></label>
				<label class="bwlite-field"><span><?php esc_html_e( 'Phone', 'bookwhip-booking' ); ?></span><input type="text" name="phone" maxlength="40"></label>
			</div>
			<label class="bwlite-field"><span><?php esc_html_e( 'Notes', 'bookwhip-booking' ); ?></span><textarea name="notes" rows="2"></textarea></label>
			<label class="bwlite-check"><input type="checkbox" name="confirm" value="1" checked><?php esc_html_e( 'Confirm right away', 'bookwhip-booking' ); ?></label>
			<p class="bwlite-help"><?php esc_html_e( 'The time is checked against working hours, breaks, days off, minimum notice and other bookings, the same as online. The customer gets the usual email.', 'bookwhip-booking' ); ?></p>
			<button type="submit" class="bwlite-btn"><?php esc_html_e( 'Add booking', 'bookwhip-booking' ); ?></button>
		</form>
		<?php
	}
}
