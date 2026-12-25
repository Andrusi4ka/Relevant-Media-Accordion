<?php
/**
 * WPBakery element "Media Accordion". WPBakery is optional: without it the shortcode still works.
 */

defined( 'ABSPATH' ) || exit;

function rma_register_wpbakery() {
	if ( ! function_exists( 'vc_map' ) ) {
		return;
	}
	$d = rma_settings_defaults();

	vc_map( array(
		'name'        => __( 'Media Accordion (inline)', 'relevant-media-accordion' ),
		'base'        => 'rel_media_accordion',
		'category'    => __( 'Relevant', 'relevant-media-accordion' ),
		'description' => __( 'Items filled in here, on this page only', 'relevant-media-accordion' ),
		'icon'        => plugins_url( 'assets/element-icon.svg', RMA_FILE ),
		'params'      => array(
			// Items.
			array(
				'type'       => 'param_group',
				'heading'    => __( 'Items', 'relevant-media-accordion' ),
				'param_name' => 'items',
				'group'      => __( 'Items', 'relevant-media-accordion' ),
				'params'     => array(
					array(
						'type'        => 'textfield',
						'heading'     => __( 'Title', 'relevant-media-accordion' ),
						'param_name'  => 'title',
						'admin_label' => true,
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Icon', 'relevant-media-accordion' ),
						'param_name' => 'icon_type',
						'value'      => array(
							__( 'No icon', 'relevant-media-accordion' )         => 'none',
							__( 'From the icon set', 'relevant-media-accordion' ) => 'builtin',
							__( 'From icon library', 'relevant-media-accordion' ) => 'fontawesome',
							__( 'Upload (SVG or image)', 'relevant-media-accordion' ) => 'image',
						),
						'std'        => 'none',
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Icon from the set', 'relevant-media-accordion' ),
						'param_name' => 'icon',
						'value'      => rma_wpbakery_icon_options(),
						'dependency' => array( 'element' => 'icon_type', 'value' => 'builtin' ),
					),
					array(
						'type'       => 'iconpicker',
						'heading'    => __( 'Icon from library', 'relevant-media-accordion' ),
						'param_name' => 'icon_fontawesome',
						'settings'   => array( 'emptyIcon' => true, 'iconsPerPage' => 200 ),
						'dependency' => array( 'element' => 'icon_type', 'value' => 'fontawesome' ),
					),
					array(
						'type'       => 'attach_image',
						'heading'    => __( 'Icon image', 'relevant-media-accordion' ),
						'param_name' => 'icon_image',
						'dependency' => array( 'element' => 'icon_type', 'value' => 'image' ),
					),
					array(
						'type'        => 'textarea',
						'heading'     => __( 'Text', 'relevant-media-accordion' ),
						'param_name'  => 'text',
						'description' => __( 'Shown when the item is open. Basic HTML is allowed.', 'relevant-media-accordion' ),
					),
					array(
						'type'        => 'vc_link',
						'heading'     => __( 'Button', 'relevant-media-accordion' ),
						'param_name'  => 'link',
						'description' => __( 'The link title is the button text. Leave empty for no button.', 'relevant-media-accordion' ),
					),
					array(
						'type'       => 'attach_image',
						'heading'    => __( 'Image', 'relevant-media-accordion' ),
						'param_name' => 'image',
					),
				),
			),

			// Behaviour.
			array(
				'type'       => 'dropdown',
				'heading'    => __( 'Image position', 'relevant-media-accordion' ),
				'param_name' => 'image_position',
				'value'      => array(
					__( 'Right', 'relevant-media-accordion' ) => 'right',
					__( 'Left', 'relevant-media-accordion' )  => 'left',
				),
				'std'        => $d['image_position'],
				'group'      => __( 'General', 'relevant-media-accordion' ),
			),
			array(
				'type'       => 'checkbox',
				'heading'    => __( 'Open the first item', 'relevant-media-accordion' ),
				'param_name' => 'open_first',
				'value'      => array( __( 'Yes', 'relevant-media-accordion' ) => 'yes' ),
				'std'        => $d['open_first'],
				'group'      => __( 'General', 'relevant-media-accordion' ),
			),
			array(
				'type'        => 'checkbox',
				'heading'     => __( 'Allow several open items', 'relevant-media-accordion' ),
				'param_name'  => 'multiple',
				'value'       => array( __( 'Yes', 'relevant-media-accordion' ) => 'yes' ),
				'description' => __( 'The image follows the item opened last.', 'relevant-media-accordion' ),
				'group'       => __( 'General', 'relevant-media-accordion' ),
			),
			array(
				'type'        => 'checkbox',
				'heading'     => __( 'Allow closing the open item', 'relevant-media-accordion' ),
				'param_name'  => 'collapsible',
				'value'       => array( __( 'Yes', 'relevant-media-accordion' ) => 'yes' ),
				'std'         => $d['collapsible'],
				'description' => __( 'Off: one item always stays open.', 'relevant-media-accordion' ),
				'group'       => __( 'General', 'relevant-media-accordion' ),
			),
			array(
				'type'       => 'dropdown',
				'heading'    => __( 'Title tag', 'relevant-media-accordion' ),
				'param_name' => 'title_tag',
				'value'      => array( 'H2' => 'h2', 'H3' => 'h3', 'H4' => 'h4', 'H5' => 'h5', 'DIV' => 'div' ),
				'std'        => $d['title_tag'],
				'group'      => __( 'General', 'relevant-media-accordion' ),
			),
			array(
				'type'       => 'dropdown',
				'heading'    => __( 'Button style', 'relevant-media-accordion' ),
				'param_name' => 'button_style',
				'value'      => array(
					__( 'Theme button', 'relevant-media-accordion' ) => 'theme',
					__( 'Text link with arrow', 'relevant-media-accordion' ) => 'link',
				),
				'std'        => $d['button_style'],
				'group'      => __( 'General', 'relevant-media-accordion' ),
			),
			array(
				'type'       => 'textfield',
				'heading'    => __( 'Element ID', 'relevant-media-accordion' ),
				'param_name' => 'el_id',
				'group'      => __( 'General', 'relevant-media-accordion' ),
			),
			array(
				'type'       => 'textfield',
				'heading'    => __( 'Extra class name', 'relevant-media-accordion' ),
				'param_name' => 'el_class',
				'group'      => __( 'General', 'relevant-media-accordion' ),
			),

			// Layout.
			array(
				'type'       => 'dropdown',
				'heading'    => __( 'List width', 'relevant-media-accordion' ),
				'param_name' => 'list_width',
				'value'      => array( '40%' => '40', '45%' => '45', '50%' => '50', '55%' => '55', '60%' => '60' ),
				'std'        => $d['list_width'],
				'group'      => __( 'Layout', 'relevant-media-accordion' ),
			),
			array(
				'type'        => 'textfield',
				'heading'     => __( 'Gap between columns', 'relevant-media-accordion' ),
				'param_name'  => 'gap',
				'description' => __( 'For example 40px or 3rem. Empty: 56px.', 'relevant-media-accordion' ),
				'group'       => __( 'Layout', 'relevant-media-accordion' ),
			),
			array(
				'type'       => 'dropdown',
				'heading'    => __( 'Image ratio', 'relevant-media-accordion' ),
				'param_name' => 'image_ratio',
				'value'      => array(
					'4:3'  => '4-3',
					'3:2'  => '3-2',
					'16:9' => '16-9',
					'1:1'  => '1-1',
					'3:4'  => '3-4',
					__( 'Fill the list height', 'relevant-media-accordion' ) => 'fill',
				),
				'std'        => $d['image_ratio'],
				'group'      => __( 'Layout', 'relevant-media-accordion' ),
			),
			array(
				'type'       => 'dropdown',
				'heading'    => __( 'Image size', 'relevant-media-accordion' ),
				'param_name' => 'image_size',
				'value'      => array( 'Large' => 'large', 'Medium large' => 'medium_large', 'Full' => 'full' ),
				'std'        => $d['image_size'],
				'group'      => __( 'Layout', 'relevant-media-accordion' ),
			),
			array(
				'type'        => 'textfield',
				'heading'     => __( 'Image corner radius', 'relevant-media-accordion' ),
				'param_name'  => 'image_radius',
				'description' => __( 'For example 0 or 12px. Empty: theme radius.', 'relevant-media-accordion' ),
				'group'       => __( 'Layout', 'relevant-media-accordion' ),
			),
			array(
				'type'        => 'checkbox',
				'heading'     => __( 'Sticky image', 'relevant-media-accordion' ),
				'param_name'  => 'sticky',
				'value'       => array( __( 'Yes', 'relevant-media-accordion' ) => 'yes' ),
				'std'         => $d['sticky'],
				'description' => __( 'The image stays in view while a long list scrolls.', 'relevant-media-accordion' ),
				'group'       => __( 'Layout', 'relevant-media-accordion' ),
			),
			array(
				'type'       => 'dropdown',
				'heading'    => __( 'Image on mobile', 'relevant-media-accordion' ),
				'param_name' => 'mobile_image',
				'value'      => array(
					__( 'Inside the open item', 'relevant-media-accordion' ) => 'inside',
					__( 'Hidden', 'relevant-media-accordion' ) => 'hide',
				),
				'std'        => $d['mobile_image'],
				'group'      => __( 'Layout', 'relevant-media-accordion' ),
			),

			// Colors.
			array(
				'type'       => 'colorpicker',
				'heading'    => __( 'Title color', 'relevant-media-accordion' ),
				'param_name' => 'title_color',
				'group'      => __( 'Colors', 'relevant-media-accordion' ),
			),
			array(
				'type'       => 'colorpicker',
				'heading'    => __( 'Text color', 'relevant-media-accordion' ),
				'param_name' => 'text_color',
				'group'      => __( 'Colors', 'relevant-media-accordion' ),
			),
			array(
				'type'        => 'colorpicker',
				'heading'     => __( 'Accent color', 'relevant-media-accordion' ),
				'param_name'  => 'accent_color',
				'description' => __( 'Icons, the open title and the line. Empty: theme primary color.', 'relevant-media-accordion' ),
				'group'       => __( 'Colors', 'relevant-media-accordion' ),
			),
			array(
				'type'       => 'colorpicker',
				'heading'    => __( 'Divider color', 'relevant-media-accordion' ),
				'param_name' => 'border_color',
				'group'      => __( 'Colors', 'relevant-media-accordion' ),
			),

			array(
				'type'       => 'css_editor',
				'heading'    => __( 'CSS box', 'relevant-media-accordion' ),
				'param_name' => 'css',
				'group'      => __( 'Design Options', 'relevant-media-accordion' ),
			),
		),
	) );
}
add_action( 'vc_before_init', 'rma_register_wpbakery' );

function rma_wpbakery_icon_options() {
	$options = array();
	foreach ( rma_icons() as $key => $icon ) {
		$options[ $icon[0] ] = $key;
	}
	return $options;
}

/** "Media Accordion (saved)": shows an accordion made under the Media Accordion admin menu. */
add_action( 'vc_before_init', function () {
	if ( ! function_exists( 'vc_lean_map' ) ) {
		return;
	}
	vc_lean_map( 'rma_saved', function () {
		$options = array( __( '— Choose an accordion —', 'relevant-media-accordion' ) => '' );
		foreach ( get_posts( array( 'post_type' => 'rma_accordion', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $post ) {
			$options[ ( $post->post_title ? $post->post_title : __( '(no name)', 'relevant-media-accordion' ) ) . ' (#' . $post->ID . ')' ] = (string) $post->ID;
		}
		return array(
			'name'        => __( 'Media Accordion (saved)', 'relevant-media-accordion' ),
			'base'        => 'rma_saved',
			'category'    => __( 'Relevant', 'relevant-media-accordion' ),
			'description' => __( 'An accordion from the Media Accordion menu', 'relevant-media-accordion' ),
			'icon'        => plugins_url( 'assets/element-icon.svg', RMA_FILE ),
			'params'      => array(
				array(
					'type'        => 'dropdown',
					'heading'     => __( 'Accordion', 'relevant-media-accordion' ),
					'param_name'  => 'id',
					'value'       => $options,
					'admin_label' => true,
					'description' => __( 'Create and edit accordions under Media Accordion in the admin menu.', 'relevant-media-accordion' ),
				),
				array(
					'type'       => 'textfield',
					'heading'    => __( 'Extra class name', 'relevant-media-accordion' ),
					'param_name' => 'class',
				),
			),
		);
	} );
}, 40 );

/* The saved element is its own shortcode in WPBakery, so it can be listed separately. */
add_shortcode( 'rma_saved', function ( $atts ) {
	return rma_shortcode( is_array( $atts ) ? array_intersect_key( $atts, array( 'id' => 1, 'class' => 1 ) ) : array() );
} );
