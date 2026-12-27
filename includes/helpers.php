<?php
/**
 * Parsing helpers that work with or without WPBakery loaded.
 */

defined( 'ABSPATH' ) || exit;

/** Items of a param_group: WPBakery stores them as urlencoded JSON. */
function rma_parse_items( $value ) {
	if ( is_array( $value ) ) {
		return $value;
	}
	if ( ! is_string( $value ) || '' === $value ) {
		return array();
	}
	if ( function_exists( 'vc_param_group_parse_atts' ) ) {
		$items = vc_param_group_parse_atts( $value );
	} else {
		$items = json_decode( urldecode( $value ), true );
	}
	return is_array( $items ) ? array_values( array_filter( $items, 'is_array' ) ) : array();
}

/** A vc_link value ("url:...|title:...|target:...|rel:...") as an array. */
function rma_parse_link( $value ) {
	$link = array( 'url' => '', 'title' => '', 'target' => '', 'rel' => '' );
	if ( ! is_string( $value ) || '' === $value ) {
		return $link;
	}
	if ( function_exists( 'vc_build_link' ) ) {
		return array_merge( $link, array_intersect_key( (array) vc_build_link( $value ), $link ) );
	}
	foreach ( explode( '|', $value ) as $pair ) {
		$parts = explode( ':', $pair, 2 );
		if ( 2 === count( $parts ) && array_key_exists( $parts[0], $link ) ) {
			$link[ $parts[0] ] = trim( rawurldecode( $parts[1] ) );
		}
	}
	return $link;
}

/** A CSS color typed in a color picker, or '' when it is not a plain color value. */
function rma_css_color( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}
	if ( preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([\d\s.,%]+\)|hsla?\([\d\s.,%deg]+\)|[a-z]+)$/i', $value ) ) {
		return $value;
	}
	return '';
}

/** An aspect ratio as CSS: "16/9", "16:9", "16 / 9" or one number ("1.5"); else empty. */
function rma_css_aspect( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^(\d+(?:\.\d+)?)\s*[\/:]\s*(\d+(?:\.\d+)?)$/', $value, $m ) && (float) $m[1] > 0 && (float) $m[2] > 0 ) {
		return ( $m[1] + 0 ) . '/' . ( $m[2] + 0 );
	}
	if ( is_numeric( $value ) && (float) $value > 0 ) {
		return (string) ( $value + 0 );
	}
	return '';
}

/** A CSS length such as 12px, 1.5rem or 40%; a bare number is taken as px. Never negative. */
function rma_css_length( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^(\d+(?:\.\d+)?)(px|rem|em|%|vw|vh)?$/', $value, $m ) ) {
		return ( $m[1] + 0 ) . ( isset( $m[2] ) && '' !== $m[2] ? $m[2] : 'px' );
	}
	return '';
}
