<?php
/**
 * Web output: the [ad_manager] shortcode and Google Publisher Tag.
 *
 * @package AdManagerAds
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'ad_manager', 'ad_manager_shortcode' );

/**
 * Renders an ad slot: [ad_manager id="adId" seccion="deportes"].
 * `seccion` is optional and replaces the section detected for the page.
 *
 * @param array|string $atts Shortcode attributes.
 */
function ad_manager_shortcode( $atts ): string {
	static $count = 0;

	$atts = shortcode_atts(
		array(
			'id'      => '',
			'seccion' => '',
		),
		$atts,
		'ad_manager'
	);
	$ad   = ad_manager_published_ads()[ $atts['id'] ] ?? null;

	if ( ! $ad || 'app' === $ad['channel'] ) {
		/* translators: %s: ad identifier. */
		return ad_manager_editor_note( sprintf( __( 'Ad Manager: no hay un anuncio publicado para la web con el adId "%s".', 'ad-manager-ads' ), $atts['id'] ) );
	}

	$slot = ad_manager_resolve_slot( $ad['slot'] );

	if ( '' === $slot ) {
		return ad_manager_editor_note( __( 'Ad Manager: falta el código de red en la configuración.', 'ad-manager-ads' ) );
	}

	if ( '' !== $atts['seccion'] ) {
		ad_manager_page_section( sanitize_title( $atts['seccion'] ) );
	}

	ad_manager_enqueue_web();

	$mapping    = ad_manager_web_mapping( $ad['mapping'] );
	$element_id = sprintf( 'ad-manager-%s-%d', $ad['adId'], ++$count );

	return sprintf(
		'<div class="ad-manager-slot" id="%1$s" data-ad-unit="%2$s" data-ad-sizes="%3$s" data-ad-mapping="%4$s"></div><style>%5$s</style>',
		esc_attr( $element_id ),
		esc_attr( $slot ),
		esc_attr( wp_json_encode( ad_manager_all_sizes( $ad['mapping'] ) ) ),
		esc_attr( wp_json_encode( $mapping ) ),
		ad_manager_slot_css( $element_id, $mapping ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from integers and a safe id.
	);
}

/**
 * Leaves an HTML comment that only editors see, to explain an empty slot.
 *
 * @param string $message Message.
 */
function ad_manager_editor_note( string $message ): string {
	return current_user_can( 'edit_posts' ) ? '<!-- ' . esc_html( $message ) . ' -->' : '';
}

/**
 * Converts the breakpoints to what googletag.sizeMapping() expects: widest
 * first, with a catch-all entry at 0 so smaller screens are never left without
 * a rule. Same normalization as the Next.js site.
 *
 * @param array $mapping Saved breakpoints, sorted by width.
 * @return array List of [width, sizes].
 */
function ad_manager_web_mapping( array $mapping ): array {
	$entries = array_map( fn( $row ) => array( (int) $row['from'], $row['sizes'] ), $mapping );

	if ( $entries && $entries[0][0] > 0 ) {
		array_unshift( $entries, array( 0, $entries[0][1] ) );
	}

	return array_reverse( $entries );
}

/**
 * Reserves the exact space of the ad at each width, so the page does not jump
 * when it loads.
 *
 * @param string $element_id Slot element id.
 * @param array  $mapping    Web mapping, widest first.
 */
function ad_manager_slot_css( string $element_id, array $mapping ): string {
	$css = "#{$element_id}{margin:0 auto;}";

	foreach ( array_reverse( $mapping ) as [ $width, $sizes ] ) {
		$fixed = array_filter( $sizes, 'is_array' );

		if ( $fixed ) {
			$body = sprintf( 'display:block;width:%dpx;height:%dpx;max-width:100%%', max( array_column( $fixed, 0 ) ), max( array_column( $fixed, 1 ) ) );
		} elseif ( $sizes ) {
			$body = 'display:block;width:100%;min-height:90px';
		} else {
			$body = 'display:none';
		}

		$rule = "#{$element_id}{{$body}}";
		$css .= $width > 0 ? "@media screen and (min-width:{$width}px){{$rule}}" : $rule;
	}

	return $css;
}

/**
 * Section sent to Ad Manager for targeting. A shortcode can set it.
 *
 * @param string|null $override Section to use instead of the detected one.
 */
function ad_manager_page_section( ?string $override = null ): string {
	static $section = null;

	if ( null !== $override ) {
		$section = $override;
	}

	if ( null === $section ) {
		$section = '';

		if ( is_front_page() || is_home() ) {
			$section = 'home';
		} elseif ( is_category() ) {
			$section = get_queried_object()->slug;
		} elseif ( is_singular( 'post' ) ) {
			$categories = get_the_category( get_queried_object_id() );
			$section    = $categories ? $categories[0]->slug : '';
		} elseif ( is_page() ) {
			$section = get_post_field( 'post_name', get_queried_object_id() );
		}
	}

	return $section;
}

/**
 * Loads Google Publisher Tag and the slot script, once per page.
 */
function ad_manager_enqueue_web(): void {
	wp_enqueue_script(
		'ad-manager-gpt',
		'https://securepubads.g.doubleclick.net/tag/js/gpt.js',
		array(),
		null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google serves the current version.
		array(
			'in_footer' => true,
			'strategy'  => 'async',
		)
	);
	wp_enqueue_script( 'ad-manager', plugin_dir_url( __DIR__ ) . 'assets/ads.js', array(), AD_MANAGER_VERSION, array( 'in_footer' => true ) );
}

/**
 * Passes the page settings to the slot script. It runs in the footer, after
 * every shortcode has had the chance to set the section.
 */
function ad_manager_print_config(): void {
	if ( ! wp_script_is( 'ad-manager', 'enqueued' ) ) {
		return;
	}

	$settings = ad_manager_settings();
	$section  = ad_manager_page_section();
	$config   = array(
		'lazyLoad'  => $settings['lazy_load'],
		'debug'     => $settings['debug'],
		'targeting' => '' !== $settings['targeting_key'] && '' !== $section
			? array(
				'key'   => $settings['targeting_key'],
				'value' => $section,
			)
			: null,
	);

	wp_add_inline_script( 'ad-manager', 'window.adManagerConfig = ' . wp_json_encode( $config ) . ';', 'before' );
}
add_action( 'wp_footer', 'ad_manager_print_config', 1 );
