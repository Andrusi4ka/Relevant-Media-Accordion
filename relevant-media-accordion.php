<?php
/**
 * Plugin Name: Relevant Media Accordion
 * Plugin URI: https://github.com/Andrusi4ka/Relevant-Media-Accordion
 * Description: Accordion list with title, icon, text and button on one side and an image that follows the open item on the other. Made under its own admin menu; works with any theme and editor (shortcode, block, WPBakery element).
 * Version: 0.11.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: relevant-media-accordion
 * License: GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Author: Andrii Boiko
 * Update URI: https://github.com/Andrusi4ka/Relevant-Media-Accordion
 */

defined( 'ABSPATH' ) || exit;

define( 'RMA_VERSION', '0.11.0' );
define( 'RMA_FILE', __FILE__ );
define( 'RMA_DIR', __DIR__ );
define( 'RMA_REPOSITORY', 'https://github.com/Andrusi4ka/Relevant-Media-Accordion/' );

require_once RMA_DIR . '/beacon/load.php';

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
	if ( $post instanceof WP_Post && ( has_shortcode( $post->post_content, 'rel_media_accordion' ) || has_shortcode( $post->post_content, 'rma_saved' ) || has_block( 'relevant/media-accordion', $post ) ) ) {
		wp_enqueue_style( 'rma-frontend' );
		wp_enqueue_script( 'rma-frontend' );
	}
} );

add_shortcode( 'rel_media_accordion', 'rma_shortcode' );

/**
 * Whether this copy is a git working copy (a ".git" folder in the plugin
 * folder). An update replaces the whole folder and would wipe the work in
 * progress, so such a copy is never offered updates.
 *
 * @return bool
 */
function rma_is_working_copy() {
	return (bool) apply_filters( 'rma_is_working_copy', file_exists( RMA_DIR . '/.git' ) );
}

/**
 * Updates from GitHub, under Plugins like any other plugin: a release (tag
 * "vX.Y.Z") holds relevant-media-accordion.zip and update.json, built by
 * .github/workflows/release.yml. The sites read that one file, not GitHub's
 * API, which allows only 60 requests an hour from one server.
 */
function rma_updates() {
	$library = RMA_DIR . '/vendor/plugin-update-checker/plugin-update-checker.php';
	// Only where WordPress looks for updates: the admin and its cron.
	if ( ( ! is_admin() && ! wp_doing_cron() ) || ! file_exists( $library ) || rma_is_working_copy() ) {
		return;
	}
	require_once $library;

	$url     = apply_filters( 'rma_update_url', RMA_REPOSITORY . 'releases/latest/download/update.json' );
	$checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker( $url, RMA_FILE, 'relevant-media-accordion' );
	// A file takes no questions: nothing about the site goes with the request.
	$checker->addQueryArgFilter( '__return_empty_array' );
}
add_action( 'plugins_loaded', 'rma_updates' );

// Reports to Relevant (beacon/README.md): never on the site's own pages.
Relevant_Beacon_Loader::plugin( 'relevant-media-accordion', __FILE__, 'Relevant Media Accordion', 'edit_posts', 'Andrusi4ka/Relevant-Media-Accordion' );
