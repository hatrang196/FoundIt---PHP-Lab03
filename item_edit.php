<?php
require __DIR__ . '/lib/bootstrap.php';
// Gác cửa ở dòng đầu: login -> 404 -> 403. Qua được là chắc chắn chủ tin hoặc admin.
[$me, $item] = require_item_manager($pdo, $_GET['id'] ?? null);

$data = [
    'title' => $item['title'], 'description' => $item['description'], 'location' => $item['location'],
    'category' => $item['category'], 'found_date' => $item['found_date'],
];
$errors = [];

if (is_post()) {
    verify_csrf();
    $result = validate_item($_POST);
    $errors = $result['errors'];
    $data   = $result['data'];

    $photo = $item['photo'];                      // mặc định giữ ảnh cũ
    if (!$errors) {
        $up = save_uploaded_image($_FILES['photo'] ?? null, 'items', $config['upload_max_bytes']);
        if (!$up['ok']) {
            $errors['photo'] = $up['error'];
        } elseif ($up['name'] !== null) {
            $photo = $up['name'];                 // có ảnh mới -> thay ảnh cũ
        }
    }

    if (!$errors) {
        // WHERE dùng id của tin đã qua gác cửa, không dùng lại $_POST
        $stmt = $pdo->prepare(
            'UPDATE items SET title = ?, description = ?, category = ?, location = ?, found_date = ?, photo = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['title'], $data['description'], $data['category'],
            $data['location'], $data['found_date'], $photo, $item['id'],
        ]);
        if ($photo !== $item['photo']) {
            delete_upload('items', $item['photo']);   // dọn ảnh cũ SAU khi DB đã cập nhật (rule O03)
        }
        flash('success', 'Đã cập nhật tin #' . $item['id'] . '.');
        redirect_to('item.php?id=' . (int)$item['id']);
    }
}

$pageTitle = 'Sửa tin';
$submitLabel = 'Cập nhật';
$photoRequired = false;
$currentPhoto = $item['photo'];
require __DIR__ . '/partials/header.php';
?>
<section class="page-head"><h1>Sửa tin #<?= (int)$item['id'] ?></h1></section>
<?php require __DIR__ . '/partials/item_form.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
