<?php
/**
 * Settings page (My Gallery > Settings).
 *
 * @package My_Gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menu + setting registration.
 */
function mygal_admin_menu() {
	add_submenu_page(
		'edit.php?post_type=' . MYGAL_CPT,
		__( 'Gallery settings', 'my-gallery' ),
		__( 'Settings', 'my-gallery' ),
		'manage_options',
		'mygal-settings',
		'mygal_settings_page'
	);
}
add_action( 'admin_menu', 'mygal_admin_menu' );

/**
 * Register option.
 */
function mygal_register_settings() {
	register_setting(
		'mygal_group',
		'mygal_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'mygal_sanitize_settings',
			'default'           => mygal_defaults(),
		)
	);
}
add_action( 'admin_init', 'mygal_register_settings' );

/**
 * Render a single field.
 *
 * @param string $key   Setting key.
 * @param array  $f     Field definition.
 * @param array  $saved Current values.
 */
function mygal_render_field( $key, $f, $saved ) {
	$name  = 'mygal_settings[' . $key . ']';
	$id    = 'mygal-f-' . $key;
	$value = isset( $saved[ $key ] ) ? $saved[ $key ] : $f['default'];
	$unit  = isset( $f['unit'] ) ? $f['unit'] : '';

	switch ( $f['type'] ) {
		case 'select':
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( $f['options'] as $v => $label ) {
				echo '<option value="' . esc_attr( $v ) . '"' . selected( (string) $value, (string) $v, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
			break;

		case 'number':
			printf(
				'<input type="number" id="%1$s" name="%2$s" value="%3$s" min="%4$s" max="%5$s" step="%6$s" class="small-text" /> %7$s',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value ),
				esc_attr( isset( $f['min'] ) ? $f['min'] : '' ),
				esc_attr( isset( $f['max'] ) ? $f['max'] : '' ),
				esc_attr( isset( $f['step'] ) ? $f['step'] : 1 ),
				esc_html( $unit )
			);
			break;

		case 'range':
			printf(
				'<input type="range" id="%1$s" name="%2$s" value="%3$s" min="%4$s" max="%5$s" class="mygal-range" /> <output class="mygal-range__out">%3$s</output>%6$s',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value ),
				esc_attr( $f['min'] ),
				esc_attr( $f['max'] ),
				esc_html( $unit )
			);
			break;

		case 'checkbox':
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0" />';
			echo '<label><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( (int) $value, 1, false ) . ' /> ' . esc_html__( 'Enabled', 'my-gallery' ) . '</label>';
			break;

		case 'color':
			echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="mygal-color" data-default-color="' . esc_attr( $f['default'] ) . '" />';
			break;

		case 'textarea':
			echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="6" class="large-text code">' . esc_textarea( $value ) . '</textarea>';
			break;

		default:
			echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="regular-text" />';
	}

	if ( ! empty( $f['desc'] ) ) {
		echo '<p class="description">' . esc_html( $f['desc'] ) . '</p>';
	}
}

/**
 * Settings page markup.
 */
function mygal_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$groups = mygal_groups();
	$fields = mygal_fields();
	$saved  = mygal_settings();
	$notice = isset( $_GET['mygal_notice'] ) ? sanitize_key( wp_unslash( $_GET['mygal_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$msgs   = array(
		'imported' => __( 'Demo content added: 12 images, 2 videos, 4 categories and a "My Gallery Demo" page.', 'my-gallery' ),
		'removed'  => __( 'Demo content removed.', 'my-gallery' ),
		'reset'    => __( 'Settings were reset to defaults.', 'my-gallery' ),
	);
	$demo_page = mygal_demo_page_url();
	?>
	<div class="wrap mygal-settings">
		<h1><?php esc_html_e( 'My Gallery settings', 'my-gallery' ); ?></h1>

		<?php if ( isset( $msgs[ $notice ] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msgs[ $notice ] ); ?></p></div>
		<?php endif; ?>

		<div class="mygal-intro">
			<p>
				<?php esc_html_e( 'Show a gallery anywhere with the shortcode:', 'my-gallery' ); ?>
				<code>[my_gallery]</code>
				&nbsp;·&nbsp;
				<code>[my_gallery layout="slider" category="smiles,team" columns="4" effect="slide-up"]</code>
			</p>
			<p class="description">
				<?php esc_html_e( 'Every option below is the site-wide default; any of them can be overridden in the shortcode (same names as shown in the form, e.g. autoplay="yes", gap="12", limit="6", filter="no", ids="12,15").', 'my-gallery' ); ?>
				<?php if ( $demo_page ) : ?>
					<a href="<?php echo esc_url( $demo_page ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View the demo page →', 'my-gallery' ); ?></a>
				<?php endif; ?>
			</p>
		</div>

		<form method="post" action="options.php">
			<?php settings_fields( 'mygal_group' ); ?>

			<h2 class="nav-tab-wrapper mygal-tabs" role="tablist">
				<?php
				$first = true;
				foreach ( $groups as $gkey => $glabel ) {
					printf(
						'<a href="#mygal-tab-%1$s" class="nav-tab%2$s" role="tab" data-tab="%1$s">%3$s</a>',
						esc_attr( $gkey ),
						$first ? ' nav-tab-active' : '',
						esc_html( $glabel )
					);
					$first = false;
				}
				?>
			</h2>

			<?php
			$first = true;
			foreach ( $groups as $gkey => $glabel ) :
				?>
				<div class="mygal-tabpanel" id="mygal-tab-<?php echo esc_attr( $gkey ); ?>" <?php echo $first ? '' : 'hidden'; ?>>
					<table class="form-table" role="presentation">
						<?php foreach ( $fields as $key => $f ) : ?>
							<?php
							if ( $f['group'] !== $gkey ) {
								continue;
							}
							?>
							<tr>
								<th scope="row"><label for="mygal-f-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $f['label'] ); ?></label></th>
								<td><?php mygal_render_field( $key, $f, $saved ); ?></td>
							</tr>
						<?php endforeach; ?>
					</table>
				</div>
				<?php
				$first = false;
			endforeach;
			?>

			<?php submit_button( __( 'Save settings', 'my-gallery' ) ); ?>
		</form>

		<hr />
		<h2><?php esc_html_e( 'Demo content & tools', 'my-gallery' ); ?></h2>
		<div class="mygal-tools">
			<?php foreach ( array(
				'mygal_demo_import' => __( 'Add demo images & videos', 'my-gallery' ),
				'mygal_demo_remove' => __( 'Remove demo content', 'my-gallery' ),
				'mygal_reset'       => __( 'Reset settings to defaults', 'my-gallery' ),
			) as $action => $label ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mygal-tools__form">
					<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>" />
					<?php wp_nonce_field( $action ); ?>
					<button type="submit" class="button" <?php echo 'mygal_reset' === $action ? 'onclick="return confirm(\'' . esc_js( __( 'Reset every gallery setting?', 'my-gallery' ) ) . '\');"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $label ); ?></button>
				</form>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/**
 * Admin-post handlers: demo import / remove / reset.
 */
function mygal_handle_tool( $action ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to do that.', 'my-gallery' ), 403 );
	}
	check_admin_referer( $action );

	@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors

	switch ( $action ) {
		case 'mygal_demo_import':
			mygal_import_demo( true );
			$notice = 'imported';
			break;
		case 'mygal_demo_remove':
			mygal_remove_demo();
			$notice = 'removed';
			break;
		default:
			update_option( 'mygal_settings', mygal_defaults() );
			$notice = 'reset';
	}

	wp_safe_redirect( add_query_arg( 'mygal_notice', $notice, admin_url( 'edit.php?post_type=' . MYGAL_CPT . '&page=mygal-settings' ) ) );
	exit;
}
add_action( 'admin_post_mygal_demo_import', function () { mygal_handle_tool( 'mygal_demo_import' ); } );
add_action( 'admin_post_mygal_demo_remove', function () { mygal_handle_tool( 'mygal_demo_remove' ); } );
add_action( 'admin_post_mygal_reset', function () { mygal_handle_tool( 'mygal_reset' ); } );
