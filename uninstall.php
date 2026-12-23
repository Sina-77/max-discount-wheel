<?php
/**
 * Uninstall routine.
 *
 * Data is only removed when the store owner enabled
 * "Delete all plugin data when the plugin is uninstalled".
 *
 * @package MaxDiscountWheel
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$mdwheel_settings = get_option( 'mdwheel_settings', array() );
$mdwheel_delete   = is_array( $mdwheel_settings ) && ! empty( $mdwheel_settings['delete_data'] );

if ( ! $mdwheel_delete ) {
	return;
}

global $wpdb;

// Drop the participants table.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}mdwheel_entries" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

// Remove options.
delete_option( 'mdwheel_settings' );
delete_option( 'mdwheel_db_version' );
delete_option( 'mdwheel_installed_at' );

// Remove leftover rate-limit transients.
$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_mdwheel_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_mdwheel_' ) . '%'
	)
);
