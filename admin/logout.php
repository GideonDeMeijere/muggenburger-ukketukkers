<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/auth.php';

if (is_post()) {
    csrf_check();
    logout();
}
redirect(url('admin/login.php'));
