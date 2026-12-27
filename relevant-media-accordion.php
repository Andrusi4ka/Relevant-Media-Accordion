<?php
/**
 * Plugin Name: Relevant Media Accordion
 * Description: Accordion list with title, icon, text and button on one side and an image that follows the open item on the other. Made under its own admin menu; works with any theme and editor (shortcode, block, WPBakery element).
 * Version: 0.5.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: relevant-media-accordion
 * License: GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Author: Andrii Boiko
 */

defined( 'ABSPATH' ) || exit;

define( 'RMA_VERSION', '0.5.0' );
define( 'RMA_FILE', __FILE__ );
define( 'RMA_DIR', __DIR__ );

require_once RMA_DIR . '/includes/helpers.php';
require_once RMA_DIR . '/includes/icons.php';
require_once RMA_DIR . '/includes/palette.php';
require_once RMA_DIR . '/includes/data.php';
require_once RMA_DIR . '/includes/render.php';
require_once RMA_DIR . '/includes/admin.php';
require_once RMA_DIR . '/includes/block.php';
require_once RMA_DIR . '/includes/wpbakery.php';

/** Cache-busting version that follows local edits of an asset. */
function rma_asset_version( $path ) {
	$file = RMA_DIR . '/' . $path;
	return RMA_VERSION . ( file_exists( $file ) ? '.' . filemtime( $file ) : '' );
}

/** Registered early, so the block can name them; enqueued only where an accordion is shown. */
add_action( 'init', function () {
	wp_register_style( 'rma-frontend', plugins_url( 'assets/frontend.css', RMA_FILE ), array(), rma_asset_version( 'assets/frontend.css' ) );
	wp_register_script( 'rma-frontend', plugins_url( 'assets/frontend.js', RMA_FILE ), array(), rma_asset_version( 'assets/frontend.js' ), true );
}, 5 );

/** Load the CSS in <head> when the page holds an accordion, to avoid a flash of unstyled content. */
add_action( 'wp_enqueue_scripts', function () {
	$post = get_post();
	if ( $post instanceof WP_Post && ( has_shortcode( $post->post_content, 'rel_media_accordion' ) || has_block( 'relevant/media-accordion', $post ) ) ) {
		wp_enqueue_style( 'rma-frontend' );
		wp_enqueue_script( 'rma-frontend' );
	}
} );

add_shortcode( 'rel_media_accordion', 'rma_shortcode' );
