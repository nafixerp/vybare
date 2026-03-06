<?php
/**
 * Common helper functions
 */

function redirect(string $url): void {
    header("Location: " . BASE_URL . $url);
    exit;
}

function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function formatCurrency(float $amount): string {
    return CURRENCY_SYMBOL . ' ' . number_format($amount, DECIMAL_PLACES);
}

function formatDate(?string $date): string {
    if (!$date) return '';
    return date('d-M-Y', strtotime($date));
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_code']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        redirect('modules/auth/login.php');
    }
}

function hasPermission(string $menuItem): bool {
    if (!isLoggedIn()) return false;
    if ($_SESSION['user_code'] === 'ADMIN') return true;
    return in_array($menuItem, $_SESSION['permissions'] ?? []);
}

function generateDocNo(PDO $db, string $prefix, string $table, string $column): string {
    $stmt = $db->prepare("SELECT MAX(CAST(REPLACE($column, ?, '') AS UNSIGNED)) as maxno FROM $table WHERE $column LIKE ?");
    $stmt->execute([$prefix, $prefix . '%']);
    $row = $stmt->fetch();
    $next = ($row['maxno'] ?? 0) + 1;
    return $prefix . str_pad($next, 6, '0', STR_PAD_LEFT);
}

function paginate(PDO $db, string $query, array $params, int $page, int $perPage = ITEMS_PER_PAGE): array {
    $countQuery = "SELECT COUNT(*) as total FROM (" . $query . ") as t";
    $stmt = $db->prepare($countQuery);
    $stmt->execute($params);
    $total = $stmt->fetch()['total'];

    $offset = ($page - 1) * $perPage;
    $dataQuery = $query . " LIMIT $perPage OFFSET $offset";
    $stmt = $db->prepare($dataQuery);
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    return [
        'data' => $data,
        'total' => $total,
        'pages' => ceil($total / $perPage),
        'current_page' => $page,
        'per_page' => $perPage,
    ];
}

function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}
