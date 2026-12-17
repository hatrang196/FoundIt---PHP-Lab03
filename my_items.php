<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);

// Thống kê: một câu SQL gom nhóm theo status, id lấy từ session
$stmt = $pdo->prepare('SELECT status, COUNT(*) AS n FROM items WHERE user_id = ? GROUP BY status');
$stmt->execute([$me['id']]);
$stats = ['open' => 0, 'returned' => 0];
foreach ($stmt->fetchAll() as $row) {
    $stats[$row['status']] = (int)$row['n'];
}

$stmt = $pdo->prepare(
    'SELECT i.id, i.title, i.category, i.location, i.found_date, i.status, i.photo, i.user_id, u.username
     FROM items i JOIN users u ON u.id = i.user_id
     WHERE i.user_id = ? ORDER BY i.found_date DESC, i.id DESC'
);
$stmt->execute([$me['id']]);
$items = $stmt->fetchAll();

$pageTitle = 'Tin của tôi';
$showActions = true;
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div><h1>Tin của tôi</h1><p class="muted">Chỉ các tin do bạn đăng</p></div>
  <a class="btn" href="item_create.php">+ Đăng tin</a>
</section>

<section class="stats">
  <div class="panel stat"><strong><?= array_sum($stats) ?></strong><span>Tổng số tin</span></div>
  <div class="panel stat"><strong><?= $stats['open'] ?></strong><span>Đang chờ chủ</span></div>
  <div class="panel stat"><strong><?= $stats['returned'] ?></strong><span>Đã trả lại</span></div>
</section>

<?php if (!$items): ?>
  <div class="panel empty">Bạn chưa đăng tin nào. <a href="item_create.php">Đăng tin đầu tiên</a></div>
<?php else: ?>
  <section class="grid">
    <?php foreach ($items as $item): ?>
      <?php require __DIR__ . '/partials/item_card.php'; ?>
    <?php endforeach; ?>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
