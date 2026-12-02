# Fpoly Click — Studio Xử Lý Ảnh Trực Tuyến (PHP 8.x MVC)

Ứng dụng web chỉnh sửa ảnh trực tuyến xây dựng bằng **PHP 8.x thuần (OOP / MVC)**, **MySQL (PDO)**, **PHP GD Library**, **ZipArchive**, **cURL** và **Tailwind CSS (CDN)** — chạy mượt trên Laragon, XAMPP và cPanel Hosting.

## Tính năng chính

1. **Studio Chỉnh Ảnh Trực Tuyến (`/`):**
   - Tải ảnh JPG, PNG, WebP (tối đa 15MB), kiểm tra MIME thực tế bằng `finfo_file()`.
   - Cắt ảnh (Crop), Xoay (Rotate), Lật (Flip), Thay đổi kích thước (Resize giữ kênh Alpha).
   - Hiệu chỉnh Độ sáng, Tương phản, Làm mờ Gaussian, Làm sắc nét & 5 bộ lọc màu (Grayscale, Sepia, Invert, Cool Blue, Warm Vintage).
   - Đóng dấu bản quyền chữ (Text Watermark 5 vị trí + Lặp chéo) và Logo PNG trong suốt.
   - Xuất file JPG, PNG, WebP với tùy chọn chất lượng nén (10–100%).
2. **Xử Lý Hàng Loạt & Nén ZIP (`/batch`):**
   - Chọn tối đa 20 ảnh cùng lúc, tự động Resize, chuyển đổi WebP/JPG, gắn Watermark và tải về 1 file `.zip`.
3. **AI Xóa Phông Nền (`AiService`):**
   - Tích hợp Remove.bg API qua PHP cURL (giấu kín API Key ở server).
   - Có sẵn **Chế độ AI Demo (Local GD)** tự động chạy nếu chưa điền API Key, kèm bộ chọn nền nhanh (Trong suốt, Trắng hồ sơ, Xanh ảnh thẻ, Color Picker).
4. **Tài Khoản, Kho Dự Án Cá Nhân & Admin (`/history`, `/admin`):**
   - Đăng ký, Đăng nhập, Đổi mật khẩu (`PASSWORD_BCRYPT` + CSRF Token).
   - Lưu dự án kèm `edit_params_json` để mở lại chỉnh sửa tiếp, tải về hoặc xóa cả DB + file vật lý.
   - Admin Dashboard thống kê, khóa/mở khóa tài khoản, phân quyền và dọn dẹp file tạm (> 24h).

## Hướng dẫn cài đặt (Local & cPanel)

### 1. Yêu cầu PHP Extensions
Mở `php.ini` và đảm bảo đã bật các extension sau (trên cPanel mặc định đã bật):
```ini
extension=gd
extension=curl
extension=zip
extension=pdo_mysql
extension=fileinfo
```

### 2. Import Cơ sở dữ liệu
1. Tạo database `fpoly_click` trong phpMyAdmin hoặc MySQL CLI.
2. Import file `database.sql`.
3. Tài khoản Admin mặc định được tạo sẵn:
   - **Email:** `admin@fpolyclick.vn`
   - **Mật khẩu:** `Admin@123`

### 3. Cấu hình môi trường
Sao chép `.env.example` thành `.env` (hoặc dùng `config/config.example.php`):
```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=fpoly_click
DB_USER=root
DB_PASS=

AI_PROVIDER=removebg
REMOVE_BG_API_KEY=
```

### 4. Chạy Local nhanh bằng PHP CLI
```bash
php -S 127.0.0.1:8000 router.php
```
Mở trình duyệt tại `http://127.0.0.1:8000/`.
