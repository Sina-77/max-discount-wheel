<?php
/**
 * Plugin settings storage, defaults and sanitization.
 *
 * @package MaxDiscountWheel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings helper.
 */
class MDWheel_Settings {

	/**
	 * Option name holding every setting.
	 */
	const OPTION = 'mdwheel_settings';

	/**
	 * Colors used when a section color is missing or invalid.
	 *
	 * @var string[]
	 */
	const PALETTE = array( '#ff6b6b', '#f7b731', '#4b7bec', '#20bf6b', '#8854d0', '#eb3b5a', '#0fb9b1', '#fa8231', '#778ca3', '#3867d6', '#b71540', '#e58e26' );

	/**
	 * Default wheel sections.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function default_sections() {
		return array(
			array(
				'label'  => __( '۱۰٪ تخفیف', 'max-discount-wheel' ),
				'type'   => 'percent',
				'amount' => 10,
				'color'  => '#ff6b6b',
				'weight' => 12,
			),
			array(
				'label'  => __( '۱۵٪ تخفیف', 'max-discount-wheel' ),
				'type'   => 'percent',
				'amount' => 15,
				'color'  => '#f7b731',
				'weight' => 6,
			),
			array(
				'label'  => __( '۵٪ تخفیف', 'max-discount-wheel' ),
				'type'   => 'percent',
				'amount' => 5,
				'color'  => '#4b7bec',
				'weight' => 22,
			),
			array(
				'label'  => __( '۲۰ دلار تخفیف', 'max-discount-wheel' ),
				'type'   => 'fixed',
				'amount' => 20,
				'color'  => '#20bf6b',
				'weight' => 3,
			),
			array(
				'label'  => __( '۲۵٪ تخفیف', 'max-discount-wheel' ),
				'type'   => 'percent',
				'amount' => 25,
				'color'  => '#8854d0',
				'weight' => 1,
			),
			array(
				'label'  => __( 'دوباره تلاش کن', 'max-discount-wheel' ),
				'type'   => 'none',
				'amount' => 0,
				'color'  => '#636e72',
				'weight' => 30,
			),
			array(
				'label'  => __( 'دفعه بعد', 'max-discount-wheel' ),
				'type'   => 'none',
				'amount' => 0,
				'color'  => '#2d3436',
				'weight' => 26,
			),
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			// General.
			'enabled'          => 1,
			'delete_data'      => 0,

			// Wheel.
			'win_probability'  => 60,
			'sections'         => self::default_sections(),

			// Coupon.
			'coupon_prefix'    => 'MAX',
			'coupon_length'    => 6,
			'expiry_days'      => 7,
			'min_spend'        => 0,
			'single_use'       => 1,
			'restrict_email'   => 1,

			// Display.
			'trigger'          => 'delay',
			'delay_seconds'    => 6,
			'logo_url'         => '',
			'title'            => __( 'گردونه را بچرخان و برنده تخفیف شو!', 'max-discount-wheel' ),
			'description'      => __( 'ایمیل خود را وارد کنید، گردونه را بچرخانید و کد کوپن را فوراً دریافت کنید.', 'max-discount-wheel' ),
			'button_text'      => __( 'چرخاندن گردونه', 'max-discount-wheel' ),
			'win_message'      => __( 'تبریک! شما {amount} تخفیف بردید.', 'max-discount-wheel' ),
			'lose_message'     => __( 'نزدیک بود! این بار جایزه‌ای نبود. ممنون که بازی کردید.', 'max-discount-wheel' ),
			'already_spun'     => __( 'شما قبلاً گردونه را چرخانده‌اید. به‌زودی سر بزنید!', 'max-discount-wheel' ),
			'email_note'       => __( 'از ایمیل شما فقط برای ارسال این کوپن استفاده می‌کنیم. هرگز ایمیل تبلیغاتی ناخواسته نمی‌فرستیم.', 'max-discount-wheel' ),
			'color_primary'    => '#8854d0',
			'color_accent'     => '#f7b731',
			'color_text'       => '#ffffff',
			'overlay_opacity'  => 70,
			'once_per_visit'   => 1,
			'cookie_days'      => 30,
			'disable_mobile'   => 0,
			'hide_cart'        => 1,

			// Email.
			'email_enabled'    => 1,
			'email_subject'    => __( 'کوپن {store_name} شما: {coupon}', 'max-discount-wheel' ),
			'email_body'       => __( "سلام،\n\nاز اینکه گردونه {store_name} را چرخاندید سپاسگزاریم!\n\nکد کوپن شما: {coupon}\nمقدار تخفیف: {amount}\nاعتبار: {expiry_days} روز (تا {expiry_date}).\n\nبرای استفاده در تسویه حساب: {site_url}\n\nبه امید دیدار!", 'max-discount-wheel' ),
			'email_from_name'  => '',
			'email_from_email' => '',
			'test_email'       => '',
		);
	}

	/**
	 * Returns every setting merged with defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$all   = wp_parse_args( $saved, self::defaults() );

		if ( empty( $all['sections'] ) || ! is_array( $all['sections'] ) ) {
			$all['sections'] = self::default_sections();
		}

		return $all;
	}

	/**
	 * Returns one setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Saves a full settings array after sanitizing it.
	 *
	 * @param array<string,mixed> $input Raw input.
	 * @return array<string,mixed> Sanitized settings.
	 */
	public static function update( array $input ) {
		$clean = self::sanitize( $input );
		update_option( self::OPTION, $clean );

		return $clean;
	}

	/**
	 * Sanitizes the complete settings array.
	 *
	 * @param array<string,mixed> $input Raw input.
	 * @return array<string,mixed>
	 */
	public static function sanitize( array $input ) {
		$d   = self::defaults();
		$out = array();

		$out['enabled']     = empty( $input['enabled'] ) ? 0 : 1;
		$out['delete_data'] = empty( $input['delete_data'] ) ? 0 : 1;

		$out['win_probability'] = isset( $input['win_probability'] ) ? self::clamp( (float) $input['win_probability'], 0, 100 ) : $d['win_probability'];
		$out['sections']        = self::sanitize_sections( isset( $input['sections'] ) ? (array) $input['sections'] : array() );

		$prefix                    = isset( $input['coupon_prefix'] ) ? strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $input['coupon_prefix'] ) ) : $d['coupon_prefix'];
		$out['coupon_prefix']      = '' === $prefix ? $d['coupon_prefix'] : substr( $prefix, 0, 12 );
		$out['coupon_length']      = isset( $input['coupon_length'] ) ? (int) self::clamp( (int) $input['coupon_length'], 4, 20 ) : $d['coupon_length'];
		$out['expiry_days']        = isset( $input['expiry_days'] ) ? (int) self::clamp( (int) $input['expiry_days'], 0, 3650 ) : $d['expiry_days'];
		$out['min_spend']          = isset( $input['min_spend'] ) ? round( max( 0, (float) $input['min_spend'] ), 2 ) : $d['min_spend'];
		$out['single_use']         = empty( $input['single_use'] ) ? 0 : 1;
		$out['restrict_email']     = empty( $input['restrict_email'] ) ? 0 : 1;

		$triggers        = array( 'delay', 'exit', 'button' );
		$trigger         = isset( $input['trigger'] ) ? sanitize_key( $input['trigger'] ) : $d['trigger'];
		$out['trigger']  = in_array( $trigger, $triggers, true ) ? $trigger : $d['trigger'];

		$out['delay_seconds'] = isset( $input['delay_seconds'] ) ? (int) self::clamp( (int) $input['delay_seconds'], 0, 300 ) : $d['delay_seconds'];
		$out['logo_url']      = isset( $input['logo_url'] ) ? esc_url_raw( trim( (string) $input['logo_url'] ) ) : '';

		$out['title']        = isset( $input['title'] ) ? sanitize_text_field( $input['title'] ) : $d['title'];
		$out['description']  = isset( $input['description'] ) ? wp_kses_post( $input['description'] ) : $d['description'];
		$out['button_text']  = isset( $input['button_text'] ) ? sanitize_text_field( $input['button_text'] ) : $d['button_text'];
		$out['win_message']  = isset( $input['win_message'] ) ? wp_kses_post( $input['win_message'] ) : $d['win_message'];
		$out['lose_message'] = isset( $input['lose_message'] ) ? wp_kses_post( $input['lose_message'] ) : $d['lose_message'];
		$out['already_spun'] = isset( $input['already_spun'] ) ? sanitize_text_field( $input['already_spun'] ) : $d['already_spun'];
		$out['email_note']   = isset( $input['email_note'] ) ? sanitize_text_field( $input['email_note'] ) : $d['email_note'];

		$out['color_primary']   = self::hex( isset( $input['color_primary'] ) ? $input['color_primary'] : '', $d['color_primary'] );
		$out['color_accent']    = self::hex( isset( $input['color_accent'] ) ? $input['color_accent'] : '', $d['color_accent'] );
		$out['color_text']      = self::hex( isset( $input['color_text'] ) ? $input['color_text'] : '', $d['color_text'] );
		$out['overlay_opacity'] = isset( $input['overlay_opacity'] ) ? (int) self::clamp( (int) $input['overlay_opacity'], 0, 100 ) : $d['overlay_opacity'];
		$out['once_per_visit']  = empty( $input['once_per_visit'] ) ? 0 : 1;
		$out['cookie_days']     = isset( $input['cookie_days'] ) ? (int) self::clamp( (int) $input['cookie_days'], 0, 365 ) : $d['cookie_days'];
		$out['disable_mobile']  = empty( $input['disable_mobile'] ) ? 0 : 1;
		$out['hide_cart']       = empty( $input['hide_cart'] ) ? 0 : 1;

		$out['email_enabled']    = empty( $input['email_enabled'] ) ? 0 : 1;
		$out['email_subject']    = isset( $input['email_subject'] ) ? sanitize_text_field( $input['email_subject'] ) : $d['email_subject'];
		$out['email_body']       = isset( $input['email_body'] ) ? wp_kses_post( $input['email_body'] ) : $d['email_body'];
		$out['email_from_name']  = isset( $input['email_from_name'] ) ? sanitize_text_field( $input['email_from_name'] ) : '';
		$out['email_from_email'] = isset( $input['email_from_email'] ) ? sanitize_email( $input['email_from_email'] ) : '';
		$out['test_email']       = isset( $input['test_email'] ) ? sanitize_email( $input['test_email'] ) : '';

		if ( '' === trim( wp_strip_all_tags( (string) $out['email_subject'] ) ) ) {
			$out['email_subject'] = $d['email_subject'];
		}

		return $out;
	}

	/**
	 * Sanitizes the section repeater.
	 *
	 * @param array<int,mixed> $sections Raw sections.
	 * @return array<int,array<string,mixed>>
	 */
	public static function sanitize_sections( array $sections ) {
		$clean = array();
		$types = array( 'percent', 'fixed', 'none' );
		$i     = 0;

		foreach ( $sections as $section ) {
			if ( count( $clean ) >= 12 ) {
				break;
			}

			if ( ! is_array( $section ) ) {
				continue;
			}

			$label = isset( $section['label'] ) ? sanitize_text_field( $section['label'] ) : '';
			if ( '' === $label ) {
				continue;
			}

			$type = isset( $section['type'] ) ? sanitize_key( $section['type'] ) : 'percent';
			if ( ! in_array( $type, $types, true ) ) {
				$type = 'percent';
			}

			$amount = isset( $section['amount'] ) ? (float) $section['amount'] : 0;
			$amount = 'percent' === $type ? self::clamp( $amount, 0, 100 ) : max( 0, round( $amount, 2 ) );
			if ( 'none' === $type ) {
				$amount = 0;
			}

			$weight = isset( $section['weight'] ) ? (int) $section['weight'] : 10;
			$weight = (int) self::clamp( $weight, 1, 1000 );

			$fallback = self::PALETTE[ $i % count( self::PALETTE ) ];

			$clean[] = array(
				'label'  => $label,
				'type'   => $type,
				'amount' => $amount,
				'color'  => self::hex( isset( $section['color'] ) ? $section['color'] : '', $fallback ),
				'weight' => $weight,
			);

			++$i;
		}

		if ( empty( $clean ) ) {
			return self::default_sections();
		}

		return $clean;
	}

	/**
	 * Validates a hex color.
	 *
	 * @param mixed  $color    Raw color.
	 * @param string $fallback Fallback color.
	 * @return string
	 */
	public static function hex( $color, $fallback ) {
		$color = sanitize_hex_color( is_string( $color ) ? $color : '' );

		return $color ? $color : $fallback;
	}

	/**
	 * Clamps a number into a range.
	 *
	 * @param float $value Value.
	 * @param float $min   Minimum.
	 * @param float $max   Maximum.
	 * @return float
	 */
	public static function clamp( $value, $min, $max ) {
		return max( $min, min( $max, $value ) );
	}
}
