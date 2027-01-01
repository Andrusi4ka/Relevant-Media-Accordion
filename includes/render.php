<?php
/**
 * Front-end output. One renderer for every way in:
 * [rel_media_accordion id="12"]  a saved accordion (Media Accordion menu)
 * [rel_media_accordion items=""] the inline WPBakery element of 0.2 (kept so pages made with it still show)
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

/** What is in the button: its text and the icon, on the side set. */
function rma_button_label( $text, $icon, $side ) {
	if ( '' === $icon ) {
		return esc_html( $text );
	}
	$text = '<span>' . esc_html( $text ) . '</span>';
	return 'left' === $side ? $icon . $text : $text . $icon;
}

/**
 * What an item's shortcode shows, '' when the item has an image instead. While it runs, accordions
 * in it show nothing (rma_render_accordion): one inside itself would never end.
 */
function rma_item_shortcode( $item ) {
	global $rma_in_shortcode;
	if ( 'shortcode' !== $item['media_type'] || '' === trim( $item['shortcode'] ) ) {
		return '';
	}
	$rma_in_shortcode = true;
	try {
		return trim( do_shortcode( wp_kses_post( $item['shortcode'] ) ) );
	} finally {
		$rma_in_shortcode = false;
	}
}

/** The start of an item's text for its closed state: plain, in one run (paragraphs and list items a space apart). */
function rma_closed_text( $text ) {
	$text = preg_replace( '~<(?:br|/?(?:p|div|li|ul|ol|h[1-6]|blockquote|tr|td|th|figure|figcaption|pre))\b~i', ' $0', (string) $text );
	$text = trim( preg_replace( '/(?:\s|&nbsp;|\x{00A0})+/u', ' ', wp_strip_all_tags( $text ) ) );
	// More than six lines ever show.
	return wp_html_excerpt( $text, 1500 );
}

/**
 * An item of the layouts Cover, Split and Tabs: its title is a button that shows the item's image.
 * Cover shows one item's text at a time (the panel); in the others every text is in view.
 */
function rma_layout_item( $layout, $item, $body, $icon, $title_tag, $i, $count, $t_id, $p_id ) {
	$cover = 'cover' === $layout;
	$place = '';
	if ( 'split' === $layout ) {
		$half  = (int) ceil( $count / 2 );
		$place = ' style="--r:' . ( $i % $half + 1 ) . ';--c:' . ( $i < $half ? 1 : 3 ) . '"';
	}
	$html = '<div class="rma-item' . ( 0 === $i ? ' is-open' : '' ) . ( '' !== $icon ? ' has-icon' : '' ) . ( $place && $i < $half ? ' is-left' : '' ) . '" data-index="' . $i . '"' . $place . '>'
		. '<' . $title_tag . ' class="rma-heading">'
		. '<button type="button" class="rma-trigger" id="' . esc_attr( $t_id ) . '" '
		. ( $cover && '' !== $body ? 'aria-expanded="' . ( 0 === $i ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $p_id ) . '"' : 'aria-pressed="' . ( 0 === $i ? 'true' : 'false' ) . '"' ) . '>'
		. ( '' !== $icon ? '<span class="rma-icon">' . $icon . '</span>' : '' )
		. '<span class="rma-title">' . esc_html( $item['title'] ) . '</span>'
		. '</button></' . $title_tag . '>';
	if ( '' !== $body ) {
		$html .= '<div class="rma-body"' . ( $cover ? ' id="' . esc_attr( $p_id ) . '" role="region" aria-labelledby="' . esc_attr( $t_id ) . '"' : '' ) . '>' . $body . '</div>';
	}
	return $html . '</div>';
}

function rma_render_accordion( $items, $settings, $extra = array() ) {
	global $rma_in_shortcode;
	if ( ! $items || $rma_in_shortcode ) {
		return '';
	}
	$s     = wp_parse_args( $settings, rma_settings_defaults() );
	$extra = wp_parse_args( $extra, array( 'el_id' => '', 'css' => '' ) );

	wp_enqueue_style( 'rma-frontend' );
	wp_enqueue_script( 'rma-frontend' );

	static $instance = 0;
	$instance++;
	$uid        = 'rma-' . $instance;
	// The layouts beside the accordion: one item always shows, its text is not folded.
	$layout     = 'accordion' !== $s['layout'] ? $s['layout'] : '';
	$open_first = $layout || 'yes' === $s['open_first'];
	$title_tag  = $s['title_tag'];
	$image_size = $s['image_size'];
	// How wide the image is on the screen, so the browser takes the smallest sharp file of its srcset:
	// the image column beside the list, the whole width on phones.
	$side        = 100 - (int) $s['list_width'];
	$side_tablet = 100 - (int) ( '' !== $s['list_width_tablet'] ? $s['list_width_tablet'] : $s['list_width'] );
	$sizes       = '(max-width: 768px) 100vw, (max-width: 1024px) ' . $side_tablet . 'vw, ' . $side . 'vw';

	if ( $layout ) {
		$sizes = 'split' === $layout ? '(max-width: 768px) 100vw, 40vw' : '100vw';
	}

	$classes = array(
		'rma',
		'rma--img-' . $s['image_position'],
		'' !== $s['image_position_tablet'] ? 'rma--img-t-' . $s['image_position_tablet'] : '',
		'contain' === $s['image_fit'] ? 'rma--fit-contain' : '',
		'custom' === $s['image_frame'] ? 'rma--frame-custom' : '',
		'list' === $s['image_frame'] ? 'rma--frame-list' : '',
		'rma--items-' . $s['item_style'],
		'yes' === $s['show_sign'] ? '' : 'rma--no-sign',
		'rma--mobile-' . $s['mobile_image'],
	);
	if ( $layout ) {
		// Not the accordion's sides, item style, signs and phone images.
		$classes = array(
			'rma',
			'rma--layout-' . $layout,
			'contain' === $s['image_fit'] ? 'rma--fit-contain' : '',
			'custom' === $s['image_frame'] ? 'rma--frame-custom' : '',
		);
	} elseif ( 'yes' === $s['sticky'] ) {
		$classes[] = 'rma--sticky';
	}
	if ( '' !== $s['el_class'] ) {
		$classes[] = $s['el_class'];
	}
	if ( '' !== $extra['css'] && function_exists( 'vc_shortcode_custom_css_class' ) ) {
		$classes[] = vc_shortcode_custom_css_class( $extra['css'], ' ' );
	}

	$vars = array( '--rma-list' => (int) $s['list_width'] . '%' );
	if ( '' !== $s['list_width_tablet'] ) {
		$vars['--rma-list-t'] = (int) $s['list_width_tablet'] . '%';
	}
	foreach ( array( 'image_height' => '--rma-height', 'image_height_tablet' => '--rma-height-t', 'image_height_mobile' => '--rma-height-m' ) as $key => $var ) {
		if ( 'custom' === $s['image_frame'] && '' !== $s[ $key ] ) {
			$vars[ $var ] = $s[ $key ];
		}
	}
	if ( '' !== $s['image_aspect'] ) {
		$vars['--rma-aspect'] = str_replace( '/', ' / ', $s['image_aspect'] );
	}
	if ( '' !== $s['image_object_position'] ) {
		$vars['--rma-object-position'] = $s['image_object_position'];
	}
	// Tablet (-t) and mobile (-m) values of the image (frontend.css takes the larger device's when unset).
	foreach ( array( 'tablet' => 't', 'mobile' => 'm' ) as $device => $suffix ) {
		if ( '' !== $s[ 'image_aspect_' . $device ] ) {
			$vars[ '--rma-aspect-' . $suffix ] = str_replace( '/', ' / ', $s[ 'image_aspect_' . $device ] );
		}
		if ( '' !== $s[ 'image_object_position_' . $device ] ) {
			$vars[ '--rma-object-position-' . $suffix ] = $s[ 'image_object_position_' . $device ];
		}
		if ( '' !== $s[ 'image_radius_' . $device ] ) {
			$vars[ '--rma-radius-' . $suffix ] = $s[ 'image_radius_' . $device ];
		}
	}
	foreach ( array( 'title_size' => '--rma-title-size', 'title_size_tablet' => '--rma-title-size-t', 'title_size_mobile' => '--rma-title-size-m', 'title_weight' => '--rma-title-weight', 'title_line_height' => '--rma-title-lh', 'title_line_height_tablet' => '--rma-title-lh-t', 'title_line_height_mobile' => '--rma-title-lh-m' ) as $key => $var ) {
		if ( '' !== $s[ $key ] ) {
			$vars[ $var ] = $s[ $key ];
		}
	}
	// The text: its font (the theme's title or secondary one), weight, and with Font size Custom its size and line height.
	$fonts = array( 'title' => 'var(--wd-title-font, inherit)', 'secondary' => 'var(--wd-alternative-font, inherit)' );
	if ( isset( $fonts[ $s['text_font'] ] ) ) {
		$vars['--rma-text-font'] = $fonts[ $s['text_font'] ];
	}
	if ( '' !== $s['text_weight'] ) {
		$vars['--rma-text-weight'] = $s['text_weight'];
	}
	if ( 'custom' === $s['text_size_mode'] ) {
		foreach ( array( 'text_size' => '--rma-text-size', 'text_size_tablet' => '--rma-text-size-t', 'text_size_mobile' => '--rma-text-size-m', 'text_line_height' => '--rma-text-lh', 'text_line_height_tablet' => '--rma-text-lh-t', 'text_line_height_mobile' => '--rma-text-lh-m' ) as $key => $var ) {
			if ( '' !== $s[ $key ] ) {
				$vars[ $var ] = $s[ $key ];
			}
		}
	}
	foreach ( array( 'item_border' => '--rma-item-border', 'item_bg' => '--rma-item-bg', 'item_bg_open' => '--rma-item-bg-open', 'item_radius' => '--rma-item-radius', 'item_radius_tablet' => '--rma-item-radius-t', 'item_radius_mobile' => '--rma-item-radius-m', 'item_gap' => '--rma-item-gap', 'item_gap_tablet' => '--rma-item-gap-t', 'item_gap_mobile' => '--rma-item-gap-m' ) as $key => $var ) {
		if ( '' !== $s[ $key ] ) {
			$vars[ $var ] = $s[ $key ];
		}
	}
	if ( '' !== $s['gap_tablet'] ) {
		$vars['--rma-gap-t'] = $s['gap_tablet'];
	}
	foreach ( array( 'gap' => '--rma-gap', 'image_radius' => '--rma-radius', 'title_color' => '--rma-title', 'title_color_hover' => '--rma-title-hover', 'text_color' => '--rma-text', 'accent_color' => '--rma-accent', 'border_color' => '--rma-border' ) as $key => $var ) {
		if ( '' !== $s[ $key ] ) {
			$vars[ $var ] = $s[ $key ];
		}
	}
	if ( $layout ) {
		unset( $vars['--rma-list'], $vars['--rma-list-t'] );
		$count = count( $items );
		if ( 'cover' === $layout ) {
			$vars['--rma-n']     = $count;
			$vars['--rma-after'] = $count + 2; // the row under the titles: phones have the text there
			if ( '' !== $s['overlay_color'] ) {
				$vars['--rma-shade'] = $s['overlay_color'];
			}
			// An aspect ratio of its own instead of the least height.
			if ( isset( $vars['--rma-aspect'] ) && 'custom' !== $s['image_frame'] ) {
				$vars['--rma-cover-height'] = 'auto';
			}
		} else {
			if ( 'split' === $layout ) {
				$vars['--rma-rows'] = (int) ceil( $count / 2 );
			}
			if ( ! isset( $vars['--rma-aspect'] ) ) {
				$vars['--rma-aspect'] = 'split' === $layout ? '5 / 6' : '21 / 9';
				if ( ! isset( $vars['--rma-aspect-m'] ) && ! isset( $vars['--rma-aspect-t'] ) ) {
					$vars['--rma-aspect-m'] = '4 / 3';
				}
			}
		}
	}
	$closed_text = ! $layout && 'text' === $s['closed_show'];
	if ( $closed_text ) {
		foreach ( array( 'closed_lines' => '--rma-lines', 'closed_lines_tablet' => '--rma-lines-t', 'closed_lines_mobile' => '--rma-lines-m' ) as $key => $var ) {
			if ( '' !== $s[ $key ] ) {
				$vars[ $var ] = $s[ $key ];
			}
		}
	}
	$style = '';
	foreach ( $vars as $var => $val ) {
		$style .= $var . ':' . $val . ';';
	}

	// The button, as Relevant Slider's: style, shape and size classes, its icon, its colors as variables.
	$btn_class = 'rma-btn rma-btn--' . $s['button_style'];
	if ( 'link' !== $s['button_style'] && 'rectangle' !== $s['button_shape'] ) {
		$btn_class .= ' rma-btn--' . $s['button_shape'];
	}
	if ( 'default' !== $s['button_size'] ) {
		$btn_class .= ' rma-btn--' . $s['button_size'];
	}
	$btn_icon = '';
	if ( 'set' === $s['button_icon_type'] ) {
		$btn_icon = rma_svg_file( 'button-icon/' . $s['button_icon'] . '.svg', 'rma-btn__icon' );
	} elseif ( 'image' === $s['button_icon_type'] && $s['button_icon_image'] ) {
		$btn_icon = wp_get_attachment_image( absint( $s['button_icon_image'] ), 'thumbnail', false, array( 'class' => 'rma-btn__icon rma-btn__icon--image', 'alt' => '', 'loading' => 'lazy' ) );
	}
	foreach ( array( 'button_color' => '--rma-btn', 'button_color_hover' => '--rma-btn-hover', 'button_text_color' => '--rma-btn-text', 'button_text_color_hover' => '--rma-btn-text-hover' ) as $key => $var ) {
		if ( '' !== $s[ $key ] ) {
			$style .= $var . ':' . $s[ $key ] . ';';
		}
	}

	// Items saved before a field was added get its default.
	$items = array_map( function ( $item ) {
		return wp_parse_args( $item, rma_item_defaults() );
	}, array_values( $items ) );

	$list  = '';
	$media = '';
	// The images only repeat the text for the eye; a shortcode (a form, a slider) is for everyone.
	$has_shortcode = in_array( 'shortcode', wp_list_pluck( $items, 'media_type' ), true );
	foreach ( $items as $i => $item ) {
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
			$label = '' !== $item['btn_text'] ? $item['btn_text'] : __( 'Read more', 'relevant-media-accordion' );
			$body .= '<p class="rma-action"><a class="' . esc_attr( $btn_class ) . '" href="' . esc_url( $item['btn_url'] ) . '"'
				. ( $item['btn_new_tab'] ? ' target="_blank" rel="noopener"' : '' )
				. '>' . rma_button_label( $label, $btn_icon, $s['button_icon_side'] ) . '</a></p>';
		}
		$shortcode    = rma_item_shortcode( $item );
		if ( $layout ) {
			$list .= rma_layout_item( $layout, $item, $body, $icon, $title_tag, $i, count( $items ), $t_id, $p_id );
		}
		$inline_image = '';
		if ( 'shortcode' === $item['media_type'] ) {
			// Printed once, beside the list; on phones frontend.js moves it here.
			if ( '' !== $shortcode && 'hide' !== $s['mobile_image'] ) {
				$inline_image = '<div class="rma-inline-media rma-inline-media--shortcode" data-rma-slot="' . $i . '"></div>';
			}
		} elseif ( $image_id && 'hide' !== $s['mobile_image'] ) {
			$inline_image = '<figure class="rma-inline-media">' . wp_get_attachment_image( $image_id, $image_size, false, array( 'loading' => 'lazy', 'sizes' => '100vw' ) ) . '</figure>';
		}

		// Closed, the first lines of the text show under the title; opening swaps them for the whole of it.
		$teaser = $closed_text ? rma_closed_text( $item['text'] ) : '';

		$list .= $layout ? '' : ( '<div class="rma-item' . ( $is_open ? ' is-open' : '' ) . ( '' !== $icon ? ' has-icon' : '' ) . '" data-index="' . $i . '">'
			. '<' . $title_tag . ' class="rma-heading">'
			. '<button type="button" class="rma-trigger" id="' . esc_attr( $t_id ) . '" aria-expanded="' . ( $is_open ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $p_id ) . '">'
			. ( '' !== $icon ? '<span class="rma-icon">' . $icon . '</span>' : '' )
			. '<span class="rma-title">' . esc_html( $item['title'] ) . '</span>'
			. '<span class="rma-chevron" aria-hidden="true"></span>'
			. '</button></' . $title_tag . '>'
			. ( '' !== $teaser ? '<div class="rma-fold"><div class="rma-teaser"><div class="rma-text"><p>' . esc_html( $teaser ) . '</p></div></div>' : '' )
			. '<div class="rma-panel" id="' . esc_attr( $p_id ) . '" role="region" aria-labelledby="' . esc_attr( $t_id ) . '">'
			. '<div class="rma-panel-inner"><div class="rma-body">' . $inline_image . $body . '</div></div></div>'
			. ( '' !== $teaser ? '</div>' : '' )
			. '</div>' );

		// The side image (or shortcode) of this item; the first one shows while nothing is open.
		if ( '' !== $shortcode ) {
			$media .= '<div class="rma-media-item rma-media-item--shortcode' . ( 0 === $i ? ' is-active' : '' ) . '" data-index="' . $i . '">'
				. '<div class="rma-shortcode">' . $shortcode . '</div></div>';
			continue;
		}
		$image_id = 'shortcode' === $item['media_type'] ? 0 : $image_id;
		$media   .= '<figure class="rma-media-item' . ( 0 === $i ? ' is-active' : '' ) . '" data-index="' . $i . '"' . ( $has_shortcode ? ' aria-hidden="true"' : '' ) . '>'
			. ( $image_id ? wp_get_attachment_image( $image_id, $image_size, false, array( 'loading' => 0 === $i ? 'eager' : 'lazy', 'sizes' => $sizes ) ) : '<span class="rma-media-empty"></span>' )
			. '</figure>';
	}

	return '<div class="' . esc_attr( implode( ' ', array_filter( $classes ) ) ) . '"'
		. ( '' !== $extra['el_id'] ? ' id="' . esc_attr( $extra['el_id'] ) . '"' : '' )
		. ' style="' . esc_attr( $style ) . '"'
		. ( $layout ? ' data-rma-layout="' . esc_attr( $layout ) . '" data-switch="' . esc_attr( $s['switch_on'] ) . '"' : '' )
		. ' data-rma data-multiple="' . ( 'yes' === $s['multiple'] ? '1' : '0' ) . '" data-collapsible="' . ( 'yes' === $s['collapsible'] ? '1' : '0' ) . '">'
		. '<div class="rma-list">' . $list . '</div>'
		. '<div class="rma-media"' . ( $has_shortcode ? '' : ' aria-hidden="true"' ) . '><div class="rma-media-frame">' . $media . '</div></div>'
		. '</div>';
}
