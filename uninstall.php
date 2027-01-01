<?php
/**
 * Deleting the plugin removes everything it stored.
 *
 * @package BloxArchiveCodes
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'bloxarchive_codes' );
delete_option( 'bloxarchive_codes_status' );
wp_unschedule_hook( 'bloxarchive_codes_refresh' );

global $wpdb;
// The kept copies have names made from the game and the language: found by their prefix.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_bloxarchive_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_bloxarchive_' ) . '%'
	)
);
