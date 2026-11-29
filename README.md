# TYPEE
Đồ án môn Thiết kế hệ thống thương mại điện tử

## Chạy dự án bằng Docker

```powershell
docker compose up -d --build
```

- Website: http://localhost:8000 · phpMyAdmin: http://localhost:8081
- Plugin và theme bên thứ ba (WooCommerce, WPForms, ACF, Rank Math, Flatsome…) được **đóng sẵn vào image** để chạy nhanh trên Windows. Đọc file từ ổ C: gắn vào Docker chậm hơn khoảng 270 lần so với file trong container.
- Các thư mục vẫn nối trực tiếp với máy, sửa là thấy ngay (code PHP có hiệu lực sau tối đa 10 giây):
  `wp-content/themes/typee-child`, `wp-content/plugins/typee-core`, `wp-content/mu-plugins`, `wp-content/uploads`, `wp-content/fonts`.

### Khi thêm hoặc cập nhật plugin/theme bên thứ ba
1. Cập nhật thư mục plugin trong `wp-content/plugins/` của dự án (và commit).
2. Chạy lại `docker compose up -d --build`.

Không bấm "Cập nhật" plugin trong trang quản trị WordPress: bản cập nhật chỉ nằm trong container và sẽ mất khi khởi động lại.

### Thêm một plugin/theme do nhóm tự viết
Thêm một dòng nối thư mục đó trong `volumes` của dịch vụ `wordpress` (`docker-compose.yml`) và một dòng loại trừ trong `.dockerignore`, giống `typee-core`.

## Đồng bộ Database & Sản phẩm trong 1 lệnh

Sau khi `git pull`, chạy 1 lệnh dưới đây để tự động khởi động Docker, import `database_init.sql` mới nhất, bật theme `typee-child`, cấu hình Redis và xóa cache:

- **Windows (PowerShell):**
  ```powershell
  .\scripts\sync-db.ps1
  ```
- **macOS / Linux:**
  ```bash
  chmod +x scripts/sync-db.sh && ./scripts/sync-db.sh
  ```

> **Lưu ý hình ảnh sản phẩm:** Thư mục `wp-content/uploads/` (~2 GB) không đẩy lên GitHub để tránh quá tải repo; thành viên mới tải gói ảnh `uploads` từ Google Drive và giải nén vào `wp-content/uploads/`.
> Khi cần xuất lại `database_init.sql` mới nhất từ máy mình để push lên GitHub, chạy: `.\scripts\sync-db.ps1 -Export`.



================================================
FILE: docker-compose.yml
================================================

services:
  db:
    image: mysql:8.0
    container_name: typee-mysql
    restart: unless-stopped
    env_file: .env
    environment:
      MYSQL_ROOT_PASSWORD: ${MYSQL_ROOT_PASSWORD}
      MYSQL_DATABASE: ${MYSQL_DATABASE}
      MYSQL_USER: ${MYSQL_USER}
      MYSQL_PASSWORD: ${MYSQL_PASSWORD}
    volumes:
      - db_data:/var/lib/mysql
    networks:
      - typee-network
    healthcheck:
      test:
        - CMD-SHELL
        - 'mysqladmin ping -h 127.0.0.1 -uroot -p"$${MYSQL_ROOT_PASSWORD}" --silent'
      interval: 5s
      timeout: 5s
      retries: 10
      start_period: 30s

  redis:
    image: redis:alpine
    container_name: typee-redis
    restart: unless-stopped
    networks:
      - typee-network

  wordpress:
    build: .
    container_name: typee-wordpress
    restart: unless-stopped
    ports:
      - "8000:80"
    env_file: .env
    environment:
      WORDPRESS_DB_HOST: db:3306
      WORDPRESS_DB_USER: ${MYSQL_USER}
      WORDPRESS_DB_PASSWORD: ${MYSQL_PASSWORD}
      WORDPRESS_DB_NAME: ${MYSQL_DATABASE}
      WORDPRESS_DEBUG: "0"
    volumes:
      # Chỉ nối những thư mục nhóm tự viết/sửa. Plugin & theme bên thứ ba nằm sẵn trong image (xem Dockerfile).
      - ./wp-content/themes/typee-child:/var/www/html/wp-content/themes/typee-child
      - ./wp-content/plugins/typee-core:/var/www/html/wp-content/plugins/typee-core
      - ./wp-content/mu-plugins:/var/www/html/wp-content/mu-plugins
      - ./wp-content/uploads:/var/www/html/wp-content/uploads
      - ./wp-content/fonts:/var/www/html/wp-content/fonts
    depends_on:
      db:
        condition: service_healthy
      redis:
        condition: service_started
    networks:
      - typee-network

  phpmyadmin:
    image: phpmyadmin/phpmyadmin
    container_name: typee-phpmyadmin
    restart: unless-stopped
    ports:
      - "8081:80"
    environment:
      PMA_HOST: db
      MYSQL_ROOT_PASSWORD: ${MYSQL_ROOT_PASSWORD}
    depends_on:
      db:
        condition: service_healthy
    networks:
      - typee-network

volumes:
  db_data:

networks:
  typee-network:
    driver: bridge



================================================
FILE: Dockerfile
================================================
FROM wordpress:latest

# Cài đặt và bật extension Redis cho PHP; rsync dùng khi khởi động container
RUN pecl install redis && docker-php-ext-enable redis \
	&& apt-get update && apt-get install -y --no-install-recommends rsync \
	&& rm -rf /var/lib/apt/lists/*

# Tối ưu OPcache/realpath cho môi trường local
COPY docker/php/zz-typee-perf.ini /usr/local/etc/php/conf.d/zz-typee-perf.ini

# Plugin & theme bên thứ ba nằm sẵn trong image (không đọc từ ổ Windows mỗi lần tải trang).
# Sau khi thêm/cập nhật plugin trong thư mục dự án: chạy lại `docker compose up -d --build`.
COPY wp-content/ /usr/src/typee/wp-content/

COPY docker/typee-entrypoint.sh /usr/local/bin/typee-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/typee-entrypoint.sh && chmod +x /usr/local/bin/typee-entrypoint.sh

ENTRYPOINT ["typee-entrypoint.sh"]
CMD ["apache2-foreground"]



================================================
FILE: nguyen-tac-lam-viec-typee.md
================================================
# NGUYÊN TẮC LÀM VIỆC VÀ QUẢN LÝ MÃ NGUỒN DỰ ÁN TYPEE

Tài liệu này quy định cách các thành viên làm việc với GitHub, đồng bộ
dữ liệu WordPress và tự kiểm tra sản phẩm trước khi gửi Pull Request
(PR). Mục tiêu là hạn chế xung đột, tránh ghi đè dữ liệu của nhau và giữ
cho nhánh `main` luôn ổn định.

## 1. Quy trình làm việc với Git và GitHub

### 1.1. Bắt đầu công việc mới

**Trước khi viết hoặc chỉnh sửa bất kỳ dòng code nào**, mỗi thành viên
phải cập nhật nhánh `main` mới nhất và tạo một nhánh làm việc riêng
(feature branch).

Thực hiện lần lượt:

``` bash
# Chuyển về nhánh main
git checkout main

# Lấy phiên bản mới nhất từ GitHub
git pull origin main

# Tạo và chuyển sang nhánh làm việc riêng
git checkout -b feature/custom-builder-ui
```

Đặt tên nhánh theo quy ước:

  -----------------------------------------------------------------------------
  Tiền tố                 Mục đích                Ví dụ
  ----------------------- ----------------------- -----------------------------
  `feature/`              Phát triển tính năng    `feature/custom-builder-ui`
                          mới                     

  `fix/`                  Sửa lỗi                 `fix/cart-total-error`

  `config/`               Cấu hình hệ thống hoặc  `config/eav-attributes`
                          dữ liệu thuộc phạm vi   
                          cấu hình                

  `docs/`                 Cập nhật tài liệu       `docs/setup-guide`
  -----------------------------------------------------------------------------

**Lưu ý:** - Mỗi task nên được thực hiện trên một nhánh riêng. - Không
code trực tiếp trên nhánh `main`. - Không dùng chung một feature branch
cho nhiều thành viên. - Nếu nhánh `main` có cập nhật mới trong lúc đang
làm, hãy đồng bộ theo hướng dẫn của người phụ trách trước khi tiếp tục
hoặc trước khi tạo PR.

### 1.2. Code và commit thường xuyên

Sau khi hoàn thành một phần việc nhỏ, có thể kiểm tra và commit ngay.
Không nên đợi đến khi hoàn thành toàn bộ task mới lưu lại lịch sử thay
đổi.

``` bash
# Kiểm tra các file đã thay đổi
git status

# Thêm các thay đổi vào staging area
git add .

# Tạo commit
git commit -m "feat: hoàn thiện giao diện bước 1 chọn Kit"
```

Sử dụng thông điệp commit rõ ràng theo quy ước **Conventional Commits**:

  --------------------------------------------------------------------------------------
  Loại commit             Ý nghĩa                 Ví dụ
  ----------------------- ----------------------- --------------------------------------
  `feat:`                 Thêm tính năng          `feat: thêm bộ lọc sản phẩm`

  `fix:`                  Sửa lỗi                 `fix: sửa lỗi tính tổng giá`

  `docs:`                 Cập nhật tài liệu       `docs: bổ sung hướng dẫn cài đặt`

  `style:`                Điều chỉnh định dạng,   `style: chuẩn hóa khoảng cách nút`
                          giao diện không đổi     
                          logic                   

  `refactor:`             Tái cấu trúc code,      `refactor: tách hàm xử lý giỏ hàng`
                          không thay đổi chức     
                          năng                    

  `test:`                 Thêm hoặc cập nhật kiểm `test: bổ sung kiểm thử rule engine`
                          thử                     

  `chore:`                Công việc cấu hình, bảo `chore: cập nhật cấu hình Docker`
                          trì                     
  --------------------------------------------------------------------------------------

**Lưu ý:** - Commit nên nhỏ, tập trung vào một nội dung thay đổi. -
Không commit file chứa thông tin bí mật như `.env`, mật khẩu, API key
hoặc dữ liệu cá nhân. - Kiểm tra `.gitignore` trước khi dùng
`git add .`. Không mặc định rằng mọi file nhạy cảm đều đã được loại trừ.

### 1.3. Push code và tạo Pull Request

Khi hoàn thành task và đã tự kiểm tra, thành viên đẩy nhánh cá nhân lên
GitHub:

``` bash
git push -u origin feature/custom-builder-ui
```

Sau đó thực hiện trên GitHub:

1.  Mở repository TYPEE.
2.  Chọn **Compare & pull request** hoặc tạo Pull Request thủ công.
3.  Chọn nhánh nguồn là nhánh cá nhân và nhánh đích là `main`.
4.  Đặt tiêu đề PR rõ ràng, mô tả nội dung đã thực hiện, cách kiểm tra
    và các ảnh chụp màn hình cần thiết.
5.  Gán Thanh Thủy hoặc người được phân công làm Reviewer.
6.  Chỉ merge khi PR đã được kiểm tra và chấp thuận.

**Nguyên tắc bắt buộc:** - Không merge trực tiếp vào `main` từ máy cá
nhân. - Không tự ý bỏ qua bước review. - Không force push lên nhánh dùng
chung hoặc nhánh `main`. - Nếu phát sinh conflict, thành viên phụ trách
nhánh cần phối hợp với Reviewer để xử lý và kiểm tra lại trước khi
merge. - Không xem trạng thái "không có conflict" là bằng chứng code đã
đúng; PR vẫn cần được review và kiểm thử.

## 2. Quy trình đồng bộ dữ liệu Database WordPress

### 2.1. Vì sao Git không đồng bộ được Database?

Git quản lý tốt các file source code, chẳng hạn:

-   `wp-content/themes/`
-   `wp-content/plugins/`
-   Các file cấu hình và tài liệu được đưa vào repository.

Tuy nhiên, Git **không tự động quản lý các bản ghi trong Database
WordPress**, ví dụ:

-   Sản phẩm, danh mục và bài viết.
-   Cấu hình plugin.
-   Coupon và chương trình khuyến mãi.
-   Custom field của ACF.
-   Các thuộc tính và dữ liệu EAV được lưu trong Database.

Vì vậy, khi hai thành viên thao tác trên hai Database local khác nhau,
dữ liệu của họ không tự động được đồng bộ thông qua Git.

### 2.2. Thiết lập Database chuẩn ban đầu

Người phụ trách thiết lập môi trường (ví dụ: Thanh Thủy) tạo Database
chuẩn ban đầu, bao gồm các cấu hình nền tảng đã thống nhất:

-   Cấu trúc WordPress và các plugin cần thiết.
-   Cấu hình cốt lõi của website.
-   Cấu trúc dữ liệu EAV và các thuộc tính dùng chung.
-   Dữ liệu mẫu cần thiết để các thành viên kiểm thử.

Sau khi kiểm tra, người phụ trách export Database thành file `.sql` và
lưu tại thư mục dùng chung của nhóm trên Google Drive, kèm ngày cập nhật
và ghi chú phiên bản.

Ví dụ tên file:

``` text
TYPEE_DB_2026-11-08_v1.sql
```

### 2.3. Quy trình import và đồng bộ dữ liệu

Khi cần làm việc dựa trên Database chuẩn mới nhất, thành viên thực hiện:

1.  Sao lưu Database local hiện tại trước khi import.
2.  Tải đúng file `.sql` mới nhất từ thư mục chung.
3.  Import vào Database local theo hướng dẫn của người phụ trách.
4.  Kiểm tra website, sản phẩm, cấu hình plugin và các chức năng liên
    quan.
5.  Tiếp tục thực hiện task được phân công.

**Cảnh báo:** Import đè có thể thay thế dữ liệu hiện có trong Database
local. Không import khi chưa sao lưu hoặc chưa xác nhận đúng Database
đích.

### 2.4. Phân chia công việc để tránh ghi đè dữ liệu

Các thao tác trên WordPress Admin có thể làm thay đổi cùng một Database
khi được thực hiện trên môi trường chung. Vì vậy, nhóm cần phân chia rõ
người phụ trách từng nhóm dữ liệu và tránh chỉnh sửa đồng thời cùng một
cấu hình.

Ví dụ:

  -----------------------------------------------------------------------
  Giai đoạn               Thành viên A            Thành viên B
  ----------------------- ----------------------- -----------------------
  1                       Nhập dữ liệu sản phẩm   Chờ Database chuẩn

  2                       Export Database và cập  Import Database mới
                          nhật file trên Drive    

  3                       Chuyển sang task khác   Cấu hình coupon/khuyến
                          hoặc chờ xác nhận       mãi

  4                       Import Database đã cập  Export Database và cập
                          nhật nếu cần            nhật file trên Drive
  -----------------------------------------------------------------------

**Quy tắc đồng bộ:** - Chỉ định một người phụ trách việc cập nhật bản
Database chuẩn tại từng thời điểm. - Trước khi import hoặc export, thông
báo cho nhóm để tránh hai người cập nhật chồng lấn. - Ghi rõ ai cập
nhật, nội dung thay đổi, thời gian và phiên bản file. - Không tự ý
export một Database cũ rồi ghi đè lên bản mới hơn trên Drive. - Nếu hai
task cần chỉnh sửa Database, phải thống nhất thứ tự thực hiện và bàn
giao dữ liệu.

**Bảo mật dữ liệu:** File `.sql` có thể chứa tài khoản, email, thông tin
khách hàng, mật khẩu đã mã hóa hoặc dữ liệu nhạy cảm khác. Chỉ chia sẻ
trong phạm vi nhóm được phép truy cập; ưu tiên dùng dữ liệu mẫu đã loại
bỏ thông tin cá nhân. Không đưa Database chứa dữ liệu nhạy cảm lên
repository công khai.

## 3. Quy trình Self-QA trước khi tạo Pull Request

Mỗi thành viên có trách nhiệm tự kiểm tra thay đổi trên môi trường
Docker local trước khi push code và tạo PR. Mục tiêu là phát hiện lỗi
sớm, tránh làm ảnh hưởng đến nhánh `main` và công việc của các thành
viên khác.

### 3.1. Kiểm tra Docker

Khởi động hệ thống:

``` bash
docker-compose up -d
```

Kiểm tra trạng thái các container:

``` bash
docker-compose ps
```

Đảm bảo các service cần thiết đang chạy ổn định, không có container bị
`Exited` hoặc liên tục khởi động lại.

Nếu có lỗi, kiểm tra log:

``` bash
docker-compose logs
```

### 3.2. Kiểm tra cache

Do dự án có sử dụng Redis Object Cache và các cơ chế cache khác, thay
đổi mới có thể chưa hiển thị ngay trên trình duyệt.

Thành viên cần:

-   Xóa cache phù hợp với môi trường đang sử dụng (WordPress, plugin
    cache, Redis Object Cache hoặc trình duyệt).
-   Tải lại trang và kiểm tra lại chức năng.
-   Có thể mở cửa sổ ẩn danh (Incognito) để đối chiếu kết quả.

Không tắt hoặc xóa dữ liệu cache trên môi trường chung nếu chưa được
người phụ trách cho phép.

### 3.3. Kiểm tra JavaScript Console

Mở website trên trình duyệt, nhấn `F12` và chọn tab **Console**.

Kiểm tra: - Không có lỗi JavaScript phát sinh từ phần code vừa thay
đổi. - Các nút bấm, sự kiện và thao tác tương tác hoạt động đúng. - Các
chức năng như Custom Builder và Rule Engine không phát sinh lỗi khi thao
tác. - Nếu có lỗi, cần ghi nhận và xử lý trước khi tạo PR.

### 3.4. Kiểm tra giao diện Responsive

Sử dụng **Responsive Design Mode** trong Developer Tools (`F12`) để kiểm
tra ở các kích thước màn hình khác nhau.

Tối thiểu cần kiểm tra: - Desktop. - Tablet. - Mobile.

Đảm bảo: - Nội dung không bị tràn hoặc che khuất. - Nút bấm và biểu mẫu
có thể thao tác được. - Hình ảnh, bảng và thành phần giao diện hiển thị
hợp lý. - Các bước trong Custom Builder vẫn dễ sử dụng trên màn hình
nhỏ.

### 3.5. Checklist Self-QA

Trước khi tạo PR, thành viên cần tự xác nhận:

-   [ ] Đã chạy Docker và các container cần thiết hoạt động bình thường.
-   [ ] Đã kiểm tra chức năng trên môi trường local.
-   [ ] Đã xóa hoặc làm mới cache khi cần.
-   [ ] Đã kiểm tra Console và xử lý lỗi JavaScript liên quan.
-   [ ] Đã kiểm tra giao diện trên Desktop, Tablet và Mobile.
-   [ ] Đã kiểm tra các chức năng cũ có liên quan, tránh gây lỗi hồi
    quy.
-   [ ] Không đưa `.env`, API key, mật khẩu hoặc dữ liệu nhạy cảm vào
    commit.
-   [ ] Đã commit với thông điệp rõ ràng.
-   [ ] Đã push đúng feature branch và tạo PR vào `main`.
-   [ ] Đã mô tả nội dung thay đổi và cách kiểm thử trong PR.

## 4. Nguyên tắc phối hợp chung

1.  **Một task -- một nhánh làm việc:** Giúp dễ theo dõi lịch sử và giới
    hạn phạm vi thay đổi.
2.  **Commit thường xuyên:** Lưu lại tiến độ theo từng phần việc nhỏ.
3.  **Không sửa trực tiếp `main`:** Mọi thay đổi phải đi qua Pull
    Request và được review.
4.  **Database có quy trình riêng:** Không kỳ vọng Git tự đồng bộ dữ
    liệu WordPress.
5.  **Có bàn giao khi cập nhật Database:** Thành viên tiếp theo chỉ
    import và làm việc khi đã xác nhận đúng phiên bản.
6.  **Self-QA trước PR:** Người viết code chịu trách nhiệm kiểm tra thay
    đổi của mình.
7.  **Trao đổi khi có rủi ro:** Chủ động thông báo khi gặp conflict, lỗi
    môi trường, thay đổi cấu trúc dữ liệu hoặc nguy cơ ảnh hưởng task
    khác.

------------------------------------------------------------------------

**Mục tiêu cuối cùng:** Mỗi thành viên có thể phát triển độc lập trên
môi trường local, phối hợp thông qua GitHub và quy trình bàn giao
Database rõ ràng, đồng thời giữ cho mã nguồn và dữ liệu của dự án TYPEE
ổn định.



================================================
FILE: rule.md
================================================
[Binary file]


================================================
FILE: .dockerignore
================================================
# Chỉ gửi vào Docker những gì Dockerfile cần (tránh gửi uploads, file .sql, .git…)
*
!docker/
!wp-content/plugins/
!wp-content/themes/
!wp-content/languages/
!wp-content/object-cache.php
!wp-content/index.php
# Phần nhóm tự viết được nối trực tiếp từ máy, không đóng vào image
wp-content/plugins/typee-core
wp-content/themes/typee-child



================================================
FILE: .env.example
================================================
MYSQL_ROOT_PASSWORD=
MYSQL_DATABASE=
MYSQL_USER=
MYSQL_PASSWORD=
#--tải về đặt lại mk


================================================
FILE: docker/typee-entrypoint.sh
================================================
#!/bin/sh
# TYPEE: chép plugin/theme bên thứ ba có sẵn trong image vào wp-content của container trước khi WordPress chạy.
# Lý do: đọc file từ ổ Windows gắn vào Docker chậm ~270 lần so với file trong container.
# Phần nhóm tự viết (typee-child, typee-core, mu-plugins, uploads, fonts) vẫn nối trực tiếp với máy (xem docker-compose.yml).
set -e
SRC=/usr/src/typee/wp-content
DST=/var/www/html/wp-content
mkdir -p "$DST/plugins" "$DST/themes" "$DST/languages"
rsync -a --delete --chown=www-data:www-data --exclude=/typee-core/ "$SRC/plugins/" "$DST/plugins/"
rsync -a --delete --chown=www-data:www-data --exclude=/typee-child/ "$SRC/themes/" "$DST/themes/"
rsync -a --delete --chown=www-data:www-data "$SRC/languages/" "$DST/languages/"
for f in object-cache.php index.php; do
	if [ -f "$SRC/$f" ]; then
		cp -p "$SRC/$f" "$DST/$f"
		chown www-data:www-data "$DST/$f"
	fi
done
exec docker-entrypoint.sh "$@"



================================================
FILE: docker/php/zz-typee-perf.ini
================================================
; TYPEE – tối ưu PHP cho môi trường Docker local.
; wp-content gắn từ ổ Windows nên mỗi lần PHP kiểm tra file (stat/realpath) rất chậm.
; Ảnh wordpress:latest mặc định chỉ cho OPcache giữ 4.000 file và kiểm tra lại file mỗi 2 giây;
; một trang WooCommerce đã nạp ~2.900 file nên cache liên tục bị đẩy ra.
opcache.enable=1
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
; Sửa code PHP có hiệu lực sau tối đa 10 giây.
opcache.revalidate_freq=10
realpath_cache_size=4096K
realpath_cache_ttl=600



================================================
FILE: scripts/sync-db.ps1
================================================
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



================================================
FILE: scripts/sync-db.sh
================================================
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



================================================
FILE: scripts/update-products-clean.php
================================================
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



================================================
FILE: wp-content/index.php
================================================
<?php
// Silence is golden.



================================================
FILE: wp-content/fonts/dancing-script/If2cXTr6YS-zF4S-kcSWSVi_sxjsohD9F50Ruu7BMSo3Rep8ltA.woff2
================================================
[Binary file]


================================================
FILE: wp-content/fonts/dancing-script/If2cXTr6YS-zF4S-kcSWSVi_sxjsohD9F50Ruu7BMSo3ROp8ltA.woff2
================================================
[Binary file]


================================================
FILE: wp-content/fonts/dancing-script/If2cXTr6YS-zF4S-kcSWSVi_sxjsohD9F50Ruu7BMSo3Sup8.woff2
================================================
[Binary file]


================================================
FILE: wp-content/fonts/lato/S6u9w4BMUTPHh6UVSwaPGR_p.woff2
================================================
[Binary file]


================================================
FILE: wp-content/fonts/lato/S6u9w4BMUTPHh6UVSwiPGQ.woff2
================================================
[Binary file]


================================================
FILE: wp-content/fonts/lato/S6uyw4BMUTPHjx4wXg.woff2
================================================
[Binary file]


================================================
FILE: wp-content/fonts/lato/S6uyw4BMUTPHjxAwXjeu.woff2
================================================
[Binary file]


================================================
FILE: wp-content/themes/index.php
================================================
<?php
// Silence is golden.



================================================
FILE: wp-content/themes/style.css
================================================
/* Theme Name: Typee Theme */


================================================
FILE: wp-content/themes/flatsome/404.php
================================================
<?php
/**
 * The template for displaying 404 pages (not found).
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

get_header(); ?>
<?php do_action( 'flatsome_before_404' ); ?>
<?php
if ( get_theme_mod( '404_block' ) ) :
	echo do_shortcode( '[block id="' . get_theme_mod( '404_block' ) . '"]' );
else :
?>
	<div id="primary" class="content-area">
		<main id="main" class="site-main container pt" role="main">
			<section class="error-404 not-found mt mb">
				<div class="row">
					<div class="col medium-3"><span class="header-font" style="font-size: 6em; font-weight: bold; opacity: .3">404</span></div>
					<div class="col medium-9">
						<header class="page-title">
							<h1 class="page-title"><?php esc_html_e( 'Oops! That page can&rsquo;t be found.', 'flatsome' ); ?></h1>
						</header>
						<div class="page-content">
							<p><?php esc_html_e( 'It looks like nothing was found at this location. Maybe try one of the links below or a search?', 'flatsome' ); ?></p>
							<?php get_search_form(); ?>
						</div>
					</div>
				</div>
			</section>
		</main>
	</div>
<?php endif; ?>
<?php do_action( 'flatsome_after_404' ); ?>
<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/archive-featured_item.php
================================================
<?php
/**
 * Featured Item archive template.
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

get_header(); ?>

<div class="portfolio-page-wrapper portfolio-archive page-featured-item">
	<?php get_template_part('template-parts/portfolio/archive-portfolio', flatsome_option('portfolio_archive_layout')); ?>
</div>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/comments.php
================================================
<?php
/**
 * The template for displaying comments.
 *
 * This is the template that displays the area of the page that contains both the current comments
 * and the comment form.
 *
 * @link https://codex.wordpress.org/Template_Hierarchy
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

/*
 * If the current post is protected by a password and
 * the visitor has not yet entered the password we will
 * return early without loading the comments.
 */
if ( post_password_required() ) {
	return;
}
?>

<?php do_action('flatsome_before_comments'); ?>

<div id="comments" class="comments-area">

	<?php // You can start editing here -- including this comment! ?>

	<?php if ( have_comments() ) : ?>
		<h3 class="comments-title uppercase">
			<?php
				printf( // WPCS: XSS OK.
					/* translators: %1$s: Comment count, %2$s: Comment title */
					esc_html( _nx( 'One thought on &ldquo;%2$s&rdquo;', '%1$s thoughts on &ldquo;%2$s&rdquo;', get_comments_number(), 'comments title', 'flatsome' ) ),
					number_format_i18n( get_comments_number() ),
					'<span>' . get_the_title() . '</span>'
				);
			?>
		</h3>

		<ol class="comment-list">
			<?php
				wp_list_comments( array( 'callback' => 'flatsome_comment' ) );
			?>
		</ol>

		<?php if ( get_comment_pages_count() > 1 && get_option( 'page_comments' ) ) : // Are there comments to navigate through? ?>
		<nav id="comment-nav-below" class="navigation comment-navigation" role="navigation">
			<h2 class="screen-reader-text"><?php esc_html_e( 'Comment navigation', 'flatsome' ); ?></h2>
			<div class="nav-links nex-prev-nav">
				<div class="nav-previous"><?php previous_comments_link( esc_html__( 'Older Comments', 'flatsome' ) ); ?></div>
				<div class="nav-next"><?php next_comments_link( esc_html__( 'Newer Comments', 'flatsome' ) ); ?></div>
			</div>
		</nav>
		<?php endif; // Check for comment navigation. ?>

	<?php endif; // Check for have_comments(). ?>

	<?php
		// If comments are closed and there are comments, let's leave a little note, shall we?
		if ( ! comments_open() && get_comments_number() && post_type_supports( get_post_type(), 'comments' ) ) :
	?>
		<p class="no-comments"><?php esc_html_e( 'Comments are closed.', 'flatsome' ); ?></p>
	<?php endif; ?>

	<?php comment_form(); ?>

</div>



================================================
FILE: wp-content/themes/flatsome/footer.php
================================================
<?php
/**
 * The template for displaying the footer.
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

global $flatsome_opt;
?>

</main>

<footer id="footer" class="footer-wrapper">

	<?php do_action('flatsome_footer'); ?>

</footer>

</div>

<?php wp_footer(); ?>

</body>
</html>



================================================
FILE: wp-content/themes/flatsome/functions.php
================================================
<?php
/**
 * Flatsome functions and definitions
 *
 * @package flatsome
 */

require get_template_directory() . '/inc/init.php';

flatsome()->init();

/**
 * It's not recommended to add any custom code here. Please use a child theme
 * so that your customizations aren't lost during updates.
 *
 * Learn more here: https://developer.wordpress.org/themes/advanced-topics/child-themes/
 */



================================================
FILE: wp-content/themes/flatsome/header.php
================================================
<?php
/**
 * Header template.
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="<?php flatsome_html_classes(); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<link rel="profile" href="http://gmpg.org/xfn/11" />
	<link rel="pingback" href="<?php bloginfo( 'pingback_url' ); ?>" />

	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>

<?php do_action( 'flatsome_after_body_open' ); ?>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'flatsome' ); ?></a>

<div id="wrapper">

	<?php do_action( 'flatsome_before_header' ); ?>

	<header id="header" class="header <?php flatsome_header_classes(); ?>">
		<div class="header-wrapper">
			<?php get_template_part( 'template-parts/header/header', 'wrapper' ); ?>
		</div>
	</header>

	<?php do_action( 'flatsome_after_header' ); ?>

	<main id="main" class="<?php flatsome_main_classes(); ?>">



================================================
FILE: wp-content/themes/flatsome/image.php
================================================
<?php
/**
 * The template for displaying image attachments.
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

get_header();
?>

	<div id="primary" class="content-area image-attachment page-wrapper">
		<div id="content" class="site-content" role="main">
			<div class="row">
				<div class="large-12 columns">

				<?php while ( have_posts() ) : the_post(); ?>

					<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
						<header class="entry-header">
							<h1 class="entry-title"><?php the_title(); ?></h1>

							<div class="entry-meta">
								<?php
									$metadata = wp_get_attachment_metadata();
									if ( $metadata ) {
										printf( __( 'Published <span class="entry-date"><time class="entry-date" datetime="%1$s">%2$s</time></span> at <a href="%3$s" title="Link to full-size image">%4$s &times; %5$s</a> in <a href="%6$s" title="Return to %7$s" rel="gallery">%8$s</a>', 'flatsome' ),
											esc_attr( get_the_date( 'c' ) ),
											esc_html( get_the_date() ),
											wp_get_attachment_url(),
											absint( $metadata['width'] ),
											absint( $metadata['height'] ),
											get_permalink( $post->post_parent ),
											esc_attr( strip_tags( get_the_title( $post->post_parent ) ) ),
											get_the_title( $post->post_parent )
										);
									}
								?>
								<?php edit_post_link( __( 'Edit', 'flatsome' ), '<span class="sep"> | </span> <span class="edit-link">', '</span>' ); ?>
							</div>
						</header>

						<div class="entry-content">

							<div class="entry-attachment">
								<div class="attachment">
									<?php
										/**
										 * Grab the IDs of all the image attachments in a gallery so we can get the URL of the next adjacent image in a gallery,
										 * or the first image (if we're looking at the last image in a gallery), or, in a gallery of one, just the link to that image file
										 */
										$attachments = array_values( get_children( array(
											'post_parent'    => $post->post_parent,
											'post_status'    => 'inherit',
											'post_type'      => 'attachment',
											'post_mime_type' => 'image',
											'order'          => 'ASC',
											'orderby'        => 'menu_order ID'
										) ) );
										foreach ( $attachments as $k => $attachment ) {
											if ( $attachment->ID == $post->ID )
												break;
										}
										$k++;
										// If there is more than 1 attachment in a gallery
										if ( count( $attachments ) > 1 ) {
											if ( isset( $attachments[ $k ] ) )
												// get the URL of the next image attachment
												$next_attachment_url = get_attachment_link( $attachments[ $k ]->ID );
											else
												// or get the URL of the first image attachment
												$next_attachment_url = get_attachment_link( $attachments[ 0 ]->ID );
										} else {
											// or, if there's only 1 image, get the URL of the image
											$next_attachment_url = wp_get_attachment_url();
										}
									?>

									<a href="<?php echo $next_attachment_url; ?>" title="<?php the_title_attribute(); ?>" rel="attachment"><?php
										$attachment_size = apply_filters( 'flatsome_attachment_size', array( 1200, 1200 ) ); // Filterable image size.
										echo wp_get_attachment_image( $post->ID, $attachment_size );
									?></a>
								</div>

								<?php if ( ! empty( $post->post_excerpt ) ) : ?>
								<div class="entry-caption">
									<?php the_excerpt(); ?>
								</div>
								<?php endif; ?>
							</div>

							<?php the_content(); ?>
							<?php
								wp_link_pages();
							?>

						</div>

						<footer class="entry-meta">
							<?php if ( comments_open() && pings_open() ) : // Comments and trackbacks open ?>
								<?php printf( __( '<a class="comment-link" href="#respond" title="Post a comment">Post a comment</a> or leave a trackback: <a class="trackback-link" href="%s" title="Trackback URL for your post" rel="trackback">Trackback URL</a>.', 'flatsome' ), get_trackback_url() ); ?>
							<?php elseif ( ! comments_open() && pings_open() ) : // Only trackbacks open ?>
								<?php printf( __( 'Comments are closed, but you can leave a trackback: <a class="trackback-link" href="%s" title="Trackback URL for your post" rel="trackback">Trackback URL</a>.', 'flatsome' ), get_trackback_url() ); ?>
							<?php elseif ( comments_open() && ! pings_open() ) : // Only comments open ?>
								<?php _e( 'Trackbacks are closed, but you can <a class="comment-link" href="#respond" title="Post a comment">post a comment</a>.', 'flatsome' ); ?>
							<?php elseif ( ! comments_open() && ! pings_open() ) : // Comments and trackbacks closed ?>
								<?php _e( 'Both comments and trackbacks are currently closed.', 'flatsome' ); ?>
							<?php endif; ?>
							<?php edit_post_link( __( 'Edit', 'flatsome' ), ' <span class="edit-link">', '</span>' ); ?>
						</footer>


							<nav role="navigation" id="image-navigation" class="navigation-image">
								<div class="nav-previous"><?php previous_image_link( false, __( '<span class="meta-nav">&larr;</span> Previous', 'flatsome' ) ); ?></div>
								<div class="nav-next"><?php next_image_link( false, __( 'Next <span class="meta-nav">&rarr;</span>', 'flatsome' ) ); ?></div>
							</nav>
					</article>

					<?php
						// If comments are open or we have at least one comment, load up the comment template
						if ( comments_open() || '0' != get_comments_number() )
							comments_template();
					?>

				<?php endwhile; // end of the loop. ?>
			</div>
			</div>
		</div>
	</div>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/index.php
================================================
<?php
/**
 * The blog template file.
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

get_header();

?>

<div id="content" class="blog-wrapper blog-archive page-wrapper">
		<?php get_template_part( 'template-parts/posts/layout', get_theme_mod('blog_layout','right-sidebar') ); ?>
</div>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/maintenance.php
================================================
<?php
/**
 * Maintenance template.
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="<?php flatsome_html_classes(); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<link rel="profile" href="http://gmpg.org/xfn/11" />
	<link rel="pingback" href="<?php bloginfo( 'pingback_url' ); ?>" />

	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>

<?php do_action( 'flatsome_after_body_open' ); ?>
<?php wp_body_open(); ?>

<div id="wrapper">
	<main id="main" class="<?php flatsome_main_classes(); ?>">
		<?php
		if ( flatsome_option( 'maintenance_mode_page' ) ) {
			$post = get_post( flatsome_option( 'maintenance_mode_page' ) );
			echo do_shortcode( $post->post_content );
		} else {
			$logo_url = do_shortcode( flatsome_option( 'site_logo' ) );
			echo do_shortcode( '[ux_banner bg_color="#fff" bg_overlay="rgba(255,255,255,.9)" height="100%"] [text_box animate="fadeInUp" text_color="dark"] [ux_image id="' . $logo_url . '" width="70%"] [divider] <p class="lead">' . flatsome_option( 'maintenance_mode_text' ) . '</p> [/text_box] [/ux_banner]' );
		}
		?>
	</main>
</div>
<?php wp_footer(); ?>
</body>
</html>



================================================
FILE: wp-content/themes/flatsome/page-blank-featured.php
================================================
<?php
/**
 * Template name: Page - Full Width - Parallax Title
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.18.0
 */

get_header(); ?>
<div class="parallax-title mb">
<?php while ( have_posts() ) : the_post(); ?>
	<?php ob_start(); ?>
	<header class="entry-header text-center relative">
		<h1 class="entry-title is-larger">
			<strong><?php the_title(); ?></strong>
		</h1>
		<div class="is-divider small"></div>
		<?php if( has_excerpt() ) { ?>
		<div class="lead">
			<?php echo do_shortcode(get_the_excerpt()); ?>
		</div>
		<?php } ?>
	</header>
	<?php
	$bg = '#333';
	if( has_post_thumbnail() ) $bg = get_post_thumbnail_id();
	$header_html = ob_get_contents();
	$header_html = '[ux_banner animate="fadeInUp" bg_overlay="#000" parallax="2" parallax_text="-1" height="300px" bg="'.$bg.'"]'.$header_html.'[/ux_banner]';
	ob_end_clean();
	echo do_shortcode($header_html); ?>
<?php endwhile; // end of the loop. ?>
</div>

<div id="content" role="main">

	<?php while ( have_posts() ) : the_post(); ?>

		<?php the_content(); ?>

		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>

	<?php endwhile; // end of the loop. ?>

</div>
<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/page-blank-landingpage.php
================================================
<?php
/**
 * Template name: Page - No Header / No Footer
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.18.0
 */

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="<?php flatsome_html_classes(); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<link rel="profile" href="http://gmpg.org/xfn/11" />
	<link rel="pingback" href="<?php bloginfo( 'pingback_url' ); ?>" />

	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>

<?php do_action( 'flatsome_after_body_open' ); ?>
<?php wp_body_open(); ?>

<?php do_action('flatsome_before_page' ); ?>
<?php do_action('flatsome_after_header'); ?>
<div id="wrapper">

	<div id="main" class="<?php flatsome_main_classes();  ?>">

	<?php while ( have_posts() ) : the_post(); ?>

		<?php the_content(); ?>

		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>

	<?php endwhile; // end of the loop. ?>

	</div>

</div>
<?php do_action( 'flatsome_after_page' ); ?>

<?php wp_footer(); ?>
</body>
</html>



================================================
FILE: wp-content/themes/flatsome/page-blank-sub-nav-vertical.php
================================================
<?php
/**
 * Template name: Page - Vertical Sub-Nav
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

get_header(); ?>

<?php do_action( 'flatsome_before_page' ); ?>

<div class="page-wrapper page-vertical-nav">
<div class="row">
<div class="large-3 col col-border">
	<h3 class="uppercase"><?php echo get_the_title($post->post_parent); ?></h3>

	 <?php
    if ( is_page() && $post->post_parent )
		$childpages = wp_list_pages( 'sort_column=menu_order&title_li=&child_of=' . $post->post_parent . '&echo=0' );
	else
		$childpages = wp_list_pages( 'sort_column=menu_order&title_li=&child_of=' . $post->ID . '&echo=0' );
	if ( $childpages ) {
		$childpages = str_replace("current_page_item","active current_page_item", $childpages);
		$string = '<ul class="tabs-nav nav nav-uppercase nav-vertical nav-line">' . $childpages . '</ul>';
	}

	echo $string;

	?>
</div>

<div class="large-9 col">
	<div class="tabs-inner active">
			<header class="entry-header">
				<h1 class="entry-title"><?php the_title(); ?></h1>
			</header>

			<div id="content" role="main">

				<?php while ( have_posts() ) : the_post(); ?>

					<?php the_content(); ?>

					<?php
					if ( comments_open() || get_comments_number() ) {
						comments_template();
					}
					?>

				<?php endwhile; // end of the loop. ?>

			</div>

	</div>
	</div>
</div>
</div>

<?php do_action( 'flatsome_after_page' ); ?>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/page-blank-title-center.php
================================================
<?php
/**
 * Template name: Page - Container - Center Title
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

get_header();
?>

<?php do_action( 'flatsome_before_page' ); ?>

<div class="row page-wrapper">
	<div id="content" class="large-12 col" role="main">

			<?php while ( have_posts() ) : the_post(); ?>
						<header class="entry-header text-center">
							<h1 class="entry-title"><?php the_title(); ?></h1>
							<div class="is-divider medium"></div>
						</header>

						<div class="entry-content">
							<?php the_content(); ?>

							<?php
							if ( comments_open() || get_comments_number() ) {
								comments_template();
							}
							?>
						</div>

			<?php endwhile; // end of the loop. ?>

	</div>
</div>

<?php do_action( 'flatsome_after_page' ); ?>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/page-blank.php
================================================
<?php
/**
 * Template name: Page - Full Width
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.18.0
 */

get_header(); ?>

<?php do_action( 'flatsome_before_page' ); ?>

<div id="content" role="main" class="content-area">

		<?php while ( have_posts() ) : the_post(); ?>

			<?php the_content(); ?>

			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>

		<?php endwhile; // end of the loop. ?>

</div>

<?php do_action( 'flatsome_after_page' ); ?>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/page-cart.php
================================================
<?php
/**
 * Template name: WooCommerce - Cart
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

wc_get_template_part('checkout/layouts/checkout', get_theme_mod('cart_layout'));

?>



================================================
FILE: wp-content/themes/flatsome/page-checkout.php
================================================
<?php
/**
 * Template name: WooCommerce - Checkout
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

wc_get_template_part('checkout/layouts/checkout', get_theme_mod('checkout_layout'));

?>



================================================
FILE: wp-content/themes/flatsome/page-featured-items-3col.php
================================================
<?php
/**
 * Template name: Portfolio
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

get_header(); ?>

<div class="portfolio-page-wrapper portfolio-archive page-featured-item">
	<?php get_template_part('template-parts/portfolio/archive-portfolio', flatsome_option('portfolio_archive_layout')); ?>

	<?php while ( have_posts() ) : the_post(); ?>
		<div class="container">
			<?php the_content(); ?>
		</div>
	<?php endwhile; // end of the loop. ?>
</div>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/page-featured-items-4col.php
================================================
<?php
/**
 * Template name: Portfolio
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

get_header(); ?>

<div class="portfolio-page-wrapper portfolio-archive page-featured-item">
	<?php get_template_part('template-parts/portfolio/archive-portfolio', flatsome_option('portfolio_archive_layout')); ?>

	<?php while ( have_posts() ) : the_post(); ?>
		<div class="container">
			<?php the_content(); ?>
		</div>
	<?php endwhile; // end of the loop. ?>
</div>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/page-header-on-scroll.php
================================================
<?php
/**
 * Template name: Page - Full Width - Header on Scroll
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.18.0
 */

get_header(); ?>

<?php do_action( 'flatsome_before_page' ); ?>

<div id="content" role="main">
			<?php while ( have_posts() ) : the_post(); ?>

				<?php the_content(); ?>

				<?php
				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
				?>

			<?php endwhile; // end of the loop. ?>
</div>

<?php do_action( 'flatsome_after_page' ); ?>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/page-left-sidebar.php
================================================
<?php
/**
 * Template name: Page - Left Sidebar
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

get_header(); ?>

<?php do_action( 'flatsome_before_page' ); ?>

<div  class="page-wrapper page-left-sidebar">
	<div class="row">
		<div id="content" class="large-9 right col" role="main">
			<div class="page-inner">
				<?php if(get_theme_mod('default_title', 0)){ ?>
					<header class="entry-header">
						<h1 class="entry-title mb uppercase"><?php the_title(); ?></h1>
					</header>
				<?php } ?>
				<?php while ( have_posts() ) : the_post(); ?>

					<?php the_content(); ?>

					<?php
					if ( comments_open() || get_comments_number() ) {
						comments_template();
					}
					?>

				<?php endwhile; // end of the loop. ?>
			</div>
		</div>

		<div class="large-3 col col-first col-divided">
		<?php get_sidebar(); ?>
		</div>
	</div>
</div>


<?php do_action( 'flatsome_after_page' ); ?>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/page-my-account.php
================================================
<?php
/**
 * Template name: WooCommerce - My Account
 *
 * This template adds My account to the sidebar.
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.19.0
 */

get_header(); ?>

<?php do_action( 'flatsome_before_page' ); ?>

<?php wc_get_template( 'myaccount/header.php' ); ?>

<div class="page-wrapper my-account mb">
	<div class="container" role="main">

		<?php if ( is_user_logged_in() ) { ?>

			<div class="row vertical-tabs">
				<div class="large-3 col col-border">
					<?php wc_get_template( 'myaccount/account-user.php' ); ?>

					<?php do_action( 'woocommerce_before_account_navigation' ); ?>

					<nav class="woocommerce-MyAccount-navigation" aria-label="<?php esc_html_e( 'Account pages', 'woocommerce' ); ?>">
						<ul id="my-account-nav" class="account-nav nav nav-line nav-uppercase nav-vertical mt-half">
							<?php wc_get_template( 'myaccount/account-links.php' ); ?>
						</ul>
					</nav>

					<?php do_action( 'woocommerce_after_account_navigation' ); ?>
				</div>

				<div class="large-9 col">
					<?php while ( have_posts() ) : the_post(); ?>
						<?php the_content(); ?>
					<?php endwhile; // end of the loop. ?>
				</div>
			</div>

		<?php } else { ?>

			<?php while ( have_posts() ) : the_post(); ?>

				<?php the_content(); ?>

			<?php endwhile; // end of the loop. ?>

		<?php } ?>

	</div>
</div>

<?php do_action( 'flatsome_after_page' ); ?>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/page-right-sidebar.php
================================================
<?php
/**
 * Template name: Page - Right Sidebar
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

get_header(); ?>

<?php do_action( 'flatsome_before_page' ); ?>

<div class="page-wrapper page-right-sidebar">
<div class="row">

<div id="content" class="large-9 left col col-divided" role="main">
	<div class="page-inner">
		<?php if(get_theme_mod('default_title', 0)){ ?>
			<header class="entry-header">
				<h1 class="entry-title mb uppercase"><?php the_title(); ?></h1>
			</header>
		<?php } ?>
		<?php while ( have_posts() ) : the_post(); ?>

			<?php the_content(); ?>

			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>

		<?php endwhile; // end of the loop. ?>
	</div>
</div>

<div class="large-3 col">
	<?php get_sidebar(); ?>
</div>

</div>
</div>

<?php do_action( 'flatsome_after_page' ); ?>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/page-single-page-nav-transparent-light.php
================================================
<?php
/**
 * Template name: Page - Single Page Nav - Transparent Header - Light Text
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.18.0
 */

get_header(); ?>

<?php do_action( 'flatsome_before_page' ); ?>

<div id="content" role="main">
			<?php while ( have_posts() ) : the_post(); ?>

				<?php the_content(); ?>

				<?php
				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
				?>

			<?php endwhile; // end of the loop. ?>
</div>

<?php do_action( 'flatsome_after_page' ); ?>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/page-single-page-nav-transparent.php
================================================
<?php
/**
 * Template name: Page - Single Page Nav - Transparent Header
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.18.0
 */

get_header(); ?>

<?php do_action( 'flatsome_before_page' ); ?>

<div id="content" role="main">
			<?php while ( have_posts() ) : the_post(); ?>

				<?php the_content(); ?>

				<?php
				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
				?>

			<?php endwhile; // end of the loop. ?>
</div>

<?php do_action( 'flatsome_after_page' ); ?>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/page-single-page-nav.php
================================================
<?php
/**
 * Template name: Page - Single Page Nav
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.18.0
 */

get_header(); ?>

<?php do_action( 'flatsome_before_page' ); ?>

<div id="content" role="main">
			<?php while ( have_posts() ) : the_post(); ?>

				<?php the_content(); ?>

				<?php
				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
				?>

			<?php endwhile; // end of the loop. ?>
</div>

<?php do_action( 'flatsome_after_page' ); ?>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/page-transparent-header-light.php
================================================
<?php
/**
 * Template name: Page - Full Width - Transparent Header - Light Text
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.18.0
 */

get_header(); ?>

<?php do_action( 'flatsome_before_page' ); ?>

<div id="content" role="main">
			<?php while ( have_posts() ) : the_post(); ?>

				<?php the_content(); ?>

				<?php
				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
				?>

			<?php endwhile; // end of the loop. ?>
</div>

<?php do_action( 'flatsome_after_page' ); ?>

<?php get_footer(); ?>





================================================
FILE: wp-content/themes/flatsome/page-transparent-header.php
================================================
<?php
/**
 * Template name: Page - Full Width - Transparent Header
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.18.0
 */

get_header(); ?>

<?php do_action( 'flatsome_before_page' ); ?>

<div id="content" role="main">
			<?php while ( have_posts() ) : the_post(); ?>

				<?php the_content(); ?>

				<?php
				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
				?>

			<?php endwhile; // end of the loop. ?>
</div>

<?php do_action( 'flatsome_after_page' ); ?>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/page.php
================================================
<?php
/**
 * The template for displaying all pages.
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

if(flatsome_option('pages_template') != 'default') {

	// Get default template from theme options.
	get_template_part('page', flatsome_option('pages_template'));
	return;

} else {

get_header();
do_action( 'flatsome_before_page' ); ?>
<div id="content" class="content-area page-wrapper" role="main">
	<div class="row row-main">
		<div class="large-12 col">
			<div class="col-inner">

				<?php if(get_theme_mod('default_title', 0)){ ?>
				<header class="entry-header">
					<h1 class="entry-title mb uppercase"><?php the_title(); ?></h1>
				</header>
				<?php } ?>

				<?php while ( have_posts() ) : the_post(); ?>
					<?php do_action( 'flatsome_before_page_content' ); ?>

						<?php the_content(); ?>

					<?php
					if ( comments_open() || get_comments_number() ) {
						comments_template();
					}
					?>

					<?php do_action( 'flatsome_after_page_content' ); ?>
				<?php endwhile; // end of the loop. ?>
			</div>
		</div>
	</div>
</div>

<?php
do_action( 'flatsome_after_page' );
get_footer();

}

?>



================================================
FILE: wp-content/themes/flatsome/rtl.css
================================================
/*
	Custom RTL css.
*/



================================================
FILE: wp-content/themes/flatsome/search.php
================================================
<?php
/**
 * The blog template file.
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

get_header();

?>

<div id="content" class="blog-wrapper blog-archive page-wrapper">
		<?php get_template_part( 'template-parts/posts/layout', get_theme_mod('blog_layout','right-sidebar') ); ?>
</div>


<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/searchform.php
================================================
<?php
/**
 * The template for displaying search forms in flatsome
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

$placeholder = __( 'Search', 'woocommerce' ).'&hellip;';
if(get_theme_mod('search_placeholder')) $placeholder = get_theme_mod('search_placeholder');
?>
<form method="get" class="searchform" action="<?php echo esc_url( home_url( '/' ) ); ?>" role="search">
		<div class="flex-row relative">
			<div class="flex-col flex-grow">
	   	   <input type="search" class="search-field mb-0" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" id="s" placeholder="<?php echo $placeholder; ?>" />
			</div>
			<div class="flex-col">
				<button type="submit" class="ux-search-submit submit-button secondary button icon mb-0" aria-label="<?php esc_attr_e( 'Submit', 'flatsome' ); ?>">
					<?php echo get_flatsome_icon('icon-search'); ?>
				</button>
			</div>
		</div>
    <div class="live-search-results text-left z-top"></div>
</form>



================================================
FILE: wp-content/themes/flatsome/sidebar.php
================================================
<?php
/**
 * The Sidebar containing the main widget areas.
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

?>
<div id="secondary" class="widget-area <?php flatsome_sidebar_classes(); ?>" role="complementary">
	<?php do_action( 'before_sidebar' ); ?>
	<?php if ( ! dynamic_sidebar( 'sidebar-main' ) ) : ?>
	<?php endif; // end sidebar widget area ?>
</div>



================================================
FILE: wp-content/themes/flatsome/single-blocks.php
================================================
<?php
/**
 * The Template for previewing blocks.
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

show_admin_bar(false);
if ( ! current_user_can( 'edit_posts' ) ) die;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<link rel="profile" href="http://gmpg.org/xfn/11" />
	<link rel="pingback" href="<?php bloginfo( 'pingback_url' ); ?>" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php do_action('flatsome_before_page' ); ?>
<?php do_action('flatsome_after_header'); ?>
<div id="wrapper">

	<div id="main" class="<?php flatsome_main_classes();  ?>">

	<?php while ( have_posts() ) : the_post(); ?>
		<?php the_content(); ?>
	<?php endwhile; // end of the loop. ?>

	</div>

</div>
<?php do_action( 'flatsome_after_page' ); ?>

<?php wp_footer(); ?>
<style>.demo_store{display: none!important} html{margin-top: 0px!important}</style>

</body>
</html>



================================================
FILE: wp-content/themes/flatsome/single-featured_item.php
================================================
<?php
/**
 * The template for a single featured item.
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

get_header(); ?>

<div class="portfolio-page-wrapper portfolio-single-page">
	<?php get_template_part('template-parts/portfolio/single-portfolio', flatsome_option('portfolio_layout')); ?>
</div>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/single.php
================================================
<?php
/**
 * The blog template file.
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

get_header();

?>

<div id="content" class="blog-wrapper blog-single page-wrapper">
	<?php get_template_part( 'template-parts/posts/layout', get_theme_mod('blog_post_layout','right-sidebar') ); ?>
</div>

<?php get_footer();



================================================
FILE: wp-content/themes/flatsome/style.css
================================================
/*
Theme Name:           Flatsome
Theme URI:            http://flatsome.uxthemes.com
Author:               UX-Themes
Author URI:           https://uxthemes.com
Description:          Multi-Purpose Responsive WooCommerce Theme
Version:              3.19.6
Requires at least:    6.4
Requires PHP:         7.4
WC requires at least: 8.3
Text Domain:          flatsome
License:              https://themeforest.net/licenses
License URI:          https://themeforest.net/licenses
*/


/***************
All custom CSS should be added to Flatsome > Advanced > Custom CSS,
or in the style.css of a Child Theme.
***************/



================================================
FILE: wp-content/themes/flatsome/taxonomy-featured_item_category.php
================================================
<?php
/**
 * Featured Item category template.
 *
 * @package          Flatsome\Templates
 * @flatsome-version 3.16.0
 */

get_header(); ?>

<div class="portfolio-page-wrapper portfolio-archive page-featured-item">
	<?php get_template_part('template-parts/portfolio/archive-portfolio', flatsome_option('portfolio_archive_layout')); ?>
</div>

<?php get_footer(); ?>



================================================
FILE: wp-content/themes/flatsome/wpml-config.xml
================================================
<wpml-config>
	<custom-fields>
		<custom-field action="translate">wc_productdata_options</custom-field>
	</custom-fields>
	<custom-fields-texts>
		<key name="wc_productdata_options">
			<key name="*">
				<key name="*">
					<key name="*"/>
				</key>
			</key>
		</key>
	</custom-fields-texts>
	<custom-types>
		<custom-type translate="1">blocks</custom-type>
		<custom-type translate="1">featured_item</custom-type>
	</custom-types>
	<taxonomies>
		<taxonomy translate="1">block_categories</taxonomy>
		<taxonomy translate="1">featured_item_category</taxonomy>
		<taxonomy translate="0">featured_item_tag</taxonomy>
	</taxonomies>
	<admin-texts>
		<key name="theme_mods_flatsome">
			<key name="404_block"/>
			<key name="account_login_lightbox_side_panel_bg_image"/>
			<key name="account_login_lightbox_side_panel_block"/>
			<key name="blog_after_post"/>
			<key name="blog_header"/>
			<key name="catalog_mode_header"/>
			<key name="catalog_mode_lightbox"/>
			<key name="catalog_mode_product"/>
			<key name="category_filter_text"/>
			<key name="contact_whatsapp"/>
			<key name="contact_whatsapp_label"/>
			<key name="contact_email"/>
			<key name="contact_email_label"/>
			<key name="contact_hours_details"/>
			<key name="contact_location"/>
			<key name="contact_location_label"/>
			<key name="contact_phone"/>
			<key name="cookie_notice_text"/>
			<key name="featured_items_page"/>
			<key name="footer_block"/>
			<key name="footer_left_text"/>
			<key name="footer_right_text"/>
			<key name="header_button_1"/>
			<key name="header_button_1_link"/>
			<key name="header_button_2"/>
			<key name="header_button_2_link"/>
			<key name="header_nav_vertical_tagline"/>
			<key name="header_nav_vertical_text"/>
			<key name="header_newsletter_block"/>
			<key name="header_newsletter_label"/>
			<key name="header_newsletter_shortcode"/>
			<key name="header_newsletter_sub_title"/>
			<key name="header_newsletter_title"/>
			<key name="header_wishlist_label"/>
			<key name="html_after_add_to_cart"/>
			<key name="html_after_footer"/>
			<key name="html_after_header"/>
			<key name="html_before_add_to_cart"/>
			<key name="html_before_footer"/>
			<key name="html_cart_footer"/>
			<key name="html_cart_header"/>
			<key name="html_cart_sidebar"/>
			<key name="html_checkout_sidebar"/>
			<key name="html_intro"/>
			<key name="html_scripts_after_body"/>
			<key name="html_scripts_before_body"/>
			<key name="html_scripts_footer"/>
			<key name="html_scripts_header"/>
			<key name="html_shop_page"/>
			<key name="html_shop_page_content"/>
			<key name="html_thank_you"/>
			<key name="logo_link"/>
			<key name="maintenance_mode_text"/>
			<key name="mobile_sidebar_tab_text"/>
			<key name="mobile_sidebar_tab_2_text"/>
			<key name="mobile_sidebar_top_content"/>
			<key name="nav_position_text"/>
			<key name="nav_position_text_top"/>
			<key name="privacy_policy_page"/>
			<key name="sale_bubble_percentage_formatting"/>
			<key name="sale_bubble_text"/>
			<key name="search_placeholder"/>
			<key name="shop_aside_title"/>
			<key name="site_logo"/>
			<key name="site_logo_dark"/>
			<key name="site_logo_sticky"/>
			<key name="tab_content"/>
			<key name="tab_title"/>
			<key name="top_right_text"/>
			<key name="topbar_left"/>
			<key name="topbar_right"/>
		</key>
	</admin-texts>
	<shortcodes>
		<shortcode>
			<tag>ux_countdown</tag>
			<attributes>
				<attribute>t_week</attribute>
				<attribute>t_day</attribute>
				<attribute>t_hour</attribute>
				<attribute>t_min</attribute>
				<attribute>t_sec</attribute>
				<attribute>t_week_p</attribute>
				<attribute>t_day_p</attribute>
				<attribute>t_hour_p</attribute>
				<attribute>t_min_p</attribute>
				<attribute>t_sec_p</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>accordion</tag>
			<attributes>
				<attribute>title</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>accordion-item</tag>
			<attributes>
				<attribute>title</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>blog_posts</tag>
			<attributes>
				<attribute>readmore</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>button</tag>
			<attributes>
				<attribute>text</attribute>
				<attribute type="link">link</attribute>
				<attribute>tooltip</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>featured_box</tag>
			<attributes>
				<attribute>title</attribute>
				<attribute>title_small</attribute>
				<attribute type="media-ids">img</attribute>
				<attribute type="link">link</attribute>
				<attribute>tooltip</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>page_header</tag>
			<attributes>
				<attribute>title</attribute>
				<attribute>sub_title</attribute>
			</attributes>
		</shortcode>
<!--		<shortcode>-->
<!--			<tag>ux_portfolio</tag>-->
<!--			<attributes>-->
<!--				<attribute type="link">link?</attribute>-->
<!--				<attribute>sub_title?</attribute>-->
<!--			</attributes>-->
<!--		</shortcode>-->
		<shortcode>
			<tag>ux_price_table</tag>
			<attributes>
				<attribute>title</attribute>
				<attribute>description</attribute>
				<attribute>button_text</attribute>
				<attribute type="link">button_link</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>bullet_item</tag>
			<attributes>
				<attribute>text</attribute>
				<attribute>tooltip</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>ux_product_categories</tag>
			<attributes>
				<attribute>title</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>ux_product_categories_grid</tag>
			<attributes>
				<attribute>title</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>ux_product_flip</tag>
			<attributes>
				<attribute>title</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>row</tag>
			<attributes>
				<attribute>label</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>row_inner</tag>
			<attributes>
				<attribute>label</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>row_inner_1</tag>
			<attributes>
				<attribute>label</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>row_inner_2</tag>
			<attributes>
				<attribute>label</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>col</tag>
			<attributes>
				<attribute>label</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>col_inner</tag>
			<attributes>
				<attribute>label</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>col_inner_1</tag>
			<attributes>
				<attribute>label</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>col_inner_2</tag>
			<attributes>
				<attribute>label</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>section</tag>
			<attributes>
				<attribute type="media-ids">bg</attribute>
				<attribute>label</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>section_inner</tag>
			<attributes>
				<attribute type="media-ids">bg</attribute>
				<attribute>label</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>share</tag>
			<attributes>
				<attribute>title</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>follow</tag>
			<attributes>
				<attribute>title</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>tab</tag>
			<attributes>
				<attribute>title</attribute>
				<attribute>title_small</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>tabgroup</tag>
			<attributes>
				<attribute>title</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>tabgroup_vertical</tag>
			<attributes>
				<attribute>title</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>team_member</tag>
			<attributes>
				<attribute>title</attribute>
				<attribute type="media-ids">img</attribute>
				<attribute type="link">link</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>testimonial</tag>
			<attributes>
				<attribute type="link">link</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>text_box</tag>
		</shortcode>
		<shortcode>
			<tag>title</tag>
			<attributes>
				<attribute>text</attribute>
				<attribute>sub_text</attribute>
				<attribute type="link">link</attribute>
				<attribute>link_text</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>ux_banner</tag>
			<attributes>
				<attribute type="media-ids">bg</attribute>
				<attribute type="link">link</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>ux_gallery</tag>
			<attributes>
				<attribute type="media-ids">ids</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>ux_hotspot</tag>
			<attributes>
				<attribute>text</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>ux_html</tag>
			<attributes>
				<attribute>label</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>ux_image</tag>
			<attributes>
				<attribute type="media-ids">id</attribute>
				<attribute type="link">link</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>ux_image_box</tag>
			<attributes>
				<attribute type="media-ids">img</attribute>
				<attribute type="link">link</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>logo</tag>
			<attributes>
				<attribute>title</attribute>
				<attribute type="media-ids">img</attribute>
				<attribute type="link">link</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>ux_lottie</tag>
			<attributes>
				<attribute>path</attribute>
				<attribute type="link">link</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>ux_menu</tag>
		</shortcode>
		<shortcode>
			<tag>ux_menu_title</tag>
			<attributes>
				<attribute>text</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>ux_menu_link</tag>
			<attributes>
				<attribute>text</attribute>
				<attribute type="link">link</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>ux_pages</tag>
			<attributes>
				<attribute>title</attribute>
				<attribute type="link">link</attribute>
			</attributes>
		</shortcode>
		<shortcode>
			<tag>ux_payment_icons</tag>
			<attributes>
				<attribute type="link">link</attribute>
			</attributes>
		</shortcode>
<!--		<shortcode>-->
<!--			<tag>ux_products</tag>-->
<!--			<attributes>-->
<!--				<attribute>title?</attribute>-->
<!--			</attributes>-->
<!--		</shortcode>-->
<!--		<shortcode>-->
<!--			<tag>ux_products_list</tag>-->
<!--			<attributes>-->
<!--				<attribute>title?</attribute>-->
<!--			</attributes>-->
<!--		</shortcode>-->
		<shortcode>
			<tag>ux_slider</tag>
		</shortcode>
		<shortcode>
			<tag>ux_stack</tag>
		</shortcode>
		<shortcode>
			<tag>ux_stack_inner</tag>
		</shortcode>
		<shortcode>
			<tag>ux_stack_inner_1</tag>
		</shortcode>
		<shortcode>
			<tag>ux_stack_inner_2</tag>
		</shortcode>
		<shortcode>
			<tag>ux_text</tag>
		</shortcode>
		<shortcode>
			<tag>ux_video</tag>
			<attributes>
				<attribute type="media-url">url</attribute>
			</attributes>
		</shortcode>
	</shortcodes>
</wpml-config>
