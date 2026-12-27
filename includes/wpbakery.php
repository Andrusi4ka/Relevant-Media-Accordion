<?php
/**
 * WPBakery element "Media Accordion". WPBakery is optional: without it the shortcode still works.
 */

defined( 'ABSPATH' ) || exit;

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
			'name'        => __( 'Media Accordion', 'relevant-media-accordion' ),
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

/* The element's own shortcode, so WPBakery lists it apart from [rel_media_accordion]. */
add_shortcode( 'rma_saved', function ( $atts ) {
	return rma_shortcode( is_array( $atts ) ? array_intersect_key( $atts, array( 'id' => 1, 'class' => 1 ) ) : array() );
} );
