<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';
require_once __DIR__ . '/../config/db_helper.php';

// ใช้ JWT middleware - บังคับให้เป็น customer
$user = requireCustomer('login.php');
$uid = $user->uid;

// Initialize DB Helper
DBHelper::init($conn);

// นับจำนวนออเดอร์ในตะกร้า
$status = "ยังไม่สั่งซื้อ";
$order_count = DBHelper::getOrderCount($uid, $status);

// Get all receipts for this customer
$receipts = $conn->query('SELECT * FROM receipt WHERE uid = ' . intval($uid) . ' ORDER BY created_at DESC');

// Fetch ข้อมูลเก็บใน array
$receipts_array = [];
if ($receipts) {
    while ($row = $receipts->fetch_assoc()) {
        $receipts_array[] = $row;
    }
}

// ถ้าไม่มี receipt แต่มี IOrders ที่มี bill_id ให้สร้าง virtual receipts
if (empty($receipts_array)) {
    $virtual_receipts = $conn->query('
        SELECT DISTINCT o.bill_id, o.uid, MIN(o."IOid") as first_order_id,
               MAX(CASE WHEN o.status = \'ชำระเงินแล้ว\' THEN \'ชำระเงินแล้ว\' ELSE o.status END) as status
        FROM "IOrders" o 
        WHERE o.uid = ' . intval($uid) . ' AND o.bill_id IS NOT NULL
        GROUP BY o.bill_id, o.uid
        ORDER BY o.bill_id DESC
    ');
    
    if ($virtual_receipts) {
        while ($row = $virtual_receipts->fetch_assoc()) {
            // คำนวณยอดรวมจาก IOrders
            $bill_id = $row['bill_id'];
            $items = $conn->query('
                SELECT o.amount, f.price as food_price, s.s_price, t.t_price 
                FROM "IOrders" o 
                JOIN food f ON o.fid = f.fid 
                JOIN size s ON o.sid = s.sid 
                JOIN type t ON o.tid = t.tid 
                WHERE o.bill_id = ' . $bill_id
            );
            
            $calculated_total = 0;
            if ($items) {
                while ($item = $items->fetch_assoc()) {
                    $item_price = $item['food_price'] + $item['s_price'] + $item['t_price'];
                    $calculated_total += $item_price * $item['amount'];
                }
            }
            
            $final_total = $calculated_total + 15; // delivery fee
            
            // สร้าง virtual receipt
            $receipts_array[] = [
                'recId' => $bill_id,
                'uid' => $row['uid'],
                'name' => 'Customer ' . $row['uid'],
                'phone' => '0000000000',
                'address' => 'Address for customer ' . $row['uid'],
                'total' => $final_total,
                'status' => $row['status'],
                'created_at' => date('Y-m-d H:i:s'),
                'is_virtual' => true
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <?php 
    $pageTitle = 'Pizza_Black - รายการคำสั่งซื้อ';
    include('../components/main-component.php'); 
    ?>
</head>
<body class="bg-dark-pattern min-h-screen">
    <?php 
    $orderCount = $order_count;
    include('../components/navbar.php'); 
    ?>

    <div class="container mx-auto px-4 py-8">
        <h2 class="text-3xl font-bold mb-6 text-white">รายการคำสั่งซื้อ</h2>

        <?php if (count($receipts_array) > 0): ?>
            <div class="space-y-4">
                <?php foreach ($receipts_array as $receipt): ?>
                <?php
                // ดึงรายการสินค้าในออเดอร์นี้
                $recId = intval($receipt['recId']);
                $items_query = 'SELECT o.*, f.name as food_name, f.picture, f.price as food_price,
                               s.s_name, s.s_price, t.t_name, t.t_price,
                               (f.price + s.s_price + t.t_price) as item_price
                               FROM "IOrders" o
                               JOIN food f ON o.fid = f.fid
                               JOIN size s ON o.sid = s.sid
                               JOIN type t ON o.tid = t.tid
                               WHERE o.bill_id = ' . $recId;
                $items_result = $conn->query($items_query);
                ?>
                <div class="bg-gray-900 rounded-lg p-4 sm:p-6 border border-gray-800">
                    <!-- Header -->
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-3 mb-4 pb-4 border-b border-gray-800">
                        <div>
                            <h3 class="text-lg font-bold text-white mb-1">
                                คำสั่งซื้อ #<?php echo $receipt['recId']; ?>
                                <?php if (isset($receipt['is_virtual'])): ?>
                                    <span class="text-xs text-yellow-400">(กู้คืนข้อมูล)</span>
                                <?php endif; ?>
                            </h3>
                            <p class="text-sm text-gray-400">
                                <?php echo date('d/m/Y H:i', strtotime($receipt['created_at'])); ?>
                            </p>
                        </div>
                        <div>
                            <?php if ($receipt['status'] == 'ชำระเงินแล้ว'): ?>
                                <span class="inline-block px-3 py-1 rounded-lg text-sm font-medium bg-yellow-500 bg-opacity-20 text-yellow-500 border border-yellow-500">
                                    กำลังจัดเตรียม
                                </span>
                            <?php elseif ($receipt['status'] == 'จัดส่งแล้ว'): ?>
                                <span class="inline-block px-3 py-1 rounded-lg text-sm font-medium bg-green-500 bg-opacity-20 text-green-500 border border-green-500">
                                    จัดส่งแล้ว
                                </span>
                            <?php else: ?>
                                <span class="inline-block px-3 py-1 rounded-lg text-sm font-medium bg-gray-700 text-gray-300 border border-gray-700">
                                    <?php echo htmlspecialchars($receipt['status']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Items List -->
                    <?php if ($items_result && $items_result->num_rows > 0): ?>
                    <div class="mb-4">
                        <p class="text-sm text-gray-400 mb-3">รายการสินค้า (<?php echo $items_result->num_rows; ?> รายการ)</p>
                        <div class="space-y-2">
                            <?php 
                            $order_total = 0;
                            while ($item = $items_result->fetch_assoc()): 
                                $item_total = $item['item_price'] * $item['amount'];
                                $order_total += $item_total;
                            ?>
                            <div class="flex gap-3 bg-gray-800 rounded-lg p-3">
                                <img src="<?php echo htmlspecialchars($item['picture']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['food_name']); ?>"
                                     class="w-16 h-16 object-cover rounded"
                                     onerror="this.src='../img/pizza_icon.png'">
                                <div class="flex-1">
                                    <p class="text-white font-medium"><?php echo htmlspecialchars($item['food_name']); ?></p>
                                    <div class="text-sm text-gray-400 space-y-1">
                                        <p>ขนาด: <?php echo htmlspecialchars($item['s_name']); ?> 
                                           <?php if ($item['s_price'] > 0): ?>
                                               <span class="text-orange-400">(+฿<?php echo number_format($item['s_price'], 0); ?>)</span>
                                           <?php endif; ?>
                                        </p>
                                        <p>แป้ง: <?php echo htmlspecialchars($item['t_name']); ?>
                                           <?php if ($item['t_price'] > 0): ?>
                                               <span class="text-orange-400">(+฿<?php echo number_format($item['t_price'], 0); ?>)</span>
                                           <?php endif; ?>
                                        </p>
                                        <p>จำนวน: <span class="text-white font-medium"><?php echo $item['amount']; ?> ชิ้น</span></p>
                                        <p class="text-xs text-gray-500">
                                            ราคาพื้นฐาน: ฿<?php echo number_format($item['food_price'], 0); ?> + 
                                            ขนาด: ฿<?php echo number_format($item['s_price'], 0); ?> + 
                                            แป้ง: ฿<?php echo number_format($item['t_price'], 0); ?> = 
                                            <span class="text-orange-400">฿<?php echo number_format($item['item_price'], 0); ?>/ชิ้น</span>
                                        </p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-orange-500 font-bold text-lg">฿<?php echo number_format($item_total, 0); ?></p>
                                    <p class="text-xs text-gray-400">
                                        ฿<?php echo number_format($item['item_price'], 0); ?> × <?php echo $item['amount']; ?>
                                    </p>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="mb-4 p-3 bg-red-900 bg-opacity-20 border border-red-500 rounded-lg">
                        <p class="text-red-400 text-sm">⚠️ ไม่พบรายการสินค้าในออเดอร์นี้</p>
                        <p class="text-red-300 text-xs mt-1">bill_id: <?php echo $receipt['recId']; ?></p>
                    </div>
                    <?php endif; ?>

                    <!-- Details - ข้อมูลผู้รับ -->
                    <div class="bg-gray-800 rounded-lg p-4 mt-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">ชื่อผู้รับ</p>
                                <p class="text-white font-medium"><?php echo htmlspecialchars($receipt['name']); ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">เบอร์โทร</p>
                                <p class="text-white font-medium"><?php echo htmlspecialchars($receipt['phone']); ?></p>
                            </div>
                            <div class="sm:col-span-2">
                                <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">ที่อยู่จัดส่ง</p>
                                <p class="text-white"><?php echo htmlspecialchars($receipt['address']); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Footer - ยอดรวม -->
                    <div class="flex justify-end pt-4 mt-4 border-t border-gray-700">
                        <div class="text-right">
                            <p class="text-sm text-gray-400">ยอดรวมทั้งหมด</p>
                            <p class="text-2xl font-bold text-orange-500">
                                ฿<?php echo number_format($order_total + 15, 0); ?>
                            </p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <span class="inline-block w-24 h-24 text-gray-600 mb-4"></span>
                <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('shoppingBag', 'outline', 'w-24 h-24');</script>
                <p class="text-gray-400 text-xl mb-2">ยังไม่มีคำสั่งซื้อ</p>
                <p class="text-gray-500 mb-6">คุณยังไม่มีประวัติการสั่งซื้อ</p>
                <a href="index.php" 
                   class="inline-block px-6 py-2 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-bold transition-colors">
                    เริ่มสั่งพิซซ่า
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
