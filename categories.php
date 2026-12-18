<?php
require_once __DIR__ . '/includes/auth.php';
page_boot(is_manager() ? [] : ['admin','manager']);
require __DIR__ . '/modules/products/categories.php';
