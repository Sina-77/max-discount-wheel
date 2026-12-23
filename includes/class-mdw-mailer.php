<?php
/**
 * Coupon emails, placeholders and test sending.
 *
 * @package MaxDiscountWheel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sends coupon emails.
 */
class MDWheel_Mailer {

	/**
	 * Placeholder keys documented in the admin panel.
	 *
	 * @var string[]
	 */
	const PLACEHOLDERS = array( '{coupon}', '{amount}', '{expiry_days}', '{expiry_date}', '{store_name}', '{site_url}' );

	/**
	 * Sends the coupon email.
	 *
	 * @param array<string,mixed> $args  {
	 *     @type string $to             Recipient email.
	 *     @type string $coupon         Coupon code.
	 *     @type string $amount_display Formatted discount amount.
	 *     @type int    $expires        Expiry timestamp (0 for none).
	 * }
	 * @param bool                $force Send even when coupon emails are disabled (test emails).
	 * @return bool
	 */
	public static function send( array $args, $force = false ) {
		$settings = MDWheel_Settings::all();

		if ( empty( $settings['email_enabled'] ) && ! $force ) {
			return false;
		}

		$args = wp_parse_args(
			$args,
			array(
				'to'             => '',
				'coupon'         => '',
				'amount_display' => '',
				'expires'        => 0,
				'expiry_days'    => (int) $settings['expiry_days'],
			)
		);

		$to = sanitize_email( $args['to'] );
		if ( ! is_email( $to ) ) {
			return false;
		}

		$subject = self::replace_placeholders( $settings['email_subject'], $args );
		$body    = self::replace_placeholders( $settings['email_body'], $args );

		$html = self::wrap_html( $body );

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . self::from_header( $settings ),
		);

		/**
		 * Filters the coupon email headers.
		 *
		 * @param string[]            $headers Email headers.
		 * @param array<string,mixed> $args    Email arguments.
		 */
		$headers = apply_filters( 'mdwheel_email_headers', $headers, $args );

		$from_email = ! empty( $settings['email_from_email'] ) ? $settings['email_from_email'] : '';
		$from_name  = ! empty( $settings['email_from_name'] ) ? $settings['email_from_name'] : '';

		$set_from_email = static function () use ( $from_email ) {
			return $from_email;
		};
		$set_from_name  = static function () use ( $from_name ) {
			return $from_name;
		};

		if ( $from_email ) {
			add_filter( 'wp_mail_from', $set_from_email, 99 );
		}
		if ( $from_name ) {
			add_filter( 'wp_mail_from_name', $set_from_name, 99 );
		}

		$sent = wp_mail( $to, $subject, $html, $headers );

		if ( $from_email ) {
			remove_filter( 'wp_mail_from', $set_from_email, 99 );
		}
		if ( $from_name ) {
			remove_filter( 'wp_mail_from_name', $set_from_name, 99 );
		}

		return (bool) $sent;
	}

	/**
	 * Sends a test email with sample data.
	 *
	 * @param string $to Recipient.
	 * @return bool
	 */
	public static function send_test( $to ) {
		$settings = MDWheel_Settings::all();
		$days     = (int) $settings['expiry_days'];

		return self::send(
			array(
				'to'             => $to,
				'coupon'         => 'TEST-1234',
				'amount_display' => MDWheel_Coupon::format_amount( 'percent', 10 ),
				'expires'        => $days > 0 ? time() + ( $days * DAY_IN_SECONDS ) : 0,
				'expiry_days'    => $days,
			),
			true
		);
	}

	/**
	 * Replaces the supported placeholders.
	 *
	 * @param string              $text Text with placeholders.
	 * @param array<string,mixed> $args Email arguments.
	 * @return string
	 */
	public static function replace_placeholders( $text, array $args ) {
		$settings    = MDWheel_Settings::all();
		$expires     = isset( $args['expires'] ) ? (int) $args['expires'] : 0;
		$expiry_days = isset( $args['expiry_days'] ) ? (int) $args['expiry_days'] : (int) $settings['expiry_days'];

		$expiry_date = $expires > 0
			? wp_date( (string) get_option( 'date_format' ), $expires )
			: __( 'بدون تاریخ انقضا', 'max-discount-wheel' );

		$replacements = array(
			'{coupon}'      => isset( $args['coupon'] ) ? (string) $args['coupon'] : '',
			'{amount}'      => isset( $args['amount_display'] ) ? (string) $args['amount_display'] : '',
			'{expiry_days}' => (string) $expiry_days,
			'{expiry_date}' => $expiry_date,
			'{store_name}'  => wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ),
			'{site_url}'    => home_url( '/' ),
		);

		return str_replace( array_keys( $replacements ), array_values( $replacements ), (string) $text );
	}

	/**
	 * Builds the From header value.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return string
	 */
	private static function from_header( array $settings ) {
		$name  = ! empty( $settings['email_from_name'] ) ? $settings['email_from_name'] : wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		$email = ! empty( $settings['email_from_email'] ) ? $settings['email_from_email'] : (string) get_option( 'admin_email' );

		return sprintf( '%1$s <%2$s>', $name, $email );
	}

	/**
	 * Wraps the plain message into a simple responsive HTML email.
	 *
	 * @param string $body Message body.
	 * @return string
	 */
	private static function wrap_html( $body ) {
		$body = wpautop( wp_kses_post( $body ) );

		return '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>' .
			'<body style="margin:0;padding:24px 12px;background:#f4f4f6;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#1f1f25;">' .
			'<div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:14px;padding:28px;font-size:15px;line-height:1.7;">' .
			$body .
			'</div></body></html>';
	}
}
