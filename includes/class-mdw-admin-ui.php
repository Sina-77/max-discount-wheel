<?php
/**
 * Admin settings screens (general, wheel and coupon tabs).
 *
 * @package MaxDiscountWheel
 */

defined( 'ABSPATH' ) || exit;

require_once MDWheel_PATH . 'includes/class-mdw-admin-screens.php';

/**
 * Rendering methods shared with MDWheel_Admin.
 */
trait MDWheel_Admin_UI {

	use MDWheel_Admin_Screens;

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
}
