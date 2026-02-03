<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ใช้ JWT middleware - บังคับให้เป็น owner
$user = requireOwner('login.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['status']) && isset($_POST['recid'])) {
        $status = addslashes($_POST['status']);
        $rec = intval($_POST['recid']);
        
        // Update receipt status
        $conn->query('UPDATE receipt SET status = \'' . $status . '\' WHERE "recId" = ' . $rec);
        
        // Also update IOrders status
        $conn->query('UPDATE "IOrders" SET status = \'' . $status . '\' WHERE bill_id = ' . $rec);
    }

    header('location: ../pages/owner.php');
    exit();
}
?>
