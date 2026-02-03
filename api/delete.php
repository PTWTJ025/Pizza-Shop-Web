<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ใช้ JWT middleware
$user = requireCustomer('login.php');

if (isset($_GET['id'])) {
    $IOid = intval($_GET['id']);
    $conn->query('DELETE FROM "IOrders" WHERE "IOid" = ' . $IOid);
    header('location: ../pages/cart_shopping.php');
    exit();
} elseif (isset($_POST['delete'])) {
    $IOid = intval($_POST['delete']);
    $conn->query('DELETE FROM "IOrders" WHERE "IOid" = ' . $IOid);
    header('location: ../pages/cart_shopping.php');
    exit();
} else {
    header('location: ../pages/cart_shopping.php');
    exit();
}
?>
