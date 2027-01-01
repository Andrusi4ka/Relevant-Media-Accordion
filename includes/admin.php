<?php
/**
 * Admin: the "Media Accordion" menu (post type rma_accordion) with an items editor and settings.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type( 'rma_accordion', array(
		'labels'       => array(
			'name'               => __( 'Media Accordions', 'relevant-media-accordion' ),
			'singular_name'      => __( 'Media Accordion', 'relevant-media-accordion' ),
			'menu_name'          => __( 'Media Accordion', 'relevant-media-accordion' ),
			'all_items'          => __( 'All accordions', 'relevant-media-accordion' ),
			'add_new'            => __( 'Add accordion', 'relevant-media-accordion' ),
			'add_new_item'       => __( 'New accordion', 'relevant-media-accordion' ),
			'edit_item'          => __( 'Edit accordion', 'relevant-media-accordion' ),
			'search_items'       => __( 'Search accordions', 'relevant-media-accordion' ),
			'not_found'          => __( 'No accordions yet.', 'relevant-media-accordion' ),
			'not_found_in_trash' => __( 'No accordions in the trash.', 'relevant-media-accordion' ),
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_rest' => false,
		'supports'     => array( 'title' ),
		// The plugin's icon, in one color (assets/menu-icon.svg): WordPress paints it as its dashicons.
		'menu_icon'    => 'data:image/svg+xml;base64,' . base64_encode( (string) file_get_contents( RMA_DIR . '/assets/menu-icon.svg' ) ), // phpcs:ignore WordPress.WP.AlternativeFunctions,WordPress.PHP.DiscouragedPHPFunctions
		'rewrite'      => false,
	) );
} );

add_filter( 'enter_title_here', function ( $text, $post ) {
	return 'rma_accordion' === $post->post_type ? __( 'Name of the accordion (only you see it)', 'relevant-media-accordion' ) : $text;
}, 10, 2 );

add_action( 'add_meta_boxes_rma_accordion', function () {
	add_meta_box( 'rma-items', __( 'Items', 'relevant-media-accordion' ), 'rma_items_box', 'rma_accordion', 'normal', 'high' );
	add_meta_box( 'rma-settings', __( 'Settings', 'relevant-media-accordion' ), 'rma_settings_box', 'rma_accordion', 'normal', 'default' );
	add_meta_box( 'rma-embed', __( 'Shortcode', 'relevant-media-accordion' ), 'rma_embed_box', 'rma_accordion', 'side', 'high' );
} );

/* ---------------------------------------------------------------- Items */

function rma_items_box( $post ) {
	wp_nonce_field( 'rma_save', 'rma_nonce' );
	$items = get_post_meta( $post->ID, '_rma_items', true );
	$items = is_array( $items ) && $items ? $items : array( rma_item_defaults() );

	echo '<div class="rma-admin" data-rma-admin>';
	echo '<p class="rma-help rma-items-intro">' . esc_html__( 'Each item is one title of the accordion. Click an item to edit it, drag it by its handle to change the order. Text, button, icon and image are all optional.', 'relevant-media-accordion' ) . '</p>';
	echo '<ol class="rma-rows" data-rma-rows>';
	foreach ( $items as $i => $item ) {
		rma_item_row( $i, wp_parse_args( $item, rma_item_defaults() ) );
	}
	echo '</ol>';
	echo '<p class="rma-rows-actions"><button type="button" class="button button-primary" data-rma-add><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' . esc_html__( 'Add item', 'relevant-media-accordion' ) . '</button>'
		. '</p>';
	echo '<script type="text/html" id="tmpl-rma-row">';
	rma_item_row( '__i__', rma_item_defaults() );
	echo '</script>';
	echo '</div>';
}

/** One item in the editor. $i is the array key in the form ("__i__" in the template). */
function rma_item_row( $i, $item ) {
	$name  = function ( $key ) use ( $i ) {
		return 'rma_items[' . $i . '][' . $key . ']';
	};
	$plain = trim( wp_strip_all_tags( $item['title'] ) );
	$title = '' !== $plain ? $plain : __( 'New item', 'relevant-media-accordion' );
	$thumb = $item['image'] && 'shortcode' !== $item['media_type'] ? wp_get_attachment_image_url( absint( $item['image'] ), 'thumbnail' ) : '';
	?>
	<li class="rma-row" data-rma-row>
		<div class="rma-row-head">
			<span class="rma-handle dashicons dashicons-move" title="<?php esc_attr_e( 'Drag to reorder', 'relevant-media-accordion' ); ?>" aria-hidden="true"></span>
			<span class="rma-row-no"></span>
			<span class="rma-row-thumb" data-rma-thumb><?php if ( $thumb ) : ?><img src="<?php echo esc_url( $thumb ); ?>" alt=""><?php elseif ( 'shortcode' === $item['media_type'] ) : ?><span class="dashicons dashicons-shortcode" aria-hidden="true"></span><?php endif; ?></span>
			<button type="button" class="rma-row-title" data-rma-toggle aria-expanded="false"><?php echo esc_html( $title ); ?></button>
			<span class="rma-row-tools">
				<button type="button" class="rma-tool" data-rma-duplicate title="<?php esc_attr_e( 'Duplicate', 'relevant-media-accordion' ); ?>"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Duplicate', 'relevant-media-accordion' ); ?></span></button>
				<button type="button" class="rma-tool rma-tool--delete" data-rma-remove title="<?php esc_attr_e( 'Remove', 'relevant-media-accordion' ); ?>"><span class="dashicons dashicons-trash" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'relevant-media-accordion' ); ?></span></button>
			</span>
		</div>
		<div class="rma-row-body">
			<div class="rma-fields">
				<div class="rma-col">
					<div class="rma-block">
						<p class="rma-subheading"><?php esc_html_e( 'Content', 'relevant-media-accordion' ); ?></p>
						<div class="rma-field">
							<label for="rma-title-<?php echo esc_attr( $i ); ?>"><?php esc_html_e( 'Title', 'relevant-media-accordion' ); ?></label>
							<input type="text" class="widefat" id="rma-title-<?php echo esc_attr( $i ); ?>" name="<?php echo esc_attr( $name( 'title' ) ); ?>" value="<?php echo esc_attr( $plain ); ?>" data-rma-title-input>
						</div>
						<div class="rma-field">
							<label for="rma-text-<?php echo esc_attr( $i ); ?>"><?php esc_html_e( 'Text', 'relevant-media-accordion' ); ?></label>
							<textarea class="widefat rma-editor-source" rows="6" id="rma-text-<?php echo esc_attr( $i ); ?>" name="<?php echo esc_attr( $name( 'text' ) ); ?>" data-rma-editor="text"><?php echo esc_textarea( $item['text'] ); ?></textarea>
						</div>
					</div>

					<div class="rma-block">
						<p class="rma-subheading"><?php esc_html_e( 'Button', 'relevant-media-accordion' ); ?>
							<?php rma_tip( __( 'No link: no button. Its look: Settings, Style, Button.', 'relevant-media-accordion' ) ); ?>
						</p>
						<div class="rma-field-group">
							<div class="rma-field">
								<label><?php esc_html_e( 'Text', 'relevant-media-accordion' ); ?></label>
								<input type="text" class="widefat" name="<?php echo esc_attr( $name( 'btn_text' ) ); ?>" value="<?php echo esc_attr( $item['btn_text'] ); ?>" placeholder="<?php esc_attr_e( 'Read more', 'relevant-media-accordion' ); ?>">
							</div>
							<div class="rma-field">
								<label><?php esc_html_e( 'Link', 'relevant-media-accordion' ); ?></label>
								<input type="url" class="widefat" name="<?php echo esc_attr( $name( 'btn_url' ) ); ?>" value="<?php echo esc_attr( $item['btn_url'] ); ?>" placeholder="https://">
							</div>
						</div>
						<div class="rma-field">
							<label class="rma-switch"><input type="checkbox" name="<?php echo esc_attr( $name( 'btn_new_tab' ) ); ?>" value="1" <?php checked( '1', $item['btn_new_tab'] ); ?>> <?php esc_html_e( 'Open in a new tab', 'relevant-media-accordion' ); ?></label>
						</div>
					</div>

					<div class="rma-block">
						<p class="rma-subheading"><?php esc_html_e( 'Icon', 'relevant-media-accordion' ); ?></p>
						<div class="rma-field">
							<?php
							$types = array(
								'none'    => __( 'None', 'relevant-media-accordion' ),
								'builtin' => __( 'Icon set', 'relevant-media-accordion' ),
								'image'   => __( 'Own SVG or image', 'relevant-media-accordion' ),
							);
							if ( 'fontawesome' === $item['icon_type'] ) {
								$types['fontawesome'] = __( 'WPBakery library', 'relevant-media-accordion' );
							}
							rma_segmented( $name( 'icon_type' ), $types, $item['icon_type'], 'data-rma-icon-type' );
							?>
							<input type="hidden" name="<?php echo esc_attr( $name( 'icon_fontawesome' ) ); ?>" value="<?php echo esc_attr( $item['icon_fontawesome'] ); ?>">
						</div>
						<div class="rma-icon-grid" data-rma-icon-panel="builtin">
							<?php foreach ( rma_icons() as $key => $icon ) : ?>
								<label class="rma-icon-choice" title="<?php echo esc_attr( $icon[0] ); ?>">
									<input type="radio" name="<?php echo esc_attr( $name( 'icon' ) ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $item['icon'] ); ?>>
									<span><?php echo rma_icon_svg( $key ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed markup ?><span class="screen-reader-text"><?php echo esc_html( $icon[0] ); ?></span></span>
								</label>
							<?php endforeach; ?>
						</div>
						<div data-rma-icon-panel="image">
							<?php rma_media_field( $name( 'icon_image' ), $item['icon_image'], 'icon' ); ?>
						</div>
					</div>
				</div>

				<div class="rma-col rma-col--image">
					<div class="rma-block">
						<p class="rma-subheading"><?php esc_html_e( 'Beside the list', 'relevant-media-accordion' ); ?></p>
						<div class="rma-field">
							<?php
							rma_segmented( $name( 'media_type' ), array(
								'image'     => __( 'Image', 'relevant-media-accordion' ),
								'shortcode' => __( 'Shortcode', 'relevant-media-accordion' ),
							), $item['media_type'], 'data-rma-media-type' );
							?>
						</div>
						<div data-rma-media-panel="image">
							<?php rma_media_field( $name( 'image' ), $item['image'], 'image' ); ?>
						</div>
						<div data-rma-media-panel="shortcode">
							<textarea class="widefat code" rows="4" name="<?php echo esc_attr( $name( 'shortcode' ) ); ?>" placeholder="[wp_swiper id=&quot;123&quot;]" aria-label="<?php esc_attr_e( 'Shortcode', 'relevant-media-accordion' ); ?>" spellcheck="false"><?php echo esc_textarea( $item['shortcode'] ); ?></textarea>
							<p class="rma-help"><?php esc_html_e( 'A slider, a form, a map… It fills the image\'s frame (Settings, Style, Image); what is taller scrolls in it. A Relevant Slider fills it with its Height set to Auto. Not another Media Accordion.', 'relevant-media-accordion' ); ?></p>
						</div>
						<p class="rma-help"><?php esc_html_e( 'Shown beside the list while this item is open.', 'relevant-media-accordion' ); ?></p>
					</div>
				</div>
			</div>
		</div>
	</li>
	<?php
}

/** Buttons over a radio group, as Relevant Slider's segmented controls. */
function rma_segmented( $name, $options, $value, $attr = '' ) {
	echo '<div class="rma-segmented" role="radiogroup"' . ( $attr ? ' ' . esc_attr( $attr ) : '' ) . '>';
	foreach ( $options as $key => $label ) {
		echo '<label class="rma-segmented__btn"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $key ) . '"' . checked( (string) $key, (string) $value, false ) . '><span>' . esc_html( $label ) . '</span></label>';
	}
	echo '</div>';
}

/** A media library picker: hidden ID, preview, change and remove. */
function rma_media_field( $name, $id, $kind ) {
	$id  = absint( $id );
	$src = $id ? wp_get_attachment_image_url( $id, 'image' === $kind ? 'medium_large' : 'thumbnail' ) : '';
	?>
	<div class="rma-media-field rma-media-field--<?php echo esc_attr( $kind ); ?><?php echo $src ? ' has-image' : ''; ?>" data-rma-media="<?php echo esc_attr( $kind ); ?>">
		<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo $id ? esc_attr( $id ) : ''; ?>" data-rma-media-id>
		<button type="button" class="rma-media-preview" data-rma-media-choose>
			<?php if ( $src ) : ?><img src="<?php echo esc_url( $src ); ?>" alt=""><?php endif; ?>
			<span class="rma-media-empty-label"><span class="dashicons dashicons-format-image" aria-hidden="true"></span><span><?php echo 'image' === $kind ? esc_html__( 'Choose image', 'relevant-media-accordion' ) : esc_html__( 'Choose', 'relevant-media-accordion' ); ?></span></span>
		</button>
		<span class="rma-media-actions">
			<button type="button" class="button button-small" data-rma-media-choose><?php esc_html_e( 'Change', 'relevant-media-accordion' ); ?></button>
			<button type="button" class="button-link button-link-delete" data-rma-media-remove><?php esc_html_e( 'Remove', 'relevant-media-accordion' ); ?></button>
		</span>
	</div>
	<?php
}

/* ---------------------------------------------------------------- Settings */

/** The settings, as pages of a menu, each with blocks of fields (as in Relevant Slider). */
function rma_settings_pages() {
	return array(
		'behaviour' => array(
			'label'  => __( 'Behaviour', 'relevant-media-accordion' ),
			'icon'   => 'dashicons-controls-play',
			'blocks' => array(
				__( 'Opening', 'relevant-media-accordion' ) => array(
					array( 'open_first', 'switch', __( 'Open the first item', 'relevant-media-accordion' ), '', null, array( 'layout' => array( 'accordion' ) ) ),
					array( 'multiple', 'switch', __( 'Allow several open items', 'relevant-media-accordion' ), __( 'The image follows the item opened last.', 'relevant-media-accordion' ), null, array( 'layout' => array( 'accordion' ) ) ),
					array( 'collapsible', 'switch', __( 'Allow closing the open item', 'relevant-media-accordion' ), __( 'Off: one item always stays open.', 'relevant-media-accordion' ), null, array( 'layout' => array( 'accordion' ) ) ),
					array( 'switch_on', 'select', __( 'Show an item on', 'relevant-media-accordion' ), __( 'On touch screens always a tap.', 'relevant-media-accordion' ), array( 'hover' => __( 'Hover', 'relevant-media-accordion' ), 'click' => __( 'Click', 'relevant-media-accordion' ) ), array( 'layout' => array( 'cover', 'split', 'tabs' ) ) ),
				),
				__( 'Closed items', 'relevant-media-accordion' ) => array(
					array( 'closed_show', 'select', __( 'Closed items show', 'relevant-media-accordion' ), '', array( 'title' => __( 'Title only', 'relevant-media-accordion' ), 'text' => __( 'Title + text', 'relevant-media-accordion' ) ), array( 'layout' => array( 'accordion' ) ) ),
					array( 'closed_lines', 'range', __( 'Lines of text', 'relevant-media-accordion' ), __( 'The start of the item\'s Text. Opening the item shows all of it, and the button.', 'relevant-media-accordion' ), '', array( 'layout' => array( 'accordion' ), 'closed_show' => array( 'text' ) ) ),
				),
			),
		),
		'layout'    => array(
			'label'  => __( 'Layout', 'relevant-media-accordion' ),
			'icon'   => 'dashicons-columns',
			'blocks' => array(
				__( 'Layout', 'relevant-media-accordion' ) => array(
					array( 'layout', 'tiles', __( 'Layout', 'relevant-media-accordion' ), '', array(
						'accordion' => __( 'Accordion', 'relevant-media-accordion' ),
						'cover'     => __( 'Cover', 'relevant-media-accordion' ),
						'split'     => __( 'Split', 'relevant-media-accordion' ),
						'tabs'      => __( 'Tabs', 'relevant-media-accordion' ),
					) ),
					array( 'overlay_color', 'color', __( 'Shade over the image', 'relevant-media-accordion' ), __( 'Keeps the titles and the text readable.', 'relevant-media-accordion' ), null, array( 'layout' => array( 'cover' ) ) ),
				),
				__( 'Columns', 'relevant-media-accordion' ) => array(
					array( 'image_position', 'select', __( 'Image', 'relevant-media-accordion' ), '', array( 'left' => __( 'Left', 'relevant-media-accordion' ), 'right' => __( 'Right', 'relevant-media-accordion' ) ), array( 'layout' => array( 'accordion' ) ) ),
					array( 'list_width', 'range', __( 'List width', 'relevant-media-accordion' ), '', '%', array( 'layout' => array( 'accordion' ) ) ),
					array( 'gap', 'text', __( 'Gap between columns', 'relevant-media-accordion' ), '', '56px', array( 'layout' => array( 'accordion', 'split', 'tabs' ) ) ),
				),
				__( 'Phones', 'relevant-media-accordion' ) => array(
					array( 'mobile_image', 'select', __( 'Images on phones', 'relevant-media-accordion' ), '', array( 'inside' => __( 'Inside the open item', 'relevant-media-accordion' ), 'hide' => __( 'Hidden', 'relevant-media-accordion' ) ), array( 'layout' => array( 'accordion' ) ) ),
				),
			),
		),
		'style'     => array(
			'label' => __( 'Style', 'relevant-media-accordion' ),
			'icon'  => 'dashicons-art',
			// Tabs inside the page (rma_settings_box): each with its own blocks.
			'tabs'  => array(
				'items' => array(
					'label'  => __( 'Items', 'relevant-media-accordion' ),
					'icon'   => 'dashicons-list-view',
					'blocks' => array(
						__( 'Look', 'relevant-media-accordion' ) => array(
							array( 'item_style', 'tiles', __( 'Item style', 'relevant-media-accordion' ), '', array(
								'lines'    => __( 'Lines', 'relevant-media-accordion' ),
								'cards'    => __( 'Cards', 'relevant-media-accordion' ),
								'bordered' => __( 'Bordered', 'relevant-media-accordion' ),
								'minimal'  => __( 'Minimal', 'relevant-media-accordion' ),
								'none'     => __( 'None', 'relevant-media-accordion' ),
							), array( 'layout' => array( 'accordion' ) ) ),
							array( 'show_sign', 'switch', __( 'Show plus and minus', 'relevant-media-accordion' ), '', null, array( 'layout' => array( 'accordion' ) ) ),
							array( '__pair', array(
								array( 'accent_color', 'color', __( 'Accent', 'relevant-media-accordion' ), __( 'Icons, the open item\'s line or frame, plus and minus.', 'relevant-media-accordion' ) ),
								array( 'border_color', 'color', __( 'Dividers', 'relevant-media-accordion' ), '', null, array( array( 'layout' => array( 'accordion' ), 'item_style' => array( 'lines' ) ), array( 'layout' => array( 'split', 'tabs' ) ) ) ),
								array( 'item_border', 'color', __( 'Border', 'relevant-media-accordion' ), '', null, array( 'layout' => array( 'accordion' ), 'item_style' => array( 'bordered' ) ) ),
							) ),
							array( '__pair', array(
								array( 'item_bg', 'color', __( 'Background', 'relevant-media-accordion' ), '', null, array( 'layout' => array( 'accordion' ), 'item_style' => array( 'cards' ) ) ),
								array( 'item_bg_open', 'color', __( 'Background of the open item', 'relevant-media-accordion' ), '', null, array( 'layout' => array( 'accordion' ), 'item_style' => array( 'cards' ) ) ),
							) ),
							array( '__pair', array(
								array( 'item_radius', 'text', __( 'Corner radius', 'relevant-media-accordion' ), '', '8px', array( 'layout' => array( 'accordion' ), 'item_style' => array( 'cards', 'bordered' ) ) ),
								array( 'item_gap', 'text', __( 'Space between items', 'relevant-media-accordion' ), '', '10px', array( 'layout' => array( 'accordion' ), 'item_style' => array( 'cards', 'bordered' ) ) ),
							) ),
						),
					),
				),
				'title' => array(
					'label'  => __( 'Title', 'relevant-media-accordion' ),
					'icon'   => 'dashicons-heading',
					'blocks' => array(
						__( 'Typography', 'relevant-media-accordion' ) => array(
							array( 'title_tag', 'select', __( 'Tag', 'relevant-media-accordion' ), '', array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'div' => 'DIV' ) ),
							array( '__pair', array(
								// Empty: the accordion's own size (frontend.css), about these on each device.
								array( 'title_size', 'text', __( 'Font size', 'relevant-media-accordion' ), '', array( 'desktop' => '22', 'tablet' => '20', 'mobile' => '18' ) ),
								// A number (1.3: 1.3 times the size) or pixels (28px).
								array( 'title_line_height', 'text', __( 'Line height', 'relevant-media-accordion' ), '', '1.3' ),
							) ),
							array( '__pair', array(
								array( 'title_weight', 'select', __( 'Font weight', 'relevant-media-accordion' ), '', rma_font_weights() ),
								array( 'title_color_mode', 'colors_mode', __( 'Color', 'relevant-media-accordion' ), '', array( 'title_color', 'title_color_hover' ) ),
							) ),
							array( '__pair', array(
								array( 'title_color', 'color', __( 'Color', 'relevant-media-accordion' ), '', null, array( 'title_color_mode' => array( 'custom' ) ) ),
								array( 'title_color_hover', 'color', __( 'Color on hover', 'relevant-media-accordion' ), '', null, array( 'title_color_mode' => array( 'custom' ) ) ),
							) ),
						),
					),
				),
				'text' => array(
					'label'  => __( 'Text', 'relevant-media-accordion' ),
					'icon'   => 'dashicons-editor-paragraph',
					'blocks' => array(
						__( 'Typography', 'relevant-media-accordion' ) => array(
							array( '__pair', array(
								array( 'text_font', 'select', __( 'Text font', 'relevant-media-accordion' ), '', rma_text_fonts() ),
								array( 'text_size_mode', 'select', __( 'Font size', 'relevant-media-accordion' ), '', array( '' => __( 'Default', 'relevant-media-accordion' ), 'custom' => __( 'Custom', 'relevant-media-accordion' ) ) ),
							) ),
							array( '__pair', array(
								array( 'text_size', 'text', __( 'Size', 'relevant-media-accordion' ), '', array_fill_keys( array( 'desktop', 'tablet', 'mobile' ), rma_theme_text_size() ), array( 'text_size_mode' => array( 'custom' ) ) ),
								array( 'text_line_height', 'text', __( 'Line height', 'relevant-media-accordion' ), '', '1.6', array( 'text_size_mode' => array( 'custom' ) ) ),
							) ),
							array( '__pair', array(
								array( 'text_weight', 'select', __( 'Font weight', 'relevant-media-accordion' ), '', rma_font_weights() ),
								array( 'text_color', 'color_mode', __( 'Color', 'relevant-media-accordion' ) ),
							) ),
						),
					),
				),
				'image' => array(
					'label'  => __( 'Image', 'relevant-media-accordion' ),
					'icon'   => 'dashicons-format-image',
					'blocks' => array(
						__( 'Shape', 'relevant-media-accordion' ) => array(
							array( '__pair', array(
								array( 'image_frame', 'select', __( 'Size', 'relevant-media-accordion' ), __( 'Height of the list: in the layout Accordion, always as tall as the list beside it. Phones, and the other layouts, take the aspect ratio.', 'relevant-media-accordion' ), array( 'aspect' => __( 'Aspect ratio', 'relevant-media-accordion' ), 'custom' => __( 'Custom', 'relevant-media-accordion' ), 'list' => __( 'Height of the list', 'relevant-media-accordion' ) ) ),
								array( 'image_aspect', 'text', __( 'Custom aspect ratio', 'relevant-media-accordion' ), '', '4/3', array( 'image_frame' => array( 'aspect', 'list' ) ) ),
								array( 'image_height', 'text', __( 'Height', 'relevant-media-accordion' ), '', '400px', array( 'image_frame' => array( 'custom' ) ) ),
							) ),
							array( '__pair', array(
								array( 'image_fit', 'select', __( 'Object-fit', 'relevant-media-accordion' ), '', array( 'cover' => __( 'Cover', 'relevant-media-accordion' ), 'contain' => __( 'Contain', 'relevant-media-accordion' ) ) ),
								array( 'image_object_position', 'select', __( 'Object position', 'relevant-media-accordion' ), '', rma_object_positions() ),
							) ),
							array( 'image_radius', 'text', __( 'Corner radius', 'relevant-media-accordion' ), '', __( 'theme', 'relevant-media-accordion' ) ),
						),
						__( 'Scrolling', 'relevant-media-accordion' ) => array(
							array( 'sticky', 'switch', __( 'Sticky image', 'relevant-media-accordion' ), __( 'Stays in view while a long list scrolls.', 'relevant-media-accordion' ), null, array( 'layout' => array( 'accordion' ) ) ),
						),
					),
				),
				'button' => array(
					'label'  => __( 'Button', 'relevant-media-accordion' ),
					'icon'   => 'dashicons-button',
					'blocks' => array(
						__( 'Style', 'relevant-media-accordion' ) => array(
							array( 'button_style', 'tiles', __( 'Button style', 'relevant-media-accordion' ), '', array( 'flat' => __( 'Flat', 'relevant-media-accordion' ), 'bordered' => __( 'Bordered', 'relevant-media-accordion' ), 'link' => __( 'Link button', 'relevant-media-accordion' ) ) ),
							array( 'button_shape', 'tiles', __( 'Button shape', 'relevant-media-accordion' ), '', array( 'rectangle' => __( 'Rectangle', 'relevant-media-accordion' ), 'round' => __( 'Round', 'relevant-media-accordion' ), 'rounded' => __( 'Rounded', 'relevant-media-accordion' ) ), array( 'button_style' => array( 'flat', 'bordered' ) ) ),
							array( 'button_size', 'select', __( 'Button size', 'relevant-media-accordion' ), '', array( 'extra-small' => __( 'Extra small', 'relevant-media-accordion' ), 'small' => __( 'Small', 'relevant-media-accordion' ), 'default' => __( 'Default', 'relevant-media-accordion' ), 'large' => __( 'Large', 'relevant-media-accordion' ), 'extra-large' => __( 'Extra large', 'relevant-media-accordion' ) ) ),
						),
						__( 'Icon', 'relevant-media-accordion' ) => array(
							array( 'button_icon_type', 'segmented', __( 'Icon', 'relevant-media-accordion' ), '', array( 'none' => __( 'None', 'relevant-media-accordion' ), 'set' => __( 'Icon set', 'relevant-media-accordion' ), 'image' => __( 'Own SVG or image', 'relevant-media-accordion' ) ) ),
							array( 'button_icon', 'button_icons', '', '', null, array( 'button_icon_type' => array( 'set' ) ) ),
							array( 'button_icon_image', 'media', '', '', null, array( 'button_icon_type' => array( 'image' ) ) ),
							array( 'button_icon_side', 'segmented', __( 'Icon position', 'relevant-media-accordion' ), '', array( 'left' => __( 'Left of the text', 'relevant-media-accordion' ), 'right' => __( 'Right of the text', 'relevant-media-accordion' ) ), array( 'button_icon_type' => array( 'set', 'image' ) ) ),
						),
						__( 'Colors', 'relevant-media-accordion' ) => array(
							array( '__pair', array(
								array( 'button_color', 'color', __( 'Background', 'relevant-media-accordion' ), '' ),
								array( 'button_color_hover', 'color', __( 'Background on hover', 'relevant-media-accordion' ), '' ),
							) ),
							array( '__pair', array(
								array( 'button_text_color', 'color', __( 'Text color', 'relevant-media-accordion' ) ),
								array( 'button_text_color_hover', 'color', __( 'Text color on hover', 'relevant-media-accordion' ) ),
							) ),
						),
					),
				),
			),
		),
		'custom'    => array(
			'label'  => __( 'Custom', 'relevant-media-accordion' ),
			'icon'   => 'dashicons-editor-code',
			'blocks' => array(
				__( 'CSS', 'relevant-media-accordion' ) => array(
					array( 'el_class', 'text', __( 'Extra CSS class', 'relevant-media-accordion' ), '', '' ),
				),
			),
		),
	);
}

/** The grey cards of one page or tab: a subheading, then its fields (two in a row for '__pair'). */
function rma_settings_blocks( $blocks, $s ) {
	foreach ( $blocks as $title => $fields ) {
		echo '<div class="rma-block"><p class="rma-subheading">' . esc_html( $title ) . '</p>';
		foreach ( $fields as $field ) {
			if ( '__pair' === $field[0] ) {
				echo '<div class="rma-field-group rma-field-group--even">';
				foreach ( $field[1] as $sub ) {
					rma_setting_field( $sub, $s );
				}
				echo '</div>';
				continue;
			}
			rma_setting_field( $field, $s );
		}
		echo '</div>';
	}
}

/** A page with tabs (Style): a bar of tabs, then one panel per tab (admin.js switches them). */
function rma_settings_tabs( $page, $tabs, $s ) {
	echo '<div class="rma-tabs" role="tablist" aria-label="' . esc_attr__( 'Style', 'relevant-media-accordion' ) . '">';
	$first = true;
	foreach ( $tabs as $key => $tab ) {
		$id = 'rma-tab-' . $page . '-' . $key;
		echo '<button type="button" class="rma-tabs__tab" role="tab" id="' . esc_attr( $id ) . '" data-rma-tab="' . esc_attr( $key ) . '" aria-controls="' . esc_attr( $id ) . '-panel" aria-selected="' . ( $first ? 'true' : 'false' ) . '"' . ( $first ? '' : ' tabindex="-1"' ) . '>'
			. esc_html( $tab['label'] ) . '</button>';
		$first = false;
	}
	echo '</div>';
	$first = true;
	foreach ( $tabs as $key => $tab ) {
		$id = 'rma-tab-' . $page . '-' . $key;
		echo '<div class="rma-tab-panel" role="tabpanel" id="' . esc_attr( $id ) . '-panel" aria-labelledby="' . esc_attr( $id ) . '" data-rma-tab-panel="' . esc_attr( $key ) . '"' . ( $first ? '' : ' hidden' ) . '>';
		rma_settings_blocks( $tab['blocks'], $s );
		echo '</div>';
		$first = false;
	}
}

function rma_settings_box( $post ) {
	$saved = get_post_meta( $post->ID, '_rma_settings', true );
	$s     = rma_sanitize_settings( is_array( $saved ) ? $saved : array() );
	$pages = rma_settings_pages();

	echo '<div class="rma-settings" data-rma-settings>';
	// No longer a field (the browser picks the file by "sizes"); a value saved before is kept.
	echo '<input type="hidden" name="rma_settings[image_size]" value="' . esc_attr( $s['image_size'] ) . '">';

	// Menu.
	echo '<nav class="rma-menu" aria-label="' . esc_attr__( 'Settings', 'relevant-media-accordion' ) . '">';
	$first = true;
	foreach ( $pages as $key => $page ) {
		echo '<button type="button" class="rma-menu__item" data-rma-page="' . esc_attr( $key ) . '" aria-current="' . ( $first ? 'true' : 'false' ) . '">'
			. '<span class="dashicons ' . esc_attr( $page['icon'] ) . '" aria-hidden="true"></span>' . esc_html( $page['label'] ) . '</button>';
		$first = false;
	}
	echo '</nav>';

	// Pages.
	echo '<div class="rma-settings__pane">';
	$first = true;
	foreach ( $pages as $key => $page ) {
		echo '<fieldset class="rma-page" data-rma-pane="' . esc_attr( $key ) . '"' . ( $first ? '' : ' hidden' ) . '><legend>' . esc_html( $page['label'] ) . '</legend>';
		if ( ! empty( $page['intro'] ) ) {
			echo '<p class="rma-help rma-page-intro">' . esc_html( $page['intro'] ) . '</p>';
		}
		if ( ! empty( $page['tabs'] ) ) {
			rma_settings_tabs( $key, $page['tabs'], $s );
		} else {
			rma_settings_blocks( $page['blocks'], $s );
		}
		if ( ! empty( $page['note'] ) ) {
			echo '<p class="rma-help rma-page-note">' . esc_html( $page['note'] ) . '</p>';
		}
		echo '</fieldset>';
		$first = false;
	}
	echo '</div>';

	// A sketch of the layout (admin.js, preview): bars for text, a block for the image.
	echo '<aside class="rma-preview" data-rma-preview aria-label="' . esc_attr__( 'Layout preview', 'relevant-media-accordion' ) . '">'
		. '<div class="rma-preview__bar"><span class="rma-preview__label">' . esc_html__( 'Layout preview', 'relevant-media-accordion' ) . '</span>'
		. '<span class="rma-preview__devices" role="group">'
		. '<button type="button" class="is-active" data-rma-device="desktop" aria-pressed="true"><span class="dashicons dashicons-desktop" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Desktop', 'relevant-media-accordion' ) . '</span></button>'
		. '<button type="button" data-rma-device="tablet" aria-pressed="false"><span class="dashicons dashicons-tablet" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Tablet', 'relevant-media-accordion' ) . '</span></button>'
		. '<button type="button" data-rma-device="mobile" aria-pressed="false"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Phone', 'relevant-media-accordion' ) . '</span></button>'
		. '</span></div>'
		. '<div class="rma-preview__stage"><div class="rma-preview__canvas" data-rma-preview-canvas></div></div>'
		. '</aside>';

	echo '</div>';
}

/**
 * A color field, as Relevant Slider's: a swatch that opens the picker (Pickr) with the theme's colors,
 * opacity, the eyedropper and Default. Empty means "follow the theme"; the swatch then says so.
 */
/** A "?" that shows a hint on hover or focus (admin.css, .rma-tip). */
function rma_tip( $text ) {
	echo '<span class="rma-tip" tabindex="0" role="note" aria-label="' . esc_attr( $text ) . '" data-tip="' . esc_attr( $text ) . '">?</span>';
}

function rma_color_pick( $name, $value, $id, $label, $theme_color = '', $key = '' ) {
	?>
	<span class="rma-color-pick" data-rma-color data-rma-key="<?php echo esc_attr( $key ); ?>" data-theme-color="<?php echo esc_attr( $theme_color ); ?>">
		<input type="hidden" class="rma-color-pick__value" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
		<button type="button" class="rma-color-pick__swatch" id="<?php echo esc_attr( $id ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-label" aria-expanded="false">
			<span class="rma-color-pick__chip" aria-hidden="true"></span>
		</button>
		<span class="rma-color-pick__text" aria-live="polite"></span>
	</span>
	<?php
}

/** The units a length can have, as the front end takes them (rma_css_length()). */
function rma_length_units() {
	return array( 'px', '%', 'rem', 'em', 'vw', 'vh' );
}

/**
 * A length: a number and its unit (a list), kept together in one hidden value ("40px").
 * Empty: the placeholder's length (the default, or the desktop's on tablet: admin.js).
 */
function rma_length_field( $name, $id, $value, $placeholder, $labelled_by, $units = null ) {
	$units = $units ? $units : rma_length_units();
	$num  = '';
	$unit = 'px';
	if ( preg_match( '/^(\d+(?:\.\d+)?)(px|rem|em|%|vw|vh)$/', (string) $value, $m ) ) {
		$num  = $m[1];
		$unit = $m[2];
	}
	$ph = preg_match( '/^(\d+(?:\.\d+)?)(px|rem|em|%|vw|vh)$/', (string) $placeholder, $p ) ? $p : array( '', (string) $placeholder, 'px' );
	if ( '' === $num ) {
		$unit = $ph[2];
	}
	echo '<span class="rma-length' . ( 1 === count( $units ) ? ' rma-length--fixed' : '' ) . '" data-rma-length data-default="' . esc_attr( $placeholder ) . '">'
		. '<input type="number" class="rma-length__num" id="' . esc_attr( $id ) . '" min="0" step="any" inputmode="decimal" value="' . esc_attr( $num ) . '" placeholder="' . esc_attr( $ph[1] ) . '" aria-labelledby="' . esc_attr( $labelled_by ) . '">'
		// One unit only (the radius: px): shown, not chosen.
		. '<select class="rma-length__unit' . ( 1 === count( $units ) ? ' is-fixed' : '' ) . '" aria-label="' . esc_attr__( 'Unit', 'relevant-media-accordion' ) . '"' . ( 1 === count( $units ) ? ' tabindex="-1"' : '' ) . '>';
	foreach ( $units as $u ) {
		echo '<option value="' . esc_attr( $u ) . '"' . selected( $u, $unit, false ) . '>' . esc_html( $u ) . '</option>';
	}
	echo '</select>' . ( 1 === count( $units ) ? '<span class="rma-length__suffix" aria-hidden="true">' . esc_html( $units[0] ) . '</span>' : '' )
		. '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" data-rma-length-value></span>';
}

/** The devices a setting can differ on, largest first: each takes the next larger one's value when empty. */
function rma_devices() {
	return array(
		'desktop' => array( __( 'Desktop (1025px and wider)', 'relevant-media-accordion' ), 'dashicons-desktop' ),
		'tablet'  => array( __( 'Tablet (769–1024px)', 'relevant-media-accordion' ), 'dashicons-tablet' ),
		'mobile'  => array( __( 'Mobile (below 769px)', 'relevant-media-accordion' ), 'dashicons-smartphone' ),
	);
}

/** The devices a setting has: desktop, and each whose key ({key}_tablet, {key}_mobile) is a setting. */
function rma_setting_devices( $key ) {
	$defaults = rma_settings_defaults();
	$devices  = array( 'desktop' => $key );
	foreach ( array( 'tablet', 'mobile' ) as $device ) {
		if ( array_key_exists( $key . '_' . $device, $defaults ) ) {
			$devices[ $device ] = $key . '_' . $device;
		}
	}
	return $devices;
}

/** The device buttons by a field's label, as Relevant Slider's. */
function rma_device_buttons( $devices ) {
	$all = rma_devices();
	echo '<span class="rma-devices" role="group" aria-label="' . esc_attr__( 'Device', 'relevant-media-accordion' ) . '">';
	foreach ( array_keys( $devices ) as $device ) {
		$meta = $all[ $device ];
		echo '<button type="button" class="rma-devices__btn' . ( 'desktop' === $device ? ' is-active' : '' ) . '" data-device="' . esc_attr( $device ) . '"'
			. ' aria-pressed="' . ( 'desktop' === $device ? 'true' : 'false' ) . '" title="' . esc_attr( $meta[0] ) . '">'
			. '<span class="dashicons ' . esc_attr( $meta[1] ) . '" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html( $meta[0] ) . '</span></button>';
	}
	echo '</span>';
}

/** Settings whose value is a length: a number and a unit list (rma_length_field()). */
function rma_length_keys() {
	return array( 'gap', 'image_radius', 'image_height', 'title_size', 'text_size', 'item_radius', 'item_gap' );
}

/**
 * A whole number in its range (rma_setting_ranges()): a slider beside the number, as Relevant Slider's.
 * The slider has no name: the number is the value saved, admin.js keeps the two in step.
 * On tablet and mobile an empty number takes the larger device's.
 */
function rma_range_field( $name, $id, $value, $key, $unit, $desktop ) {
	$ranges   = rma_setting_ranges();
	$defaults = rma_settings_defaults();
	$limits   = ' min="' . (int) $ranges[ $key ][0] . '" max="' . (int) $ranges[ $key ][1] . '" step="1" aria-labelledby="rma-s-' . esc_attr( $key ) . '-label"';
	echo '<span class="rma-range" data-rma-range data-default="' . esc_attr( $desktop ? $defaults[ $key ] : '' ) . '">'
		. '<input type="range" class="rma-range__slider" value="' . esc_attr( '' !== $value ? $value : $defaults[ $key ] ) . '"' . $limits . '>' // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
		. '<span class="rma-range__box' . ( '' !== $unit ? ' has-unit' : '' ) . '"><input type="number" class="rma-range__num" name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" value="' . esc_attr( $value ) . '" inputmode="numeric"' . $limits . '>' // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
		. ( '' !== $unit ? '<span class="rma-range__unit" aria-hidden="true">' . esc_html( $unit ) . '</span>' : '' ) . '</span></span>';
}

/**
 * A setting with a value per device: the device buttons by its label, one value shown at a time.
 * A smaller device's empty value takes the larger one's (Inherit; admin.js shows what it takes).
 * Types: segmented, select, range (its unit as the extra), text, or a length (rma_length_keys()).
 */
function rma_responsive_field( $field, $s ) {
	list( $key, $type, $label ) = $field;
	$help    = isset( $field[3] ) ? $field[3] : '';
	$extra   = isset( $field[4] ) ? $field[4] : null;
	$devices = rma_setting_devices( $key );
	$length  = in_array( $key, rma_length_keys(), true );
	$inherit = __( 'Inherit', 'relevant-media-accordion' );

	$show = isset( $field[5] ) ? $field[5] : null;
	echo '<div class="rma-field rma-field--' . esc_attr( $type ) . ' rma-field--responsive" data-rma-responsive' . ( $show ? ' data-rma-show="' . esc_attr( wp_json_encode( $show ) ) . '"' : '' ) . '>';
	echo '<div class="rma-field__head"><span class="rma-label" id="rma-s-' . esc_attr( $key ) . '-label">' . esc_html( $label ) . '</span>';
	rma_device_buttons( $devices );
	echo '</div>';
	foreach ( $devices as $device => $k ) {
		$desktop = 'desktop' === $device;
		echo '<div class="rma-device-value" data-device="' . esc_attr( $device ) . '"' . ( $desktop ? '' : ' hidden' ) . '>';
		$name = 'rma_settings[' . $k . ']';
		$id   = 'rma-s-' . $k;
		if ( 'segmented' === $type ) {
			rma_segmented( $name, $desktop ? $extra : array( '' => $inherit ) + $extra, $s[ $k ] );
		} elseif ( 'select' === $type ) {
			$options = $extra;
			if ( ! $desktop ) {
				unset( $options[''] );
				$options = array( '' => $inherit ) + $options;
			}
			echo '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" aria-labelledby="rma-s-' . esc_attr( $key ) . '-label">';
			foreach ( $options as $value => $text ) {
				echo '<option value="' . esc_attr( $value ) . '"' . selected( (string) $value, $s[ $k ], false ) . '>' . esc_html( $text ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'range' === $type ) {
			rma_range_field( $name, $id, $s[ $k ], $key, (string) $extra, $desktop );
		} elseif ( $length ) {
			// Gap on tablet: 32px when the desktop has none (frontend.css).
			if ( is_array( $extra ) ) {
				$default = isset( $extra[ $device ] ) ? $extra[ $device ] : '';
			} else {
				$default = $desktop ? (string) $extra : ( 'gap' === $key ? '32px' : (string) $extra );
			}
			$px_only = in_array( $key, array( 'image_radius', 'title_size', 'text_size', 'item_radius', 'item_gap' ), true );
			rma_length_field( $name, $id, $s[ $k ], $default, 'rma-s-' . $key . '-label', $px_only ? array( 'px' ) : null );
		} else {
			echo '<input type="text" name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" value="' . esc_attr( $s[ $k ] ) . '" placeholder="' . esc_attr( (string) $extra ) . '"'
				. ' data-rma-default="' . esc_attr( (string) $extra ) . '" aria-labelledby="rma-s-' . esc_attr( $key ) . '-label">';
		}
		echo '</div>';
	}
	if ( $help ) {
		echo '<p class="rma-help">' . esc_html( $help ) . '</p>';
	}
	echo '</div>';
}

/** One field of the settings: array( key, type, label, help, options or placeholder ). */
function rma_setting_field( $field, $s ) {
	list( $key, $type, $label ) = $field;
	$help  = isset( $field[3] ) ? $field[3] : '';
	$extra = isset( $field[4] ) ? $field[4] : null;
	$show  = isset( $field[5] ) ? $field[5] : null;
	$name  = 'rma_settings[' . $key . ']';
	$id    = 'rma-s-' . $key;

	// A field with a value per device (key_tablet in the settings): Desktop and Tablet, as Relevant Slider's.
	if ( count( rma_setting_devices( $key ) ) > 1 && in_array( $type, array( 'segmented', 'select', 'text', 'range' ), true ) ) {
		rma_responsive_field( $field, $s );
		return;
	}

	// Shown only while other settings have these values (admin.js): array( key => array( values ) ), or a list of such arrays (any of them).
	echo '<div class="rma-field rma-field--' . esc_attr( $type ) . '"' . ( $show ? ' data-rma-show="' . esc_attr( wp_json_encode( $show ) ) . '"' : '' ) . '>';
	switch ( $type ) {
		case 'tiles':
			// Pictures of the choices (assets/images/{key with -}/{choice}.svg), as Relevant Slider's tiles.
			echo '<span class="rma-label">' . esc_html( $label ) . '</span><div class="rma-tiles rma-tiles--' . esc_attr( str_replace( '_', '-', $key ) ) . '" role="radiogroup" aria-label="' . esc_attr( $label ) . '">';
			foreach ( $extra as $value => $text ) {
				$svg = rma_svg_file( str_replace( '_', '-', $key ) . '/' . $value . '.svg', 'rma-tile__svg' );
				echo '<label class="rma-tile" title="' . esc_attr( $text ) . '"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . checked( (string) $value, $s[ $key ], false ) . '>'
					. '<span class="rma-tile__box">' . $svg . '<span class="' . ( in_array( $key, array( 'item_style', 'layout' ), true ) ? 'rma-tile__name' : 'screen-reader-text' ) . '">' . esc_html( $text ) . '</span></span></label>'; // phpcs:ignore WordPress.Security.EscapeOutput -- plugin's own SVG
			}
			echo '</div>';
			break;
		case 'button_icons':
			echo '<div class="rma-icon-grid rma-icon-grid--button" role="radiogroup" aria-label="' . esc_attr__( 'Icon', 'relevant-media-accordion' ) . '">';
			foreach ( rma_button_icons() as $value => $text ) {
				echo '<label class="rma-icon-choice" title="' . esc_attr( $text ) . '"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . checked( $value, $s[ $key ], false ) . '>'
					. '<span>' . rma_svg_file( 'button-icon/' . $value . '.svg', 'rma-tile__icon' ) . '<span class="screen-reader-text">' . esc_html( $text ) . '</span></span></label>'; // phpcs:ignore WordPress.Security.EscapeOutput -- plugin's own SVG
			}
			echo '</div>';
			break;
		case 'media':
			rma_media_field( $name, $s[ $key ], 'icon' );
			break;
		case 'switch':
			// The hidden field makes a switch that is off arrive as "off" rather than missing.
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="">'
				. '<label class="rma-switch"><input type="checkbox" name="' . esc_attr( $name ) . '" value="yes"' . checked( 'yes', $s[ $key ], false ) . '> ' . esc_html( $label ) . '</label>';
			// A switch's hint is a tooltip beside it.
			if ( $help ) {
				rma_tip( $help );
				$help = '';
			}
			break;
		case 'segmented':
			echo '<span class="rma-label">' . esc_html( $label ) . '</span>';
			rma_segmented( $name, $extra, $s[ $key ] );
			break;
		case 'select':
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><select name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '">';
			foreach ( $extra as $value => $text ) {
				echo '<option value="' . esc_attr( $value ) . '"' . selected( (string) $value, $s[ $key ], false ) . '>' . esc_html( $text ) . '</option>';
			}
			echo '</select>';
			break;
		case 'length':
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
			rma_length_field( $name, $id, $s[ $key ], (string) $extra, $id . '-label', array( 'px' ) );
			break;
		case 'color_mode':
			// As Relevant Slider's: Default (the theme's) or Custom, its swatch beside the list.
			$custom = '' !== $s[ $key ];
			echo '<label for="' . esc_attr( $id ) . '-mode">' . esc_html( $label ) . '</label><span class="rma-color-mode" data-rma-color-mode>'
				. '<select id="' . esc_attr( $id ) . '-mode" class="rma-color-mode__select">'
				. '<option value=""' . selected( $custom, false, false ) . '>' . esc_html__( 'Default', 'relevant-media-accordion' ) . '</option>'
				. '<option value="custom"' . selected( $custom, true, false ) . '>' . esc_html__( 'Custom', 'relevant-media-accordion' ) . '</option></select>'
				. '<span class="rma-color-mode__pick"' . ( $custom ? '' : ' hidden' ) . '>';
			$defaults = rma_theme_defaults();
			rma_color_pick( $name, $s[ $key ], $id, $label, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '', $key );
			echo '</span></span>';
			break;
		case 'colors_mode':
			// Default or Custom for several colors, in a row of their own below. Not saved: Custom when one of them is set.
			$custom = '' !== implode( '', array_intersect_key( $s, array_flip( $extra ) ) );
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><select name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" data-rma-colors="' . esc_attr( wp_json_encode( $extra ) ) . '">'
				. '<option value=""' . selected( $custom, false, false ) . '>' . esc_html__( 'Default', 'relevant-media-accordion' ) . '</option>'
				. '<option value="custom"' . selected( $custom, true, false ) . '>' . esc_html__( 'Custom', 'relevant-media-accordion' ) . '</option></select>';
			break;
		case 'color':
			// A color's hint: a tooltip by its label.
			echo '<span class="rma-label" id="' . esc_attr( $id ) . '-label">' . esc_html( $label );
			if ( $help ) {
				rma_tip( $help );
				$help = '';
			}
			echo '</span>';
			$defaults = rma_theme_defaults();
			rma_color_pick( $name, $s[ $key ], $id, $label, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '', $key );
			break;
		default:
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><input type="text" name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" value="' . esc_attr( $s[ $key ] ) . '" placeholder="' . esc_attr( (string) $extra ) . '">';
	}
	if ( $help ) {
		echo '<p class="rma-help">' . esc_html( $help ) . '</p>';
	}
	echo '</div>';
}

/* ---------------------------------------------------------------- Embed */

function rma_embed_box( $post ) {
	if ( 'publish' !== $post->post_status ) {
		echo '<p class="rma-help">' . esc_html__( 'Publish the accordion, then insert it on a page.', 'relevant-media-accordion' ) . '</p>';
		return;
	}
	$code = '[rel_media_accordion id="' . $post->ID . '"]';
	echo '<div class="rma-copy"><input type="text" class="rma-code" readonly value="' . esc_attr( $code ) . '" aria-label="' . esc_attr__( 'Shortcode', 'relevant-media-accordion' ) . '">'
		. '<button type="button" class="button" data-rma-copy><span class="dashicons dashicons-admin-page" aria-hidden="true"></span> ' . esc_html__( 'Copy', 'relevant-media-accordion' ) . '</button></div>'
		. '<p class="rma-help">' . esc_html__( 'Paste it into any page or widget. Block editor: the block "Media Accordion". WPBakery: the element "Media Accordion".', 'relevant-media-accordion' ) . '</p>';
}

/* ---------------------------------------------------------------- Save */

add_action( 'save_post_rma_accordion', function ( $id ) {
	if ( ! isset( $_POST['rma_nonce'] ) || ! is_string( $_POST['rma_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rma_nonce'] ) ), 'rma_save' )
		|| ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return;
	}
	$items    = isset( $_POST['rma_items'] ) && is_array( $_POST['rma_items'] ) ? wp_unslash( $_POST['rma_items'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized below
	$settings = isset( $_POST['rma_settings'] ) && is_array( $_POST['rma_settings'] ) ? wp_unslash( $_POST['rma_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized below
	unset( $items['__i__'] );
	update_post_meta( $id, '_rma_items', rma_sanitize_items( $items ) );
	update_post_meta( $id, '_rma_settings', rma_sanitize_settings( $settings ) );
} );

/* ---------------------------------------------------------------- List screen */

add_filter( 'manage_rma_accordion_posts_columns', function ( $columns ) {
	$date = isset( $columns['date'] ) ? $columns['date'] : null;
	unset( $columns['date'] );
	$columns['rma_items']     = __( 'Items', 'relevant-media-accordion' );
	$columns['rma_shortcode'] = __( 'Shortcode', 'relevant-media-accordion' );
	if ( $date ) {
		$columns['date'] = $date;
	}
	return $columns;
} );

add_action( 'manage_rma_accordion_posts_custom_column', function ( $column, $id ) {
	if ( 'rma_items' === $column ) {
		$items = get_post_meta( $id, '_rma_items', true );
		echo (int) ( is_array( $items ) ? count( $items ) : 0 );
	} elseif ( 'rma_shortcode' === $column ) {
		echo '<code>' . esc_html( '[rel_media_accordion id="' . $id . '"]' ) . '</code>';
	}
}, 10, 2 );

/* Duplicate, from the row actions of the list. */
add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( 'rma_accordion' === $post->post_type && 'trash' !== $post->post_status && current_user_can( 'edit_post', $post->ID ) ) {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=rma_duplicate&post=' . $post->ID ), 'rma_duplicate_' . $post->ID );
		$actions['rma_duplicate'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Duplicate', 'relevant-media-accordion' ) . '</a>';
	}
	return $actions;
}, 10, 2 );

add_action( 'admin_post_rma_duplicate', function () {
	$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	check_admin_referer( 'rma_duplicate_' . $id );
	$post = get_post( $id );
	if ( ! $post || 'rma_accordion' !== $post->post_type || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( esc_html__( 'This accordion cannot be duplicated.', 'relevant-media-accordion' ) );
	}
	$new = wp_insert_post( wp_slash( array(
		'post_type'   => 'rma_accordion',
		'post_status' => 'draft',
		/* translators: %s: title of the accordion copied */
		'post_title'  => sprintf( __( '%s (copy)', 'relevant-media-accordion' ), $post->post_title ),
		'meta_input'  => array(
			'_rma_items'    => get_post_meta( $id, '_rma_items', true ),
			'_rma_settings' => get_post_meta( $id, '_rma_settings', true ),
		),
	) ), true );
	if ( is_wp_error( $new ) ) {
		wp_die( esc_html( $new->get_error_message() ) );
	}
	wp_safe_redirect( get_edit_post_link( $new, 'raw' ) );
	exit;
} );

/* ---------------------------------------------------------------- Assets */

add_action( 'admin_enqueue_scripts', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'rma_accordion' !== $screen->post_type || 'post' !== $screen->base ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_editor();
	// The color picker, as Relevant Slider's (assets/vendor/pickr, MIT).
	wp_enqueue_style( 'rma-pickr', plugins_url( 'assets/vendor/pickr/classic.min.css', RMA_FILE ), array(), '1.9.1' );
	wp_enqueue_script( 'rma-pickr', plugins_url( 'assets/vendor/pickr/pickr.min.js', RMA_FILE ), array(), '1.9.1', true );
	wp_enqueue_style( 'rma-admin', plugins_url( 'assets/admin.css', RMA_FILE ), array( 'rma-pickr' ), rma_asset_version( 'assets/admin.css' ) );
	wp_enqueue_script( 'rma-admin', plugins_url( 'assets/admin.js', RMA_FILE ), array( 'jquery', 'jquery-ui-sortable', 'editor', 'rma-pickr' ), rma_asset_version( 'assets/admin.js' ), true );
	wp_localize_script( 'rma-admin', 'rmaAdmin', array(
		'newItem'     => __( 'New item', 'relevant-media-accordion' ),
		'chooseImage' => __( 'Choose image', 'relevant-media-accordion' ),
		'useImage'    => __( 'Use this image', 'relevant-media-accordion' ),
		'confirmDel'  => __( 'Remove this item?', 'relevant-media-accordion' ),
		'copied'      => __( 'Copied', 'relevant-media-accordion' ),
		'themeColor'  => __( 'Theme color', 'relevant-media-accordion' ),
		'byDefault'   => __( 'default', 'relevant-media-accordion' ),
		'inherit'     => __( 'Inherit', 'relevant-media-accordion' ),
		'palette'     => rma_palette(),
		'textColors'  => rma_tinymce_color_map(),
		'colorPicker' => array(
			'ui:dialog'       => __( 'Color picker', 'relevant-media-accordion' ),
			'btn:toggle'      => __( 'Choose a color', 'relevant-media-accordion' ),
			'btn:swatch'      => __( 'Color', 'relevant-media-accordion' ),
			'btn:cancel'      => __( 'Cancel', 'relevant-media-accordion' ),
			'aria:btn:cancel' => __( 'Back to the color it had when opened', 'relevant-media-accordion' ),
			'aria:input'      => __( 'Color value', 'relevant-media-accordion' ),
			'aria:palette'    => __( 'Color and brightness', 'relevant-media-accordion' ),
			'aria:hue'        => __( 'Hue', 'relevant-media-accordion' ),
			'aria:opacity'    => __( 'Opacity', 'relevant-media-accordion' ),
			'default'         => __( 'Default', 'relevant-media-accordion' ),
			'defaultLabel'    => __( 'Back to the default color', 'relevant-media-accordion' ),
			'eyedropper'      => __( 'Pick a color from the screen', 'relevant-media-accordion' ),
		),
	) );
} );
