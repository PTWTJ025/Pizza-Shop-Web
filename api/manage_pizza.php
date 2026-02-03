<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

header('Content-Type: application/json');

// ใช้ JWT middleware - บังคับให้เป็น owner
$user = requireOwner('login.php');
$uid = $user->uid;

$response = ['success' => false, 'message' => ''];

// เพิ่มคอลัมน์ stock ถ้ายังไม่มี
try {
    $conn->query("ALTER TABLE food ADD COLUMN IF NOT EXISTS stock INTEGER DEFAULT 0");
} catch (Exception $e) {
    // Column อาจมีอยู่แล้ว
}

if ($_POST['action'] === 'add') {
    // เพิ่มพิซซ่าใหม่
    $name = addslashes($_POST['name']);
    $description = addslashes($_POST['description'] ?? '');
    $price = intval($_POST['price']);
    $stock = intval($_POST['stock'] ?? 1);
    $picture = addslashes($_POST['picture']);
    
    $result = $conn->query("INSERT INTO food (name, price, picture, description, stock) VALUES ('{$name}', {$price}, '{$picture}', '{$description}', {$stock})");
    
    if ($result) {
        $response['success'] = true;
        $response['message'] = 'เพิ่มเมนูสำเร็จ';
    } else {
        $response['message'] = 'เกิดข้อผิดพลาดในการเพิ่มเมนู';
    }
    
} elseif ($_POST['action'] === 'edit') {
    // แก้ไขพิซซ่า
    $fid = intval($_POST['fid']);
    $name = addslashes($_POST['name']);
    $description = addslashes($_POST['description'] ?? '');
    $price = intval($_POST['price']);
    $stock = intval($_POST['stock'] ?? 0);
    $picture = addslashes($_POST['picture']);
    
    $result = $conn->query("UPDATE food SET name = '{$name}', price = {$price}, picture = '{$picture}', description = '{$description}', stock = {$stock} WHERE fid = {$fid}");
    
    if ($result) {
        $response['success'] = true;
        $response['message'] = 'แก้ไขเมนูสำเร็จ';
    } else {
        $response['message'] = 'เกิดข้อผิดพลาดในการแก้ไขเมนู';
    }
    
} elseif ($_POST['action'] === 'delete') {
    // ลบพิซซ่า
    $fid = intval($_POST['fid']);
    
    // ตรวจสอบว่ามี order ที่ใช้ food นี้อยู่หรือไม่
    $check_orders = $conn->query('SELECT COUNT(*) as count FROM "IOrders" WHERE fid = ' . $fid);
    $order_count = $check_orders->fetch_assoc();
    
    if ($order_count['count'] > 0) {
        $response['message'] = 'ไม่สามารถลบได้ เนื่องจากมีคำสั่งซื้อที่ใช้เมนูนี้อยู่';
    } else {
        $result = $conn->query("DELETE FROM food WHERE fid = " . $fid);
        
        if ($result) {
            $response['success'] = true;
            $response['message'] = 'ลบเมนูสำเร็จ';
        } else {
            $response['message'] = 'เกิดข้อผิดพลาดในการลบเมนู';
        }
    }
}

echo json_encode($response);
?>
