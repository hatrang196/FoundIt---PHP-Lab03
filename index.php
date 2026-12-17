<?php
require __DIR__ . '/lib/bootstrap.php';
$me = current_user($pdo);

// 1) Đọc tham số GET; giá trị ngoài whitelist bị bỏ qua (rule L02)
$q        = trim((string)($_GET['q'] ?? ''));
$category = (string)($_GET['category'] ?? '');
if (!array_key_exists($category, CATEGORIES)) {
    $category = '';                              // '' = tất cả danh mục
}
$status = (string)($_GET['status'] ?? 'open');
if ($status !== 'all' && !array_key_exists($status, STATUSES)) {
    $status = 'open';                            // mặc định chỉ hiện tin open (rule L01)
}
$page = max(1, (int)($_GET['page'] ?? 1));

// 2) Ghép WHERE: phần khung do mình viết, MỌI GIÁ TRỊ đi qua placeholder
$conds  = [];
$params = [];
if ($q !== '') {
    // Khoá chức năng: tên placeholder phải khác nhau vì ATTR_EMULATE_PREPARES = false
    $conds[] = '(i.title LIKE :q_title OR i.location LIKE :q_loc)';
    $like = '%' . addcslashes($q, '\\%_') . '%'; // % và _ người dùng gõ vào chỉ là ký tự thường
    $params[':q_title'] = $like;
    $params[':q_loc']   = $like;
}
if ($category !== '') {
    $conds[] = 'i.category = :category';
    $params[':category'] = $category;
}
if ($status !== 'all') {
    $conds[] = 'i.status = :status';
    $params[':status'] = $status;
}
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

// 3) Đếm tổng -> số trang
$stmt = $pdo->prepare("SELECT COUNT(*) FROM items i $where");
$stmt->execute($params);
$total   = (int)$stmt->fetchColumn();
$perPage = $config['per_page'];
$pages   = max(1, (int)ceil($total / $perPage));
$page    = min($page, $pages);
$offset  = ($page - 1) * $perPage;

// 4) Lấy đúng một trang: LIMIT/OFFSET phải là số nguyên -> PARAM_INT
$stmt = $pdo->prepare(
    "SELECT i.id, i.title, i.category, i.location, i.found_date, i.status, i.photo, i.user_id, u.username
     FROM items i JOIN users u ON u.id = i.user_id
     $where ORDER BY i.found_date DESC, i.id DESC LIMIT :limit OFFSET :offset"
);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();

$pageTitle = 'Tin đăng';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div>
    <h1>Đồ thất lạc trong campus</h1>
    <p class="muted"><?= $total ?> tin đăng</p>
  </div>
  <?php if ($me): ?><a class="btn" href="item_create.php">+ Đăng tin</a><?php endif; ?>
</section>

<form class="panel toolbar" method="get" action="index.php">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên món đồ hoặc nơi nhặt...">
  <select name="category">
    <option value="">Tất cả danh mục</option>
    <?php foreach (CATEGORIES as $key => $label): ?>
      <option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="status">
    <?php foreach (['open' => 'Đang chờ chủ', 'returned' => 'Đã trả lại', 'all' => 'Mọi trạng thái'] as $key => $label): ?>
      <option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn">Lọc</button>
</form>

<?php if (!$items): ?>
  <div class="panel empty">Không có tin nào khớp bộ lọc.</div>
<?php else: ?>
  <section class="grid">
    <?php foreach ($items as $item): ?>
      <?php require __DIR__ . '/partials/item_card.php'; ?>
    <?php endforeach; ?>
  </section>

  <?php if ($pages > 1): ?>
    <nav class="pager">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <?php $url = 'index.php?' . http_build_query(['q' => $q, 'category' => $category, 'status' => $status, 'page' => $i]); ?>
        <a class="<?= $i === $page ? 'current' : '' ?>" href="<?= e($url) ?>"><?= $i ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
