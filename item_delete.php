<?php
require __DIR__ . '/lib/bootstrap.php';
require_post();                                   // GET -> 405
require_login($pdo);
verify_csrf();                                    // thiếu/sai token -> 403
[$me, $item] = require_item_manager($pdo, $_POST['id'] ?? null);

// Thứ tự: xoá dòng DB trước, xoá file sau (DB là nguồn sự thật; file thừa dọn được, dòng trỏ vào file mất thì không)
$stmt = $pdo->prepare('DELETE FROM items WHERE id = ?');
$stmt->execute([$item['id']]);

if ($stmt->rowCount() === 1) {
    delete_upload('items', $item['photo']);       // rule O03
    flash('success', 'Đã xoá tin #' . $item['id'] . '.');
} else {
    flash('error', 'Không xoá được tin #' . $item['id'] . '.');
}
redirect_to('index.php');
