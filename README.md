# FoundIt — Campus Lost & Found (PHPLab03 · 1B)

Web app PHP thuần (không framework) để sinh viên đăng tin nhặt được đồ: PDO + prepared statements,
đăng ký/đăng nhập, phân quyền theo vai trò **và** quyền sở hữu, upload ảnh an toàn.

## Chạy trên localhost (XAMPP)
1. Chép thư mục vào `htdocs/foundit`, bật Apache + MySQL.
2. `cp config.example.php config.php` rồi sửa thông số DB nếu cần.
3. phpMyAdmin → tab SQL → dán/Import `database/schema.sql` (tạo DB `foundit` + dữ liệu mẫu).
4. Mở `http://localhost/foundit/db_test.php` để kiểm tra kết nối, rồi `http://localhost/foundit/`.

Tài khoản mẫu: `admin / Admin@123` · `student / Student@123` · `lan / Lan@12345`.

## Cấu trúc
```
lib/        bootstrap, db (PDO), functions (e, CSRF, flash, validate_item), auth (can_manage_item, require_item_manager), upload (5 cửa)
partials/   header, footer, item_card, item_form
uploads/    items/ (ảnh tin), avatars/  — .htaccess tắt thực thi script
database/   schema.sql
```
Ảnh trong `sample-images/` dùng để test upload (`shell.jpg` là file PHP đổi đuôi, phải bị từ chối).
