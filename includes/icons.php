<?php
/**
 * Built-in line icons (24x24, stroke = currentColor), so no icon font or page builder is needed.
 */

defined( 'ABSPATH' ) || exit;

function rma_icons() {
	return array(
		'check'   => array( 'Check', '<path d="m5 12.5 4.5 4.5L19 7.5"/>' ),
		'star'    => array( 'Star', '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>' ),
		'heart'   => array( 'Heart', '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>' ),
		'shield'  => array( 'Shield', '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.4 7.5 9.5 4.3-1.1 7.5-4.9 7.5-9.5V6z"/><path d="m8.8 12 2.2 2.2 4.4-4.4"/>' ),
		'users'   => array( 'People', '<circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><path d="M16 4.6a3.2 3.2 0 0 1 0 6.3M18 14.3c2 .8 3 2.9 3 5.7"/>' ),
		'compass' => array( 'Compass', '<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>' ),
		'pin'     => array( 'Location', '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>' ),
		'route'   => array( 'Route', '<circle cx="6" cy="19" r="2"/><circle cx="18" cy="5" r="2"/><path d="M8 19h7.5a3.5 3.5 0 0 0 0-7h-7a3.5 3.5 0 0 1 0-7H16"/>' ),
		'flag'    => array( 'Flag', '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>' ),
		'clock'   => array( 'Clock', '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>' ),
		'calendar'=> array( 'Calendar', '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>' ),
		'home'    => array( 'House', '<path d="M4 11 12 4l8 7"/><path d="M6 9.5V20h12V9.5M10 20v-5h4v5"/>' ),
		'sun'     => array( 'Sun', '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>' ),
		'leaf'    => array( 'Leaf', '<path d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15"/><path d="M5 19c3-4 6-6.5 10-8.5"/>' ),
		'mountain'=> array( 'Mountain', '<path d="m3 19 6.5-11 4 6.5 2.5-4L21 19z"/>' ),
		'wave'    => array( 'Waves', '<path d="M2 15c2.5 0 2.5-2 5-2s2.5 2 5 2 2.5-2 5-2 2.5 2 5 2M2 19c2.5 0 2.5-2 5-2s2.5 2 5 2 2.5-2 5-2 2.5 2 5 2M7 10l5-6 5 6"/>' ),
		'boat'    => array( 'Boat', '<path d="M3 15h18l-2.5 4.5H5.5z"/><path d="M6 15V9h8l3 6M10 9V5"/>' ),
		'anchor'  => array( 'Anchor', '<circle cx="12" cy="5" r="2"/><path d="M12 7v14M5 13a7 7 0 0 0 14 0M8 10h8"/>' ),
		'fish'    => array( 'Fish', '<path d="M3 12c3-4.5 8-6 12-4l5-3-1.5 7L20 19l-5-3c-4 2-9 .5-12-4z"/><circle cx="8" cy="11" r=".8" fill="currentColor"/>' ),
		'light'   => array( 'Lighthouse', '<path d="M9 21h6M10 21l1-12h2l1 12M8 9h8M12 3v3M5 6l2 1.5M19 6l-2 1.5"/>' ),
		'food'    => array( 'Food', '<path d="M4 3v8a3 3 0 0 0 3 3v7M7 3v6M10 3v8a3 3 0 0 1-3 3"/><path d="M17 21V3c-2 1-3.5 3.5-3.5 7s1.5 4 3.5 4"/>' ),
		'glass'   => array( 'Glass', '<path d="M7 3h10l-1 7a4 4 0 0 1-8 0z"/><path d="M12 14v6M8.5 20h7"/>' ),
		'camera'  => array( 'Camera', '<path d="M4 8h3l1.5-2.5h7L17 8h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>' ),
		'eye'     => array( 'Eye', '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>' ),
		'info'    => array( 'Info', '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/>' ),
		'phone'   => array( 'Phone', '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>' ),
		'mail'    => array( 'E-mail', '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>' ),
		'arrow'   => array( 'Arrow', '<path d="M4 12h15M13 6l6 6-6 6"/>' ),
	);
}

/** Inline SVG of a built-in icon, or '' for an unknown key. */
function rma_icon_svg( $key ) {
	$icons = rma_icons();
	if ( ! isset( $icons[ $key ] ) ) {
		return '';
	}
	return '<svg class="rma-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icons[ $key ][1] . '</svg>';
}
