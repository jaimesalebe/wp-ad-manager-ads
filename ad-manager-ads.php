<?php
/**
 * Plugin Name:       Ad Manager
 * Description:       Administra los anuncios de Google Ad Manager para la web (shortcode) y para la app (endpoint de App Config).
 * Version:           1.0.1
 * Requires at least: 6.3
 * Requires PHP:      8.0
 * Author:            Jaime Salebe
 * Author URI:        https://github.com/jaimesalebe
 * Text Domain:       ad-manager-ads
 *
 * @package AdManagerAds
 */

defined( 'ABSPATH' ) || exit;

const AD_MANAGER_VERSION       = '1.0.1';
const AD_MANAGER_POST_TYPE     = 'ad_manager_ad';
const AD_MANAGER_SETTINGS      = 'ad_manager_settings';
const AD_MANAGER_SETTINGS_PAGE = 'ad-manager-settings';
const AD_MANAGER_MIGRATED      = 'ad_manager_migrated';
const AD_MANAGER_CHANNELS      = array( 'web', 'app', 'both' );

require_once __DIR__ . '/includes/ads.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/admin.php';
require_once __DIR__ . '/includes/shortcode.php';
require_once __DIR__ . '/includes/app.php';
