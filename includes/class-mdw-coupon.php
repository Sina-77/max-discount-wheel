<?php
/**
 * WooCommerce coupon creation.
 *
 * @package MaxDiscountWheel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Creates real WooCommerce coupons for winning spins.
 */
class MDWheel_Coupon {

	/**
	 * Creates a single-use coupon for a winner.
	 *
	 * @param string $email  Winner email address.
	 * @param string $type   Segment type: percent or fixed.
	 * @param float  $amount Discount amount.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function create( $email, $type, $amount ) {
		if ( ! class_exists( 'WC_Coupon' ) ) {
			return new WP_Error( 'mdw_no_woocommerce', __( 'ووکامرس فعال نیست.', 'max-discount-wheel' ) );
		}

		$settings = MDWheel_Settings::all();
		$type     = 'percent' === $type ? 'percent' : 'fixed_cart';
		$amount   = round( (float) $amount, 2 );

		if ( $amount <= 0 ) {
			return new WP_Error( 'mdw_zero_amount', __( 'مقدار تخفیف معتبر نیست.', 'max-discount-wheel' ) );
		}

		if ( 'percent' === $type && $amount > 100 ) {
			$amount = 100;
		}

		$code = self::generate_code( (string) $settings['coupon_prefix'], (int) $settings['coupon_length'] );
		if ( is_wp_error( $code ) ) {
			return $code;
		}

		$expires = 0;
		$days    = (int) $settings['expiry_days'];
		if ( $days > 0 ) {
			$expires = time() + ( $days * DAY_IN_SECONDS );
		}

		try {
			$coupon = new WC_Coupon();
			$coupon->set_code( $code );
			$coupon->set_discount_type( $type );
			$coupon->set_amount( $amount );

			if ( (float) $settings['min_spend'] > 0 ) {
				$coupon->set_minimum_amount( (float) $settings['min_spend'] );
			}

			if ( ! empty( $settings['single_use'] ) ) {
				$coupon->set_usage_limit( 1 );
				$coupon->set_usage_limit_per_user( 1 );
			}

			if ( $expires > 0 ) {
				$coupon->set_date_expires( $expires );
			}

			if ( ! empty( $settings['restrict_email'] ) ) {
				$coupon->set_email_restrictions( array( $email ) );
			}

			$coupon->set_description(
				sprintf(
					/* translators: 1: email address, 2: plugin name. */
					__( 'کوپن ساخته‌شده توسط %2$s برای %1$s پس از چرخاندن گردونه تخفیف.', 'max-discount-wheel' ),
					$email,
					'گردونه تخفیف مکس'
				)
			);

			$coupon->save();
			$coupon_id = $coupon->get_id();
		} catch ( Exception $e ) {
			return new WP_Error( 'mdw_coupon_failed', __( 'کوپن ساخته نشد.', 'max-discount-wheel' ) );
		}

		if ( ! $coupon_id ) {
			return new WP_Error( 'mdw_coupon_failed', __( 'کوپن ساخته نشد.', 'max-discount-wheel' ) );
		}

		return array(
			'id'             => (int) $coupon_id,
			'code'           => $code,
			'type'           => $type,
			'amount'         => $amount,
			'amount_display' => self::format_amount( $type, $amount ),
			'expires'        => $expires,
		);
	}

	/**
	 * Generates an unused coupon code.
	 *
	 * @param string $prefix Code prefix.
	 * @param int    $length Random part length.
	 * @return string|WP_Error
	 */
	public static function generate_code( $prefix, $length ) {
		$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		$max      = strlen( $alphabet ) - 1;
		$length   = max( 4, min( 20, (int) $length ) );
		$prefix   = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', $prefix ) );

		for ( $attempt = 0; $attempt < 15; $attempt++ ) {
			$random = '';
			for ( $i = 0; $i < $length; $i++ ) {
				$random .= $alphabet[ wp_rand( 0, $max ) ];
			}

			$code = ( '' !== $prefix ? $prefix . '-' : '' ) . $random;

			if ( function_exists( 'wc_get_coupon_id_by_code' ) ) {
				if ( ! wc_get_coupon_id_by_code( $code ) ) {
					return $code;
				}
			} else {
				return $code;
			}
		}

		return new WP_Error( 'mdw_code_failed', __( 'کد کوپن یکتا تولید نشد. لطفاً دوباره تلاش کنید.', 'max-discount-wheel' ) );
	}

	/**
	 * Human readable discount amount.
	 *
	 * @param string $type   percent or fixed_cart.
	 * @param float  $amount Amount.
	 * @return string
	 */
	public static function format_amount( $type, $amount ) {
		if ( 'percent' === $type ) {
			return number_format_i18n( (float) $amount, 0 ) . '%';
		}

		if ( function_exists( 'wc_price' ) ) {
			return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
		}

		return number_format_i18n( (float) $amount, 2 );
	}

	/**
	 * Returns the expiry timestamp for a coupon code.
	 *
	 * @param string $code Coupon code.
	 * @return int Unix timestamp, 0 when the coupon has no expiry.
	 */
	public static function expiry_for_code( $code ) {
		if ( ! function_exists( 'wc_get_coupon_id_by_code' ) ) {
			return 0;
		}

		$coupon_id = wc_get_coupon_id_by_code( $code );
		if ( ! $coupon_id ) {
			return 0;
		}

		$coupon = new WC_Coupon( $coupon_id );
		$date   = $coupon->get_date_expires();

		return $date ? $date->getTimestamp() : 0;
	}
}
