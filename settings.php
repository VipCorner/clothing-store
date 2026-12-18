<?php
require_once __DIR__ . '/includes/auth.php';
page_boot(['admin']);
$action = $_GET['action'] ?? 'store';
$map = ['store' => 'modules/settings/store.php', 'system' => 'modules/settings/system.php', 'backup' => 'modules/settings/backup.php'];
require __DIR__ . '/' . ($map[$action] ?? $map['store']);
