<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// บังคับให้ต้อง login และเป็น owner เท่านั้น
$user = requireOwner('login.php');

// ดึงข้อมูลจาก DB จริง
$receipts_result = $conn->query('SELECT * FROM receipt ORDER BY created_at DESC');

$rec_result = [];
while ($receipt = $receipts_result->fetch_assoc()) {
    // ดึง items ของแต่ละ receipt
    $items_query = $conn->query('
        SELECT "IOrders".*, food.name as food_name, size.s_name as size, type.t_name as type
        FROM "IOrders"
        JOIN food ON "IOrders".fid = food.fid
        JOIN size ON "IOrders".sid = size.sid
        JOIN type ON "IOrders".tid = type.tid
        WHERE "IOrders".bill_id = ' . intval($receipt['recId'])
    );
    
    $items = [];
    while ($item = $items_query->fetch_assoc()) {
        $items[] = [
            'food_name' => $item['food_name'],
            'size' => $item['size'],
            'quantity' => $item['amount']
        ];
    }
    
    $rec_result[] = [
        'recId' => $receipt['recId'],
        'name' => $receipt['name'],
        'phone' => $receipt['phone'],
        'address' => $receipt['address'],
        'total' => $receipt['total'],
        'status' => $receipt['status'],
        'items' => $items
    ];
}

// Filter by search query
if (isset($_GET['query'])) {
    $search = strtolower($_GET['query']);
    $rec_result = array_filter($rec_result, function($order) use ($search) {
        return strpos(strtolower($order['recId']), $search) !== false ||
               strpos(strtolower($order['name']), $search) !== false ||
               strpos(strtolower($order['phone']), $search) !== false ||
               strpos(strtolower($order['status']), $search) !== false;
    });
}

// Sort by status (ชำระเงินแล้ว first)
usort($rec_result, function($a, $b) {
    if ($a['status'] == $b['status']) return 0;
    return ($a['status'] == 'ชำระเงินแล้ว') ? -1 : 1;
});

// Calculate statistics
$total_orders = count($rec_result);
$pending_orders = count(array_filter($rec_result, fn($o) => $o['status'] == 'ชำระเงินแล้ว'));
$completed_orders = count(array_filter($rec_result, fn($o) => $o['status'] == 'จัดส่งแล้ว'));
$total_revenue = array_sum(array_column($rec_result, 'total'));
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <?php 
    $pageTitle = 'Pizza_Black - Owner Dashboard';
    include('../components/main-component.php'); 
    ?>
    <?php include('../components/popup.php'); ?>
    <style>
        .stat-card {
            background: linear-gradient(135deg, rgba(42, 45, 46, 0.95), rgba(26, 26, 26, 0.95));
            border: 1px solid rgba(74, 77, 78, 0.5);
        }
        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-pending {
            background: rgba(234, 179, 8, 0.2);
            color: #fbbf24;
        }
        .status-completed {
            background: rgba(34, 197, 94, 0.2);
            color: #4ade80;
        }
        .order-card {
            background: linear-gradient(135deg, rgba(42, 45, 46, 0.95), rgba(26, 26, 26, 0.95));
            border: 1px solid rgba(74, 77, 78, 0.5);
            transition: border-color 0.2s;
        }
        .order-card:hover {
            border-color: #FA8112;
        }
    </style>
</head>
<body class="bg-dark-pattern min-h-screen">
    <?php 
    $showSearch = true;
    include('../components/navbar.php'); 
    ?>

    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-3xl font-bold text-white">จัดการคำสั่งซื้อ</h1>
            <a href="owner_pizza.php" class="btn-orange px-4 py-2 rounded-lg text-white font-medium flex items-center gap-2">
                <span class="inline-block w-5 h-5"></span>
                <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('cake', 'outline', 'w-5 h-5');</script>
                จัดการเมนู
            </a>
        </div>

        <!-- Statistics -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="stat-card rounded-lg p-4">
                <p class="text-gray-400 text-sm mb-1">ทั้งหมด</p>
                <p class="text-2xl font-bold text-white"><?php echo $total_orders; ?> <span class="text-sm text-gray-400">รายการ</span></p>
            </div>
            <div class="stat-card rounded-lg p-4">
                <p class="text-gray-400 text-sm mb-1">รอจัดส่ง</p>
                <p class="text-2xl font-bold text-yellow-500"><?php echo $pending_orders; ?> <span class="text-sm text-gray-400">รายการ</span></p>
            </div>
            <div class="stat-card rounded-lg p-4">
                <p class="text-gray-400 text-sm mb-1">จัดส่งแล้ว</p>
                <p class="text-2xl font-bold text-green-500"><?php echo $completed_orders; ?> <span class="text-sm text-gray-400">รายการ</span></p>
            </div>
            <div class="stat-card rounded-lg p-4">
                <p class="text-gray-400 text-sm mb-1">รายได้</p>
                <p class="text-2xl font-bold text-orange-500">฿<?php echo number_format($total_revenue, 0); ?></p>
            </div>
        </div>

        <!-- Orders List -->
        <div class="card-dark rounded-lg p-6">
            <h2 class="text-xl font-bold text-white mb-4">รายการคำสั่งซื้อ</h2>

            <div class="space-y-3">
                <?php if (empty($rec_result)): ?>
                    <div class="text-center py-8">
                        <p class="text-gray-400">ไม่พบคำสั่งซื้อ</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($rec_result as $order): ?>
                    <div class="order-card rounded-lg p-4">
                        <div class="flex flex-wrap items-start gap-4">
                            <!-- Order Info -->
                            <div class="flex-1 min-w-[250px]">
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="font-bold text-white"><?php echo htmlspecialchars($order['recId']); ?></span>
                                    <span class="status-badge <?php echo $order['status'] == 'จัดส่งแล้ว' ? 'status-completed' : 'status-pending'; ?>">
                                        <?php echo htmlspecialchars($order['status']); ?>
                                    </span>
                                </div>
                                
                                <div class="text-sm text-gray-300 space-y-1">
                                    <p class="flex items-center gap-2">
                                        <span class="inline-block w-4 h-4 text-orange-500"></span>
                                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('user', 'outline', 'w-4 h-4');</script>
                                        <?php echo htmlspecialchars($order['name']); ?>
                                    </p>
                                    <p class="flex items-center gap-2">
                                        <span class="inline-block w-4 h-4 text-orange-500"></span>
                                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('phone', 'outline', 'w-4 h-4');</script>
                                        <?php echo htmlspecialchars($order['phone']); ?>
                                    </p>
                                    <p class="flex items-center gap-2">
                                        <span class="inline-block w-4 h-4 text-orange-500"></span>
                                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('mapPin', 'outline', 'w-4 h-4');</script>
                                        <?php echo htmlspecialchars($order['address']); ?>
                                    </p>
                                </div>

                                <div class="mt-2 pt-2 border-t border-gray-700">
                                    <div class="flex flex-wrap gap-1">
                                        <?php foreach ($order['items'] as $item): ?>
                                        <span class="px-2 py-1 bg-orange-500 bg-opacity-20 border border-orange-500 border-opacity-50 rounded text-xs text-orange-300 font-medium">
                                            <?php echo htmlspecialchars($item['food_name']); ?> (<?php echo htmlspecialchars($item['size']); ?>) x<?php echo $item['quantity']; ?>
                                        </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Price & Actions -->
                            <div class="text-right">
                                <p class="text-2xl font-bold text-orange-500 mb-3">฿<?php echo number_format($order['total'], 0); ?></p>
                                <div class="flex gap-2">
                                    <button 
                                        onclick="changeStatus('<?php echo $order['recId']; ?>', '<?php echo $order['status'] == 'ชำระเงินแล้ว' ? 'จัดส่งแล้ว' : 'ชำระเงินแล้ว'; ?>')"
                                        class="px-3 py-1 rounded text-sm font-medium <?php echo $order['status'] == 'ชำระเงินแล้ว' ? 'bg-green-600 hover:bg-green-700' : 'bg-yellow-600 hover:bg-yellow-700'; ?> text-white">
                                        <?php echo $order['status'] == 'ชำระเงินแล้ว' ? 'จัดส่ง' : 'ยกเลิก'; ?>
                                    </button>
                                    <a href="detail.php?recId=<?php echo $order['recId']; ?>" 
                                       class="px-3 py-1 rounded text-sm font-medium border border-orange-500 text-orange-500 hover:bg-orange-500 hover:text-white">
                                        ดู
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Confirm Modal -->
    <div id="confirmModal" class="hidden fixed inset-0 bg-black bg-opacity-75 z-50 flex items-center justify-center backdrop-blur-sm">
        <div class="bg-gray-900 rounded-lg p-6 max-w-md w-full mx-4 border border-gray-700">
            <h3 class="text-xl font-bold text-white mb-4">ยืนยันการเปลี่ยนสถานะ</h3>
            <p id="confirmMessage" class="text-gray-300 mb-6"></p>
            <div class="flex gap-3">
                <button onclick="closeConfirmModal()" class="flex-1 px-4 py-2 rounded-lg border border-gray-600 text-gray-300 hover:bg-gray-800 font-medium">
                    ยกเลิก
                </button>
                <button onclick="confirmChangeStatus()" class="flex-1 px-4 py-2 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-medium">
                    ตกลง
                </button>
            </div>
        </div>
    </div>

    <script>
        let pendingStatusChange = null;

        function changeStatus(recId, newStatus) {
            pendingStatusChange = { recId, newStatus };
            document.getElementById('confirmMessage').textContent = 
                'คุณต้องการเปลี่ยนสถานะเป็น "' + newStatus + '" ใช่หรือไม่?';
            document.getElementById('confirmModal').classList.remove('hidden');
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').classList.add('hidden');
            pendingStatusChange = null;
        }

        async function confirmChangeStatus() {
            if (pendingStatusChange) {
                // ส่งข้อมูลไปยัง API
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '../api/status_change.php';
                
                const statusInput = document.createElement('input');
                statusInput.type = 'hidden';
                statusInput.name = 'status';
                statusInput.value = pendingStatusChange.newStatus;
                
                const recidInput = document.createElement('input');
                recidInput.type = 'hidden';
                recidInput.name = 'recid';
                recidInput.value = pendingStatusChange.recId;
                
                form.appendChild(statusInput);
                form.appendChild(recidInput);
                document.body.appendChild(form);
                
                // Show success message
                await CustomPopup.success('เปลี่ยนสถานะเป็น "' + pendingStatusChange.newStatus + '" สำเร็จ');
                form.submit();
            }
            closeConfirmModal();
        }

        // Close modal when clicking outside
        document.getElementById('confirmModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeConfirmModal();
            }
        });
    </script>
</body>
</html>
