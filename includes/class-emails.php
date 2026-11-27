<?php
/**
 * Emails (wp_mail, simple HTML, fixed translatable texts):
 * customer "received" / "confirmed" (with an .ics file), customer "cancelled", admin "new booking".
 *
 * @package BookwhipLite
 */

namespace BookwhipLite;

use BookwhipLite\Repo\Bookings;
use BookwhipLite\Repo\Services;
use BookwhipLite\Repo\Staff;

defined( 'ABSPATH' ) || exit;

/**
 * Emails.
 */
class Emails {

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'bwlite_booking_created', [ $this, 'created' ] );
		add_action( 'bwlite_booking_status_changed', [ $this, 'changed' ], 10, 2 );
	}

	/**
	 * New booking: customer + business.
	 *
	 * @param object $b Booking.
	 */
	public function created( $b ) {
		$v = self::vars( $b );
		self::customer_mail( 'confirmed' === $b->status ? 'confirmed' : 'received', $b, $v );
		self::admin_mail( $v );
	}

	/**
	 * Status changed in the admin.
	 *
	 * @param object $b   Booking (new state).
	 * @param string $old Previous status.
	 */
	public function changed( $b, $old ) {
		if ( 'confirmed' === $b->status && 'pending' === $old ) {
			self::customer_mail( 'confirmed', $b, self::vars( $b ) );
		} elseif ( 'cancelled' === $b->status && in_array( $old, [ 'pending', 'confirmed' ], true ) ) {
			self::customer_mail( 'cancelled', $b, self::vars( $b ) );
		}
	}

	/**
	 * Values used in the emails.
	 *
	 * @param object $b Booking.
	 * @return array
	 */
	private static function vars( $b ) {
		$s   = Services::get( $b->service_id );
		$m   = $b->staff_id ? Staff::get( $b->staff_id ) : null;
		$c   = Bookings::get_customer( $b->customer_id );
		$tz  = wp_timezone();
		$ts  = strtotime( $b->starts_at . ' UTC' );
		$set = Util::settings();
		return [
			'business' => '' !== $set['business_name'] ? $set['business_name'] : get_bloginfo( 'name' ),
			'first'    => $c->first_name ?? '',
			'customer' => trim( ( $c->first_name ?? '' ) . ' ' . ( $c->last_name ?? '' ) ),
			'email'    => $c->email ?? '',
			'phone'    => $c->phone ?? '',
			'service'  => $s->name ?? '',
			'staff'    => $m->name ?? '',
			'date'     => wp_date( get_option( 'date_format' ), $ts, $tz ),
			'time'     => wp_date( get_option( 'time_format' ), $ts, $tz ),
			'number'   => $b->number,
			'price'    => (float) $b->price > 0 ? Util::price( $b->price ) : '',
			'notes'    => (string) $b->notes,
			'status'   => Util::statuses()[ $b->status ] ?? $b->status,
			'admin'    => admin_url( 'admin.php?page=bwlite-bookings&view=detail&id=' . (int) $b->id ),
		];
	}

	/**
	 * Lines describing the appointment.
	 *
	 * @param array $v Vars.
	 * @return string[]
	 */
	private static function summary( array $v ) {
		$lines = [
			/* translators: %s: service name */
			sprintf( __( 'Service: %s', 'bookwhip-booking' ), $v['service'] ),
			/* translators: 1: date, 2: time */
			sprintf( __( 'When: %1$s at %2$s', 'bookwhip-booking' ), $v['date'], $v['time'] ),
		];
		if ( $v['staff'] ) {
			/* translators: %s: staff name */
			$lines[] = sprintf( __( 'With: %s', 'bookwhip-booking' ), $v['staff'] );
		}
		if ( $v['price'] ) {
			/* translators: %s: price */
			$lines[] = sprintf( __( 'Price: %s', 'bookwhip-booking' ), $v['price'] );
		}
		/* translators: %s: booking number */
		$lines[] = sprintf( __( 'Booking number: %s', 'bookwhip-booking' ), $v['number'] );
		return $lines;
	}

	/**
	 * Customer email.
	 *
	 * @param string $type received|confirmed|cancelled.
	 * @param object $b    Booking.
	 * @param array  $v    Vars.
	 */
	private static function customer_mail( $type, $b, array $v ) {
		if ( ! is_email( $v['email'] ) ) {
			return;
		}
		/* translators: %s: customer first name */
		$hi = sprintf( __( 'Hi %s,', 'bookwhip-booking' ), $v['first'] );
		if ( 'confirmed' === $type ) {
			/* translators: 1: service, 2: date */
			$subject = sprintf( __( 'Your booking is confirmed: %1$s, %2$s', 'bookwhip-booking' ), $v['service'], $v['date'] );
			$intro   = __( 'Your booking is confirmed. We look forward to seeing you.', 'bookwhip-booking' );
			$outro   = __( 'A calendar file is attached. Need to change something? Just reply to this email.', 'bookwhip-booking' );
		} elseif ( 'cancelled' === $type ) {
			/* translators: 1: service, 2: date */
			$subject = sprintf( __( 'Your booking was cancelled: %1$s, %2$s', 'bookwhip-booking' ), $v['service'], $v['date'] );
			$intro   = __( 'Your booking was cancelled.', 'bookwhip-booking' );
			$book    = get_permalink( (int) get_option( 'bwlite_page_book' ) );
			/* translators: %s: booking page URL */
			$outro = $book ? sprintf( __( 'You can book again any time: %s', 'bookwhip-booking' ), $book ) : '';
		} else {
			/* translators: 1: service, 2: date */
			$subject = sprintf( __( 'We received your booking: %1$s, %2$s', 'bookwhip-booking' ), $v['service'], $v['date'] );
			$intro   = __( 'Thank you for your booking request. We will confirm it shortly.', 'bookwhip-booking' );
			$outro   = __( 'Need to change something? Just reply to this email.', 'bookwhip-booking' );
		}
		$body  = $hi . "\n\n" . $intro . "\n\n" . implode( "\n", self::summary( $v ) ) . "\n\n" . $outro . "\n\n" . $v['business'];
		/* The calendar file is attached from memory (PHPMailer string attachment) — nothing is written to disk. */
		$attach = null;
		if ( 'confirmed' === $type ) {
			$ics    = self::ics( $b, $v );
			$attach = function ( $mailer ) use ( $ics ) {
				$mailer->addStringAttachment( $ics, 'booking.ics', 'base64', 'text/calendar' );
			};
			add_action( 'phpmailer_init', $attach );
		}
		$admin   = Util::settings()['admin_email'];
		$headers = [ 'Content-Type: text/html; charset=UTF-8' ];
		if ( is_email( $admin ) ) {
			$headers[] = 'Reply-To: ' . $admin;
		}
		wp_mail( $v['email'], $subject, self::html( $subject, $body, $v['business'] ), $headers );
		if ( $attach ) {
			remove_action( 'phpmailer_init', $attach );
		}
	}

	/**
	 * Business email: new booking.
	 *
	 * @param array $v Vars.
	 */
	private static function admin_mail( array $v ) {
		$to = Util::settings()['admin_email'];
		if ( ! is_email( $to ) ) {
			return;
		}
		/* translators: 1: service, 2: date, 3: time */
		$subject = sprintf( __( 'New booking: %1$s, %2$s %3$s', 'bookwhip-booking' ), $v['service'], $v['date'], $v['time'] );
		$lines   = self::summary( $v );
		/* translators: 1: name, 2: email, 3: phone */
		$lines[] = sprintf( __( 'Customer: %1$s · %2$s · %3$s', 'bookwhip-booking' ), $v['customer'], $v['email'], $v['phone'] );
		/* translators: %s: status */
		$lines[] = sprintf( __( 'Status: %s', 'bookwhip-booking' ), $v['status'] );
		if ( '' !== $v['notes'] ) {
			/* translators: %s: customer notes */
			$lines[] = sprintf( __( 'Notes: %s', 'bookwhip-booking' ), $v['notes'] );
		}
		$headers = [ 'Content-Type: text/html; charset=UTF-8' ];
		if ( is_email( $v['email'] ) ) {
			$headers[] = 'Reply-To: ' . $v['email'];
		}
		/* translators: %s: admin URL */
		$body = implode( "\n", $lines ) . "\n\n" . sprintf( __( 'Open the booking: %s', 'bookwhip-booking' ), $v['admin'] );
		wp_mail( $to, $subject, self::html( $subject, $body, $v['business'] ), $headers );
	}

	/**
	 * Simple HTML email.
	 *
	 * @param string $title    Title.
	 * @param string $text     Plain body (links made clickable).
	 * @param string $business Business name.
	 * @return string
	 */
	public static function html( $title, $text, $business ) {
		$body = make_clickable( nl2br( esc_html( $text ) ) );
		$name = esc_html( $business );
		return '<!doctype html><html><body style="margin:0;background:#f1f5f9;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#334155">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:28px 12px"><tr><td align="center">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0">'
			. '<tr><td style="background:#4f46e5;padding:20px 28px;color:#fff;font-size:18px;font-weight:700">' . $name . '</td></tr>'
			. '<tr><td style="padding:28px;font-size:15px;line-height:1.6"><h1 style="margin:0 0 16px;font-size:20px;line-height:1.3;color:#0f172a">' . esc_html( $title ) . '</h1>' . $body . '</td></tr>'
			. '</table></td></tr></table></body></html>';
	}

	/**
	 * iCalendar event for a booking.
	 *
	 * @param object $b Booking.
	 * @param array  $v Vars.
	 * @return string
	 */
	public static function ics( $b, array $v ) {
		$esc = function ( $s ) {
			return str_replace( [ '\\', ';', ',', "\n" ], [ '\\\\', '\;', '\,', '\n' ], (string) $s );
		};
		$f   = function ( $d ) {
			return gmdate( 'Ymd\THis\Z', strtotime( $d . ' UTC' ) );
		};
		$uid = 'booking-' . (int) $b->id . '@' . wp_parse_url( home_url(), PHP_URL_HOST );
		return "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//BookWhip Booking//EN\r\nMETHOD:PUBLISH\r\nBEGIN:VEVENT\r\nUID:" . $uid
			. "\r\nDTSTAMP:" . gmdate( 'Ymd\THis\Z' ) . "\r\nDTSTART:" . $f( $b->starts_at ) . "\r\nDTEND:" . $f( $b->ends_at )
			. "\r\nSUMMARY:" . $esc( $v['service'] . ' — ' . $v['business'] ) . "\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
	}
}
