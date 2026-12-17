<article class="card">
  <a class="thumb" href="item.php?id=<?= (int)$item['id'] ?>">
    <img src="<?= e(upload_url('items', $item['photo'])) ?>" alt="<?= e($item['title']) ?>">
  </a>
  <div class="card-body">
    <span class="cat"><?= e(category_label($item['category'])) ?></span>
    <h3><a href="item.php?id=<?= (int)$item['id'] ?>"><?= e($item['title']) ?></a></h3>
    <p class="muted small">📍 <?= e($item['location']) ?> · <?= e(format_date($item['found_date'])) ?></p>
    <p class="meta">
      <span class="badge badge-<?= e($item['status']) ?>"><?= e(status_label($item['status'])) ?></span>
      <?php if (!empty($item['username'])): ?><span class="muted small">· đăng bởi <?= e($item['username']) ?></span><?php endif; ?>
    </p>
    <?php if (!empty($showActions)): ?>
      <div class="actions">
        <a class="btn sm ghost" href="item_edit.php?id=<?= (int)$item['id'] ?>">Sửa</a>
        <form method="post" action="item_status.php" class="inline">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
          <input type="hidden" name="back" value="my_items.php">
          <button class="btn sm ghost"><?= $item['status'] === 'open' ? '✓ Đã trả' : '↺ Mở lại' ?></button>
        </form>
        <form method="post" action="item_delete.php" class="inline" onsubmit="return confirm('Xoá tin này?');">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
          <button class="btn sm danger">Xoá</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</article>
