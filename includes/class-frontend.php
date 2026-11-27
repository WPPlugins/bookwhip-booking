<?php
/**
 * Front end: [bwlite_booking] shortcode + the "Booking Form" block.
 * Assets load only on pages that show the form.
 *
 * @package BookwhipLite
 */

namespace BookwhipLite;

use BookwhipLite\Repo\Services;
use BookwhipLite\Repo\Staff;

defined( 'ABSPATH' ) || exit;

/**
 * Frontend.
 */
class Frontend {

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_shortcode( 'bwlite_booking', [ $this, 'shortcode' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'register' ] );
		add_action( 'init', [ $this, 'block' ] );
		add_action( 'enqueue_block_editor_assets', [ $this, 'editor_data' ] );
	}

	/**
	 * Register assets (enqueued by the shortcode).
	 */
	public function register() {
		if ( wp_script_is( 'bwlite-booking', 'registered' ) ) {
			return;
		}
		wp_register_style( 'bwlite-booking', BWLITE_URL . 'assets/css/booking.css', [], BWLITE_VERSION );
		wp_register_script( 'bwlite-booking', BWLITE_URL . 'assets/js/booking.js', [], BWLITE_VERSION, true );
		$set = Util::settings();
		wp_localize_script(
			'bwlite-booking',
			'bwliteBooking',
			[
				'api'    => esc_url_raw( rest_url( 'bwlite/v1/' ) ),
				'nonce'  => wp_create_nonce( 'wp_rest' ),
				'locale' => str_replace( '_', '-', get_locale() ),
				'days'   => (int) $set['max_advance_days'],
				'tz'     => wp_timezone_string(),
				'i18n'   => [
					'service' => __( 'Choose a service', 'bookwhip-booking' ),
					'staff'   => __( 'Choose a specialist', 'bookwhip-booking' ),
					'any'     => __( 'Any available', 'bookwhip-booking' ),
					'anyTx'   => __( 'First free person', 'bookwhip-booking' ),
					'time'    => __( 'Pick a date and time', 'bookwhip-booking' ),
					'details' => __( 'Your details', 'bookwhip-booking' ),
					'none'    => __( 'No free times on this day. Try another date.', 'bookwhip-booking' ),
					'loading' => __( 'Loading…', 'bookwhip-booking' ),
					'first'   => __( 'First name', 'bookwhip-booking' ),
					'last'    => __( 'Last name', 'bookwhip-booking' ),
					'email'   => __( 'Email', 'bookwhip-booking' ),
					'phone'   => __( 'Phone', 'bookwhip-booking' ),
					'notes'   => __( 'Anything we should know?', 'bookwhip-booking' ),
					'book'    => __( 'Confirm booking', 'bookwhip-booking' ),
					'back'    => __( 'Back', 'bookwhip-booking' ),
					'min'     => __( 'min', 'bookwhip-booking' ),
					'done'    => __( 'You’re booked!', 'bookwhip-booking' ),
					'pending' => __( 'Request received — we’ll confirm soon.', 'bookwhip-booking' ),
					'ref'     => __( 'Booking number', 'bookwhip-booking' ),
					'mailTx'  => __( 'We sent the details to your email.', 'bookwhip-booking' ),
					'again'   => __( 'Book another', 'bookwhip-booking' ),
					'tzNote'  => __( 'Times shown in', 'bookwhip-booking' ),
					'empty'   => __( 'Online booking is not available yet.', 'bookwhip-booking' ),
					'error'   => __( 'Something went wrong. Please try again.', 'bookwhip-booking' ),
				],
			]
		);
	}

	/**
	 * [bwlite_booking service="" staff=""] shortcode.
	 *
	 * @param array|string $atts service, staff (preselect ids).
	 * @return string
	 */
	public function shortcode( $atts ) {
		$a = shortcode_atts(
			[
				'service' => 0,
				'staff'   => 0,
			],
			$atts,
			'bwlite_booking'
		);
		/* Block themes render content before wp_enqueue_scripts runs: register here first. */
		$this->register();
		wp_enqueue_style( 'bwlite-booking' );
		wp_enqueue_script( 'bwlite-booking' );
		return '<div class="bwlite-bk" data-service="' . absint( $a['service'] ) . '" data-staff="' . absint( $a['staff'] ) . '"><div class="bwlite-bk-steps"></div><div class="bwlite-bk-body" aria-live="polite"><p class="bwlite-bk-load">' . esc_html__( 'Loading…', 'bookwhip-booking' ) . '</p></div></div>';
	}

	/**
	 * Server-rendered block (no build step; editor preview via ServerSideRender).
	 */
	public function block() {
		wp_register_script( 'bwlite-block', BWLITE_URL . 'assets/js/block.js', [ 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor', 'wp-components', 'wp-i18n' ], BWLITE_VERSION, true );
		wp_set_script_translations( 'bwlite-block', 'bookwhip-booking' );
		register_block_type(
			'bookwhip-booking/booking-form',
			[
				'api_version'     => 2,
				'editor_script'   => 'bwlite-block',
				'attributes'      => [
					'service' => [
						'type'    => 'number',
						'default' => 0,
					],
					'staff'   => [
						'type'    => 'number',
						'default' => 0,
					],
				],
				'render_callback' => function ( $atts ) {
					$atts = (array) $atts;
					return $this->shortcode(
						[
							'service' => absint( $atts['service'] ?? 0 ),
							'staff'   => absint( $atts['staff'] ?? 0 ),
						]
					);
				},
			]
		);
	}

	/**
	 * Service / staff choices for the block sidebar.
	 */
	public function editor_data() {
		$svc = [
			[
				'value' => 0,
				'label' => __( '— Let the customer choose —', 'bookwhip-booking' ),
			],
		];
		foreach ( Services::all( 'active' ) as $s ) {
			$svc[] = [
				'value' => (int) $s->id,
				'label' => $s->name,
			];
		}
		$stf = [
			[
				'value' => 0,
				'label' => __( 'Any available', 'bookwhip-booking' ),
			],
		];
		foreach ( Staff::all( 'active' ) as $m ) {
			$stf[] = [
				'value' => (int) $m->id,
				'label' => $m->name,
			];
		}
		wp_add_inline_script(
			'bwlite-block',
			'window.bwliteBlock = ' . wp_json_encode(
				[
					'services' => $svc,
					'staff'    => $stf,
				]
			) . ';',
			'before'
		);
	}
}
