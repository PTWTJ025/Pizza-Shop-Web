<?php
require_once __DIR__ . '/../config/config.php';

// ดึงข้อมูล receipt ที่ name เป็นค่าว่าง
$receiptResult = $conn->query("SELECT * FROM receipt WHERE name = ''");

while ($rec_row = $receiptResult->fetch_assoc()) {
    $recId = intval($rec_row['recId']);

    // ดึงข้อมูลจาก IOrders
    $ordersResult = $conn->query('SELECT * FROM "IOrders" WHERE bill_id = ' . $recId);

    // ตรวจสอบว่ามีข้อมูลใน IOrders หรือไม่
    if ($ordersResult->num_rows == 0) {
        // ถ้าไม่มีข้อมูลใน IOrders ลบข้อมูลจากตาราง receipt
        $conn->query('DELETE FROM receipt WHERE "recId" = ' . $recId);
    }
}
?>
