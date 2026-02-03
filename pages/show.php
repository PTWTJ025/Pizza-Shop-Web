<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ใช้ JWT middleware
$user = requireCustomer('login.php');
$uid = $user->uid;

// Get order count
$status = "ยังไม่สั่งซื้อ";
$result_orders = $conn->query('SELECT * FROM "IOrders" WHERE uid = ' . intval($uid) . ' AND status = \'' . addslashes($status) . '\'');
$order_count = 0;
while ($result_orders->fetch_assoc()) {
    $order_count++;
}

// Get pizza details
if (isset($_GET['fid'])) {
    $fid = intval($_GET['fid']);
    $result = $conn->query('SELECT * FROM food WHERE fid = ' . $fid);
    $food_row = $result->fetch_assoc();

    if (!$food_row) {
        header("Location: index.php");
        exit();
    }

    // ตรวจสอบ stock (ถ้าไม่มีคอลัมน์ stock ให้ใช้ค่า default 999)
    $stock = isset($food_row['stock']) ? intval($food_row['stock']) : 999;
    $is_out_of_stock = ($stock <= 0);
} else {
    header("Location: index.php");
    exit();
}

// Get all sizes and types
$sizes_result = $conn->query("SELECT * FROM size ORDER BY s_price ASC");
$types_result = $conn->query("SELECT * FROM type ORDER BY t_price ASC");

// Handle add to cart
if (isset($_POST['add_to_cart'])) {
    $fid = intval($_POST['fid']);
    $sid = intval($_POST['size']);
    $tid = intval($_POST['type']);
    $amount = intval($_POST['amount']);
    $status = "ยังไม่สั่งซื้อ";

    // ตรวจสอบ stock อีกครั้งก่อนเพิ่มลงตะกร้า
    $stock_check = $conn->query('SELECT stock FROM food WHERE fid = ' . $fid);
    $stock_row = $stock_check->fetch_assoc();
    $available_stock = isset($stock_row['stock']) ? intval($stock_row['stock']) : 999;

    // เช็คจำนวนที่มีในตะกร้าอยู่แล้ว
    $cart_check = $conn->query('SELECT SUM(amount) as total FROM "IOrders" WHERE uid = ' . $uid . ' AND fid = ' . $fid . ' AND status = \'' . addslashes($status) . '\'');
    $cart_row = $cart_check->fetch_assoc();
    $current_in_cart = $cart_row['total'] ? intval($cart_row['total']) : 0;

    // ตรวจสอบว่าจำนวนรวมเกิน stock หรือไม่
    if (($current_in_cart + $amount) > $available_stock) {
        header("Location: show.php?fid=" . $fid . "&error=insufficient_stock&available=" . ($available_stock - $current_in_cart));
        exit();
    }

    // Check if item already exists in cart
    $check_result = $conn->query('SELECT * FROM "IOrders" WHERE uid = ' . $uid . ' AND fid = ' . $fid . ' AND sid = ' . $sid . ' AND tid = ' . $tid . ' AND status = \'' . addslashes($status) . '\'');

    if ($check_result->num_rows > 0) {
        // Update amount
        $conn->query('UPDATE "IOrders" SET amount = amount + ' . $amount . ' WHERE uid = ' . $uid . ' AND fid = ' . $fid . ' AND sid = ' . $sid . ' AND tid = ' . $tid . ' AND status = \'' . addslashes($status) . '\'');
    } else {
        // Insert new item
        $conn->query('INSERT INTO "IOrders" (uid, fid, sid, tid, amount, status) VALUES (' . $uid . ', ' . $fid . ', ' . $sid . ', ' . $tid . ', ' . $amount . ', \'' . addslashes($status) . '\')');
    }

    header("Location: cart_shopping.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <?php
    $pageTitle = 'Pizza_Black - ' . htmlspecialchars($food_row['name']);
    include('../components/main-component.php');
    ?>
</head>

<body class="bg-dark-pattern min-h-screen">
    <?php
    $orderCount = $order_count;
    include('../components/navbar.php');
    ?>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">

            <div class="bg-gray-900 rounded-lg overflow-hidden border border-gray-800">
                <!-- Pizza Image - Full Width -->
                <div class="w-full bg-black p-4 sm:p-8 flex items-center justify-center">
                    <img src="<?php echo htmlspecialchars($food_row['picture']); ?>"
                        alt="<?php echo htmlspecialchars($food_row['name']); ?>"
                        class="w-full max-w-md rounded-lg object-contain">
                </div>

                <!-- Pizza Details -->
                <div class="p-4 sm:p-8">
                    <h1 class="text-2xl sm:text-3xl font-bold mb-2 text-white">
                        <?php echo htmlspecialchars($food_row['name']); ?>
                    </h1>

                    <?php if (!empty($food_row['description'])): ?>
                        <p class="text-gray-400 mb-4 text-sm sm:text-base">
                            <?php echo htmlspecialchars($food_row['description']); ?>
                        </p>
                    <?php endif; ?>

                    <div class="mb-6">
                        <?php if ($is_out_of_stock): ?>
                        <!-- สินค้าหมด -->
                        <div class="bg-red-900 bg-opacity-30 border border-red-500 rounded-lg p-4 text-center">
                            <span class="text-2xl sm:text-3xl font-bold text-red-500">สินค้าหมด</span>
                            <p class="text-gray-400 mt-2">ขออภัย สินค้านี้หมดชั่วคราว</p>
                        </div>
                        <?php else: ?>
                        <div class="flex items-baseline justify-between">
                            <div>
                                <span class="text-2xl sm:text-3xl font-bold text-orange-500">
                                    ฿<?php echo number_format($food_row['price'], 0); ?>
                                </span>
                                <span class="text-gray-500 text-sm ml-2">ราคาเริ่มต้น</span>
                            </div>

                            <div class="text-right">
                                <span class="text-sm text-gray-400">คงเหลือ:</span>
                                <span class="text-lg font-bold ml-2 text-green-500">
                                    <?php echo $stock; ?> ชิ้น
                                </span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!$is_out_of_stock): ?>
                    <form method="POST" action="" class="space-y-6">
                        <input type="hidden" name="fid" value="<?php echo $food_row['fid']; ?>">

                        <!-- Size Selection - Horizontal -->
                        <div>
                            <label class="block text-sm font-bold mb-3 text-white">เลือกขนาด</label>
                            <div class="flex flex-wrap gap-2">
                                <?php
                                $first = true;
                                while ($size_row = $sizes_result->fetch_assoc()):
                                ?>
                                    <label class="cursor-pointer flex-1 min-w-[120px]">
                                        <input type="radio" name="size" value="<?php echo $size_row['sid']; ?>"
                                            class="peer sr-only" <?php echo $first ? 'checked' : ''; ?>
                                            data-price="<?php echo $size_row['s_price']; ?>"
                                            onchange="updateTotalPrice()">
                                        <div class="bg-gray-800 border-2 border-gray-700 rounded-lg p-1 peer-checked:border-orange-500 hover:border-gray-600 transition-colors text-center">
                                            <div class="font-bold text-white text-sm sm:text-base"><?php echo htmlspecialchars($size_row['s_name']); ?></div>
                                            <div class="text-xs sm:text-sm text-orange-500">+฿<?php echo number_format($size_row['s_price'], 0); ?></div>
                                        </div>
                                    </label>
                                <?php
                                    $first = false;
                                endwhile;
                                ?>
                            </div>
                        </div>

                        <!-- Type Selection - Horizontal -->
                        <div>
                            <label class="block text-sm font-bold mb-3 text-white">เลือกแป้งขอบ</label>
                            <div class="flex flex-wrap gap-2">
                                <?php
                                $first = true;
                                while ($type_row = $types_result->fetch_assoc()):
                                ?>
                                    <label class="cursor-pointer flex-1 min-w-[120px]">
                                        <input type="radio" name="type" value="<?php echo $type_row['tid']; ?>"
                                            class="peer sr-only" <?php echo $first ? 'checked' : ''; ?>
                                            data-price="<?php echo $type_row['t_price']; ?>"
                                            onchange="updateTotalPrice()">
                                        <div class="bg-gray-800 border-2 border-gray-700 rounded-lg p-1 peer-checked:border-orange-500 hover:border-gray-600 transition-colors text-center">
                                            <div class="font-bold text-white text-sm sm:text-base"><?php echo htmlspecialchars($type_row['t_name']); ?></div>
                                            <div class="text-xs sm:text-sm text-orange-500">+฿<?php echo number_format($type_row['t_price'], 0); ?></div>
                                        </div>
                                    </label>
                                <?php
                                    $first = false;
                                endwhile;
                                ?>
                            </div>
                        </div>

                        <!-- Quantity -->
                        <div>
                            <label class="block text-sm font-bold mb-3 text-white">จำนวน</label>
                            <div class="flex justify-center">
                                <div class="flex items-center gap-3">
                                    <button type="button" onclick="decreaseAmount()"
                                        class="w-10 h-10 flex items-center justify-center rounded-lg bg-gray-800 border border-gray-700 hover:border-orange-500 text-white font-bold transition-colors">
                                        −
                                    </button>
                                    <input type="number" name="amount" id="amount" value="1" min="1" max="<?php echo $stock; ?>"
                                        class="w-20 text-center text-xl font-bold bg-gray-800 border border-gray-700 rounded-lg py-2 text-white focus:outline-none focus:border-orange-500 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                        oninput="validateAmount()">
                                    <button type="button" onclick="increaseAmount()"
                                        class="w-10 h-10 flex items-center justify-center rounded-lg bg-gray-800 border border-gray-700 hover:border-orange-500 text-white font-bold transition-colors">
                                        +
                                    </button>
                                </div>

                            </div>
                            <p id="amountError" class="text-red-500 text-sm mt-2 text-center hidden">จำนวนสูงสุด <?php echo $stock; ?> ชิ้นเท่านั้น</p>
                        </div>

                        <!-- Total Price -->
                        
                            <div class="flex justify-between items-center">
                                <span class="text-white font-bold">ราคารวม</span>
                                <span class="text-xl sm:text-2xl font-bold text-orange-500" id="totalPrice">
                                    ฿<?php echo number_format($food_row['price'], 0); ?>
                                </span>
                            </div>
                        

                        <!-- Add to Cart Button -->
                        <button type="submit" name="add_to_cart" id="submitBtn" onclick="return validateBeforeSubmit()"
                            class="w-full py-3 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-bold text-lg transition-colors">
                            เพิ่มลงตะกร้า
                        </button>
                    </form>
                    <?php else: ?>
                    <!-- ปุ่มกลับหน้าเมนู สำหรับสินค้าหมด -->
                    <a href="index.php" 
                       class="block w-full py-3 rounded-lg bg-gray-700 hover:bg-gray-600 text-white font-bold text-lg text-center transition-colors">
                        กลับหน้าเมนู
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        const basePrice = <?php echo $food_row['price']; ?>;
        const maxStock = <?php echo $stock; ?>;

        function validateAmount() {
            const amountInput = document.getElementById('amount');
            const errorMsg = document.getElementById('amountError');
            const submitBtn = document.getElementById('submitBtn');
            let value = parseInt(amountInput.value);

            // ถ้าไม่ใช่ตัวเลขหรือน้อยกว่า 1
            if (isNaN(value) || value < 1) {
                amountInput.value = 1;
                value = 1;
            }

            // ถ้าเกิน stock
            if (value > maxStock) {
                errorMsg.classList.remove('hidden');
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-50', 'cursor-not-allowed', 'hover:bg-orange-500');
                submitBtn.classList.remove('hover:bg-orange-600');
            } else {
                errorMsg.classList.add('hidden');
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed', 'hover:bg-orange-500');
                submitBtn.classList.add('hover:bg-orange-600');
            }

            updateTotalPrice();
        }

        function validateBeforeSubmit() {
            const amountInput = document.getElementById('amount');
            let value = parseInt(amountInput.value);

            // ป้องกันการ submit ถ้าเกิน stock
            if (value > maxStock || value < 1 || isNaN(value)) {
                return false;
            }
            return true;
        }

        function updateTotalPrice() {
            const sizeRadio = document.querySelector('input[name="size"]:checked');
            const typeRadio = document.querySelector('input[name="type"]:checked');
            const amountInput = document.getElementById('amount');
            let amount = parseInt(amountInput.value);

            // ตรวจสอบจำนวน
            if (isNaN(amount) || amount < 1) {
                amount = 1;
                amountInput.value = 1;
            }

            // ถ้าเกิน stock ไม่คิดราคา
            if (amount > maxStock) {
                document.getElementById('totalPrice').textContent = '฿0';
                return;
            }

            const sizePrice = sizeRadio ? parseFloat(sizeRadio.dataset.price) : 0;
            const typePrice = typeRadio ? parseFloat(typeRadio.dataset.price) : 0;

            const totalPrice = (basePrice + sizePrice + typePrice) * amount;
            document.getElementById('totalPrice').textContent = '฿' + totalPrice.toFixed(0).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }

        function increaseAmount() {
            const amountInput = document.getElementById('amount');
            let currentValue = parseInt(amountInput.value);
            if (isNaN(currentValue)) currentValue = 0;

            if (currentValue < maxStock) {
                amountInput.value = currentValue + 1;
                validateAmount();
            }
        }

        function decreaseAmount() {
            const amountInput = document.getElementById('amount');
            let currentValue = parseInt(amountInput.value);
            if (isNaN(currentValue)) currentValue = 2;

            if (currentValue > 1) {
                amountInput.value = currentValue - 1;
                validateAmount();
            }
        }

        // เพิ่ม event listener สำหรับการกดปุ่มใน input
        document.addEventListener('DOMContentLoaded', function() {
            const amountInput = document.getElementById('amount');

            // ป้องกันการกรอกตัวอักษรที่ไม่ใช่ตัวเลข
            amountInput.addEventListener('keypress', function(e) {
                if (e.key < '0' || e.key > '9') {
                    e.preventDefault();
                }
            });

            updateTotalPrice();

            // แสดง popup ถ้ามี error
            <?php if (isset($_GET['error']) && $_GET['error'] === 'insufficient_stock'): ?>
                <?php
                $available = isset($_GET['available']) ? intval($_GET['available']) : 0;
                if ($available > 0) {
                    echo "CustomPopup.error('สินค้าคงเหลือไม่เพียงพอ<br>คุณมีสินค้านี้ในตะกร้าแล้ว<br>สามารถเพิ่มได้อีกเพียง " . $available . " ชิ้น', 'สินค้าไม่พอ');";
                } else {
                    echo "CustomPopup.error('สินค้าคงเหลือไม่เพียงพอ<br>คุณมีสินค้านี้ในตะกร้าครบแล้ว', 'สินค้าไม่พอ');";
                }
                ?>
            <?php endif; ?>
        });
    </script>
</body>

</html>