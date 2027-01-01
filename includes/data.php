<?php
/**
 * The data of an accordion: items and settings, their defaults and sanitizing.
 * Saved accordions (post type rma_accordion) and the inline WPBakery element both end up in this shape.
 */

defined( 'ABSPATH' ) || exit;

function rma_item_defaults() {
	return array(
		'title'            => '',
		'icon_type'        => 'none', // none | builtin | image | fontawesome (WPBakery icon library)
		'icon'             => '',     // built-in icon key
		'icon_image'       => 0,
		'icon_fontawesome' => '',
		'text'             => '',
		'btn_text'         => '',
		'btn_url'          => '',
		'btn_new_tab'      => '',
		'image'            => 0,
	);
}

function rma_settings_defaults() {
	return array(
		// accordion | cover (the image behind the titles) | split (the image between the items) | tabs (the items in a row under it).
		'layout'         => 'accordion',
		'switch_on'      => 'hover', // hover | click: what shows an item in the layouts other than accordion
		'overlay_color'  => '',      // cover: the shade over the image
		'image_position' => 'right',
		'open_first'     => 'yes',
		'multiple'       => '',
		'collapsible'    => 'yes',
		// A closed item: its title, or also the first lines of its text (tablet, mobile: empty takes the larger device's).
		'closed_show'         => 'title',
		'closed_lines'        => '2',
		'closed_lines_tablet' => '',
		'closed_lines_mobile' => '',
		'title_tag'      => 'h3',
		// The button, as Relevant Slider's (Button page): style, shape and size as WoodMart's buttons.
		'button_style'            => 'flat',
		'button_shape'            => 'rectangle',
		'button_size'             => 'default',
		'button_icon_type'        => 'none',
		'button_icon'             => 'arrow',
		'button_icon_image'       => '',
		'button_icon_side'        => 'right',
		'button_color'            => '',
		'button_color_hover'      => '',
		'button_text_color'       => '',
		'button_text_color_hover' => '',
		'list_width'     => '50',
		'gap'            => '',
		// Tablet (769–1024px): empty takes the desktop's value. Phones have one column.
		'image_position_tablet' => '',
		'list_width_tablet'     => '',
		'gap_tablet'            => '',
		// The image's frame: its aspect ratio ("16/9"; empty: 4/3), how the image fills it and where it sits.
		'image_frame'    => 'aspect',
		'image_aspect'   => '',
		'image_height'        => '',
		'image_height_tablet' => '',
		'image_height_mobile' => '',
		'image_fit'      => 'cover',
		'image_object_position' => '',
		// Tablet and mobile: empty takes the next larger device's value.
		'image_aspect_tablet'          => '',
		'image_aspect_mobile'          => '',
		'image_object_position_tablet' => '',
		'image_object_position_mobile' => '',
		'image_radius_tablet'          => '',
		'image_radius_mobile'          => '',
		'image_size'     => 'large',
		'image_radius'   => '',
		'sticky'         => 'yes',
		'mobile_image'   => 'inside',
		'icon_bg_shape'         => 'circle',
		'icon_square'           => '',
		'icon_image_fit'        => 'inside',
		'icon_size'             => '',
		'icon_size_tablet'      => '',
		'icon_size_mobile'      => '',
		'icon_color'            => '',
		'icon_color_open'       => '',
		'icon_bg_color'         => '',
		'icon_bg_color_open'    => '',
		'icon_border_color'      => '',
		'icon_border_color_open' => '',
		'title_color'       => '',
		'title_color_hover' => '',
		'title_fade'        => 'yes',
		'title_size'        => '',
		'title_size_tablet' => '',
		'title_size_mobile' => '',
		'title_weight'      => '',
		'text_font'                => '',
		'text_size_mode'           => '',
		'text_size'                => '',
		'text_size_tablet'         => '',
		'text_size_mobile'         => '',
		'text_line_height'         => '',
		'text_line_height_tablet'  => '',
		'text_line_height_mobile'  => '',
		'text_weight'              => '',
		'title_line_height'        => '',
		'title_line_height_tablet' => '',
		'title_line_height_mobile' => '',
		'text_color'     => '',
		'accent_color'   => '',
		'border_color'   => '',
		'item_style'     => 'lines',
		'show_sign'      => 'yes',
		'item_border'    => '',
		'item_bg'        => '',
		'item_bg_open'   => '',
		'item_radius'    => '',
		'item_radius_tablet' => '',
		'item_radius_mobile' => '',
		'item_gap'       => '',
		'item_gap_tablet' => '',
		'item_gap_mobile' => '',
		'el_class'       => '',
	);
}

/**
 * The fonts the text can take: the theme's text font (Default), its title font, its secondary font,
 * named as WoodMart's Theme Settings set them (as its Text block element lists them).
 */
function rma_text_fonts() {
	$names = array( 'title' => '', 'secondary' => '' );
	if ( 'woodmart' === get_template() ) {
		$options = get_option( 'xts-woodmart-options' );
		foreach ( array( 'primary-font' => 'title', 'secondary-font' => 'secondary' ) as $key => $font ) {
			$family = is_array( $options ) && isset( $options[ $key ][0]['font-family'] ) ? (string) $options[ $key ][0]['font-family'] : '';
			// Not a name: a variable (another font of the theme's) or the system stack.
			if ( '' !== $family && false === strpos( $family, 'var(' ) && 'System font stack' !== $family ) {
				$names[ $font ] = $family;
			}
		}
	}
	return array(
		''          => __( 'Default', 'relevant-media-accordion' ),
		/* translators: %s: a font's name. */
		'title'     => $names['title'] ? sprintf( __( 'Title font (%s)', 'relevant-media-accordion' ), $names['title'] ) : __( 'Title font', 'relevant-media-accordion' ),
		/* translators: %s: a font's name. */
		'secondary' => $names['secondary'] ? sprintf( __( 'Secondary font (%s)', 'relevant-media-accordion' ), $names['secondary'] ) : __( 'Secondary font', 'relevant-media-accordion' ),
	);
}

/** Font weights, as Relevant Slider lists them; '': the theme's. */
function rma_font_weights() {
	return array(
		''    => __( 'Default', 'relevant-media-accordion' ),
		'100' => '100',
		'200' => '200',
		'300' => '300',
		'400' => __( '400 (normal)', 'relevant-media-accordion' ),
		'500' => '500',
		'600' => '600',
		'700' => __( '700 (bold)', 'relevant-media-accordion' ),
		'800' => '800',
		'900' => '900',
	);
}

/** Where the image sits in its frame, as WoodMart's Image element (WPBakery) lists it. */
function rma_object_positions() {
	return array(
		''              => __( 'Default', 'relevant-media-accordion' ),
		'left top'      => __( 'Left Top', 'relevant-media-accordion' ),
		'left center'   => __( 'Left Center', 'relevant-media-accordion' ),
		'left bottom'   => __( 'Left Bottom', 'relevant-media-accordion' ),
		'center top'    => __( 'Center Top', 'relevant-media-accordion' ),
		'center center' => __( 'Center Center', 'relevant-media-accordion' ),
		'center bottom' => __( 'Center Bottom', 'relevant-media-accordion' ),
		'right top'     => __( 'Right Top', 'relevant-media-accordion' ),
		'right center'  => __( 'Right Center', 'relevant-media-accordion' ),
		'right bottom'  => __( 'Right Bottom', 'relevant-media-accordion' ),
	);
}

/** The button's icons (assets/images/button-icon, as Relevant Slider's), by key. */
function rma_button_icons() {
	return array(
		'arrow'    => __( 'Arrow', 'relevant-media-accordion' ),
		'chevron'  => __( 'Chevron', 'relevant-media-accordion' ),
		'external' => __( 'Arrow up right', 'relevant-media-accordion' ),
		'plus'     => __( 'Plus', 'relevant-media-accordion' ),
		'info'     => __( 'Info', 'relevant-media-accordion' ),
		'play'     => __( 'Play', 'relevant-media-accordion' ),
		'download' => __( 'Download', 'relevant-media-accordion' ),
		'phone'    => __( 'Phone', 'relevant-media-accordion' ),
		'mail'     => __( 'Mail', 'relevant-media-accordion' ),
		'cart'     => __( 'Cart', 'relevant-media-accordion' ),
		'calendar' => __( 'Calendar', 'relevant-media-accordion' ),
		'pin'      => __( 'Map pin', 'relevant-media-accordion' ),
	);
}

/** An SVG file of the plugin (assets/images/…) inline, so it takes the text's color; '' if missing. */
function rma_svg_file( $file, $class ) {
	static $cache = array();
	$key = $file . ' ' . $class;
	if ( ! isset( $cache[ $key ] ) ) {
		$path = RMA_DIR . '/assets/images/' . $file;
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$svg           = is_readable( $path ) ? trim( preg_replace( '/<!--.*?-->/s', '', (string) file_get_contents( $path ) ) ) : '';
		$cache[ $key ] = '' !== $svg ? preg_replace( '/^<svg\b/', '<svg class="' . esc_attr( $class ) . '" aria-hidden="true" focusable="false"', $svg ) : '';
	}
	return $cache[ $key ];
}

/** Settings that are a whole number in a range: array( smallest, largest ). Tablet and mobile take their desktop's range. */
function rma_setting_ranges() {
	return array(
		'list_width'   => array( 20, 80 ),
		'closed_lines' => array( 1, 6 ),
	);
}

/** Settings that are a length in pixels only. Tablet and mobile as their desktop, here and below. */
function rma_px_keys() {
	return array( 'image_radius', 'title_size', 'text_size', 'item_radius', 'item_gap', 'icon_size' );
}

/** Settings whose value is a length: a number and its unit. */
function rma_length_keys() {
	return array_merge( rma_px_keys(), array( 'gap', 'image_height' ) );
}

/** The devices a setting has: desktop, and each whose key ({key}_tablet, {key}_mobile) is a setting. */
function rma_setting_devices( $key ) {
	$defaults = rma_settings_defaults();
	$devices  = array( 'desktop' => $key );
	foreach ( array( 'tablet', 'mobile' ) as $device ) {
		if ( array_key_exists( $key . '_' . $device, $defaults ) ) {
			$devices[ $device ] = $key . '_' . $device;
		}
	}
	return $devices;
}

/** CSS classes typed in a field, separated by spaces, each made safe. */
function rma_css_classes( $value ) {
	return implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', trim( (string) $value ) ) ), 'strlen' ) );
}

/** Allowed values of the choice settings; the first one is the fallback. */
function rma_setting_choices() {
	return array(
		'layout'         => array( 'accordion', 'cover', 'split', 'tabs' ),
		'switch_on'      => array( 'hover', 'click' ),
		'image_position' => array( 'right', 'left' ),
		'title_tag'      => array( 'h3', 'h2', 'h4', 'h5', 'div' ),
		'button_style'   => array( 'flat', 'bordered', 'link' ),
		'button_shape'   => array( 'rectangle', 'round', 'rounded' ),
		'button_size'    => array( 'default', 'extra-small', 'small', 'large', 'extra-large' ),
		'button_icon_type' => array( 'none', 'set', 'image' ),
		'button_icon'    => array_keys( rma_button_icons() ),
		'button_icon_side' => array( 'right', 'left' ),
		'closed_show'         => array( 'title', 'text' ),
		'image_position_tablet' => array( '', 'right', 'left' ),
		'image_fit'      => array( 'cover', 'contain' ),
		'image_frame'    => array( 'aspect', 'custom', 'list' ), // list: as tall as the list (Accordion; phones: the aspect ratio)
		'icon_bg_shape'  => array( 'circle', 'circle-border', 'none' ),
		'icon_image_fit' => array( 'inside', 'fill' ),
		'item_style'     => array( 'lines', 'cards', 'bordered', 'minimal', 'none' ),
		'title_weight'   => array_map( 'strval', array_keys( rma_font_weights() ) ),
		'text_weight'    => array_map( 'strval', array_keys( rma_font_weights() ) ),
		'text_font'      => array_keys( rma_text_fonts() ),
		'text_size_mode' => array( '', 'custom' ),
		'image_object_position' => array_keys( rma_object_positions() ),
		'image_object_position_tablet' => array_keys( rma_object_positions() ),
		'image_object_position_mobile' => array_keys( rma_object_positions() ),
		'image_size'     => array( 'large', 'medium_large', 'full' ),
		'mobile_image'   => array( 'inside', 'hide' ),
	);
}

function rma_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	$out   = array();
	// Before 0.4: "theme" (WoodMart's button classes) is now Flat.
	if ( isset( $input['button_style'] ) && 'theme' === $input['button_style'] ) {
		$input['button_style'] = 'flat';
	}
	// Before 0.5: a ratio of a list (4-3, 16-9 … fill) is now the custom aspect ratio; 4:3 and Fill the default.
	if ( ! isset( $input['image_aspect'] ) && isset( $input['image_ratio'] ) && preg_match( '/^(\d+)-(\d+)$/', (string) $input['image_ratio'], $m ) && '4-3' !== $input['image_ratio'] ) {
		$input['image_aspect'] = $m[1] . '/' . $m[2];
	}
	$choices = rma_setting_choices();
	$ranges  = rma_setting_ranges();
	foreach ( rma_settings_defaults() as $key => $default ) {
		$base  = preg_replace( '/_(?:tablet|mobile)$/', '', $key );
		$value = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : null;
		if ( in_array( $key, array( 'open_first', 'multiple', 'collapsible', 'sticky', 'show_sign', 'icon_square', 'title_fade' ), true ) ) {
			// A checkbox: absent from a saved form means off. Defaults apply only when the key is missing entirely.
			$out[ $key ] = null === $value ? $default : ( in_array( $value, array( 'yes', '1', 'on', 'true' ), true ) ? 'yes' : '' );
			continue;
		}
		if ( isset( $choices[ $key ] ) ) {
			$out[ $key ] = in_array( $value, $choices[ $key ], true ) ? $value : $default;
			continue;
		}
		if ( isset( $ranges[ $base ] ) ) {
			$out[ $key ] = is_numeric( $value ) ? (string) min( $ranges[ $base ][1], max( $ranges[ $base ][0], (int) round( (float) $value ) ) ) : $default;
			continue;
		}
		if ( 'image_aspect' === $base ) {
			$out[ $key ] = rma_css_aspect( (string) $value );
			continue;
		}
		// Line height: a number (1.3) or pixels (28px).
		if ( in_array( $base, array( 'title_line_height', 'text_line_height' ), true ) ) {
			$out[ $key ] = preg_match( '/^(\d+(?:\.\d+)?)(px)?$/', str_replace( ',', '.', (string) $value ), $m ) && (float) $m[1] > 0 ? ( $m[1] + 0 ) . ( isset( $m[2] ) ? $m[2] : '' ) : '';
			continue;
		}
		// Pixels only ("12" or "12px").
		if ( in_array( $base, rma_px_keys(), true ) ) {
			$out[ $key ] = preg_match( '/^(\d+(?:\.\d+)?)(px)?$/', (string) $value, $m ) ? ( $m[1] + 0 ) . 'px' : '';
			continue;
		}
		if ( 'button_icon_image' === $key ) {
			$out[ $key ] = absint( $value ) ? (string) absint( $value ) : '';
			continue;
		}
		if ( substr( $key, -6 ) === '_color' || substr( $key, -12 ) === '_color_hover' || substr( $key, -11 ) === '_color_open' || in_array( $key, array( 'item_border', 'item_bg', 'item_bg_open' ), true ) ) {
			$out[ $key ] = rma_css_color( (string) $value );
			continue;
		}
		if ( in_array( $base, rma_length_keys(), true ) ) {
			$out[ $key ] = rma_css_length( (string) $value );
			continue;
		}
		$out[ $key ] = null === $value ? $default : rma_css_classes( $value );
	}
	return $out;
}

function rma_sanitize_items( $input ) {
	$items = array();
	if ( ! is_array( $input ) ) {
		return $items;
	}
	foreach ( $input as $raw ) {
		if ( ! is_array( $raw ) ) {
			continue;
		}
		$raw  = wp_parse_args( $raw, rma_item_defaults() );
		$item = array(
			'title'            => sanitize_text_field( (string) $raw['title'] ),
			'icon_type'        => in_array( $raw['icon_type'], array( 'none', 'builtin', 'image', 'fontawesome' ), true ) ? $raw['icon_type'] : 'none',
			'icon'             => array_key_exists( (string) $raw['icon'], rma_icons() ) ? (string) $raw['icon'] : '',
			'icon_image'       => absint( $raw['icon_image'] ),
			'icon_fontawesome' => preg_replace( '/[^a-z0-9 _-]/i', '', (string) $raw['icon_fontawesome'] ),
			'text'             => wp_kses_post( (string) $raw['text'] ),
			'btn_text'         => sanitize_text_field( $raw['btn_text'] ),
			'btn_url'          => esc_url_raw( trim( (string) $raw['btn_url'] ) ),
			'btn_new_tab'      => ! empty( $raw['btn_new_tab'] ) ? '1' : '',
			'image'            => absint( $raw['image'] ),
		);
		// An entirely empty row (a new item left unfilled) is dropped.
		if ( '' === trim( wp_strip_all_tags( $item['title'] ) ) && '' === trim( wp_strip_all_tags( $item['text'] ) ) && ! $item['image'] ) {
			continue;
		}
		$items[] = $item;
	}
	return $items;
}

/** Items of an inline WPBakery element (param_group with a vc_link button) in the common shape. */
function rma_items_from_wpbakery( $value ) {
	$items = array();
	foreach ( rma_parse_items( $value ) as $raw ) {
		$link             = rma_parse_link( isset( $raw['link'] ) ? $raw['link'] : '' );
		$raw['btn_text']  = $link['title'];
		$raw['btn_url']   = $link['url'];
		$raw['btn_new_tab'] = '_blank' === trim( $link['target'] ) ? '1' : '';
		$items[]          = $raw;
	}
	return rma_sanitize_items( $items );
}

/** A published saved accordion as array( items, settings ), or null. */
function rma_get_saved( $id ) {
	$post = $id ? get_post( $id ) : null;
	if ( ! $post || 'rma_accordion' !== $post->post_type || 'publish' !== $post->post_status ) {
		return null;
	}
	$items    = get_post_meta( $post->ID, '_rma_items', true );
	$settings = get_post_meta( $post->ID, '_rma_settings', true );
	return array(
		'items'    => is_array( $items ) ? $items : array(),
		'settings' => rma_sanitize_settings( is_array( $settings ) ? $settings : array() ),
	);
}

/** The published accordions to choose from in the editors: id => name. */
function rma_accordion_names() {
	$names = array();
	foreach ( get_posts( array( 'post_type' => 'rma_accordion', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $post ) {
		$names[ $post->ID ] = ( $post->post_title ? $post->post_title : __( '(no name)', 'relevant-media-accordion' ) ) . ' (#' . $post->ID . ')';
	}
	return $names;
}
