<?php
require_once 'core/auth.php';

// redirect based on login status and role
if (isLoggedIn()) {
    if (hasRole('superadmin')) {
        header('Location: superadmin/dashboard.php');
    } else {
        header('Location: pos/index.php');
    }
} else {
    header('Location: users/login.php');
}
exit;
?>