<?php
require_once __DIR__ . '/includes/auth.php';
page_boot();
$action = $_GET['action'] ?? 'new';
$map = ['new' => 'modules/sales/new.php', 'history' => 'modules/sales/history.php', 'view' => 'modules/sales/view.php', 'invoice' => 'modules/sales/invoice.php'];
require __DIR__ . '/' . ($map[$action] ?? $map['new']);
