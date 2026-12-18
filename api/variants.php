<?php
/** AJAX endpoint: variant search for purchase / sales / return entry (Fetch API). */
require_once __DIR__ . '/../includes/auth.php';
page_boot();
header('Content-Type: application/json; charset=utf-8');

$q = trim((string) ($_GET['q'] ?? ''));
$variantId = (int) ($_GET['id'] ?? 0);

try {
    if ($variantId > 0) {
        $stmt = db()->prepare(
            'SELECT v.variant_id, v.variant_sku, v.size, v.color, v.current_stock,
                    v.selling_price, v.avg_cost_price, v.last_cost_price, p.product_name
             FROM product_variants v JOIN products p ON p.product_id = v.product_id
             WHERE v.variant_id = ? AND v.status = "active" LIMIT 1'
        );
        $stmt->execute([$variantId]);
        echo json_encode(['ok' => true, 'variants' => $stmt->fetchAll()]);
        exit;
    }
    if ($q === '') {
        echo json_encode(['ok' => true, 'variants' => []]);
        exit;
    }
    $like = '%' . $q . '%';
    $stmt = db()->prepare(
        'SELECT v.variant_id, v.variant_sku, v.size, v.color, v.current_stock,
                v.selling_price, v.avg_cost_price, v.last_cost_price, p.product_name
         FROM product_variants v JOIN products p ON p.product_id = v.product_id
         WHERE v.status = "active" AND p.status = "active"
           AND (v.variant_sku LIKE ? OR p.product_name LIKE ? OR v.barcode LIKE ?)
         ORDER BY p.product_name, v.size LIMIT 12'
    );
    $stmt->execute([$like, $like, $like]);
    echo json_encode(['ok' => true, 'variants' => $stmt->fetchAll()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Search failed']);
}
