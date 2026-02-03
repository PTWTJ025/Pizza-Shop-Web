<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

header('Content-Type: application/json');

// ใช้ JWT middleware
$user = requireCustomer('login.php');
$uid = $user->uid;

$response = ['success' => false, 'message' => ''];

if (isset($_POST['increase'])) {
    $IOid = intval($_POST['increase']);
    
    // ดึงข้อมูล order และ stock
    $order_result = $conn->query('SELECT o.*, f.stock FROM "IOrders" o JOIN food f ON o.fid = f.fid WHERE o."IOid" = ' . $IOid . ' AND o.uid = ' . $uid);
    $order = $order_result->fetch_assoc();
    
    if ($order) {
        $current_amount = intval($order['amount']);
        $stock = isset($order['stock']) ? intval($order['stock']) : 999;
        
        // เช็คจำนวนรวมของสินค้าชิ้นนี้ในตะกร้า (ทุก size/type)
        $status = "ยังไม่สั่งซื้อ";
        $total_result = $conn->query('SELECT SUM(amount) as total FROM "IOrders" WHERE uid = ' . $uid . ' AND fid = ' . $order['fid'] . ' AND status = \'' . addslashes($status) . '\'');
        $total_row = $total_result->fetch_assoc();
        $total_in_cart = $total_row['total'] ? intval($total_row['total']) : 0;
        
        // ถ้าเพิ่มแล้วเกิน stock ให้แจ้งเตือน
        if ($total_in_cart >= $stock) {
            $response['success'] = false;
            $response['message'] = 'สินค้าคงเหลือไม่เพียงพอ (เหลือ ' . $stock . ' ชิ้น)';
            echo json_encode($response);
            exit();
        }
        
        $conn->query('UPDATE "IOrders" SET amount = amount + 1 WHERE "IOid" = ' . $IOid . ' AND uid = ' . $uid);
        
        // ดึงจำนวนใหม่
        $result = $conn->query('SELECT amount FROM "IOrders" WHERE "IOid" = ' . $IOid);
        $row = $result->fetch_assoc();
        
        $response['success'] = true;
        $response['amount'] = $row['amount'];
    }
    
} elseif (isset($_POST['decrease'])) {
    $IOid = intval($_POST['decrease']);
    
    $check_result = $conn->query('SELECT amount FROM "IOrders" WHERE "IOid" = ' . $IOid . ' AND uid = ' . $uid);
    $check_row = $check_result->fetch_assoc();
    $amount = $check_row['amount'];

    if ($amount > 1) {
        $conn->query('UPDATE "IOrders" SET amount = amount - 1 WHERE "IOid" = ' . $IOid);
        $response['success'] = true;
        $response['amount'] = $amount - 1;
    } else {
        // ถ้าจำนวนเป็น 1 ให้ลบออกเลย
        $conn->query('DELETE FROM "IOrders" WHERE "IOid" = ' . $IOid);
        $response['success'] = true;
        $response['amount'] = 0;
        $response['deleted'] = true;
    }
}

echo json_encode($response);
?>