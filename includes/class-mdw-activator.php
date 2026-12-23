<?php
/**
 * Activation, database table and upgrade routines.
 *
 * @package MaxDiscountWheel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles install and upgrade of the plugin database table.
 */
class MDWheel_Activator {

	/**
	 * Runs on plugin activation.
	 *
	 * @return void
	 */
	public static function activate() {
		self::create_table();

		$settings = get_option( MDWheel_Settings::OPTION );
		if ( ! is_array( $settings ) ) {
			add_option( MDWheel_Settings::OPTION, MDWheel_Settings::defaults() );
		}

		update_option( 'mdwheel_db_version', MDWheel_DB_VERSION );

		if ( ! get_option( 'mdwheel_installed_at' ) ) {
			add_option( 'mdwheel_installed_at', gmdate( 'Y-m-d H:i:s' ) );
		}
	}

	/**
	 * Runs on plugin deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'mdwheel_daily_cleanup' );
	}

	/**
	 * Creates or updates the entries table with dbDelta().
	 *
	 * @return void
	 */
	public static function create_table() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = MDWheel_Entries::table_name();
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(190) NOT NULL DEFAULT '',
			coupon_code varchar(64) NOT NULL DEFAULT '',
			coupon_id bigint(20) unsigned NOT NULL DEFAULT 0,
			discount_type varchar(20) NOT NULL DEFAULT '',
			amount decimal(12,2) NOT NULL DEFAULT 0,
			amount_display varchar(64) NOT NULL DEFAULT '',
			section_index smallint(5) unsigned NOT NULL DEFAULT 0,
			section_label varchar(190) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'lost',
			ip_hash varchar(64) NOT NULL DEFAULT '',
			user_agent varchar(255) NOT NULL DEFAULT '',
			redeemed tinyint(1) NOT NULL DEFAULT 0,
			redeemed_at datetime NULL DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY email (email),
			KEY coupon_code (coupon_code),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset};";

		dbDelta( $sql );
	}

	/**
	 * Runs the table upgrade when the stored database version is outdated.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		$installed = get_option( 'mdwheel_db_version' );

		if ( MDWheel_DB_VERSION !== $installed ) {
			self::create_table();
			update_option( 'mdwheel_db_version', MDWheel_DB_VERSION );
		}
	}
}
