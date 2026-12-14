<?php
/**
 * Front end: shortcode, markup, per-gallery CSS and asset loading.
 *
 * @package My_Gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register assets.
 */
function mygal_register_assets() {
	wp_register_style( 'mygal', MYGAL_URL . 'assets/css/frontend.css', array(), MYGAL_VERSION );
	wp_register_script( 'mygal', MYGAL_URL . 'assets/js/frontend.js', array(), MYGAL_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'mygal_register_assets', 5 );

/**
 * Enqueue on pages that use the shortcode (or everywhere, if chosen).
 */
function mygal_maybe_enqueue() {
	$s    = mygal_settings();
	$post = get_post();
	if ( ! empty( $s['assets_everywhere'] ) || ( $post && ( has_shortcode( $post->post_content, 'my_gallery' ) ) ) ) {
		wp_enqueue_style( 'mygal' );
		wp_enqueue_script( 'mygal' );
	}
}
add_action( 'wp_enqueue_scripts', 'mygal_maybe_enqueue', 20 );

/**
 * Hex to "r,g,b".
 *
 * @param string $hex Colour.
 * @return string
 */
function mygal_rgb( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
		return '0,0,0';
	}
	return hexdec( substr( $hex, 0, 2 ) ) . ',' . hexdec( substr( $hex, 2, 2 ) ) . ',' . hexdec( substr( $hex, 4, 2 ) );
}

/**
 * Parse a video URL.
 *
 * @param string $url URL.
 * @return array [kind(file|embed), src, thumb]
 */
function mygal_parse_video( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return array( 'file', '', '' );
	}
	if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m ) ) {
		return array( 'embed', 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0&modestbranding=1&playsinline=1', 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg' );
	}
	if ( preg_match( '~vimeo\.com/(?:video/)?(\d+)~', $url, $m ) ) {
		return array( 'embed', 'https://player.vimeo.com/video/' . $m[1] . '?playsinline=1', '' );
	}
	return array( 'file', $url, '' );
}

/**
 * Gather everything needed to print one item.
 *
 * @param WP_Post $post Item.
 * @param array   $s    Settings.
 * @return array|null
 */
function mygal_item_data( $post, $s ) {
	$type  = 'video' === get_post_meta( $post->ID, '_mygal_type', true ) ? 'video' : 'image';
	$title = get_the_title( $post );
	$desc  = has_excerpt( $post ) ? wp_strip_all_tags( get_the_excerpt( $post ) ) : '';
	$attr  = array(
		'class'    => 'mygal__img',
		'decoding' => 'async',
		'draggable' => 'false',
		'loading'  => $s['lazy_load'] ? 'lazy' : 'eager',
		'sizes'    => '(max-width: 600px) 100vw, (max-width: 1000px) 50vw, 600px',
	);

	$d = array(
		'type'  => $type,
		'title' => $title,
		'desc'  => $desc,
		'thumb' => '',
		'src'   => '',
		'kind'  => 'image',
		'poster' => '',
	);

	if ( 'image' === $type ) {
		$id = (int) get_post_meta( $post->ID, '_mygal_image_id', true );
		if ( ! $id ) {
			return null;
		}
		$alt           = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		$attr['alt']   = '' !== $alt ? $alt : $title;
		$d['thumb']    = wp_get_attachment_image( $id, $s['image_size'], false, $attr );
		$d['src']      = (string) wp_get_attachment_image_url( $id, $s['lightbox_size'] );
		if ( '' === $d['thumb'] || '' === $d['src'] ) {
			return null;
		}
		return $d;
	}

	// Video.
	$source = get_post_meta( $post->ID, '_mygal_video_src', true );
	$thumb_url = '';
	if ( 'url' === $source ) {
		list( $kind, $src, $thumb_url ) = mygal_parse_video( (string) get_post_meta( $post->ID, '_mygal_video_url', true ) );
	} else {
		$kind = 'file';
		$src  = (string) wp_get_attachment_url( (int) get_post_meta( $post->ID, '_mygal_video_id', true ) );
	}
	if ( '' === $src ) {
		return null;
	}
	$d['kind'] = $kind;
	$d['src']  = $src;

	$poster_id    = (int) get_post_meta( $post->ID, '_mygal_poster_id', true );
	$attr['alt']  = $title;
	if ( $poster_id ) {
		$d['thumb']  = wp_get_attachment_image( $poster_id, $s['image_size'], false, $attr );
		$d['poster'] = (string) wp_get_attachment_image_url( $poster_id, 'large' );
	} elseif ( $thumb_url ) {
		$d['thumb']  = '<img class="mygal__img" src="' . esc_url( $thumb_url ) . '" alt="' . esc_attr( $title ) . '" loading="' . ( $s['lazy_load'] ? 'lazy' : 'eager' ) . '" decoding="async" draggable="false" />';
		$d['poster'] = $thumb_url;
	} else {
		$d['thumb'] = '<span class="mygal__img mygal__img--empty" aria-hidden="true"></span>';
	}
	return $d;
}

/**
 * SVG icons.
 *
 * @param string $name Icon.
 * @return string
 */
function mygal_icon( $name ) {
	$icons = array(
		'zoom' => '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zm9 16-4.2-4.2M11 8v6M8 11h6"/></svg>',
		'plus' => '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>',
		'play' => '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg>',
		'prev' => '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" d="m15 5-7 7 7 7"/></svg>',
		'next' => '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>',
	);
	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}

/**
 * [my_gallery] shortcode.
 *
 * @param array $atts Attributes.
 * @return string
 */
function mygal_shortcode( $atts ) {
	static $n = 0;

	$s      = mygal_settings();
	$fields = mygal_fields();
	$raw    = array_change_key_case( (array) $atts, CASE_LOWER );

	// Friendly aliases.
	$alias = array(
		'columns' => 'cols_desktop',
		'slides'  => 'slides_desktop',
		'effect'  => 'hover_effect',
		'filter'  => 'show_filter',
		'caption' => 'caption_mode',
		'ratio'   => 'aspect_ratio',
		'size'    => 'image_size',
	);
	foreach ( $alias as $from => $to ) {
		if ( isset( $raw[ $from ] ) && ! isset( $raw[ $to ] ) ) {
			$raw[ $to ] = $raw[ $from ];
		}
	}
	if ( isset( $raw['columns'] ) && ! isset( $raw['slides_desktop'] ) ) {
		$raw['slides_desktop'] = $raw['columns'];
	}
	// "ratio=4:3" -> "4/3".
	if ( isset( $raw['aspect_ratio'] ) ) {
		$raw['aspect_ratio'] = str_replace( ':', '/', (string) $raw['aspect_ratio'] );
	}

	foreach ( $fields as $key => $f ) {
		if ( isset( $raw[ $key ] ) && 'textarea' !== $f['type'] ) {
			$s[ $key ] = mygal_sanitize_value( $f, $raw[ $key ] );
		}
	}

	// Query.
	$args = array(
		'post_type'      => MYGAL_CPT,
		'post_status'    => 'publish',
		'posts_per_page' => $s['limit'] > 0 ? (int) $s['limit'] : -1,
		'no_found_rows'  => true,
		'order'          => $s['order'],
	);
	if ( 'menu_order' === $s['order_by'] ) {
		$args['orderby'] = array( 'menu_order' => $s['order'], 'date' => 'DESC' );
	} else {
		$args['orderby'] = $s['order_by'];
	}
	if ( ! empty( $raw['category'] ) ) {
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => MYGAL_TAX,
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', array_map( 'trim', explode( ',', (string) $raw['category'] ) ) ),
			),
		);
	}
	if ( ! empty( $raw['ids'] ) ) {
		$args['post__in'] = array_filter( array_map( 'absint', explode( ',', (string) $raw['ids'] ) ) );
		if ( 'menu_order' === $s['order_by'] ) {
			$args['orderby'] = 'post__in';
		}
	}
	if ( ! empty( $raw['exclude'] ) ) {
		$args['post__not_in'] = array_filter( array_map( 'absint', explode( ',', (string) $raw['exclude'] ) ) );
	}

	$posts = get_posts( $args );
	if ( ! $posts ) {
		return current_user_can( 'edit_posts' ) ? '<p class="mygal-empty">' . esc_html__( 'My Gallery: no items found. Add some under My Gallery in the admin.', 'my-gallery' ) . '</p>' : '';
	}

	wp_enqueue_style( 'mygal' );
	wp_enqueue_script( 'mygal' );

	++$n;
	$id     = 'mygal-' . $n;
	$slider = 'slider' === $s['layout'];
	// Grid that turns into a slider at the tablet / mobile breakpoint.
	$resp_t = ! $slider && ! empty( $s['slider_on_tablet'] );
	$resp_m = ! $slider && ! empty( $s['slider_on_mobile'] );

	// Build items + collect categories.
	$items = '';
	$cats  = array();
	foreach ( $posts as $post ) {
		$d = mygal_item_data( $post, $s );
		if ( ! $d ) {
			continue;
		}
		$terms = get_the_terms( $post->ID, MYGAL_TAX );
		$slugs = array();
		$names = array();
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				$slugs[]            = $t->slug;
				$names[]            = $t->name;
				$cats[ $t->slug ]   = $t->name;
			}
		}

		$is_video = 'video' === $d['type'];
		$show_icon = 'none' !== $s['hover_icon'];
		$icon      = $is_video ? 'play' : ( 'plus' === $s['hover_icon'] ? 'plus' : 'zoom' );

		$inner  = '<span class="mygal__media">' . $d['thumb'];
		if ( $is_video && $s['play_badge'] ) {
			$inner .= '<span class="mygal__badge">' . mygal_icon( 'play' ) . '</span>';
		}
		$inner .= '<span class="mygal__overlay">';
		if ( $show_icon ) {
			$inner .= '<span class="mygal__icon">' . mygal_icon( $icon ) . '</span>';
		}
		if ( 'hover' === $s['caption_mode'] ) {
			$inner .= '<span class="mygal__caption">';
			if ( '' !== $d['title'] ) {
				$inner .= '<span class="mygal__title">' . esc_html( $d['title'] ) . '</span>';
			}
			if ( $s['show_cat_label'] && $names ) {
				$inner .= '<span class="mygal__cat">' . esc_html( implode( ', ', $names ) ) . '</span>';
			}
			$inner .= '</span>';
		}
		$inner .= '</span></span>';

		if ( $s['lightbox'] ) {
			$link = sprintf(
				'<a class="mygal__link" href="%1$s" data-type="%2$s" data-kind="%3$s" data-poster="%4$s" data-title="%5$s" data-desc="%6$s" aria-label="%7$s">%8$s</a>',
				esc_url( $d['src'] ),
				esc_attr( $d['type'] ),
				esc_attr( $d['kind'] ),
				esc_url( $d['poster'] ),
				esc_attr( $d['title'] ),
				esc_attr( $d['desc'] ),
				esc_attr( ( $is_video ? __( 'Play video: ', 'my-gallery' ) : __( 'Enlarge image: ', 'my-gallery' ) ) . $d['title'] ),
				$inner
			);
		} else {
			$link = '<span class="mygal__link mygal__link--static">' . $inner . '</span>';
		}

		$below = '';
		if ( 'below' === $s['caption_mode'] && ( '' !== $d['title'] || ( $s['show_cat_label'] && $names ) ) ) {
			$below .= '<span class="mygal__below">';
			if ( '' !== $d['title'] ) {
				$below .= '<span class="mygal__title">' . esc_html( $d['title'] ) . '</span>';
			}
			if ( $s['show_cat_label'] && $names ) {
				$below .= '<span class="mygal__cat">' . esc_html( implode( ', ', $names ) ) . '</span>';
			}
			$below .= '</span>';
		}

		$items .= '<li class="mygal__item" data-cats="' . esc_attr( implode( ' ', $slugs ) ) . '"><div class="mygal__card">' . $link . $below . '</div></li>';
	}

	if ( '' === $items ) {
		return '';
	}

	// Filter bar.
	$filters = '';
	if ( $s['show_filter'] && count( $cats ) > 0 ) {
		asort( $cats );
		$filters  = '<div class="mygal__filters mygal__filters--' . esc_attr( $s['filter_style'] ) . ' is-' . esc_attr( $s['filter_align'] ) . '" role="group" aria-label="' . esc_attr__( 'Filter gallery by category', 'my-gallery' ) . '">';
		$filters .= '<button type="button" class="mygal__filter is-active" data-filter="*" aria-pressed="true">' . esc_html( $s['filter_all_label'] ) . '</button>';
		foreach ( $cats as $slug => $name ) {
			$filters .= '<button type="button" class="mygal__filter" data-filter="' . esc_attr( $slug ) . '" aria-pressed="false">' . esc_html( $name ) . '</button>';
		}
		$filters .= '</div>';
	}

	// Config for JS.
	$cfg = array(
		'layout'     => $s['layout'],
		'autoplay'   => (int) $s['autoplay'],
		'delay'      => (int) $s['autoplay_speed'],
		'pauseHover' => (int) $s['pause_on_hover'],
		'loop'       => (int) $s['slider_loop'],
		'drag'       => (int) $s['draggable'],
		'speed'      => (int) $s['slider_speed'],
		'arrows'     => (int) $s['show_arrows'],
		'dots'       => (int) $s['show_dots'],
		'lightbox'   => (int) $s['lightbox'],
		'zoom'       => (int) $s['zoom_enable'],
		'zoomMax'    => (float) $s['zoom_max'],
		'zoomStep'   => (float) $s['zoom_step'],
		'wheel'      => (int) $s['zoom_wheel'],
		'counter'    => (int) $s['lb_counter'],
		'lbTitle'    => (int) $s['lb_title'],
		'lbDesc'     => (int) $s['lb_desc'],
		'bpTablet'   => (int) $s['bp_tablet'],
		'bpMobile'   => (int) $s['bp_mobile'],
		'sliderTablet' => $resp_t ? 1 : 0,
		'sliderMobile' => $resp_m ? 1 : 0,
		'lbLoop'     => (int) $s['lb_loop'],
		'vAutoplay'  => (int) $s['lb_video_autoplay'],
		'lbBg'       => 'rgba(' . mygal_rgb( $s['lb_bg'] ) . ',' . ( $s['lb_bg_opacity'] / 100 ) . ')',
		'accent'     => $s['accent'],
		'text'       => $s['text_color'],
		'i18n'       => array(
			'close' => __( 'Close', 'my-gallery' ),
			'prev'  => __( 'Previous', 'my-gallery' ),
			'next'  => __( 'Next', 'my-gallery' ),
			'zin'   => __( 'Zoom in', 'my-gallery' ),
			'zout'  => __( 'Zoom out', 'my-gallery' ),
			'zreset' => __( 'Reset zoom', 'my-gallery' ),
			'dialog' => __( 'Media viewer', 'my-gallery' ),
			'slide' => __( 'Go to slide', 'my-gallery' ),
			'error' => __( 'This file could not be loaded.', 'my-gallery' ),
		),
	);

	// Per-gallery CSS (CSS variables + responsive columns).
	$ratio = 'auto' === $s['aspect_ratio'] ? 0 : null;
	if ( null === $ratio ) {
		$parts = explode( '/', $s['aspect_ratio'] );
		$ratio = ( 2 === count( $parts ) && (float) $parts[0] > 0 ) ? round( (float) $parts[1] / (float) $parts[0] * 100, 4 ) : 75;
	}
	$vars = sprintf(
		'--mygal-accent:%1$s;--mygal-text:%2$s;--mygal-below:%3$s;--mygal-gap:%4$spx;--mygal-radius:%5$spx;--mygal-ratio:%6$s%%;--mygal-ov:rgba(%7$s,%8$s);--mygal-ov-solid:%9$s;--mygal-speed:%10$sms;--mygal-slide-speed:%11$sms;--mygal-cols:%12$d;--mygal-spv:%12$d;',
		$s['accent'],
		$s['text_color'],
		$s['below_color'],
		(int) $s['gap'],
		(int) $s['radius'],
		$ratio,
		mygal_rgb( $s['hover_overlay'] ),
		$s['hover_opacity'] / 100,
		$s['hover_overlay'],
		(int) $s['hover_speed'],
		(int) $s['slider_speed'],
		$slider ? (int) $s['slides_desktop'] : (int) $s['cols_desktop']
	);
	$css  = '#' . $id . '{' . $vars . '}';
	// Per breakpoint: columns for the grid, slides-per-view for the slider.
	$t_cols = $slider ? (int) $s['slides_tablet'] : (int) $s['cols_tablet'];
	$m_cols = $slider ? (int) $s['slides_mobile'] : (int) $s['cols_mobile'];
	$t_spv  = ( $slider || $resp_t ) ? (int) $s['slides_tablet'] : $t_cols;
	$m_spv  = ( $slider || $resp_m ) ? (int) $s['slides_mobile'] : $m_cols;
	$css .= '@media (max-width:' . (int) $s['bp_tablet'] . 'px){#' . $id . '{--mygal-cols:' . $t_cols . ';--mygal-spv:' . $t_spv . '}}';
	$css .= '@media (max-width:' . (int) $s['bp_mobile'] . 'px){#' . $id . '{--mygal-cols:' . $m_cols . ';--mygal-spv:' . $m_spv . '}}';

	static $custom_printed = false;
	if ( ! $custom_printed && ! empty( $s['custom_css'] ) ) {
		$css           .= mygal_settings()['custom_css'];
		$custom_printed = true;
	}

	$classes = array(
		'mygal',
		'mygal--' . $s['layout'],
		'mygal-fx-' . $s['hover_effect'],
		'mygal-cap-' . $s['caption_mode'],
		'auto' === $s['aspect_ratio'] ? 'mygal--auto' : 'mygal--ratio',
	);
	if ( $s['shadow'] ) {
		$classes[] = 'mygal--shadow';
	}
	if ( ! empty( $raw['class'] ) ) {
		$classes[] = sanitize_html_class( (string) $raw['class'] );
	}

	$out  = '<div id="' . esc_attr( $id ) . '" class="' . esc_attr( implode( ' ', $classes ) ) . '" data-mygal="' . esc_attr( wp_json_encode( $cfg ) ) . '">';
	$out .= '<style>' . $css . '</style>';
	$out .= $filters;
	if ( $slider ) {
		$out .= '<div class="mygal__slider">';
		$out .= '<div class="mygal__viewport"><ul class="mygal__track">' . $items . '</ul></div>';
		if ( $s['show_arrows'] ) {
			$out .= '<button type="button" class="mygal__arrow mygal__arrow--prev" aria-label="' . esc_attr__( 'Previous', 'my-gallery' ) . '">' . mygal_icon( 'prev' ) . '</button>';
			$out .= '<button type="button" class="mygal__arrow mygal__arrow--next" aria-label="' . esc_attr__( 'Next', 'my-gallery' ) . '">' . mygal_icon( 'next' ) . '</button>';
		}
		if ( $s['show_dots'] ) {
			$out .= '<div class="mygal__dots" role="group" aria-label="' . esc_attr__( 'Slides', 'my-gallery' ) . '"></div>';
		}
		$out .= '</div>';
	} else {
		$out .= '<ul class="mygal__grid">' . $items . '</ul>';
	}
	$out .= '<p class="mygal__none" hidden>' . esc_html__( 'Nothing in this category yet.', 'my-gallery' ) . '</p>';
	$out .= '</div>';

	return $out;
}
add_shortcode( 'my_gallery', 'mygal_shortcode' );
