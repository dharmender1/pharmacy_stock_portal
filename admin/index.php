<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// This project stores the login state in the admin_id session key.
// There is no is_admin() helper in this version.
if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . url('admin/dashboard.php'));
} else {
    header('Location: ' . url('admin/login.php'));
}
exit;
