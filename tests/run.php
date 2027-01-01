<?php
/**
 * Checks of the plugin's sanitizing and output, run inside a WordPress site where it is active:
 *   php tests/run.php
 * Not in the release zip (.gitattributes). Exit code 1 when a check fails.
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$_SERVER['HTTP_HOST']   = isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : 'localhost';
$_SERVER['REQUEST_URI'] = '/';
require dirname( __DIR__, 4 ) . '/wp-load.php';

if ( ! function_exists( 'rma_render_accordion' ) ) {
	fwrite( STDERR, "Relevant Media Accordion is not active on this site.\n" );
	exit( 1 );
}

$failed = 0;
$passed = 0;

function rma_t( $name, $ok ) {
	global $failed, $passed;
	if ( $ok ) {
		$passed++;
		return;
	}
	$failed++;
	echo "FAIL  $name\n";
}

/* ---------- CSS values ---------- */

rma_t( 'length: a bare number is px', '40px' === rma_css_length( '40' ) );
rma_t( 'length: units kept', '3rem' === rma_css_length( '3rem' ) && '5%' === rma_css_length( '5%' ) && '4vw' === rma_css_length( '4vw' ) );
rma_t( 'length: negative refused', '' === rma_css_length( '-5' ) && '' === rma_css_length( '-5px' ) );
rma_t( 'length: exponent refused', '' === rma_css_length( '1e5' ) );
rma_t( 'length: CSS injection refused', '' === rma_css_length( '10px;background:red' ) && '' === rma_css_length( 'calc(1px)' ) );
rma_t( 'aspect: forms', '16/9' === rma_css_aspect( '16/9' ) && '16/9' === rma_css_aspect( '16:9' ) && '16/9' === rma_css_aspect( '16 / 9' ) && '1.5' === rma_css_aspect( '1.5' ) );
rma_t( 'aspect: zero and text refused', '' === rma_css_aspect( '0/9' ) && '' === rma_css_aspect( 'wide' ) && '' === rma_css_aspect( '16/9;x' ) );
rma_t( 'color: hex and rgba', '#f44250' === rma_css_color( '#f44250' ) && 'rgba(0, 0, 0, 0.12)' === rma_css_color( 'rgba(0, 0, 0, 0.12)' ) );
rma_t( 'color: injection refused', '' === rma_css_color( 'red;background:url(x)' ) && '' === rma_css_color( '#fff}body{' ) );

/* ---------- Settings ---------- */

$d = rma_settings_defaults();
$s = rma_sanitize_settings( array() );
rma_t( 'settings: every default key', array_keys( $d ) === array_keys( $s ) );
rma_t( 'settings: defaults kept when nothing sent', 'yes' === $s['show_sign'] && 'lines' === $s['item_style'] && 'h3' === $s['title_tag'] );

$s = rma_sanitize_settings( array(
	'title_tag'         => 'script',
	'item_style'        => 'cards',
	'title_weight'      => '700',
	'text_weight'       => '650',
	'image_radius'      => '12',
	'title_size'        => '1.5rem',
	'title_line_height' => '1,4',
	'text_line_height'  => '28px',
	'accent_color'      => '#0ebac5',
	'item_bg'           => 'javascript:alert(1)',
	'gap'               => '4%',
	'image_aspect'      => '21:9',
	'el_class'          => 'one two"><script>',
	'open_first'        => '',
) );
rma_t( 'settings: tag outside the list falls back', 'h3' === $s['title_tag'] );
rma_t( 'settings: choice kept', 'cards' === $s['item_style'] );
rma_t( 'settings: font weight saved (strings)', '700' === $s['title_weight'] );
rma_t( 'settings: unknown weight refused', '' === $s['text_weight'] );
rma_t( 'settings: radius in px', '12px' === $s['image_radius'] );
rma_t( 'settings: font size px only', '' === $s['title_size'] );
rma_t( 'settings: line height, comma to dot', '1.4' === $s['title_line_height'] && '28px' === $s['text_line_height'] );
rma_t( 'settings: colors', '#0ebac5' === $s['accent_color'] && '' === $s['item_bg'] );
rma_t( 'settings: gap and aspect', '4%' === $s['gap'] && '21/9' === $s['image_aspect'] );
rma_t( 'settings: class names cleaned', false === strpos( $s['el_class'], '<' ) && false === strpos( $s['el_class'], '"' ) );
rma_t( 'settings: a switch sent off stays off', '' === $s['open_first'] );

$s = rma_sanitize_settings( array( 'image_ratio' => '16-9', 'button_style' => 'theme' ) );
rma_t( 'settings: old ratio migrates', '16/9' === $s['image_aspect'] );
rma_t( 'settings: old button style migrates', 'flat' === $s['button_style'] );

/* ---------- Items ---------- */

$items = rma_sanitize_items( array(
	array(
		'title'   => 'Slåtterøy <b>fyr</b> <script>alert(1)</script>',
		'text'    => '<p>Ok</p><script>alert(1)</script><img src=x onerror=alert(1)>',
		'btn_url' => 'javascript:alert(1)',
		'icon'    => 'nope',
		'image'   => '12abc',
	),
	array( 'title' => '', 'text' => '', 'image' => 0 ),
	'not an item',
) );
rma_t( 'items: empty row and junk dropped', 1 === count( $items ) );
rma_t( 'items: title is plain text', false === strpos( $items[0]['title'], '<' ) );
rma_t( 'items: script removed from text', false === stripos( $items[0]['text'], '<script' ) && false === stripos( $items[0]['text'], 'onerror' ) );
rma_t( 'items: javascript link refused', '' === $items[0]['btn_url'] );
rma_t( 'items: unknown icon refused', '' === $items[0]['icon'] );
rma_t( 'items: image id is a number', 12 === $items[0]['image'] );

/* ---------- Output ---------- */

$items = array(
	array( 'title' => 'A & <B>', 'text' => 'Text', 'btn_url' => 'https://example.com/', 'btn_text' => 'Go' ),
	array( 'title' => 'Second', 'text' => 'More' ),
);
// Items as saved by an older version (fields missing) must not raise a notice.
$notices = 0;
set_error_handler( function () use ( &$notices ) {
	$notices++;
	return true;
} );
rma_render_accordion( $items, array() );
restore_error_handler();
rma_t( 'render: items of an older version, no notices', 0 === $notices );
$html = rma_render_accordion( $items, rma_sanitize_settings( array( 'item_style' => 'bordered', 'show_sign' => '', 'image_frame' => 'custom', 'image_height' => '480px', 'title_tag' => 'h2' ) ) );
rma_t( 'render: title escaped', false !== strpos( $html, 'A &amp; &lt;B&gt;' ) );
rma_t( 'render: classes', false !== strpos( $html, 'rma--items-bordered' ) && false !== strpos( $html, 'rma--no-sign' ) && false !== strpos( $html, 'rma--frame-custom' ) );
rma_t( 'render: variables', false !== strpos( $html, '--rma-height:480px' ) );
rma_t( 'render: tag', false !== strpos( $html, '<h2 class="rma-heading">' ) );
rma_t( 'render: one button, only with a link', 1 === substr_count( $html, 'class="rma-btn' ) );
rma_t( 'render: accessible trigger', false !== strpos( $html, 'aria-expanded="false"' ) && false !== strpos( $html, 'role="region"' ) );
rma_t( 'render: nothing without items', '' === rma_render_accordion( array(), array() ) );

$hover = rma_sanitize_settings( array( 'title_color' => '#112233', 'title_color_hover' => '#aa5500' ) );
rma_t( 'render: title color on hover', false !== strpos( rma_render_accordion( $items, $hover ), '--rma-title-hover:#aa5500' ) );
rma_t( 'render: no hover color unless set', false === strpos( $html, '--rma-title-hover' ) );
$hover = rma_sanitize_settings( array( 'title_color_hover' => 'red;}body{x:y' ) );
rma_t( 'settings: bad hover color refused', '' === $hover['title_color_hover'] );

rma_t( 'title: faded unless switched off', false === strpos( rma_render_accordion( array( array( 'title' => 'A' ) ), rma_sanitize_settings( array() ) ), 'rma--no-fade' ) && false !== strpos( rma_render_accordion( array( array( 'title' => 'A' ) ), rma_sanitize_settings( array( 'title_fade' => '', 'layout' => 'tabs' ) ) ), 'rma--no-fade' ) );

$html = rma_render_accordion( array( array( 'title' => 'A' ) ), rma_sanitize_settings( array( 'item_gap' => '20', 'item_gap_mobile' => '12' ) ) );
rma_t( 'items: space in the style Lines, per device', false !== strpos( $html, 'rma--items-lines' ) && false !== strpos( $html, '--rma-item-gap:20px' ) && false !== strpos( $html, '--rma-item-gap-m:12px' ) );

/* ---------- Icon ---------- */

$icon_items = array( array( 'title' => 'A', 'text' => 'T', 'icon_type' => 'builtin', 'icon' => 'star' ) );
$html = rma_render_accordion( $icon_items, rma_sanitize_settings( array() ) );
rma_t( 'icon: default adds no class or variable', false === strpos( $html, 'rma--icon-' ) && false === strpos( $html, '--rma-icon' ) );
$icon = array( 'icon_bg_shape' => 'circle', 'icon_square' => 'yes', 'icon_size' => '40', 'icon_size_mobile' => '30px', 'icon_color' => '#112233', 'icon_color_open' => '#aa5500', 'icon_bg_color' => '#eeeeee', 'icon_bg_color_open' => '#123456' );
$html = rma_render_accordion( $icon_items, rma_sanitize_settings( $icon ) );
rma_t( 'icon: shape, size and colors', false !== strpos( $html, 'rma--icon-square' ) && false !== strpos( $html, '--rma-icon-size:40px' ) && false !== strpos( $html, '--rma-icon-size-m:30px' ) && false !== strpos( $html, '--rma-icon-color-open:#aa5500' ) && false !== strpos( $html, '--rma-icon-bg-open:#123456' ) );
$html = rma_render_accordion( $icon_items, rma_sanitize_settings( array( 'icon_bg_shape' => 'none' ) + $icon ) );
rma_t( 'icon: no background, no background colors, no square', false !== strpos( $html, 'rma--icon-none' ) && false === strpos( $html, 'rma--icon-square' ) && false === strpos( $html, '--rma-icon-bg' ) );
$html = rma_render_accordion( $icon_items, rma_sanitize_settings( array( 'icon_bg_shape' => 'none', 'layout' => 'split' ) ) );
rma_t( 'icon: shape in the other layouts', false !== strpos( $html, 'rma--icon-none' ) );
$html = rma_render_accordion( $icon_items, rma_sanitize_settings( array( 'icon_image_fit' => 'fill', 'layout' => 'tabs' ) ) );
rma_t( 'icon: own image fills the shape', false !== strpos( $html, 'rma--icon-fill' ) );
$html = rma_render_accordion( $icon_items, rma_sanitize_settings( array( 'icon_image_fit' => 'fill', 'icon_bg_shape' => 'none' ) ) );
rma_t( 'icon: nothing to fill without a background', false === strpos( $html, 'rma--icon-fill' ) );
$html = rma_render_accordion( $icon_items, rma_sanitize_settings( array( 'icon_bg_shape' => 'circle-border', 'icon_square' => 'yes', 'icon_bg_color' => '#eeeeee', 'icon_border_color' => '#112233', 'icon_border_color_open' => '#aa5500' ) ) );
rma_t( 'icon: frame, its colors and no background color', false !== strpos( $html, 'rma--icon-square rma--icon-border' ) && false !== strpos( $html, '--rma-icon-border:#112233' ) && false !== strpos( $html, '--rma-icon-border-open:#aa5500' ) && false === strpos( $html, '--rma-icon-bg' ) );
$icon = rma_sanitize_settings( array( 'icon_bg_shape' => 'x', 'icon_color_open' => 'red;}', 'icon_size' => '2em' ) );
rma_t( 'icon: bad values refused', 'circle' === $icon['icon_bg_shape'] && '' === $icon['icon_color_open'] && '' === $icon['icon_size'] );

/* ---------- Classes ---------- */

rma_t( 'classes: several kept apart, each made safe', 'one two-x three' === rma_css_classes( '  one two-x "three ' ) && 'a b' === rma_sanitize_settings( array( 'el_class' => 'a  b' ) )['el_class'] );

/* ---------- The image ---------- */

// Up to 0.8.0 an item could show a shortcode instead: it no longer runs, the item has its image or none.
add_shortcode( 'rma_test_box', function () {
	return '<form id="rma-test-form"></form>';
} );
$old  = array( 'title' => 'Box', 'media_type' => 'shortcode', 'shortcode' => '[rma_test_box]', 'image' => 12 );
$html = rma_render_accordion( array( $old ), rma_sanitize_settings( array() ) );
rma_t( 'image: an old shortcode does not run', false === strpos( $html, 'rma-test-form' ) && false === strpos( $html, 'rma_test_box' ) );
rma_t( 'image: an old shortcode is not saved again', ! array_key_exists( 'shortcode', rma_sanitize_items( array( $old ) )[0] ) && 12 === rma_sanitize_items( array( $old ) )[0]['image'] );
rma_t( 'image: hidden from screen readers', false !== strpos( $html, '<div class="rma-media" aria-hidden="true"><div' ) );

/* ---------- Closed items: the first lines of the text ---------- */

$items = rma_sanitize_items( array(
	array( 'title' => 'One', 'text' => '<p>First &amp; <a href="/x">link</a></p><ul><li>a</li><li>b</li></ul>' ),
	array( 'title' => 'No text' ),
) );
$html = rma_render_accordion( $items, rma_sanitize_settings( array() ) );
rma_t( 'closed: title only by default', false === strpos( $html, 'rma-teaser' ) && false === strpos( $html, 'rma-fold' ) && false === strpos( $html, '--rma-lines' ) );
$html = rma_render_accordion( $items, rma_sanitize_settings( array( 'closed_show' => 'text', 'closed_lines' => '3', 'closed_lines_mobile' => '4', 'closed_lines_tablet' => '' ) ) );
rma_t( 'closed: the text, plain, once', 1 === substr_count( $html, 'rma-teaser' ) && false !== strpos( $html, '<p>First &amp; link a b</p>' ) );
rma_t( 'closed: lines per device', false !== strpos( $html, '--rma-lines:3;' ) && false !== strpos( $html, '--rma-lines-m:4;' ) && false === strpos( $html, '--rma-lines-t' ) );
rma_t( 'closed: tags stay closed', substr_count( $html, '<div' ) === substr_count( $html, '</div>' ) );
rma_t( 'closed: a line is not lost between words', 'a b c' === rma_closed_text( "a<br>b&nbsp;\n c" ) );

$s = rma_sanitize_settings( array( 'list_width' => '37', 'list_width_tablet' => '95', 'closed_lines' => 'x', 'closed_lines_mobile' => '0' ) );
rma_t( 'ranges: any number in it, the nearest outside, the default for none', '37' === $s['list_width'] && '80' === $s['list_width_tablet'] && '2' === $s['closed_lines'] && '1' === $s['closed_lines_mobile'] && '' === $s['closed_lines_tablet'] );

/* ---------- Layouts: cover, split, tabs ---------- */

$items = rma_sanitize_items( array(
	array( 'title' => 'One', 'text' => 'First', 'btn_url' => '/x' ),
	array( 'title' => 'Two', 'text' => 'Second' ),
	array( 'title' => 'Three' ),
) );
rma_t( 'layout: an unknown one is the accordion', 'accordion' === rma_sanitize_settings( array( 'layout' => 'x' ) )['layout'] );
foreach ( array( 'cover', 'split', 'tabs' ) as $l ) {
	$html = rma_render_accordion( $items, rma_sanitize_settings( array( 'layout' => $l, 'open_first' => '', 'closed_show' => 'text', 'sticky' => 'yes' ) ) );
	rma_t( "layout $l: its own markup, the first item shown", false !== strpos( $html, 'data-rma-layout="' . $l . '"' ) && 1 === substr_count( $html, 'rma-item is-open' ) && 3 === substr_count( $html, 'rma-trigger' ) && false === strpos( $html, 'rma-panel' ) && false === strpos( $html, 'rma-teaser' ) && false === strpos( $html, 'rma--sticky' ) );
	rma_t( "layout $l: texts and button once", 1 === substr_count( $html, 'First' ) && 1 === substr_count( $html, 'Second' ) && 1 === substr_count( $html, 'href="/x"' ) );
	rma_t( "layout $l: tags closed", substr_count( $html, '<div' ) === substr_count( $html, '</div>' ) && substr_count( $html, '<button' ) === substr_count( $html, '</button>' ) );
}
$html = rma_render_accordion( $items, rma_sanitize_settings( array( 'layout' => 'split' ) ) );
rma_t( 'layout split: two left, one right', 2 === substr_count( $html, '--c:1' ) && 1 === substr_count( $html, '--r:1;--c:3' ) && false !== strpos( $html, '--rma-rows:2' ) );

$list = array( 'image_frame' => 'list' );
rma_t( 'image size: height of the list, in the accordion only', false !== strpos( rma_render_accordion( $items, rma_sanitize_settings( $list ) ), 'rma--frame-list' ) && false === strpos( rma_render_accordion( $items, rma_sanitize_settings( $list + array( 'layout' => 'tabs' ) ) ), 'rma--frame-list' ) );

/* ---------- Saved accordions ---------- */

$draft = wp_insert_post( array( 'post_type' => 'rma_accordion', 'post_status' => 'draft', 'post_title' => 'rma test draft' ) );
update_post_meta( $draft, '_rma_items', array( array( 'title' => 'Hidden' ) ) );
rma_t( 'saved: a draft does not show', null === rma_get_saved( $draft ) && '' === rma_shortcode( array( 'id' => $draft ) ) );
wp_update_post( array( 'ID' => $draft, 'post_status' => 'publish' ) );
rma_t( 'saved: published shows', false !== strpos( rma_shortcode( array( 'id' => $draft ) ), 'Hidden' ) );
rma_t( 'saved: several classes in the shortcode', false !== strpos( rma_shortcode( array( 'id' => $draft, 'class' => 'one two' ) ), ' one two"' ) );
$html = render_block( array( 'blockName' => 'relevant/media-accordion', 'attrs' => array( 'id' => $draft, 'className' => 'one two', 'align' => 'wide' ), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
rma_t( 'block: its classes and alignment', false !== strpos( $html, ' one two alignwide"' ) );
wp_delete_post( $draft, true );
rma_t( 'saved: other post types refused', null === rma_get_saved( (int) get_option( 'page_on_front' ) ?: 1 ) );

echo "$passed passed, $failed failed\n";
exit( $failed ? 1 : 0 );
