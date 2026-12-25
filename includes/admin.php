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
		'menu_icon'    => 'dashicons-list-view',
		'rewrite'      => false,
	) );
} );

add_filter( 'enter_title_here', function ( $text, $post ) {
	return 'rma_accordion' === $post->post_type ? __( 'Name of the accordion (only you see it)', 'relevant-media-accordion' ) : $text;
}, 10, 2 );

add_action( 'add_meta_boxes_rma_accordion', function () {
	add_meta_box( 'rma-items', __( 'Items', 'relevant-media-accordion' ), 'rma_items_box', 'rma_accordion', 'normal', 'high' );
	add_meta_box( 'rma-settings', __( 'Settings', 'relevant-media-accordion' ), 'rma_settings_box', 'rma_accordion', 'normal', 'default' );
	add_meta_box( 'rma-embed', __( 'Insert on a page', 'relevant-media-accordion' ), 'rma_embed_box', 'rma_accordion', 'side', 'default' );
} );

/* ---------------------------------------------------------------- Items */

function rma_items_box( $post ) {
	wp_nonce_field( 'rma_save', 'rma_nonce' );
	$items = get_post_meta( $post->ID, '_rma_items', true );
	$items = is_array( $items ) && $items ? $items : array( rma_item_defaults() );

	echo '<div class="rma-admin" data-rma-admin>';
	echo '<ol class="rma-rows" data-rma-rows>';
	foreach ( $items as $i => $item ) {
		rma_item_row( $i, wp_parse_args( $item, rma_item_defaults() ) );
	}
	echo '</ol>';
	echo '<p class="rma-rows-actions"><button type="button" class="button button-primary" data-rma-add><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' . esc_html__( 'Add item', 'relevant-media-accordion' ) . '</button>'
		. ' <span class="description">' . esc_html__( 'Drag the items by their handle to change the order.', 'relevant-media-accordion' ) . '</span></p>';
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
	$title = '' !== $item['title'] ? $item['title'] : __( 'New item', 'relevant-media-accordion' );
	?>
	<li class="rma-row<?php echo '__i__' === $i ? ' is-open' : ''; ?>" data-rma-row>
		<div class="rma-row-head">
			<span class="rma-handle dashicons dashicons-move" title="<?php esc_attr_e( 'Drag to reorder', 'relevant-media-accordion' ); ?>" aria-hidden="true"></span>
			<span class="rma-row-no"></span>
			<button type="button" class="rma-row-title" data-rma-toggle aria-expanded="<?php echo '__i__' === $i ? 'true' : 'false'; ?>"><?php echo esc_html( $title ); ?></button>
			<span class="rma-row-tools">
				<button type="button" class="button-link" data-rma-duplicate><?php esc_html_e( 'Duplicate', 'relevant-media-accordion' ); ?></button>
				<button type="button" class="button-link button-link-delete" data-rma-remove><?php esc_html_e( 'Remove', 'relevant-media-accordion' ); ?></button>
			</span>
		</div>
		<div class="rma-row-body">
			<div class="rma-fields">
				<div class="rma-col">
					<p class="rma-field">
						<label><?php esc_html_e( 'Title', 'relevant-media-accordion' ); ?></label>
						<input type="text" class="widefat" name="<?php echo esc_attr( $name( 'title' ) ); ?>" value="<?php echo esc_attr( $item['title'] ); ?>" data-rma-title-input>
					</p>
					<p class="rma-field">
						<label><?php esc_html_e( 'Text', 'relevant-media-accordion' ); ?></label>
						<textarea class="widefat" rows="5" name="<?php echo esc_attr( $name( 'text' ) ); ?>"><?php echo esc_textarea( $item['text'] ); ?></textarea>
						<span class="description"><?php esc_html_e( 'An empty line starts a new paragraph. Basic HTML (links, bold, lists) is allowed.', 'relevant-media-accordion' ); ?></span>
					</p>
					<div class="rma-field rma-field--pair">
						<p>
							<label><?php esc_html_e( 'Button text', 'relevant-media-accordion' ); ?></label>
							<input type="text" class="widefat" name="<?php echo esc_attr( $name( 'btn_text' ) ); ?>" value="<?php echo esc_attr( $item['btn_text'] ); ?>" placeholder="<?php esc_attr_e( 'Read more', 'relevant-media-accordion' ); ?>">
						</p>
						<p>
							<label><?php esc_html_e( 'Button link', 'relevant-media-accordion' ); ?></label>
							<input type="url" class="widefat" name="<?php echo esc_attr( $name( 'btn_url' ) ); ?>" value="<?php echo esc_attr( $item['btn_url'] ); ?>" placeholder="https://">
						</p>
					</div>
					<p class="rma-field rma-check">
						<label><input type="checkbox" name="<?php echo esc_attr( $name( 'btn_new_tab' ) ); ?>" value="1" <?php checked( '1', $item['btn_new_tab'] ); ?>> <?php esc_html_e( 'Open the link in a new tab', 'relevant-media-accordion' ); ?></label>
						<span class="description"><?php esc_html_e( 'No link: no button.', 'relevant-media-accordion' ); ?></span>
					</p>
					<div class="rma-field">
						<label><?php esc_html_e( 'Icon', 'relevant-media-accordion' ); ?></label>
						<select name="<?php echo esc_attr( $name( 'icon_type' ) ); ?>" data-rma-icon-type>
							<option value="none" <?php selected( 'none', $item['icon_type'] ); ?>><?php esc_html_e( 'No icon', 'relevant-media-accordion' ); ?></option>
							<option value="builtin" <?php selected( 'builtin', $item['icon_type'] ); ?>><?php esc_html_e( 'From the icon set', 'relevant-media-accordion' ); ?></option>
							<option value="image" <?php selected( 'image', $item['icon_type'] ); ?>><?php esc_html_e( 'My own SVG or image', 'relevant-media-accordion' ); ?></option>
							<?php if ( 'fontawesome' === $item['icon_type'] ) : ?>
								<option value="fontawesome" selected><?php esc_html_e( 'WPBakery icon library', 'relevant-media-accordion' ); ?></option>
							<?php endif; ?>
						</select>
						<input type="hidden" name="<?php echo esc_attr( $name( 'icon_fontawesome' ) ); ?>" value="<?php echo esc_attr( $item['icon_fontawesome'] ); ?>">
						<div class="rma-icon-grid" data-rma-icon-panel="builtin">
							<?php foreach ( rma_icons() as $key => $icon ) : ?>
								<label class="rma-icon-choice" title="<?php echo esc_attr( $icon[0] ); ?>">
									<input type="radio" name="<?php echo esc_attr( $name( 'icon' ) ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $item['icon'] ); ?>>
									<span><?php echo rma_icon_svg( $key ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed markup ?></span>
								</label>
							<?php endforeach; ?>
						</div>
						<div data-rma-icon-panel="image">
							<?php rma_media_field( $name( 'icon_image' ), $item['icon_image'], 'icon' ); ?>
						</div>
					</div>
				</div>
				<div class="rma-col rma-col--image">
					<label><?php esc_html_e( 'Image', 'relevant-media-accordion' ); ?></label>
					<?php rma_media_field( $name( 'image' ), $item['image'], 'image' ); ?>
				</div>
			</div>
		</div>
	</li>
	<?php
}

/** A media library picker: hidden ID, preview, choose and remove buttons. */
function rma_media_field( $name, $id, $kind ) {
	$id  = absint( $id );
	$src = $id ? wp_get_attachment_image_url( $id, 'image' === $kind ? 'medium_large' : 'thumbnail' ) : '';
	?>
	<div class="rma-media-field rma-media-field--<?php echo esc_attr( $kind ); ?><?php echo $src ? ' has-image' : ''; ?>" data-rma-media="<?php echo esc_attr( $kind ); ?>">
		<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo $id ? esc_attr( $id ) : ''; ?>" data-rma-media-id>
		<button type="button" class="rma-media-preview" data-rma-media-choose aria-label="<?php esc_attr_e( 'Choose image', 'relevant-media-accordion' ); ?>">
			<?php if ( $src ) : ?><img src="<?php echo esc_url( $src ); ?>" alt=""><?php endif; ?>
			<span class="rma-media-empty-label"><span class="dashicons dashicons-format-image" aria-hidden="true"></span><?php esc_html_e( 'Choose image', 'relevant-media-accordion' ); ?></span>
		</button>
		<span class="rma-media-actions">
			<button type="button" class="button button-small" data-rma-media-choose><?php esc_html_e( 'Change', 'relevant-media-accordion' ); ?></button>
			<button type="button" class="button-link button-link-delete" data-rma-media-remove><?php esc_html_e( 'Remove', 'relevant-media-accordion' ); ?></button>
		</span>
	</div>
	<?php
}

/* ---------------------------------------------------------------- Settings */

function rma_settings_box( $post ) {
	$saved = get_post_meta( $post->ID, '_rma_settings', true );
	$s     = rma_sanitize_settings( is_array( $saved ) ? $saved : array() );

	$select = function ( $key, $options ) use ( $s ) {
		echo '<select name="rma_settings[' . esc_attr( $key ) . ']" id="rma-s-' . esc_attr( $key ) . '">';
		foreach ( $options as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $value, $s[ $key ], false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	};
	$check = function ( $key, $label, $help = '' ) use ( $s ) {
		// The hidden field makes an unticked box arrive as "off" rather than missing.
		echo '<input type="hidden" name="rma_settings[' . esc_attr( $key ) . ']" value="">'
			. '<label><input type="checkbox" name="rma_settings[' . esc_attr( $key ) . ']" value="yes"' . checked( 'yes', $s[ $key ], false ) . '> ' . esc_html( $label ) . '</label>'
			. ( $help ? '<br><span class="description">' . esc_html( $help ) . '</span>' : '' );
	};
	$text = function ( $key, $placeholder, $help = '' ) use ( $s ) {
		echo '<input type="text" class="regular-text" name="rma_settings[' . esc_attr( $key ) . ']" id="rma-s-' . esc_attr( $key ) . '" value="' . esc_attr( $s[ $key ] ) . '" placeholder="' . esc_attr( $placeholder ) . '">'
			. ( $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '' );
	};
	$color = function ( $key ) use ( $s ) {
		echo '<input type="text" class="rma-color" name="rma_settings[' . esc_attr( $key ) . ']" id="rma-s-' . esc_attr( $key ) . '" value="' . esc_attr( $s[ $key ] ) . '">';
	};

	$rows = array(
		'behaviour' => array(
			__( 'Behaviour', 'relevant-media-accordion' ),
			array(
				array( __( 'Open at start', 'relevant-media-accordion' ), function () use ( $check ) { $check( 'open_first', __( 'Open the first item', 'relevant-media-accordion' ) ); } ),
				array( __( 'Several open', 'relevant-media-accordion' ), function () use ( $check ) { $check( 'multiple', __( 'Allow several open items', 'relevant-media-accordion' ), __( 'The image follows the item opened last.', 'relevant-media-accordion' ) ); } ),
				array( __( 'Closing', 'relevant-media-accordion' ), function () use ( $check ) { $check( 'collapsible', __( 'Allow closing the open item', 'relevant-media-accordion' ), __( 'Off: one item always stays open.', 'relevant-media-accordion' ) ); } ),
			),
		),
		'layout' => array(
			__( 'Layout', 'relevant-media-accordion' ),
			array(
				array( __( 'Image position', 'relevant-media-accordion' ), function () use ( $select ) { $select( 'image_position', array( 'right' => __( 'Right of the list', 'relevant-media-accordion' ), 'left' => __( 'Left of the list', 'relevant-media-accordion' ) ) ); }, 'image_position' ),
				array( __( 'List width', 'relevant-media-accordion' ), function () use ( $select ) { $select( 'list_width', array( '40' => '40%', '45' => '45%', '50' => '50%', '55' => '55%', '60' => '60%' ) ); }, 'list_width' ),
				array( __( 'Gap between columns', 'relevant-media-accordion' ), function () use ( $text ) { $text( 'gap', '56px', __( 'For example 40px or 3rem.', 'relevant-media-accordion' ) ); }, 'gap' ),
				array( __( 'Image ratio', 'relevant-media-accordion' ), function () use ( $select ) { $select( 'image_ratio', array( '4-3' => '4:3', '3-2' => '3:2', '16-9' => '16:9', '1-1' => '1:1', '3-4' => '3:4', 'fill' => __( 'As tall as the list', 'relevant-media-accordion' ) ) ); }, 'image_ratio' ),
				array( __( 'Image size', 'relevant-media-accordion' ), function () use ( $select ) { $select( 'image_size', array( 'large' => __( 'Large', 'relevant-media-accordion' ), 'medium_large' => __( 'Medium large', 'relevant-media-accordion' ), 'full' => __( 'Full size', 'relevant-media-accordion' ) ) ); }, 'image_size' ),
				array( __( 'Image corners', 'relevant-media-accordion' ), function () use ( $text ) { $text( 'image_radius', __( 'theme radius', 'relevant-media-accordion' ), __( 'For example 0 or 12px.', 'relevant-media-accordion' ) ); }, 'image_radius' ),
				array( __( 'Sticky image', 'relevant-media-accordion' ), function () use ( $check ) { $check( 'sticky', __( 'Keep the image in view while a long list scrolls', 'relevant-media-accordion' ) ); } ),
				array( __( 'On phones', 'relevant-media-accordion' ), function () use ( $select ) { $select( 'mobile_image', array( 'inside' => __( 'Show the image inside the open item', 'relevant-media-accordion' ), 'hide' => __( 'Hide the images', 'relevant-media-accordion' ) ) ); }, 'mobile_image' ),
			),
		),
		'look' => array(
			__( 'Look', 'relevant-media-accordion' ),
			array(
				array( __( 'Title tag', 'relevant-media-accordion' ), function () use ( $select ) { $select( 'title_tag', array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'div' => 'DIV' ) ); }, 'title_tag' ),
				array( __( 'Button', 'relevant-media-accordion' ), function () use ( $select ) { $select( 'button_style', array( 'theme' => __( 'Theme button', 'relevant-media-accordion' ), 'link' => __( 'Text link with arrow', 'relevant-media-accordion' ) ) ); }, 'button_style' ),
				array( __( 'Title color', 'relevant-media-accordion' ), function () use ( $color ) { $color( 'title_color' ); }, 'title_color' ),
				array( __( 'Text color', 'relevant-media-accordion' ), function () use ( $color ) { $color( 'text_color' ); }, 'text_color' ),
				array( __( 'Accent color', 'relevant-media-accordion' ), function () use ( $color ) { $color( 'accent_color' ); echo '<p class="description">' . esc_html__( 'Icons, the line above the open item, plus and minus. Empty: the theme\'s primary color.', 'relevant-media-accordion' ) . '</p>'; }, 'accent_color' ),
				array( __( 'Divider color', 'relevant-media-accordion' ), function () use ( $color ) { $color( 'border_color' ); }, 'border_color' ),
				array( __( 'Extra CSS class', 'relevant-media-accordion' ), function () use ( $text ) { $text( 'el_class', '' ); }, 'el_class' ),
			),
		),
	);

	echo '<div class="rma-settings">';
	foreach ( $rows as $group ) {
		echo '<h3 class="rma-settings-title">' . esc_html( $group[0] ) . '</h3><table class="form-table" role="presentation"><tbody>';
		foreach ( $group[1] as $row ) {
			$for = isset( $row[2] ) ? ' for="rma-s-' . esc_attr( $row[2] ) . '"' : '';
			echo '<tr><th scope="row"><label' . $for . '>' . esc_html( $row[0] ) . '</label></th><td>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $for is escaped
			call_user_func( $row[1] );
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '<p class="description">' . esc_html__( 'Empty colors and sizes follow the theme, so the accordion matches the site it is on.', 'relevant-media-accordion' ) . '</p>';
	echo '</div>';
}

/* ---------------------------------------------------------------- Embed */

function rma_embed_box( $post ) {
	if ( 'publish' !== $post->post_status ) {
		echo '<p>' . esc_html__( 'Publish the accordion, then insert it on a page.', 'relevant-media-accordion' ) . '</p>';
		return;
	}
	$code = '[rel_media_accordion id="' . $post->ID . '"]';
	echo '<p>' . esc_html__( 'Shortcode, for any editor or widget:', 'relevant-media-accordion' ) . '</p>'
		. '<p class="rma-copy"><input type="text" class="widefat code" readonly value="' . esc_attr( $code ) . '" aria-label="' . esc_attr__( 'Shortcode', 'relevant-media-accordion' ) . '">'
		. '<button type="button" class="button" data-rma-copy>' . esc_html__( 'Copy', 'relevant-media-accordion' ) . '</button></p>'
		. '<p class="description">' . esc_html__( 'Block editor: the block "Media Accordion". WPBakery: the element "Media Accordion (saved)".', 'relevant-media-accordion' ) . '</p>';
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
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_style( 'rma-admin', plugins_url( 'assets/admin.css', RMA_FILE ), array(), rma_asset_version( 'assets/admin.css' ) );
	wp_enqueue_script( 'rma-admin', plugins_url( 'assets/admin.js', RMA_FILE ), array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker' ), rma_asset_version( 'assets/admin.js' ), true );
	wp_localize_script( 'rma-admin', 'rmaAdmin', array(
		'newItem'     => __( 'New item', 'relevant-media-accordion' ),
		'chooseImage' => __( 'Choose image', 'relevant-media-accordion' ),
		'useImage'    => __( 'Use this image', 'relevant-media-accordion' ),
		'confirmDel'  => __( 'Remove this item?', 'relevant-media-accordion' ),
		'copied'      => __( 'Copied', 'relevant-media-accordion' ),
	) );
} );
