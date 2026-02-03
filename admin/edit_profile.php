<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ใช้ JWT middleware - บังคับให้ต้อง login
$user = requireLogin('login.php');
$uid = $user->uid;

// ดึงข้อมูลผู้ใช้จากฐานข้อมูล (Supabase/PostgreSQL style)
$result = $conn->query('SELECT * FROM "user" WHERE uid = ' . intval($uid));
$uid_row = $result->fetch_assoc();

if (!$uid_row) {
    // ถ้าไม่พบข้อมูล redirect ไป login
    header("Location: ../pages/login.php");
    exit();
}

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
    $pageTitle = 'Pizza_Black - Edit Profile';
    include('../components/main-component.php'); 
    ?>
</head>
<body class="bg-gray-50">
    <?php 
    $orderCount = $order_count;
    include('../components/navbar.php'); 
    ?>

    <div class="container mx-auto px-4 py-8 max-w-2xl">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h2 class="text-3xl font-bold mb-6 text-center" style="color: #5B5C5C;">แก้ไขข้อมูลส่วนตัว</h2>
            
            <?php
            if (isset($_GET['error'])) {
                echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">' . htmlspecialchars($_GET['error']) . '</div>';
            }
            
            if (isset($_GET['success'])) {
                echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">' . htmlspecialchars($_GET['success']) . '</div>';
            }
            ?>

            <form action="edit_check.php" method="post" class="space-y-6">
                <div>
                    <label for="name" class="block text-sm font-medium mb-2" style="color: #5B5C5C;">ชื่อ</label>
                    <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($uid_row['name']); ?>" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:border-transparent transition-all"
                        style="--tw-ring-color: #E57913;" required>
                </div>

                <div>
                    <label for="address" class="block text-sm font-medium mb-2" style="color: #5B5C5C;">ที่อยู่</label>
                    <input type="text" name="address" id="address" value="<?php echo htmlspecialchars($uid_row['address']); ?>" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:border-transparent transition-all"
                        style="--tw-ring-color: #E57913;" required>
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium mb-2" style="color: #5B5C5C;">อีเมล</label>
                    <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($uid_row['email']); ?>" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:border-transparent transition-all"
                        style="--tw-ring-color: #E57913;" required>
                </div>

                <div>
                    <label for="tel" class="block text-sm font-medium mb-2" style="color: #5B5C5C;">เบอร์โทรศัพท์</label>
                    <input type="text" name="tel" id="tel" value="<?php echo htmlspecialchars($uid_row['phone']); ?>" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:border-transparent transition-all"
                        style="--tw-ring-color: #E57913;" required>
                </div>

                <div>
                    <label for="picture" class="block text-sm font-medium mb-2" style="color: #5B5C5C;">URL รูปภาพโปรไฟล์</label>
                    <input type="text" name="picture" id="picture" value="<?php echo !empty($uid_row['url']) ? htmlspecialchars($uid_row['url']) : '../img/customer.png'; ?>" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:border-transparent transition-all"
                        style="--tw-ring-color: #E57913;"
                        onchange="previewImage()">
                    <div class="mt-4 flex justify-center">
                        <img id="imagePreview" 
                            src="<?php echo !empty($uid_row['url']) ? htmlspecialchars($uid_row['url']) : '../img/customer.png'; ?>" 
                            alt="Preview" 
                            class="h-32 w-32 rounded-full object-cover border-4 shadow-lg"
                            style="border-color: #E57913;"
                            onerror="this.src='../img/customer.png'">
                    </div>
                </div>

                <script>
                function previewImage() {
                    const url = document.getElementById('picture').value;
                    const preview = document.getElementById('imagePreview');
                    if (url) {
                        preview.src = url;
                    } else {
                        preview.src = '../img/customer.png';
                    }
                }
                </script>

                <div class="border-t pt-6 space-y-4">
                    <h3 class="text-lg font-semibold mb-4" style="color: #5B5C5C;">เปลี่ยนรหัสผ่าน (ถ้าต้องการ)</h3>
                    <p class="text-sm text-gray-600 mb-4">หากไม่ต้องการเปลี่ยนรหัสผ่าน ให้เว้นว่างไว้</p>
                    
                    <div>
                        <label for="old_password" class="block text-sm font-medium mb-2" style="color: #5B5C5C;">รหัสผ่านเดิม</label>
                        <input type="password" name="old_password" id="old_password" 
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:border-transparent transition-all"
                            style="--tw-ring-color: #E57913;">
                    </div>

                    <div>
                        <label for="new_password" class="block text-sm font-medium mb-2" style="color: #5B5C5C;">รหัสผ่านใหม่ (อย่างน้อย 6 ตัวอักษร)</label>
                        <input type="password" name="new_password" id="new_password" 
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:border-transparent transition-all"
                            style="--tw-ring-color: #E57913;">
                    </div>
                </div>

                <div class="flex justify-center gap-4 pt-4">
                    <a href="../pages/profile.php" class="px-8 py-3 rounded-lg text-gray-700 font-bold text-lg transition-all hover:bg-gray-100 shadow-md hover:shadow-lg bg-white border-2 border-gray-300">
                        <i class="fas fa-times mr-2"></i>ยกเลิก
                    </a>
                    <button type="submit" class="px-8 py-3 rounded-lg text-white font-bold text-lg transition-all hover:opacity-90 shadow-md hover:shadow-lg" style="background-color: #E57913;">
                        <i class="fas fa-save mr-2"></i>บันทึกการเปลี่ยนแปลง
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
