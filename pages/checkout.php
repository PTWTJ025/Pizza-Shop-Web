<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ใช้ JWT middleware
$user = requireCustomer('login.php');
$uid = $user->uid;

// ดึงข้อมูลออเดอร์
$result = $conn->query('SELECT * FROM "IOrders", food WHERE "IOrders".fid = food.fid AND "IOrders".uid = ' . intval($uid));

// นับจำนวนออเดอร์
$status = "ยังไม่สั่งซื้อ";
$result_orders = $conn->query('SELECT * FROM "IOrders" WHERE uid = ' . intval($uid) . ' AND status = \'' . addslashes($status) . '\'');
$order_count = 0;
while ($result_orders->fetch_assoc()) {
    $order_count++;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <?php 
    $pageTitle = 'Pizza_Black - Checkout';
    include('../components/main-component.php'); 
    ?>
    <?php include('../components/popup.php'); ?>
</head>
<body class="bg-gray-50">
    <?php 
    $orderCount = $order_count;
    include('../components/navbar.php'); 
    ?>

    <div class="container mx-auto px-4 py-8">
        <h2 class="text-3xl font-bold mb-6 text-center" style="color: #5B5C5C;">สรุปการสั่งซื้อ</h2>
        
        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="pizza-gray">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">รูปภาพ</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">ชื่อ</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">ราคาต่อหน่วย</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">จำนวน</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">ราคารวม</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php
                        $totalPrice = 0;
                        if (isset($sampleProducts) && is_array($sampleProducts)) {
                            foreach ($sampleProducts as $product) {
                                $totalPrice += $product['total'];
                        ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="Product Image" class="w-20 h-20 object-cover rounded">
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900"><?php echo htmlspecialchars($product['name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium" style="color: #E57913;"><?php echo number_format($product['price'], 2); ?> บาท</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $product['quantity']; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold" style="color: #E57913;"><?php echo number_format($product['total'], 2); ?> บาท</td>
                        </tr>
                        <?php
                            }
                        } else {
                            echo '<tr><td colspan="5" class="px-6 py-8 text-center text-gray-500">ไม่มีสินค้าในตะกร้า</td></tr>';
                        }
                        ?>
                    </tbody>
                    <tfoot class="pizza-gray">
                        <tr>
                            <td colspan="3" class="px-6 py-4 text-right text-sm font-bold text-white">รวมทั้งหมด:</td>
                            <td class="px-6 py-4 text-sm font-bold text-white" id="totalPrice"><?php echo number_format($totalPrice, 2); ?> บาท</td>
                            <td class="px-6 py-4">
                                <button onclick="openorderStatus()" class="px-6 py-2 rounded-lg text-white font-bold transition-all hover:opacity-90 shadow-md hover:shadow-lg" style="background-color: #E57913;">
                                    สั่งซื้อสินค้า
                                </button>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <script>
        async function openorderStatus() {
            await CustomPopup.warning('ฟังก์ชันสั่งซื้อสินค้า (กำลังพัฒนา)', 'แจ้งเตือน');
        }
    </script>
</body>
</html>
