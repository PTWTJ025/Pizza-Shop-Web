<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ใช้ JWT middleware
$user = requireCustomer('login.php');
$uid = $user->uid;

if (isset($_POST['add_to_cart'])) {
    if (isset($_POST['size']) && isset($_POST['type'])) {
        $sid = intval($_POST['size']);
        $tid = intval($_POST['type']);
        $fid = intval($_POST['pizza']);
        $amount = 1;
        $status = "ยังไม่สั่งซื้อ";

        // เช็คว่ารายการสินค้าที่จะเพิ่มซ้ำกับที่มีอยู่ในฐานข้อมูลหรือไม่
        $check_result = $conn->query('SELECT * FROM "IOrders" WHERE uid = ' . $uid . ' AND status = \'' . addslashes($status) . '\' AND fid = ' . $fid . ' AND sid = ' . $sid . ' AND tid = ' . $tid);

        if ($check_result->num_rows > 0) {
            // ถ้ารายการสินค้าซ้ำ ให้เพิ่มจำนวน amount ทีละ 1
            $conn->query('UPDATE "IOrders" SET amount = amount + 1 WHERE uid = ' . $uid . ' AND fid = ' . $fid . ' AND sid = ' . $sid . ' AND tid = ' . $tid . ' AND status = \'' . addslashes($status) . '\'');
        } else {
            // เพิ่มรายการสินค้าใหม่โดยไม่ต้องมี bill_id (จะได้ตอนชำระเงินจาก process_checkout.php)
            $conn->query('INSERT INTO "IOrders" (uid, fid, amount, status, sid, tid) VALUES (' . $uid . ', ' . $fid . ', ' . $amount . ', \'' . addslashes($status) . '\', ' . $sid . ', ' . $tid . ')');
        }
    }
    header("location: ../pages/customer.php");
    exit();
}
?>