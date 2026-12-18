<?php
require_once __DIR__ . '/includes/auth.php';
page_boot(is_manager() ? [] : ['admin','manager']);
$action = $_GET['action'] ?? 'history';
$map = ['new' => 'modules/purchase/new.php', 'history' => 'modules/purchase/history.php', 'view' => 'modules/purchase/view.php'];
require __DIR__ . '/' . ($map[$action] ?? $map['history']);
