<?php
/**
 * Ad data: reading, size parsing and validation.
 *
 * An ad stores its sizes as a list of breakpoints, sorted by width:
 * [ [ 'from' => 0, 'sizes' => [ [320, 50] ] ], [ 'from' => 768, 'sizes' => [ [728, 90], 'fluid' ] ] ].
 * `from` is the minimum viewport width and an empty `sizes` means no ad at that width,
 * the same rules the web and the app already apply to the Strapi `config.mapping`.
 *
 * @package AdManagerAds
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the plugin settings with defaults.
 *
 * @return array{network_code: string, lazy_load: bool, targeting_key: string, debug: bool}
 */
function ad_manager_settings(): array {
	$saved = get_option( AD_MANAGER_SETTINGS );

	return array_merge(
		array(
			'network_code'  => '',
			'lazy_load'     => true,
			'targeting_key' => 'seccion',
			'debug'         => false,
		),
		is_array( $saved ) ? $saved : array()
	);
}

/**
 * Parses sizes written as "300x250, 728x90, fluid".
 *
 * @param string $text Sizes text.
 * @return array|null Sizes, or null when a token is not a size.
 */
function ad_manager_parse_sizes( string $text ): ?array {
	$sizes = array();

	foreach ( preg_split( '/[\s,;]+/', strtolower( str_replace( '×', 'x', $text ) ), -1, PREG_SPLIT_NO_EMPTY ) as $token ) {
		if ( 'fluid' === $token ) {
			$size = 'fluid';
		} elseif ( preg_match( '/^(\d{1,4})x(\d{1,4})$/', $token, $match ) && (int) $match[1] > 0 && (int) $match[2] > 0 ) {
			$size = array( (int) $match[1], (int) $match[2] );
		} else {
			return null;
		}

		if ( ! in_array( $size, $sizes, true ) ) {
			$sizes[] = $size;
		}
	}

	return $sizes;
}

/**
 * Formats sizes back to "300x250, fluid".
 *
 * @param array $sizes Sizes.
 */
function ad_manager_format_sizes( array $sizes ): string {
	return implode(
		', ',
		array_map( fn( $size ) => is_array( $size ) ? "{$size[0]}x{$size[1]}" : $size, $sizes )
	);
}

/**
 * Every size used in any breakpoint, without repeats.
 *
 * @param array $mapping Breakpoints.
 */
function ad_manager_all_sizes( array $mapping ): array {
	$all = array();

	foreach ( $mapping as $row ) {
		foreach ( $row['sizes'] as $size ) {
			if ( ! in_array( $size, $all, true ) ) {
				$all[] = $size;
			}
		}
	}

	return $all;
}

/**
 * Reads an ad from its post.
 *
 * @param WP_Post $post Ad post.
 * @return array{id: int, status: string, adId: string, slot: string, channel: string, mapping: array}
 */
function ad_manager_get_ad( WP_Post $post ): array {
	$mapping = get_post_meta( $post->ID, '_ad_manager_mapping', true );
	$channel = (string) get_post_meta( $post->ID, '_ad_manager_channel', true );

	return array(
		'id'      => $post->ID,
		'status'  => $post->post_status,
		'adId'    => (string) get_post_meta( $post->ID, '_ad_manager_ad_id', true ),
		'slot'    => (string) get_post_meta( $post->ID, '_ad_manager_slot', true ),
		'channel' => in_array( $channel, AD_MANAGER_CHANNELS, true ) ? $channel : 'web',
		'mapping' => is_array( $mapping ) ? $mapping : array(),
	);
}

/**
 * Whether an ad has everything needed to be served.
 *
 * @param array $ad Ad data.
 */
function ad_manager_is_complete( array $ad ): bool {
	return '' !== $ad['adId'] && '' !== $ad['slot'] && array() !== ad_manager_all_sizes( $ad['mapping'] );
}

/**
 * Returns the full ad unit path. A slot without a leading slash is an ad unit
 * code, prefixed with the network code from the settings.
 *
 * @param string $slot Saved slot.
 * @return string Full path, or empty when the network code is missing.
 */
function ad_manager_resolve_slot( string $slot ): string {
	if ( str_starts_with( $slot, '/' ) ) {
		return $slot;
	}

	$network = ad_manager_settings()['network_code'];

	return '' !== $network && '' !== $slot ? "/{$network}/{$slot}" : '';
}

/**
 * Published, complete ads keyed by adId, loaded once per request.
 *
 * @return array<string, array>
 */
function ad_manager_published_ads(): array {
	static $ads = null;

	if ( null === $ads ) {
		$ads = array();

		$posts = get_posts(
			array(
				'post_type'        => AD_MANAGER_POST_TYPE,
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => false,
			)
		);

		foreach ( $posts as $post ) {
			$ad = ad_manager_get_ad( $post );

			if ( ad_manager_is_complete( $ad ) ) {
				$ads[ $ad['adId'] ] = $ad;
			}
		}
	}

	return $ads;
}

/**
 * Whether another ad already uses this adId. Trashed ads do not count.
 *
 * @param string $ad_id   Ad identifier.
 * @param int    $exclude Post being edited.
 */
function ad_manager_ad_id_taken( string $ad_id, int $exclude ): bool {
	return (bool) get_posts(
		array(
			'post_type'    => AD_MANAGER_POST_TYPE,
			'post_status'  => 'any',
			'numberposts'  => 1,
			'fields'       => 'ids',
			'post__not_in' => $exclude ? array( $exclude ) : array(),
			'meta_key'     => '_ad_manager_ad_id', // phpcs:ignore WordPress.DB.SlowDBQuery -- Few ads, admin only.
			'meta_value'   => $ad_id, // phpcs:ignore WordPress.DB.SlowDBQuery -- Few ads, admin only.
		)
	);
}

/**
 * Validates the edit form. Each invalid field keeps its current value.
 *
 * @param array $input   Submitted fields.
 * @param int   $post_id Post being edited.
 * @param array $current Current ad data.
 * @return array{0: array, 1: string[]} Final values and error messages.
 */
function ad_manager_validate( array $input, int $post_id, array $current ): array {
	$values = $current;
	$errors = array();
	$text   = fn( string $key ): string => is_scalar( $input[ $key ] ?? null ) ? sanitize_text_field( (string) $input[ $key ] ) : '';

	$ad_id = $text( 'adId' );

	if ( ! preg_match( '/^[A-Za-z0-9_-]+$/', $ad_id ) ) {
		$errors[] = __( 'El adId es obligatorio y solo admite letras, números, guiones y guiones bajos.', 'ad-manager-ads' );
	} elseif ( ad_manager_ad_id_taken( $ad_id, $post_id ) ) {
		/* translators: %s: ad identifier. */
		$errors[] = sprintf( __( 'Ya existe otro anuncio con el adId %s.', 'ad-manager-ads' ), $ad_id );
	} else {
		$values['adId'] = $ad_id;
	}

	$slot = $text( 'slot' );

	if ( preg_match( '#^/\d+(,\d+)?(/[^\s/]+)+$#', $slot ) ) {
		$values['slot'] = $slot;
	} elseif ( preg_match( '#^[^\s/]+(/[^\s/]+)*$#', $slot ) ) {
		if ( '' === ad_manager_settings()['network_code'] ) {
			$errors[] = __( 'Para escribir solo el nombre del bloque, configura antes el código de red. Si no, escribe la ruta completa, como /4482706/nombre.', 'ad-manager-ads' );
		} else {
			$values['slot'] = $slot;
		}
	} else {
		$errors[] = __( 'El slot debe ser una ruta de Google Ad Manager, como /4482706/nombre.', 'ad-manager-ads' );
	}

	$channel           = $text( 'channel' );
	$values['channel'] = in_array( $channel, AD_MANAGER_CHANNELS, true ) ? $channel : 'web';

	$rows         = array();
	$mapping_ok   = true;
	$mapping_rows = is_array( $input['mapping'] ?? null ) ? $input['mapping'] : array();

	foreach ( $mapping_rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}

		$from       = is_scalar( $row['from'] ?? null ) ? trim( (string) $row['from'] ) : '';
		$sizes_text = is_scalar( $row['sizes'] ?? null ) ? trim( (string) $row['sizes'] ) : '';

		if ( '' === $from && '' === $sizes_text ) {
			continue;
		}

		$sizes = ad_manager_parse_sizes( $sizes_text );

		if ( ! ctype_digit( $from ) ) {
			$mapping_ok = false;
			$errors[]   = __( 'Cada fila de tamaños necesita un ancho mínimo en píxeles (0 para todos los anchos).', 'ad-manager-ads' );
		} elseif ( null === $sizes ) {
			$mapping_ok = false;
			/* translators: %s: sizes as typed. */
			$errors[] = sprintf( __( 'Tamaños no válidos: "%s". Usa el formato 300x250, 728x90 o fluid.', 'ad-manager-ads' ), $sizes_text );
		} elseif ( isset( $rows[ (int) $from ] ) ) {
			$mapping_ok = false;
			/* translators: %d: viewport width. */
			$errors[] = sprintf( __( 'El ancho %d está repetido.', 'ad-manager-ads' ), (int) $from );
		} else {
			$rows[ (int) $from ] = $sizes;
		}
	}

	if ( $mapping_ok ) {
		ksort( $rows );
		$mapping = array();

		foreach ( $rows as $from => $sizes ) {
			$mapping[] = array(
				'from'  => $from,
				'sizes' => $sizes,
			);
		}

		if ( array() === ad_manager_all_sizes( $mapping ) ) {
			$errors[] = __( 'Añade al menos un tamaño.', 'ad-manager-ads' );
		} else {
			$values['mapping'] = $mapping;
		}
	}

	return array( $values, $errors );
}
