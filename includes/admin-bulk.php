<?php
/**
 * Bulk add: pick many images/videos from the media library in one go.
 *
 * @package My_Gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Submenu.
 */
function mygal_bulk_menu() {
	add_submenu_page(
		'edit.php?post_type=' . MYGAL_CPT,
		__( 'Bulk add media', 'my-gallery' ),
		__( 'Bulk add', 'my-gallery' ),
		'upload_files',
		'mygal-bulk',
		'mygal_bulk_page'
	);
}
add_action( 'admin_menu', 'mygal_bulk_menu' );

/**
 * Page markup.
 */
function mygal_bulk_page() {
	$cats = get_terms( array( 'taxonomy' => MYGAL_TAX, 'hide_empty' => false ) );
	?>
	<div class="wrap mygal-bulk">
		<h1><?php esc_html_e( 'Bulk add images & videos', 'my-gallery' ); ?></h1>
		<p><?php esc_html_e( 'Pick or upload as many files as you like. Each one becomes a gallery item (title taken from the file). Images and videos are detected automatically.', 'my-gallery' ); ?></p>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Categories', 'my-gallery' ); ?></th>
				<td>
					<?php if ( is_wp_error( $cats ) || empty( $cats ) ) : ?>
						<p class="description"><?php esc_html_e( 'No categories yet — add some under My Gallery > Categories.', 'my-gallery' ); ?></p>
					<?php else : ?>
						<?php foreach ( $cats as $c ) : ?>
							<label class="mygal-bulk__cat"><input type="checkbox" class="mygal-bulk__catbox" value="<?php echo esc_attr( $c->term_id ); ?>" /> <?php echo esc_html( $c->name ); ?></label>
						<?php endforeach; ?>
					<?php endif; ?>
				</td>
			</tr>
		</table>

		<p><button type="button" class="button button-primary button-hero" id="mygal-bulk-btn"><?php esc_html_e( 'Select images & videos', 'my-gallery' ); ?></button></p>
		<p id="mygal-bulk-status" class="mygal-bulk__status" aria-live="polite"></p>
	</div>
	<?php
}

/**
 * AJAX: create items from attachment ids.
 */
function mygal_ajax_bulk_add() {
	check_ajax_referer( 'mygal_bulk', 'nonce' );

	if ( ! current_user_can( 'upload_files' ) || ! current_user_can( 'publish_posts' ) ) {
		wp_send_json_error( 'forbidden', 403 );
	}

	$ids  = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array();
	$cats = isset( $_POST['cats'] ) ? array_filter( array_map( 'absint', (array) wp_unslash( $_POST['cats'] ) ) ) : array();
	$made = 0;

	foreach ( $ids as $att_id ) {
		if ( ! $att_id || 'attachment' !== get_post_type( $att_id ) || ! current_user_can( 'edit_post', $att_id ) ) {
			continue;
		}
		$mime = (string) get_post_mime_type( $att_id );
		$is_v = 0 === strpos( $mime, 'video/' );
		$is_i = 0 === strpos( $mime, 'image/' );
		if ( ! $is_v && ! $is_i ) {
			continue;
		}

		$title = get_the_title( $att_id );
		$post  = wp_insert_post(
			array(
				'post_type'   => MYGAL_CPT,
				'post_status' => 'publish',
				'post_title'  => $title ? $title : __( 'Untitled', 'my-gallery' ),
			),
			true
		);
		if ( is_wp_error( $post ) ) {
			continue;
		}

		update_post_meta( $post, '_mygal_type', $is_v ? 'video' : 'image' );
		if ( $is_v ) {
			update_post_meta( $post, '_mygal_video_src', 'library' );
			update_post_meta( $post, '_mygal_video_id', $att_id );
			// Use the video's own thumbnail (if WordPress made one) as poster.
			$thumb = (int) get_post_thumbnail_id( $att_id );
			if ( $thumb ) {
				update_post_meta( $post, '_mygal_poster_id', $thumb );
			}
		} else {
			update_post_meta( $post, '_mygal_image_id', $att_id );
		}
		mygal_sync_thumbnail( $post );

		if ( $cats ) {
			wp_set_object_terms( $post, $cats, MYGAL_TAX );
		}
		++$made;
	}

	wp_send_json_success( array( 'count' => $made ) );
}
add_action( 'wp_ajax_mygal_bulk_add', 'mygal_ajax_bulk_add' );
