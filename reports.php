<?php
require_once __DIR__ . '/includes/auth.php';
page_boot(is_manager() ? [] : ['admin','manager']);
$action = $_GET['action'] ?? 'daily';
$map = ['daily' => 'modules/reports/daily.php', 'monthly' => 'modules/reports/monthly.php', 'purchases' => 'modules/reports/purchases.php', 'product_sales' => 'modules/reports/product_sales.php', 'stock' => 'modules/reports/stock.php', 'profit' => 'modules/reports/profit.php'];
require __DIR__ . '/' . ($map[$action] ?? $map['daily']);
