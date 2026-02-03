<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ใช้ JWT middleware - บังคับให้เป็น owner
$user = requireOwner('login.php');
$uid = $user->uid;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fid = intval($_POST["fid"]);
    $name = addslashes($_POST["name"]);
    $picture = addslashes($_POST["picture"]);
    $detail = addslashes($_POST["detail"]);
    $price = floatval($_POST["price"]);

    $conn->query("UPDATE food SET name = '$name', picture = '$picture', detail = '$detail', price = $price WHERE fid = $fid");
    
    header("Location: ../pages/owner_pizza.php");
    exit();
}
