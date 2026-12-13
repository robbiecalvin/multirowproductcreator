<?php
/**
 * Settings page and registration.
 *
 * @package Multirow_Product_Creator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MRPROD_Settings {
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	public static function register_settings() {
		register_setting(
			'mrprod_settings_group',
			'mrprod_settings',
			array(
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
			)
		);
	}

	public static function sanitize_settings( $settings ) {
		$settings = is_array( $settings ) ? $settings : array();

		return array(
			'default_product_status' => isset( $settings['default_product_status'] ) && in_array( $settings['default_product_status'], array( 'draft', 'publish' ), true ) ? $settings['default_product_status'] : 'draft',
			'default_category'       => sanitize_text_field( isset( $settings['default_category'] ) ? $settings['default_category'] : '' ),
			'auto_generate_sku'      => empty( $settings['auto_generate_sku'] ) ? 0 : 1,
			'auto_sku_prefix'        => sanitize_text_field( isset( $settings['auto_sku_prefix'] ) ? $settings['auto_sku_prefix'] : '' ),
			'auto_assign_image'      => empty( $settings['auto_assign_image'] ) ? 0 : 1,
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'multirow-product-creator' ) );
		}

		$settings = mrprod_get_settings();
		?>
		<div class="wrap mrprod-wrap">
			<h1><?php echo esc_html__( 'Multirow Product Creator Settings', 'multirow-product-creator' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'mrprod_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="mrprod_default_product_status"><?php echo esc_html__( 'Default Product Status', 'multirow-product-creator' ); ?></label></th>
						<td>
							<select id="mrprod_default_product_status" name="mrprod_settings[default_product_status]">
								<option value="draft" <?php selected( $settings['default_product_status'], 'draft' ); ?>><?php echo esc_html__( 'Draft', 'multirow-product-creator' ); ?></option>
								<option value="publish" <?php selected( $settings['default_product_status'], 'publish' ); ?>><?php echo esc_html__( 'Publish', 'multirow-product-creator' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mrprod_default_category"><?php echo esc_html__( 'Default Category', 'multirow-product-creator' ); ?></label></th>
						<td>
							<input type="text" id="mrprod_default_category" name="mrprod_settings[default_category]" class="regular-text" value="<?php echo esc_attr( $settings['default_category'] ); ?>" />
							<p class="description"><?php echo esc_html__( 'Used when no category is provided in a row.', 'multirow-product-creator' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mrprod_auto_generate_sku"><?php echo esc_html__( 'Auto-generate SKU', 'multirow-product-creator' ); ?></label></th>
						<td>
							<label>
								<input type="checkbox" id="mrprod_auto_generate_sku" name="mrprod_settings[auto_generate_sku]" value="1" <?php checked( $settings['auto_generate_sku'], 1 ); ?> />
								<?php echo esc_html__( 'Generate SKU when empty.', 'multirow-product-creator' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mrprod_auto_sku_prefix"><?php echo esc_html__( 'Auto SKU Prefix', 'multirow-product-creator' ); ?></label></th>
						<td>
							<input type="text" id="mrprod_auto_sku_prefix" name="mrprod_settings[auto_sku_prefix]" class="regular-text" value="<?php echo esc_attr( $settings['auto_sku_prefix'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mrprod_auto_assign_image"><?php echo esc_html__( 'Auto-assign image by product name', 'multirow-product-creator' ); ?></label></th>
						<td>
							<label>
								<input type="checkbox" id="mrprod_auto_assign_image" name="mrprod_settings[auto_assign_image]" value="1" <?php checked( $settings['auto_assign_image'], 1 ); ?> />
								<?php echo esc_html__( 'Reserved for future use. Safe to enable; no image actions are currently performed.', 'multirow-product-creator' ); ?>
							</label>
						</td>
					</tr>
				</table>
				<?php submit_button( esc_html__( 'Save Settings', 'multirow-product-creator' ) ); ?>
			</form>
		</div>
		<?php
	}
}
