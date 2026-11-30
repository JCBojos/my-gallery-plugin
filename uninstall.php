<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Data is only removed if "Delete all gallery data" is enabled in the settings.
 *
 * @package My_Gallery
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$mygal_settings = get_option( 'mygal_settings', array() );

if ( ! empty( $mygal_settings['delete_on_uninstall'] ) ) {
	$mygal_items = get_posts(
		array(
			'post_type'      => 'mygal_item',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	foreach ( $mygal_items as $mygal_id ) {
		wp_delete_post( $mygal_id, true );
	}

	$mygal_terms = get_terms( array( 'taxonomy' => 'mygal_category', 'hide_empty' => false, 'fields' => 'ids' ) );
	if ( ! is_wp_error( $mygal_terms ) ) {
		foreach ( $mygal_terms as $mygal_tid ) {
			wp_delete_term( $mygal_tid, 'mygal_category' );
		}
	}

	delete_option( 'mygal_settings' );
	delete_option( 'mygal_demo_done' );
}
