<?php
/**
 * Script chạy 1 lần: Cập nhật tên sản phẩm, mô tả ngắn, mô tả chi tiết và danh mục
 * cho các sản phẩm WooCommerce khớp với `source_product_id` từ `products_clean_content.json`.
 *
 * Cách chạy trong container Docker:
 *   docker cp products_clean_content.json typee-wordpress:/tmp/products_clean_content.json
 *   Get-Content -Raw scripts/update-products-clean.php | docker exec -i typee-wordpress php -- /tmp/products_clean_content.json
 *
 * Thêm `--dry-run` ở cuối lệnh để kiểm tra trước khi ghi vào DB.
 */

if ( php_sapi_name() !== 'cli' ) {
	fwrite( STDERR, "Chỉ chạy script này qua CLI.\n" );
	exit( 1 );
}

@ini_set( 'memory_limit', '512M' );

$args    = array_slice( $argv, 1 );
$dry_run = in_array( '--dry-run', $args, true );
$json_path = '';
foreach ( $args as $arg ) {
	if ( '--' !== $arg && 0 !== strpos( $arg, '--' ) ) {
		$json_path = $arg;
		break;
	}
}
if ( '' === $json_path ) {
	$json_path = file_exists( '/tmp/products_clean_content.json' )
		? '/tmp/products_clean_content.json'
		: __DIR__ . '/../products_clean_content.json';
}

if ( ! file_exists( $json_path ) ) {
	fwrite( STDERR, "Không tìm thấy file JSON tại: {$json_path}\n" );
	exit( 1 );
}

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	$wp_load = dirname( __DIR__ ) . '/wp-load.php';
}
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "Không tìm thấy wp-load.php.\n" );
	exit( 1 );
}

require_once $wp_load;

if ( ! function_exists( 'wc_get_product' ) ) {
	fwrite( STDERR, "WooCommerce chưa được kích hoạt.\n" );
	exit( 1 );
}

$raw  = file_get_contents( $json_path );
$rows = json_decode( $raw, true );
if ( ! is_array( $rows ) ) {
	fwrite( STDERR, "File JSON không hợp lệ.\n" );
	exit( 1 );
}

$cat_slug_map = array(
	'kit'       => array( 'slug' => 'kit', 'name' => 'Kit' ),
	'switch'    => array( 'slug' => 'switch', 'name' => 'Switch' ),
	'keycap'    => array( 'slug' => 'keycap', 'name' => 'Keycap' ),
	'pre-built' => array( 'slug' => 'pre-built', 'name' => 'Pre-built' ),
	'prebuilt'  => array( 'slug' => 'pre-built', 'name' => 'Pre-built' ),
);

$term_cache = array();
$resolve_cat_id = function ( $cat_label ) use ( &$term_cache, $cat_slug_map, $dry_run ) {
	$key = strtolower( trim( (string) $cat_label ) );
	if ( '' === $key ) {
		return 0;
	}
	if ( isset( $term_cache[ $key ] ) ) {
		return $term_cache[ $key ];
	}

	$slug = isset( $cat_slug_map[ $key ] ) ? $cat_slug_map[ $key ]['slug'] : sanitize_title( $cat_label );
	$name = isset( $cat_slug_map[ $key ] ) ? $cat_slug_map[ $key ]['name'] : trim( (string) $cat_label );

	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! $term || is_wp_error( $term ) ) {
		$term = get_term_by( 'name', $name, 'product_cat' );
	}
	if ( ( ! $term || is_wp_error( $term ) ) && ! $dry_run ) {
		$created = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
		if ( ! is_wp_error( $created ) && ! empty( $created['term_id'] ) ) {
			$term_cache[ $key ] = (int) $created['term_id'];
			return $term_cache[ $key ];
		}
	}

	$term_id            = ( $term && ! is_wp_error( $term ) ) ? (int) $term->term_id : 0;
	$term_cache[ $key ] = $term_id;
	return $term_id;
};

$find_product = function ( $source_id ) {
	$pid = absint( $source_id );
	if ( $pid <= 0 ) {
		return null;
	}

	// 1. Khớp trực tiếp theo WooCommerce Product ID.
	$product = wc_get_product( $pid );
	if ( $product && 'variation' !== $product->get_type() ) {
		return $product;
	}

	// 2. Fallback: tìm theo postmeta `source_product_id` hoặc `_source_product_id`.
	$found_ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'   => 'source_product_id',
					'value' => (string) $pid,
				),
				array(
					'key'   => '_source_product_id',
					'value' => (string) $pid,
				),
			),
		)
	);
	if ( ! empty( $found_ids[0] ) ) {
		$p = wc_get_product( (int) $found_ids[0] );
		if ( $p && 'variation' !== $p->get_type() ) {
			return $p;
		}
	}

	return null;
};

$total     = count( $rows );
$updated   = 0;
$not_found = array();
$errors    = array();

echo ( $dry_run ? "[DRY-RUN] " : "" ) . "Bắt đầu xử lý {$total} sản phẩm từ {$json_path}...\n";

foreach ( $rows as $idx => $row ) {
	if ( ! is_array( $row ) || empty( $row['source_product_id'] ) ) {
		$errors[] = "Dòng {$idx}: thiếu source_product_id";
		continue;
	}

	$source_id = absint( $row['source_product_id'] );
	$product   = $find_product( $source_id );

	if ( ! $product ) {
		$not_found[] = $source_id;
		continue;
	}

	$new_name  = isset( $row['clean_product_name'] ) ? wp_strip_all_tags( trim( (string) $row['clean_product_name'] ) ) : '';
	$new_short = isset( $row['short_description'] ) ? trim( (string) $row['short_description'] ) : '';
	$new_long  = isset( $row['long_description_html'] ) ? wp_kses_post( trim( (string) $row['long_description_html'] ) ) : '';
	$cat_id    = isset( $row['category'] ) ? $resolve_cat_id( $row['category'] ) : 0;

	if ( $dry_run ) {
		++$updated;
		if ( $updated <= 5 ) {
			echo sprintf(
				"  [MATCH #%d] WC_ID=%d | '%s' -> '%s' | cat_id=%d\n",
				$source_id,
				$product->get_id(),
				$product->get_name(),
				$new_name,
				$cat_id
			);
		}
		continue;
	}

	if ( '' !== $new_name ) {
		$product->set_name( $new_name );
	}
	if ( '' !== $new_short ) {
		$product->set_short_description( $new_short );
	}
	if ( '' !== $new_long ) {
		$product->set_description( $new_long );
	}
	if ( $cat_id > 0 ) {
		$product->set_category_ids( array( $cat_id ) );
	}

	$saved_id = $product->save();
	if ( ! $saved_id ) {
		$errors[] = "source_product_id={$source_id} (WC_ID={$product->get_id()}): lưu thất bại";
		continue;
	}

	if ( function_exists( 'wc_delete_product_transients' ) ) {
		wc_delete_product_transients( $saved_id );
	}
	++$updated;

	if ( 0 === ( $updated % 50 ) ) {
		if ( function_exists( 'wp_cache_flush_runtime' ) ) {
			wp_cache_flush_runtime();
		}
		gc_collect_cycles();
	}
}

if ( ! $dry_run ) {
	if ( function_exists( 'delete_transient' ) ) {
		delete_transient( 'typee_builder_catalog_v1' );
	}
	if ( function_exists( 'wp_cache_flush' ) ) {
		wp_cache_flush();
	}
}

echo "\n=== KẾT QUẢ ===\n";
echo "Tổng bản ghi JSON : {$total}\n";
echo "Đã khớp & cập nhật: {$updated}\n";
echo "Không tìm thấy ID : " . count( $not_found ) . "\n";
if ( ! empty( $not_found ) ) {
	echo "  IDs chưa khớp (tối đa 20): " . implode( ', ', array_slice( $not_found, 0, 20 ) ) . "\n";
}
echo "Lỗi               : " . count( $errors ) . "\n";
if ( ! empty( $errors ) ) {
	foreach ( array_slice( $errors, 0, 10 ) as $err ) {
		echo "  - {$err}\n";
	}
}
