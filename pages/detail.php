<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ใช้ JWT middleware
$user = requireLogin('login.php');
$uid = $user->uid;

// Get user type
$result = $conn->query('SELECT * FROM "user" WHERE uid = ' . intval($uid));
$uid_row = $result->fetch_assoc();

// Get order count
$status = "ยังไม่สั่งซื้อ";
$result_orders = $conn->query('SELECT * FROM "IOrders" WHERE uid = ' . intval($uid) . ' AND status = \'' . addslashes($status) . '\'');
$order_count = 0;
while ($result_orders->fetch_assoc()) {
    $order_count++;
}

// Get order details
if (isset($_GET['recId'])) {
    $recId = intval($_GET['recId']);
    $rec_result_query = $conn->query('SELECT * FROM "IOrders" WHERE bill_id = ' . $recId);
    $rec_result = [];
    while ($row = $rec_result_query->fetch_assoc()) {
        $rec_result[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <?php 
    $pageTitle = 'Pizza_Black - Order Details';
    include('../components/main-component.php'); 
    ?>
</head>
<body class="bg-gray-50">
    <?php 
    $orderCount = $order_count;
    include('../components/navbar.php'); 
    ?>

    <div class="container mx-auto px-4 py-8">
        <!-- Back Button -->
        <a href="<?php echo ($uid_row['type'] === 'owner') ? 'owner.php' : 'order_list.php'; ?>" 
           class="inline-flex items-center text-gray-600 hover:text-gray-800 mb-6 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i>
            <span>กลับ</span>
        </a>

        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
            <div class="pizza-gray p-6">
                <h2 class="text-2xl font-bold text-white text-center">รายละเอียดออเดอร์</h2>
            </div>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="pizza-gray">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-medium text-white uppercase tracking-wider">รูปภาพ</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-white uppercase tracking-wider">ชื่อ</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-white uppercase tracking-wider">ราคา</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-white uppercase tracking-wider">จำนวน</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php
                        $totalOrderPrice = 0;
                        if (isset($rec_result) && count($rec_result) > 0) {
                            foreach ($rec_result as $row) {
                                $sid = $row['sid'];
                                $tid = $row['tid'];
                                $fid = $row['fid'];

                                $foodResult = $conn->query("SELECT * FROM food WHERE fid = " . intval($fid));
                                $foodRow = $foodResult->fetch_assoc();
                                $foodPrice = $foodRow['price'];

                                $sizeResult = $conn->query("SELECT * FROM size WHERE sid = " . intval($sid));
                                $sizeRow = $sizeResult->fetch_assoc();
                                $sizePrice = $sizeRow['s_price'];

                                $typeResult = $conn->query("SELECT * FROM type WHERE tid = " . intval($tid));
                                $typeRow = $typeResult->fetch_assoc();
                                $typePrice = $typeRow['t_price'];

                                $totalPrice = ($foodPrice + $sizePrice + $typePrice) * $row['amount'];
                                $totalOrderPrice += $totalPrice;

                                $size_query = $conn->query("SELECT * FROM size,type WHERE sid = " . intval($row['sid']) . " and tid = " . intval($row['tid']));
                                $opt_row = $size_query->fetch_assoc();
                        ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <img src="<?php echo htmlspecialchars($foodRow['picture']); ?>" alt="<?php echo htmlspecialchars($foodRow['name']); ?>" class="w-32 h-32 object-cover rounded-lg shadow-md">
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($foodRow['name']); ?></div>
                                <div class="text-sm text-gray-500 mt-1">
                                    ขนาด: <?php echo htmlspecialchars($sizeRow['s_name'] ?? $sizeRow['size']); ?><br>
                                    ประเภท: <?php echo htmlspecialchars($typeRow['t_name'] ?? $typeRow['type']); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold" style="color: #E57913;"><?php echo number_format($totalPrice, 2); ?> บาท</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $row['amount']; ?> ถาด</td>
                        </tr>
                        <?php
                            }
                        } else {
                            echo '<tr><td colspan="4" class="px-6 py-8 text-center text-gray-500">ไม่พบข้อมูลออเดอร์</td></tr>';
                        }
                        ?>
                    </tbody>
                    <tfoot class="pizza-gray">
                        <tr>
                            <td colspan="2" class="px-6 py-4 text-right text-sm font-bold text-white">ราคารวมทั้งหมด:</td>
                            <td class="px-6 py-4 text-lg font-bold text-white" style="color: #E57913;"><?php echo number_format($totalOrderPrice, 2); ?> บาท</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
