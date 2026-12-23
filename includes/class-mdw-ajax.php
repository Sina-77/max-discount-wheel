<?php
/**
 * AJAX endpoint that decides the spin result on the server.
 *
 * @package MaxDiscountWheel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles the spin request, coupon creation and email sending.
 */
class MDWheel_Ajax {

	/**
	 * Nonce action.
	 */
	const NONCE_ACTION = 'mdwheel_spin';

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_ajax_mdwheel_spin', array( $this, 'spin' ) );
		add_action( 'wp_ajax_nopriv_mdwheel_spin', array( $this, 'spin' ) );
	}

	/**
	 * Handles the spin request.
	 *
	 * @return void
	 */
	public function spin() {
		if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'نشست شما منقضی شده است. لطفاً صفحه را دوباره بارگذاری کنید و تلاش کنید.', 'max-discount-wheel' ) ),
				403
			);
		}

		$settings = MDWheel_Settings::all();

		if ( empty( $settings['enabled'] ) ) {
			wp_send_json_error( array( 'message' => __( 'گردونه تخفیف در حال حاضر غیرفعال است.', 'max-discount-wheel' ) ), 403 );
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'فروشگاه در حال حاضر در دسترس نیست.', 'max-discount-wheel' ) ), 503 );
		}

		// Honeypot: bots fill every field.
		$honeypot = isset( $_POST['mdwheel_hp'] ) ? sanitize_text_field( wp_unslash( $_POST['mdwheel_hp'] ) ) : '';
		if ( '' !== $honeypot ) {
			wp_send_json_error( array( 'message' => __( 'درخواست شما پردازش نشد.', 'max-discount-wheel' ) ), 400 );
		}

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'لطفاً یک آدرس ایمیل معتبر وارد کنید.', 'max-discount-wheel' ) ), 400 );
		}

		$ip_check = $this->check_rate_limit( $email );
		if ( is_wp_error( $ip_check ) ) {
			wp_send_json_error( array( 'message' => $ip_check->get_error_message() ), 429 );
		}

		$result = $this->pick_segment( $settings );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
		}

		$sections = $settings['sections'];
		$index    = $result['index'];
		$section  = $sections[ $index ];
		$is_win   = ! empty( $result['win'] );

		$entry = array(
			'email'         => $email,
			'section_index' => $index,
			'section_label' => $section['label'],
			'status'        => $is_win ? 'won' : 'lost',
			'ip_hash'       => $this->ip_hash(),
			'user_agent'    => isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : '',
		);

		$coupon      = array();
		$email_sent  = false;
		$amount_text = '';

		if ( $is_win ) {
			$coupon = MDWheel_Coupon::create( $email, $section['type'], $section['amount'] );

			if ( is_wp_error( $coupon ) ) {
				MDWheel_Entries::insert( $entry );

				wp_send_json_error(
					array( 'message' => __( 'متأسفیم، کوپن ساخته نشد. لطفاً با فروشگاه تماس بگیرید.', 'max-discount-wheel' ) ),
					500
				);
			}

			$entry['coupon_code']    = $coupon['code'];
			$entry['coupon_id']      = $coupon['id'];
			$entry['discount_type']  = $coupon['type'];
			$entry['amount']         = $coupon['amount'];
			$entry['amount_display'] = $coupon['amount_display'];

			$amount_text = $coupon['amount_display'];

			$email_sent = MDWheel_Mailer::send(
				array(
					'to'             => $email,
					'coupon'         => $coupon['code'],
					'amount_display' => $coupon['amount_display'],
					'expires'        => $coupon['expires'],
					'expiry_days'    => (int) $settings['expiry_days'],
				)
			);
		}

		MDWheel_Entries::insert( $entry );

		$expires     = $is_win ? (int) $coupon['expires'] : 0;
		$expiry_date = $expires > 0 ? wp_date( (string) get_option( 'date_format' ), $expires ) : '';

		$message = $is_win ? $settings['win_message'] : $settings['lose_message'];
		$message = str_replace( array( '{amount}', '{label}' ), array( $amount_text, $section['label'] ), (string) $message );

		$response = array(
			'status'         => $is_win ? 'win' : 'lose',
			'index'          => $index,
			'label'          => $section['label'],
			'message'        => wp_strip_all_tags( $message ),
			'coupon'         => $is_win ? $coupon['code'] : '',
			'amount'         => $is_win ? $coupon['amount_display'] : '',
			'expiry_date'    => $expiry_date,
			'expiry_days'    => (int) $settings['expiry_days'],
			'email'          => $email,
			'email_sent'     => $email_sent,
			'email_failed'   => $is_win && ! $email_sent
				/* translators: %s: email address. */
				? sprintf( __( 'کوپن ساخته شد اما ارسال ایمیل به %s ممکن نشد. لطفاً کد زیر را کپی کنید.', 'max-discount-wheel' ), $email )
				: '',
		);

		/**
		 * Filters the AJAX response returned to the wheel.
		 *
		 * @param array<string,mixed> $response Response data.
		 * @param array<string,mixed> $entry    Stored entry data.
		 */
		$response = apply_filters( 'mdwheel_spin_response', $response, $entry );

		wp_send_json_success( $response );
	}

	/**
	 * Picks a winning or losing segment using the global win chance and weights.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return array<string,mixed>|WP_Error
	 */
	private function pick_segment( array $settings ) {
		$sections = $settings['sections'];
		$wins     = array();
		$loses    = array();

		foreach ( $sections as $index => $section ) {
			$is_blank = ( 'none' === $section['type'] || (float) $section['amount'] <= 0 );
			if ( $is_blank ) {
				$loses[ $index ] = max( 1, (int) $section['weight'] );
			} else {
				$wins[ $index ] = max( 1, (int) $section['weight'] );
			}
		}

		if ( empty( $wins ) && empty( $loses ) ) {
			return new WP_Error( 'mdw_no_sections', __( 'هیچ بخشی برای گردونه تنظیم نشده است.', 'max-discount-wheel' ) );
		}

		$probability = (float) $settings['win_probability'];
		$is_win      = wp_rand( 1, 10000 ) <= (int) round( $probability * 100 );

		// Without a blank segment every spin has to be a win.
		if ( empty( $loses ) ) {
			$is_win = true;
		}
		if ( empty( $wins ) ) {
			$is_win = false;
		}

		$pool = $is_win ? $wins : $loses;

		return array(
			'win'   => $is_win,
			'index' => $this->weighted_pick( $pool ),
		);
	}

	/**
	 * Weighted random pick from index => weight pairs.
	 *
	 * @param array<int,int> $pool Indexed weights.
	 * @return int
	 */
	private function weighted_pick( array $pool ) {
		$total = array_sum( $pool );
		$roll  = wp_rand( 1, max( 1, (int) $total ) );
		$sum   = 0;

		foreach ( $pool as $index => $weight ) {
			$sum += (int) $weight;
			if ( $roll <= $sum ) {
				return (int) $index;
			}
		}

		$keys = array_keys( $pool );

		return (int) end( $keys );
	}

	/**
	 * Limits spins per IP address and per email address.
	 *
	 * @param string $email Email address.
	 * @return true|WP_Error
	 */
	private function check_rate_limit( $email ) {
		$ip_key    = 'mdwheel_rl_' . md5( $this->ip_hash() );
		$email_key = 'mdwheel_em_' . md5( strtolower( $email ) );

		$hits = (int) get_transient( $ip_key );
		if ( $hits >= 8 ) {
			return new WP_Error(
				'mdw_rate_limited',
				__( 'تعداد چرخش از اتصال شما زیاد بوده است. لطفاً چند دقیقه دیگر دوباره تلاش کنید.', 'max-discount-wheel' )
			);
		}

		if ( get_transient( $email_key ) ) {
			return new WP_Error(
				'mdw_email_rate_limited',
				__( 'لطفاً کمی صبر کنید و سپس با این ایمیل دوباره بچرخانید.', 'max-discount-wheel' )
			);
		}

		set_transient( $ip_key, $hits + 1, 10 * MINUTE_IN_SECONDS );
		set_transient( $email_key, 1, 30 );

		return true;
	}

	/**
	 * Hashed client IP, so no raw addresses are stored.
	 *
	 * @return string
	 */
	private function ip_hash() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';

		return hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
	}
}
