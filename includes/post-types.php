<?php
/**
 * Gallery item post type, category taxonomy, meta box and list columns.
 *
 * Item meta:
 *  _mygal_type       image | video
 *  _mygal_image_id   attachment id (image items)
 *  _mygal_video_src  library | url
 *  _mygal_video_id   attachment id (library video)
 *  _mygal_video_url  mp4/webm/YouTube/Vimeo URL
 *  _mygal_poster_id  attachment id used as the video thumbnail
 *
 * @package My_Gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register CPT + taxonomy.
 */
function mygal_register_types() {
	register_post_type(
		MYGAL_CPT,
		array(
			'labels'              => array(
				'name'               => __( 'My Gallery', 'my-gallery' ),
				'singular_name'      => __( 'Gallery item', 'my-gallery' ),
				'add_new'            => __( 'Add item', 'my-gallery' ),
				'add_new_item'       => __( 'Add gallery item', 'my-gallery' ),
				'edit_item'          => __( 'Edit gallery item', 'my-gallery' ),
				'all_items'          => __( 'All items', 'my-gallery' ),
				'search_items'       => __( 'Search items', 'my-gallery' ),
				'not_found'          => __( 'No gallery items found.', 'my-gallery' ),
				'not_found_in_trash' => __( 'No gallery items in the trash.', 'my-gallery' ),
				'menu_name'          => __( 'My Gallery', 'my-gallery' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => false,
			'menu_position'       => 25,
			'menu_icon'           => 'dashicons-format-gallery',
			'supports'            => array( 'title', 'excerpt', 'page-attributes' ),
			'has_archive'         => false,
			'rewrite'             => false,
			'capability_type'     => 'post',
		)
	);

	register_taxonomy(
		MYGAL_TAX,
		MYGAL_CPT,
		array(
			'labels'            => array(
				'name'          => __( 'Gallery categories', 'my-gallery' ),
				'singular_name' => __( 'Gallery category', 'my-gallery' ),
				'menu_name'     => __( 'Categories', 'my-gallery' ),
				'add_new_item'  => __( 'Add gallery category', 'my-gallery' ),
			),
			'public'            => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'hierarchical'      => true,
			'show_in_rest'      => false,
			'rewrite'           => false,
		)
	);
}
add_action( 'init', 'mygal_register_types' );

/**
 * Meta box.
 */
function mygal_add_metabox() {
	add_meta_box( 'mygal_media', __( 'Media', 'my-gallery' ), 'mygal_render_metabox', MYGAL_CPT, 'normal', 'high' );
}
add_action( 'add_meta_boxes_' . MYGAL_CPT, 'mygal_add_metabox' );

/**
 * Render one "pick from media library" control.
 *
 * @param string $name  Input name / meta key suffix.
 * @param int    $id    Current attachment id.
 * @param string $type  image|video (library filter).
 * @param string $label Button label.
 */
function mygal_picker( $name, $id, $type, $label ) {
	$preview = '';
	if ( $id ) {
		if ( 'image' === $type ) {
			$preview = wp_get_attachment_image( $id, 'thumbnail', false, array( 'class' => 'mygal-pick__img' ) );
		} else {
			$preview = '<span class="mygal-pick__file">' . esc_html( wp_basename( (string) get_attached_file( $id ) ) ) . '</span>';
		}
	}
	?>
	<div class="mygal-pick" data-type="<?php echo esc_attr( $type ); ?>">
		<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $id ); ?>" class="mygal-pick__input" />
		<div class="mygal-pick__preview"><?php echo $preview; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<button type="button" class="button mygal-pick__btn"><?php echo esc_html( $label ); ?></button>
		<button type="button" class="button-link mygal-pick__clear" <?php echo $id ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'my-gallery' ); ?></button>
	</div>
	<?php
}

/**
 * Meta box markup.
 *
 * @param WP_Post $post Item.
 */
function mygal_render_metabox( $post ) {
	wp_nonce_field( 'mygal_save_item', 'mygal_item_nonce' );

	$type  = get_post_meta( $post->ID, '_mygal_type', true );
	$type  = 'video' === $type ? 'video' : 'image';
	$vsrc  = get_post_meta( $post->ID, '_mygal_video_src', true );
	$vsrc  = 'url' === $vsrc ? 'url' : 'library';
	$image = (int) get_post_meta( $post->ID, '_mygal_image_id', true );
	$video = (int) get_post_meta( $post->ID, '_mygal_video_id', true );
	$vurl  = (string) get_post_meta( $post->ID, '_mygal_video_url', true );
	$post_ = (int) get_post_meta( $post->ID, '_mygal_poster_id', true );
	?>
	<div class="mygal-box">
		<p class="mygal-box__row">
			<label><input type="radio" name="mygal_type" value="image" <?php checked( $type, 'image' ); ?> /> <?php esc_html_e( 'Image', 'my-gallery' ); ?></label>
			&nbsp;&nbsp;
			<label><input type="radio" name="mygal_type" value="video" <?php checked( $type, 'video' ); ?> /> <?php esc_html_e( 'Video', 'my-gallery' ); ?></label>
		</p>

		<div class="mygal-box__panel" data-panel="image" <?php echo 'image' === $type ? '' : 'hidden'; ?>>
			<h4><?php esc_html_e( 'Image', 'my-gallery' ); ?></h4>
			<?php mygal_picker( 'mygal_image_id', $image, 'image', __( 'Choose / upload image', 'my-gallery' ) ); ?>
		</div>

		<div class="mygal-box__panel" data-panel="video" <?php echo 'video' === $type ? '' : 'hidden'; ?>>
			<h4><?php esc_html_e( 'Video', 'my-gallery' ); ?></h4>
			<p>
				<label><input type="radio" name="mygal_video_src" value="library" <?php checked( $vsrc, 'library' ); ?> /> <?php esc_html_e( 'Upload / media library (MP4, WebM)', 'my-gallery' ); ?></label>
				&nbsp;&nbsp;
				<label><input type="radio" name="mygal_video_src" value="url" <?php checked( $vsrc, 'url' ); ?> /> <?php esc_html_e( 'URL (YouTube, Vimeo or direct file)', 'my-gallery' ); ?></label>
			</p>
			<div data-vsrc="library" <?php echo 'library' === $vsrc ? '' : 'hidden'; ?>>
				<?php mygal_picker( 'mygal_video_id', $video, 'video', __( 'Choose / upload video', 'my-gallery' ) ); ?>
			</div>
			<div data-vsrc="url" <?php echo 'url' === $vsrc ? '' : 'hidden'; ?>>
				<input type="url" class="large-text" name="mygal_video_url" value="<?php echo esc_attr( $vurl ); ?>" placeholder="https://www.youtube.com/watch?v=…" />
			</div>
			<h4><?php esc_html_e( 'Thumbnail (poster image)', 'my-gallery' ); ?></h4>
			<?php mygal_picker( 'mygal_poster_id', $post_, 'image', __( 'Choose / upload thumbnail', 'my-gallery' ) ); ?>
			<p class="description"><?php esc_html_e( 'Shown in the gallery and as the video poster. YouTube links get a thumbnail automatically if you leave this empty.', 'my-gallery' ); ?></p>
		</div>

		<p class="description">
			<?php esc_html_e( 'Title = caption, Excerpt = description shown in the lightbox. Assign categories on the right. Use the "Order" box to sort items.', 'my-gallery' ); ?>
		</p>
	</div>
	<?php
}

/**
 * Save meta.
 *
 * @param int $post_id Post id.
 */
function mygal_save_item( $post_id ) {
	if ( ! isset( $_POST['mygal_item_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mygal_item_nonce'] ) ), 'mygal_save_item' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$type = ( isset( $_POST['mygal_type'] ) && 'video' === $_POST['mygal_type'] ) ? 'video' : 'image';
	$vsrc = ( isset( $_POST['mygal_video_src'] ) && 'url' === $_POST['mygal_video_src'] ) ? 'url' : 'library';

	update_post_meta( $post_id, '_mygal_type', $type );
	update_post_meta( $post_id, '_mygal_video_src', $vsrc );
	update_post_meta( $post_id, '_mygal_image_id', isset( $_POST['mygal_image_id'] ) ? absint( $_POST['mygal_image_id'] ) : 0 );
	update_post_meta( $post_id, '_mygal_video_id', isset( $_POST['mygal_video_id'] ) ? absint( $_POST['mygal_video_id'] ) : 0 );
	update_post_meta( $post_id, '_mygal_poster_id', isset( $_POST['mygal_poster_id'] ) ? absint( $_POST['mygal_poster_id'] ) : 0 );
	update_post_meta( $post_id, '_mygal_video_url', isset( $_POST['mygal_video_url'] ) ? esc_url_raw( wp_unslash( $_POST['mygal_video_url'] ) ) : '' );

	mygal_sync_thumbnail( $post_id );
}
add_action( 'save_post_' . MYGAL_CPT, 'mygal_save_item' );

/**
 * Keep the featured image in sync (used for the admin list thumbnail).
 *
 * @param int $post_id Item id.
 */
function mygal_sync_thumbnail( $post_id ) {
	$type  = get_post_meta( $post_id, '_mygal_type', true );
	$thumb = 'video' === $type ? (int) get_post_meta( $post_id, '_mygal_poster_id', true ) : (int) get_post_meta( $post_id, '_mygal_image_id', true );
	if ( $thumb ) {
		update_post_meta( $post_id, '_thumbnail_id', $thumb );
	} else {
		delete_post_meta( $post_id, '_thumbnail_id' );
	}
}

/**
 * Admin list columns.
 *
 * @param array $cols Columns.
 * @return array
 */
function mygal_columns( $cols ) {
	$new = array();
	foreach ( $cols as $key => $label ) {
		if ( 'title' === $key ) {
			$new['mygal_thumb'] = __( 'Preview', 'my-gallery' );
		}
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['mygal_type'] = __( 'Type', 'my-gallery' );
		}
	}
	unset( $new['date'] );
	$new['menu_order'] = __( 'Order', 'my-gallery' );
	return $new;
}
add_filter( 'manage_' . MYGAL_CPT . '_posts_columns', 'mygal_columns' );

/**
 * Column output.
 *
 * @param string $col     Column key.
 * @param int    $post_id Item id.
 */
function mygal_column_content( $col, $post_id ) {
	if ( 'mygal_thumb' === $col ) {
		$type  = get_post_meta( $post_id, '_mygal_type', true );
		$thumb = 'video' === $type ? (int) get_post_meta( $post_id, '_mygal_poster_id', true ) : (int) get_post_meta( $post_id, '_mygal_image_id', true );
		echo $thumb ? wp_get_attachment_image( $thumb, array( 80, 60 ), false, array( 'style' => 'width:80px;height:60px;object-fit:cover;border-radius:6px' ) ) : '&mdash;'; // phpcs:ignore WordPress.Security.EscapeOutput
	} elseif ( 'mygal_type' === $col ) {
		echo 'video' === get_post_meta( $post_id, '_mygal_type', true ) ? esc_html__( 'Video', 'my-gallery' ) : esc_html__( 'Image', 'my-gallery' );
	} elseif ( 'menu_order' === $col ) {
		echo (int) get_post_field( 'menu_order', $post_id );
	}
}
add_action( 'manage_' . MYGAL_CPT . '_posts_custom_column', 'mygal_column_content', 10, 2 );

/**
 * Admin assets for the item editor and bulk page.
 *
 * @param string $hook Admin page hook.
 */
function mygal_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || MYGAL_CPT !== $screen->post_type ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'mygal-admin', MYGAL_URL . 'assets/css/admin.css', array(), MYGAL_VERSION );
	wp_enqueue_script( 'mygal-admin', MYGAL_URL . 'assets/js/admin.js', array( 'jquery' ), MYGAL_VERSION, true );

	if ( false !== strpos( $hook, 'mygal-settings' ) ) {
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
	}

	wp_localize_script(
		'mygal-admin',
		'mygalAdmin',
		array(
			'ajax'   => admin_url( 'admin-ajax.php' ),
			'nonce'  => wp_create_nonce( 'mygal_bulk' ),
			'i18n'   => array(
				'chooseImage' => __( 'Select image', 'my-gallery' ),
				'chooseVideo' => __( 'Select video', 'my-gallery' ),
				'use'         => __( 'Use this', 'my-gallery' ),
				'bulkTitle'   => __( 'Select images and videos', 'my-gallery' ),
				'bulkUse'     => __( 'Add to gallery', 'my-gallery' ),
				'working'     => __( 'Adding…', 'my-gallery' ),
				'added'       => __( 'items added.', 'my-gallery' ),
				'error'       => __( 'Something went wrong. Please try again.', 'my-gallery' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'mygal_admin_assets' );
