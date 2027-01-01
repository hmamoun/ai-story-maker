<?php
/**
 * Fired when the plugin is deleted. Removes everything the plugin stored:
 * account and gateway keys, social connections and tokens, settings, logs,
 * scheduled events and its own metadata. Posts it created are kept.
 *
 * @package AI_Story_Maker
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Tell the gateway to cancel this site's API key. Without this, a reinstall
 * cannot get a new one. Uninstalling goes ahead if the gateway is unreachable.
 *
 * The domain is sent so that a copy of the site elsewhere, which holds the same
 * key, cannot cancel the original's.
 *
 * @return void
 */
function aistma_uninstall_revoke_key() {
	$key = get_option( 'aistma_gateway_api_key', '' );
	if ( empty( $key ) ) {
		return;
	}

	$port    = wp_parse_url( home_url(), PHP_URL_PORT );
	$gateway = defined( 'AISTMA_MASTER_API' ) ? AISTMA_MASTER_API : 'https://www.storymakerplugin.com';

	wp_remote_post(
		trailingslashit( $gateway ) . 'wp-json/exaig/v1/revoke-api-key',
		array(
			'timeout' => 10,
			'headers' => array(
				'Content-Type'  => 'application/json',
				'Authorization' => 'Bearer ' . $key,
			),
			'body'    => wp_json_encode(
				array(
					'domain'      => wp_parse_url( home_url(), PHP_URL_HOST ) . ( $port ? ':' . $port : '' ),
					'admin_email' => get_option( 'admin_email' ),
				)
			),
		)
	);
}

/**
 * Remove the plugin's data from the current site.
 *
 * Matched by prefix, so data added in later versions is not left behind.
 *
 * @return void
 */
function aistma_uninstall_site() {
	global $wpdb;

	aistma_uninstall_revoke_key();

	foreach ( array( 'aistma_generate_story_event', 'aistma_weekly_story_event', 'schd_ai_story_maker_clear_log' ) as $hook ) {
		wp_unschedule_hook( $hook );
	}

	// Options and transients. delete_option() also clears the object cache.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$options = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( 'aistma_' ) . '%',
			$wpdb->esc_like( '_transient_aistma_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_aistma_' ) . '%'
		)
	);
	foreach ( $options as $option ) {
		delete_option( $option );
	}
	// With a persistent object cache, transients are not in the options table.
	delete_transient( 'aistma_exaig_cached_master_instructions' );
	delete_transient( 'aistma_generating_lock' );

	// User and post metadata.
	$prefixes = array(
		'user' => array( 'aistma_', '_aistma_' ),
		'post' => array( '_aistma_', 'ai_story_maker_', '_ai_story_maker_' ),
	);
	foreach ( $prefixes as $type => $list ) {
		$table = 'user' === $type ? $wpdb->usermeta : $wpdb->postmeta;
		foreach ( $list as $prefix ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$keys = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$table} WHERE meta_key LIKE %s", $wpdb->esc_like( $prefix ) . '%' ) );
			foreach ( $keys as $key ) {
				delete_metadata( $type, 0, $key, '', true );
			}
		}
	}

	foreach ( array( 'aistma_log_table', 'aistma_traffic_info' ) as $name ) {
		$table = esc_sql( $wpdb->prefix . $name );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
	}
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $aistma_site_id ) {
		switch_to_blog( $aistma_site_id );
		aistma_uninstall_site();
		restore_current_blog();
	}
} else {
	aistma_uninstall_site();
}
