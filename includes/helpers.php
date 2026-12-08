<?php
/**
 * Common Helper Functions
 */

declare(strict_types=1);

/**
 * Escape output safely for HTML rendering.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Automatically determine stock status from quantity and low-stock threshold.
 */
function calculateStockStatus(int $quantity, int $lowStockLimit = 10): string
{
    if ($quantity <= 0) {
        return 'Out of Stock';
    }
    if ($quantity <= max(1, $lowStockLimit)) {
        return 'Low Stock';
    }
    return 'In Stock';
}

/**
 * Return Bootstrap badge CSS class for a given stock status.
 */
function stockStatusBadgeClass(string $status): string
{
    return match ($status) {
        'In Stock'     => 'badge-in-stock',
        'Low Stock'    => 'badge-low-stock',
        'Out of Stock' => 'badge-out-stock',
        default        => 'bg-secondary text-white',
    };
}

/**
 * Format a datetime string cleanly for display.
 */
function formatDisplayDate(?string $datetime, string $format = 'd M Y, h:i A'): string
{
    if (empty($datetime)) {
        return 'Not yet updated';
    }
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return 'Not yet updated';
    }
    return date($format, $timestamp);
}

/**
 * Fetch pharmacy details row (creates default row if missing).
 */
function getPharmacyDetails(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT * FROM pharmacy_details WHERE id = 1 LIMIT 1');
    $row = $stmt->fetch();

    if (!$row) {
        $pdo->exec("INSERT INTO pharmacy_details (id, pharmacy_name, low_stock_threshold) VALUES (1, '', 10)");
        $stmt = $pdo->query('SELECT * FROM pharmacy_details WHERE id = 1 LIMIT 1');
        $row = $stmt->fetch();
    }

    return $row ?: [];
}

/**
 * Fetch the latest stock update record.
 */
function getLastStockUpdate(PDO $pdo): ?array
{
    $stmt = $pdo->query(
        'SELECT suh.*, a.full_name AS admin_name
         FROM stock_update_history suh
         LEFT JOIN admins a ON a.id = suh.updated_by
         ORDER BY suh.updated_at DESC, suh.id DESC
         LIMIT 1'
    );
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Record an entry in stock_update_history.
 */
function logStockUpdate(PDO $pdo, ?int $adminId, string $updateType, int $itemsAffected, string $notes = ''): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO stock_update_history (updated_by, update_type, items_affected, notes)
         VALUES (:updated_by, :update_type, :items_affected, :notes)'
    );
    $stmt->execute([
        ':updated_by'     => $adminId,
        ':update_type'    => $updateType,
        ':items_affected' => max(0, $itemsAffected),
        ':notes'          => mb_substr($notes, 0, 255),
    ]);
}

/**
 * Check if the weekly stock update is overdue (more than 7 days or never updated).
 */
function isWeeklyStockUpdateDue(?array $lastUpdate): bool
{
    if (!$lastUpdate || empty($lastUpdate['updated_at'])) {
        return true;
    }
    $lastTs = strtotime($lastUpdate['updated_at']);
    if ($lastTs === false) {
        return true;
    }
    return (time() - $lastTs) > (7 * 24 * 60 * 60);
}

/**
 * Build the current public base URL dynamically (or use configured URL).
 */
function getPublicWebsiteUrl(array $pharmacy): string
{
    if (!empty($pharmacy['public_website_url'])) {
        return trim($pharmacy['public_website_url']);
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == '443');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
    // Normalize if called from /admin/
    $basePath = preg_replace('#/admin/?$#', '', str_replace('\\', '/', $scriptDir));
    $basePath = rtrim($basePath, '/');
    return $scheme . '://' . $host . ($basePath ? $basePath . '/' : '/');
}

/**
 * CSRF Token Helpers
 */
function csrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Flash Message Helpers
 */
function setFlash(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function getFlash(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
