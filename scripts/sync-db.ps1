<#
.SYNOPSIS
  Đồng bộ Database WordPress & sản phẩm TYPEE chỉ trong 1 lệnh.

.DESCRIPTION
  - Mặc định (Import): Khởi động Docker nếu chưa chạy, sao lưu DB local hiện tại,
    import `database_init.sql` vào container `typee-mysql`, cấu hình Redis + theme `typee-child`,
    tùy chọn áp dụng `products_clean_content.json` (`-ApplyCleanJson`) và xóa cache.
  - Chế độ Export (`-Export`): Xuất toàn bộ database hiện tại trong `typee-mysql`
    ra `database_init.sql` chuẩn UTF-8 (dùng docker cp nhị phân, không lỗi font Windows).

.EXAMPLE
  .\scripts\sync-db.ps1
  .\scripts\sync-db.ps1 -ApplyCleanJson
  .\scripts\sync-db.ps1 -Export
#>
param(
	[switch]$Export,
	[switch]$ApplyCleanJson,
	[switch]$SkipBackup
)

$ErrorActionPreference = 'Stop'
$RootDir = Split-Path -Parent $PSScriptRoot
Push-Location $RootDir

try {
	if (-not (Test-Path '.env')) {
		throw 'Không tìm thấy file .env ở thư mục gốc dự án. Hãy copy từ .env.example trước.'
	}

	Write-Host '[1/4] Kiểm tra Docker containers...' -ForegroundColor Cyan
	$running = @(docker ps --filter 'name=typee-mysql' --filter 'status=running' -q; docker ps --filter 'name=typee-wordpress' --filter 'status=running' -q) | Where-Object { $_ }
	if ($running.Count -lt 2) {
		docker compose up -d | Out-Null
	}

	$healthy = $false
	for ($i = 0; $i -lt 30; $i++) {
		$status = docker inspect -f '{{.State.Health.Status}}' typee-mysql 2>$null
		if ($status -eq 'healthy') {
			$healthy = $true
			break
		}
		Start-Sleep -Seconds 2
	}
	if (-not $healthy) {
		throw 'Container typee-mysql chưa sẵn sàng (healthy). Hãy kiểm tra: docker compose logs db'
	}

	if ($Export) {
		Write-Host '[2/4] Đang xuất database từ typee-mysql ra database_init.sql...' -ForegroundColor Cyan
		docker exec typee-mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --quick --default-character-set=utf8mb4 --no-tablespaces "$MYSQL_DATABASE" > /tmp/typee_export.sql'
		if ($LASTEXITCODE -ne 0) { throw 'Lỗi mysqldump trong container typee-mysql.' }

		$destSql = Join-Path $RootDir 'database_init.sql'
		docker cp typee-mysql:/tmp/typee_export.sql $destSql
		docker exec typee-mysql rm -f /tmp/typee_export.sql | Out-Null

		if (-not (Test-Path $destSql) -or ((Get-Item $destSql).Length -lt 100000)) {
			throw 'Xuất database_init.sql thất bại hoặc dung lượng bất thường.'
		}
		$sizeMB = [math]::Round((Get-Item $destSql).Length / 1MB, 2)
		Write-Host "Hoàn tất! Đã cập nhật database_init.sql ($sizeMB MB)." -ForegroundColor Green
		return
	}

	$sqlFile = Join-Path $RootDir 'database_init.sql'
	if (-not (Test-Path $sqlFile)) {
		throw 'Không tìm thấy file database_init.sql ở thư mục gốc.'
	}

	if (-not $SkipBackup) {
		$bakFile = Join-Path $RootDir ('backup-' + (Get-Date -Format 'yyyyMMdd-HHmmss') + '.sql')
		Write-Host "[2/4] Sao lưu nhanh DB local trước khi ghi đè -> $(Split-Path -Leaf $bakFile)..." -ForegroundColor Yellow
		try {
			docker exec typee-mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --quick --default-character-set=utf8mb4 --no-tablespaces "$MYSQL_DATABASE" > /tmp/typee_bak.sql'
			if ($LASTEXITCODE -eq 0) {
				docker cp typee-mysql:/tmp/typee_bak.sql $bakFile
				docker exec typee-mysql rm -f /tmp/typee_bak.sql | Out-Null
			}
		} catch {
			Write-Warning 'Không sao lưu được DB cũ (có thể DB đang trống), tiếp tục import...'
		}
	} else {
		Write-Host '[2/4] Bỏ qua bước sao lưu (-SkipBackup)...' -ForegroundColor DarkGray
	}

	Write-Host '[3/4] Đang reset và import database_init.sql vào MySQL...' -ForegroundColor Cyan
	docker cp $sqlFile typee-mysql:/tmp/typee_import.sql
	docker exec typee-mysql sh -c 'printf "DROP DATABASE IF EXISTS %s; CREATE DATABASE %s CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci;\n" "$MYSQL_DATABASE" "$MYSQL_DATABASE" | MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot && MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot --default-character-set=utf8mb4 "$MYSQL_DATABASE" < /tmp/typee_import.sql'
	$importExit = $LASTEXITCODE
	docker exec typee-mysql rm -f /tmp/typee_import.sql | Out-Null
	if ($importExit -ne 0) { throw 'Import database_init.sql thất bại.' }

	if ($ApplyCleanJson -and (Test-Path 'products_clean_content.json') -and (Test-Path 'scripts/update-products-clean.php')) {
		Write-Host '       Đang áp dụng lại dữ liệu sản phẩm từ products_clean_content.json...' -ForegroundColor Cyan
		docker cp products_clean_content.json typee-wordpress:/tmp/products_clean_content.json
		Get-Content -Raw -Encoding UTF8 'scripts/update-products-clean.php' | docker exec -i typee-wordpress php -- /tmp/products_clean_content.json
	}

	Write-Host '[4/4] Cấu hình Redis, kích hoạt theme typee-child & xóa cache...' -ForegroundColor Cyan
	@'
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
'@ | docker exec -i typee-wordpress php

	docker exec typee-redis redis-cli FLUSHALL | Out-Null

	if (-not (Test-Path 'wp-content/uploads/2026')) {
		Write-Warning 'Chưa thấy thư mục ảnh wp-content/uploads/2026/. Hãy tải và giải nén gói ảnh uploads từ Google Drive vào wp-content/uploads/ để hiển thị đầy đủ hình sản phẩm.'
	}

	Write-Host 'Đồng bộ thành công! Truy cập http://localhost:8000 để kiểm tra.' -ForegroundColor Green
} finally {
	Pop-Location
}
