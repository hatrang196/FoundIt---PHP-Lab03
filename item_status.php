<?php
require __DIR__ . '/lib/bootstrap.php';
require_post();                                   // GET -> 405
$user = require_login($pdo);
verify_csrf();                                    // thiếu/sai token -> 403
[$me, $item] = require_item_manager($pdo, $_POST['id'] ?? null);   // 404 / 403 theo quyền sở hữu

// Đổi open <-> returned theo trạng thái HIỆN TẠI trong DB, không tin giá trị từ form
$new = $item['status'] === 'open' ? 'returned' : 'open';
$stmt = $pdo->prepare('UPDATE items SET status = ? WHERE id = ?');
$stmt->execute([$new, $item['id']]);

flash('success', $new === 'returned' ? 'Đã đánh dấu tin là “Đã trả lại”.' : 'Đã mở lại tin.');
// Chỉ cho quay về đúng một trang đã biết, không redirect tới URL tuỳ ý (open redirect)
redirect_to(($_POST['back'] ?? '') === 'my_items.php' ? 'my_items.php' : 'item.php?id=' . (int)$item['id']);
