<?php
declare(strict_types=1);

/** Danh mục: whitelist cố định trong code (khoá lưu DB => nhãn hiển thị). */
const CATEGORIES = [
    'electronics' => 'Đồ điện tử',
    'documents'   => 'Giấy tờ / thẻ',
    'wallet'      => 'Ví / tiền',
    'clothing'    => 'Quần áo / balo',
    'other'       => 'Khác',
];

/** Trạng thái tin trong DB. */
const STATUSES = [
    'open'     => 'Đang chờ chủ',
    'returned' => 'Đã trả lại',
];

/** Escape mọi thứ trước khi in ra HTML (chống XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Chuyển hướng 303 rồi dừng hẳn (Post/Redirect/Get). */
function redirect_to(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Endpoint chỉ nhận POST: GET -> 405 Method Not Allowed. */
function require_post(): void
{
    if (!is_post()) {
        http_response_code(405);
        header('Allow: POST');
        exit('405 — Method Not Allowed');
    }
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Gọi ở đầu mọi nhánh POST. Thiếu/sai token -> 403 và dừng. */
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('403 — CSRF token không hợp lệ. Hãy tải lại trang và thử lại.');
    }
}

/* ---------- Flash message (hiện 1 lần sau redirect) ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/** Trang lỗi dùng chung (403, 404...). Cần $pdo vì header.php hiển thị người dùng. */
function abort_page(PDO $pdo, int $code, string $title, string $message): never
{
    http_response_code($code);
    $pageTitle = "$code $title";
    require __DIR__ . '/../partials/header.php';
    echo '<section class="panel center"><h1>' . $code . ' — ' . e($title) . '</h1>'
       . '<p>' . e($message) . '</p>'
       . '<p><a class="btn" href="index.php">Về danh sách tin</a></p></section>';
    require __DIR__ . '/../partials/footer.php';
    exit;
}

/* ---------- Hiển thị ---------- */

function category_label(string $key): string
{
    return CATEGORIES[$key] ?? CATEGORIES['other'];
}

function status_label(string $key): string
{
    return STATUSES[$key] ?? $key;
}

function format_date(string $ymd): string
{
    $d = DateTime::createFromFormat('Y-m-d', $ymd);
    return $d ? $d->format('d/m/Y') : $ymd;
}

/* ---------- Validation tin đăng (dùng chung cho create & edit) ---------- */

function validate_item(array $input): array
{
    $errors = [];
    $data = [
        'title'       => trim((string)($input['title'] ?? '')),
        'description' => trim((string)($input['description'] ?? '')),
        'location'    => trim((string)($input['location'] ?? '')),
        'category'    => (string)($input['category'] ?? ''),
        'found_date'  => trim((string)($input['found_date'] ?? '')),
    ];

    // Độ dài đếm bằng mb_strlen (tiếng Việt có dấu nhiều byte)
    $len = mb_strlen($data['title']);
    if ($len < 3 || $len > 120) {
        $errors['title'] = 'Tiêu đề từ 3 đến 120 ký tự.';
    }
    $len = mb_strlen($data['description']);
    if ($len < 10 || $len > 1000) {
        $errors['description'] = 'Mô tả từ 10 đến 1000 ký tự.';
    }
    $len = mb_strlen($data['location']);
    if ($len < 2 || $len > 100) {
        $errors['location'] = 'Nơi nhặt từ 2 đến 100 ký tự.';
    }
    if (!array_key_exists($data['category'], CATEGORIES)) {
        $errors['category'] = 'Vui lòng chọn danh mục.';
    }

    // Ngày: đúng định dạng Y-m-d (không "tràn" như 2026-02-31) và không ở tương lai
    $d = DateTime::createFromFormat('!Y-m-d', $data['found_date']);
    if ($d === false || $d->format('Y-m-d') !== $data['found_date']) {
        $errors['found_date'] = 'Ngày nhặt không hợp lệ (định dạng Y-m-d).';
    } elseif ($d > new DateTime('today')) {
        $errors['found_date'] = 'Ngày nhặt không được ở tương lai.';
    }

    return ['errors' => $errors, 'data' => $data];
}
