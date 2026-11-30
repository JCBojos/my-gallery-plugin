<?php
/**
 * Plugin Name:       My Gallery
 * Description:       Fully dynamic image & video gallery with categories. Choose grid or slider in the settings, zoomable lightbox, hover effects, bulk upload and demo content. Use the shortcode [my_gallery].
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.2
 * Author:            My Gallery
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       my-gallery
 *
 * @package My_Gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Block direct access.
}

define( 'MYGAL_VERSION', '1.0.0' );
define( 'MYGAL_FILE', __FILE__ );
define( 'MYGAL_DIR', plugin_dir_path( __FILE__ ) );
define( 'MYGAL_URL', plugin_dir_url( __FILE__ ) );
define( 'MYGAL_CPT', 'mygal_item' );
define( 'MYGAL_TAX', 'mygal_category' );

require_once MYGAL_DIR . 'includes/settings-schema.php';
require_once MYGAL_DIR . 'includes/post-types.php';
require_once MYGAL_DIR . 'includes/demo.php';
require_once MYGAL_DIR . 'includes/render.php';

if ( is_admin() ) {
	require_once MYGAL_DIR . 'includes/admin-settings.php';
	require_once MYGAL_DIR . 'includes/admin-bulk.php';
}

/**
 * On activation: register types, flush permalinks and add demo content once.
 */
function mygal_activate() {
	mygal_register_types();
	flush_rewrite_rules();

	if ( false === get_option( 'mygal_settings', false ) ) {
		add_option( 'mygal_settings', mygal_defaults() );
	}

	// Demo content on first activation only (never re-adds what the user removed).
	if ( ! get_option( 'mygal_demo_done' ) ) {
		$count = wp_count_posts( MYGAL_CPT );
		if ( empty( $count->publish ) && empty( $count->draft ) ) {
			mygal_import_demo();
		}
	}
}
register_activation_hook( __FILE__, 'mygal_activate' );

/**
 * On deactivation: flush permalinks.
 */
function mygal_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'mygal_deactivate' );

/**
 * Settings link on the Plugins screen.
 *
 * @param array $links Existing links.
 * @return array
 */
function mygal_action_links( $links ) {
	$url = admin_url( 'edit.php?post_type=' . MYGAL_CPT . '&page=mygal-settings' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'my-gallery' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'mygal_action_links' );
