<?php
/**
 * Public REST routes for the booking form (bwlite/v1).
 *
 * @package BookwhipLite
 */

namespace BookwhipLite;

use BookwhipLite\Repo\Bookings;
use BookwhipLite\Repo\Services;
use BookwhipLite\Repo\Staff;

defined( 'ABSPATH' ) || exit;

/**
 * REST.
 */
class Rest {

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'rest_api_init', [ $this, 'routes' ] );
	}

	/**
	 * Routes. Reading is public; booking needs the form nonce (wp_rest) and is rate limited.
	 */
	public function routes() {
		register_rest_route(
			'bwlite/v1',
			'/catalog',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'catalog' ],
				'permission_callback' => '__return_true',
			]
		);
		register_rest_route(
			'bwlite/v1',
			'/slots',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'slots' ],
				'permission_callback' => '__return_true',
				'args'                => [
					'service' => [
						'required'          => true,
						'sanitize_callback' => 'absint',
					],
					'staff'   => [
						'default'           => 0,
						'sanitize_callback' => 'absint',
					],
					'date'    => [
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => function ( $v ) {
							return (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $v );
						},
					],
				],
			]
		);
		register_rest_route(
			'bwlite/v1',
			'/book',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'book' ],
				'permission_callback' => [ $this, 'can_book' ],
			]
		);
	}

	/**
	 * Form nonce. (WordPress may run this more than once per request, e.g. for the
	 * Allow header, so the rate limit is counted in book() instead.)
	 *
	 * @param \WP_REST_Request $r Request.
	 * @return true|\WP_Error
	 */
	public function can_book( $r ) {
		if ( ! wp_verify_nonce( (string) $r->get_header( 'x_wp_nonce' ), 'wp_rest' ) ) {
			return new \WP_Error( 'bwlite_nonce', __( 'Your session expired. Please reload the page.', 'bookwhip-booking' ), [ 'status' => 403 ] );
		}
		return true;
	}

	/**
	 * Simple rate limit: 10 booking attempts per IP per hour.
	 *
	 * @return true|\WP_Error
	 */
	private function rate_limit() {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'bwlite_rl_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= 10 ) {
			return new \WP_Error( 'bwlite_rate', __( 'Too many bookings from this connection. Please try again later.', 'bookwhip-booking' ), [ 'status' => 429 ] );
		}
		set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		return true;
	}

	/**
	 * Active services that have at least one active staff member, with those staff.
	 *
	 * @return \WP_REST_Response
	 */
	public function catalog() {
		$out   = [
			'services' => [],
			'staff'    => [],
		];
		$staff = Staff::all( 'active' );
		$offer = [];
		foreach ( $staff as $m ) {
			$offer[ (int) $m->id ] = Staff::services( $m->id );
		}
		foreach ( Services::all( 'active' ) as $s ) {
			$ids = [];
			foreach ( $offer as $mid => $svc ) {
				if ( in_array( (int) $s->id, $svc, true ) ) {
					$ids[] = $mid;
				}
			}
			if ( ! $ids ) {
				continue;
			}
			$out['services'][] = [
				'id'       => (int) $s->id,
				'name'     => $s->name,
				'desc'     => wp_strip_all_tags( (string) $s->description ),
				'duration' => (int) $s->duration,
				'price'    => (float) $s->price,
				'priceTx'  => (float) $s->price > 0 ? Util::price( $s->price ) : '',
				'color'    => $s->color ? $s->color : '#4f46e5',
				'category' => (string) $s->category,
				'staff'    => $ids,
			];
		}
		foreach ( $staff as $m ) {
			$out['staff'][] = [
				'id'    => (int) $m->id,
				'name'  => $m->name,
				'color' => $m->color ? $m->color : '#4f46e5',
			];
		}
		return rest_ensure_response( $out );
	}

	/**
	 * Free times for one date.
	 *
	 * @param \WP_REST_Request $r Request.
	 * @return \WP_REST_Response
	 */
	public function slots( $r ) {
		$list = Availability::slots( (int) $r['service'], (string) $r['date'], (int) $r['staff'] );
		return rest_ensure_response(
			array_map(
				function ( $s ) {
					return [
						'start' => $s['start'],
						'time'  => $s['local'],
					];
				},
				$list
			)
		);
	}

	/**
	 * Create the booking. Every value is re-validated on the server.
	 *
	 * @param \WP_REST_Request $r Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function book( $r ) {
		$limit = $this->rate_limit();
		if ( is_wp_error( $limit ) ) {
			return $limit;
		}
		$p   = (array) $r->get_json_params();
		$res = Bookings::create(
			[
				'service_id' => absint( $p['service'] ?? 0 ),
				'staff_id'   => absint( $p['staff'] ?? 0 ),
				'start'      => sanitize_text_field( (string) ( $p['start'] ?? '' ) ),
				'first_name' => sanitize_text_field( (string) ( $p['first_name'] ?? '' ) ),
				'last_name'  => sanitize_text_field( (string) ( $p['last_name'] ?? '' ) ),
				'email'      => sanitize_email( (string) ( $p['email'] ?? '' ) ),
				'phone'      => sanitize_text_field( (string) ( $p['phone'] ?? '' ) ),
				'timezone'   => sanitize_text_field( (string) ( $p['timezone'] ?? '' ) ),
				'notes'      => sanitize_textarea_field( (string) ( $p['notes'] ?? '' ) ),
				'source'     => 'online',
			]
		);
		if ( is_wp_error( $res ) ) {
			return new \WP_Error( 'bwlite_' . $res->get_error_code(), $res->get_error_message(), [ 'status' => 'taken' === $res->get_error_code() ? 409 : 400 ] );
		}
		$b = Bookings::get( $res['id'] );
		return rest_ensure_response(
			[
				'number' => $b->number,
				'status' => $b->status,
			]
		);
	}
}
