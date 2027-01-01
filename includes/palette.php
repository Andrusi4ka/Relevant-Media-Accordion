<?php
/**
 * The colors the color fields and the editors' text color offer: the theme's colors
 * (WoodMart's Theme Settings, any theme's theme.json palette), then black, white and greys.
 * As Relevant Slider's palette.
 */

defined( 'ABSPATH' ) || exit;

/** A CSS color as "#rrggbb" (lowercase), from #rgb, #rrggbb or rgb()/rgba() (alpha dropped); '' otherwise. */
function rma_hex( $value ) {
	$value = strtolower( trim( (string) $value ) );
	if ( preg_match( '/^#([0-9a-f]{3})$/', $value, $m ) ) {
		$value = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
	}
	if ( preg_match( '/^#[0-9a-f]{6}$/', $value ) ) {
		return $value;
	}
	if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*[\d.]+\s*)?\)$/', $value, $m ) ) {
		return sprintf( '#%02x%02x%02x', min( 255, (int) $m[1] ), min( 255, (int) $m[2] ), min( 255, (int) $m[3] ) );
	}
	return '';
}

/** The theme's colors: array of array( 'color' => '#rrggbb', 'name' => string, 'key' => string ). */
function rma_theme_colors() {
	$colors = array();

	if ( 'woodmart' === get_template() ) {
		$options = get_option( 'xts-woodmart-options' );
		$names   = array(
			'primary-color'   => __( 'Primary color', 'relevant-media-accordion' ),
			'secondary-color' => __( 'Secondary color', 'relevant-media-accordion' ),
			'link-color'      => __( 'Link color', 'relevant-media-accordion' ),
		);
		foreach ( $names as $key => $name ) {
			$value = is_array( $options ) && isset( $options[ $key ] ) ? $options[ $key ] : '';
			if ( is_array( $value ) ) {
				$value = isset( $value['idle'] ) ? $value['idle'] : '';
			}
			$colors[] = array( 'color' => rma_hex( $value ), 'name' => $name, 'key' => $key );
		}
	}

	if ( function_exists( 'wp_get_global_settings' ) ) {
		$palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
		foreach ( is_array( $palette ) ? $palette : array() as $entry ) {
			if ( is_array( $entry ) && isset( $entry['color'] ) ) {
				$colors[] = array(
					'color' => rma_hex( $entry['color'] ),
					'name'  => isset( $entry['name'] ) ? sanitize_text_field( (string) $entry['name'] ) : '',
					'key'   => isset( $entry['slug'] ) ? sanitize_key( $entry['slug'] ) : '',
				);
			}
		}
	}

	return array_values( array_filter( $colors, function ( $entry ) {
		return '' !== $entry['color'];
	} ) );
}

/** The theme's colors, then black, white and greys; each color once. */
function rma_palette() {
	$basic = array(
		array( 'color' => '#000000', 'name' => __( 'Black', 'relevant-media-accordion' ), 'key' => '' ),
		array( 'color' => '#444444', 'name' => __( 'Dark gray', 'relevant-media-accordion' ), 'key' => '' ),
		array( 'color' => '#888888', 'name' => __( 'Gray', 'relevant-media-accordion' ), 'key' => '' ),
		array( 'color' => '#cccccc', 'name' => __( 'Light gray', 'relevant-media-accordion' ), 'key' => '' ),
		array( 'color' => '#ffffff', 'name' => __( 'White', 'relevant-media-accordion' ), 'key' => '' ),
	);
	$all  = array();
	$seen = array();
	foreach ( array_merge( rma_theme_colors(), $basic ) as $entry ) {
		if ( isset( $seen[ $entry['color'] ] ) ) {
			continue;
		}
		$seen[ $entry['color'] ] = true;
		$entry['name']           = '' !== $entry['name'] ? $entry['name'] : $entry['color'];
		$all[]                   = $entry;
	}
	return $all;
}

/** The palette as TinyMCE's textcolor takes it (textcolor_map): "RRGGBB", name, … */
function rma_tinymce_color_map() {
	$map = array();
	foreach ( rma_palette() as $entry ) {
		$map[] = strtoupper( substr( $entry['color'], 1 ) );
		$map[] = $entry['name'];
	}
	return $map;
}

/**
 * The colors the accordion uses when a color field is empty, as the front end
 * resolves them (frontend.css): the theme's, else the plain fallbacks.
 */
function rma_theme_defaults() {
	$font = array( 'title' => '', 'text' => '' );
	if ( 'woodmart' === get_template() ) {
		$options = get_option( 'xts-woodmart-options' );
		foreach ( array( 'primary-font' => 'title', 'text-font' => 'text' ) as $key => $part ) {
			if ( is_array( $options ) && isset( $options[ $key ][0]['color'] ) ) {
				$font[ $part ] = rma_hex( $options[ $key ][0]['color'] );
			}
		}
	}
	$title = $font['title'];
	$text  = $font['text'];
	return array(
		'accent_color' => rma_theme_primary(),
		'title_color'  => $title ? $title : '#16222b',
		'text_color'   => $text ? $text : '#55616b',
		'border_color' => 'rgba(0,0,0,0.12)',
		'overlay_color' => '#0b1a26',
	);
}

/** The theme's primary color, what the accent falls back to when left empty. */
function rma_theme_primary() {
	foreach ( rma_theme_colors() as $entry ) {
		if ( 'primary-color' === $entry['key'] || 'primary' === $entry['key'] ) {
			return $entry['color'];
		}
	}
	return '#0ebac5';
}

/** The theme's text size in px, as a number ("18"): WoodMart's Text font, else 16. */
function rma_theme_text_size() {
	if ( 'woodmart' === get_template() ) {
		$options = get_option( 'xts-woodmart-options' );
		$size    = is_array( $options ) && isset( $options['text-font'][0]['font-size'] ) ? (string) $options['text-font'][0]['font-size'] : '';
		if ( preg_match( '/^\d+(\.\d+)?/', $size, $m ) ) {
			return $m[0];
		}
	}
	return '16';
}
