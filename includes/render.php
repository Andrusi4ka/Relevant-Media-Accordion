<?php
/**
 * Front-end output. One renderer for every way in:
 * [rel_media_accordion id="12"]  a saved accordion (Media Accordion menu)
 * [rel_media_accordion items=""] the inline WPBakery element
 * the block "Media Accordion" (block editor)
 */

defined( 'ABSPATH' ) || exit;

function rma_shortcode( $atts, $content = '', $tag = 'rel_media_accordion' ) {
	$atts = is_array( $atts ) ? $atts : array();

	if ( ! empty( $atts['id'] ) && is_scalar( $atts['id'] ) ) {
		$saved = rma_get_saved( absint( $atts['id'] ) );
		if ( ! $saved ) {
			return '';
		}
		$settings = $saved['settings'];
		if ( ! empty( $atts['class'] ) && is_scalar( $atts['class'] ) ) {
			$settings['el_class'] = trim( $settings['el_class'] . ' ' . sanitize_html_class( $atts['class'] ) );
		}
		return rma_render_accordion( $saved['items'], $settings, array( 'el_id' => isset( $atts['el_id'] ) ? (string) $atts['el_id'] : '' ) );
	}

	// Inline element: every setting is an attribute.
	$items    = rma_items_from_wpbakery( isset( $atts['items'] ) ? $atts['items'] : '' );
	$settings = rma_sanitize_settings( array_intersect_key( $atts, rma_settings_defaults() ) );
	$extra    = array(
		'el_id' => isset( $atts['el_id'] ) ? (string) $atts['el_id'] : '',
		'css'   => isset( $atts['css'] ) ? (string) $atts['css'] : '',
	);
	return rma_render_accordion( $items, $settings, $extra );
}

function rma_render_accordion( $items, $settings, $extra = array() ) {
	if ( ! $items ) {
		return '';
	}
	$s     = wp_parse_args( $settings, rma_settings_defaults() );
	$extra = wp_parse_args( $extra, array( 'el_id' => '', 'css' => '' ) );

	wp_enqueue_style( 'rma-frontend' );
	wp_enqueue_script( 'rma-frontend' );

	static $instance = 0;
	$instance++;
	$uid        = 'rma-' . $instance;
	$open_first = 'yes' === $s['open_first'];
	$title_tag  = $s['title_tag'];
	$image_size = $s['image_size'];

	$classes = array(
		'rma',
		'rma--img-' . $s['image_position'],
		'rma--ratio-' . $s['image_ratio'],
		'rma--mobile-' . $s['mobile_image'],
	);
	if ( 'yes' === $s['sticky'] ) {
		$classes[] = 'rma--sticky';
	}
	if ( '' !== $s['el_class'] ) {
		$classes[] = $s['el_class'];
	}
	if ( '' !== $extra['css'] && function_exists( 'vc_shortcode_custom_css_class' ) ) {
		$classes[] = vc_shortcode_custom_css_class( $extra['css'], ' ' );
	}

	$vars = array( '--rma-list' => (int) $s['list_width'] . '%' );
	foreach ( array( 'gap' => '--rma-gap', 'image_radius' => '--rma-radius', 'title_color' => '--rma-title', 'text_color' => '--rma-text', 'accent_color' => '--rma-accent', 'border_color' => '--rma-border' ) as $key => $var ) {
		if ( '' !== $s[ $key ] ) {
			$vars[ $var ] = $s[ $key ];
		}
	}
	$style = '';
	foreach ( $vars as $var => $val ) {
		$style .= $var . ':' . $val . ';';
	}

	$list  = '';
	$media = '';
	foreach ( array_values( $items ) as $i => $item ) {
		$item     = wp_parse_args( $item, rma_item_defaults() );
		$is_open  = $open_first && 0 === $i;
		$image_id = absint( $item['image'] );
		$t_id     = $uid . '-t' . $i;
		$p_id     = $uid . '-p' . $i;

		// Icon.
		$icon = '';
		if ( 'builtin' === $item['icon_type'] ) {
			$icon = rma_icon_svg( $item['icon'] );
		} elseif ( 'image' === $item['icon_type'] && $item['icon_image'] ) {
			$icon = wp_get_attachment_image( absint( $item['icon_image'] ), 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) );
		} elseif ( 'fontawesome' === $item['icon_type'] && '' !== $item['icon_fontawesome'] ) {
			if ( function_exists( 'vc_icon_element_fonts_enqueue' ) ) {
				vc_icon_element_fonts_enqueue( 'fontawesome' );
			}
			$icon = '<i class="' . esc_attr( $item['icon_fontawesome'] ) . '" aria-hidden="true"></i>';
		}

		// Body: text and button.
		$body = '';
		if ( '' !== trim( $item['text'] ) ) {
			$body .= '<div class="rma-text">' . wpautop( wp_kses_post( $item['text'] ) ) . '</div>';
		}
		if ( '' !== $item['btn_url'] ) {
			$label     = '' !== $item['btn_text'] ? $item['btn_text'] : __( 'Read more', 'relevant-media-accordion' );
			$btn_class = 'rma-btn rma-btn--' . $s['button_style'];
			if ( 'theme' === $s['button_style'] ) {
				// WoodMart button classes; elsewhere .rma-btn--theme gives the button its own look.
				$btn_class .= ' btn btn-style-default btn-shape-rectangle btn-size-default btn-color-primary';
			}
			$body .= '<p class="rma-action"><a class="' . esc_attr( $btn_class ) . '" href="' . esc_url( $item['btn_url'] ) . '"'
				. ( $item['btn_new_tab'] ? ' target="_blank" rel="noopener"' : '' )
				. '>' . esc_html( $label ) . '</a></p>';
		}
		$inline_image = '';
		if ( $image_id && 'hide' !== $s['mobile_image'] ) {
			$inline_image = '<figure class="rma-inline-media">' . wp_get_attachment_image( $image_id, $image_size, false, array( 'loading' => 'lazy' ) ) . '</figure>';
		}

		$list .= '<div class="rma-item' . ( $is_open ? ' is-open' : '' ) . ( '' !== $icon ? ' has-icon' : '' ) . '" data-index="' . $i . '">'
			. '<' . $title_tag . ' class="rma-heading">'
			. '<button type="button" class="rma-trigger" id="' . esc_attr( $t_id ) . '" aria-expanded="' . ( $is_open ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $p_id ) . '">'
			. ( '' !== $icon ? '<span class="rma-icon">' . $icon . '</span>' : '' )
			. '<span class="rma-title">' . esc_html( $item['title'] ) . '</span>'
			. '<span class="rma-chevron" aria-hidden="true"></span>'
			. '</button></' . $title_tag . '>'
			. '<div class="rma-panel" id="' . esc_attr( $p_id ) . '" role="region" aria-labelledby="' . esc_attr( $t_id ) . '">'
			. '<div class="rma-panel-inner"><div class="rma-body">' . $inline_image . $body . '</div></div></div>'
			. '</div>';

		// The side image of this item; the first one shows while nothing is open.
		$media .= '<figure class="rma-media-item' . ( 0 === $i ? ' is-active' : '' ) . '" data-index="' . $i . '">'
			. ( $image_id ? wp_get_attachment_image( $image_id, $image_size, false, array( 'loading' => 0 === $i ? 'eager' : 'lazy' ) ) : '<span class="rma-media-empty"></span>' )
			. '</figure>';
	}

	return '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"'
		. ( '' !== $extra['el_id'] ? ' id="' . esc_attr( $extra['el_id'] ) . '"' : '' )
		. ' style="' . esc_attr( $style ) . '"'
		. ' data-rma data-multiple="' . ( 'yes' === $s['multiple'] ? '1' : '0' ) . '" data-collapsible="' . ( 'yes' === $s['collapsible'] ? '1' : '0' ) . '">'
		. '<div class="rma-list">' . $list . '</div>'
		. '<div class="rma-media" aria-hidden="true"><div class="rma-media-frame">' . $media . '</div></div>'
		. '</div>';
}
