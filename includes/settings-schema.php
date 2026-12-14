<?php
/**
 * Settings schema. One definition drives defaults, the admin form,
 * sanitising and the shortcode overrides, so every setting is dynamic.
 *
 * @package My_Gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings tabs.
 *
 * @return array
 */
function mygal_groups() {
	return array(
		'general'  => __( 'General', 'my-gallery' ),
		'grid'     => __( 'Grid', 'my-gallery' ),
		'slider'   => __( 'Slider', 'my-gallery' ),
		'hover'    => __( 'Hover effects', 'my-gallery' ),
		'lightbox' => __( 'Lightbox & zoom', 'my-gallery' ),
		'style'    => __( 'Style', 'my-gallery' ),
		'advanced' => __( 'Advanced', 'my-gallery' ),
	);
}

/**
 * Every setting.
 *
 * @return array
 */
function mygal_fields() {
	$yes = 1;
	$no  = 0;

	return array(
		// ---- General -------------------------------------------------
		'layout'            => array( 'group' => 'general', 'type' => 'select', 'label' => __( 'Layout', 'my-gallery' ), 'default' => 'grid', 'options' => array( 'grid' => __( 'Grid', 'my-gallery' ), 'slider' => __( 'Slider', 'my-gallery' ) ), 'desc' => __( 'Grid or slider. You can override per gallery: [my_gallery layout="slider"].', 'my-gallery' ) ),
		'order_by'          => array( 'group' => 'general', 'type' => 'select', 'label' => __( 'Order by', 'my-gallery' ), 'default' => 'menu_order', 'options' => array( 'menu_order' => __( 'Custom order (Order box on each item)', 'my-gallery' ), 'date' => __( 'Date added', 'my-gallery' ), 'title' => __( 'Title', 'my-gallery' ), 'rand' => __( 'Random', 'my-gallery' ) ) ),
		'order'             => array( 'group' => 'general', 'type' => 'select', 'label' => __( 'Direction', 'my-gallery' ), 'default' => 'ASC', 'options' => array( 'ASC' => __( 'Ascending', 'my-gallery' ), 'DESC' => __( 'Descending', 'my-gallery' ) ) ),
		'limit'             => array( 'group' => 'general', 'type' => 'number', 'label' => __( 'Max items', 'my-gallery' ), 'default' => 0, 'min' => 0, 'max' => 500, 'desc' => __( '0 shows everything.', 'my-gallery' ) ),
		'image_size'        => array( 'group' => 'general', 'type' => 'select', 'label' => __( 'Thumbnail size', 'my-gallery' ), 'default' => 'medium_large', 'options' => array( 'medium' => __( 'Medium', 'my-gallery' ), 'medium_large' => __( 'Medium large (768px)', 'my-gallery' ), 'large' => __( 'Large', 'my-gallery' ), 'full' => __( 'Full size', 'my-gallery' ) ) ),
		'aspect_ratio'      => array( 'group' => 'general', 'type' => 'select', 'label' => __( 'Thumbnail shape', 'my-gallery' ), 'default' => '4/3', 'options' => array( '4/3' => '4:3', '1/1' => '1:1 (square)', '16/9' => '16:9', '3/2' => '3:2', '3/4' => '3:4 (portrait)', 'auto' => __( 'Original (no crop)', 'my-gallery' ) ) ),
		'show_filter'       => array( 'group' => 'general', 'type' => 'checkbox', 'label' => __( 'Category filter', 'my-gallery' ), 'default' => $yes, 'desc' => __( 'Show category buttons above the gallery.', 'my-gallery' ) ),
		'filter_all_label'  => array( 'group' => 'general', 'type' => 'text', 'label' => __( '"All" button text', 'my-gallery' ), 'default' => __( 'All', 'my-gallery' ) ),
		'filter_style'      => array( 'group' => 'general', 'type' => 'select', 'label' => __( 'Filter style', 'my-gallery' ), 'default' => 'pills', 'options' => array( 'pills' => __( 'Pills', 'my-gallery' ), 'underline' => __( 'Underline', 'my-gallery' ), 'outline' => __( 'Outline', 'my-gallery' ) ) ),
		'filter_align'      => array( 'group' => 'general', 'type' => 'select', 'label' => __( 'Filter alignment', 'my-gallery' ), 'default' => 'center', 'options' => array( 'left' => __( 'Left', 'my-gallery' ), 'center' => __( 'Center', 'my-gallery' ), 'right' => __( 'Right', 'my-gallery' ) ) ),
		'caption_mode'      => array( 'group' => 'general', 'type' => 'select', 'label' => __( 'Title display', 'my-gallery' ), 'default' => 'hover', 'options' => array( 'hover' => __( 'On hover (over the image)', 'my-gallery' ), 'below' => __( 'Always, below the image', 'my-gallery' ), 'none' => __( 'Hidden', 'my-gallery' ) ) ),
		'show_cat_label'    => array( 'group' => 'general', 'type' => 'checkbox', 'label' => __( 'Show category name', 'my-gallery' ), 'default' => $yes, 'desc' => __( 'Under/over the title.', 'my-gallery' ) ),

		// ---- Grid ----------------------------------------------------
		'cols_desktop'      => array( 'group' => 'grid', 'type' => 'number', 'label' => __( 'Columns, desktop', 'my-gallery' ), 'default' => 3, 'min' => 1, 'max' => 8 ),
		'cols_tablet'       => array( 'group' => 'grid', 'type' => 'number', 'label' => __( 'Columns, tablet', 'my-gallery' ), 'default' => 2, 'min' => 1, 'max' => 6 ),
		'cols_mobile'       => array( 'group' => 'grid', 'type' => 'number', 'label' => __( 'Columns, mobile', 'my-gallery' ), 'default' => 1, 'min' => 1, 'max' => 4 ),
		'gap'               => array( 'group' => 'grid', 'type' => 'range', 'label' => __( 'Gap between items', 'my-gallery' ), 'default' => 20, 'min' => 0, 'max' => 60, 'unit' => 'px', 'desc' => __( 'Also used by the slider.', 'my-gallery' ) ),
		'bp_tablet'         => array( 'group' => 'grid', 'type' => 'number', 'label' => __( 'Tablet breakpoint (max width)', 'my-gallery' ), 'default' => 1000, 'min' => 600, 'max' => 1600, 'unit' => 'px' ),
		'bp_mobile'         => array( 'group' => 'grid', 'type' => 'number', 'label' => __( 'Mobile breakpoint (max width)', 'my-gallery' ), 'default' => 600, 'min' => 320, 'max' => 900, 'unit' => 'px' ),
		'slider_on_tablet'  => array( 'group' => 'grid', 'type' => 'checkbox', 'label' => __( 'Use slider on tablet', 'my-gallery' ), 'default' => $no, 'desc' => __( 'Grid layout only. At or below the tablet breakpoint the grid becomes a slider (number of slides: "Slides visible, tablet" on the Slider tab).', 'my-gallery' ) ),
		'slider_on_mobile'  => array( 'group' => 'grid', 'type' => 'checkbox', 'label' => __( 'Use slider on mobile', 'my-gallery' ), 'default' => $no, 'desc' => __( 'Grid layout only. At or below the mobile breakpoint the grid becomes a slider (number of slides: "Slides visible, mobile" on the Slider tab).', 'my-gallery' ) ),

		// ---- Slider --------------------------------------------------
		'slides_desktop'    => array( 'group' => 'slider', 'type' => 'number', 'label' => __( 'Slides visible, desktop', 'my-gallery' ), 'default' => 3, 'min' => 1, 'max' => 8 ),
		'slides_tablet'     => array( 'group' => 'slider', 'type' => 'number', 'label' => __( 'Slides visible, tablet', 'my-gallery' ), 'default' => 2, 'min' => 1, 'max' => 6 ),
		'slides_mobile'     => array( 'group' => 'slider', 'type' => 'number', 'label' => __( 'Slides visible, mobile', 'my-gallery' ), 'default' => 1, 'min' => 1, 'max' => 4 ),
		'autoplay'          => array( 'group' => 'slider', 'type' => 'checkbox', 'label' => __( 'Autoplay', 'my-gallery' ), 'default' => $no ),
		'autoplay_speed'    => array( 'group' => 'slider', 'type' => 'number', 'label' => __( 'Autoplay delay', 'my-gallery' ), 'default' => 4000, 'min' => 1000, 'max' => 20000, 'step' => 500, 'unit' => 'ms' ),
		'pause_on_hover'    => array( 'group' => 'slider', 'type' => 'checkbox', 'label' => __( 'Pause autoplay on hover', 'my-gallery' ), 'default' => $yes ),
		'slider_loop'       => array( 'group' => 'slider', 'type' => 'checkbox', 'label' => __( 'Loop back to start', 'my-gallery' ), 'default' => $yes ),
		'slider_speed'      => array( 'group' => 'slider', 'type' => 'number', 'label' => __( 'Slide animation speed', 'my-gallery' ), 'default' => 500, 'min' => 100, 'max' => 2000, 'step' => 50, 'unit' => 'ms' ),
		'show_arrows'       => array( 'group' => 'slider', 'type' => 'checkbox', 'label' => __( 'Show arrows', 'my-gallery' ), 'default' => $yes ),
		'show_dots'         => array( 'group' => 'slider', 'type' => 'checkbox', 'label' => __( 'Show dots', 'my-gallery' ), 'default' => $yes ),
		'draggable'         => array( 'group' => 'slider', 'type' => 'checkbox', 'label' => __( 'Drag / swipe', 'my-gallery' ), 'default' => $yes ),

		// ---- Hover ---------------------------------------------------
		'hover_effect'      => array( 'group' => 'hover', 'type' => 'select', 'label' => __( 'Hover effect', 'my-gallery' ), 'default' => 'zoom', 'options' => array(
			'zoom'      => __( 'Zoom image', 'my-gallery' ),
			'zoom-tilt' => __( 'Zoom + slight rotate', 'my-gallery' ),
			'slide-up'  => __( 'Caption slides up', 'my-gallery' ),
			'fade'      => __( 'Colour overlay fade', 'my-gallery' ),
			'lift'      => __( 'Lift card with shadow', 'my-gallery' ),
			'grayscale' => __( 'Greyscale to colour', 'my-gallery' ),
			'glow'      => __( 'Accent glow ring', 'my-gallery' ),
			'blur'      => __( 'Blur + caption', 'my-gallery' ),
			'none'      => __( 'None', 'my-gallery' ),
		), 'desc' => __( 'Override per gallery: [my_gallery effect="slide-up"].', 'my-gallery' ) ),
		'hover_speed'       => array( 'group' => 'hover', 'type' => 'number', 'label' => __( 'Hover animation speed', 'my-gallery' ), 'default' => 400, 'min' => 0, 'max' => 1500, 'step' => 50, 'unit' => 'ms' ),
		'hover_overlay'     => array( 'group' => 'hover', 'type' => 'color', 'label' => __( 'Overlay colour', 'my-gallery' ), 'default' => '#062f33' ),
		'hover_opacity'     => array( 'group' => 'hover', 'type' => 'range', 'label' => __( 'Overlay opacity', 'my-gallery' ), 'default' => 65, 'min' => 0, 'max' => 95, 'unit' => '%' ),
		'hover_icon'        => array( 'group' => 'hover', 'type' => 'select', 'label' => __( 'Hover icon', 'my-gallery' ), 'default' => 'zoom', 'options' => array( 'zoom' => __( 'Magnifier / play', 'my-gallery' ), 'plus' => __( 'Plus', 'my-gallery' ), 'none' => __( 'No icon', 'my-gallery' ) ) ),
		'play_badge'        => array( 'group' => 'hover', 'type' => 'checkbox', 'label' => __( 'Always show play badge on videos', 'my-gallery' ), 'default' => $yes ),

		// ---- Lightbox ------------------------------------------------
		'lightbox'          => array( 'group' => 'lightbox', 'type' => 'checkbox', 'label' => __( 'Open items in a lightbox', 'my-gallery' ), 'default' => $yes ),
		'lightbox_size'     => array( 'group' => 'lightbox', 'type' => 'select', 'label' => __( 'Lightbox image size', 'my-gallery' ), 'default' => 'full', 'options' => array( 'large' => __( 'Large', 'my-gallery' ), 'full' => __( 'Full size (best for zoom)', 'my-gallery' ) ) ),
		'zoom_enable'       => array( 'group' => 'lightbox', 'type' => 'checkbox', 'label' => __( 'Enable image zoom', 'my-gallery' ), 'default' => $yes, 'desc' => __( 'Buttons, double click / double tap, pinch, mouse wheel and drag to pan.', 'my-gallery' ) ),
		'zoom_max'          => array( 'group' => 'lightbox', 'type' => 'number', 'label' => __( 'Maximum zoom', 'my-gallery' ), 'default' => 4, 'min' => 2, 'max' => 10, 'unit' => '×' ),
		'zoom_step'         => array( 'group' => 'lightbox', 'type' => 'number', 'label' => __( 'Zoom step (buttons)', 'my-gallery' ), 'default' => 0.5, 'min' => 0.25, 'max' => 2, 'step' => 0.25, 'unit' => '×' ),
		'zoom_wheel'        => array( 'group' => 'lightbox', 'type' => 'checkbox', 'label' => __( 'Mouse wheel zoom', 'my-gallery' ), 'default' => $yes ),
		'lb_counter'        => array( 'group' => 'lightbox', 'type' => 'checkbox', 'label' => __( 'Show counter (3 / 12)', 'my-gallery' ), 'default' => $yes ),
		'lb_title'          => array( 'group' => 'lightbox', 'type' => 'checkbox', 'label' => __( 'Show title below the image', 'my-gallery' ), 'default' => $yes, 'desc' => __( 'The item title under the image in the lightbox. Turn off to hide it (e.g. when titles are file names).', 'my-gallery' ) ),
		'lb_desc'           => array( 'group' => 'lightbox', 'type' => 'checkbox', 'label' => __( 'Show description below the image', 'my-gallery' ), 'default' => $yes ),
		'lb_loop'           => array( 'group' => 'lightbox', 'type' => 'checkbox', 'label' => __( 'Loop previous / next', 'my-gallery' ), 'default' => $yes ),
		'lb_video_autoplay' => array( 'group' => 'lightbox', 'type' => 'checkbox', 'label' => __( 'Autoplay videos', 'my-gallery' ), 'default' => $yes ),
		'lb_bg'             => array( 'group' => 'lightbox', 'type' => 'color', 'label' => __( 'Lightbox background', 'my-gallery' ), 'default' => '#041a1c' ),
		'lb_bg_opacity'     => array( 'group' => 'lightbox', 'type' => 'range', 'label' => __( 'Background opacity', 'my-gallery' ), 'default' => 94, 'min' => 50, 'max' => 100, 'unit' => '%' ),

		// ---- Style ---------------------------------------------------
		'accent'            => array( 'group' => 'style', 'type' => 'color', 'label' => __( 'Accent colour', 'my-gallery' ), 'default' => '#0f8b8d', 'desc' => __( 'Buttons, arrows, dots, focus rings.', 'my-gallery' ) ),
		'text_color'        => array( 'group' => 'style', 'type' => 'color', 'label' => __( 'Overlay text colour', 'my-gallery' ), 'default' => '#ffffff' ),
		'below_color'       => array( 'group' => 'style', 'type' => 'color', 'label' => __( 'Caption text (below image)', 'my-gallery' ), 'default' => '#0b1f21' ),
		'radius'            => array( 'group' => 'style', 'type' => 'range', 'label' => __( 'Corner radius', 'my-gallery' ), 'default' => 20, 'min' => 0, 'max' => 48, 'unit' => 'px' ),
		'shadow'            => array( 'group' => 'style', 'type' => 'checkbox', 'label' => __( 'Soft shadow on items', 'my-gallery' ), 'default' => $no ),
		'custom_css'        => array( 'group' => 'style', 'type' => 'textarea', 'label' => __( 'Custom CSS', 'my-gallery' ), 'default' => '', 'desc' => __( 'Added after the gallery styles. Target .mygal.', 'my-gallery' ) ),

		// ---- Advanced ------------------------------------------------
		'lazy_load'         => array( 'group' => 'advanced', 'type' => 'checkbox', 'label' => __( 'Lazy-load thumbnails', 'my-gallery' ), 'default' => $yes ),
		'assets_everywhere' => array( 'group' => 'advanced', 'type' => 'checkbox', 'label' => __( 'Load CSS/JS on every page', 'my-gallery' ), 'default' => $no, 'desc' => __( 'Normally files load only on pages that contain the shortcode. Turn on if you output the gallery from a template or page builder.', 'my-gallery' ) ),
		'delete_on_uninstall' => array( 'group' => 'advanced', 'type' => 'checkbox', 'label' => __( 'Delete all gallery data when the plugin is deleted', 'my-gallery' ), 'default' => $no, 'desc' => __( 'Removes settings, items and categories (not your media library files).', 'my-gallery' ) ),
	);
}

/**
 * Default values.
 *
 * @return array
 */
function mygal_defaults() {
	$out = array();
	foreach ( mygal_fields() as $key => $f ) {
		$out[ $key ] = $f['default'];
	}
	return $out;
}

/**
 * Sanitise one value against its field definition.
 *
 * @param array $field Field definition.
 * @param mixed $value Raw value.
 * @return mixed
 */
function mygal_sanitize_value( $field, $value ) {
	switch ( $field['type'] ) {
		case 'select':
			$value = is_scalar( $value ) ? (string) $value : '';
			return array_key_exists( $value, $field['options'] ) ? $value : $field['default'];

		case 'number':
		case 'range':
			if ( ! is_numeric( $value ) ) {
				return $field['default'];
			}
			$value = $value + 0;
			if ( isset( $field['min'] ) ) {
				$value = max( $field['min'], $value );
			}
			if ( isset( $field['max'] ) ) {
				$value = min( $field['max'], $value );
			}
			return $value;

		case 'checkbox':
			return in_array( strtolower( (string) $value ), array( '1', 'yes', 'true', 'on' ), true ) ? 1 : 0;

		case 'color':
			$c = sanitize_hex_color( is_scalar( $value ) ? (string) $value : '' );
			return $c ? $c : $field['default'];

		case 'textarea':
			$value = wp_strip_all_tags( (string) $value );
			return str_ireplace( '</style', '', $value );

		default:
			return sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );
	}
}

/**
 * Sanitise the whole option (Settings API callback).
 *
 * @param mixed $input Posted values.
 * @return array
 */
function mygal_sanitize_settings( $input ) {
	$input = is_array( $input ) ? wp_unslash( $input ) : array();
	$out   = array();
	foreach ( mygal_fields() as $key => $f ) {
		if ( isset( $input[ $key ] ) ) {
			$out[ $key ] = mygal_sanitize_value( $f, $input[ $key ] );
		} else {
			$out[ $key ] = ( 'checkbox' === $f['type'] ) ? 0 : $f['default'];
		}
	}
	return $out;
}

/**
 * Saved settings merged over defaults.
 *
 * @return array
 */
function mygal_settings() {
	$saved = get_option( 'mygal_settings', array() );
	$saved = is_array( $saved ) ? $saved : array();
	// Upgrade: the old single "title & description" switch now controls both new switches.
	if ( isset( $saved['lb_caption'] ) && ! isset( $saved['lb_title'] ) ) {
		$saved['lb_title'] = $saved['lb_caption'];
		$saved['lb_desc']  = $saved['lb_caption'];
	}
	return array_merge( mygal_defaults(), $saved );
}
