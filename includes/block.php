<?php
/**
 * Block editor: the block "Media Accordion", which shows a saved accordion. No build step: plain wp.* globals.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}
	wp_register_script(
		'rma-block',
		plugins_url( 'assets/block.js', RMA_FILE ),
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
		rma_asset_version( 'assets/block.js' ),
		true
	);
	register_block_type( 'relevant/media-accordion', array(
		'api_version'     => 3,
		'title'           => __( 'Media Accordion', 'relevant-media-accordion' ),
		'category'        => 'widgets',
		'icon'            => 'list-view',
		'editor_script'   => 'rma-block',
		'editor_style'    => 'rma-frontend',
		'style'           => 'rma-frontend',
		'attributes'      => array(
			'id'        => array( 'type' => 'number', 'default' => 0 ),
			'className' => array( 'type' => 'string', 'default' => '' ),
		),
		'supports'        => array( 'html' => false, 'align' => array( 'wide', 'full' ) ),
		'render_callback' => function ( $attrs ) {
			$id = isset( $attrs['id'] ) ? absint( $attrs['id'] ) : 0;
			if ( ! $id ) {
				return '';
			}
			return rma_shortcode( array( 'id' => $id, 'class' => isset( $attrs['className'] ) ? $attrs['className'] : '' ) );
		},
	) );
}, 20 );

/** The list of saved accordions for the block's dropdown. */
add_action( 'enqueue_block_editor_assets', function () {
	$options = array();
	foreach ( get_posts( array( 'post_type' => 'rma_accordion', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $post ) {
		$options[] = array( 'value' => $post->ID, 'label' => ( $post->post_title ? $post->post_title : __( '(no name)', 'relevant-media-accordion' ) ) . ' (#' . $post->ID . ')' );
	}
	wp_add_inline_script( 'rma-block', 'window.rmaBlock = ' . wp_json_encode( array(
		'accordions' => $options,
		'newUrl'     => admin_url( 'post-new.php?post_type=rma_accordion' ),
		'editUrl'    => admin_url( 'post.php?action=edit&post=' ),
		'icon'       => plugins_url( 'assets/element-icon.svg', RMA_FILE ),
	) ) . ';', 'before' );
} );
