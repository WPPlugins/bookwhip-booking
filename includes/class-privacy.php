<?php
/**
 * Privacy: personal data exporter + eraser (Tools → Export / Erase Personal Data)
 * and a suggested privacy-policy text.
 *
 * @package BookwhipLite
 */

namespace BookwhipLite;

defined( 'ABSPATH' ) || exit;

/**
 * Privacy.
 */
class Privacy {

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_filter( 'wp_privacy_personal_data_exporters', [ $this, 'register_exporter' ] );
		add_filter( 'wp_privacy_personal_data_erasers', [ $this, 'register_eraser' ] );
		add_action( 'admin_init', [ $this, 'policy' ] );
	}

	/**
	 * Register the exporter.
	 *
	 * @param array $e Exporters.
	 * @return array
	 */
	public function register_exporter( $e ) {
		$e['bwlite'] = [
			'exporter_friendly_name' => __( 'BookWhip Booking appointments', 'bookwhip-booking' ),
			'callback'               => [ __CLASS__, 'export' ],
		];
		return $e;
	}

	/**
	 * Register the eraser.
	 *
	 * @param array $e Erasers.
	 * @return array
	 */
	public function register_eraser( $e ) {
		$e['bwlite'] = [
			'eraser_friendly_name' => __( 'BookWhip Booking customer data', 'bookwhip-booking' ),
			'callback'             => [ __CLASS__, 'erase' ],
		];
		return $e;
	}

	/**
	 * Customer by email.
	 *
	 * @param string $email Email.
	 * @return object|null
	 */
	private static function customer( $email ) {
		global $wpdb;
		$t = Util::table( 'customers' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE email = %s", $t, $email ) );
	}

	/**
	 * Exporter.
	 *
	 * @param string $email Email.
	 * @return array
	 */
	public static function export( $email ) {
		global $wpdb;
		$c    = self::customer( $email );
		$data = [];
		if ( $c ) {
			$data[] = [
				'group_id'    => 'bwlite-customer',
				'group_label' => __( 'Booking customer profile', 'bookwhip-booking' ),
				'item_id'     => 'bwlite-customer-' . $c->id,
				'data'        => [
					[
						'name'  => __( 'Name', 'bookwhip-booking' ),
						'value' => trim( $c->first_name . ' ' . $c->last_name ),
					],
					[
						'name'  => __( 'Email', 'bookwhip-booking' ),
						'value' => $c->email,
					],
					[
						'name'  => __( 'Phone', 'bookwhip-booking' ),
						'value' => $c->phone,
					],
				],
			];
			$t = Util::table( 'bookings' );
			$s = Util::table( 'services' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT b.*, s.name AS service FROM %i b LEFT JOIN %i s ON s.id = b.service_id WHERE b.customer_id = %d", $t, $s, $c->id ) ) as $r ) {
				$data[] = [
					'group_id'    => 'bwlite-bookings',
					'group_label' => __( 'Appointments', 'bookwhip-booking' ),
					'item_id'     => 'bwlite-booking-' . $r->id,
					'data'        => [
						[
							'name'  => __( 'Booking number', 'bookwhip-booking' ),
							'value' => $r->number,
						],
						[
							'name'  => __( 'Service', 'bookwhip-booking' ),
							'value' => (string) $r->service,
						],
						[
							'name'  => __( 'Starts (UTC)', 'bookwhip-booking' ),
							'value' => $r->starts_at,
						],
						[
							'name'  => __( 'Status', 'bookwhip-booking' ),
							'value' => $r->status,
						],
						[
							'name'  => __( 'Notes', 'bookwhip-booking' ),
							'value' => (string) $r->notes,
						],
					],
				];
			}
		}
		return [
			'data' => $data,
			'done' => true,
		];
	}

	/**
	 * Eraser: personal details are anonymized; appointment records stay (without them).
	 *
	 * @param string $email Email.
	 * @return array
	 */
	public static function erase( $email ) {
		global $wpdb;
		$c = self::customer( $email );
		if ( ! $c ) {
			return [
				'items_removed'  => false,
				'items_retained' => false,
				'messages'       => [],
				'done'           => true,
			];
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$wpdb->update(
			Util::table( 'customers' ),
			[
				'first_name' => __( 'Deleted', 'bookwhip-booking' ),
				'last_name'  => __( 'customer', 'bookwhip-booking' ),
				'email'      => 'deleted-' . (int) $c->id . '@invalid.example',
				'phone'      => '',
			],
			[ 'id' => (int) $c->id ]
		);
		$wpdb->update(
			Util::table( 'bookings' ),
			[
				'notes'    => '',
				'timezone' => '',
			],
			[ 'customer_id' => (int) $c->id ]
		);
		// phpcs:enable
		return [
			'items_removed'  => true,
			'items_retained' => true,
			'messages'       => [ __( 'BookWhip Booking: personal details were removed. Appointment records were kept without them.', 'bookwhip-booking' ) ],
			'done'           => true,
		];
	}

	/**
	 * Suggested privacy policy text.
	 */
	public function policy() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content( 'BookWhip Booking', wp_kses_post( wpautop( __( 'When you book an appointment, we store your name, email address, phone number, your notes and the details of your appointment. We use them to provide the service and to send you booking emails. You can ask us for a copy of your data or to delete it.', 'bookwhip-booking' ) ) ) );
		}
	}
}
