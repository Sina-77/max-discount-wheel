<?php
/**
 * Privacy policy content, personal data export and erasure.
 *
 * @package MaxDiscountWheel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Integrates the plugin with the WordPress privacy tools.
 */
class MDWheel_Privacy {

	/**
	 * Exporter and eraser key.
	 */
	const KEY = 'mdwheel-entries';

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_init', array( $this, 'add_policy_content' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
	}

	/**
	 * Adds the suggested privacy policy text to the privacy policy guide.
	 *
	 * @return void
	 */
	public function add_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content  = '<h2>' . esc_html__( 'گردونه تخفیف مکس', 'max-discount-wheel' ) . '</h2>';
		$content .= '<p>' . esc_html__( 'وقتی بازدیدکننده گردونه تخفیف را می‌چرخاند، افزونه آدرس ایمیل را می‌گیرد و نتیجه چرخش را ذخیره می‌کند. از این داده‌ها برای ساخت و ارسال کوپن، جلوگیری از سوءاستفاده و نمایش عملکرد کمپین به مدیر فروشگاه استفاده می‌شود. افزونه این داده‌ها را به سرورهای بیرونی نمی‌فرستد. ایمیل‌های کوپن از طریق تنظیمات ایمیل همین سایت وردپرس ارسال می‌شوند.', 'max-discount-wheel' ) . '</p>';
		$content .= '<p>' . esc_html__( 'افزونه آدرس ایمیل، بخش انتخاب‌شده گردونه، نتیجه، کد و مقدار تخفیف کوپن، وضعیت مصرف کوپن، تاریخ و ساعت به وقت UTC، هش یک‌طرفه و نمک‌دار آدرس IP و مرورگر (user agent) کاربر را ذخیره می‌کند. این داده‌ها در یک جدول اختصاصی در پایگاه‌داده همین سایت نگهداری می‌شوند.', 'max-discount-wheel' ) . '</p>';
		$content .= '<p>' . esc_html__( 'این اطلاعات تا زمانی که مدیر فروشگاه آن‌ها را حذف کند، بازدیدکننده درخواست پاک کردن داده‌هایش را بدهد، یا افزونه با گزینه «حذف همه داده‌های افزونه» حذف شود، نگهداری می‌شوند. کوپن‌هایی که قبلاً در ووکامرس ساخته شده‌اند بخشی از سوابق فروشگاه هستند و همراه با اطلاعات گردونه حذف نمی‌شوند.', 'max-discount-wheel' ) . '</p>';
		$content .= '<p>' . esc_html__( 'اگر گزینه «فقط یک‌بار نمایش به هر بازدیدکننده» فعال باشد، مرورگر کوکی‌ای به نام mdwheel_seen را برای تعداد روز تنظیم‌شده ذخیره می‌کند. این کوکی فقط به یاد می‌آورد که گردونه نمایش داده شده و هیچ داده شخصی‌ای ندارد.', 'max-discount-wheel' ) . '</p>';
		$content .= '<p>' . esc_html__( 'مدیران فروشگاه می‌توانند با ابزارهای داده شخصی وردپرس در بخش «ابزارها ← صادرات داده‌های شخصی» و «حذف داده‌های شخصی» اطلاعات یک ایمیل را خروجی بگیرند یا پاک کنند.', 'max-discount-wheel' ) . '</p>';

		wp_add_privacy_policy_content( 'max-discount-wheel', wp_kses_post( $content ) );
	}

	/**
	 * Registers the personal data exporter.
	 *
	 * @param array<string,array<string,mixed>> $exporters Registered exporters.
	 * @return array<string,array<string,mixed>>
	 */
	public function register_exporter( $exporters ) {
		$exporters[ self::KEY ] = array(
			'exporter_friendly_name' => __( 'اطلاعات گردونه تخفیف مکس', 'max-discount-wheel' ),
			'callback'               => array( $this, 'export' ),
		);

		return $exporters;
	}

	/**
	 * Registers the personal data eraser.
	 *
	 * @param array<string,array<string,mixed>> $erasers Registered erasers.
	 * @return array<string,array<string,mixed>>
	 */
	public function register_eraser( $erasers ) {
		$erasers[ self::KEY ] = array(
			'eraser_friendly_name' => __( 'اطلاعات گردونه تخفیف مکس', 'max-discount-wheel' ),
			'callback'             => array( $this, 'erase' ),
		);

		return $erasers;
	}

	/**
	 * Exports wheel entries that belong to one email address.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page number.
	 * @return array<string,mixed>
	 */
	public function export( $email, $page = 1 ) {
		$result = array(
			'data' => array(),
			'done' => true,
		);

		$email = sanitize_email( $email );
		if ( ! is_email( $email ) ) {
			return $result;
		}

		global $wpdb;

		$table    = MDWheel_Entries::table_name();
		$per_page = 100;
		$offset   = ( max( 1, (int) $page ) - 1 ) * $per_page;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name uses $wpdb->prefix.
		$rows = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name uses $wpdb->prefix.
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is built from $wpdb->prefix.
				"SELECT * FROM {$table} WHERE LOWER(email) = %s ORDER BY id ASC LIMIT %d OFFSET %d",
				strtolower( $email ),
				$per_page,
				$offset
			),
			ARRAY_A
		);

		$rows = is_array( $rows ) ? $rows : array();

		foreach ( $rows as $row ) {
			$result['data'][] = array(
				'group_id'    => 'max-discount-wheel',
				'group_label' => __( 'اطلاعات شرکت‌کنندگان گردونه تخفیف', 'max-discount-wheel' ),
				'item_id'     => 'mdwheel-entry-' . (int) $row['id'],
				'data'        => array(
					array(
						'name'  => __( 'ایمیل', 'max-discount-wheel' ),
						'value' => $row['email'],
					),
					array(
						'name'  => __( 'کد کوپن', 'max-discount-wheel' ),
						'value' => $row['coupon_code'],
					),
					array(
						'name'  => __( 'بخش گردونه', 'max-discount-wheel' ),
						'value' => $row['section_label'],
					),
					array(
						'name'  => __( 'نتیجه', 'max-discount-wheel' ),
						'value' => 'won' === $row['status'] ? __( 'برنده', 'max-discount-wheel' ) : __( 'بدون جایزه', 'max-discount-wheel' ),
					),
					array(
						'name'  => __( 'تخفیف', 'max-discount-wheel' ),
						'value' => $row['amount_display'],
					),
					array(
						'name'  => __( 'استفاده از کوپن', 'max-discount-wheel' ),
						'value' => ! empty( $row['redeemed'] ) ? __( 'بله', 'max-discount-wheel' ) : __( 'خیر', 'max-discount-wheel' ),
					),
					array(
						'name'  => __( 'تاریخ (UTC)', 'max-discount-wheel' ),
						'value' => $row['created_at'],
					),
					array(
						'name'  => __( 'هش آدرس IP', 'max-discount-wheel' ),
						'value' => $row['ip_hash'],
					),
					array(
						'name'  => __( 'مرورگر', 'max-discount-wheel' ),
						'value' => $row['user_agent'],
					),
				),
			);
		}

		$result['done'] = count( $rows ) < $per_page;

		return $result;
	}

	/**
	 * Erases wheel entries that belong to one email address.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page number.
	 * @return array<string,mixed>
	 */
	public function erase( $email, $page = 1 ) {
		$result = array(
			'items_removed'  => false,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);

		unset( $page );

		$email = sanitize_email( $email );
		if ( ! is_email( $email ) ) {
			return $result;
		}

		global $wpdb;

		$table = MDWheel_Entries::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE LOWER(email) = %s", strtolower( $email ) ) );

		if ( $count < 1 ) {
			return $result;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE LOWER(email) = %s", strtolower( $email ) ) );

		$result['items_removed'] = true;
		$result['messages'][]    = sprintf(
			/* translators: %d: number of removed wheel entries. */
			_n( '%d مورد از شرکت‌کنندگان گردونه حذف شد.', '%d مورد از شرکت‌کنندگان گردونه حذف شد.', $count, 'max-discount-wheel' ),
			number_format_i18n( $count )
		);
		$result['messages'][]    = __( 'کوپن‌هایی که قبلاً در ووکامرس ساخته شده‌اند بخشی از سوابق فروشگاه هستند و حذف نشدند.', 'max-discount-wheel' );

		return $result;
	}
}
