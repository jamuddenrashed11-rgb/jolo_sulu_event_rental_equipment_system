<?php
/**
 * Shared helper functions
 */

function e(?string $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void {
    if (!str_starts_with($path, 'http')) {
        $path = url($path);
    }
    header('Location: ' . $path);
    exit;
}

function is_post(): bool {
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void {
    $t = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!$t || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }
}

function flash_set(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_get(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function money($n): string {
    return '₱' . number_format((float)$n, 2);
}

function slugify(string $s): string {
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-');
}

function status_badge(string $s): string {
    $map = [
        'active' => 'success', 'approved' => 'success', 'Completed' => 'success',
        'Verified' => 'success', 'Fully Paid' => 'success',
        'pending' => 'warning', 'Pending' => 'warning', 'Reserved' => 'info',
        'Partial' => 'info', 'On Rental' => 'primary', 'Approved' => 'primary',
        'rejected' => 'danger', 'Rejected' => 'danger', 'suspended' => 'danger',
        'Cancelled' => 'danger', 'inactive' => 'secondary', 'Unpaid' => 'secondary',
        'Returned' => 'info',
    ];
    $c = $map[$s] ?? 'secondary';
    return '<span class="badge bg-' . $c . '">' . e($s) . '</span>';
}

function stars(float $r): string {
    $out = '';
    for ($i = 1; $i <= 5; $i++) {
        $out .= $i <= round($r)
            ? '<i class="fas fa-star text-warning"></i>'
            : '<i class="far fa-star text-warning"></i>';
    }
    return $out;
}

function avg_rating(int $equipmentId): float {
    $st = db()->prepare('SELECT AVG(rating) FROM reviews WHERE equipment_id = ?');
    $st->execute([$equipmentId]);
    return round((float)($st->fetchColumn() ?: 0), 1);
}

function lessor_avg_rating(int $lessorId): float {
    $st = db()->prepare('SELECT AVG(rating) FROM reviews WHERE lessor_id = ?');
    $st->execute([$lessorId]);
    return round((float)($st->fetchColumn() ?: 0), 1);
}

function review_count(int $equipmentId): int {
    $st = db()->prepare('SELECT COUNT(*) FROM reviews WHERE equipment_id = ?');
    $st->execute([$equipmentId]);
    return (int)$st->fetchColumn();
}

function get_setting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT setting_key, setting_value FROM settings') as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $cache[$key] ?? $default;
}

/** Editable site text (Admin > System Settings). */
function site_text(string $key, string $default = ''): string {
    $v = get_setting($key, '');
    return $v !== '' ? $v : $default;
}

function default_province(): string {
    return site_text('default_province', 'Sulu');
}

function log_activity(string $action, string $description = ''): void {
    $uid = $_SESSION['user_id'] ?? null;
    $uname = $_SESSION['username'] ?? '-';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '-';
    $st = db()->prepare('INSERT INTO activity_logs (user_id, username, action, description, ip_address) VALUES (?,?,?,?,?)');
    $st->execute([$uid, $uname, $action, $description, $ip]);
}

function notify(int $userId, string $title, string $message, string $link = ''): void {
    $st = db()->prepare('INSERT INTO notifications (user_id, title, message, link) VALUES (?,?,?,?)');
    $st->execute([$userId, $title, $message, $link]);
}

function unread_notifications(int $userId): int {
    $st = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}

function unread_messages(string $role, int $id): int {
    $st = db()->prepare('SELECT COUNT(*) FROM messages WHERE receiver_role = ? AND receiver_id = ? AND is_read = 0');
    $st->execute([$role, $id]);
    return (int)$st->fetchColumn();
}

function cart_count(int $customerId): int {
    $st = db()->prepare('SELECT COALESCE(SUM(quantity),0) FROM cart_items WHERE customer_id = ?');
    $st->execute([$customerId]);
    return (int)$st->fetchColumn();
}

function customer_full_name(int $customerId): string {
    $st = db()->prepare('SELECT first_name, middle_name, last_name FROM customers WHERE id = ?');
    $st->execute([$customerId]);
    $r = $st->fetch();
    if (!$r) return 'Customer';
    return trim($r['first_name'] . ' ' . ($r['middle_name'] ?? '') . ' ' . $r['last_name']);
}

function lessor_shop_name(int $lessorId): string {
    $st = db()->prepare('SELECT shop_name FROM lessors WHERE id = ?');
    $st->execute([$lessorId]);
    return (string)($st->fetchColumn() ?: 'Shop');
}

/**
 * Secure image upload. Returns stored filename (relative to assets/uploads/<sub>/) or null.
 */
function upload_image(array $file, string $subdir): ?string {
    if (empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > MAX_UPLOAD_BYTES) return null;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMG_EXT, true)) return null;
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mime, $allowedMimes, true)) return null;
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    $dir = UPLOAD_DIR . '/' . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) return null;
    return $name;
}

function delete_upload(string $subdir, ?string $file): void {
    if (!$file) return;
    $base = realpath(UPLOAD_DIR . '/' . $subdir);
    $target = $base ? realpath($base . '/' . $file) : false;
    if ($base && $target && str_starts_with($target, $base) && is_file($target)) {
        @unlink($target);
    }
}

function image_url(?string $file, string $subdir, string $fallback = ''): string {
    if (!$file) return $fallback ?: url('assets/images/placeholder.png');
    return url('assets/uploads/' . $subdir . '/' . $file);
}

/**
 * Days between two dates inclusive of start, exclusive? Rental days = diff+1 style:
 * We compute max(1, datediff(return, rental) + 1)? Spec uses day ranges; we use nights-style: diff = return - rental, min 1.
 */
function rental_days(string $start, string $end): int {
    $s = new DateTime($start);
    $e = new DateTime($end);
    $d = (int)$s->diff($e)->days;
    return max(1, $d);
}

/**
 * Server-side availability: quantity available for equipment across overlapping date ranges.
 * Counts qty in rentals whose status holds inventory: Pending, Approved, Reserved, On Rental.
 */
function booked_quantity(int $equipmentId, string $rentalDate, string $returnDate, ?int $excludeRentalId = null): int {
    $sql = "SELECT COALESCE(SUM(ri.quantity), 0) FROM rental_items ri
            JOIN rentals r ON r.id = ri.rental_id
            WHERE ri.equipment_id = ?
              AND r.rental_status IN ('Pending','Approved','Reserved','On Rental')
              AND r.rental_date <= ? AND r.return_date >= ?";
    $params = [$equipmentId, $returnDate, $rentalDate];
    if ($excludeRentalId !== null) {
        $sql .= ' AND r.id != ?';
        $params[] = $excludeRentalId;
    }
    $st = db()->prepare($sql);
    $st->execute($params);
    return (int)$st->fetchColumn();
}

function available_for_dates(int $equipmentId, string $rentalDate, string $returnDate, int $wanted, ?int $excludeRentalId = null): bool {
    $st = db()->prepare("SELECT quantity FROM equipment WHERE id = ? AND status = 'active'");
    $st->execute([$equipmentId]);
    $row = $st->fetch();
    if (!$row) return false;
    $total = (int)$row['quantity'];
    $booked = booked_quantity($equipmentId, $rentalDate, $returnDate, $excludeRentalId);
    return ($total - $booked) >= $wanted;
}

function paginate(int $total, int $perPage, int $page): array {
    $pages = max(1, (int)ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $perPage;
    return ['page' => $page, 'pages' => $pages, 'offset' => $offset, 'limit' => $perPage];
}

function pagination_links(array $pg, string $baseUrl, array $params = []): string {
    if ($pg['pages'] <= 1) return '';
    $html = '<nav><ul class="pagination pagination-sm justify-content-center">';
    for ($i = 1; $i <= $pg['pages']; $i++) {
        $params['page'] = $i;
        $qs = http_build_query($params);
        $active = $i === $pg['page'] ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . e($baseUrl . '?' . $qs) . '">' . $i . '</a></li>';
    }
    $html .= '</ul></nav>';
    return $html;
}

function current_profile_picture(string $role): string {
    if ($role === 'customer' && !empty($_SESSION['customer_id'])) {
        $st = db()->prepare('SELECT profile_picture FROM customers WHERE id = ?');
        $st->execute([$_SESSION['customer_id']]);
        return image_url($st->fetchColumn(), 'customers', url('assets/images/avatar.png'));
    }
    if ($role === 'lessor' && !empty($_SESSION['lessor_id'])) {
        $st = db()->prepare('SELECT profile_picture FROM lessors WHERE id = ?');
        $st->execute([$_SESSION['lessor_id']]);
        return image_url($st->fetchColumn(), 'lessors', url('assets/images/avatar.png'));
    }
    return url('assets/images/avatar.png');
}

function json_response(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        flash_set('warning', 'Please log in to continue.');
        redirect('auth/login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
}

function require_role(string $role): void {
    require_login();
    if (($_SESSION['role'] ?? '') !== $role) {
        http_response_code(403);
        die('Access denied. Insufficient permissions.');
    }
}

function get_lessor_id(int $userId): int {
    $st = db()->prepare('SELECT id FROM lessors WHERE user_id = ?');
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}

function get_customer_id(int $userId): int {
    $st = db()->prepare('SELECT id FROM customers WHERE user_id = ?');
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}
