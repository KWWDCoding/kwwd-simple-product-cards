<?php
/**
 * Plugin Name: Simple Product Cards
 * Plugin URI:  https://kwwdcoding.github.io/kwwd-simple-product-cards/index.html
 * Description: Create reusable product cards (image, title, text, link and button) and place them anywhere with a shortcode. No API needed.
 * Version:     1.3.1
 * Author:      KWWD
 * Author URI: https://www.kwwdcoding.com
 * License:     GPL3
 * Licence URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Update URI: https://raw.githubusercontent.com/KWWDCoding/kwwd-simple-product-cards/';
 * Text Domain: kwwd-simple-product-cards
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SPC_VERSION', '1.3.1' );
define( 'SPC_URL', plugin_dir_url( __FILE__ ) );

/**************************************************************
 * UPDATE CHECKER (GITHUB Method)
 *************************************************************/

require_once plugin_dir_path(__FILE__) . 'inc/plugin-update-checker/plugin-update-checker.php';
use YahnisElsts\PluginUpdateChecker\v6\PucFactory;

$myUpdateChecker = PucFactory::buildUpdateChecker(
	'https://github.com/KWWDCoding/kwwd-simple-product-cards/',
	__FILE__,
	'kwwd-simple-product-cards'
);

//Set the branch that contains the stable release.
$myUpdateChecker->setBranch('main');

$myUpdateChecker->getVcsApi()->enableReleaseAssets();

/** PLUGIN ICONS ***/
$myUpdateChecker->addResultFilter(function($info) {
    if ($info) {
        $githubAssets = 'https://raw.githubusercontent.com/KWWDCoding/kwwd-simple-product-cards/main/assets/img/';

        $info->icons = array(
            '1x'      => $githubAssets . 'icon-128x128.png',
            '2x'      => $githubAssets . 'icon-256x256.png',
            'default' => $githubAssets . 'icon-128x128.png',
        );
    }
    return $info;
});

//Optional: If you're using a private repository, specify the access token like this:
//$myUpdateChecker->setAuthentication('your-token-here');
/**************************************************************
 * END UPDATE CHECKER
 *************************************************************/

/* -------------------------------------------------------------------------
 * Helpers
 * ---------------------------------------------------------------------- */

function spc_layouts() {
	return array(
		'image-left'   => 'Image left',
		'image-right'  => 'Image right',
		'image-top'    => 'Image top',
		'image-bottom' => 'Image bottom',
	);
}

function spc_aligns() {
	return array(
		'left'   => 'Left',
		'center' => 'Centre',
		'right'  => 'Right',
	);
}

function spc_image_sizes() {
	return array(
		'small'  => 'Small (thumbnail)',
		'medium' => 'Medium',
		'large'  => 'Large',
	);
}

function spc_displays() {
	return array(
		'stacked' => 'Stacked (one card per row)',
		'inline'  => 'Inline (side by side when they fit)',
	);
}

/* Maps our size names to WordPress image sizes. */
function spc_wp_size( $size ) {
	$map = array(
		'small'  => 'thumbnail',
		'medium' => 'medium',
		'large'  => 'large',
	);
	return isset( $map[ $size ] ) ? $map[ $size ] : 'medium';
}

function spc_shadows() {
	return array(
		'none'   => 'None',
		'soft'   => 'Soft',
		'medium' => 'Medium',
		'strong' => 'Strong',
	);
}

function spc_shadow_css( $key ) {
	$css = array(
		'none'   => 'none',
		'soft'   => '0 2px 8px rgba(0,0,0,0.08)',
		'medium' => '0 4px 16px rgba(0,0,0,0.15)',
		'strong' => '0 8px 28px rgba(0,0,0,0.28)',
	);
	return isset( $css[ $key ] ) ? $css[ $key ] : 'none';
}

/* Clamp a width to sensible limits and return e.g. "50%" or "400px". */
function spc_clamp_width( $n, $unit ) {
	$n = (int) $n;
	if ( 'px' === $unit ) {
		return max( 150, min( 2000, $n ) ) . 'px';
	}
	return max( 10, min( 100, $n ) ) . '%';
}

/* Accepts "50%", "400px" or a bare number (treated as %). Returns '' if invalid. */
function spc_parse_width( $raw ) {
	$raw = strtolower( trim( (string) $raw ) );
	if ( preg_match( '/^(\d{1,4})\s*(px|%)?$/', $raw, $m ) ) {
		$unit = ( isset( $m[2] ) && 'px' === $m[2] ) ? 'px' : '%';
		return spc_clamp_width( $m[1], $unit );
	}
	return '';
}

/* Splits "50%" into array( 50, '%' ). */
function spc_split_width( $str ) {
	if ( preg_match( '/^(\d+)(px|%)$/', (string) $str, $m ) ) {
		return array( (int) $m[1], $m[2] );
	}
	return array( '', '%' );
}

function spc_defaults() {
	return array(
		'button_text'       => 'View',
		'button_color'      => '#2563eb',
		'button_text_color' => '#ffffff',
		'border_color'      => '#d9d9d9',
		'shadow'            => 'none',
		'title_align'       => '',
		'title_size'        => 20,
		'title_color'       => '',
		'text_align'        => '',
		'text_size'         => 16,
		'text_color'        => '',
		'disclosure_align'  => '',
		'disclosure_size'   => 12,
		'disclosure_color'  => '',
		'layout'            => 'image-left',
		'align'             => 'left',
		'image_size'        => 'medium',
		'card_width'        => '100%',
		'display'           => 'stacked',
		'position'          => 'left',
		'disclosure'        => '',
	);
}

function spc_options() {
	$saved = get_option( 'spc_options', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	// Carry over the v1.0 "accent" setting.
	if ( isset( $saved['accent'] ) && ! isset( $saved['button_color'] ) ) {
		$saved['button_color'] = $saved['accent'];
	}
	return wp_parse_args( $saved, spc_defaults() );
}

/* Returns the first valid value in the list, or '' if none is valid. */
function spc_first_valid( $values, $allowed ) {
	foreach ( $values as $v ) {
		$v = sanitize_key( (string) $v );
		if ( '' !== $v && isset( $allowed[ $v ] ) ) {
			return $v;
		}
	}
	return '';
}

/* Pick the first valid value from: shortcode, card, global. */
function spc_pick( $values, $allowed ) {
	$v = spc_first_valid( $values, $allowed );
	return '' !== $v ? $v : array_key_first( $allowed );
}

/* -------------------------------------------------------------------------
 * Custom post type
 * ---------------------------------------------------------------------- */

add_action( 'init', 'spc_register_cpt' );
function spc_register_cpt() {
	register_post_type(
		'spc_card',
		array(
			'labels'       => array(
				'name'          => 'Product Cards',
				'singular_name' => 'Product Card',
				'add_new_item'  => 'Add New Product Card',
				'edit_item'     => 'Edit Product Card',
				'all_items'     => 'All Product Cards',
				'menu_name'     => 'Product Cards',
			),
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => true,
			'menu_icon'    => 'dashicons-cart',
			'supports'     => array( 'title' ),
			'show_in_rest' => false,
		)
	);

	wp_register_style( 'spc-style', SPC_URL . 'assets/style.css', array(), SPC_VERSION );
}

/* -------------------------------------------------------------------------
 * Admin: meta boxes
 * ---------------------------------------------------------------------- */

add_action( 'add_meta_boxes', 'spc_add_meta_boxes' );
function spc_add_meta_boxes() {
	add_meta_box( 'spc_details', 'Card details', 'spc_details_box', 'spc_card', 'normal', 'high' );
	add_meta_box( 'spc_shortcode', 'Shortcode', 'spc_shortcode_box', 'spc_card', 'side', 'high' );
}

function spc_shortcode_box( $post ) {
	printf(
		'<p>Paste this into any post or page:</p><input type="text" readonly class="widefat" value="%s" onclick="this.select();">',
		esc_attr( '[simple_product_card id="' . $post->ID . '"]' )
	);
	echo '<p class="description">Optional overrides:<br><code>layout</code> (image-left, image-right, image-top, image-bottom)<br><code>align</code> (left, center, right; applies to all text)<br><code>size</code> (small, medium, large)<br><code>width</code> (e.g. 50% or 400px)<br><code>button_text</code><br><code>button_color</code> (e.g. #ff9900)</p>';
}

/* Renders a <select> with a leading "use default" option. */
function spc_select_with_default( $name, $options, $current, $default_key ) {
	printf( '<select name="%1$s" id="%1$s">', esc_attr( $name ) );
	printf(
		'<option value="" %s>Use default (%s)</option>',
		selected( $current, '', false ),
		esc_html( $options[ $default_key ] )
	);
	foreach ( $options as $key => $label ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $current, $key, false ), esc_html( $label ) );
	}
	echo '</select>';
}

function spc_details_box( $post ) {
	wp_nonce_field( 'spc_save', 'spc_nonce' );

	$image_id          = (int) get_post_meta( $post->ID, '_spc_image_id', true );
	$text              = get_post_meta( $post->ID, '_spc_text', true );
	$url               = get_post_meta( $post->ID, '_spc_url', true );
	$button            = get_post_meta( $post->ID, '_spc_button', true );
	$button_color      = get_post_meta( $post->ID, '_spc_button_color', true );
	$layout            = get_post_meta( $post->ID, '_spc_layout', true );
	$align             = get_post_meta( $post->ID, '_spc_align', true );
	$size              = get_post_meta( $post->ID, '_spc_size', true );
	$disclosure        = get_post_meta( $post->ID, '_spc_disclosure', true );
	$disclosure_custom = ( '1' === get_post_meta( $post->ID, '_spc_disclosure_custom', true ) );
	$o                 = spc_options();
	list( $width_val, $width_unit ) = spc_split_width( get_post_meta( $post->ID, '_spc_width', true ) );
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th><label>Image</label></th>
			<td>
				<input type="hidden" name="spc_image_id" id="spc_image_id" value="<?php echo esc_attr( $image_id ); ?>">
				<div id="spc-image-preview">
					<?php
					if ( $image_id ) {
						echo wp_get_attachment_image( $image_id, 'medium', false, array( 'style' => 'max-width:200px;height:auto;' ) );
					}
					?>
				</div>
				<p>
					<button type="button" class="button" id="spc-select-image">Choose image</button>
					<button type="button" class="button" id="spc-remove-image" <?php echo $image_id ? '' : 'style="display:none;"'; ?>>Remove image</button>
				</p>
			</td>
		</tr>
		<tr>
			<th><label for="spc_text">Description</label></th>
			<td><textarea name="spc_text" id="spc_text" rows="5" class="large-text"><?php echo esc_textarea( $text ); ?></textarea></td>
		</tr>
		<tr>
			<th><label for="spc_url">Link URL</label></th>
			<td>
				<input type="url" name="spc_url" id="spc_url" class="large-text" value="<?php echo esc_attr( $url ); ?>" placeholder="https://www.amazon.co.uk/dp/...?tag=yourtag-21">
				<p class="description">Your affiliate link.</p>
			</td>
		</tr>
		<tr>
			<th><label for="spc_button">Button text</label></th>
			<td>
				<input type="text" name="spc_button" id="spc_button" class="regular-text" value="<?php echo esc_attr( $button ); ?>" placeholder="<?php echo esc_attr( $o['button_text'] ); ?>">
				<p class="description">Leave blank to use the default.</p>
			</td>
		</tr>
		<tr>
			<th><label for="spc_button_color">Button colour</label></th>
			<td>
				<input type="text" name="spc_button_color" id="spc_button_color" class="spc-color-field" value="<?php echo esc_attr( $button_color ); ?>">
				<p class="description">Leave empty to use the default (<?php echo esc_html( $o['button_color'] ); ?>).</p>
			</td>
		</tr>
		<tr>
			<th><label for="spc_disclosure_default">Disclosure text</label></th>
			<td>
				<label>
					<input type="checkbox" name="spc_disclosure_default" id="spc_disclosure_default" value="1" <?php checked( ! $disclosure_custom ); ?>>
					Use default disclosure text
				</label>
				<p class="description">
					<?php
					echo $o['disclosure']
						? 'Default: ' . esc_html( $o['disclosure'] )
						: 'No default disclosure is set (see Product Cards → Settings).';
					?>
				</p>
			</td>
		</tr>
		<tr class="spc-disclosure-row" <?php echo $disclosure_custom ? '' : 'style="display:none;"'; ?>>
			<th><label for="spc_disclosure">Custom disclosure</label></th>
			<td>
				<input type="text" name="spc_disclosure" id="spc_disclosure" class="large-text" value="<?php echo esc_attr( $disclosure ); ?>">
				<p class="description">Shown instead of the default on this card. Leave blank to show no disclosure on this card.</p>
			</td>
		</tr>
		<tr>
			<th><label for="spc_layout">Layout</label></th>
			<td><?php spc_select_with_default( 'spc_layout', spc_layouts(), $layout, spc_pick( array( $o['layout'] ), spc_layouts() ) ); ?></td>
		</tr>
		<tr>
			<th><label for="spc_align">Text alignment</label></th>
			<td>
				<?php spc_select_with_default( 'spc_align', spc_aligns(), $align, spc_pick( array( $o['align'] ), spc_aligns() ) ); ?>
				<p class="description">If you choose an alignment here it applies to the name, description, disclosure and button on this card, overriding the separate alignment settings.</p>
			</td>
		</tr>
		<tr>
			<th><label for="spc_size">Image size</label></th>
			<td><?php spc_select_with_default( 'spc_size', spc_image_sizes(), $size, spc_pick( array( $o['image_size'] ), spc_image_sizes() ) ); ?></td>
		</tr>
		<tr>
			<th><label for="spc_width_value">Card width</label></th>
			<td>
				<input type="number" name="spc_width_value" id="spc_width_value" min="10" max="2000" class="small-text" value="<?php echo esc_attr( $width_val ); ?>">
				<select name="spc_width_unit">
					<option value="%" <?php selected( $width_unit, '%' ); ?>>%</option>
					<option value="px" <?php selected( $width_unit, 'px' ); ?>>px</option>
				</select>
				<p class="description">Leave empty to use the default (<?php echo esc_html( $o['card_width'] ); ?>).</p>
			</td>
		</tr>
	</table>
	<?php
}

/* Saves a select value, storing '' when it is not a valid option ("use default"). */
function spc_clean_choice( $key, $allowed ) {
	// Nonce is verified in spc_save_card() before this is called.
	$v = isset( $_POST[ $key ] ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return isset( $allowed[ $v ] ) ? $v : '';
}

add_action( 'save_post_spc_card', 'spc_save_card' );
function spc_save_card( $post_id ) {
	if ( ! isset( $_POST['spc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['spc_nonce'] ) ), 'spc_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	update_post_meta( $post_id, '_spc_image_id', isset( $_POST['spc_image_id'] ) ? absint( $_POST['spc_image_id'] ) : 0 );
	update_post_meta( $post_id, '_spc_text', isset( $_POST['spc_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['spc_text'] ) ) : '' );
	update_post_meta( $post_id, '_spc_url', isset( $_POST['spc_url'] ) ? esc_url_raw( wp_unslash( $_POST['spc_url'] ) ) : '' );
	update_post_meta( $post_id, '_spc_button', isset( $_POST['spc_button'] ) ? sanitize_text_field( wp_unslash( $_POST['spc_button'] ) ) : '' );

	$color = isset( $_POST['spc_button_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['spc_button_color'] ) ) : '';
	update_post_meta( $post_id, '_spc_button_color', $color ? $color : '' );

	// Disclosure: ticked = use default; unticked = use this card's own text (which may be blank).
	$use_default = isset( $_POST['spc_disclosure_default'] );
	update_post_meta( $post_id, '_spc_disclosure_custom', $use_default ? '' : '1' );
	update_post_meta( $post_id, '_spc_disclosure', isset( $_POST['spc_disclosure'] ) ? sanitize_text_field( wp_unslash( $_POST['spc_disclosure'] ) ) : '' );

	update_post_meta( $post_id, '_spc_layout', spc_clean_choice( 'spc_layout', spc_layouts() ) );
	update_post_meta( $post_id, '_spc_align', spc_clean_choice( 'spc_align', spc_aligns() ) );
	update_post_meta( $post_id, '_spc_size', spc_clean_choice( 'spc_size', spc_image_sizes() ) );

	// Width: empty number = use default.
	$w_val  = isset( $_POST['spc_width_value'] ) ? absint( $_POST['spc_width_value'] ) : 0;
	$w_unit = ( isset( $_POST['spc_width_unit'] ) && 'px' === $_POST['spc_width_unit'] ) ? 'px' : '%';
	update_post_meta( $post_id, '_spc_width', $w_val ? spc_clamp_width( $w_val, $w_unit ) : '' );
}

add_action( 'admin_enqueue_scripts', 'spc_admin_assets' );
function spc_admin_assets( $hook ) {
	$is_card_edit = in_array( $hook, array( 'post.php', 'post-new.php' ), true );
	$is_settings  = ( 'spc_card_page_spc-settings' === $hook );

	if ( $is_card_edit ) {
		$screen = get_current_screen();
		if ( ! $screen || 'spc_card' !== $screen->post_type ) {
			return;
		}
		wp_enqueue_media();
	} elseif ( ! $is_settings ) {
		return;
	}

	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'spc-admin', SPC_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), SPC_VERSION, true );
}

/* Shortcode column in the list table */
add_filter( 'manage_spc_card_posts_columns', 'spc_columns' );
function spc_columns( $cols ) {
	$cols['spc_shortcode'] = 'Shortcode';
	return $cols;
}

add_action( 'manage_spc_card_posts_custom_column', 'spc_column_content', 10, 2 );
function spc_column_content( $col, $post_id ) {
	if ( 'spc_shortcode' === $col ) {
		echo '<code>' . esc_html( '[simple_product_card id="' . $post_id . '"]' ) . '</code>';
	}
}

/* -------------------------------------------------------------------------
 * Settings page
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', 'spc_settings_menu' );
function spc_settings_menu() {
	add_submenu_page( 'edit.php?post_type=spc_card', 'Product Card Settings', 'Settings', 'manage_options', 'spc-settings', 'spc_settings_page' );
}

add_action( 'admin_init', 'spc_register_settings' );
function spc_register_settings() {
	register_setting(
		'spc_settings_group',
		'spc_options',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'spc_sanitize_options',
		)
	);
}

function spc_clean_color( $in, $key, $fallback, $allow_empty = false ) {
	if ( ! isset( $in[ $key ] ) ) {
		return $fallback;
	}
	$v = trim( (string) $in[ $key ] );
	if ( '' === $v ) {
		return $allow_empty ? '' : $fallback;
	}
	$hex = sanitize_hex_color( $v );
	return $hex ? $hex : $fallback;
}

function spc_clean_number( $in, $key, $fallback, $min, $max ) {
	$n = isset( $in[ $key ] ) ? absint( $in[ $key ] ) : 0;
	if ( 0 === $n ) {
		return $fallback;
	}
	return max( $min, min( $max, $n ) );
}

function spc_sanitize_options( $in ) {
	$d = spc_defaults();
	if ( ! is_array( $in ) ) {
		$in = array();
	}

	$button_text = isset( $in['button_text'] ) ? sanitize_text_field( $in['button_text'] ) : '';

	$w_val  = isset( $in['card_width_value'] ) ? absint( $in['card_width_value'] ) : 0;
	$w_unit = ( isset( $in['card_width_unit'] ) && 'px' === $in['card_width_unit'] ) ? 'px' : '%';

	return array(
		'button_text'       => '' !== $button_text ? $button_text : $d['button_text'],
		'button_color'      => spc_clean_color( $in, 'button_color', $d['button_color'] ),
		'button_text_color' => spc_clean_color( $in, 'button_text_color', $d['button_text_color'] ),
		'border_color'      => spc_clean_color( $in, 'border_color', $d['border_color'], true ), // empty = no border
		'shadow'            => ( isset( $in['shadow'] ) && isset( spc_shadows()[ $in['shadow'] ] ) ) ? $in['shadow'] : $d['shadow'],
		'title_align'       => ( isset( $in['title_align'] ) && isset( spc_aligns()[ $in['title_align'] ] ) ) ? $in['title_align'] : '',
		'title_size'        => spc_clean_number( $in, 'title_size', $d['title_size'], 10, 80 ),
		'title_color'       => spc_clean_color( $in, 'title_color', '', true ), // empty = theme colour
		'text_align'        => ( isset( $in['text_align'] ) && isset( spc_aligns()[ $in['text_align'] ] ) ) ? $in['text_align'] : '',
		'text_size'         => spc_clean_number( $in, 'text_size', $d['text_size'], 10, 40 ),
		'text_color'        => spc_clean_color( $in, 'text_color', '', true ),
		'disclosure_align'  => ( isset( $in['disclosure_align'] ) && isset( spc_aligns()[ $in['disclosure_align'] ] ) ) ? $in['disclosure_align'] : '',
		'disclosure_size'   => spc_clean_number( $in, 'disclosure_size', $d['disclosure_size'], 8, 30 ),
		'disclosure_color'  => spc_clean_color( $in, 'disclosure_color', '', true ),
		'layout'            => ( isset( $in['layout'] ) && isset( spc_layouts()[ $in['layout'] ] ) ) ? $in['layout'] : $d['layout'],
		'align'             => ( isset( $in['align'] ) && isset( spc_aligns()[ $in['align'] ] ) ) ? $in['align'] : $d['align'],
		'image_size'        => ( isset( $in['image_size'] ) && isset( spc_image_sizes()[ $in['image_size'] ] ) ) ? $in['image_size'] : $d['image_size'],
		'card_width'        => $w_val ? spc_clamp_width( $w_val, $w_unit ) : $d['card_width'],
		'display'           => ( isset( $in['display'] ) && isset( spc_displays()[ $in['display'] ] ) ) ? $in['display'] : $d['display'],
		'position'          => ( isset( $in['position'] ) && isset( spc_aligns()[ $in['position'] ] ) ) ? $in['position'] : $d['position'],
		'disclosure'        => isset( $in['disclosure'] ) ? sanitize_text_field( $in['disclosure'] ) : '',
	);
}

function spc_settings_select( $name, $options, $current ) {
	printf( '<select name="spc_options[%s]">', esc_attr( $name ) );
	foreach ( $options as $key => $label ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $current, $key, false ), esc_html( $label ) );
	}
	echo '</select>';
}

function spc_settings_select_inherit( $name, $options, $current, $inherit_label ) {
	printf( '<select name="spc_options[%s]">', esc_attr( $name ) );
	printf( '<option value="" %s>%s</option>', selected( $current, '', false ), esc_html( $inherit_label ) );
	foreach ( $options as $key => $label ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $current, $key, false ), esc_html( $label ) );
	}
	echo '</select>';
}

function spc_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o = spc_options();
	$d = spc_defaults();
	list( $width_val, $width_unit ) = spc_split_width( $o['card_width'] );
	?>
	<div class="wrap">
		<h1>Product Card Settings</h1>
		<p>These are the defaults for every card. Layout, alignment, image size, width, button text, button colour and disclosure text can be overridden on each card, and several of them in the shortcode too. If a card (or shortcode) sets its own text alignment, that applies to all text on the card and wins over the separate alignment settings below.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'spc_settings_group' ); ?>

			<h2 class="title">Product name</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><label>Alignment</label></th>
					<td><?php spc_settings_select_inherit( 'title_align', spc_aligns(), $o['title_align'], 'Same as default text alignment' ); ?></td>
				</tr>
				<tr>
					<th><label for="spc_title_size">Size</label></th>
					<td><input type="number" id="spc_title_size" name="spc_options[title_size]" min="10" max="80" value="<?php echo esc_attr( $o['title_size'] ); ?>"> px</td>
				</tr>
				<tr>
					<th><label for="spc_title_color">Colour</label></th>
					<td>
						<input type="text" id="spc_title_color" name="spc_options[title_color]" class="spc-color-field" value="<?php echo esc_attr( $o['title_color'] ); ?>">
						<p class="description">Leave empty to use your theme's colour.</p>
					</td>
				</tr>
			</table>

			<h2 class="title">Description</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><label>Alignment</label></th>
					<td><?php spc_settings_select_inherit( 'text_align', spc_aligns(), $o['text_align'], 'Same as default text alignment' ); ?></td>
				</tr>
				<tr>
					<th><label for="spc_text_size">Size</label></th>
					<td><input type="number" id="spc_text_size" name="spc_options[text_size]" min="10" max="40" value="<?php echo esc_attr( $o['text_size'] ); ?>"> px</td>
				</tr>
				<tr>
					<th><label for="spc_text_color">Colour</label></th>
					<td>
						<input type="text" id="spc_text_color" name="spc_options[text_color]" class="spc-color-field" value="<?php echo esc_attr( $o['text_color'] ); ?>">
						<p class="description">Leave empty to use your theme's colour.</p>
					</td>
				</tr>
			</table>

			<h2 class="title">Disclosure</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="spc_disclosure">Default text</label></th>
					<td>
						<input type="text" id="spc_disclosure" name="spc_options[disclosure]" class="large-text" value="<?php echo esc_attr( $o['disclosure'] ); ?>">
						<p class="description">Optional small text shown at the bottom of each card, e.g. "As an Amazon Associate I earn from qualifying purchases." Check Amazon's current requirements for the wording you need. Each card can override this.</p>
					</td>
				</tr>
				<tr>
					<th><label>Alignment</label></th>
					<td><?php spc_settings_select_inherit( 'disclosure_align', spc_aligns(), $o['disclosure_align'], 'Same as default text alignment' ); ?></td>
				</tr>
				<tr>
					<th><label for="spc_disclosure_size">Size</label></th>
					<td><input type="number" id="spc_disclosure_size" name="spc_options[disclosure_size]" min="8" max="30" value="<?php echo esc_attr( $o['disclosure_size'] ); ?>"> px</td>
				</tr>
				<tr>
					<th><label for="spc_disclosure_color">Colour</label></th>
					<td>
						<input type="text" id="spc_disclosure_color" name="spc_options[disclosure_color]" class="spc-color-field" value="<?php echo esc_attr( $o['disclosure_color'] ); ?>">
						<p class="description">Leave empty to use your theme's colour, slightly faded.</p>
					</td>
				</tr>
			</table>

			<h2 class="title">Button</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="spc_button_text">Button text</label></th>
					<td><input type="text" id="spc_button_text" name="spc_options[button_text]" class="regular-text" value="<?php echo esc_attr( $o['button_text'] ); ?>"></td>
				</tr>
				<tr>
					<th><label for="spc_button_color">Button colour</label></th>
					<td><input type="text" id="spc_button_color" name="spc_options[button_color]" class="spc-color-field" data-default-color="<?php echo esc_attr( $d['button_color'] ); ?>" value="<?php echo esc_attr( $o['button_color'] ); ?>"></td>
				</tr>
				<tr>
					<th><label for="spc_button_text_color">Button text colour</label></th>
					<td>
						<input type="text" id="spc_button_text_color" name="spc_options[button_text_color]" class="spc-color-field" data-default-color="<?php echo esc_attr( $d['button_text_color'] ); ?>" value="<?php echo esc_attr( $o['button_text_color'] ); ?>">
						<p class="description">The button is aligned to match the default text alignment (or the card's own alignment).</p>
					</td>
				</tr>
			</table>

			<h2 class="title">Card appearance</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="spc_border_color">Border colour</label></th>
					<td>
						<input type="text" id="spc_border_color" name="spc_options[border_color]" class="spc-color-field" data-default-color="<?php echo esc_attr( $d['border_color'] ); ?>" value="<?php echo esc_attr( $o['border_color'] ); ?>">
						<p class="description">Clear the colour to remove the border.</p>
					</td>
				</tr>
				<tr>
					<th><label>Card shadow</label></th>
					<td><?php spc_settings_select( 'shadow', spc_shadows(), $o['shadow'] ); ?></td>
				</tr>
			</table>

			<h2 class="title">Width and placement</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="spc_card_width_value">Default card width</label></th>
					<td>
						<input type="number" id="spc_card_width_value" name="spc_options[card_width_value]" min="10" max="2000" class="small-text" value="<?php echo esc_attr( $width_val ); ?>">
						<select name="spc_options[card_width_unit]">
							<option value="%" <?php selected( $width_unit, '%' ); ?>>%</option>
							<option value="px" <?php selected( $width_unit, 'px' ); ?>>px</option>
						</select>
						<p class="description">Percentages are of the available content width (10–100%). Pixels can be 150–2000. Cards never grow wider than their container.</p>
					</td>
				</tr>
				<tr>
					<th><label>Display</label></th>
					<td>
						<?php spc_settings_select( 'display', spc_displays(), $o['display'] ); ?>
						<p class="description">Inline places cards next to each other when they fit, so set a card width below 50% (e.g. 45%) for two per row. Cards on separate lines of your post are placed inline too.</p>
					</td>
				</tr>
				<tr>
					<th><label>Card position (stacked only)</label></th>
					<td>
						<?php spc_settings_select( 'position', spc_aligns(), $o['position'] ); ?>
						<p class="description">Where a card narrower than the page sits: left, centre or right.</p>
					</td>
				</tr>
			</table>

			<h2 class="title">Defaults</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><label>Default layout</label></th>
					<td><?php spc_settings_select( 'layout', spc_layouts(), $o['layout'] ); ?></td>
				</tr>
				<tr>
					<th><label>Default text alignment</label></th>
					<td>
						<?php spc_settings_select( 'align', spc_aligns(), $o['align'] ); ?>
						<p class="description">Used for the name, description, disclosure and button unless you set a separate alignment above.</p>
					</td>
				</tr>
				<tr>
					<th><label>Default image size</label></th>
					<td><?php spc_settings_select( 'image_size', spc_image_sizes(), $o['image_size'] ); ?></td>
				</tr>
			</table>

			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Shortcode
 * ---------------------------------------------------------------------- */

add_shortcode( 'simple_product_card', 'spc_shortcode' );
function spc_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'id'           => 0,
			'layout'       => '',
			'align'        => '',
			'size'         => '',
			'width'        => '',
			'button_text'  => '',
			'button_color' => '',
		),
		$atts,
		'simple_product_card'
	);

	$post = get_post( absint( $atts['id'] ) );
	if ( ! $post || 'spc_card' !== $post->post_type || 'publish' !== $post->post_status ) {
		return '';
	}

	$o        = spc_options();
	$image_id = (int) get_post_meta( $post->ID, '_spc_image_id', true );
	$text     = get_post_meta( $post->ID, '_spc_text', true );
	$url      = get_post_meta( $post->ID, '_spc_url', true );
	$title    = get_the_title( $post );

	// Priority: shortcode > card > global.
	$layout = spc_pick( array( $atts['layout'], get_post_meta( $post->ID, '_spc_layout', true ), $o['layout'] ), spc_layouts() );
	$align  = spc_pick( array( $atts['align'], get_post_meta( $post->ID, '_spc_align', true ), $o['align'] ), spc_aligns() );
	$size   = spc_pick( array( $atts['size'], get_post_meta( $post->ID, '_spc_size', true ), $o['image_size'] ), spc_image_sizes() );

	// Alignment: a card/shortcode alignment applies to all text; otherwise each element uses its own setting, then the default.
	$forced_align    = spc_first_valid( array( $atts['align'], get_post_meta( $post->ID, '_spc_align', true ) ), spc_aligns() );
	$title_align     = '' !== $forced_align ? $forced_align : spc_pick( array( $o['title_align'], $o['align'] ), spc_aligns() );
	$text_align      = '' !== $forced_align ? $forced_align : spc_pick( array( $o['text_align'], $o['align'] ), spc_aligns() );
	$disclosure_algn = '' !== $forced_align ? $forced_align : spc_pick( array( $o['disclosure_align'], $o['align'] ), spc_aligns() );

	$display  = spc_pick( array( $o['display'] ), spc_displays() );
	$position = spc_pick( array( $o['position'] ), spc_aligns() );

	$width = '';
	foreach ( array( spc_parse_width( $atts['width'] ), spc_parse_width( get_post_meta( $post->ID, '_spc_width', true ) ), spc_parse_width( $o['card_width'] ) ) as $candidate ) {
		if ( '' !== $candidate ) {
			$width = $candidate;
			break;
		}
	}
	if ( '' === $width ) {
		$width = '100%';
	}

	$button = '';
	foreach ( array( sanitize_text_field( $atts['button_text'] ), get_post_meta( $post->ID, '_spc_button', true ), $o['button_text'] ) as $candidate ) {
		if ( '' !== trim( (string) $candidate ) ) {
			$button = $candidate;
			break;
		}
	}

	$btn_color = '';
	foreach ( array( sanitize_hex_color( $atts['button_color'] ), get_post_meta( $post->ID, '_spc_button_color', true ), $o['button_color'] ) as $candidate ) {
		if ( $candidate ) {
			$btn_color = $candidate;
			break;
		}
	}

	// Disclosure: the card's own text if it overrides the default (may be blank), otherwise the global text.
	$disclosure = $o['disclosure'];
	if ( '1' === get_post_meta( $post->ID, '_spc_disclosure_custom', true ) ) {
		$disclosure = get_post_meta( $post->ID, '_spc_disclosure', true );
	}

	$vars = array(
		'--spc-title-align' => $title_align,
		'--spc-text-align'  => $text_align,
		'--spc-disc-align'  => $disclosure_algn,
		'--spc-btn-align'   => $align,
		'--spc-disc-size'   => absint( $o['disclosure_size'] ) . 'px',
		'--spc-btn-bg'     => $btn_color,
		'--spc-btn-text'   => $o['button_text_color'],
		'--spc-border'     => $o['border_color'] ? $o['border_color'] : 'transparent',
		'--spc-shadow'     => spc_shadow_css( $o['shadow'] ),
		'--spc-title-size' => absint( $o['title_size'] ) . 'px',
		'--spc-text-size'  => absint( $o['text_size'] ) . 'px',
		'--spc-width'      => $width,
	);
	if ( $o['title_color'] ) {
		$vars['--spc-title-color'] = $o['title_color'];
	}
	if ( $o['text_color'] ) {
		$vars['--spc-text-color'] = $o['text_color'];
	}
	if ( $o['disclosure_color'] ) {
		$vars['--spc-disc-color']   = $o['disclosure_color'];
		$vars['--spc-disc-opacity'] = '1';
	}
	$style = '';
	foreach ( $vars as $k => $v ) {
		$style .= $k . ':' . $v . ';';
	}

	wp_enqueue_style( 'spc-style' );

	$link_attrs = $url ? sprintf( 'href="%s" target="_blank" rel="sponsored nofollow noopener"', esc_url( $url ) ) : '';
	$classes    = 'spc-card spc-layout-' . $layout . ' spc-align-' . $align . ' spc-size-' . $size . ' spc-display-' . $display . ' spc-pos-' . $position . ( $image_id ? '' : ' spc-no-image' );

	ob_start();
	?>
	<div class="<?php echo esc_attr( $classes ); ?>" style="<?php echo esc_attr( $style ); ?>">
		<div class="spc-inner">
			<?php if ( $image_id ) : ?>
				<div class="spc-media">
					<?php
					$alt = trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) );
					$alt = $alt ? $alt : $title;
					$img = wp_get_attachment_image( $image_id, spc_wp_size( $size ), false, array( 'class' => 'spc-img', 'alt' => $alt ) );
					if ( $url ) {
						echo '<a ' . $link_attrs . ' tabindex="-1" aria-hidden="true">' . $img . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
					} else {
						echo $img; // phpcs:ignore WordPress.Security.EscapeOutput
					}
					?>
				</div>
			<?php endif; ?>
			<div class="spc-body">
				<h3 class="spc-title"><?php echo esc_html( $title ); ?></h3>
				<?php if ( $text ) : ?>
					<div class="spc-text"><?php echo wp_kses_post( wpautop( esc_html( $text ) ) ); ?></div>
				<?php endif; ?>
				<?php if ( $url ) : ?>
					<div class="spc-button-wrap"><a class="spc-button" <?php echo $link_attrs; // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $button ); ?></a></div>
				<?php endif; ?>
			</div>
		</div>
		<?php if ( $url && '' !== trim( (string) $disclosure ) ) : ?>
			<p class="spc-disclosure"><?php echo esc_html( $disclosure ); ?></p>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}
