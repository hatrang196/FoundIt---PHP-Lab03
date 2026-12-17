<?php
declare(strict_types=1);
// Authentication (bạn là ai?)  ·  Authorization theo vai trò (RBAC)  ·  Authorization theo quyền sở hữu.

function login_user(array $user): void
{
    session_regenerate_id(true);              // mã session mới: chống session fixation
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role']    = $user['role'];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Người dùng hiện tại — đọc lại từ DB mỗi request để role/avatar luôn mới (Problem Solving 2.4). */
function current_user(PDO $pdo): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    if (empty($_SESSION['user_id'])) {
        return $cache = null;
    }
    $stmt = $pdo->prepare('SELECT id, username, email, full_name, role, avatar FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        logout_user();
        return $cache = null;
    }
    $_SESSION['role'] = $user['role'];
    return $cache = $user;
}

/** Chưa đăng nhập -> redirect về login.php (authentication). */
function require_login(PDO $pdo): array
{
    $user = current_user($pdo);
    if ($user === null) {
        flash('error', 'Vui lòng đăng nhập để tiếp tục.');
        redirect_to('login.php');
    }
    return $user;
}

/** Đăng nhập rồi nhưng sai vai trò -> 403 (authorization theo RBAC). */
function require_role(PDO $pdo, string $role): array
{
    $user = require_login($pdo);
    if ($user['role'] !== $role) {
        abort_page($pdo, 403, 'Forbidden', 'Bạn đã đăng nhập nhưng không có quyền truy cập trang này.');
    }
    return $user;
}

function is_admin(?array $user): bool
{
    return $user !== null && $user['role'] === 'admin';
}

/** Quyền sở hữu: chủ tin hoặc admin. Dùng cho cả giao diện (hiện nút) lẫn server (chặn thật). */
function can_manage_item(?array $user, array $item): bool
{
    if ($user === null) {
        return false;
    }
    return $user['role'] === 'admin' || (int)$item['user_id'] === (int)$user['id'];
}

/** Tìm tin theo id thô từ URL/POST. Trả null nếu id sai hoặc không có dòng nào. */
function find_item(PDO $pdo, mixed $rawId): ?array
{
    $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * HÀM GÁC CỬA cho item_edit / item_status / item_delete. Gọi ở dòng đầu.
 *   chưa đăng nhập -> redirect login (401 về mặt ý nghĩa)
 *   id sai/không có -> 404
 *   không phải chủ, không phải admin -> 403
 * Trả về [$user, $item]; mọi truy vấn sau đó chỉ dùng $item['id'] đã được kiểm tra.
 */
function require_item_manager(PDO $pdo, mixed $rawId): array
{
    $user = require_login($pdo);
    $item = find_item($pdo, $rawId);
    if ($item === null) {
        abort_page($pdo, 404, 'Không tìm thấy', 'Tin đăng không tồn tại hoặc đã bị xoá.');
    }
    if (!can_manage_item($user, $item)) {
        abort_page($pdo, 403, 'Forbidden', 'Bạn không phải chủ tin này nên không được phép thao tác.');
    }
    return [$user, $item];
}
