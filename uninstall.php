<?php
/**
 * Removes everything the plugin has stored: three options and one transient.
 *
 * @package Veluno
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove the plugin's data from the current site.
 *
 * @return void
 */
function veluno_uninstall_site() {
	delete_option( 'veluno_provider' );
	delete_option( 'veluno_color' );
	delete_option( 'veluno_connect_pending' );
	delete_transient( 'veluno_offers' );
}

if ( is_multisite() ) {
	$veluno_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $veluno_site_ids as $veluno_site_id ) {
		switch_to_blog( (int) $veluno_site_id );
		veluno_uninstall_site();
		restore_current_blog();
	}
} else {
	veluno_uninstall_site();
}
