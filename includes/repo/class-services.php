<?php
/**
 * Services and service categories (data access). All queries are prepared.
 *
 * @package BookwhipLite
 */

namespace BookwhipLite\Repo;

use BookwhipLite\Util;

defined( 'ABSPATH' ) || exit;

/**
 * Services repository.
 */
class Services {

	const MODES = [ 'instant', 'request' ];

	/**
	 * All services, optionally filtered by status.
	 *
	 * @param string $status '' for all.
	 * @return object[]
	 */
	public static function all( $status = '' ) {
		global $wpdb;
		$t     = Util::table( 'services' );
		$c     = Util::table( 'service_categories' );
		$status = (string) $status;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT s.*, c.name AS category FROM %i s LEFT JOIN %i c ON c.id = s.category_id WHERE ( %s = '' OR s.status = %s ) ORDER BY c.name ASC, s.name ASC", $t, $c, $status, $status ) );
	}

	/**
	 * One service.
	 *
	 * @param int $id Id.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$t = Util::table( 'services' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $t, $id ) );
	}

	/**
	 * Clean raw input into a service row.
	 *
	 * @param array $in Raw input (already unslashed).
	 * @return array|\WP_Error
	 */
	public static function clean( array $in ) {
		$name = sanitize_text_field( $in['name'] ?? '' );
		if ( '' === $name ) {
			return new \WP_Error( 'name', __( 'Please enter a service name.', 'bookwhip-booking' ) );
		}
		$duration = absint( $in['duration'] ?? 0 );
		if ( $duration < 5 || $duration > 1440 ) {
			return new \WP_Error( 'duration', __( 'Duration must be between 5 and 1440 minutes.', 'bookwhip-booking' ) );
		}
		$color = sanitize_hex_color( $in['color'] ?? '' );
		return [
			'category_id'   => self::category_id( $in ),
			'name'          => $name,
			'description'   => sanitize_textarea_field( $in['description'] ?? '' ),
			'duration'      => $duration,
			'price'         => Util::amount( $in['price'] ?? 0 ),
			'mode'          => in_array( $in['mode'] ?? '', self::MODES, true ) ? $in['mode'] : 'instant',
			'buffer_before' => min( 600, absint( $in['buffer_before'] ?? 0 ) ),
			'buffer_after'  => min( 600, absint( $in['buffer_after'] ?? 0 ) ),
			'color'         => $color ? $color : '',
			'status'        => 'inactive' === ( $in['status'] ?? '' ) ? 'inactive' : 'active',
		];
	}

	/**
	 * Insert or update. Returns the id.
	 *
	 * @param array $in Raw input.
	 * @param int   $id 0 = new.
	 * @return int|\WP_Error
	 */
	public static function save( array $in, $id = 0 ) {
		global $wpdb;
		$row = self::clean( $in );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		$row['updated_at'] = Util::now();
		$t                 = Util::table( 'services' );
		if ( $id && self::get( $id ) ) {
			$ok = $wpdb->update( $t, $row, [ 'id' => (int) $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( false === $ok ) {
				return new \WP_Error( 'db', __( 'The service could not be saved.', 'bookwhip-booking' ) );
			}
			return (int) $id;
		}
		$row['created_at'] = $row['updated_at'];
		if ( ! $wpdb->insert( $t, $row ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return new \WP_Error( 'db', __( 'The service could not be saved.', 'bookwhip-booking' ) );
		}
		return (int) $wpdb->insert_id;
	}

	/**
	 * Delete a service (and its staff links). Existing bookings are kept.
	 *
	 * @param int $id Id.
	 * @return bool
	 */
	public static function delete( $id ) {
		global $wpdb;
		$id = (int) $id;
		$ok = (bool) $wpdb->delete( Util::table( 'services' ), [ 'id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $ok ) {
			$wpdb->delete( Util::table( 'staff_services' ), [ 'service_id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		return $ok;
	}

	/**
	 * Categories.
	 *
	 * @return object[]
	 */
	public static function categories() {
		global $wpdb;
		$t = Util::table( 'service_categories' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY name ASC', $t ) );
	}

	/**
	 * Category id from the form: an existing id, or a new category name.
	 *
	 * @param array $in Input.
	 * @return int
	 */
	private static function category_id( array $in ) {
		global $wpdb;
		$new = sanitize_text_field( $in['new_category'] ?? '' );
		$t   = Util::table( 'service_categories' );
		if ( '' !== $new ) {
			$slug = sanitize_title( $new );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$found = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE slug = %s", $t, $slug ) );
			if ( $found ) {
				return $found;
			}
			$wpdb->insert( $t, [ 'name' => $new, 'slug' => $slug ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return (int) $wpdb->insert_id;
		}
		$id = absint( $in['category_id'] ?? 0 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $id && $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE id = %d", $t, $id ) ) ? $id : 0;
	}
}
