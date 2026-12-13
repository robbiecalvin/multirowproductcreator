<?php
/**
 * Admin menu and page routing.
 *
 * @package Multirow_Product_Creator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MRPROD_Admin {
	private static $bulk_hook;
	private static $page_hooks = array();

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	public static function register_menu() {
		$capability = 'manage_woocommerce';

		self::$bulk_hook = add_menu_page(
			esc_html__( 'Multirow Product Creator', 'multirow-product-creator' ),
			esc_html__( 'Multirow Product Creator', 'multirow-product-creator' ),
			$capability,
			'mrprod-bulk-add',
			array( 'MRPROD_Bulk', 'render_page' ),
			'dashicons-database-add',
			56
		);

		add_submenu_page(
			'mrprod-bulk-add',
			esc_html__( 'Bulk Add', 'multirow-product-creator' ),
			esc_html__( 'Bulk Add', 'multirow-product-creator' ),
			$capability,
			'mrprod-bulk-add',
			array( 'MRPROD_Bulk', 'render_page' )
		);

		self::$page_hooks[] = add_submenu_page(
			'mrprod-bulk-add',
			esc_html__( 'Templates', 'multirow-product-creator' ),
			esc_html__( 'Templates', 'multirow-product-creator' ),
			$capability,
			'mrprod-templates',
			array( 'MRPROD_Templates', 'render_page' )
		);

		self::$page_hooks[] = add_submenu_page(
			'mrprod-bulk-add',
			esc_html__( 'Settings', 'multirow-product-creator' ),
			esc_html__( 'Settings', 'multirow-product-creator' ),
			$capability,
			'mrprod-settings',
			array( 'MRPROD_Settings', 'render_page' )
		);
	}

	public static function enqueue_assets( $hook ) {
		if ( self::$bulk_hook !== $hook && ! in_array( $hook, self::$page_hooks, true ) ) {
			return;
		}

		wp_enqueue_style(
			'mrprod-admin',
			MRPROD_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			MRPROD_PLUGIN_VERSION
		);

		wp_enqueue_script(
			'mrprod-admin',
			MRPROD_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			MRPROD_PLUGIN_VERSION,
			true
		);

		wp_add_inline_script(
			'mrprod-admin',
			'window.mrprodAdmin = ' . wp_json_encode(
				array(
					'rowTemplate'   => MRPROD_Bulk::get_js_row_template(),
					'preloadedRows' => self::$bulk_hook === $hook ? MRPROD_Bulk::get_preloaded_rows() : array(),
					'confirmDelete' => __( 'Delete this template?', 'multirow-product-creator' ),
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
			) . ';',
			'before'
		);
	}
}
