<?php
/**
 * Admin settings screens (display, email, stats and participants).
 *
 * @package MaxDiscountWheel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rendering methods shared with MDWheel_Admin.
 */
trait MDWheel_Admin_Screens {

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
