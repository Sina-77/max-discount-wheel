<?php
/**
 * Front-end widget rendering and assets.
 *
 * @package MaxDiscountWheel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the wheel on the storefront.
 */
class MDWheel_Frontend {

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_footer', array( $this, 'render' ), 50 );
	}

	/**
	 * Decides whether the wheel may be shown on the current request.
	 *
	 * @return bool
	 */
	public function should_display() {
		if ( is_admin() || ! MDWheel_Plugin::woocommerce_active() ) {
			return false;
		}

		$settings = MDWheel_Settings::all();

		if ( empty( $settings['enabled'] ) ) {
			return false;
		}

		if ( ! empty( $settings['disable_mobile'] ) && wp_is_mobile() ) {
			return false;
		}

		if ( ! empty( $settings['hide_cart'] ) && function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) {
			return false;
		}

		/**
		 * Filters whether the discount wheel is rendered.
		 *
		 * @param bool $display Display flag.
		 */
		return (bool) apply_filters( 'mdwheel_should_display', true );
	}

	/**
	 * Enqueues front-end assets.
	 *
	 * @return void
	 */
	public function assets() {
		if ( ! $this->should_display() ) {
			return;
		}

		$settings = MDWheel_Settings::all();

		wp_enqueue_style(
			'mdwheel-frontend',
			MDWheel_URL . 'assets/css/frontend.css',
			array(),
			MDWheel_VERSION
		);

		wp_enqueue_script(
			'mdwheel-frontend',
			MDWheel_URL . 'assets/js/frontend.js',
			array(),
			MDWheel_VERSION,
			true
		);

		$sections = array();
		foreach ( $settings['sections'] as $section ) {
			$sections[] = array(
				'label' => $section['label'],
				'color' => $section['color'],
			);
		}

		wp_localize_script(
			'mdwheel-frontend',
			'mdwWheel',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'nonce'         => wp_create_nonce( MDWheel_Ajax::NONCE_ACTION ),
				'sections'      => $sections,
				'trigger'       => $settings['trigger'],
				'delay'         => (int) $settings['delay_seconds'] * 1000,
				'oncePerVisit'  => (bool) $settings['once_per_visit'],
				'cookieDays'    => (int) $settings['cookie_days'],
				'alreadySpun'   => $settings['already_spun'],
				'colorPrimary'  => $settings['color_primary'],
				'colorAccent'   => $settings['color_accent'],
				'strings'       => array(
					'close'        => __( 'بستن', 'max-discount-wheel' ),
					'sending'      => __( 'در حال چرخش…', 'max-discount-wheel' ),
					'button'       => $settings['button_text'],
					'emailInvalid' => __( 'لطفاً یک آدرس ایمیل معتبر وارد کنید.', 'max-discount-wheel' ),
					'genericError' => __( 'مشکلی پیش آمد. لطفاً دوباره تلاش کنید.', 'max-discount-wheel' ),
					'copy'         => __( 'کپی کد', 'max-discount-wheel' ),
					'copied'       => __( 'کپی شد!', 'max-discount-wheel' ),
					'copyFailed'   => __( 'کپی نشد؛ لطفاً کد را دستی انتخاب کنید.', 'max-discount-wheel' ),
					'couponLabel'  => __( 'کد کوپن شما', 'max-discount-wheel' ),
					/* translators: %s: coupon expiry date. */
					'expiry'       => __( 'معتبر تا %s', 'max-discount-wheel' ),
					'noExpiry'     => __( 'بدون تاریخ انقضا', 'max-discount-wheel' ),
					'emailSent'    => __( 'کوپن به ایمیل شما نیز ارسال شد.', 'max-discount-wheel' ),
					'networkError' => __( 'خطای ارتباط. لطفاً دوباره تلاش کنید.', 'max-discount-wheel' ),
				),
			)
		);
	}

	/**
	 * Prints the modal markup in the footer.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! $this->should_display() ) {
			return;
		}

		$settings = MDWheel_Settings::all();

		include MDWheel_PATH . 'templates/wheel.php';
	}
}
