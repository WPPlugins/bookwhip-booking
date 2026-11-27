<?php
/**
 * Availability engine: which start times are free, and for which staff.
 *
 * Rules: staff weekly hours minus breaks, days off (staff + whole business), existing
 * bookings (with each service's buffers), minimum notice and the booking window.
 * Results are UTC; the day is read in the site timezone.
 *
 * @package BookwhipLite
 */

namespace BookwhipLite;

use BookwhipLite\Repo\Services;
use BookwhipLite\Repo\Staff;

defined( 'ABSPATH' ) || exit;

/**
 * Availability.
 */
class Availability {

	const BUSY = [ 'pending', 'confirmed' ];

	/**
	 * Active staff who offer a service.
	 *
	 * @param object $service  Service row.
	 * @param int    $staff_id 0 = any.
	 * @return int[]
	 */
	public static function staff_for( $service, $staff_id = 0 ) {
		$out = [];
		foreach ( Staff::all( 'active' ) as $m ) {
			if ( $staff_id && (int) $m->id !== (int) $staff_id ) {
				continue;
			}
			if ( in_array( (int) $service->id, Staff::services( $m->id ), true ) ) {
				$out[] = (int) $m->id;
			}
		}
		return $out;
	}

	/**
	 * Free start times on one local date.
	 *
	 * @param int    $service_id Service.
	 * @param string $date       Y-m-d (site timezone).
	 * @param int    $staff_id   0 = any staff.
	 * @return array[] Each: [ 'start' => UTC 'Y-m-d H:i:s', 'end' => UTC, 'local' => 'H:i', 'staff' => int[] ].
	 */
	public static function slots( $service_id, $date, $staff_id = 0 ) {
		$service = Services::get( $service_id );
		if ( ! $service || 'active' !== $service->status || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $date ) ) {
			return [];
		}
		$set   = Util::settings();
		$tz    = wp_timezone();
		$utc   = new \DateTimeZone( 'UTC' );
		$step  = max( 5, (int) $set['time_step'] );
		$dur   = max( 5, (int) $service->duration );
		$now   = new \DateTimeImmutable( 'now', $utc );
		$first = $now->modify( '+' . (int) $set['min_notice'] . ' minutes' );
		$last  = ( new \DateTimeImmutable( 'today', $tz ) )->modify( '+' . (int) $set['max_advance_days'] . ' days' )->setTime( 23, 59 );
		try {
			$day = new \DateTimeImmutable( $date . ' 00:00', $tz );
		} catch ( \Exception $e ) {
			return [];
		}
		if ( $day > $last ) {
			return [];
		}
		$wd    = (int) $day->format( 'w' );
		$slots = [];
		foreach ( self::staff_for( $service, $staff_id ) as $sid ) {
			$hours = Staff::hours( $sid )[ $wd ];
			foreach ( $hours['work'] as $w ) {
				$ws = new \DateTimeImmutable( $date . ' ' . $w[0], $tz );
				$we = new \DateTimeImmutable( $date . ' ' . $w[1], $tz );
				for ( $t = $ws; $t->modify( '+' . $dur . ' minutes' ) <= $we; $t = $t->modify( '+' . $step . ' minutes' ) ) {
					$end = $t->modify( '+' . $dur . ' minutes' );
					if ( $t->setTimezone( $utc ) < $first ) {
						continue;
					}
					if ( self::in_break( $t, $end, $hours['break'], $date, $tz ) ) {
						continue;
					}
					$s_utc = $t->setTimezone( $utc )->format( 'Y-m-d H:i:s' );
					$e_utc = $end->setTimezone( $utc )->format( 'Y-m-d H:i:s' );
					if ( ! self::free( $sid, $service, $s_utc, $e_utc ) ) {
						continue;
					}
					$key = $t->format( 'H:i' );
					if ( ! isset( $slots[ $key ] ) ) {
						$slots[ $key ] = [ 'start' => $s_utc, 'end' => $e_utc, 'local' => $key, 'staff' => [] ];
					}
					$slots[ $key ]['staff'][] = $sid;
				}
			}
		}
		ksort( $slots );
		return array_values( $slots );
	}

	/**
	 * True when [start,end) touches a break.
	 *
	 * @param \DateTimeImmutable $s      Start.
	 * @param \DateTimeImmutable $e      End.
	 * @param array              $breaks Breaks [[H:i,H:i]].
	 * @param string             $date   Date.
	 * @param \DateTimeZone      $tz     TZ.
	 * @return bool
	 */
	private static function in_break( $s, $e, array $breaks, $date, $tz ) {
		foreach ( $breaks as $b ) {
			$bs = new \DateTimeImmutable( $date . ' ' . $b[0], $tz );
			$be = new \DateTimeImmutable( $date . ' ' . $b[1], $tz );
			if ( $s < $be && $e > $bs ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Server-side truth: can this staff member take this service at [start,end) UTC?
	 * Checks days off and other bookings (with buffers on both sides). Hours are checked by slots().
	 *
	 * @param int    $staff_id Staff.
	 * @param object $service  Service row.
	 * @param string $start    UTC.
	 * @param string $end      UTC.
	 * @return bool
	 */
	public static function free( $staff_id, $service, $start, $end ) {
		global $wpdb;
		$s = gmdate( 'Y-m-d H:i:s', strtotime( $start . ' UTC' ) - (int) $service->buffer_before * 60 );
		$e = gmdate( 'Y-m-d H:i:s', strtotime( $end . ' UTC' ) + (int) $service->buffer_after * 60 );

		$off = Util::table( 'time_off' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE staff_id IN (0, %d) AND starts_at < %s AND ends_at > %s LIMIT 1", $off, $staff_id, $end, $start ) ) ) {
			return false;
		}

		$bk = Util::table( 'bookings' );
		$sv = Util::table( 'services' );
		// Other bookings of this staff member whose own buffered block overlaps ours.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$hit = $wpdb->get_var( $wpdb->prepare( "SELECT b.id FROM %i b LEFT JOIN %i s ON s.id = b.service_id WHERE b.staff_id = %d AND b.status IN (%s, %s) AND DATE_SUB(b.starts_at, INTERVAL COALESCE(s.buffer_before, 0) MINUTE) < %s AND DATE_ADD(b.ends_at, INTERVAL COALESCE(s.buffer_after, 0) MINUTE) > %s LIMIT 1", $bk, $sv, $staff_id, self::BUSY[0], self::BUSY[1], $e, $s ) );
		return ! $hit;
	}
}
