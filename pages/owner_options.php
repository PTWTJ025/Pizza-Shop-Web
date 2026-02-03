<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ใช้ JWT middleware - บังคับให้เป็น owner
$user = requireOwner('login.php');
$uid = $user->uid;

// ดึงข้อมูล owner
$result = $conn->query('SELECT * FROM "user" WHERE uid = ' . intval($uid));
$uid_row = $result->fetch_assoc();

// ดึงข้อมูล Sizes
$sizes_result = $conn->query('SELECT * FROM size ORDER BY s_price ASC');
$sizes = [];
while ($row = $sizes_result->fetch_assoc()) {
    $sizes[] = $row;
}

// ดึงข้อมูล Types
$types_result = $conn->query('SELECT * FROM type ORDER BY t_price ASC');
$types = [];
while ($row = $types_result->fetch_assoc()) {
    $types[] = $row;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Size Actions
    if ($action === 'add_size') {
        $name = addslashes($_POST['s_name']);
        $price = floatval($_POST['s_price']);
        $conn->query("INSERT INTO size (s_name, s_price) VALUES ('$name', $price)");
        header('Location: owner_options.php?success=เพิ่มขนาดสำเร็จ');
        exit();
    }
    
    if ($action === 'edit_size') {
        $sid = intval($_POST['sid']);
        $name = addslashes($_POST['s_name']);
        $price = floatval($_POST['s_price']);
        $conn->query("UPDATE size SET s_name = '$name', s_price = $price WHERE sid = $sid");
        header('Location: owner_options.php?success=แก้ไขขนาดสำเร็จ');
        exit();
    }
    
    if ($action === 'delete_size') {
        $sid = intval($_POST['sid']);
        $conn->query("DELETE FROM size WHERE sid = $sid");
        header('Location: owner_options.php?success=ลบขนาดสำเร็จ');
        exit();
    }
    
    // Type Actions
    if ($action === 'add_type') {
        $name = addslashes($_POST['t_name']);
        $price = floatval($_POST['t_price']);
        $conn->query("INSERT INTO type (t_name, t_price) VALUES ('$name', $price)");
        header('Location: owner_options.php?success=เพิ่มประเภทแป้งสำเร็จ');
        exit();
    }
    
    if ($action === 'edit_type') {
        $tid = intval($_POST['tid']);
        $name = addslashes($_POST['t_name']);
        $price = floatval($_POST['t_price']);
        $conn->query("UPDATE type SET t_name = '$name', t_price = $price WHERE tid = $tid");
        header('Location: owner_options.php?success=แก้ไขประเภทแป้งสำเร็จ');
        exit();
    }
    
    if ($action === 'delete_type') {
        $tid = intval($_POST['tid']);
        $conn->query("DELETE FROM type WHERE tid = $tid");
        header('Location: owner_options.php?success=ลบประเภทแป้งสำเร็จ');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <?php 
    $pageTitle = 'Pizza_Black - จัดการตัวเลือก';
    include('../components/main-component.php'); 
    ?>
    <?php include('../components/popup.php'); ?>
    <style>
        .option-card {
            background: linear-gradient(135deg, rgba(42, 45, 46, 0.95), rgba(26, 26, 26, 0.95));
            border: 1px solid rgba(74, 77, 78, 0.5);
            transition: border-color 0.2s;
        }
        .option-card:hover {
            border-color: #FA8112;
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
            backdrop-filter: blur(4px);
        }
        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: linear-gradient(135deg, rgba(42, 45, 46, 0.98), rgba(26, 26, 26, 0.98));
            border: 1px solid rgba(250, 129, 18, 0.3);
            border-radius: 1rem;
            max-width: 500px;
            width: 90%;
        }
    </style>
</head>
<body class="bg-dark-pattern min-h-screen">
    <?php 
    $showSearch = false;
    include('../components/navbar.php'); 
    ?>

    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-white mb-1">จัดการตัวเลือกพิซซ่า</h1>
                <p class="text-gray-400">จัดการขนาดและประเภทแป้ง</p>
            </div>
            <a href="owner_pizza.php" class="px-4 py-2 rounded-lg border-2 border-orange-500 text-orange-500 hover:bg-orange-500 hover:text-white font-medium transition-all flex items-center gap-2">
                <span class="inline-block w-5 h-5"></span>
                <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('arrowLeft', 'outline', 'w-5 h-5');</script>
                กลับไปเมนู
            </a>
        </div>

        <?php if (isset($_GET['success'])): ?>
        <div class="bg-green-500 bg-opacity-20 border border-green-500 text-green-400 px-6 py-4 rounded-lg mb-6 flex items-center gap-2">
            <span class="inline-block w-5 h-5"></span>
            <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('checkCircle', 'solid', 'w-5 h-5');</script>
            <?php echo htmlspecialchars($_GET['success']); ?>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Sizes Section -->
            <div class="option-card rounded-lg p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-2xl font-bold text-white flex items-center gap-3">
                        <span class="inline-block w-6 h-6 text-orange-500"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('adjustmentsHorizontal', 'outline', 'w-6 h-6');</script>
                        ขนาดพิซซ่า
                    </h2>
                    <button onclick="openSizeModal()" class="px-4 py-2 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-medium transition-all flex items-center gap-2">
                        <span class="inline-block w-5 h-5"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('plus', 'outline', 'w-5 h-5');</script>
                        เพิ่ม
                    </button>
                </div>

                <div class="space-y-3">
                    <?php foreach ($sizes as $size): ?>
                    <div class="bg-gray-800 bg-opacity-50 rounded-lg p-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-white font-bold text-lg"><?php echo htmlspecialchars($size['s_name']); ?></h3>
                            <p class="text-orange-500 font-medium">+฿<?php echo number_format($size['s_price'], 0); ?></p>
                        </div>
                        <div class="flex gap-2">
                            <button onclick='editSize(<?php echo json_encode($size); ?>)' 
                                    class="px-3 py-2 rounded bg-blue-600 hover:bg-blue-700 text-white text-sm">
                                <span class="inline-block w-4 h-4"></span>
                                <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('pencil', 'outline', 'w-4 h-4');</script>
                            </button>
                            <button onclick="deleteSize(<?php echo $size['sid']; ?>, '<?php echo htmlspecialchars($size['s_name']); ?>')" 
                                    class="px-3 py-2 rounded bg-red-600 hover:bg-red-700 text-white text-sm">
                                <span class="inline-block w-4 h-4"></span>
                                <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('trash', 'outline', 'w-4 h-4');</script>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Types Section -->
            <div class="option-card rounded-lg p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-2xl font-bold text-white flex items-center gap-3">
                        <span class="inline-block w-6 h-6 text-orange-500"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('cake', 'outline', 'w-6 h-6');</script>
                        ประเภทแป้ง
                    </h2>
                    <button onclick="openTypeModal()" class="px-4 py-2 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-medium transition-all flex items-center gap-2">
                        <span class="inline-block w-5 h-5"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('plus', 'outline', 'w-5 h-5');</script>
                        เพิ่ม
                    </button>
                </div>

                <div class="space-y-3">
                    <?php foreach ($types as $type): ?>
                    <div class="bg-gray-800 bg-opacity-50 rounded-lg p-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-white font-bold text-lg"><?php echo htmlspecialchars($type['t_name']); ?></h3>
                            <p class="text-orange-500 font-medium">+฿<?php echo number_format($type['t_price'], 0); ?></p>
                        </div>
                        <div class="flex gap-2">
                            <button onclick='editType(<?php echo json_encode($type); ?>)' 
                                    class="px-3 py-2 rounded bg-blue-600 hover:bg-blue-700 text-white text-sm">
                                <span class="inline-block w-4 h-4"></span>
                                <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('pencil', 'outline', 'w-4 h-4');</script>
                            </button>
                            <button onclick="deleteType(<?php echo $type['tid']; ?>, '<?php echo htmlspecialchars($type['t_name']); ?>')" 
                                    class="px-3 py-2 rounded bg-red-600 hover:bg-red-700 text-white text-sm">
                                <span class="inline-block w-4 h-4"></span>
                                <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('trash', 'outline', 'w-4 h-4');</script>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Size Modal -->
    <div id="sizeModal" class="modal">
        <div class="modal-content p-6">
            <div class="flex items-center justify-between mb-6">
                <h2 id="sizeModalTitle" class="text-2xl font-bold text-white">เพิ่มขนาดใหม่</h2>
                <button onclick="closeSizeModal()" class="text-gray-400 hover:text-white text-2xl">
                    <span class="inline-block w-6 h-6"></span>
                    <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('xMark', 'outline', 'w-6 h-6');</script>
                </button>
            </div>

            <form id="sizeForm" method="POST">
                <input type="hidden" name="action" id="sizeAction" value="add_size">
                <input type="hidden" name="sid" id="sizeSid" value="">

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">ชื่อขนาด *</label>
                        <input type="text" name="s_name" id="sizeName" required
                               placeholder="เช่น S (Small)"
                               class="w-full px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">ราคาเพิ่ม (บาท) *</label>
                        <input type="number" name="s_price" id="sizePrice" required min="0" step="1"
                               placeholder="0"
                               class="w-full px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                </div>

                <div class="flex gap-3 mt-6">
                    <button type="button" onclick="closeSizeModal()" 
                            class="flex-1 px-4 py-2 rounded-lg border border-gray-600 text-gray-300 hover:bg-gray-800 font-medium">
                        ยกเลิก
                    </button>
                    <button type="submit" 
                            class="flex-1 btn-orange px-4 py-2 rounded-lg text-white font-medium flex items-center justify-center gap-2">
                        <span class="inline-block w-5 h-5"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('check', 'outline', 'w-5 h-5');</script>
                        บันทึก
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Type Modal -->
    <div id="typeModal" class="modal">
        <div class="modal-content p-6">
            <div class="flex items-center justify-between mb-6">
                <h2 id="typeModalTitle" class="text-2xl font-bold text-white">เพิ่มประเภทแป้งใหม่</h2>
                <button onclick="closeTypeModal()" class="text-gray-400 hover:text-white text-2xl">
                    <span class="inline-block w-6 h-6"></span>
                    <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('xMark', 'outline', 'w-6 h-6');</script>
                </button>
            </div>

            <form id="typeForm" method="POST">
                <input type="hidden" name="action" id="typeAction" value="add_type">
                <input type="hidden" name="tid" id="typeTid" value="">

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">ชื่อประเภทแป้ง *</label>
                        <input type="text" name="t_name" id="typeName" required
                               placeholder="เช่น บางกรอบ (Thin Crust)"
                               class="w-full px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">ราคาเพิ่ม (บาท) *</label>
                        <input type="number" name="t_price" id="typePrice" required min="0" step="1"
                               placeholder="0"
                               class="w-full px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                </div>

                <div class="flex gap-3 mt-6">
                    <button type="button" onclick="closeTypeModal()" 
                            class="flex-1 px-4 py-2 rounded-lg border border-gray-600 text-gray-300 hover:bg-gray-800 font-medium">
                        ยกเลิก
                    </button>
                    <button type="submit" 
                            class="flex-1 btn-orange px-4 py-2 rounded-lg text-white font-medium flex items-center justify-center gap-2">
                        <span class="inline-block w-5 h-5"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('check', 'outline', 'w-5 h-5');</script>
                        บันทึก
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Size Modal Functions
        function openSizeModal() {
            document.getElementById('sizeModalTitle').textContent = 'เพิ่มขนาดใหม่';
            document.getElementById('sizeForm').reset();
            document.getElementById('sizeAction').value = 'add_size';
            document.getElementById('sizeSid').value = '';
            document.getElementById('sizeModal').classList.add('active');
        }

        function editSize(size) {
            document.getElementById('sizeModalTitle').textContent = 'แก้ไขขนาด';
            document.getElementById('sizeAction').value = 'edit_size';
            document.getElementById('sizeSid').value = size.sid;
            document.getElementById('sizeName').value = size.s_name;
            document.getElementById('sizePrice').value = size.s_price;
            document.getElementById('sizeModal').classList.add('active');
        }

        function closeSizeModal() {
            document.getElementById('sizeModal').classList.remove('active');
        }

        async function deleteSize(sid, name) {
            const result = await CustomPopup.confirm(
                'คุณต้องการลบขนาด "' + name + '" หรือไม่?',
                'ยืนยันการลบ',
                'ลบ',
                'ยกเลิก'
            );
            
            if (result) {
                const form = document.createElement('form');
                form.method = 'POST';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete_size';
                
                const sidInput = document.createElement('input');
                sidInput.type = 'hidden';
                sidInput.name = 'sid';
                sidInput.value = sid;
                
                form.appendChild(actionInput);
                form.appendChild(sidInput);
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Type Modal Functions
        function openTypeModal() {
            document.getElementById('typeModalTitle').textContent = 'เพิ่มประเภทแป้งใหม่';
            document.getElementById('typeForm').reset();
            document.getElementById('typeAction').value = 'add_type';
            document.getElementById('typeTid').value = '';
            document.getElementById('typeModal').classList.add('active');
        }

        function editType(type) {
            document.getElementById('typeModalTitle').textContent = 'แก้ไขประเภทแป้ง';
            document.getElementById('typeAction').value = 'edit_type';
            document.getElementById('typeTid').value = type.tid;
            document.getElementById('typeName').value = type.t_name;
            document.getElementById('typePrice').value = type.t_price;
            document.getElementById('typeModal').classList.add('active');
        }

        function closeTypeModal() {
            document.getElementById('typeModal').classList.remove('active');
        }

        async function deleteType(tid, name) {
            const result = await CustomPopup.confirm(
                'คุณต้องการลบประเภทแป้ง "' + name + '" หรือไม่?',
                'ยืนยันการลบ',
                'ลบ',
                'ยกเลิก'
            );
            
            if (result) {
                const form = document.createElement('form');
                form.method = 'POST';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete_type';
                
                const tidInput = document.createElement('input');
                tidInput.type = 'hidden';
                tidInput.name = 'tid';
                tidInput.value = tid;
                
                form.appendChild(actionInput);
                form.appendChild(tidInput);
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Close modals when clicking outside
        document.getElementById('sizeModal').addEventListener('click', function(e) {
            if (e.target === this) closeSizeModal();
        });

        document.getElementById('typeModal').addEventListener('click', function(e) {
            if (e.target === this) closeTypeModal();
        });
    </script>
</body>
</html>
