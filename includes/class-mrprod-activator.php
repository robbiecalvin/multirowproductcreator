<?php
/**
 * Activation logic.
 *
 * @package Multirow_Product_Creator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MRPROD_Activator {
	public static function activate() {
		global $wpdb;

		$table_name      = mrprod_get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(255) NOT NULL,
			template_json LONGTEXT NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id)
		) {$charset_collate};";

		dbDelta( $sql );

		self::migrate_legacy_data( $table_name );

		if ( false === get_option( 'mrprod_settings', false ) ) {
			add_option(
				'mrprod_settings',
				array(
					'default_product_status' => 'draft',
					'default_category'       => '',
					'auto_generate_sku'      => 0,
					'auto_sku_prefix'        => 'MRPROD-',
					'auto_assign_image'      => 0,
				)
			);
		}
	}

	private static function migrate_legacy_data( $table_name ) {
		global $wpdb;

		if ( get_option( 'mrprod_legacy_migrated' ) ) {
			return;
		}

		$previous_table = $wpdb->prefix . 'rcbpc_templates';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$legacy_table = $previous_table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $previous_table ) ) )
			? $previous_table
			: $wpdb->prefix . 'quick_add_templates';

		// Copy the earlier edition's templates once and keep its table intact.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $legacy_table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $legacy_table ) ) ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$copied = $wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO %i (id, name, template_json, created_at) SELECT id, name, template_json, created_at FROM %i', $table_name, $legacy_table ) );
			if ( false === $copied ) {
				return;
			}
		}

		$legacy_settings = get_option( 'rcbpc_settings', get_option( 'qadd_settings' ) );
		if ( is_array( $legacy_settings ) ) {
			add_option( 'mrprod_settings', $legacy_settings );
		}

		update_option( 'mrprod_legacy_migrated', true );
	}
}
