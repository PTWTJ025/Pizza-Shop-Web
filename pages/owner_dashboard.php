<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ใช้ JWT middleware - บังคับให้เป็น owner
$user = requireOwner('login.php');
$uid = $user->uid;

// ดึงข้อมูล owner
$result = $conn->query('SELECT * FROM "user" WHERE uid = ' . intval($uid));
$uid_row = $result->fetch_assoc();

// ดึงข้อมูลออเดอร์จริงจาก database
$orders_result = $conn->query('SELECT * FROM receipt WHERE name != \'\' ORDER BY created_at DESC');
$orders = [];
while ($row = $orders_result->fetch_assoc()) {
    $orders[] = $row;
}

// ดึงข้อมูลเมนู
$pizzas_result = $conn->query('SELECT * FROM food');
$pizzas = [];
while ($row = $pizzas_result->fetch_assoc()) {
    $pizzas[] = $row;
}

// คำนวณสถิติ
$total_orders = count($orders);
$pending_orders = count(array_filter($orders, fn($o) => $o['status'] == 'ชำระเงินแล้ว'));
$completed_orders = count(array_filter($orders, fn($o) => $o['status'] == 'จัดส่งแล้ว'));
$total_revenue = array_sum(array_column($orders, 'total'));
$total_pizzas = count($pizzas);
$avg_price = $total_pizzas > 0 ? array_sum(array_column($pizzas, 'price')) / $total_pizzas : 0;

// ออเดอร์ล่าสุด
$recent_orders = array_slice($orders, 0, 5);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <?php 
    $pageTitle = 'Pizza_Black - Dashboard';
    include('../components/main-component.php'); 
    ?>
    <style>
        .stat-card {
            background: linear-gradient(135deg, rgba(42, 45, 46, 0.95), rgba(26, 26, 26, 0.95));
            border: 1px solid rgba(74, 77, 78, 0.5);
        }
        .menu-card {
            background: linear-gradient(135deg, rgba(42, 45, 46, 0.95), rgba(26, 26, 26, 0.95));
            border: 1px solid rgba(74, 77, 78, 0.5);
            transition: border-color 0.2s;
        }
        .menu-card:hover {
            border-color: #FA8112;
        }
    </style>
</head>
<body class="bg-dark-pattern min-h-screen">
    <?php include('../components/navbar.php'); ?>

    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-white mb-1">Dashboard</h1>
            <p class="text-gray-400">ภาพรวมธุรกิจ</p>
        </div>

        <!-- Statistics -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="stat-card rounded-lg p-4">
                <p class="text-gray-400 text-sm mb-1">ออเดอร์ทั้งหมด</p>
                <p class="text-2xl font-bold text-white"><?php echo $total_orders; ?></p>
            </div>
            <div class="stat-card rounded-lg p-4">
                <p class="text-gray-400 text-sm mb-1">รอจัดส่ง</p>
                <p class="text-2xl font-bold text-yellow-500"><?php echo $pending_orders; ?></p>
            </div>
            <div class="stat-card rounded-lg p-4">
                <p class="text-gray-400 text-sm mb-1">จัดส่งแล้ว</p>
                <p class="text-2xl font-bold text-green-500"><?php echo $completed_orders; ?></p>
            </div>
            <div class="stat-card rounded-lg p-4">
                <p class="text-gray-400 text-sm mb-1">รายได้</p>
                <p class="text-2xl font-bold text-orange-500">฿<?php echo number_format($total_revenue, 0); ?></p>
            </div>
        </div>

        <!-- Main Menu -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <a href="owner.php" class="menu-card rounded-lg p-6 block">
                <div class="flex items-center gap-4 mb-3">
                    <div class="p-3 rounded-lg bg-orange-500 bg-opacity-20">
                        <span class="inline-block w-8 h-8 text-orange-500"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('clipboardDocumentList', 'outline', 'w-8 h-8');</script>
                    </div>
                    <div class="flex-1">
                        <h2 class="text-xl font-bold text-white">จัดการคำสั่งซื้อ</h2>
                        <p class="text-sm text-gray-400">ดูและจัดการออเดอร์</p>
                    </div>
                    <?php if ($pending_orders > 0): ?>
                    <span class="px-3 py-1 bg-yellow-500 bg-opacity-20 text-yellow-500 rounded text-sm font-bold">
                        <?php echo $pending_orders; ?>
                    </span>
                    <?php endif; ?>
                </div>
            </a>

            <a href="owner_pizza.php" class="menu-card rounded-lg p-6 block">
                <div class="flex items-center gap-4 mb-3">
                    <div class="p-3 rounded-lg bg-orange-500 bg-opacity-20">
                        <span class="inline-block w-8 h-8 text-orange-500"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('cake', 'outline', 'w-8 h-8');</script>
                    </div>
                    <div class="flex-1">
                        <h2 class="text-xl font-bold text-white">จัดการเมนู</h2>
                        <p class="text-sm text-gray-400">เพิ่ม แก้ไข ลบเมนู</p>
                    </div>
                    <span class="px-3 py-1 bg-blue-500 bg-opacity-20 text-blue-500 rounded text-sm font-bold">
                        <?php echo $total_pizzas; ?>
                    </span>
                </div>
            </a>

            <a href="owner_options.php" class="menu-card rounded-lg p-6 block">
                <div class="flex items-center gap-4 mb-3">
                    <div class="p-3 rounded-lg bg-orange-500 bg-opacity-20">
                        <span class="inline-block w-8 h-8 text-orange-500"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('cog', 'outline', 'w-8 h-8');</script>
                    </div>
                    <div class="flex-1">
                        <h2 class="text-xl font-bold text-white">จัดการตัวเลือก</h2>
                        <p class="text-sm text-gray-400">ขนาด และประเภทแป้ง</p>
                    </div>
                </div>
            </a>
        </div>

        <!-- Recent Activity -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <!-- Recent Orders -->
            <div class="stat-card rounded-lg p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-white">ออเดอร์ล่าสุด</h3>
                    <a href="owner.php" class="text-orange-500 text-sm hover:underline">ดูทั้งหมด</a>
                </div>
                <div class="space-y-2">
                    <?php foreach ($recent_orders as $order): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-800 bg-opacity-50 rounded">
                        <div>
                            <p class="text-white font-medium text-sm"><?php echo htmlspecialchars($order['recId']); ?></p>
                            <p class="text-xs text-gray-400"><?php echo htmlspecialchars($order['name']); ?></p>
                        </div>
                        <div class="text-right">
                            <p class="text-orange-500 font-bold text-sm">฿<?php echo number_format($order['total'], 0); ?></p>
                            <span class="text-xs px-2 py-0.5 rounded <?php echo $order['status'] == 'จัดส่งแล้ว' ? 'bg-green-500 bg-opacity-20 text-green-500' : 'bg-yellow-500 bg-opacity-20 text-yellow-500'; ?>">
                                <?php echo htmlspecialchars($order['status']); ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Menu Info -->
            <div class="stat-card rounded-lg p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-white">ข้อมูลเมนู</h3>
                    <a href="owner_pizza.php" class="text-orange-500 text-sm hover:underline">จัดการ</a>
                </div>
                <div class="space-y-3">
                    <div class="flex items-center justify-between p-3 bg-gray-800 bg-opacity-50 rounded">
                        <p class="text-gray-400 text-sm">จำนวนเมนู</p>
                        <p class="text-xl font-bold text-white"><?php echo $total_pizzas; ?></p>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-gray-800 bg-opacity-50 rounded">
                        <p class="text-gray-400 text-sm">ราคาเฉลี่ย</p>
                        <p class="text-xl font-bold text-white">฿<?php echo number_format($avg_price, 0); ?></p>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-gray-800 bg-opacity-50 rounded">
                        <p class="text-gray-400 text-sm">ราคาสูงสุด</p>
                        <p class="text-xl font-bold text-white">฿<?php echo $total_pizzas > 0 ? number_format(max(array_column($pizzas, 'price')), 0) : 0; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
