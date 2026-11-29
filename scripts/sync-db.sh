#!/usr/bin/env bash
# Đồng bộ Database WordPress & sản phẩm TYPEE chỉ trong 1 lệnh (macOS / Linux).
# Sử dụng:
#   ./scripts/sync-db.sh                 (Import database_init.sql + xóa cache)
#   ./scripts/sync-db.sh --apply-clean   (Import + chạy lại products_clean_content.json)
#   ./scripts/sync-db.sh --export        (Xuất DB hiện tại ra database_init.sql)

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

MODE="import"
APPLY_CLEAN=0
for arg in "$@"; do
  case "$arg" in
    --export) MODE="export" ;;
    --apply-clean) APPLY_CLEAN=1 ;;
  esac
done

if [ ! -f ".env" ]; then
  echo "Lỗi: Không tìm thấy file .env ở thư mục gốc. Hãy copy từ .env.example trước." >&2
  exit 1
fi

echo "[1/4] Kiểm tra Docker containers..."
docker compose up -d >/dev/null

for _ in $(seq 1 30); do
  if [ "$(docker inspect -f '{{.State.Health.Status}}' typee-mysql 2>/dev/null || true)" = "healthy" ]; then
    break
  fi
  sleep 2
done

if [ "$MODE" = "export" ]; then
  echo "[2/4] Đang xuất database ra database_init.sql..."
  docker exec typee-mysql sh -c 'exec env MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --quick --default-character-set=utf8mb4 --no-tablespaces "$MYSQL_DATABASE"' > database_init.sql
  echo "Hoàn tất! Đã cập nhật database_init.sql."
  exit 0
fi

if [ ! -f "database_init.sql" ]; then
  echo "Lỗi: Không tìm thấy database_init.sql." >&2
  exit 1
fi

BAK="backup-$(date +%Y%m%d-%H%M%S).sql"
echo "[2/4] Sao lưu nhanh DB local -> $BAK..."
docker exec typee-mysql sh -c 'exec env MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --quick --default-character-set=utf8mb4 --no-tablespaces "$MYSQL_DATABASE"' > "$BAK" || true

echo "[3/4] Đang reset và import database_init.sql..."
docker exec typee-mysql sh -c 'printf "DROP DATABASE IF EXISTS %s; CREATE DATABASE %s CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci;\n" "$MYSQL_DATABASE" "$MYSQL_DATABASE" | MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot'
docker exec -i typee-mysql sh -c 'exec env MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot --default-character-set=utf8mb4 "$MYSQL_DATABASE"' < database_init.sql

if [ "$APPLY_CLEAN" -eq 1 ] && [ -f "products_clean_content.json" ] && [ -f "scripts/update-products-clean.php" ]; then
  echo "       Đang áp dụng lại dữ liệu từ products_clean_content.json..."
  docker cp products_clean_content.json typee-wordpress:/tmp/products_clean_content.json
  docker exec -i typee-wordpress php -- /tmp/products_clean_content.json < scripts/update-products-clean.php
fi

echo "[4/4] Cấu hình Redis, kích hoạt theme typee-child & xóa cache..."
docker exec -i typee-wordpress php <<'PHP'
<?php
$cfg = '/var/www/html/wp-config.php';
if ( file_exists( $cfg ) ) {
	$raw = file_get_contents( $cfg );
	if ( false === strpos( $raw, 'WP_REDIS_HOST' ) ) {
		$inject = "\ndefine( 'WP_REDIS_HOST', 'redis' );\ndefine( 'WP_REDIS_PORT', 6379 );\n";
		$pos = strpos( $raw, "/* That's all, stop editing!" );
		if ( false !== $pos ) {
			$raw = substr( $raw, 0, $pos ) . $inject . "\n" . substr( $raw, $pos );
			file_put_contents( $cfg, $raw );
		}
	}
}
require '/var/www/html/wp-load.php';
if ( get_option( 'stylesheet' ) !== 'typee-child' ) {
	switch_theme( 'typee-child' );
}
if ( get_option( 'woocommerce_coming_soon' ) !== 'no' ) {
	update_option( 'woocommerce_coming_soon', 'no' );
}
if ( function_exists( 'wc_clear_template_cache' ) ) {
	wc_clear_template_cache();
}
if ( function_exists( 'wc_delete_product_transients' ) ) {
	wc_delete_product_transients();
}
delete_transient( 'wc_products_onsale' );
delete_transient( 'wc_featured_products' );
if ( function_exists( 'typee_bump_cache_ver' ) ) {
	typee_bump_cache_ver();
}
flush_rewrite_rules( true );
wp_cache_flush();
echo "Sync OK | theme=" . get_option( 'stylesheet' ) . " | products=" . wp_count_posts( 'product' )->publish . " | posts=" . wp_count_posts( 'post' )->publish . "\n";
PHP

docker exec typee-redis redis-cli FLUSHALL >/dev/null

if [ ! -d "wp-content/uploads/2026" ]; then
  echo "Cảnh báo: Chưa thấy wp-content/uploads/2026/. Hãy tải và giải nén gói ảnh uploads từ Google Drive vào wp-content/uploads/."
fi

echo "Đồng bộ thành công! Truy cập http://localhost:8000 để kiểm tra."
