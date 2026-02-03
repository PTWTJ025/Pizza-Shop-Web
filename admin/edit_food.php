<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ใช้ JWT middleware - บังคับให้เป็น owner
$user = requireOwner('login.php');
$uid = $user->uid;

// ดึงข้อมูล owner
$result = $conn->query('SELECT * FROM "user" WHERE uid = ' . intval($uid));
$uid_row = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <?php 
    $pageTitle = 'Pizza_Black - Edit Food';
    include('../components/main-component.php'); 
    ?>
</head>
<body class="bg-gray-50">
    <?php 
    $showSearch = false;
    include('../components/navbar.php'); 
    ?>

    <div class="container mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h2 class="text-3xl font-bold mb-6 text-center" style="color: #5B5C5C;">แก้ไขข้อมูลอาหาร</h2>
            <p class="text-center text-gray-600 mb-8">หน้าแก้ไขข้อมูลอาหาร (กำลังพัฒนา)</p>
        </div>
    </div>
</body>
</html>
