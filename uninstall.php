<?php
/**
 * Removes the plugin data when it is deleted from WordPress.
 *
 * @package AdManagerAds
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$ad_manager_posts = get_posts(
	array(
		'post_type'   => 'ad_manager_ad',
		'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash', 'auto-draft' ),
		'numberposts' => -1,
		'fields'      => 'ids',
	)
);

foreach ( $ad_manager_posts as $ad_manager_post ) {
	wp_delete_post( $ad_manager_post, true );
}

delete_option( 'ad_manager_settings' );
delete_option( 'ad_manager_migrated' );
