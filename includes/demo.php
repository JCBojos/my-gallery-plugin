<?php
/**
 * Demo content: dummy images and videos copied into the media library.
 *
 * @package My_Gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Demo definition: slug => [title, description, category slug, type, poster].
 *
 * @return array
 */
function mygal_demo_items() {
	return array(
		array( 'clinic-reception', 'Welcoming reception', 'A bright, calm front desk where every visit begins.', 'clinic', 'image' ),
		array( 'smile-before-after', 'Smile makeover', 'A complete cosmetic smile transformation.', 'smiles', 'image' ),
		array( 'demo-video-1', 'Take a tour (video)', 'A short walk through our modern clinic.', 'clinic', 'video', 'demo-video-1-poster' ),
		array( 'team-dentist', 'Meet the dentist', 'Friendly, experienced and gentle.', 'team', 'image' ),
		array( 'treatment-implants', 'Dental implants', 'Natural-looking, long-lasting tooth replacement.', 'treatments', 'image' ),
		array( 'clinic-treatment-room', 'Treatment room', 'Comfortable chairs and the latest technology.', 'clinic', 'image' ),
		array( 'smile-whitening', 'Teeth whitening', 'Several shades brighter in a single visit.', 'smiles', 'image' ),
		array( 'treatment-checkup', 'Routine check-up', 'Prevention is the best treatment.', 'treatments', 'image' ),
		array( 'demo-video-2', 'Whitening explained (video)', 'How professional whitening works, in seconds.', 'treatments', 'video', 'demo-video-2-poster' ),
		array( 'team-hygienists', 'Hygiene team', 'Gentle cleanings from people who care.', 'team', 'image' ),
		array( 'smile-braces', 'Clear aligners', 'Straighter teeth, practically invisible.', 'smiles', 'image' ),
		array( 'clinic-waiting-area', 'Waiting area', 'Relax with a drink before your appointment.', 'clinic', 'image' ),
		array( 'smile-kids', 'Happy kids', 'Kid-friendly dentistry with plenty of smiles.', 'smiles', 'image' ),
		array( 'clinic-sterilization', 'Sterilization', 'Hospital-grade hygiene for every instrument.', 'clinic', 'image' ),
	);
}

/**
 * Copy a demo file into uploads and create the attachment.
 *
 * @param string $file Filename inside assets/demo.
 * @return int Attachment id or 0.
 */
function mygal_demo_attachment( $file ) {
	$src = MYGAL_DIR . 'assets/demo/' . $file;
	if ( ! file_exists( $src ) ) {
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$bits = wp_upload_bits( 'mygal-' . $file, null, file_get_contents( $src ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! empty( $bits['error'] ) ) {
		return 0;
	}

	$type = wp_check_filetype( $bits['file'] );
	$id   = wp_insert_attachment(
		array(
			'post_mime_type' => $type['type'] ? $type['type'] : 'application/octet-stream',
			'post_title'     => sanitize_text_field( preg_replace( '/\.[^.]+$/', '', $file ) ),
			'post_status'    => 'inherit',
		),
		$bits['file']
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}

	update_post_meta( $id, '_mygal_demo', 1 );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $bits['file'] ) );
	if ( 0 === strpos( (string) $type['type'], 'image/' ) ) {
		update_post_meta( $id, '_wp_attachment_image_alt', ucfirst( str_replace( '-', ' ', preg_replace( '/\.[^.]+$/', '', $file ) ) ) );
	}
	return (int) $id;
}

/**
 * Import demo categories, media, items and a demo page.
 *
 * @param bool $force Import even if demo content exists.
 */
function mygal_import_demo( $force = false ) {
	if ( ! $force && get_option( 'mygal_demo_done' ) ) {
		return;
	}
	if ( ! post_type_exists( MYGAL_CPT ) ) {
		mygal_register_types();
	}
	if ( mygal_has_demo() ) {
		mygal_remove_demo(); // Avoid duplicates on re-import.
	}

	$cats = array(
		'clinic'     => __( 'Clinic', 'my-gallery' ),
		'smiles'     => __( 'Smiles', 'my-gallery' ),
		'team'       => __( 'Team', 'my-gallery' ),
		'treatments' => __( 'Treatments', 'my-gallery' ),
	);
	$term_ids = array();
	foreach ( $cats as $slug => $name ) {
		$existing = term_exists( $slug, MYGAL_TAX );
		if ( ! $existing ) {
			$existing = wp_insert_term( $name, MYGAL_TAX, array( 'slug' => $slug ) );
		}
		if ( ! is_wp_error( $existing ) ) {
			$term_ids[ $slug ] = (int) ( is_array( $existing ) ? $existing['term_id'] : $existing );
			update_term_meta( $term_ids[ $slug ], '_mygal_demo', 1 );
		}
	}

	$order = 0;
	foreach ( mygal_demo_items() as $row ) {
		$is_video = 'video' === $row[4];
		$att      = mygal_demo_attachment( $row[0] . ( $is_video ? '.mp4' : '.jpg' ) );
		if ( ! $att ) {
			continue;
		}
		$poster = ( $is_video && ! empty( $row[5] ) ) ? mygal_demo_attachment( $row[5] . '.jpg' ) : 0;

		$post = wp_insert_post(
			array(
				'post_type'    => MYGAL_CPT,
				'post_status'  => 'publish',
				'post_title'   => $row[1],
				'post_excerpt' => $row[2],
				'menu_order'   => ++$order,
			)
		);
		if ( is_wp_error( $post ) || ! $post ) {
			continue;
		}
		update_post_meta( $post, '_mygal_demo', 1 );
		update_post_meta( $post, '_mygal_type', $is_video ? 'video' : 'image' );
		if ( $is_video ) {
			update_post_meta( $post, '_mygal_video_src', 'library' );
			update_post_meta( $post, '_mygal_video_id', $att );
			update_post_meta( $post, '_mygal_poster_id', $poster );
		} else {
			update_post_meta( $post, '_mygal_image_id', $att );
		}
		mygal_sync_thumbnail( $post );
		if ( isset( $term_ids[ $row[3] ] ) ) {
			wp_set_object_terms( $post, array( $term_ids[ $row[3] ] ), MYGAL_TAX );
		}
	}

	// Demo page showing both layouts regardless of the saved default.
	$page = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => __( 'My Gallery Demo', 'my-gallery' ),
			'post_content' => "<h2>Grid</h2>\n[my_gallery layout=\"grid\"]\n\n<h2>Slider</h2>\n[my_gallery layout=\"slider\" filter=\"no\" autoplay=\"yes\" effect=\"slide-up\"]",
		)
	);
	if ( $page && ! is_wp_error( $page ) ) {
		update_post_meta( $page, '_mygal_demo', 1 );
	}

	update_option( 'mygal_demo_done', 1 );
}

/**
 * Is there any demo content?
 *
 * @return bool
 */
function mygal_has_demo() {
	$q = get_posts(
		array(
			'post_type'      => array( MYGAL_CPT, 'attachment', 'page' ),
			'post_status'    => 'any',
			'meta_key'       => '_mygal_demo', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => 1,             // phpcs:ignore WordPress.DB.SlowDBQuery
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	return ! empty( $q );
}

/**
 * Remove everything created by mygal_import_demo().
 */
function mygal_remove_demo() {
	$ids = get_posts(
		array(
			'post_type'      => array( MYGAL_CPT, 'attachment', 'page' ),
			'post_status'    => 'any',
			'meta_key'       => '_mygal_demo', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => 1,             // phpcs:ignore WordPress.DB.SlowDBQuery
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	foreach ( $ids as $id ) {
		wp_delete_post( $id, true );
	}

	$terms = get_terms(
		array(
			'taxonomy'   => MYGAL_TAX,
			'hide_empty' => false,
			'meta_key'   => '_mygal_demo', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value' => 1,             // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'     => 'ids',
		)
	);
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $tid ) {
			wp_delete_term( $tid, MYGAL_TAX );
		}
	}
}

/**
 * URL of the demo page, or empty.
 *
 * @return string
 */
function mygal_demo_page_url() {
	$p = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'meta_key'       => '_mygal_demo', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => 1,             // phpcs:ignore WordPress.DB.SlowDBQuery
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	return $p ? get_permalink( $p[0] ) : '';
}
