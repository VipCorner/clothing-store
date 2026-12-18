<?php
require_once __DIR__ . '/includes/auth.php';
page_boot(['admin']);
$action = $_GET['action'] ?? 'list';
$map = ['list' => 'modules/users/list.php', 'add' => 'modules/users/form.php', 'edit' => 'modules/users/form.php', 'roles' => 'modules/users/roles.php'];
require __DIR__ . '/' . ($map[$action] ?? $map['list']);
