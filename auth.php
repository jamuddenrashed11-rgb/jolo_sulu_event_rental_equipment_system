<?php
/**
 * Authorization helpers
 */

function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

function is_admin(): bool {
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'admin';
}

function is_lessor(): bool {
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'lessor';
}

function is_customer(): bool {
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'customer';
}

function require_admin(): void {
    require_role('admin');
}

function require_lessor(): void {
    require_role('lessor');
    if (empty($_SESSION['lessor_id'])) {
        $_SESSION['lessor_id'] = get_lessor_id((int)$_SESSION['user_id']);
    }
    $st = db()->prepare('SELECT status FROM lessors WHERE id = ?');
    $st->execute([$_SESSION['lessor_id']]);
    $s = $st->fetchColumn();
    if ($s === 'pending') {
        flash_set('warning', 'Your shop is pending admin approval.');
        redirect('lessor/dashboard.php');
    }
    if ($s === 'rejected' || $s === 'suspended') {
        flash_set('danger', 'Your shop is ' . $s . '. Contact the administrator.');
        redirect('auth/login.php');
    }
}

function require_customer(): void {
    require_role('customer');
    if (empty($_SESSION['customer_id'])) {
        $_SESSION['customer_id'] = get_customer_id((int)$_SESSION['user_id']);
    }
}

/**
 * Ownership: ensure equipment belongs to logged-in lessor. Dies on failure.
 */
function assert_lessor_owns_equipment(int $equipmentId): int {
    require_lessor();
    $st = db()->prepare('SELECT lessor_id FROM equipment WHERE id = ?');
    $st->execute([$equipmentId]);
    $row = $st->fetch();
    if (!$row || (int)$row['lessor_id'] !== (int)$_SESSION['lessor_id']) {
        http_response_code(403);
        die('Access denied: you do not own this resource.');
    }
    return (int)$_SESSION['lessor_id'];
}

function assert_lessor_owns_rental(int $rentalId): int {
    require_lessor();
    $st = db()->prepare('SELECT lessor_id FROM rentals WHERE id = ?');
    $st->execute([$rentalId]);
    $row = $st->fetch();
    if (!$row || (int)$row['lessor_id'] !== (int)$_SESSION['lessor_id']) {
        http_response_code(403);
        die('Access denied: you do not own this rental.');
    }
    return (int)$_SESSION['lessor_id'];
}

function assert_customer_owns_rental(int $rentalId): int {
    require_customer();
    $st = db()->prepare('SELECT customer_id FROM rentals WHERE id = ?');
    $st->execute([$rentalId]);
    $row = $st->fetch();
    if (!$row || (int)$row['customer_id'] !== (int)$_SESSION['customer_id']) {
        http_response_code(403);
        die('Access denied: you do not own this rental.');
    }
    return (int)$_SESSION['customer_id'];
}
