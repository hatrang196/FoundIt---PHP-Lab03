<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);                       // chưa đăng nhập -> redirect login.php

$data   = ['title' => '', 'description' => '', 'location' => '', 'category' => '', 'found_date' => date('Y-m-d')];
$errors = [];

if (is_post()) {
    verify_csrf();
    // Bước 1 — VALIDATE dữ liệu chữ
    $result = validate_item($_POST);
    $errors = $result['errors'];
    $data   = $result['data'];

    $file = $_FILES['photo'] ?? null;
    $noFile = $file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE;
    if ($noFile) {
        $errors['photo'] = 'Vui lòng chọn ảnh món đồ.';   // ảnh bắt buộc (rule C03)
    }

    // Bước 2 — UPLOAD (chỉ khi phần chữ đã đúng, để không lưu file rồi bỏ đó)
    $photo = null;
    if (!$errors) {
        $up = save_uploaded_image($file, 'items', $config['upload_max_bytes']);
        if (!$up['ok']) {
            $errors['photo'] = $up['error'];
        }
        $photo = $up['name'];
    }

    // Bước 3 — INSERT. user_id lấy từ SESSION, tuyệt đối không đọc $_POST['user_id'] (rule C02)
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO items (user_id, title, description, category, location, found_date, photo)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $_SESSION['user_id'], $data['title'], $data['description'],
                $data['category'], $data['location'], $data['found_date'], $photo,
            ]);
            $newId = (int)$pdo->lastInsertId();
            flash('success', 'Đã đăng tin. Cảm ơn bạn đã giúp tìm lại đồ!');
            redirect_to('item.php?id=' . $newId);    // Post/Redirect/Get
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            delete_upload('items', $photo);          // DB lỗi -> dọn file vừa lưu (không để file mồ côi)
            $errors['form'] = 'Không lưu được tin. Vui lòng thử lại.';
        }
    }
}

$pageTitle = 'Đăng tin';
$submitLabel = 'Đăng tin';
$photoRequired = true;
require __DIR__ . '/partials/header.php';
?>
<section class="page-head"><h1>Đăng tin nhặt được đồ</h1></section>
<?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>
<?php require __DIR__ . '/partials/item_form.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
