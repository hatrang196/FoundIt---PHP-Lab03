<form class="panel form" method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>

  <label>Tiêu đề
    <input name="title" value="<?= e($data['title']) ?>" maxlength="120" placeholder="VD: Ví da màu nâu có thẻ ATM">
  </label>
  <?php if (isset($errors['title'])): ?><p class="err"><?= e($errors['title']) ?></p><?php endif; ?>

  <div class="row2">
    <div>
      <label>Danh mục
        <select name="category">
          <option value="">— Chọn danh mục —</option>
          <?php foreach (CATEGORIES as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $data['category'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php if (isset($errors['category'])): ?><p class="err"><?= e($errors['category']) ?></p><?php endif; ?>
    </div>
    <div>
      <label>Ngày nhặt được
        <input name="found_date" type="date" value="<?= e($data['found_date']) ?>">
      </label>
      <?php if (isset($errors['found_date'])): ?><p class="err"><?= e($errors['found_date']) ?></p><?php endif; ?>
    </div>
  </div>

  <label>Nơi nhặt được
    <input name="location" value="<?= e($data['location']) ?>" maxlength="100" placeholder="VD: Thư viện tầng 2">
  </label>
  <?php if (isset($errors['location'])): ?><p class="err"><?= e($errors['location']) ?></p><?php endif; ?>

  <label>Mô tả (đặc điểm nhận dạng, nơi đang giữ đồ)
    <textarea name="description" rows="5" maxlength="1000"><?= e($data['description']) ?></textarea>
  </label>
  <?php if (isset($errors['description'])): ?><p class="err"><?= e($errors['description']) ?></p><?php endif; ?>

  <label>Ảnh <?= $photoRequired ? '(bắt buộc)' : '(không bắt buộc — để trống nếu giữ ảnh cũ)' ?> · JPG/PNG/WEBP, tối đa 2 MB
    <input type="file" name="photo" accept="image/*">
  </label>
  <?php if (isset($errors['photo'])): ?><p class="err"><?= e($errors['photo']) ?></p><?php endif; ?>
  <?php if (!empty($currentPhoto)): ?>
    <div class="current-image">
      <img src="<?= e(upload_url('items', $currentPhoto)) ?>" alt="Ảnh hiện tại"><span class="muted small">Ảnh hiện tại</span>
    </div>
  <?php endif; ?>

  <div class="actions">
    <button class="btn"><?= e($submitLabel) ?></button>
    <a class="btn ghost" href="index.php">Huỷ</a>
  </div>
</form>
