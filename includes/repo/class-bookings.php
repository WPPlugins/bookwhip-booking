<?php
/**
 * Bookings + customers. Creating a booking takes a per-staff MySQL lock and re-checks
 * the slot on the server, so two customers can never get the same time.
 *
 * @package BookwhipLite
 */

namespace BookwhipLite\Repo;

use BookwhipLite\Availability;
use BookwhipLite\Util;

defined( 'ABSPATH' ) || exit;

/**
 * Bookings repository.
 */
class Bookings {

	/**
	 * Find a customer by email or create one.
	 *
	 * An existing customer's saved name and phone are only changed when $update is true (bookings
	 * made by staff in wp-admin). The public booking form never changes another person's record.
	 *
	 * @param array $in     first_name, last_name, email, phone.
	 * @param bool  $update Update the saved details of an existing customer.
	 * @return int|\WP_Error
	 */
	public static function customer( array $in, $update = false ) {
		global $wpdb;
		$email = sanitize_email( $in['email'] ?? '' );
		if ( ! is_email( $email ) ) {
			return new \WP_Error( 'email', __( 'Please enter a valid email address.', 'bookwhip-booking' ) );
		}
		$first = sanitize_text_field( $in['first_name'] ?? '' );
		if ( '' === $first ) {
			return new \WP_Error( 'name', __( 'Please enter your name.', 'bookwhip-booking' ) );
		}
		$t = Util::table( 'customers' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$id  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE email = %s LIMIT 1", $t, $email ) );
		$row = [
			'first_name' => mb_substr( $first, 0, 100 ),
			'last_name'  => mb_substr( sanitize_text_field( $in['last_name'] ?? '' ), 0, 100 ),
			'phone'      => mb_substr( sanitize_text_field( $in['phone'] ?? '' ), 0, 40 ),
		];
		if ( $id ) {
			if ( $update ) {
				$wpdb->update( $t, $row, [ 'id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
			return $id;
		}
		$wpdb->insert( $t, $row + [ 'email' => $email, 'created_at' => Util::now() ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->insert_id;
	}

	/**
	 * Customer row.
	 *
	 * @param int $id Id.
	 * @return object|null
	 */
	public static function get_customer( $id ) {
		global $wpdb;
		$t = Util::table( 'customers' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $t, $id ) );
	}

	/**
	 * Create a booking.
	 *
	 * @param array $in service_id, staff_id (0 = any), start (UTC 'Y-m-d H:i:s'), timezone (customer),
	 *                  first_name, last_name, email, phone, notes, source ('online'|'admin'), confirm (bool, admin only).
	 * @return array|\WP_Error [ 'id' => int, 'status' => string ]
	 */
	public static function create( array $in ) {
		global $wpdb;
		$service = Services::get( absint( $in['service_id'] ?? 0 ) );
		if ( ! $service || 'active' !== $service->status ) {
			return new \WP_Error( 'service', __( 'This service cannot be booked.', 'bookwhip-booking' ) );
		}
		$start = sanitize_text_field( $in['start'] ?? '' );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:00$/', $start ) ) {
			return new \WP_Error( 'start', __( 'Please choose a time.', 'bookwhip-booking' ) );
		}
		$local = ( new \DateTimeImmutable( $start, new \DateTimeZone( 'UTC' ) ) )->setTimezone( wp_timezone() );

		/* Which staff can take it? The offered slots for that local day decide (hours, breaks, notice, window). */
		$want  = absint( $in['staff_id'] ?? 0 );
		$cands = [];
		foreach ( Availability::slots( $service->id, $local->format( 'Y-m-d' ), $want ) as $s ) {
			if ( $s['start'] === $start ) {
				$cands = $s['staff'];
				break;
			}
		}
		if ( ! $cands ) {
			return new \WP_Error( 'taken', __( 'Sorry, this time is no longer available. Please pick another one.', 'bookwhip-booking' ) );
		}
		$source   = 'admin' === ( $in['source'] ?? '' ) ? 'admin' : 'online';
		$customer = self::customer( $in, 'admin' === $source && current_user_can( 'bwlite_manage' ) );
		if ( is_wp_error( $customer ) ) {
			return $customer;
		}
		$notes = sanitize_textarea_field( $in['notes'] ?? '' );
		if ( 'online' === $source ) {
			/* The saved customer record is not changed from the public form; when the name or phone typed
			   for this booking differ from it, keep them on the booking so staff can see them. */
			$saved = self::get_customer( $customer );
			$given = trim( sanitize_text_field( $in['first_name'] ?? '' ) . ' ' . sanitize_text_field( $in['last_name'] ?? '' ) );
			$phone = sanitize_text_field( $in['phone'] ?? '' );
			if ( $saved && ( trim( $saved->first_name . ' ' . $saved->last_name ) !== $given || ( '' !== $phone && $saved->phone !== $phone ) ) ) {
				/* translators: 1: name, 2: phone */
				$extra = sprintf( __( 'Details entered with this booking: %1$s, %2$s', 'bookwhip-booking' ), $given, '' !== $phone ? $phone : '-' );
				$notes = trim( $extra . ( '' !== $notes ? "\n\n" . $notes : '' ) );
			}
		}
		$status = 'instant' === $service->mode || ( 'admin' === $source && ! empty( $in['confirm'] ) ) ? 'confirmed' : 'pending';
		$end    = gmdate( 'Y-m-d H:i:s', strtotime( $start . ' UTC' ) + (int) $service->duration * 60 );

		foreach ( $cands as $sid ) {
			$lock = 'bwlite_staff_' . (int) $sid;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $lock ) ) ) {
				continue;
			}
			$id = 0;
			if ( Availability::free( $sid, $service, $start, $end ) ) {
				$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					Util::table( 'bookings' ),
					[
						'number'      => '',
						'service_id'  => (int) $service->id,
						'staff_id'    => (int) $sid,
						'customer_id' => $customer,
						'starts_at'   => $start,
						'ends_at'     => $end,
						'timezone'    => mb_substr( sanitize_text_field( $in['timezone'] ?? '' ), 0, 64 ),
						'status'      => $status,
						'price'       => Util::amount( $service->price ),
						'notes'       => $notes,
						'source'      => $source,
						'created_at'  => Util::now(),
						'updated_at'  => Util::now(),
					]
				);
				$id = (int) $wpdb->insert_id;
				if ( $id ) {
					$wpdb->update( Util::table( 'bookings' ), [ 'number' => 'B-' . str_pad( (string) $id, 5, '0', STR_PAD_LEFT ) ], [ 'id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				}
			}
			$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $id ) {
				$b = self::get( $id );
				do_action( 'bwlite_booking_created', $b );
				return [ 'id' => $id, 'status' => $b->status ];
			}
		}
		return new \WP_Error( 'taken', __( 'Sorry, this time is no longer available. Please pick another one.', 'bookwhip-booking' ) );
	}

	/**
	 * One booking.
	 *
	 * @param int $id Id.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$t = Util::table( 'bookings' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $t, $id ) );
	}

	/**
	 * Change the status. Fires bwlite_booking_status_changed.
	 *
	 * @param int    $id     Booking.
	 * @param string $status New status.
	 * @return true|\WP_Error
	 */
	public static function set_status( $id, $status ) {
		global $wpdb;
		$b = self::get( $id );
		if ( ! $b ) {
			return new \WP_Error( 'booking', __( 'Booking not found.', 'bookwhip-booking' ) );
		}
		if ( ! isset( Util::statuses()[ $status ] ) ) {
			return new \WP_Error( 'status', __( 'Unknown status.', 'bookwhip-booking' ) );
		}
		if ( $status === $b->status ) {
			return true;
		}
		/* Re-opening a cancelled booking: the time must still be free. */
		if ( in_array( $status, Availability::BUSY, true ) && ! in_array( $b->status, Availability::BUSY, true ) ) {
			$service = Services::get( $b->service_id );
			if ( ! $service || ! Availability::free( (int) $b->staff_id, $service, $b->starts_at, $b->ends_at ) ) {
				return new \WP_Error( 'taken', __( 'This time is no longer free for this staff member.', 'bookwhip-booking' ) );
			}
		}
		$wpdb->update( Util::table( 'bookings' ), [ 'status' => $status, 'updated_at' => Util::now() ], [ 'id' => (int) $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		do_action( 'bwlite_booking_status_changed', self::get( $id ), $b->status );
		return true;
	}

	/**
	 * Admin list with filters.
	 *
	 * @param array $f when (upcoming|past|all), status, s (search), page, per.
	 * @return array [ 'rows' => object[], 'total' => int ]
	 */
	public static function query( array $f ) {
		global $wpdb;
		$b     = Util::table( 'bookings' );
		$c     = Util::table( 'customers' );
		$s     = Util::table( 'services' );
		$m     = Util::table( 'staff' );
		$when   = (string) ( $f['when'] ?? 'upcoming' );
		$when   = in_array( $when, [ 'upcoming', 'past', 'all' ], true ) ? $when : 'upcoming';
		$status = ! empty( $f['status'] ) && isset( Util::statuses()[ $f['status'] ] ) ? (string) $f['status'] : '';
		$search = (string) ( $f['s'] ?? '' );
		$like   = '%' . $wpdb->esc_like( $search ) . '%';
		$now    = Util::now();
		$per    = max( 1, (int) ( $f['per'] ?? 20 ) );
		$off    = max( 0, ( (int) ( $f['page'] ?? 1 ) - 1 ) * $per );
		/* One static WHERE: each filter is switched on or off by its own parameter. */
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i b LEFT JOIN %i c ON c.id = b.customer_id LEFT JOIN %i s ON s.id = b.service_id
				WHERE ( %s = 'all' OR ( %s = 'upcoming' AND b.ends_at >= %s ) OR ( %s = 'past' AND b.ends_at < %s ) )
				AND ( %s = '' OR b.status = %s )
				AND ( %s = '' OR b.number LIKE %s OR c.first_name LIKE %s OR c.last_name LIKE %s OR c.email LIKE %s OR c.phone LIKE %s OR s.name LIKE %s )",
				$b,
				$c,
				$s,
				$when, $when, $now, $when, $now, $status, $status, $search, $like, $like, $like, $like, $like, $like
			)
		);
		if ( 'past' === $when ) {
			$rows = (array) $wpdb->get_results(
				$wpdb->prepare(
					"SELECT b.*, CONCAT(c.first_name,' ',c.last_name) AS customer, c.email, s.name AS service, s.color, m.name AS staff
					FROM %i b LEFT JOIN %i c ON c.id = b.customer_id LEFT JOIN %i s ON s.id = b.service_id LEFT JOIN %i m ON m.id = b.staff_id
					WHERE ( %s = 'all' OR ( %s = 'upcoming' AND b.ends_at >= %s ) OR ( %s = 'past' AND b.ends_at < %s ) )
					AND ( %s = '' OR b.status = %s )
					AND ( %s = '' OR b.number LIKE %s OR c.first_name LIKE %s OR c.last_name LIKE %s OR c.email LIKE %s OR c.phone LIKE %s OR s.name LIKE %s )
					ORDER BY b.starts_at DESC LIMIT %d OFFSET %d",
					$b,
					$c,
					$s,
					$m,
					$when, $when, $now, $when, $now, $status, $status, $search, $like, $like, $like, $like, $like, $like,
					$per,
					$off
				)
			);
		} else {
			$rows = (array) $wpdb->get_results(
				$wpdb->prepare(
					"SELECT b.*, CONCAT(c.first_name,' ',c.last_name) AS customer, c.email, s.name AS service, s.color, m.name AS staff
					FROM %i b LEFT JOIN %i c ON c.id = b.customer_id LEFT JOIN %i s ON s.id = b.service_id LEFT JOIN %i m ON m.id = b.staff_id
					WHERE ( %s = 'all' OR ( %s = 'upcoming' AND b.ends_at >= %s ) OR ( %s = 'past' AND b.ends_at < %s ) )
					AND ( %s = '' OR b.status = %s )
					AND ( %s = '' OR b.number LIKE %s OR c.first_name LIKE %s OR c.last_name LIKE %s OR c.email LIKE %s OR c.phone LIKE %s OR s.name LIKE %s )
					ORDER BY b.starts_at ASC LIMIT %d OFFSET %d",
					$b,
					$c,
					$s,
					$m,
					$when, $when, $now, $when, $now, $status, $status, $search, $like, $like, $like, $like, $like, $like,
					$per,
					$off
				)
			);
		}
		// phpcs:enable
		return [ 'rows' => $rows, 'total' => $total ];
	}

	/**
	 * Bookings that overlap [from, to) UTC (for the calendar).
	 *
	 * @param string $from UTC.
	 * @param string $to   UTC.
	 * @return object[]
	 */
	public static function range( $from, $to ) {
		global $wpdb;
		$b = Util::table( 'bookings' );
		$c = Util::table( 'customers' );
		$s = Util::table( 'services' );
		$m = Util::table( 'staff' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT b.*, CONCAT(c.first_name,' ',c.last_name) AS customer, s.name AS service, s.color, m.name AS staff FROM %i b LEFT JOIN %i c ON c.id = b.customer_id LEFT JOIN %i s ON s.id = b.service_id LEFT JOIN %i m ON m.id = b.staff_id WHERE b.starts_at < %s AND b.ends_at > %s ORDER BY b.starts_at", $b, $c, $s, $m, $to, $from ) );
	}
}
