<?php
/**
 * App output and migration of the ads that lived in App Config.
 *
 * @package AdManagerAds
 */

defined( 'ABSPATH' ) || exit;

/**
 * Supplies the app ads to the App Config endpoint, in the structure the app
 * already reads: { adId, slot, config: { sizes, mapping } }.
 *
 * @param mixed $ads Ads from other sources.
 */
function ad_manager_app_ads( $ads ): array {
	$ads = is_array( $ads ) ? $ads : array();

	foreach ( ad_manager_published_ads() as $ad ) {
		$slot = ad_manager_resolve_slot( $ad['slot'] );

		if ( 'web' === $ad['channel'] || '' === $slot ) {
			continue;
		}

		// An object: as an array, keys like "0" would be encoded as a JSON list.
		$mapping = new stdClass();

		foreach ( $ad['mapping'] as $row ) {
			$mapping->{(string) $row['from']} = $row['sizes'];
		}

		$ads[] = array(
			'adId'   => $ad['adId'],
			'slot'   => $slot,
			'config' => array(
				'sizes'   => ad_manager_all_sizes( $ad['mapping'] ),
				'mapping' => $mapping,
			),
		);
	}

	return $ads;
}
add_filter( 'app_config_ads', 'ad_manager_app_ads' );

/**
 * Tells listeners, such as the App Config cache, that the ads changed.
 *
 * @param int $post_id Post ID.
 */
function ad_manager_post_changed( int $post_id ): void {
	if ( AD_MANAGER_POST_TYPE === get_post_type( $post_id ) ) {
		do_action( 'ad_manager_ads_changed' );
	}
}
add_action( 'save_post', 'ad_manager_post_changed' );
add_action( 'deleted_post', 'ad_manager_post_changed' );
add_action( 'trashed_post', 'ad_manager_post_changed' );
add_action( 'untrashed_post', 'ad_manager_post_changed' );

/**
 * Copies, once, the ads saved by App Config 2.0 into this plugin, as app ads.
 * Ads whose adId already exists here are skipped.
 */
function ad_manager_migrate_app_config_ads(): void {
	if ( get_option( AD_MANAGER_MIGRATED ) ) {
		return;
	}

	$config = get_option( 'app_config' );
	$ads    = is_array( $config ) && is_array( $config['ads'] ?? null ) ? $config['ads'] : array();

	foreach ( $ads as $old ) {
		$ad_id = (string) ( $old['adId'] ?? '' );

		if ( '' === $ad_id || ad_manager_ad_id_taken( $ad_id, 0 ) ) {
			continue;
		}

		$post_id = wp_insert_post(
			array(
				'post_type'   => AD_MANAGER_POST_TYPE,
				'post_status' => empty( $old['active'] ) ? 'draft' : 'publish',
				'post_title'  => $ad_id,
				'post_name'   => sanitize_title( $ad_id ),
			)
		);

		if ( ! $post_id || is_wp_error( $post_id ) ) {
			continue;
		}

		update_post_meta( $post_id, '_ad_manager_ad_id', $ad_id );
		update_post_meta( $post_id, '_ad_manager_slot', (string) ( $old['slot'] ?? '' ) );
		update_post_meta( $post_id, '_ad_manager_channel', 'app' );
		update_post_meta(
			$post_id,
			'_ad_manager_mapping',
			array(
				array(
					'from'  => 0,
					'sizes' => array( array( (int) ( $old['width'] ?? 0 ), (int) ( $old['height'] ?? 0 ) ) ),
				),
			)
		);
	}

	update_option( AD_MANAGER_MIGRATED, AD_MANAGER_VERSION, false );
	do_action( 'ad_manager_ads_changed' );
}
add_action( 'admin_init', 'ad_manager_migrate_app_config_ads' );
