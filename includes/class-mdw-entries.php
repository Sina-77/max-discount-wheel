<?php
/**
 * Entries storage and statistics.
 *
 * @package MaxDiscountWheel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Data access for the participants table.
 */
class MDWheel_Entries {

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;

		return $wpdb->prefix . 'mdwheel_entries';
	}

	/**
	 * Inserts an entry.
	 *
	 * @param array<string,mixed> $data Entry data.
	 * @return int Inserted row id, 0 on failure.
	 */
	public static function insert( array $data ) {
		global $wpdb;

		$defaults = array(
			'email'         => '',
			'coupon_code'   => '',
			'coupon_id'     => 0,
			'discount_type' => '',
			'amount'        => 0,
			'amount_display' => '',
			'section_index' => 0,
			'section_label' => '',
			'status'        => 'lost',
			'ip_hash'       => '',
			'user_agent'    => '',
			'redeemed'      => 0,
			'created_at'    => current_time( 'mysql', true ),
		);

		$row = wp_parse_args( $data, $defaults );

		$formats = array(
			'%s', // email.
			'%s', // coupon_code.
			'%d', // coupon_id.
			'%s', // discount_type.
			'%f', // amount.
			'%s', // amount_display.
			'%d', // section_index.
			'%s', // section_label.
			'%s', // status.
			'%s', // ip_hash.
			'%s', // user_agent.
			'%d', // redeemed.
			'%s', // created_at.
		);

		$insert = array(
			'email'          => (string) $row['email'],
			'coupon_code'    => (string) $row['coupon_code'],
			'coupon_id'      => (int) $row['coupon_id'],
			'discount_type'  => (string) $row['discount_type'],
			'amount'         => (float) $row['amount'],
			'amount_display' => (string) $row['amount_display'],
			'section_index'  => (int) $row['section_index'],
			'section_label'  => (string) $row['section_label'],
			'status'         => (string) $row['status'],
			'ip_hash'        => (string) $row['ip_hash'],
			'user_agent'     => (string) $row['user_agent'],
			'redeemed'       => (int) $row['redeemed'],
			'created_at'     => (string) $row['created_at'],
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert( self::table_name(), $insert, $formats );

		return (int) $wpdb->insert_id;
	}

	/**
	 * Fetches one entry by id.
	 *
	 * @param int $id Entry id.
	 * @return array<string,mixed>|null
	 */
	public static function get( $id ) {
		global $wpdb;

		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ), ARRAY_A );

		return $row ? $row : null;
	}

	/**
	 * Fetches one entry by coupon code.
	 *
	 * @param string $code Coupon code.
	 * @return array<string,mixed>|null
	 */
	public static function get_by_coupon( $code ) {
		global $wpdb;

		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE coupon_code = %s ORDER BY id DESC LIMIT 1", $code ), ARRAY_A );

		return $row ? $row : null;
	}

	/**
	 * Marks an entry as redeemed by coupon code.
	 *
	 * @param string $code Coupon code.
	 * @return void
	 */
	public static function mark_redeemed( $code ) {
		global $wpdb;

		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET redeemed = 1, redeemed_at = %s WHERE coupon_code = %s AND redeemed = 0", current_time( 'mysql', true ), $code ) );
	}

	/**
	 * Synchronizes the redeemed flag from WooCommerce coupon usage.
	 *
	 * @return void
	 */
	public static function sync_redeemed() {
		global $wpdb;

		if ( ! function_exists( 'wc_get_coupon_id_by_code' ) ) {
			return;
		}

		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$codes = $wpdb->get_col( "SELECT DISTINCT coupon_code FROM {$table} WHERE redeemed = 0 AND coupon_code <> '' LIMIT 200" );

		foreach ( $codes as $code ) {
			$coupon_id = wc_get_coupon_id_by_code( $code );
			if ( ! $coupon_id ) {
				continue;
			}

			$coupon = new WC_Coupon( $coupon_id );
			if ( $coupon->get_usage_count() > 0 ) {
				self::mark_redeemed( $code );
			}
		}
	}

	/**
	 * Returns aggregated statistics.
	 *
	 * @return array<string,int>
	 */
	public static function stats() {
		global $wpdb;

		$table = self::table_name();

		$sql = "SELECT
			COUNT(*) AS spins,
			COUNT(DISTINCT email) AS emails,
			SUM(CASE WHEN coupon_code <> '' THEN 1 ELSE 0 END) AS coupons,
			SUM(CASE WHEN redeemed = 1 THEN 1 ELSE 0 END) AS redeemed
			FROM {$table}";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Static aggregate query; table name is built from $wpdb->prefix.
		$row = $wpdb->get_row( $sql, ARRAY_A );

		return array(
			'spins'    => isset( $row['spins'] ) ? (int) $row['spins'] : 0,
			'emails'   => isset( $row['emails'] ) ? (int) $row['emails'] : 0,
			'coupons'  => isset( $row['coupons'] ) ? (int) $row['coupons'] : 0,
			'redeemed' => isset( $row['redeemed'] ) ? (int) $row['redeemed'] : 0,
		);
	}

	/**
	 * Returns the most recent entries.
	 *
	 * @param int $limit Number of rows.
	 * @return array<int,array<string,mixed>>
	 */
	public static function recent( $limit = 10 ) {
		global $wpdb;

		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", (int) $limit ), ARRAY_A );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Counts coupon codes issued to an email address.
	 *
	 * @param string $email Email address.
	 * @return int
	 */
	public static function count_by_email( $email ) {
		global $wpdb;

		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE email = %s", $email ) );
	}
}
