<?php
/**
 * Bulk page UI and submission handling.
 *
 * @package Multirow_Product_Creator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MRPROD_Bulk {
	public static function init() {
		add_action( 'admin_post_mrprod_create_products', array( __CLASS__, 'handle_create_products' ) );
	}

	public static function get_js_row_template() {
		$template = array(
			'product_name'      => '',
			'sku'               => '',
			'regular_price'     => '',
			'sale_price'        => '',
			'stock_quantity'    => '',
			'stock_status'      => 'instock',
			'category'          => '',
			'tags'              => '',
			'short_description' => '',
			'full_description'  => '',
			'product_type'      => 'simple',
			'attributes'        => '',
			'attribute_values'  => '',
			'variation_attributes' => '',
		);

		return $template;
	}

	public static function handle_create_products() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'multirow-product-creator' ) );
		}

		check_admin_referer( 'mrprod_create_products_action', 'mrprod_create_products_nonce' );

		$mode = isset( $_POST['mrprod_input_mode'] ) ? sanitize_key( wp_unslash( $_POST['mrprod_input_mode'] ) ) : 'table';
		$rows = array();

		if ( 'json' === $mode ) {
			$json = isset( $_POST['mrprod_json_input'] ) && is_string( $_POST['mrprod_json_input'] ) ? wp_unslash( $_POST['mrprod_json_input'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Decode first, then sanitize each product row.
			$data = json_decode( $json, true );
			if ( ! is_array( $data ) ) {
				self::redirect_with_payload(
					array(
						'mrprod_error' => __( 'Invalid JSON payload.', 'multirow-product-creator' ),
					)
				);
			}
			$rows = $data;
		} else {
			$rows = isset( $_POST['mrprod_rows'] ) ? wp_unslash( $_POST['mrprod_rows'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The processor sanitizes each product row.
			$rows = is_array( $rows ) ? $rows : array();
		}

		$results = MRPROD_Processor::create_products( $rows );

		self::redirect_with_payload(
			array(
				'mrprod_success_count' => $results['success_count'],
				'mrprod_failures'      => rawurlencode( wp_json_encode( $results['failures'] ) ),
			)
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'multirow-product-creator' ) );
		}

		$templates = MRPROD_Templates::get_templates();
		$preload   = self::get_preloaded_rows();
		?>
		<div class="wrap mrprod-wrap">
			<h1><?php echo esc_html__( 'Multirow Product Creator', 'multirow-product-creator' ); ?></h1>

			<?php self::render_notices(); MRPROD_Templates::render_notices(); ?>

			<div class="mrprod-top-actions">
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
					<input type="hidden" name="page" value="mrprod-bulk-add" />
					<label for="mrprod_template_id"><strong><?php echo esc_html__( 'Load Template:', 'multirow-product-creator' ); ?></strong></label>
					<select name="template_id" id="mrprod_template_id">
						<option value=""><?php echo esc_html__( 'Select template', 'multirow-product-creator' ); ?></option>
						<?php foreach ( $templates as $template ) : ?>
							<option value="<?php echo esc_attr( $template['id'] ); ?>"><?php echo esc_html( $template['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<button class="button" type="submit"><?php echo esc_html__( 'Load', 'multirow-product-creator' ); ?></button>
				</form>
			</div>

			<div class="mrprod-mode-switch">
				<button type="button" class="button button-primary" data-mrprod-mode="table"><?php echo esc_html__( 'Table Input Mode', 'multirow-product-creator' ); ?></button>
				<button type="button" class="button" data-mrprod-mode="json"><?php echo esc_html__( 'JSON Paste Mode', 'multirow-product-creator' ); ?></button>
			</div>

			<form id="mrprod-main-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mrprod_create_products" />
				<input type="hidden" name="mrprod_input_mode" id="mrprod_input_mode" value="table" />
				<?php wp_nonce_field( 'mrprod_create_products_action', 'mrprod_create_products_nonce' ); ?>

				<div id="mrprod-table-mode" class="mrprod-mode-section is-active">
					<div class="mrprod-table-wrap">
						<table class="widefat mrprod-table" id="mrprod-products-table">
							<thead>
								<tr>
									<th><?php echo esc_html__( 'Product Name*', 'multirow-product-creator' ); ?></th>
									<th><?php echo esc_html__( 'SKU', 'multirow-product-creator' ); ?></th>
									<th><?php echo esc_html__( 'Regular Price*', 'multirow-product-creator' ); ?></th>
									<th><?php echo esc_html__( 'Sale Price', 'multirow-product-creator' ); ?></th>
									<th><?php echo esc_html__( 'Stock Quantity', 'multirow-product-creator' ); ?></th>
									<th><?php echo esc_html__( 'Stock Status', 'multirow-product-creator' ); ?></th>
									<th><?php echo esc_html__( 'Category', 'multirow-product-creator' ); ?></th>
									<th><?php echo esc_html__( 'Tags', 'multirow-product-creator' ); ?></th>
									<th><?php echo esc_html__( 'Short Description', 'multirow-product-creator' ); ?></th>
									<th><?php echo esc_html__( 'Full Description', 'multirow-product-creator' ); ?></th>
									<th><?php echo esc_html__( 'Product Type', 'multirow-product-creator' ); ?></th>
									<th><?php echo esc_html__( 'Attributes', 'multirow-product-creator' ); ?></th>
									<th><?php echo esc_html__( 'Attribute Values', 'multirow-product-creator' ); ?></th>
									<th><?php echo esc_html__( 'Use In Variations', 'multirow-product-creator' ); ?></th>
									<th><?php echo esc_html__( 'Actions', 'multirow-product-creator' ); ?></th>
								</tr>
							</thead>
							<tbody id="mrprod-table-body"></tbody>
						</table>
					</div>
					<p>
						<button type="button" class="button" id="mrprod-add-row"><?php echo esc_html__( 'Add Row', 'multirow-product-creator' ); ?></button>
					</p>
				</div>

				<div id="mrprod-json-mode" class="mrprod-mode-section">
					<p>
						<label for="mrprod_json_input"><strong><?php echo esc_html__( 'Paste JSON Array of Products', 'multirow-product-creator' ); ?></strong></label>
					</p>
					<textarea id="mrprod_json_input" name="mrprod_json_input" rows="12" class="large-text code" placeholder='[{"product_name":"Example","regular_price":"19.99"}]'></textarea>
					<p>
						<button type="button" class="button" id="mrprod-validate-json"><?php echo esc_html__( 'Validate & Preview JSON', 'multirow-product-creator' ); ?></button>
					</p>
					<div id="mrprod-json-preview"></div>
				</div>

				<p>
					<button type="submit" class="button button-primary button-large"><?php echo esc_html__( 'Create Products', 'multirow-product-creator' ); ?></button>
				</p>
			</form>

			<hr />

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="mrprod-save-template-form">
				<input type="hidden" name="action" value="mrprod_save_template" />
				<?php wp_nonce_field( 'mrprod_save_template_action', 'mrprod_save_template_nonce' ); ?>
				<h2><?php echo esc_html__( 'Save Current Configuration as Template', 'multirow-product-creator' ); ?></h2>
				<p>
					<input type="text" name="template_name" id="mrprod_template_name" class="regular-text" placeholder="<?php echo esc_attr__( 'Template name', 'multirow-product-creator' ); ?>" required />
				</p>
				<input type="hidden" name="template_json" id="mrprod_template_json" value="<?php echo esc_attr( wp_json_encode( $preload ) ); ?>" />
				<p>
					<button type="submit" class="button"><?php echo esc_html__( 'Save Template', 'multirow-product-creator' ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}

	public static function get_preloaded_rows() {
		$template_id = isset( $_GET['template_id'] ) ? absint( $_GET['template_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $template_id <= 0 ) {
			return array( self::get_js_row_template() );
		}

		$template = MRPROD_Templates::get_template_by_id( $template_id );
		if ( ! $template || empty( $template['template_json'] ) ) {
			return array( self::get_js_row_template() );
		}

		$rows = json_decode( $template['template_json'], true );
		if ( ! is_array( $rows ) || empty( $rows ) ) {
			return array( self::get_js_row_template() );
		}

		$out = array();
		foreach ( $rows as $row ) {
			$out[] = mrprod_sanitize_product_row( $row );
		}

		return $out;
	}

	private static function render_notices() {
		$success_count = isset( $_GET['mrprod_success_count'] ) ? absint( $_GET['mrprod_success_count'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error         = isset( $_GET['mrprod_error'] ) ? sanitize_text_field( wp_unslash( $_GET['mrprod_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$failures_raw  = isset( $_GET['mrprod_failures'] ) && is_string( $_GET['mrprod_failures'] ) ? wp_unslash( $_GET['mrprod_failures'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only notice. Its decoded fields are sanitized below.
		$failures      = array();

		if ( '' !== $failures_raw ) {
			$decoded = json_decode( $failures_raw, true );
			if ( is_array( $decoded ) ) {
				$failures = $decoded;
			}
		}

		if ( null !== $success_count ) {
			echo '<div class="notice notice-success"><p>';
			/* translators: %d: Number of products created. */
			echo esc_html( sprintf( __( 'Products created successfully: %d', 'multirow-product-creator' ), $success_count ) );
			echo '</p></div>';
		}

		if ( '' !== $error ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
		}

		if ( ! empty( $failures ) ) {
			echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Failed Rows:', 'multirow-product-creator' ) . '</strong></p><ul>';
			foreach ( $failures as $failure ) {
				$row    = isset( $failure['row'] ) ? absint( $failure['row'] ) : 0;
				$reason = isset( $failure['reason'] ) ? sanitize_text_field( $failure['reason'] ) : '';
				/* translators: %1$d: Import row number. %2$s: Failure reason. */
				echo '<li>' . esc_html( sprintf( __( 'Row %1$d: %2$s', 'multirow-product-creator' ), $row, $reason ) ) . '</li>';
			}
			echo '</ul></div>';
		}
	}

	private static function redirect_with_payload( $args ) {
		$url = add_query_arg(
			array_merge(
				array( 'page' => 'mrprod-bulk-add' ),
				$args
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $url );
		exit;
	}
}
