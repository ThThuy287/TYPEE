# TYPEE — Hệ thống Thương mại Điện tử Bàn phím cơ Custom

Đồ án môn **Thiết kế hệ thống thương mại điện tử** (Nhóm TYPEE – UIT), xây dựng trên nền tảng **WordPress + WooCommerce** kết hợp **Docker** và **Redis Object Cache**.

---

## Tính năng & Kiến trúc chính

| Thành phần | Đường dẫn | Mô tả |
|---|---|---|
| **Core Plugin** | `wp-content/plugins/typee-core/` | Compatibility Rule Engine, Custom Builder REST API, Compare API (đối chiếu thuộc tính EAV), cổng thanh toán & dịch vụ Checkout. |
| **Child Theme** | `wp-content/themes/typee-child/` | Giao diện frontend tùy biến từ **Flatsome** theo thiết kế Figma. |
| **Hạ tầng Docker** | `Dockerfile`, `docker-compose.yml` | 4 container: `typee-wordpress` (PHP + OPcache + Redis ext), `typee-mysql` (MySQL 8.0), `typee-redis` (Redis Alpine), `typee-phpmyadmin`. |
| **Script đồng bộ** | `scripts/sync-db.ps1`, `scripts/sync-db.sh` | Tự động khởi động Docker, backup DB local, import `database_init.sql`, cấu hình Redis, bật `typee-child` và xóa cache. |

---

## Cài đặt & Chạy nhanh (Local)

### Yêu cầu
- [Git](https://git-scm.com/)
- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (hoặc Docker Engine + Docker Compose)

### Các bước thực hiện

**1. Tạo file môi trường `.env`**
```powershell
copy .env.example .env
```
Mở `.env` và điền các biến: `MYSQL_ROOT_PASSWORD`, `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`.

**2. Khởi động hệ thống bằng Docker**
```powershell
docker compose up -d --build
```
- Website: http://localhost:8000
- phpMyAdmin: http://localhost:8081

**3. Đồng bộ Database & cấu hình (1 lệnh)**

Sau khi `git pull` hoặc chạy lần đầu, dùng script tương ứng với hệ điều hành để import `database_init.sql` và làm mới cache:

- **Windows (PowerShell):**
  ```powershell
  .\scripts\sync-db.ps1
  ```
- **macOS / Linux:**
  ```bash
  chmod +x scripts/sync-db.sh && ./scripts/sync-db.sh
  ```

> **Lưu ý hình ảnh sản phẩm:** Thư mục `wp-content/uploads/` (~2 GB) không đẩy lên GitHub. Thành viên mới tải gói ảnh từ Google Drive của nhóm và giải nén vào `wp-content/uploads/`.

---

## Hướng dẫn phát triển

### 1. Xuất Database để chia sẻ lên Git
Khi có thay đổi dữ liệu trong WordPress Admin (sản phẩm, cấu hình, ACF…) cần đồng bộ cho cả nhóm:
- **Windows:** `.\scripts\sync-db.ps1 -Export`
- **macOS / Linux:** `./scripts/sync-db.sh --export`

### 2. Cơ chế Docker & Tối ưu hiệu năng Windows
- **Thư mục bind-mount trực tiếp** (sửa code thấy ngay, PHP có hiệu lực sau tối đa 10 giây nhờ OPcache):
  `wp-content/themes/typee-child`, `wp-content/plugins/typee-core`, `wp-content/mu-plugins`, `wp-content/uploads`, `wp-content/fonts`.
- **Plugin/theme bên thứ ba** (WooCommerce, Flatsome, ACF, Rank Math, WPForms…) được **đóng sẵn vào image** để tránh đọc file chậm qua mount trên Windows.
  - **Không** bấm cập nhật plugin trực tiếp trong WP Admin (sẽ mất khi khởi động lại container).
  - Khi cần thêm hoặc nâng cấp plugin bên thứ ba: cập nhật thư mục trong `wp-content/plugins/` rồi chạy lại `docker compose up -d --build`.
  - Khi tạo plugin/theme mới do nhóm tự viết: thêm dòng bind-mount trong `volumes` của `docker-compose.yml` và loại trừ trong `.dockerignore` tương tự `typee-core`.

---

## Quy ước làm việc nhóm

Chi tiết quy trình nhánh Git, Conventional Commits, đồng bộ Database và checklist Self-QA trước khi tạo Pull Request xem tại [nguyen-tac-lam-viec-typee.md](nguyen-tac-lam-viec-typee.md).
