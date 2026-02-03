<?php
/**
 * Logout API
 * ลบ JWT Token Cookie และ redirect ไป login
 */

require_once __DIR__ . '/../config/auth_middleware.php';

// ลบ cookie
AuthMiddleware::logout();

// Redirect ไป login
header('Location: ../pages/login.php');
exit();
?>
