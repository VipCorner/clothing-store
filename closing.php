<?php
require_once __DIR__ . '/includes/auth.php';
page_boot(is_manager() ? [] : ['admin','manager']);
$action = $_GET['action'] ?? 'summary';
$map = ['summary' => 'modules/daily-closing/summary.php', 'report' => 'modules/daily-closing/report.php'];
require __DIR__ . '/' . ($map[$action] ?? $map['summary']);
