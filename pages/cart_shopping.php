<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';
require_once __DIR__ . '/../config/db_helper.php';

// ใช้ JWT middleware - บังคับให้เป็น customer
$user = requireCustomer('login.php');
$uid = $user->uid;

// Initialize DB Helper
DBHelper::init($conn);

// ดึงข้อมูลออเดอร์ด้วย JOIN พร้อม stock
$status = "ยังไม่สั่งซื้อ";
$cart_sql = 'SELECT o.*, 
             f.name as food_name, f.price as food_price, f.picture, f.stock,
             s.s_name, s.s_price,
             t.t_name, t.t_price
             FROM "IOrders" o
             JOIN food f ON o.fid = f.fid
             JOIN size s ON o.sid = s.sid
             JOIN type t ON o.tid = t.tid
             WHERE o.uid = ' . intval($uid) . ' AND o.status = \'' . addslashes($status) . '\'
             ORDER BY o."IOid" DESC';
$cart_result = $conn->query($cart_sql);
$cart_items = [];
while ($row = $cart_result->fetch_assoc()) {
    $cart_items[] = $row;
}

// คำนวณจำนวนรวมของแต่ละพิซซ่าในตะกร้า
$pizza_totals = [];
foreach ($cart_items as $item) {
    $fid = $item['fid'];
    if (!isset($pizza_totals[$fid])) {
        $pizza_totals[$fid] = 0;
    }
    $pizza_totals[$fid] += $item['amount'];
}

// นับจำนวนออเดอร์ (ใช้ COUNT แทน while loop)
$order_count = DBHelper::getOrderCount($uid, $status);
echo "<script>var orderCount = $order_count;</script>";

// ไม่ต้องจัดการ increase/decrease ที่นี่แล้ว ใช้ AJAX แทน
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <?php
    $pageTitle = 'Pizza_Black - ตะกร้าสินค้า';
    include('../components/main-component.php');
    ?>
</head>

<body class="bg-dark-pattern min-h-screen">
    <?php
    $orderCount = $order_count;
    include('../components/navbar.php');
    ?>

    <?php include('../components/popup.php'); ?>

    <div class="container mx-auto px-4 py-8">
        <h2 class="text-3xl font-bold mb-6 text-white">ตะกร้าสินค้า</h2>

        <?php if (!empty($cart_items)): ?>
            <div class="space-y-4">
                <?php
                $counter = 0;
                foreach ($cart_items as $item):
                    $counter++;
                    $totalPrice = $item['food_price'] + $item['s_price'] + $item['t_price'];
                    $stock = isset($item['stock']) ? intval($item['stock']) : 999;
                    $total_in_cart = $pizza_totals[$item['fid']];
                    $can_add_more = $total_in_cart < $stock;
                ?>
                    <div class="bg-gray-900 rounded-lg p-4 border border-gray-800" id="item-<?php echo $item['IOid']; ?>" data-price="<?php echo $totalPrice; ?>" data-stock="<?php echo $stock; ?>" data-fid="<?php echo $item['fid']; ?>">
                        <div class="flex gap-4">
                            <!-- รูปภาพ -->
                            <img src="<?php echo htmlspecialchars($item['picture']); ?>"
                                alt="<?php echo htmlspecialchars($item['food_name']); ?>"
                                class="w-24 h-24 object-cover rounded-lg">

                            <!-- รายละเอียด -->
                            <div class="flex-1">
                                <h3 class="text-lg font-bold text-white mb-1">
                                    <?php echo htmlspecialchars($item['food_name']); ?>
                                </h3>
                                <p class="text-sm text-gray-400 mb-2">
                                    ขนาด: <?php echo htmlspecialchars($item['s_name']); ?> |
                                    แป้ง: <?php echo htmlspecialchars($item['t_name']); ?>
                                </p>
                                <p class="text-orange-500 font-bold text-xl" id="price-<?php echo $item['IOid']; ?>">
                                    ฿<span id="total-<?php echo $item['IOid']; ?>"><?php echo number_format($totalPrice * $item['amount'], 0); ?></span>
                                </p>
                            </div>

                            <!-- จำนวนและปุ่มลบ -->
                            <div class="flex flex-col items-end justify-between">
                                <button type="button" onclick="confirmDelete(<?php echo $item['IOid']; ?>)"
                                    class="text-red-500 hover:text-red-400 transition-colors">
                                    <span class="inline-block w-5 h-5"></span>
                                    <script>
                                        document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('trash', 'outline', 'w-5 h-5');
                                    </script>
                                </button>

                                <div class="flex items-center gap-2">
                                    <button type="button" onclick="updateAmount(<?php echo $item['IOid']; ?>, 'decrease', <?php echo $totalPrice; ?>)"
                                        class="w-8 h-8 flex items-center justify-center rounded bg-gray-800 border border-gray-700 hover:border-orange-500 text-white transition-colors">
                                        −
                                    </button>
                                    <span class="w-12 text-center font-bold text-white leading-none" id="amount-<?php echo $item['IOid']; ?>"><?php echo $item['amount']; ?></span>
                                    <button type="button"
                                        onclick="updateAmount(<?php echo $item['IOid']; ?>, 'increase', <?php echo $totalPrice; ?>)"
                                        id="btn-increase-<?php echo $item['IOid']; ?>"
                                        class="w-8 h-8 flex items-center justify-center rounded bg-gray-800 border border-gray-700 hover:border-orange-500 text-white transition-colors <?php echo !$can_add_more ? 'opacity-50 cursor-not-allowed' : ''; ?>"
                                        <?php echo !$can_add_more ? 'disabled' : ''; ?>>
                                        +
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- สรุปยอด -->
            <div id="cartSummary" class="mt-6 bg-gray-900 rounded-lg p-6 border border-gray-800">
                <div class="space-y-3">
                    <div class="flex justify-between text-gray-400">
                        <span>จำนวนสินค้า</span>
                        <span id="totalItemCount">
                            <?php
                            $totalItems = 0;
                            foreach ($cart_items as $item) {
                                $totalItems += $item['amount'];
                            }
                            echo $totalItems;
                            ?> ชิ้น (<?php echo count($cart_items); ?> รายการ)
                        </span>
                    </div>
                    <div class="flex justify-between text-gray-400">
                        <span>ค่าจัดส่ง</span>
                        <span>฿15</span>
                    </div>
                    <div class="border-t border-gray-800 pt-3 flex justify-between text-xl font-bold">
                        <span class="text-white">ราคารวม</span>
                        <span class="text-orange-500" id="totalPrice"></span>
                    </div>
                </div>

                <button id="checkoutBtn" onclick="openConfirmationModal()"
                    class="w-full mt-6 py-3 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-bold text-lg transition-colors">
                    ชำระเงิน
                </button>
            </div>

        <?php else: ?>
            <div class="text-center py-12">
                <span class="inline-block w-24 h-24 text-gray-600 mb-4"></span>
                <script>
                    document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('shoppingCart', 'outline', 'w-24 h-24');
                </script>
                <p class="text-gray-400 text-xl">ตะกร้าสินค้าว่างเปล่า</p>
                <a href="index.php" class="inline-block mt-4 px-6 py-2 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-bold transition-colors">
                    เลือกซื้อสินค้า
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Address Modal -->
    <div id="addressModal"
        class="hidden fixed inset-0 z-50 flex items-center justify-center backdrop-blur-sm"
        onclick="if(event.target === this) closeAddressModal()">
        <div class="bg-gray-900 rounded-lg max-w-md w-full mx-4 p-6 border border-gray-800">
            <h2 class="text-2xl font-bold mb-4 text-white">เพิ่มที่อยู่ในการจัดส่ง</h2>
            <form id="addressForm" action="../api/process_checkout.php" method="post" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-2 text-gray-400">ชื่อ-นามสกุล</label>
                    <input type="text" name="fullname" required
                        class="w-full px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg text-white focus:outline-none focus:border-orange-500">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2 text-gray-400">หมายเลขโทรศัพท์</label>
                    <input type="tel" name="phone" required
                        class="w-full px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg text-white focus:outline-none focus:border-orange-500">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2 text-gray-400">ที่อยู่</label>
                    <textarea name="address" rows="3" required
                        class="w-full px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg text-white focus:outline-none focus:border-orange-500"></textarea>
                </div>
                <input type="hidden" name="total" id="priceTotal" value="">
                <div class="flex gap-3">
                    <button type="submit" name="bill"
                        class="flex-1 py-2 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-bold transition-colors">
                        บันทึก
                    </button>
                    <button type="button" onclick="closeAddressModal()"
                        class="flex-1 py-2 rounded-lg bg-gray-800 hover:bg-gray-700 text-white font-bold transition-colors">
                        ยกเลิก
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function calculateTotal() {
            let total = 0;
            let totalItems = 0;

            // คำนวณจากทุก item ที่มีอยู่ในหน้า
            const items = document.querySelectorAll('[id^="item-"]');
            items.forEach(itemDiv => {
                const IOid = itemDiv.id.replace('item-', '');
                const pricePerItem = parseFloat(itemDiv.dataset.price);
                const amountEl = document.getElementById('amount-' + IOid);
                if (amountEl) {
                    const amount = parseInt(amountEl.textContent);
                    if (!isNaN(pricePerItem) && !isNaN(amount)) {
                        total += pricePerItem * amount;
                        totalItems += amount;
                    }
                }
            });

            const uniqueItems = items.length;
            
            // ถ้าไม่มี item เหลือ แสดง 0
            if (uniqueItems === 0) {
                document.getElementById('totalPrice').textContent = '฿0';
                document.getElementById('priceTotal').value = '0';
                document.getElementById('totalItemCount').textContent = '0 ชิ้น (0 รายการ)';
                return;
            }

            const deliveryFee = 15;
            const totalWithDelivery = total + deliveryFee;

            document.getElementById('totalPrice').textContent = '฿' + totalWithDelivery.toFixed(0).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            document.getElementById('priceTotal').value = totalWithDelivery.toFixed(0);

            // อัพเดทจำนวนสินค้าทั้งหมด
            document.getElementById('totalItemCount').textContent = totalItems + ' ชิ้น (' + uniqueItems + ' รายการ)';
        }

        let updateTimeout = null;

        async function updateAmount(IOid, action, pricePerItem) {
            // เช็คว่าปุ่มถูก disable หรือไม่ (ไม่แสดง popup แค่ไม่ให้กด)
            if (action === 'increase') {
                const btn = document.getElementById('btn-increase-' + IOid);
                if (btn && btn.disabled) {
                    return; // ไม่ทำอะไรเลย
                }
            }

            // อัพเดท UI ทันที (Optimistic Update)
            const amountElement = document.getElementById('amount-' + IOid);
            if (!amountElement) return; // ถ้า element ไม่มีแล้ว ไม่ต้องทำอะไร

            let currentAmount = parseInt(amountElement.textContent);

            if (action === 'increase') {
                currentAmount++;

                // อัพเดทตัวเลขทันที
                amountElement.textContent = currentAmount;

                // อัพเดทราคารวมของ item นี้ทันที
                const itemTotal = pricePerItem * currentAmount;
                const totalElement = document.getElementById('total-' + IOid);
                if (totalElement) {
                    totalElement.textContent = itemTotal.toFixed(0).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
                }

                // เช็คและอัพเดทสถานะปุ่ม +
                checkStockLimit(IOid);

                // คำนวณยอดรวมทันที
                calculateTotal();

                // ส่ง request ไป backend (debounce)
                clearTimeout(updateTimeout);
                updateTimeout = setTimeout(() => {
                    sendUpdateRequest(IOid, action);
                }, 300);

            } else if (action === 'decrease') {
                // ถ้าจำนวนเหลือ 1 หรือน้อยกว่า ให้ลบ item ออก
                if (currentAmount <= 1) {
                    // เก็บ fid ก่อนลบ element
                    const itemDiv = document.getElementById('item-' + IOid);
                    const fid = itemDiv ? itemDiv.dataset.fid : null;

                    // ลบ item ออกจากหน้าทันที
                    if (itemDiv) {
                        itemDiv.remove();
                    }

                    // ถ้าไม่มี item เหลือ ซ่อนส่วนสรุปยอดและปิดปุ่มทันที
                    if (document.querySelectorAll('[id^="item-"]').length === 0) {
                        // ซ่อนส่วนสรุปยอดทันที
                        const summaryDiv = document.getElementById('cartSummary');
                        if (summaryDiv) {
                            summaryDiv.innerHTML = '<div class="text-center py-8"><p class="text-gray-400">กำลังอัปเดตตะกร้า...</p></div>';
                        }
                        
                        // ส่ง request ไป backend แล้วรีเฟรช
                        sendUpdateRequest(IOid, action).then(() => {
                            window.location.href = 'cart_shopping.php';
                        });
                        return;
                    }

                    // ส่ง request ไป backend ทันที (ไม่ใช้ debounce)
                    await sendUpdateRequest(IOid, action);

                    // คำนวณยอดรวมใหม่
                    calculateTotal();

                    // อัพเดทสถานะปุ่ม + ของพิซซ่าชิ้นเดียวกัน (ถ้ายังมี)
                    if (fid) {
                        updateStockLimitByFid(fid);
                    }
                    return;
                }

                // ถ้ายังมีจำนวนเหลือมากกว่า 1 ให้ลดลง
                currentAmount--;

                // อัพเดทตัวเลขทันที
                amountElement.textContent = currentAmount;

                // อัพเดทราคารวมของ item นี้ทันที
                const itemTotal = pricePerItem * currentAmount;
                const totalElement = document.getElementById('total-' + IOid);
                if (totalElement) {
                    totalElement.textContent = itemTotal.toFixed(0).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
                }

                // เช็คและอัพเดทสถานะปุ่ม +
                checkStockLimit(IOid);

                // คำนวณยอดรวมทันที
                calculateTotal();

                // ส่ง request ไป backend ทันที (ไม่ใช้ debounce สำหรับ decrease)
                await sendUpdateRequest(IOid, action);
            }
        }

        function checkStockLimit(IOid) {
            const itemDiv = document.getElementById('item-' + IOid);

            // ถ้า item ถูกลบไปแล้ว ไม่ต้องเช็ค
            if (!itemDiv) return;

            const stock = parseInt(itemDiv.dataset.stock);
            const fid = parseInt(itemDiv.dataset.fid);

            updateStockLimitByFid(fid);
        }

        function updateStockLimitByFid(fid) {
            // คำนวณจำนวนรวมของพิซซ่าชิ้นนี้ในตะกร้า
            let totalAmount = 0;
            let stock = 0;

            document.querySelectorAll('[data-fid="' + fid + '"]').forEach(item => {
                const amountEl = document.getElementById('amount-' + item.id.replace('item-', ''));
                if (amountEl) {
                    const amount = parseInt(amountEl.textContent);
                    totalAmount += amount;
                }
                // เก็บค่า stock จาก item แรกที่เจอ
                if (stock === 0 && item.dataset.stock) {
                    stock = parseInt(item.dataset.stock);
                }
            });

            // อัพเดทสถานะปุ่ม + ของทุก item ที่เป็นพิซซ่าชิ้นเดียวกัน
            document.querySelectorAll('[data-fid="' + fid + '"]').forEach(item => {
                const btnId = 'btn-increase-' + item.id.replace('item-', '');
                const btn = document.getElementById(btnId);

                if (btn) {
                    if (totalAmount >= stock) {
                        btn.disabled = true;
                        btn.classList.add('opacity-50', 'cursor-not-allowed');
                        btn.classList.remove('hover:border-orange-500');
                    } else {
                        btn.disabled = false;
                        btn.classList.remove('opacity-50', 'cursor-not-allowed');
                        btn.classList.add('hover:border-orange-500');
                    }
                }
            });
        }

        async function sendUpdateRequest(IOid, action) {
            try {
                const formData = new FormData();
                formData.append(action, IOid);

                const response = await fetch('../api/update_amount.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (!result.success) {
                    // ถ้า error แสดง popup และรีเฟรชหน้า
                    if (result.message) {
                        await CustomPopup.error(result.message, 'ไม่สามารถเพิ่มได้');
                    }
                    location.reload();
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            calculateTotal();

            // เช็คสถานะปุ่ม + ทั้งหมดตอนโหลดหน้า
            document.querySelectorAll('[id^="item-"]').forEach(item => {
                const IOid = item.id.replace('item-', '');
                checkStockLimit(IOid);
            });
        });

        function openConfirmationModal() {
            if (orderCount > 0) {
                document.getElementById('addressModal').classList.remove('hidden');
            } else {
                CustomPopup.warning('โปรดเลือกสินค้าก่อน', 'แจ้งเตือน');
            }
        }

        function closeAddressModal() {
            document.getElementById('addressModal').classList.add('hidden');
        }

        async function confirmDelete(IOid) {
            const result = await CustomPopup.confirm(
                'คุณต้องการลบสินค้านี้ออกจากตะกร้าหรือไม่?',
                'ยืนยันการลบ',
                'ลบ',
                'ยกเลิก'
            );

            if (result) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '../api/delete.php';

                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'delete';
                input.value = IOid;

                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>

</html>