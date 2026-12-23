<?php
/**
 * Admin menu, settings screens, participants and CSV export.
 *
 * @package MaxDiscountWheel
 */

defined( 'ABSPATH' ) || exit;

require_once MDWheel_PATH . 'includes/class-mdw-admin-ui.php';

/**
 * Admin controller.
 */
class MDWheel_Admin {

	use MDWheel_Admin_UI;

	/**
	 * Capability required for every screen and action.
	 */
	const CAPABILITY = 'manage_woocommerce';

	/**
	 * Settings currently rendered.
	 *
	 * @var array<string,mixed>
	 */
	private $settings = array();

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_mdwheel_save_settings', array( $this, 'handle_save' ) );
		add_action( 'admin_post_mdwheel_resend', array( $this, 'handle_resend' ) );
		add_action( 'admin_post_mdwheel_export', array( $this, 'handle_export' ) );
	}

	/**
	 * Adds the WooCommerce submenu pages.
	 *
	 * @return void
	 */
	public function menu() {
		if ( ! MDWheel_Plugin::woocommerce_active() ) {
			return;
		}

		add_submenu_page(
			'woocommerce',
			__( 'گردونه تخفیف مکس', 'max-discount-wheel' ),
			__( 'گردونه تخفیف', 'max-discount-wheel' ),
			self::CAPABILITY,
			'mdwheel',
			array( $this, 'render_settings' )
		);

		add_submenu_page(
			'woocommerce',
			__( 'شرکت‌کنندگان گردونه', 'max-discount-wheel' ),
			__( 'شرکت‌کنندگان گردونه', 'max-discount-wheel' ),
			self::CAPABILITY,
			'mdwheel-entries',
			array( $this, 'render_entries' )
		);
	}

	/**
	 * Enqueues admin assets on plugin screens only.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'mdwheel' ) ) {
			return;
		}

		wp_enqueue_style( 'mdwheel-admin', MDWheel_URL . 'assets/css/admin.css', array(), MDWheel_VERSION );

		wp_enqueue_script( 'mdwheel-admin', MDWheel_URL . 'assets/js/admin.js', array(), MDWheel_VERSION, true );

		wp_localize_script(
			'mdwheel-admin',
			'mdwAdmin',
			array(
				'maxSections'  => 12,
				'i18n'         => array(
					'confirmRemove' => __( 'این بخش حذف شود؟', 'max-discount-wheel' ),
					'limitReached'  => __( 'حداکثر ۱۲ بخش می‌توانید اضافه کنید.', 'max-discount-wheel' ),
					'weightTotal'   => __( 'مجموع وزن', 'max-discount-wheel' ),
				),
			)
		);
	}

	/**
	 * Redirects back to a settings tab with a notice.
	 *
	 * @param string $notice Notice key.
	 * @param string $tab    Tab slug.
	 * @param array  $extra  Extra query args.
	 * @return void
	 */
	private function redirect_settings( $notice, $tab = 'general', $extra = array() ) {
		$url = add_query_arg(
			array_merge(
				array(
					'page'       => 'mdwheel',
					'tab'        => $tab,
					'mdw_notice' => $notice,
				),
				$extra
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Saves settings (and optionally sends a test email).
	 *
	 * @return void
	 */
	public function handle_save() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'شما اجازه تغییر این تنظیمات را ندارید.', 'max-discount-wheel' ), 403 );
		}

		check_admin_referer( 'mdwheel_save_settings', 'mdwheel_nonce' );

		$tab = isset( $_POST['mdw_tab'] ) ? sanitize_key( wp_unslash( $_POST['mdw_tab'] ) ) : 'general';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Every field is sanitized in MDWheel_Settings::sanitize().
		$raw = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array();

		$clean = MDWheel_Settings::update( $raw );

		if ( ! empty( $_POST['mdwheel_send_test'] ) ) {
			$to = isset( $raw['test_email'] ) ? sanitize_email( $raw['test_email'] ) : '';

			if ( ! is_email( $to ) ) {
				$this->redirect_settings( 'test_invalid', 'email' );
			}

			if ( MDWheel_Mailer::send_test( $to ) ) {
				$this->redirect_settings(
					'test_sent',
					'email',
					array(
						'mdw_email' => rawurlencode( $to ),
					)
				);
			}

			$this->redirect_settings( 'test_failed', 'email' );
		}

		$this->redirect_settings( 'saved', $tab );
	}

	/**
	 * Resends a coupon email to one participant.
	 *
	 * @return void
	 */
	public function handle_resend() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'شما اجازه انجام این کار را ندارید.', 'max-discount-wheel' ), 403 );
		}

		$entry_id = isset( $_GET['entry'] ) ? absint( wp_unslash( $_GET['entry'] ) ) : 0;
		check_admin_referer( 'mdwheel_resend_' . $entry_id );

		$entry = MDWheel_Entries::get( $entry_id );
		$base  = add_query_arg( array( 'page' => 'mdwheel-entries' ), admin_url( 'admin.php' ) );

		if ( ! $entry || '' === $entry['coupon_code'] ) {
			wp_safe_redirect( add_query_arg( 'mdw_notice', 'no_coupon', $base ) );
			exit;
		}

		if ( function_exists( 'wc_get_coupon_id_by_code' ) && ! wc_get_coupon_id_by_code( $entry['coupon_code'] ) ) {
			wp_safe_redirect( add_query_arg( 'mdw_notice', 'coupon_missing', $base ) );
			exit;
		}

		$sent = MDWheel_Mailer::send(
			array(
				'to'             => $entry['email'],
				'coupon'         => $entry['coupon_code'],
				'amount_display' => $entry['amount_display'],
				'expires'        => MDWheel_Coupon::expiry_for_code( $entry['coupon_code'] ),
				'expiry_days'    => (int) MDWheel_Settings::get( 'expiry_days' ),
			)
		);

		wp_safe_redirect( add_query_arg( 'mdw_notice', $sent ? 'resend_sent' : 'resend_failed', $base ) );
		exit;
	}

	/**
	 * Streams all participants as a CSV file with a UTF-8 BOM.
	 *
	 * @return void
	 */
	public function handle_export() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'شما اجازه خروجی گرفتن از شرکت‌کنندگان را ندارید.', 'max-discount-wheel' ), 403 );
		}

		check_admin_referer( 'mdwheel_export' );

		global $wpdb;

		$table  = MDWheel_Entries::table_name();
		$search = isset( $_POST['s'] ) ? sanitize_text_field( wp_unslash( $_POST['s'] ) ) : '';
		$where  = '';
		$args   = array();

		if ( '' !== $search ) {
			$like   = '%' . $wpdb->esc_like( $search ) . '%';
			$where  = ' WHERE ( email LIKE %s OR coupon_code LIKE %s OR section_label LIKE %s )';
			$args[] = $like;
			$args[] = $like;
			$args[] = $like;
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="max-discount-wheel-participants-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$output = fopen( 'php://output', 'w' );

		// UTF-8 BOM so Excel opens Persian and other non-ASCII text correctly.
		echo "\xEF\xBB\xBF";

		fputcsv(
			$output,
			array(
				__( 'ایمیل', 'max-discount-wheel' ),
				__( 'کوپن', 'max-discount-wheel' ),
				__( 'بخش', 'max-discount-wheel' ),
				__( 'نتیجه', 'max-discount-wheel' ),
				__( 'تخفیف', 'max-discount-wheel' ),
				__( 'مصرف‌شده', 'max-discount-wheel' ),
				__( 'تاریخ (UTC)', 'max-discount-wheel' ),
			),
			',',
			'"',
			''
		);

		$offset = 0;
		$batch  = 500;

		do {
			$query_args = array_merge( $args, array( $batch, $offset ) );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $where holds static SQL with prepared placeholders; arguments are merged at runtime.
			$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT email, coupon_code, section_label, status, amount_display, redeemed, created_at FROM {$table}{$where} ORDER BY id ASC LIMIT %d OFFSET %d", $query_args ), ARRAY_A );

			foreach ( $rows as $row ) {
				fputcsv(
					$output,
					array(
						$row['email'],
						$row['coupon_code'],
						$row['section_label'],
						'won' === $row['status'] ? __( 'برنده', 'max-discount-wheel' ) : __( 'بدون جایزه', 'max-discount-wheel' ),
						$row['amount_display'],
						! empty( $row['redeemed'] ) ? __( 'بله', 'max-discount-wheel' ) : __( 'خیر', 'max-discount-wheel' ),
						$row['created_at'],
					),
					',',
					'"',
					''
				);
			}

			$offset += $batch;
		} while ( count( $rows ) === $batch );

		exit;
	}

	/**
	 * Prints an admin notice based on the current query argument.
	 *
	 * @return void
	 */
	private function notices() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice flag.
		if ( ! isset( $_GET['mdw_notice'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice flag.
		$notice = sanitize_key( wp_unslash( $_GET['mdw_notice'] ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only value, sanitized on this line.
		$email = isset( $_GET['mdw_email'] ) ? sanitize_email( rawurldecode( wp_unslash( $_GET['mdw_email'] ) ) ) : '';

		$messages = array(
			'saved'          => array( 'success', __( 'تنظیمات ذخیره شد.', 'max-discount-wheel' ) ),
			'test_sent'      => array( 'success', sprintf( /* translators: %s: email address. */ __( 'ایمیل تست به %s ارسال شد.', 'max-discount-wheel' ), $email ) ),
			'test_failed'    => array( 'error', __( 'ایمیل تست ارسال نشد. لطفاً پیکربندی ایمیل وردپرس را بررسی کنید.', 'max-discount-wheel' ) ),
			'test_invalid'   => array( 'error', __( 'لطفاً برای ایمیل تست یک آدرس ایمیل معتبر وارد کنید.', 'max-discount-wheel' ) ),
			'resend_sent'    => array( 'success', __( 'ایمیل کوپن دوباره ارسال شد.', 'max-discount-wheel' ) ),
			'resend_failed'  => array( 'error', __( 'ایمیل کوپن ارسال نشد.', 'max-discount-wheel' ) ),
			'no_coupon'      => array( 'error', __( 'این شرکت‌کننده کوپنی برای ارسال ندارد.', 'max-discount-wheel' ) ),
			'coupon_missing' => array( 'error', __( 'کوپن اصلی دیگر در ووکامرس وجود ندارد.', 'max-discount-wheel' ) ),
		);

		if ( ! isset( $messages[ $notice ] ) ) {
			return;
		}

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $messages[ $notice ][0] ),
			esc_html( $messages[ $notice ][1] )
		);
	}
}
