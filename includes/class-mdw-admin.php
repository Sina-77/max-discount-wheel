<?php
/**
 * Admin menu, settings screens, participants and CSV export.
 *
 * @package MaxDiscountWheel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin controller.
 */
class MDWheel_Admin {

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

	/**
	 * Renders the settings screen.
	 *
	 * @return void
	 */
	public function render_settings() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$this->settings = MDWheel_Settings::all();

		$tabs = array(
			'general' => __( 'عمومی', 'max-discount-wheel' ),
			'wheel'   => __( 'بخش‌های گردونه', 'max-discount-wheel' ),
			'coupon'  => __( 'کوپن‌ها', 'max-discount-wheel' ),
			'display' => __( 'نمایش', 'max-discount-wheel' ),
			'email'   => __( 'ایمیل', 'max-discount-wheel' ),
			'stats'   => __( 'آمار', 'max-discount-wheel' ),
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'general';
		}

		$stats = MDWheel_Entries::stats();

		?>
		<div class="wrap mdwheel-admin">
			<h1 class="mdwheel-admin-title">
				<?php esc_html_e( 'گردونه تخفیف مکس', 'max-discount-wheel' ); ?>
				<span class="mdwheel-version">v<?php echo esc_html( MDWheel_VERSION ); ?></span>
			</h1>

			<?php $this->notices(); ?>

			<div class="mdwheel-summary">
				<span><strong><?php echo esc_html( number_format_i18n( $stats['spins'] ) ); ?></strong> <?php esc_html_e( 'چرخش', 'max-discount-wheel' ); ?></span>
				<span><strong><?php echo esc_html( number_format_i18n( $stats['emails'] ) ); ?></strong> <?php esc_html_e( 'ایمیل', 'max-discount-wheel' ); ?></span>
				<span><strong><?php echo esc_html( number_format_i18n( $stats['coupons'] ) ); ?></strong> <?php esc_html_e( 'کوپن ساخته‌شده', 'max-discount-wheel' ); ?></span>
				<span><strong><?php echo esc_html( number_format_i18n( $stats['redeemed'] ) ); ?></strong> <?php esc_html_e( 'کوپن مصرف‌شده', 'max-discount-wheel' ); ?></span>
				<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'mdwheel-entries' ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'مشاهده شرکت‌کنندگان', 'max-discount-wheel' ); ?> &rarr;</a>
			</div>

			<nav class="nav-tab-wrapper mdwheel-tabs">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a class="nav-tab <?php echo $tab === $slug ? 'nav-tab-active' : ''; ?>"
						href="<?php echo esc_url( add_query_arg( array( 'page' => 'mdwheel', 'tab' => $slug ), admin_url( 'admin.php' ) ) ); ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mdwheel-settings-form">
				<input type="hidden" name="action" value="mdwheel_save_settings" />
				<input type="hidden" name="mdw_tab" value="<?php echo esc_attr( $tab ); ?>" />
				<?php wp_nonce_field( 'mdwheel_save_settings', 'mdwheel_nonce' ); ?>

				<div class="mdwheel-panel">
					<?php
					/*
					 * Every panel is printed so that saving one tab never resets the
					 * fields of the other tabs; inactive panels are hidden.
					 */
					?>
					<div class="mdwheel-tab-panel" <?php echo 'general' === $tab ? '' : 'hidden'; ?>><?php $this->tab_general(); ?></div>
					<div class="mdwheel-tab-panel" <?php echo 'wheel' === $tab ? '' : 'hidden'; ?>><?php $this->tab_wheel(); ?></div>
					<div class="mdwheel-tab-panel" <?php echo 'coupon' === $tab ? '' : 'hidden'; ?>><?php $this->tab_coupon(); ?></div>
					<div class="mdwheel-tab-panel" <?php echo 'display' === $tab ? '' : 'hidden'; ?>><?php $this->tab_display(); ?></div>
					<div class="mdwheel-tab-panel" <?php echo 'email' === $tab ? '' : 'hidden'; ?>><?php $this->tab_email(); ?></div>
					<div class="mdwheel-tab-panel" <?php echo 'stats' === $tab ? '' : 'hidden'; ?>><?php $this->tab_stats(); ?></div>
				</div>

				<?php if ( 'stats' !== $tab ) : ?>
					<p class="submit mdwheel-submit">
						<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'ذخیره تنظیمات', 'max-discount-wheel' ); ?></button>
						<?php if ( 'email' === $tab ) : ?>
							<button type="submit" name="mdwheel_send_test" value="1" class="button button-secondary"><?php esc_html_e( 'ذخیره و ارسال ایمیل تست', 'max-discount-wheel' ); ?></button>
						<?php endif; ?>
					</p>
				<?php endif; ?>
			</form>
		</div>
		<?php
	}

	/**
	 * General tab.
	 *
	 * @return void
	 */
	private function tab_general() {
		?>
		<h2><?php esc_html_e( 'عمومی', 'max-discount-wheel' ); ?></h2>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'وضعیت گردونه تخفیف', 'max-discount-wheel' ); ?></th>
				<td>
					<?php
					$this->checkbox(
						'enabled',
						__( 'فعال کردن گردونه تخفیف در فروشگاه', 'max-discount-wheel' ),
						__( 'در حالت غیرفعال، گردونه اصلاً بارگذاری نمی‌شود و درخواست‌های جدید AJAX رد می‌شوند.', 'max-discount-wheel' )
					);
					?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'رفتار گردونه', 'max-discount-wheel' ); ?></th>
				<td>
					<p class="description">
						<?php esc_html_e( 'نتیجه هر چرخش در سرور تعیین می‌شود. چرخش‌های برنده یک کوپن واقعی ووکامرس می‌سازند، شرکت‌کننده را ذخیره می‌کنند و کد را ایمیل می‌نمایند. گردونه فقط بخش بصری نتیجه است.', 'max-discount-wheel' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'حذف افزونه', 'max-discount-wheel' ); ?></th>
				<td>
					<?php
					$this->checkbox(
						'delete_data',
						__( 'حذف همه داده‌های افزونه هنگام حذف افزونه', 'max-discount-wheel' ),
						__( 'جدول شرکت‌کنندگان و همه تنظیمات پاک می‌شود. کوپن‌های ساخته‌شده در ووکامرس باقی می‌مانند. برای نگه داشتن داده‌ها این گزینه را خاموش بگذارید.', 'max-discount-wheel' )
					);
					?>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Wheel segments tab.
	 *
	 * @return void
	 */
	private function tab_wheel() {
		$sections = $this->settings['sections'];
		$count    = count( $sections );
		$step     = $count > 0 ? 100 / $count : 100;
		$stops    = array();

		foreach ( $sections as $index => $section ) {
			$stops[] = $section['color'] . ' ' . round( $index * $step, 2 ) . '% ' . round( ( $index + 1 ) * $step, 2 ) . '%';
		}

		$gradient = 'conic-gradient(' . implode( ', ', $stops ) . ')';
		?>
		<h2><?php esc_html_e( 'بخش‌های گردونه', 'max-discount-wheel' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'تا ۱۲ بخش اضافه کنید. نوع بخش تعیین می‌کند برنده چه چیزی بگیرد: درصد تخفیف، مبلغ ثابت یا بدون جایزه. وزن‌ها فقط انتخاب جایزه در گروه برنده یا بازنده را مشخص می‌کنند.', 'max-discount-wheel' ); ?>
		</p>

		<div class="mdwheel-wheel-layout">
			<div class="mdwheel-wheel-table-wrap">
				<table class="widefat mdwheel-sections" id="mdwheel-sections">
					<thead>
						<tr>
							<th><?php esc_html_e( 'برچسب', 'max-discount-wheel' ); ?></th>
							<th><?php esc_html_e( 'نوع', 'max-discount-wheel' ); ?></th>
							<th><?php esc_html_e( 'مقدار', 'max-discount-wheel' ); ?></th>
							<th><?php esc_html_e( 'رنگ', 'max-discount-wheel' ); ?></th>
							<th><?php esc_html_e( 'وزن شانس', 'max-discount-wheel' ); ?></th>
							<th><span class="screen-reader-text"><?php esc_html_e( 'حذف', 'max-discount-wheel' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $sections as $index => $section ) : ?>
							<tr class="mdwheel-section-row">
								<td><input type="text" class="regular-text" name="settings[sections][<?php echo esc_attr( (string) $index ); ?>][label]" value="<?php echo esc_attr( $section['label'] ); ?>" required /></td>
								<td>
									<select name="settings[sections][<?php echo esc_attr( (string) $index ); ?>][type]" class="mdwheel-section-type">
										<option value="percent" <?php selected( 'percent', $section['type'] ); ?>><?php esc_html_e( 'درصدی', 'max-discount-wheel' ); ?></option>
										<option value="fixed" <?php selected( 'fixed', $section['type'] ); ?>><?php esc_html_e( 'مبلغ ثابت', 'max-discount-wheel' ); ?></option>
										<option value="none" <?php selected( 'none', $section['type'] ); ?>><?php esc_html_e( 'بدون جایزه (پوچ)', 'max-discount-wheel' ); ?></option>
									</select>
								</td>
								<td><input type="number" step="0.01" min="0" class="small-text mdwheel-section-amount" name="settings[sections][<?php echo esc_attr( (string) $index ); ?>][amount]" value="<?php echo esc_attr( (string) $section['amount'] ); ?>" /></td>
								<td><input type="color" class="mdwheel-color" name="settings[sections][<?php echo esc_attr( (string) $index ); ?>][color]" value="<?php echo esc_attr( $section['color'] ); ?>" /></td>
								<td><input type="number" step="1" min="1" max="1000" class="small-text mdwheel-section-weight" name="settings[sections][<?php echo esc_attr( (string) $index ); ?>][weight]" value="<?php echo esc_attr( (string) $section['weight'] ); ?>" /></td>
								<td><button type="button" class="button mdwheel-remove-section" aria-label="<?php esc_attr_e( 'حذف بخش', 'max-discount-wheel' ); ?>">&times;</button></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<p class="mdwheel-section-actions">
					<button type="button" class="button" id="mdwheel-add-section"><?php esc_html_e( '+ افزودن بخش', 'max-discount-wheel' ); ?></button>
					<span class="mdwheel-weight-total" id="mdwheel-weight-total">
						<?php
						$mdwheel_total_weight = (int) array_sum( array_column( $sections, 'weight' ) );

						printf(
							/* translators: %s: total weight of all segments. */
							esc_html__( 'مجموع وزن: %s', 'max-discount-wheel' ),
							esc_html( number_format_i18n( $mdwheel_total_weight ) )
						);
						?>
					</span>
				</p>
			</div>

			<div class="mdwheel-wheel-preview">
				<div class="mdwheel-preview-disc" style="background:<?php echo esc_attr( $gradient ); ?>"></div>
				<p class="description"><?php esc_html_e( 'پیش‌نمایش (پس از ذخیره به‌روز می‌شود)', 'max-discount-wheel' ); ?></p>
				<ul class="mdwheel-preview-legend">
					<?php foreach ( $sections as $section ) : ?>
						<li>
							<span class="mdwheel-dot" style="background:<?php echo esc_attr( $section['color'] ); ?>"></span>
							<?php echo esc_html( $section['label'] ); ?>
							<?php if ( 'none' === $section['type'] ) : ?>
								<em><?php esc_html_e( '(بدون جایزه)', 'max-discount-wheel' ); ?></em>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="mdwheel-win-probability"><?php esc_html_e( 'احتمال کلی برد', 'max-discount-wheel' ); ?></label></th>
				<td>
					<input type="number" id="mdwheel-win-probability" class="small-text" name="settings[win_probability]" value="<?php echo esc_attr( (string) $this->settings['win_probability'] ); ?>" min="0" max="100" step="1" /> %
					<p class="description">
						<?php esc_html_e( 'احتمال اینکه یک چرخش برنده باشد. چرخش بازنده روی بخش پوچ می‌نشیند و کوپنی ساخته نمی‌شود. نگه داشتن حداقل یک بخش پوچ توصیه می‌شود؛ اگر گردونه هیچ بخش پوچی نداشته باشد، همه چرخش‌ها برنده می‌شوند.', 'max-discount-wheel' ); ?>
					</p>
				</td>
			</tr>
		</table>

		<template id="mdwheel-section-template">
			<tr class="mdwheel-section-row">
				<td><input type="text" class="regular-text" name="settings[sections][__i__][label]" value="" /></td>
				<td>
					<select name="settings[sections][__i__][type]" class="mdwheel-section-type">
						<option value="percent"><?php esc_html_e( 'درصدی', 'max-discount-wheel' ); ?></option>
						<option value="fixed"><?php esc_html_e( 'مبلغ ثابت', 'max-discount-wheel' ); ?></option>
						<option value="none"><?php esc_html_e( 'بدون جایزه (پوچ)', 'max-discount-wheel' ); ?></option>
					</select>
				</td>
				<td><input type="number" step="0.01" min="0" class="small-text mdwheel-section-amount" name="settings[sections][__i__][amount]" value="10" /></td>
				<td><input type="color" class="mdwheel-color" name="settings[sections][__i__][color]" value="#4b7bec" /></td>
				<td><input type="number" step="1" min="1" max="1000" class="small-text mdwheel-section-weight" name="settings[sections][__i__][weight]" value="10" /></td>
				<td><button type="button" class="button mdwheel-remove-section" aria-label="<?php esc_attr_e( 'حذف بخش', 'max-discount-wheel' ); ?>">&times;</button></td>
			</tr>
		</template>
		<?php
	}

	/**
	 * Coupon tab.
	 *
	 * @return void
	 */
	private function tab_coupon() {
		$example_length = max( 4, (int) $this->settings['coupon_length'] );
		$example_code   = ( $this->settings['coupon_prefix'] ? $this->settings['coupon_prefix'] . '-' : '' ) . str_repeat( 'X', $example_length );
		?>
		<h2><?php esc_html_e( 'کوپن‌ها', 'max-discount-wheel' ); ?></h2>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="mdwheel-prefix"><?php esc_html_e( 'پیشوند کد', 'max-discount-wheel' ); ?></label></th>
				<td>
					<input type="text" id="mdwheel-prefix" class="regular-text" name="settings[coupon_prefix]" value="<?php echo esc_attr( $this->settings['coupon_prefix'] ); ?>" maxlength="12" />
					<p class="description"><?php esc_html_e( 'پیش از بخش تصادفی قرار می‌گیرد، مثلاً MAX-AB12CD. برای کد بدون پیشوند خالی بگذارید.', 'max-discount-wheel' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-length"><?php esc_html_e( 'طول بخش تصادفی کد', 'max-discount-wheel' ); ?></label></th>
				<td>
					<input type="number" id="mdwheel-length" class="small-text" name="settings[coupon_length]" value="<?php echo esc_attr( (string) $this->settings['coupon_length'] ); ?>" min="4" max="20" step="1" />
					<p class="description">
						<?php
						printf(
							/* translators: %s: example coupon code. */
							esc_html__( 'بین ۴ تا ۲۰ کاراکتر. مثال: %s', 'max-discount-wheel' ),
							'<code>' . esc_html( $example_code ) . '</code>'
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-expiry"><?php esc_html_e( 'اعتبار (روز)', 'max-discount-wheel' ); ?></label></th>
				<td>
					<input type="number" id="mdwheel-expiry" class="small-text" name="settings[expiry_days]" value="<?php echo esc_attr( (string) $this->settings['expiry_days'] ); ?>" min="0" max="3650" step="1" />
					<p class="description"><?php esc_html_e( 'تاریخ انقضای کوپن. برای کوپن بدون تاریخ انقضا ۰ بگذارید.', 'max-discount-wheel' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-min-spend"><?php esc_html_e( 'حداقل مبلغ سبد', 'max-discount-wheel' ); ?></label></th>
				<td>
					<input type="number" id="mdwheel-min-spend" class="small-text" name="settings[min_spend]" value="<?php echo esc_attr( (string) $this->settings['min_spend'] ); ?>" min="0" step="0.01" />
					<p class="description"><?php esc_html_e( 'حداقل مبلغ سفارش برای استفاده از کوپن، به واحد پول فروشگاه. برای بدون حداقل، ۰ بگذارید.', 'max-discount-wheel' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'محدودیت‌ها', 'max-discount-wheel' ); ?></th>
				<td>
					<?php
					$this->checkbox(
						'single_use',
						__( 'کوپن یک‌بار مصرف', 'max-discount-wheel' ),
						__( 'یک‌بار استفاده در کل و یک‌بار برای هر مشتری.', 'max-discount-wheel' )
					);
					$this->checkbox(
						'restrict_email',
						__( 'محدود کردن کوپن به ایمیل شرکت‌کننده', 'max-discount-wheel' ),
						__( 'فقط سفارش‌هایی که با همین ایمیل ثبت شوند می‌توانند از این کوپن استفاده کنند.', 'max-discount-wheel' )
					);
					?>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Display tab.
	 *
	 * @return void
	 */
	private function tab_display() {
		$triggers = array(
			'delay'  => __( 'نمایش خودکار پس از تأخیر', 'max-discount-wheel' ),
			'exit'   => __( 'نمایش هنگام قصد خروج بازدیدکننده', 'max-discount-wheel' ),
			'button' => __( 'دکمه شناور', 'max-discount-wheel' ),
		);

		$colors = array(
			'color_primary' => __( 'رنگ اصلی', 'max-discount-wheel' ),
			'color_accent'  => __( 'رنگ تأکید (نشانگر و دکمه‌ها)', 'max-discount-wheel' ),
			'color_text'    => __( 'رنگ متن روی گردونه', 'max-discount-wheel' ),
		);
		?>
		<h2><?php esc_html_e( 'نمایش', 'max-discount-wheel' ); ?></h2>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="mdwheel-trigger"><?php esc_html_e( 'نحوه باز شدن گردونه', 'max-discount-wheel' ); ?></label></th>
				<td>
					<select id="mdwheel-trigger" name="settings[trigger]">
						<?php foreach ( $triggers as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $value, $this->settings['trigger'] ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-delay"><?php esc_html_e( 'تأخیر (ثانیه)', 'max-discount-wheel' ); ?></label></th>
				<td>
					<input type="number" id="mdwheel-delay" class="small-text" name="settings[delay_seconds]" value="<?php echo esc_attr( (string) $this->settings['delay_seconds'] ); ?>" min="0" max="300" step="1" />
					<p class="description"><?php esc_html_e( 'فقط در حالت تأخیر زمانی استفاده می‌شود. حالت قصد خروج تأخیر کوتاه خودش را دارد.', 'max-discount-wheel' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-logo"><?php esc_html_e( 'آدرس لوگو', 'max-discount-wheel' ); ?></label></th>
				<td>
					<input type="url" id="mdwheel-logo" class="regular-text" name="settings[logo_url]" value="<?php echo esc_attr( $this->settings['logo_url'] ); ?>" placeholder="https://" />
					<p class="description"><?php esc_html_e( 'اختیاری. آدرس تصویر را از کتابخانه رسانه بچسبانید.', 'max-discount-wheel' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-title"><?php esc_html_e( 'عنوان', 'max-discount-wheel' ); ?></label></th>
				<td><input type="text" id="mdwheel-title" class="large-text" name="settings[title]" value="<?php echo esc_attr( $this->settings['title'] ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-description"><?php esc_html_e( 'توضیح', 'max-discount-wheel' ); ?></label></th>
				<td><textarea id="mdwheel-description" class="large-text" rows="3" name="settings[description]"><?php echo esc_textarea( $this->settings['description'] ); ?></textarea></td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-button"><?php esc_html_e( 'متن دکمه چرخاندن', 'max-discount-wheel' ); ?></label></th>
				<td><input type="text" id="mdwheel-button" class="regular-text" name="settings[button_text]" value="<?php echo esc_attr( $this->settings['button_text'] ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-win-message"><?php esc_html_e( 'پیام برد', 'max-discount-wheel' ); ?></label></th>
				<td>
					<input type="text" id="mdwheel-win-message" class="large-text" name="settings[win_message]" value="<?php echo esc_attr( $this->settings['win_message'] ); ?>" />
					<p class="description"><?php esc_html_e( 'پلیس‌هولدرها: {amount} و {label}.', 'max-discount-wheel' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-lose-message"><?php esc_html_e( 'پیام باخت', 'max-discount-wheel' ); ?></label></th>
				<td>
					<input type="text" id="mdwheel-lose-message" class="large-text" name="settings[lose_message]" value="<?php echo esc_attr( $this->settings['lose_message'] ); ?>" />
					<p class="description"><?php esc_html_e( 'پلیس‌هولدر: {label}.', 'max-discount-wheel' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-already"><?php esc_html_e( 'پیام چرخش تکراری', 'max-discount-wheel' ); ?></label></th>
				<td><input type="text" id="mdwheel-already" class="large-text" name="settings[already_spun]" value="<?php echo esc_attr( $this->settings['already_spun'] ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-email-note"><?php esc_html_e( 'یادداشت حریم خصوصی ایمیل', 'max-discount-wheel' ); ?></label></th>
				<td><input type="text" id="mdwheel-email-note" class="large-text" name="settings[email_note]" value="<?php echo esc_attr( $this->settings['email_note'] ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'رنگ‌ها', 'max-discount-wheel' ); ?></th>
				<td class="mdwheel-color-grid">
					<?php foreach ( $colors as $key => $label ) : ?>
						<label class="mdwheel-color-field">
							<input type="color" name="settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $this->settings[ $key ] ); ?>" />
							<span><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-overlay"><?php esc_html_e( 'شفافیت پرده', 'max-discount-wheel' ); ?></label></th>
				<td>
					<input type="number" id="mdwheel-overlay" class="small-text" name="settings[overlay_opacity]" value="<?php echo esc_attr( (string) $this->settings['overlay_opacity'] ); ?>" min="0" max="100" step="1" /> %
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'تنظیمات نمایش', 'max-discount-wheel' ); ?></th>
				<td>
					<?php
					$this->checkbox(
						'once_per_visit',
						__( 'فقط یک‌بار نمایش به هر بازدیدکننده (کوکی)', 'max-discount-wheel' ),
						__( 'کوکی مانع باز شدن دوباره گردونه پس از نمایش می‌شود.', 'max-discount-wheel' )
					);
					?>
					<p>
						<label for="mdwheel-cookie-days"><?php esc_html_e( 'عمر کوکی (روز)', 'max-discount-wheel' ); ?></label>
						<input type="number" id="mdwheel-cookie-days" class="small-text" name="settings[cookie_days]" value="<?php echo esc_attr( (string) $this->settings['cookie_days'] ); ?>" min="0" max="365" step="1" />
					</p>
					<?php
					$this->checkbox(
						'disable_mobile',
						__( 'غیرفعال کردن گردونه در موبایل', 'max-discount-wheel' )
					);
					$this->checkbox(
						'hide_cart',
						__( 'پنهان کردن در صفحه سبد خرید و تسویه حساب', 'max-discount-wheel' )
					);
					?>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Email tab.
	 *
	 * @return void
	 */
	private function tab_email() {
		?>
		<h2><?php esc_html_e( 'ایمیل کوپن', 'max-discount-wheel' ); ?></h2>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'ایمیل', 'max-discount-wheel' ); ?></th>
				<td>
					<?php
					$this->checkbox(
						'email_enabled',
						__( 'ارسال کوپن با ایمیل به برنده', 'max-discount-wheel' ),
						__( 'ایمیل بلافاصله پس از ساخت کوپن ارسال می‌شود.', 'max-discount-wheel' )
					);
					?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-subject"><?php esc_html_e( 'موضوع', 'max-discount-wheel' ); ?></label></th>
				<td><input type="text" id="mdwheel-subject" class="large-text" name="settings[email_subject]" value="<?php echo esc_attr( $this->settings['email_subject'] ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-body"><?php esc_html_e( 'متن پیام', 'max-discount-wheel' ); ?></label></th>
				<td>
					<textarea id="mdwheel-body" class="large-text" rows="12" name="settings[email_body]"><?php echo esc_textarea( $this->settings['email_body'] ); ?></textarea>
					<p class="description">
						<?php esc_html_e( 'پلیس‌هولدرهای موجود:', 'max-discount-wheel' ); ?>
						<code>{coupon}</code> <code>{amount}</code> <code>{expiry_days}</code> <code>{expiry_date}</code> <code>{store_name}</code> <code>{site_url}</code>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-from-name"><?php esc_html_e( 'نام فرستنده', 'max-discount-wheel' ); ?></label></th>
				<td>
					<input type="text" id="mdwheel-from-name" class="regular-text" name="settings[email_from_name]" value="<?php echo esc_attr( $this->settings['email_from_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-from-email"><?php esc_html_e( 'ایمیل فرستنده', 'max-discount-wheel' ); ?></label></th>
				<td>
					<input type="email" id="mdwheel-from-email" class="regular-text" name="settings[email_from_email]" value="<?php echo esc_attr( $this->settings['email_from_email'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" />
					<p class="description"><?php esc_html_e( 'برای استفاده از فرستنده پیش‌فرض وردپرس خالی بگذارید.', 'max-discount-wheel' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="mdwheel-test-email"><?php esc_html_e( 'ایمیل گیرنده تست', 'max-discount-wheel' ); ?></label></th>
				<td>
					<input type="email" id="mdwheel-test-email" class="regular-text" name="settings[test_email]" value="<?php echo esc_attr( $this->settings['test_email'] ); ?>" />
					<p class="description"><?php esc_html_e( 'با دکمه «ذخیره و ارسال ایمیل تست» یک پیش‌نمایش با کد کوپن نمونه ارسال می‌شود.', 'max-discount-wheel' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Statistics tab.
	 *
	 * @return void
	 */
	private function tab_stats() {
		$stats  = MDWheel_Entries::stats();
		$recent = MDWheel_Entries::recent( 10 );
		$rate   = $stats['spins'] > 0 ? round( ( $stats['coupons'] / $stats['spins'] ) * 100, 1 ) : 0;

		$cards = array(
			array(
				'label' => __( 'چرخش‌ها', 'max-discount-wheel' ),
				'value' => $stats['spins'],
			),
			array(
				'label' => __( 'ایمیل‌های جمع‌آوری‌شده', 'max-discount-wheel' ),
				'value' => $stats['emails'],
			),
			array(
				'label' => __( 'کوپن‌های ساخته‌شده', 'max-discount-wheel' ),
				'value' => $stats['coupons'],
			),
			array(
				'label' => __( 'کوپن‌های مصرف‌شده', 'max-discount-wheel' ),
				'value' => $stats['redeemed'],
			),
		);
		?>
		<h2><?php esc_html_e( 'آمار', 'max-discount-wheel' ); ?></h2>

		<div class="mdwheel-stats-grid">
			<?php foreach ( $cards as $card ) : ?>
				<div class="mdwheel-stat-card">
					<span class="mdwheel-stat-value"><?php echo esc_html( number_format_i18n( $card['value'] ) ); ?></span>
					<span class="mdwheel-stat-label"><?php echo esc_html( $card['label'] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>

		<p class="description">
			<?php
			printf(
				/* translators: %s: percentage of spins that created a coupon. */
				esc_html__( 'سهم چرخش‌های منجر به ساخت کوپن: %s٪', 'max-discount-wheel' ),
				esc_html( number_format_i18n( $rate, 1 ) )
			);
			?>
		</p>

		<h3><?php esc_html_e( 'آخرین شرکت‌کنندگان', 'max-discount-wheel' ); ?></h3>

		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'ایمیل', 'max-discount-wheel' ); ?></th>
					<th><?php esc_html_e( 'کوپن', 'max-discount-wheel' ); ?></th>
					<th><?php esc_html_e( 'نتیجه', 'max-discount-wheel' ); ?></th>
					<th><?php esc_html_e( 'تاریخ (UTC)', 'max-discount-wheel' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $recent ) ) : ?>
					<tr><td colspan="4"><?php esc_html_e( 'هنوز هیچ چرخشی ثبت نشده است.', 'max-discount-wheel' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $recent as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row['email'] ); ?></td>
							<td><?php echo '' !== $row['coupon_code'] ? '<code>' . esc_html( $row['coupon_code'] ) . '</code>' : '&mdash;'; ?></td>
							<td><?php echo 'won' === $row['status'] ? esc_html__( 'برنده', 'max-discount-wheel' ) : esc_html__( 'بدون جایزه', 'max-discount-wheel' ); ?></td>
							<td><?php echo esc_html( $row['created_at'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

		<p>
			<a class="button" href="<?php echo esc_url( add_query_arg( array( 'page' => 'mdwheel-entries' ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'باز کردن لیست کامل شرکت‌کنندگان', 'max-discount-wheel' ); ?></a>
		</p>
		<?php
	}

	/**
	 * Renders the participants screen.
	 *
	 * @return void
	 */
	public function render_entries() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		if ( ! class_exists( 'MDWheel_Entries_Table' ) ) {
			require_once MDWheel_PATH . 'includes/class-mdw-entries-table.php';
		}

		$table = new MDWheel_Entries_Table();
		$table->prepare_items();

		$export_url = admin_url( 'admin-post.php' );
		$search     = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap mdwheel-admin">
			<h1 class="mdwheel-admin-title"><?php esc_html_e( 'شرکت‌کنندگان گردونه', 'max-discount-wheel' ); ?></h1>

			<?php $this->notices(); ?>

			<div class="mdwheel-list-toolbar">
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="mdwheel-search-form">
					<input type="hidden" name="page" value="mdwheel-entries" />
					<?php $table->search_box( __( 'جستجوی شرکت‌کنندگان', 'max-discount-wheel' ), 'mdwheel-search' ); ?>
				</form>

				<form method="post" action="<?php echo esc_url( $export_url ); ?>" class="mdwheel-export-form">
					<input type="hidden" name="action" value="mdwheel_export" />
					<input type="hidden" name="s" value="<?php echo esc_attr( $search ); ?>" />
					<?php wp_nonce_field( 'mdwheel_export' ); ?>
					<button type="submit" class="button button-secondary"><?php esc_html_e( 'خروجی CSV', 'max-discount-wheel' ); ?></button>
				</form>
			</div>

			<form method="post">
				<?php $table->display(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Renders a checkbox row.
	 *
	 * @param string $key         Setting key.
	 * @param string $label       Label.
	 * @param string $description Optional description.
	 * @return void
	 */
	private function checkbox( $key, $label, $description = '' ) {
		?>
		<p class="mdwheel-checkbox">
			<label>
				<input type="checkbox" name="settings[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $this->settings[ $key ] ) ); ?> />
				<?php echo esc_html( $label ); ?>
			</label>
		</p>
		<?php if ( $description ) : ?>
			<p class="description"><?php echo esc_html( $description ); ?></p>
		<?php endif; ?>
		<?php
	}
}
