-- FoundIt — Campus Lost & Found (PHPLab03 · 1B)
-- Chạy trong phpMyAdmin (tab SQL) hoặc:  mysql -u root -p < database/schema.sql
-- Sau khi import, ảnh seed nằm sẵn trong uploads/items/seed-*.jpg

SET NAMES utf8mb4;   -- đọc file này bằng UTF-8 dù client mặc định là latin1

CREATE DATABASE IF NOT EXISTS foundit
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foundit;

DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(30)  NOT NULL UNIQUE,
  email         VARCHAR(120) NOT NULL UNIQUE,
  full_name     VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,          -- chỉ lưu bản băm, không có cột password
  role          ENUM('admin','user') NOT NULL DEFAULT 'user',
  avatar        VARCHAR(100) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  title       VARCHAR(120) NOT NULL,
  description TEXT         NOT NULL,
  category    VARCHAR(20)  NOT NULL,            -- whitelist trong code: lib/functions.php
  location    VARCHAR(100) NOT NULL,
  found_date  DATE         NOT NULL,
  status      ENUM('open','returned') NOT NULL DEFAULT 'open',
  photo       VARCHAR(100) NOT NULL,            -- tên file ngẫu nhiên trong uploads/items
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_items_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  -- index cho bộ lọc + sắp xếp ở trang danh sách (xem Problem Solving 2.9)
  INDEX idx_items_list (status, category, found_date),
  INDEX idx_items_user (user_id)
) ENGINE=InnoDB;

-- Tài khoản mẫu (chỉ dùng để học):
--   admin   / Admin@123    (admin)
--   student / Student@123  (user)
--   lan     / Lan@12345    (user)
INSERT INTO users (username, email, full_name, password_hash, role) VALUES
 ('admin',   'admin@foundit.local',   'Phòng Công tác Sinh viên', '$2y$10$OtTZQpnIwc0XB6fdDQa4P.fhbCoRJLh087rhg7.c.qvTO3MC1fvoS', 'admin'),
 ('student', 'student@foundit.local', 'Nguyễn Văn An',           '$2y$10$KoZRav1uYTsw9A76guL5MO299B2oR4S2dI919ZTijbfml8nh7m0wq', 'user'),
 ('lan',     'lan@foundit.local',     'Trần Thị Lan',            '$2y$10$ptktM2Nar4sM.7wur863Q.2w1hiPykBlHVNSJO6GBv2y.9mVvjk8O', 'user');

INSERT INTO items (user_id, title, description, category, location, found_date, status, photo) VALUES
 (3, 'Tai nghe không dây hồng',   'Tai nghe chụp tai màu hồng, còn nguyên hộp sạc. Đang giữ tại quầy thư viện.',            'electronics', 'Thư viện tầng 1',   '2026-12-01', 'open',     'seed-01.jpg'),
 (3, 'Áo khoác xanh rêu',         'Áo khoác gió size M, có logo CLB bóng đá ở tay áo trái.',                                 'clothing',    'Nhà thi đấu',       '2026-11-29', 'open',     'seed-02.jpg'),
 (2, 'Sạc laptop 65W',            'Sạc laptop đầu Type-C kèm dây dài 1,8m, nhãn hiệu Anker.',                                'electronics', 'Phòng máy C3.05',   '2026-11-28', 'open',     'seed-03.jpg'),
 (3, 'Bình nước giữ nhiệt xanh',  'Bình giữ nhiệt 500ml màu xanh dương, có dán sticker mèo ở thân bình.',                    'other',       'Phòng học A2.01',   '2026-11-27', 'open',     'seed-04.jpg'),
 (2, 'Ô gấp màu tím',             'Ô gấp tự động màu tím, tay cầm đen. Đã để ở phòng bảo vệ khu A.',                         'other',       'Hội trường B',      '2026-11-26', 'open',     'seed-05.jpg'),
 (2, 'Chùm chìa khoá 3 chiếc',    'Chùm 3 chìa khoá kèm móc khoá hình con gấu nâu nhỏ.',                                     'other',       'Bãi xe máy cổng 2', '2026-11-24', 'open',     'seed-06.jpg'),
 (3, 'Thẻ sinh viên khoa CNTT',   'Thẻ sinh viên khoa CNTT còn hạn, mã số bắt đầu bằng 22. Liên hệ để xác minh tên.',        'documents',   'Thư viện tầng 2',   '2026-11-22', 'open',     'seed-07.jpg'),
 (2, 'Ví da màu nâu có thẻ ATM',  'Ví da nâu, bên trong có thẻ ATM và vài tờ tiền. Chủ ví vui lòng mô tả thẻ để nhận lại.', 'wallet',      'Căng tin khu A',    '2026-11-20', 'open',     'seed-08.jpg'),
 (3, 'Balo đen có móc khoá sao',  'Balo đen hiệu Miniso, có móc khoá hình ngôi sao ở khoá kéo chính.',                       'clothing',    'Giảng đường B1',    '2026-11-18', 'open',     'seed-09.jpg'),
 (2, 'Điện thoại màn hình nứt',   'Điện thoại ốp lưng đen, màn hình nứt góc trái. Đang giữ tại phòng CTSV.',                 'electronics', 'Ghế đá trước toà C','2026-12-02', 'open',     'seed-10.jpg'),
 (3, 'Thẻ căn cước đã nhận lại',  'Chủ thẻ đã đến nhận lại tại phòng CTSV ngày 05/12.',                                      'documents',   'Phòng học A1.03',   '2026-11-10', 'returned', 'seed-11.jpg'),
 (2, 'Ví nữ màu đỏ đã trả',       'Đã trả lại cho chủ ví sau khi xác minh.',                                                 'wallet',      'Căng tin khu B',    '2026-11-08', 'returned', 'seed-12.jpg');
