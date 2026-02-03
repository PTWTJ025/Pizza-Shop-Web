<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ใช้ JWT middleware
$user = requireCustomer('login.php');
$uid = $user->uid;

if (isset($_POST['bill'])) {
    $fullname = trim($_POST['fullname']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $total = floatval($_POST['total']);
    
    // Validation
    if (empty($fullname) || empty($phone) || empty($address)) {
        header("Location: ../pages/cart_shopping.php");
        exit();
    }
    
    // Get all items in cart
    $status = "ยังไม่สั่งซื้อ";
    $cart_items_result = $conn->query('SELECT "IOrders".*, food.price as food_price, size.s_price, type.t_price 
                            FROM "IOrders" 
                            JOIN food ON "IOrders".fid = food.fid 
                            JOIN size ON "IOrders".sid = size.sid 
                            JOIN type ON "IOrders".tid = type.tid 
                            WHERE "IOrders".uid = ' . $uid . ' AND "IOrders".status = \'' . addslashes($status) . '\'');
    
    if ($cart_items_result->num_rows == 0) {
        header("Location: ../pages/cart_shopping.php");
        exit();
    }
    
    // Store cart items in array for reuse
    $cart_items = [];
    while ($row = $cart_items_result->fetch_assoc()) {
        $cart_items[] = $row;
    }
    
    // Calculate total from database (don't trust frontend)
    $calculated_total = 0;
    foreach ($cart_items as $item) {
        $item_price = $item['food_price'] + $item['s_price'] + $item['t_price'];
        $item_total = $item_price * $item['amount'];
        $calculated_total += $item_total;
    }
    
    // Add delivery fee
    $delivery_fee = 15;
    $final_total = $calculated_total + $delivery_fee;
    
    // Use calculated total instead of POST data for security
    $total_to_save = $final_total;
    
    // Debug logging
    error_log("POST total: " . $total);
    error_log("Calculated subtotal: " . $calculated_total);
    error_log("Delivery fee: " . $delivery_fee);
    error_log("Final total to save: " . $total_to_save);
    
    // Create receipt
    $receipt_status = "ชำระเงินแล้ว";
    $conn->query('INSERT INTO receipt (uid, name, phone, address, total, status) VALUES (' . $uid . ', \'' . addslashes($fullname) . '\', \'' . addslashes($phone) . '\', \'' . addslashes($address) . '\', ' . $total_to_save . ', \'' . addslashes($receipt_status) . '\')');
    
    // Get the last inserted receipt ID
    $receipt_result = $conn->query('SELECT "recId" FROM receipt WHERE uid = ' . $uid . ' ORDER BY created_at DESC LIMIT 1');
    $receipt_row = $receipt_result->fetch_assoc();
    $receipt_id = $receipt_row['recId'];
    
    // Update all cart items with receipt ID and change status
    $new_status = "ชำระเงินแล้ว";
    $update_query = 'UPDATE "IOrders" SET status = \'' . addslashes($new_status) . '\', bill_id = ' . $receipt_id . ' WHERE uid = ' . $uid . ' AND status = \'' . addslashes($status) . '\'';
    error_log("Update query: " . $update_query);
    $conn->query($update_query);
    
    // หัก stock จากตาราง food
    foreach ($cart_items as $item) {
        $fid = intval($item['fid']);
        $amount = intval($item['amount']);
        $conn->query('UPDATE food SET stock = stock - ' . $amount . ' WHERE fid = ' . $fid);
    }
    
    header("Location: ../pages/order_list.php");
    exit();
} else {
    header("Location: ../pages/cart_shopping.php");
    exit();
}
?>
