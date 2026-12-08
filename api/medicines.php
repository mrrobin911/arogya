<?php
/**
 * Public Medicine Stock JSON API
 * Supports search, category filter, and pagination.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

try {
    $pdo = getDB();

    $search = trim((string)($_GET['search'] ?? ''));
    $categoryId = (int)($_GET['category'] ?? 0);
    $status = trim((string)($_GET['status'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = 10;

    $allowedStatuses = ['In Stock', 'Low Stock', 'Out of Stock'];

    $where = [];
    $params = [];

    if ($search !== '') {
        $where[] = '(m.medicine_name LIKE :search_med OR m.generic_name LIKE :search_gen OR m.brand_name LIKE :search_brand)';
        $like = '%' . $search . '%';
        $params[':search_med'] = $like;
        $params[':search_gen'] = $like;
        $params[':search_brand'] = $like;
    }

    if ($categoryId > 0) {
        $where[] = 'm.category_id = :category_id';
        $params[':category_id'] = $categoryId;
    }

    if (in_array($status, $allowedStatuses, true)) {
        $where[] = 'm.stock_status = :stock_status';
        $params[':stock_status'] = $status;
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    // Count total matching records
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM medicines m $whereSql");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $totalPages = max(1, (int)ceil($total / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    $sql = "SELECT m.id, m.medicine_name, m.generic_name, m.brand_name,
                   m.available_quantity, m.mrp, m.stock_status,
                   c.category_name
            FROM medicines m
            INNER JOIN medicine_categories c ON c.id = m.category_id
            $whereSql
            ORDER BY m.medicine_name ASC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $rows = $stmt->fetchAll();

    echo json_encode([
        'success'     => true,
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => $totalPages,
        'medicines'   => $rows,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to load medicine stock at this time.',
    ]);
}
