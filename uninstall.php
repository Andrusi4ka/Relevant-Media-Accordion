<?php
/**
 * Runs when the plugin is deleted under Plugins (not on deactivation or
 * update): removes the accordions with their items and settings, and the
 * update checker's stored state. Images stay in the media library, where
 * other content may use them.
 *
 * @package Relevant_Media_Accordion
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/beacon/load.php';

// All in a function of its own: nothing left in the global scope.
( function () {
	$uninstall_site = function () {
		global $wpdb;

		// Every accordion, any status, trash included. wp_delete_post() also
		// removes its meta (_rma_items, _rma_settings).
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'rma_accordion' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-off cleanup.
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}

		// Tells the centre, and removes what the beacon stored (with the last of Relevant's plugins).
		Relevant_Beacon_Loader::uninstall( 'relevant-media-accordion' );
	};

	if ( is_multisite() ) {
		foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site_id ) {
			switch_to_blog( $site_id );
			$uninstall_site();
			restore_current_blog();
		}
	} else {
		$uninstall_site();
	}

	// Last update check (Plugin Update Checker).
	delete_site_option( 'external_updates-relevant-media-accordion' );
} )();
