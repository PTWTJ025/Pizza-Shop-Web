<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ใช้ JWT middleware - บังคับให้เป็น owner
$user = requireOwner('login.php');
$uid = $user->uid;

// ดึงข้อมูล owner
$result = $conn->query('SELECT * FROM "user" WHERE uid = ' . intval($uid));
$uid_row = $result->fetch_assoc();

// ดึงข้อมูลพิซซ่า
if (isset($_GET['query'])) {
    $query = addslashes($_GET['query']);
    $food_sql = "SELECT * FROM food WHERE name LIKE '%" . $query . "%'";
} else {
    $food_sql = "SELECT * FROM food";
}

$result = $conn->query($food_sql);
$pizzas = [];
while ($row = $result->fetch_assoc()) {
    $pizzas[] = $row;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <?php 
    $pageTitle = 'Pizza_Black - จัดการเมนู';
    include('../components/main-component.php'); 
    ?>
    <?php include('../components/popup.php'); ?>
    <style>
        .pizza-card {
            background: linear-gradient(135deg, rgba(42, 45, 46, 0.95), rgba(26, 26, 26, 0.95));
            border: 1px solid rgba(74, 77, 78, 0.5);
            transition: border-color 0.2s;
        }
        .pizza-card:hover {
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
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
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
            <div>
                <h1 class="text-3xl font-bold text-white mb-1">จัดการเมนูพิซซ่า</h1>
                <p class="text-gray-400">เพิ่ม แก้ไข หรือลบเมนูพิซซ่า</p>
            </div>
            <div class="flex gap-3">
                <a href="owner_options.php" class="px-4 py-2 rounded-lg border-2 border-blue-500 text-blue-500 hover:bg-blue-500 hover:text-white font-medium transition-all flex items-center gap-2">
                    <span class="inline-block w-5 h-5"></span>
                    <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('cog', 'outline', 'w-5 h-5');</script>
                    จัดการตัวเลือก
                </a>
                <a href="owner.php" class="px-4 py-2 rounded-lg border-2 border-orange-500 text-orange-500 hover:bg-orange-500 hover:text-white font-medium transition-all flex items-center gap-2">
                    <span class="inline-block w-5 h-5"></span>
                    <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('arrowLeft', 'outline', 'w-5 h-5');</script>
                    กลับไปออเดอร์
                </a>
                <button onclick="openAddModal()" class="btn-orange px-4 py-2 rounded-lg text-white font-medium flex items-center gap-2">
                    <span class="inline-block w-5 h-5"></span>
                    <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('plus', 'outline', 'w-5 h-5');</script>
                    เพิ่มเมนูใหม่
                </button>
            </div>
        </div>

        <!-- Statistics -->
        <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
            <div class="pizza-card rounded-lg p-4">
                <p class="text-gray-400 text-sm mb-1">เมนูทั้งหมด</p>
                <p class="text-2xl font-bold text-white"><?php echo count($pizzas); ?> <span class="text-sm text-gray-400">รายการ</span></p>
            </div>
            <div class="pizza-card rounded-lg p-4">
                <p class="text-gray-400 text-sm mb-1">ราคาเฉลี่ย</p>
                <p class="text-2xl font-bold text-orange-500">฿<?php echo count($pizzas) > 0 ? number_format(array_sum(array_column($pizzas, 'price')) / count($pizzas), 0) : 0; ?></p>
            </div>
            <div class="pizza-card rounded-lg p-4">
                <p class="text-gray-400 text-sm mb-1">ราคาสูงสุด</p>
                <p class="text-2xl font-bold text-green-500">฿<?php echo count($pizzas) > 0 ? number_format(max(array_column($pizzas, 'price')), 0) : 0; ?></p>
            </div>
        </div>

        <!-- Pizza Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            <?php if (empty($pizzas)): ?>
                <div class="col-span-full text-center py-12">
                    <span class="inline-block w-24 h-24 text-gray-600 mb-4"></span>
                    <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('cake', 'outline', 'w-24 h-24');</script>
                    <p class="text-gray-400 text-lg">ยังไม่มีเมนูพิซซ่า</p>
                    <button onclick="openAddModal()" class="mt-4 btn-orange px-6 py-2 rounded-lg text-white font-medium flex items-center gap-2 mx-auto">
                        <span class="inline-block w-5 h-5"></span>
                        <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('plus', 'outline', 'w-5 h-5');</script>
                        เพิ่มเมนูแรก
                    </button>
                </div>
            <?php else: ?>
                <?php foreach ($pizzas as $pizza): ?>
                <div class="pizza-card rounded-lg overflow-hidden">
                    <div class="relative">
                        <img src="<?php echo htmlspecialchars($pizza['picture']); ?>" 
                             alt="<?php echo htmlspecialchars($pizza['name']); ?>" 
                             class="w-full h-48 object-cover">
                        <div class="absolute top-2 right-2">
                            <span class="px-3 py-1 bg-orange-500 text-white text-sm font-bold rounded-full">
                                ฿<?php echo number_format($pizza['price'], 0); ?>
                            </span>
                        </div>
                    </div>
                    <div class="p-4">
                        <h3 class="text-lg font-bold text-white mb-2"><?php echo htmlspecialchars($pizza['name']); ?></h3>
                        <p class="text-sm text-gray-400 mb-2 line-clamp-2"><?php echo htmlspecialchars($pizza['description'] ?? ''); ?></p>
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-sm text-gray-400">คงเหลือ:</span>
                            <span class="text-sm font-bold <?php echo (isset($pizza['stock']) && $pizza['stock'] > 0) ? 'text-green-500' : 'text-red-500'; ?>">
                                <?php echo isset($pizza['stock']) ? $pizza['stock'] : 0; ?> ชิ้น
                            </span>
                        </div>
                        <div class="flex gap-2">
                            <button onclick="editPizza(<?php echo htmlspecialchars(json_encode($pizza)); ?>)" 
                                    class="flex-1 px-3 py-2 rounded bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium flex items-center justify-center gap-1">
                                <span class="inline-block w-4 h-4"></span>
                                <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('pencil', 'outline', 'w-4 h-4');</script>
                                แก้ไข
                            </button>
                            <button onclick="deletePizza(<?php echo $pizza['fid']; ?>, '<?php echo htmlspecialchars($pizza['name']); ?>')" 
                                    class="flex-1 px-3 py-2 rounded bg-red-600 hover:bg-red-700 text-white text-sm font-medium flex items-center justify-center gap-1">
                                <span class="inline-block w-4 h-4"></span>
                                <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('trash', 'outline', 'w-4 h-4');</script>
                                ลบ
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div id="pizzaModal" class="modal">
        <div class="modal-content p-6">
            <div class="flex items-center justify-between mb-6">
                <h2 id="modalTitle" class="text-2xl font-bold text-white">เพิ่มเมนูใหม่</h2>
                <button onclick="closeModal()" class="text-gray-400 hover:text-white text-2xl">
                    <span class="inline-block w-6 h-6"></span>
                    <script>document.currentScript.previousElementSibling.innerHTML = HeroIcons.get('xMark', 'outline', 'w-6 h-6');</script>
                </button>
            </div>

            <form id="pizzaForm" action="../api/manage_pizza.php" method="POST" enctype="multipart/form-data" onsubmit="return handleSubmit(event)">
                <input type="hidden" id="fid" name="fid" value="">
                <input type="hidden" id="formAction" name="action" value="add">

                <div class="space-y-4">
                    <!-- Pizza Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">ชื่อพิซซ่า *</label>
                        <input type="text" id="name" name="name" required
                               class="w-full px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>

                    <!-- Description -->
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">รายละเอียด</label>
                        <textarea id="description" name="description" rows="3"
                                  class="w-full px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500"></textarea>
                    </div>

                    <!-- Price -->
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">ราคา (บาท) *</label>
                        <input type="number" id="price" name="price" required min="0" step="1"
                               class="w-full px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>

                    <!-- Stock -->
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">จำนวนคงเหลือ (ชิ้น) *</label>
                        <input type="number" id="stock" name="stock" required min="0" step="1" value="1"
                               class="w-full px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                        <p class="text-xs text-gray-500 mt-1">กำหนดจำนวนพิซซ่าที่มีในสต็อก</p>
                    </div>

                    <!-- Image URL -->
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">URL รูปภาพ *</label>
                        <input type="url" id="picture" name="picture" required
                               placeholder="https://example.com/image.jpg"
                               class="w-full px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                        <p class="text-xs text-gray-500 mt-1">ใส่ URL รูปภาพจาก Unsplash หรือแหล่งอื่น</p>
                    </div>

                    <!-- Preview -->
                    <div id="imagePreview" class="hidden">
                        <label class="block text-sm font-medium text-gray-300 mb-2">ตัวอย่างรูปภาพ</label>
                        <img id="previewImg" src="" alt="Preview" class="w-full h-48 object-cover rounded-lg">
                    </div>
                </div>

                <div class="flex gap-3 mt-6">
                    <button type="button" onclick="closeModal()" 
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
        // Preview image
        document.getElementById('picture').addEventListener('input', function() {
            const url = this.value;
            const preview = document.getElementById('imagePreview');
            const img = document.getElementById('previewImg');
            
            if (url) {
                img.src = url;
                preview.classList.remove('hidden');
            } else {
                preview.classList.add('hidden');
            }
        });

        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'เพิ่มเมนูใหม่';
            document.getElementById('pizzaForm').reset();
            document.getElementById('fid').value = '';
            document.getElementById('formAction').value = 'add';
            document.getElementById('imagePreview').classList.add('hidden');
            document.getElementById('pizzaModal').classList.add('active');
        }

        function editPizza(pizza) {
            document.getElementById('modalTitle').textContent = 'แก้ไขเมนู';
            document.getElementById('fid').value = pizza.fid;
            document.getElementById('formAction').value = 'edit';
            document.getElementById('name').value = pizza.name;
            document.getElementById('description').value = pizza.description || '';
            document.getElementById('price').value = pizza.price;
            document.getElementById('stock').value = pizza.stock || 0;
            document.getElementById('picture').value = pizza.picture;
            
            // Show preview
            document.getElementById('previewImg').src = pizza.picture;
            document.getElementById('imagePreview').classList.remove('hidden');
            
            document.getElementById('pizzaModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('pizzaModal').classList.remove('active');
        }

        async function deletePizza(fid, name) {
            const result = await CustomPopup.confirm(
                'คุณต้องการลบเมนู "' + name + '" หรือไม่?',
                'ยืนยันการลบ',
                'ลบ',
                'ยกเลิก'
            );
            
            if (result) {
                try {
                    const formData = new FormData();
                    formData.append('action', 'delete');
                    formData.append('fid', fid);
                    
                    const response = await fetch('../api/manage_pizza.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        await CustomPopup.success(data.message, 'สำเร็จ');
                        location.reload();
                    } else {
                        await CustomPopup.error(data.message, 'ข้อผิดพลาด');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    await CustomPopup.error('เกิดข้อผิดพลาดในการลบเมนู', 'ข้อผิดพลาด');
                }
            }
        }

        // Close modal when clicking outside
        document.getElementById('pizzaModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        async function handleSubmit(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            
            try {
                const response = await fetch('../api/manage_pizza.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    await CustomPopup.success(result.message, 'สำเร็จ');
                    location.reload();
                } else {
                    await CustomPopup.error(result.message, 'ข้อผิดพลาด');
                }
            } catch (error) {
                console.error('Error:', error);
                await CustomPopup.error('เกิดข้อผิดพลาดในการบันทึกข้อมูล', 'ข้อผิดพลาด');
            }
            
            return false;
        }
    </script>
</body>
</html>
