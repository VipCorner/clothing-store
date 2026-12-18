<?php
require_once __DIR__ . '/includes/auth.php';
page_boot();
$action = $_GET['action'] ?? 'list';
$map = [
    'list'     => 'modules/products/list.php',
    'add'      => 'modules/products/form.php',
    'edit'     => 'modules/products/form.php',
    'variants' => 'modules/products/variants.php',
];
require __DIR__ . '/' . ($map[$action] ?? $map['list']);
