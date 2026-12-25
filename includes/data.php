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
		'image_position' => 'right',
		'open_first'     => 'yes',
		'multiple'       => '',
		'collapsible'    => 'yes',
		'title_tag'      => 'h3',
		'button_style'   => 'theme',
		'list_width'     => '50',
		'gap'            => '',
		'image_ratio'    => '4-3',
		'image_size'     => 'large',
		'image_radius'   => '',
		'sticky'         => 'yes',
		'mobile_image'   => 'inside',
		'title_color'    => '',
		'text_color'     => '',
		'accent_color'   => '',
		'border_color'   => '',
		'el_class'       => '',
	);
}

/** Allowed values of the choice settings; the first one is the fallback. */
function rma_setting_choices() {
	return array(
		'image_position' => array( 'right', 'left' ),
		'title_tag'      => array( 'h3', 'h2', 'h4', 'h5', 'div' ),
		'button_style'   => array( 'theme', 'link' ),
		'list_width'     => array( '50', '40', '45', '55', '60' ),
		'image_ratio'    => array( '4-3', '3-2', '16-9', '1-1', '3-4', 'fill' ),
		'image_size'     => array( 'large', 'medium_large', 'full' ),
		'mobile_image'   => array( 'inside', 'hide' ),
	);
}

function rma_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	$out   = array();
	foreach ( rma_settings_defaults() as $key => $default ) {
		$value = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : null;
		if ( in_array( $key, array( 'open_first', 'multiple', 'collapsible', 'sticky' ), true ) ) {
			// A checkbox: absent from a saved form means off. Defaults apply only when the key is missing entirely.
			$out[ $key ] = null === $value ? $default : ( in_array( $value, array( 'yes', '1', 'on', 'true' ), true ) ? 'yes' : '' );
			continue;
		}
		$choices = rma_setting_choices();
		if ( isset( $choices[ $key ] ) ) {
			$out[ $key ] = in_array( $value, $choices[ $key ], true ) ? $value : $default;
			continue;
		}
		if ( substr( $key, -6 ) === '_color' ) {
			$out[ $key ] = rma_css_color( (string) $value );
			continue;
		}
		if ( in_array( $key, array( 'gap', 'image_radius' ), true ) ) {
			$out[ $key ] = rma_css_length( (string) $value );
			continue;
		}
		$out[ $key ] = null === $value ? $default : implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', $value ) ) );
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
			'title'            => sanitize_text_field( $raw['title'] ),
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
		if ( '' === $item['title'] && '' === trim( $item['text'] ) && ! $item['image'] ) {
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
