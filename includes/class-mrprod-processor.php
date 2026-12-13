<?php
/**
 * Product validation and insert processing.
 *
 * @package Multirow_Product_Creator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MRPROD_Processor {
	public static function validate_rows( $rows ) {
		$rows = is_array( $rows ) ? $rows : array();

		$results      = array();
		$seen_skus    = array();
		$settings     = mrprod_get_settings();
		$default_cat  = $settings['default_category'];

		foreach ( $rows as $index => $row ) {
			$row    = mrprod_sanitize_product_row( $row );
			$errors = array();

			if ( '' === $row['product_name'] ) {
				$errors[] = __( 'Product Name is required.', 'multirow-product-creator' );
			}

			if ( '' === (string) $row['regular_price'] ) {
				$errors[] = __( 'Regular Price is required.', 'multirow-product-creator' );
			}

			if ( '' !== $row['sale_price'] && (float) $row['sale_price'] > (float) $row['regular_price'] ) {
				$errors[] = __( 'Sale Price cannot be greater than Regular Price.', 'multirow-product-creator' );
			}

			if ( '' !== $row['stock_quantity'] && $row['stock_quantity'] < 0 ) {
				$errors[] = __( 'Stock Quantity cannot be negative.', 'multirow-product-creator' );
			}

			if ( '' !== $row['sku'] ) {
				if ( isset( $seen_skus[ $row['sku'] ] ) ) {
					$errors[] = __( 'Duplicate SKU in submitted rows.', 'multirow-product-creator' );
				} else {
					$seen_skus[ $row['sku'] ] = true;
				}

				if ( wc_get_product_id_by_sku( $row['sku'] ) ) {
					$errors[] = __( 'SKU already exists in catalog.', 'multirow-product-creator' );
				}
			}

			if ( '' === $row['category'] && '' !== $default_cat ) {
				$row['category'] = $default_cat;
			}

			$results[] = array(
				'index'   => $index,
				'row'     => $row,
				'valid'   => empty( $errors ),
				'errors'  => $errors,
			);
		}

		return $results;
	}

	public static function create_products( $rows ) {
		global $wpdb;

		$validation = self::validate_rows( $rows );
		$settings   = mrprod_get_settings();

		$success_count = 0;
		$failures      = array();

		$transaction_started = false;
		if ( self::db_supports_transactions() ) {
			$wpdb->query( 'START TRANSACTION' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fixed transaction or storage-engine SQL without input.
			$transaction_started = true;
		}

		wp_defer_term_counting( true );
		wp_suspend_cache_invalidation( true );

		foreach ( $validation as $item ) {
			$row_num = (int) $item['index'] + 1;

			if ( ! $item['valid'] ) {
				$failures[] = array(
					'row'    => $row_num,
					'reason' => implode( ' ', $item['errors'] ),
				);
				continue;
			}

			$row = $item['row'];

			if ( '' === $row['sku'] && ! empty( $settings['auto_generate_sku'] ) ) {
				$row['sku'] = self::generate_sku( $row['product_name'], $settings['auto_sku_prefix'] );
			}

			if ( '' !== $row['sku'] && wc_get_product_id_by_sku( $row['sku'] ) ) {
				$failures[] = array(
					'row'    => $row_num,
					'reason' => __( 'Generated/provided SKU is not unique.', 'multirow-product-creator' ),
				);
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_title'   => $row['product_name'],
					'post_content' => $row['full_description'],
					'post_excerpt' => $row['short_description'],
					'post_status'  => $settings['default_product_status'],
					'post_type'    => 'product',
					'post_name'    => sanitize_title( $row['product_name'] ),
				),
				true
			);

			if ( is_wp_error( $post_id ) ) {
				$failures[] = array(
					'row'    => $row_num,
					'reason' => $post_id->get_error_message(),
				);
				continue;
			}

			update_post_meta( $post_id, '_regular_price', $row['regular_price'] );
			update_post_meta( $post_id, '_price', '' !== $row['sale_price'] ? $row['sale_price'] : $row['regular_price'] );

			if ( '' !== $row['sale_price'] ) {
				update_post_meta( $post_id, '_sale_price', $row['sale_price'] );
			} else {
				delete_post_meta( $post_id, '_sale_price' );
			}

			if ( '' !== $row['sku'] ) {
				update_post_meta( $post_id, '_sku', $row['sku'] );
			}

			$stock_qty = '' !== $row['stock_quantity'] ? (int) $row['stock_quantity'] : null;
			if ( null !== $stock_qty ) {
				update_post_meta( $post_id, '_manage_stock', 'yes' );
				wc_update_product_stock( $post_id, $stock_qty, 'set' );
			}

			update_post_meta( $post_id, '_stock_status', $row['stock_status'] );
			update_post_meta( $post_id, '_visibility', 'visible' );

			wp_set_object_terms( $post_id, $row['product_type'], 'product_type', false );

			$categories = mrprod_csv_to_array( $row['category'] );
			if ( ! empty( $categories ) ) {
				wp_set_object_terms( $post_id, $categories, 'product_cat', false );
			}

			$tags = mrprod_csv_to_array( $row['tags'] );
			if ( ! empty( $tags ) ) {
				wp_set_object_terms( $post_id, $tags, 'product_tag', false );
			}

			$product = wc_get_product( $post_id );
			if ( $product ) {
				$attributes = self::parse_attributes_from_row( $row );
				if ( ! empty( $attributes ) ) {
					$product->set_attributes( $attributes );
				}
				$product->save();
			}

			$success_count++;
		}

		if ( $transaction_started ) {
			$wpdb->query( 'COMMIT' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fixed transaction or storage-engine SQL without input.
		}

		wp_defer_term_counting( false );
		wp_suspend_cache_invalidation( false );

		return array(
			'success_count' => $success_count,
			'failures'      => $failures,
			'validation'    => $validation,
		);
	}

	private static function db_supports_transactions() {
		global $wpdb;
		$engine = $wpdb->get_var( 'SELECT @@default_storage_engine' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fixed transaction or storage-engine SQL without input.

		if ( ! is_string( $engine ) ) {
			return false;
		}

		return in_array( strtoupper( $engine ), array( 'INNODB', 'NDB' ), true );
	}

	private static function generate_sku( $name, $prefix ) {
		$prefix   = sanitize_text_field( $prefix );
		$base     = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $name ) );
		$base     = '' === $base ? 'ITEM' : substr( $base, 0, 10 );
		$attempts = 0;

		do {
			$attempts++;
			$candidate = $prefix . $base . '-' . wp_rand( 1000, 9999 );
		} while ( wc_get_product_id_by_sku( $candidate ) && $attempts < 20 );

		return $candidate;
	}

	private static function parse_attributes_from_row( $row ) {
		if ( ! class_exists( 'WC_Product_Attribute' ) ) {
			return array();
		}

		$attribute_names = mrprod_csv_to_array( isset( $row['attributes'] ) ? (string) $row['attributes'] : '' );
		$value_groups    = preg_split( '/\s*\|\s*/', isset( $row['attribute_values'] ) ? (string) $row['attribute_values'] : '' );
		$variation_names = array_map( 'strtolower', mrprod_csv_to_array( isset( $row['variation_attributes'] ) ? (string) $row['variation_attributes'] : '' ) );

		if ( empty( $attribute_names ) ) {
			return array();
		}

		$built = array();
		foreach ( $attribute_names as $index => $name ) {
			$options = array();
			if ( is_array( $value_groups ) && isset( $value_groups[ $index ] ) ) {
				$options = mrprod_csv_to_array( (string) $value_groups[ $index ] );
			}

			if ( empty( $options ) ) {
				continue;
			}

			$attribute = new WC_Product_Attribute();
			$attribute->set_id( 0 );
			$attribute->set_name( wc_clean( $name ) );
			$attribute->set_options( array_values( $options ) );
			$attribute->set_visible( true );
			$attribute->set_variation( in_array( strtolower( (string) $name ), $variation_names, true ) );
			$attribute->set_position( $index );
			$built[] = $attribute;
		}

		return $built;
	}
}
