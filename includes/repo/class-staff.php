<?php
/**
 * Staff, the services they offer, weekly hours and time off.
 *
 * Times: weekly hours are wall-clock times in the site timezone; time off is stored
 * in UTC (entered in the site timezone).
 *
 * @package BookwhipLite
 */

namespace BookwhipLite\Repo;

use BookwhipLite\Util;

defined( 'ABSPATH' ) || exit;

/**
 * Staff repository.
 */
class Staff {

	/**
	 * All staff.
	 *
	 * @param string $status '' = all.
	 * @return object[]
	 */
	public static function all( $status = '' ) {
		global $wpdb;
		$t     = Util::table( 'staff' );
		$status = (string) $status;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE ( %s = '' OR status = %s ) ORDER BY name ASC", $t, $status, $status ) );
	}

	/**
	 * One member.
	 *
	 * @param int $id Id.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$t = Util::table( 'staff' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $t, $id ) );
	}

	/**
	 * Save details + services + weekly hours.
	 *
	 * @param array $in Raw input (unslashed).
	 * @param int   $id 0 = new.
	 * @return int|\WP_Error
	 */
	public static function save( array $in, $id = 0 ) {
		global $wpdb;
		$name = sanitize_text_field( $in['name'] ?? '' );
		if ( '' === $name ) {
			return new \WP_Error( 'name', __( 'Please enter a name.', 'bookwhip-booking' ) );
		}
		$email = sanitize_email( $in['email'] ?? '' );
		if ( ! empty( $in['email'] ) && ! is_email( $email ) ) {
			return new \WP_Error( 'email', __( 'Please enter a valid email address.', 'bookwhip-booking' ) );
		}
		$hours = self::clean_hours( (array) ( $in['hours'] ?? [] ) );
		if ( is_wp_error( $hours ) ) {
			return $hours;
		}
		$color = sanitize_hex_color( $in['color'] ?? '' );
		$row   = [
			'name'   => $name,
			'email'  => $email,
			'phone'  => sanitize_text_field( $in['phone'] ?? '' ),
			'color'  => $color ? $color : '',
			'status' => 'inactive' === ( $in['status'] ?? '' ) ? 'inactive' : 'active',
		];
		$t     = Util::table( 'staff' );
		if ( $id && self::get( $id ) ) {
			$wpdb->update( $t, $row, [ 'id' => (int) $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} else {
			if ( ! $wpdb->insert( $t, $row ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				return new \WP_Error( 'db', __( 'The staff member could not be saved.', 'bookwhip-booking' ) );
			}
			$id = (int) $wpdb->insert_id;
		}
		self::save_services( $id, array_map( 'absint', (array) ( $in['services'] ?? [] ) ) );
		self::save_hours( $id, $hours );
		return (int) $id;
	}

	/**
	 * Delete a member and their services, hours and time off. Bookings are kept.
	 *
	 * @param int $id Id.
	 * @return bool
	 */
	public static function delete( $id ) {
		global $wpdb;
		$id = (int) $id;
		$ok = (bool) $wpdb->delete( Util::table( 'staff' ), [ 'id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $ok ) {
			foreach ( [ 'staff_services', 'schedules', 'time_off' ] as $t ) {
				$wpdb->delete( Util::table( $t ), [ 'staff_id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
		return $ok;
	}

	/* ------------------------------------------------------------ services */

	/**
	 * Service ids a member offers.
	 *
	 * @param int $id Staff id.
	 * @return int[]
	 */
	public static function services( $id ) {
		global $wpdb;
		$t = Util::table( 'staff_services' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT service_id FROM %i WHERE staff_id = %d", $t, $id ) ) );
	}

	/**
	 * Replace a member's services.
	 *
	 * @param int   $id  Staff id.
	 * @param int[] $ids Service ids.
	 */
	private static function save_services( $id, array $ids ) {
		global $wpdb;
		$t = Util::table( 'staff_services' );
		$wpdb->delete( $t, [ 'staff_id' => (int) $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( array_unique( array_filter( $ids ) ) as $sid ) {
			if ( Services::get( $sid ) ) {
				$wpdb->insert( $t, [ 'staff_id' => (int) $id, 'service_id' => (int) $sid ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
	}

	/* --------------------------------------------------------------- hours */

	/**
	 * Weekly hours: weekday (0 = Sunday … 6) => [ 'work' => [[start,end]...], 'break' => [[start,end]...] ].
	 *
	 * @param int $id Staff id.
	 * @return array
	 */
	public static function hours( $id ) {
		global $wpdb;
		$t   = Util::table( 'schedules' );
		$out = [];
		for ( $d = 0; $d < 7; $d++ ) {
			$out[ $d ] = [ 'work' => [], 'break' => [] ];
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE staff_id = %d ORDER BY weekday, start_time", $t, $id ) );
		foreach ( $rows as $r ) {
			$out[ (int) $r->weekday ][ 'break' === $r->type ? 'break' : 'work' ][] = [ substr( $r->start_time, 0, 5 ), substr( $r->end_time, 0, 5 ) ];
		}
		return $out;
	}

	/**
	 * Default hours for a new member: Mon–Fri 09:00–17:00, lunch 12:00–13:00.
	 *
	 * @return array
	 */
	public static function default_hours() {
		$out = [];
		for ( $d = 0; $d < 7; $d++ ) {
			$out[ $d ] = $d >= 1 && $d <= 5 ? [ 'work' => [ [ '09:00', '17:00' ] ], 'break' => [ [ '12:00', '13:00' ] ] ] : [ 'work' => [], 'break' => [] ];
		}
		return $out;
	}

	/**
	 * Validate the weekly form. Input: hours[d][on], hours[d][start], hours[d][end], hours[d][breaks][i][start|end].
	 *
	 * @param array $in Input.
	 * @return array|\WP_Error Clean hours in the hours() shape.
	 */
	public static function clean_hours( array $in ) {
		global $wp_locale;
		$out = [];
		for ( $d = 0; $d < 7; $d++ ) {
			$out[ $d ] = [ 'work' => [], 'break' => [] ];
			$day       = (array) ( $in[ $d ] ?? [] );
			if ( empty( $day['on'] ) ) {
				continue;
			}
			$dname = $wp_locale ? $wp_locale->get_weekday( $d ) : (string) $d;
			$s     = self::hm( $day['start'] ?? '' );
			$e     = self::hm( $day['end'] ?? '' );
			if ( ! $s || ! $e || $e <= $s ) {
				/* translators: %s: weekday */
				return new \WP_Error( 'hours', sprintf( __( '%s: the end time must be after the start time.', 'bookwhip-booking' ), $dname ) );
			}
			$out[ $d ]['work'][] = [ $s, $e ];
			foreach ( (array) ( $day['breaks'] ?? [] ) as $b ) {
				$b  = (array) $b;
				$bs = self::hm( $b['start'] ?? '' );
				$be = self::hm( $b['end'] ?? '' );
				if ( ! $bs && ! $be ) {
					continue;
				}
				if ( ! $bs || ! $be || $be <= $bs || $bs < $s || $be > $e ) {
					/* translators: %s: weekday */
					return new \WP_Error( 'break', sprintf( __( '%s: a break must start and end inside the working hours.', 'bookwhip-booking' ), $dname ) );
				}
				$out[ $d ]['break'][] = [ $bs, $be ];
			}
		}
		return $out;
	}

	/**
	 * Store weekly hours (replace).
	 *
	 * @param int   $id    Staff id.
	 * @param array $hours Clean hours.
	 */
	private static function save_hours( $id, array $hours ) {
		global $wpdb;
		$t = Util::table( 'schedules' );
		$wpdb->delete( $t, [ 'staff_id' => (int) $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $hours as $d => $set ) {
			foreach ( [ 'work', 'break' ] as $type ) {
				foreach ( $set[ $type ] as $r ) {
					$wpdb->insert( $t, [ 'staff_id' => (int) $id, 'weekday' => (int) $d, 'start_time' => $r[0] . ':00', 'end_time' => $r[1] . ':00', 'type' => $type ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				}
			}
		}
	}

	/**
	 * "9:05" / "09:05" -> "09:05"; anything else -> ''.
	 *
	 * @param string $v Value.
	 * @return string
	 */
	public static function hm( $v ) {
		if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', trim( (string) $v ), $m ) || (int) $m[1] > 24 || (int) $m[2] > 59 || ( 24 === (int) $m[1] && (int) $m[2] > 0 ) ) {
			return '';
		}
		return sprintf( '%02d:%02d', $m[1], $m[2] );
	}

	/* ------------------------------------------------------------ time off */

	/**
	 * Upcoming time off. staff_id 0 = whole business.
	 *
	 * @param int|null $staff_id null = everything.
	 * @return object[]
	 */
	public static function time_off( $staff_id = null ) {
		global $wpdb;
		$t     = Util::table( 'time_off' );
		$s     = Util::table( 'staff' );
		$who   = null === $staff_id ? -1 : (int) $staff_id;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT o.*, s.name AS staff_name FROM %i o LEFT JOIN %i s ON s.id = o.staff_id WHERE o.ends_at >= %s AND ( %d = -1 OR o.staff_id = %d ) ORDER BY o.starts_at ASC', $t, $s, Util::now(), $who, $who ) );
	}

	/**
	 * Add time off. Dates/times are entered in the site timezone and stored in UTC.
	 * Without hours: whole days (start 00:00, end next day 00:00).
	 *
	 * @param array $in staff_id, start_date, end_date, start_time?, end_time?, note.
	 * @return int|\WP_Error
	 */
	public static function add_time_off( array $in ) {
		global $wpdb;
		$staff = absint( $in['staff_id'] ?? 0 );
		if ( $staff && ! self::get( $staff ) ) {
			return new \WP_Error( 'staff', __( 'Unknown staff member.', 'bookwhip-booking' ) );
		}
		$tz = wp_timezone();
		$sd = sanitize_text_field( $in['start_date'] ?? '' );
		$ed = sanitize_text_field( $in['end_date'] ?? '' );
		$ed = '' !== $ed ? $ed : $sd;
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $sd ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ed ) ) {
			return new \WP_Error( 'date', __( 'Please enter valid dates.', 'bookwhip-booking' ) );
		}
		$st   = self::hm( $in['start_time'] ?? '' );
		$st   = '' !== $st ? $st : '00:00';
		$et   = self::hm( $in['end_time'] ?? '' );
		$full = '' === $et;
		try {
			$start = new \DateTimeImmutable( $sd . ' ' . $st, $tz );
			$end   = $full ? ( new \DateTimeImmutable( $ed . ' 00:00', $tz ) )->modify( '+1 day' ) : new \DateTimeImmutable( $ed . ' ' . $et, $tz );
		} catch ( \Exception $e ) {
			return new \WP_Error( 'date', __( 'Please enter valid dates.', 'bookwhip-booking' ) );
		}
		if ( $end <= $start ) {
			return new \WP_Error( 'date', __( 'The end must be after the start.', 'bookwhip-booking' ) );
		}
		$utc = new \DateTimeZone( 'UTC' );
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			Util::table( 'time_off' ),
			[
				'staff_id'  => $staff,
				'starts_at' => $start->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
				'ends_at'   => $end->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
				'note'      => sanitize_text_field( $in['note'] ?? '' ),
			]
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * Remove time off.
	 *
	 * @param int $id Id.
	 * @return bool
	 */
	public static function delete_time_off( $id ) {
		global $wpdb;
		return (bool) $wpdb->delete( Util::table( 'time_off' ), [ 'id' => (int) $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
