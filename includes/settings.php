<?php
/**
 * Settings page.
 *
 * @package AdManagerAds
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the settings and their fields.
 */
function ad_manager_register_settings(): void {
	register_setting(
		AD_MANAGER_SETTINGS_PAGE,
		AD_MANAGER_SETTINGS,
		array(
			'type'              => 'object',
			'sanitize_callback' => 'ad_manager_sanitize_settings',
		)
	);

	add_settings_section( 'ad_manager_main', '', '__return_false', AD_MANAGER_SETTINGS_PAGE );

	$fields = array(
		'network_code'  => __( 'Código de red', 'ad-manager-ads' ),
		'targeting_key' => __( 'Clave de segmentación por sección', 'ad-manager-ads' ),
		'lazy_load'     => __( 'Carga diferida', 'ad-manager-ads' ),
		'debug'         => __( 'Modo depuración', 'ad-manager-ads' ),
	);

	foreach ( $fields as $key => $label ) {
		add_settings_field(
			$key,
			$label,
			'ad_manager_render_setting',
			AD_MANAGER_SETTINGS_PAGE,
			'ad_manager_main',
			array(
				'key'       => $key,
				'label_for' => "ad_manager_{$key}",
			)
		);
	}
}
add_action( 'admin_init', 'ad_manager_register_settings' );

/**
 * Sanitizes the settings. An invalid value keeps the saved one.
 *
 * @param mixed $input Submitted values.
 */
function ad_manager_sanitize_settings( $input ): array {
	$input = is_array( $input ) ? $input : array();
	$saved = ad_manager_settings();
	$clean = $saved;

	$network = is_scalar( $input['network_code'] ?? null ) ? trim( (string) $input['network_code'] ) : '';

	if ( '' === $network || ctype_digit( $network ) ) {
		$clean['network_code'] = $network;
	} else {
		add_settings_error( AD_MANAGER_SETTINGS, 'network_code', __( 'El código de red solo admite números.', 'ad-manager-ads' ) );
	}

	$key = is_scalar( $input['targeting_key'] ?? null ) ? trim( (string) $input['targeting_key'] ) : '';

	if ( '' === $key || preg_match( '/^[a-z0-9_]{1,20}$/', $key ) ) {
		$clean['targeting_key'] = $key;
	} else {
		add_settings_error( AD_MANAGER_SETTINGS, 'targeting_key', __( 'La clave de segmentación admite hasta 20 caracteres: minúsculas, números y guiones bajos.', 'ad-manager-ads' ) );
	}

	$clean['lazy_load'] = ! empty( $input['lazy_load'] );
	$clean['debug']     = ! empty( $input['debug'] );

	return $clean;
}

/**
 * Prints one settings field.
 *
 * @param array $args Field arguments.
 */
function ad_manager_render_setting( array $args ): void {
	$settings = ad_manager_settings();
	$key      = $args['key'];
	$name     = AD_MANAGER_SETTINGS . "[{$key}]";

	if ( is_bool( $settings[ $key ] ) ) {
		$labels = array(
			'lazy_load' => __( 'Pedir cada anuncio cuando esté por aparecer en pantalla', 'ad-manager-ads' ),
			'debug'     => __( 'Mostrar en la consola del navegador lo que hace cada anuncio', 'ad-manager-ads' ),
		);
		printf(
			'<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> %4$s</label>',
			esc_attr( $args['label_for'] ),
			esc_attr( $name ),
			checked( $settings[ $key ], true, false ),
			esc_html( $labels[ $key ] )
		);
		return;
	}

	$descriptions = array(
		'network_code'  => __( 'Opcional. Con él, en cada anuncio puedes escribir solo el nombre del bloque en lugar de la ruta completa.', 'ad-manager-ads' ),
		'targeting_key' => __( 'Se envía en la web con la sección de la página (home, la categoría de la entrada o el slug de la página). Créala igual en Ad Manager. Vacía para desactivar.', 'ad-manager-ads' ),
	);

	printf(
		'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text" /><p class="description">%4$s</p>',
		esc_attr( $args['label_for'] ),
		esc_attr( $name ),
		esc_attr( $settings[ $key ] ),
		esc_html( $descriptions[ $key ] )
	);
}

/**
 * Prints the settings page.
 */
function ad_manager_render_settings_page(): void {
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<?php settings_errors( AD_MANAGER_SETTINGS ); ?>
		<form action="options.php" method="post">
			<?php
			settings_fields( AD_MANAGER_SETTINGS_PAGE );
			do_settings_sections( AD_MANAGER_SETTINGS_PAGE );
			submit_button();
			?>
		</form>

		<h2><?php esc_html_e( 'Cómo usar los anuncios', 'ad-manager-ads' ); ?></h2>
		<p>
			<?php esc_html_e( 'Web: pega el shortcode en una entrada, una página o un widget de Elementor:', 'ad-manager-ads' ); ?>
			<code>[ad_manager id="adId"]</code>
		</p>
		<p>
			<?php esc_html_e( 'App: los anuncios marcados para la app se publican en', 'ad-manager-ads' ); ?>
			<code><?php echo esc_html( rest_url( 'app-config/v1/settings' ) ); ?></code>
			<?php esc_html_e( '(requiere el plugin App Config).', 'ad-manager-ads' ); ?>
		</p>
	</div>
	<?php
}

/**
 * Lets the app config cache know when the settings change, since the network
 * code changes the slots.
 */
function ad_manager_settings_changed(): void {
	do_action( 'ad_manager_ads_changed' );
}
add_action( 'update_option_' . AD_MANAGER_SETTINGS, 'ad_manager_settings_changed' );
add_action( 'add_option_' . AD_MANAGER_SETTINGS, 'ad_manager_settings_changed' );
