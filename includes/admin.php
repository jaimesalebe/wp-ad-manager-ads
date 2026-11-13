<?php
/**
 * Ads post type, its menu, list and edit screen.
 *
 * @package AdManagerAds
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the ads post type. It is private: only administrators manage it,
 * and it has no public URLs.
 */
function ad_manager_register_post_type(): void {
	$capabilities = array_fill_keys(
		array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'delete_posts', 'publish_posts', 'read_private_posts', 'create_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts' ),
		'manage_options'
	);

	register_post_type(
		AD_MANAGER_POST_TYPE,
		array(
			'labels'          => array(
				'name'               => __( 'Anuncios', 'ad-manager-ads' ),
				'singular_name'      => __( 'Anuncio', 'ad-manager-ads' ),
				'menu_name'          => __( 'Ad Manager', 'ad-manager-ads' ),
				'all_items'          => __( 'Anuncios', 'ad-manager-ads' ),
				'add_new'            => __( 'Añadir anuncio', 'ad-manager-ads' ),
				'add_new_item'       => __( 'Añadir anuncio', 'ad-manager-ads' ),
				'edit_item'          => __( 'Editar anuncio', 'ad-manager-ads' ),
				'new_item'           => __( 'Nuevo anuncio', 'ad-manager-ads' ),
				'search_items'       => __( 'Buscar anuncios', 'ad-manager-ads' ),
				'not_found'          => __( 'No hay anuncios.', 'ad-manager-ads' ),
				'not_found_in_trash' => __( 'No hay anuncios en la papelera.', 'ad-manager-ads' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'show_in_rest'    => false,
			'menu_position'   => 21,
			'menu_icon'       => 'dashicons-megaphone',
			'supports'        => false,
			'rewrite'         => false,
			'query_var'       => false,
			'capabilities'    => $capabilities,
			'map_meta_cap'    => false,
		)
	);
}
add_action( 'init', 'ad_manager_register_post_type' );

/**
 * Leaves the menu with its two sections: ads and settings.
 */
function ad_manager_admin_menu(): void {
	$parent = 'edit.php?post_type=' . AD_MANAGER_POST_TYPE;

	remove_submenu_page( $parent, 'post-new.php?post_type=' . AD_MANAGER_POST_TYPE );

	add_submenu_page(
		$parent,
		__( 'Configuración de Ad Manager', 'ad-manager-ads' ),
		__( 'Configuración', 'ad-manager-ads' ),
		'manage_options',
		AD_MANAGER_SETTINGS_PAGE,
		'ad_manager_render_settings_page'
	);
}
add_action( 'admin_menu', 'ad_manager_admin_menu' );

/**
 * Loads the edit screen assets.
 */
function ad_manager_enqueue_admin_assets(): void {
	$screen = get_current_screen();

	if ( ! $screen || AD_MANAGER_POST_TYPE !== $screen->post_type || ! in_array( $screen->base, array( 'post', 'edit' ), true ) ) {
		return;
	}

	$root = plugin_dir_url( __DIR__ );

	wp_enqueue_style( 'ad-manager-admin', $root . 'assets/admin.css', array(), AD_MANAGER_VERSION );
	wp_enqueue_script( 'ad-manager-admin', $root . 'assets/admin.js', array(), AD_MANAGER_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'ad_manager_enqueue_admin_assets' );

/**
 * Adds the boxes of the edit screen.
 */
function ad_manager_add_meta_boxes(): void {
	add_meta_box( 'ad_manager_fields', __( 'Anuncio', 'ad-manager-ads' ), 'ad_manager_render_fields', AD_MANAGER_POST_TYPE, 'normal', 'high' );
	add_meta_box( 'ad_manager_shortcode', __( 'Shortcode', 'ad-manager-ads' ), 'ad_manager_render_shortcode_box', AD_MANAGER_POST_TYPE, 'side' );
}
add_action( 'add_meta_boxes_' . AD_MANAGER_POST_TYPE, 'ad_manager_add_meta_boxes' );

/**
 * Prints one breakpoint row.
 *
 * @param string $name Input name prefix.
 * @param array  $row  Breakpoint.
 */
function ad_manager_render_mapping_row( string $name, array $row = array() ): void {
	?>
	<div class="ad-manager-row">
		<label>
			<span><?php esc_html_e( 'Desde (px)', 'ad-manager-ads' ); ?></span>
			<input type="number" min="0" name="<?php echo esc_attr( "{$name}[from]" ); ?>" value="<?php echo esc_attr( (string) ( $row['from'] ?? '' ) ); ?>" />
		</label>
		<label class="ad-manager-row__sizes">
			<span><?php esc_html_e( 'Tamaños', 'ad-manager-ads' ); ?></span>
			<input type="text" name="<?php echo esc_attr( "{$name}[sizes]" ); ?>" value="<?php echo esc_attr( $row['sizes_text'] ?? ad_manager_format_sizes( $row['sizes'] ?? array() ) ); ?>" placeholder="300x250, 320x50" />
		</label>
		<button type="button" class="button-link button-link-delete" data-ad-manager-remove><?php esc_html_e( 'Eliminar', 'ad-manager-ads' ); ?></button>
	</div>
	<?php
}

/**
 * Prints the ad fields.
 *
 * @param WP_Post $post Ad post.
 */
function ad_manager_render_fields( WP_Post $post ): void {
	$ad   = ad_manager_get_ad( $post );
	$form = ad_manager_take_rejected_form( $post->ID );

	// After an error, show what was typed instead of the saved values.
	if ( $form ) {
		$ad = array_merge( $ad, $form );
	}

	$mapping = $ad['mapping'] ? $ad['mapping'] : array(
		array(
			'from'  => 0,
			'sizes' => array(),
		),
	);
	$channels = array(
		'web'  => __( 'Web (shortcode)', 'ad-manager-ads' ),
		'app'  => __( 'App', 'ad-manager-ads' ),
		'both' => __( 'Web y app', 'ad-manager-ads' ),
	);

	wp_nonce_field( 'ad_manager_save', 'ad_manager_nonce' );
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="ad_manager_ad_id"><?php esc_html_e( 'adId', 'ad-manager-ads' ); ?></label></th>
			<td>
				<input type="text" id="ad_manager_ad_id" name="ad_manager[adId]" value="<?php echo esc_attr( $ad['adId'] ); ?>" class="regular-text code" required pattern="[A-Za-z0-9_\-]+" />
				<p class="description"><?php esc_html_e( 'Identificador único. Es el que usan el shortcode y la app.', 'ad-manager-ads' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="ad_manager_slot"><?php esc_html_e( 'Slot', 'ad-manager-ads' ); ?></label></th>
			<td>
				<input type="text" id="ad_manager_slot" name="ad_manager[slot]" value="<?php echo esc_attr( $ad['slot'] ); ?>" class="regular-text code" required placeholder="/4482706/nombre" />
				<p class="description"><?php esc_html_e( 'Ruta del bloque de anuncios en Google Ad Manager. Si configuraste el código de red, basta con el nombre del bloque.', 'ad-manager-ads' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Disponible en', 'ad-manager-ads' ); ?></th>
			<td>
				<fieldset>
					<?php foreach ( $channels as $value => $label ) : ?>
						<label class="ad-manager-channel">
							<input type="radio" name="ad_manager[channel]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $ad['channel'], $value ); ?> />
							<?php echo esc_html( $label ); ?>
						</label>
					<?php endforeach; ?>
				</fieldset>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Tamaños', 'ad-manager-ads' ); ?></th>
			<td>
				<div class="ad-manager-list" data-name="ad_manager[mapping]">
					<?php
					foreach ( array_values( $mapping ) as $index => $row ) {
						ad_manager_render_mapping_row( "ad_manager[mapping][{$index}]", $row );
					}
					?>
				</div>
				<button type="button" class="button" data-ad-manager-add><?php esc_html_e( 'Añadir ancho de pantalla', 'ad-manager-ads' ); ?></button>
				<p class="description">
					<?php esc_html_e( 'Cada fila aplica desde ese ancho de pantalla hacia arriba. Usa 0 para móviles. Varios tamaños separados por comas, como 300x250, 320x50 o fluid. Deja los tamaños vacíos para no mostrar el anuncio en ese ancho.', 'ad-manager-ads' ); ?>
				</p>
				<template id="ad-manager-mapping-template"><?php ad_manager_render_mapping_row( '__NAME__[__I__]' ); ?></template>
			</td>
		</tr>
	</table>
	<?php
}

/**
 * Prints the shortcode of the ad.
 *
 * @param WP_Post $post Ad post.
 */
function ad_manager_render_shortcode_box( WP_Post $post ): void {
	$ad = ad_manager_get_ad( $post );

	if ( '' === $ad['adId'] ) {
		echo '<p>' . esc_html__( 'Guarda el anuncio para ver su shortcode.', 'ad-manager-ads' ) . '</p>';
		return;
	}

	if ( 'app' === $ad['channel'] ) {
		echo '<p>' . esc_html__( 'Este anuncio es solo para la app, así que su shortcode no muestra nada en la web.', 'ad-manager-ads' ) . '</p>';
	}

	ad_manager_render_copy( $ad['adId'] );
}

/**
 * Prints the shortcode of an ad with a button that copies it.
 *
 * @param string $ad_id Ad identifier.
 */
function ad_manager_render_copy( string $ad_id ): void {
	$shortcode = ad_manager_shortcode_for( $ad_id );

	printf(
		'<div class="ad-manager-copy"><code>%1$s</code><button type="button" class="button button-small" data-ad-manager-copy="%2$s" data-copied="%3$s">%4$s</button></div>',
		esc_html( $shortcode ),
		esc_attr( $shortcode ),
		esc_attr__( 'Copiado', 'ad-manager-ads' ),
		esc_html__( 'Copiar', 'ad-manager-ads' )
	);
}

/**
 * Returns the shortcode text for an ad.
 *
 * @param string $ad_id Ad identifier.
 */
function ad_manager_shortcode_for( string $ad_id ): string {
	return sprintf( '[ad_manager id="%s"]', $ad_id );
}

/**
 * Key of the form kept after a rejected save.
 *
 * @param int $post_id Post ID.
 */
function ad_manager_rejected_form_key( int $post_id ): string {
	return 'ad_manager_form_' . get_current_user_id() . '_' . $post_id;
}

/**
 * Returns, once, the form typed in a rejected save.
 *
 * @param int $post_id Post ID.
 */
function ad_manager_take_rejected_form( int $post_id ): ?array {
	$key  = ad_manager_rejected_form_key( $post_id );
	$form = get_transient( $key );

	delete_transient( $key );

	return is_array( $form ) ? $form : null;
}

/**
 * Keeps the typed form as text, to show it again after an error.
 *
 * @param array $input Submitted fields.
 */
function ad_manager_form_for_display( array $input ): array {
	$text = fn( $value ): string => is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	$rows = array();

	foreach ( is_array( $input['mapping'] ?? null ) ? $input['mapping'] : array() as $row ) {
		if ( is_array( $row ) ) {
			$rows[] = array(
				'from'       => $text( $row['from'] ?? '' ),
				'sizes_text' => $text( $row['sizes'] ?? '' ),
			);
		}
	}

	return array(
		'adId'    => $text( $input['adId'] ?? '' ),
		'slot'    => $text( $input['slot'] ?? '' ),
		'channel' => in_array( $input['channel'] ?? '', AD_MANAGER_CHANNELS, true ) ? $input['channel'] : 'web',
		'mapping' => $rows,
	);
}

/**
 * Holds the validated form between wp_insert_post_data and save_post.
 *
 * @param array|null $submission Submission to keep, or null to read it.
 */
function ad_manager_submission( ?array $submission = null ): ?array {
	static $kept = null;

	if ( null !== $submission ) {
		$kept = $submission;
	}

	return $kept;
}

/**
 * Whether the current request is a valid submission of the edit form.
 */
function ad_manager_is_form_submission(): bool {
	return isset( $_POST['ad_manager_nonce'] )
		&& wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ad_manager_nonce'] ) ), 'ad_manager_save' )
		&& current_user_can( 'manage_options' );
}

/**
 * Validates the form before the post is saved. The adId becomes the post title,
 * and an incomplete ad cannot be published: it is kept as a draft.
 *
 * @param array $data    Post data to save.
 * @param array $postarr Submitted post.
 */
function ad_manager_filter_post_data( array $data, array $postarr ): array {
	if ( AD_MANAGER_POST_TYPE !== $data['post_type'] || ! ad_manager_is_form_submission() ) {
		return $data;
	}

	$post_id = (int) ( $postarr['ID'] ?? 0 );
	$post    = $post_id ? get_post( $post_id ) : null;
	$current = $post ? ad_manager_get_ad( $post ) : array(
		'adId'    => '',
		'slot'    => '',
		'channel' => 'web',
		'mapping' => array(),
	);
	$input   = wp_unslash( $_POST['ad_manager'] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Validated field by field.

	[ $values, $errors ] = ad_manager_validate( is_array( $input ) ? $input : array(), $post_id, $current );

	if ( '' !== $values['adId'] ) {
		$data['post_title'] = $values['adId'];
		$data['post_name']  = sanitize_title( $values['adId'] );
	}

	if ( ! ad_manager_is_complete( $values ) && in_array( $data['post_status'], array( 'publish', 'future', 'private' ), true ) ) {
		$data['post_status'] = 'draft';
		$errors[]            = __( 'El anuncio se guardó como borrador porque le faltan datos. Corrígelos y publícalo.', 'ad-manager-ads' );
	}

	ad_manager_submission(
		array(
			'values' => $values,
			'errors' => $errors,
			'form'   => ad_manager_form_for_display( is_array( $input ) ? $input : array() ),
		)
	);

	return $data;
}
add_filter( 'wp_insert_post_data', 'ad_manager_filter_post_data', 10, 2 );

/**
 * Saves the validated fields.
 *
 * @param int $post_id Post ID.
 */
function ad_manager_save_post( int $post_id ): void {
	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! ad_manager_is_form_submission() ) {
		return;
	}

	$submission = ad_manager_submission();

	if ( ! $submission ) {
		return;
	}

	$values = $submission['values'];

	update_post_meta( $post_id, '_ad_manager_ad_id', $values['adId'] );
	update_post_meta( $post_id, '_ad_manager_slot', $values['slot'] );
	update_post_meta( $post_id, '_ad_manager_channel', $values['channel'] );
	update_post_meta( $post_id, '_ad_manager_mapping', $values['mapping'] );

	if ( $submission['errors'] ) {
		set_transient( 'ad_manager_errors_' . get_current_user_id(), $submission['errors'], MINUTE_IN_SECONDS );
		set_transient( ad_manager_rejected_form_key( $post_id ), $submission['form'], MINUTE_IN_SECONDS );
	}
}
add_action( 'save_post_' . AD_MANAGER_POST_TYPE, 'ad_manager_save_post' );

/**
 * Shows the errors of the last save.
 */
function ad_manager_admin_notices(): void {
	$key    = 'ad_manager_errors_' . get_current_user_id();
	$errors = get_transient( $key );

	if ( ! $errors ) {
		return;
	}

	delete_transient( $key );

	echo '<div class="notice notice-error"><ul>';
	foreach ( (array) $errors as $error ) {
		echo '<li>' . esc_html( $error ) . '</li>';
	}
	echo '</ul></div>';
}
add_action( 'admin_notices', 'ad_manager_admin_notices' );

/**
 * Sets the list columns.
 *
 * @param array $columns Default columns.
 */
function ad_manager_columns( array $columns ): array {
	return array(
		'cb'        => $columns['cb'],
		'title'     => __( 'adId', 'ad-manager-ads' ),
		'slot'      => __( 'Slot', 'ad-manager-ads' ),
		'shortcode' => __( 'Shortcode', 'ad-manager-ads' ),
		'channel'   => __( 'Disponible en', 'ad-manager-ads' ),
		'date'      => $columns['date'],
	);
}
add_filter( 'manage_' . AD_MANAGER_POST_TYPE . '_posts_columns', 'ad_manager_columns' );

/**
 * Prints a list cell.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function ad_manager_column( string $column, int $post_id ): void {
	$ad = ad_manager_get_ad( get_post( $post_id ) );

	switch ( $column ) {
		case 'slot':
			echo '<code>' . esc_html( ad_manager_resolve_slot( $ad['slot'] ) ?: $ad['slot'] ) . '</code>';
			break;
		case 'channel':
			$labels = array(
				'web'  => __( 'Web', 'ad-manager-ads' ),
				'app'  => __( 'App', 'ad-manager-ads' ),
				'both' => __( 'Web y app', 'ad-manager-ads' ),
			);
			echo esc_html( $labels[ $ad['channel'] ] );
			break;
		case 'shortcode':
			if ( 'app' === $ad['channel'] ) {
				echo '<span class="description">' . esc_html__( 'Solo para la app', 'ad-manager-ads' ) . '</span>';
			} elseif ( '' !== $ad['adId'] ) {
				ad_manager_render_copy( $ad['adId'] );
			}
			break;
	}
}
add_action( 'manage_' . AD_MANAGER_POST_TYPE . '_posts_custom_column', 'ad_manager_column', 10, 2 );

/**
 * Removes quick edit, which would bypass the validation of the edit screen.
 *
 * @param array   $actions Row actions.
 * @param WP_Post $post    Post.
 */
function ad_manager_row_actions( array $actions, WP_Post $post ): array {
	if ( AD_MANAGER_POST_TYPE === $post->post_type ) {
		unset( $actions['inline hide-if-no-js'] );
	}

	return $actions;
}
add_filter( 'post_row_actions', 'ad_manager_row_actions', 10, 2 );

/**
 * Removes the edit option from bulk actions for the same reason.
 *
 * @param array $actions Bulk actions.
 */
function ad_manager_bulk_actions( array $actions ): array {
	unset( $actions['edit'] );

	return $actions;
}
add_filter( 'bulk_actions-edit-' . AD_MANAGER_POST_TYPE, 'ad_manager_bulk_actions' );
