<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Data is removed ONLY if the administrator enabled
 * "Delete all plugin data" in Private Documents → Settings.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Removes the plugin data of the current site.
 */
function acsarea_lite_uninstall_site() {
	global $wpdb;

	$settings = get_option( 'acsarea_settings', array() );
	if ( ! is_array( $settings ) || empty( $settings['delete_data'] ) ) {
		return;
	}

	// Documents table.
	$table = $wpdb->prefix . 'acsarea_items';
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

	// Private files.
	if ( defined( 'ACSAREA_PRIVATE_DIR' ) && ACSAREA_PRIVATE_DIR ) {
		$dir = untrailingslashit( ACSAREA_PRIVATE_DIR );
	} else {
		$upload = wp_upload_dir();
		$dir    = $upload['basedir'] . '/acsarea-private';
	}

	if ( is_dir( $dir ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
		global $wp_filesystem;
		if ( $wp_filesystem ) {
			$wp_filesystem->delete( $dir, true );
		}
	}

	// Temporary data (registration rate limit).
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_acsarea_reg_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_acsarea_reg_' ) . '%'
		)
	);

	delete_option( 'acsarea_settings' );
	delete_option( 'acsarea_db_version' );
}

// If the Pro version is active it uses the same data: do not touch anything.
$acsarea_lite_active = (array) get_option( 'active_plugins', array() );
foreach ( $acsarea_lite_active as $acsarea_lite_plugin ) {
	if ( false !== strpos( $acsarea_lite_plugin, 'area-riservata-pro' ) ) {
		return;
	}
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $acsarea_lite_site_id ) {
		switch_to_blog( $acsarea_lite_site_id );
		acsarea_lite_uninstall_site();
		restore_current_blog();
	}
} else {
	acsarea_lite_uninstall_site();
}
