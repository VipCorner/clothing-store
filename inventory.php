<?php
require_once __DIR__ . '/includes/auth.php';
page_boot(is_manager() ? [] : ['admin','manager']);
$action = $_GET['action'] ?? 'stock';
$map = ['stock' => 'modules/inventory/stock.php', 'low' => 'modules/inventory/low.php', 'adjust' => 'modules/inventory/adjust.php', 'ledger' => 'modules/inventory/ledger.php', 'valuation' => 'modules/inventory/valuation.php'];
require __DIR__ . '/' . ($map[$action] ?? $map['stock']);
