<?php
/**
 * Templates CRUD.
 *
 * @package Multirow_Product_Creator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MRPROD_Templates {
	public static function init() {
		add_action( 'admin_post_mrprod_save_template', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_mrprod_delete_template', array( __CLASS__, 'handle_delete' ) );
	}

	public static function get_templates() {
		global $wpdb;
		$table = mrprod_get_table_name();

		// Read the current template list from the plugin's custom table.
		return $wpdb->get_results( $wpdb->prepare( 'SELECT id, name, template_json, created_at FROM %i ORDER BY created_at DESC', $table ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function get_template_by_id( $id ) {
		global $wpdb;
		$table = mrprod_get_table_name();

		// Read the current template from the plugin's custom table.
		return $wpdb->get_row( $wpdb->prepare( 'SELECT id, name, template_json, created_at FROM %i WHERE id = %d', $table, $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'multirow-product-creator' ) );
		}

		check_admin_referer( 'mrprod_save_template_action', 'mrprod_save_template_nonce' );

		$name         = sanitize_text_field( isset( $_POST['template_name'] ) ? wp_unslash( $_POST['template_name'] ) : '' );
		$template_raw = isset( $_POST['template_json'] ) && is_string( $_POST['template_json'] ) ? wp_unslash( $_POST['template_json'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Decode first, then sanitize each product row.
		$template     = json_decode( $template_raw, true );

		if ( '' === $name ) {
			self::redirect_with_message( 'mrprod-bulk-add', 'mrprod_template_error', __( 'Template name is required.', 'multirow-product-creator' ) );
		}

		if ( ! is_array( $template ) ) {
			self::redirect_with_message( 'mrprod-bulk-add', 'mrprod_template_error', __( 'Template JSON is invalid.', 'multirow-product-creator' ) );
		}

		$sanitized_rows = array();
		foreach ( $template as $row ) {
			$sanitized_rows[] = mrprod_sanitize_product_row( $row );
		}

		global $wpdb;
		$table = mrprod_get_table_name();

		$inserted = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Write to the plugin's custom table.
			$table,
			array(
				'name'          => $name,
				'template_json' => wp_json_encode( $sanitized_rows ),
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s' )
		);

		if ( false === $inserted ) {
			self::redirect_with_message( 'mrprod-bulk-add', 'mrprod_template_error', __( 'Failed to save template.', 'multirow-product-creator' ) );
		}

		self::redirect_with_message( 'mrprod-bulk-add', 'mrprod_template_success', __( 'Template saved.', 'multirow-product-creator' ) );
	}

	public static function handle_delete() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'multirow-product-creator' ) );
		}

		check_admin_referer( 'mrprod_delete_template_action', 'mrprod_delete_template_nonce' );

		$id = isset( $_POST['template_id'] ) ? absint( $_POST['template_id'] ) : 0;
		if ( $id <= 0 ) {
			self::redirect_with_message( 'mrprod-templates', 'mrprod_template_error', __( 'Invalid template ID.', 'multirow-product-creator' ) );
		}

		global $wpdb;
		$table = mrprod_get_table_name();

		$deleted = $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Delete directly from the plugin's custom table.

		if ( false === $deleted ) {
			self::redirect_with_message( 'mrprod-templates', 'mrprod_template_error', __( 'Failed to delete template.', 'multirow-product-creator' ) );
		}

		self::redirect_with_message( 'mrprod-templates', 'mrprod_template_success', __( 'Template deleted.', 'multirow-product-creator' ) );
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'multirow-product-creator' ) );
		}

		$templates = self::get_templates();
		?>
		<div class="wrap mrprod-wrap">
			<h1><?php echo esc_html__( 'Multirow Product Creator Templates', 'multirow-product-creator' ); ?></h1>

			<?php self::render_notices(); ?>

			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php echo esc_html__( 'Name', 'multirow-product-creator' ); ?></th>
						<th><?php echo esc_html__( 'Created At', 'multirow-product-creator' ); ?></th>
						<th><?php echo esc_html__( 'Actions', 'multirow-product-creator' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $templates ) ) : ?>
						<tr>
							<td colspan="3"><?php echo esc_html__( 'No templates found.', 'multirow-product-creator' ); ?></td>
						</tr>
					<?php else : ?>
						<?php foreach ( $templates as $template ) : ?>
							<tr>
								<td><?php echo esc_html( $template['name'] ); ?></td>
								<td><?php echo esc_html( $template['created_at'] ); ?></td>
								<td>
									<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=mrprod-bulk-add&template_id=' . absint( $template['id'] ) ) ); ?>"><?php echo esc_html__( 'Load', 'multirow-product-creator' ); ?></a>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
										<input type="hidden" name="action" value="mrprod_delete_template" />
										<input type="hidden" name="template_id" value="<?php echo esc_attr( $template['id'] ); ?>" />
										<?php wp_nonce_field( 'mrprod_delete_template_action', 'mrprod_delete_template_nonce' ); ?>
										<button type="submit" class="button button-link-delete" data-mrprod-confirm-delete><?php echo esc_html__( 'Delete', 'multirow-product-creator' ); ?></button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function render_notices() {
		$success = isset( $_GET['mrprod_template_success'] ) ? sanitize_text_field( wp_unslash( $_GET['mrprod_template_success'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error   = isset( $_GET['mrprod_template_error'] ) ? sanitize_text_field( wp_unslash( $_GET['mrprod_template_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( '' !== $success ) {
			echo '<div class="notice notice-success"><p>' . esc_html( $success ) . '</p></div>';
		}

		if ( '' !== $error ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
		}
	}

	private static function redirect_with_message( $page, $key, $message ) {
		$url = add_query_arg(
			array(
				'page' => $page,
				$key   => $message,
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $url );
		exit;
	}
}
