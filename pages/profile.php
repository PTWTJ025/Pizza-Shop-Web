<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';
require_once __DIR__ . '/../config/db_helper.php';

// ใช้ JWT middleware
$user = requireLogin('login.php');
$uid = $user->uid;

// Initialize DB Helper
DBHelper::init($conn);

// ดึงข้อมูลผู้ใช้
$result = $conn->query('SELECT * FROM "user" WHERE uid = ' . intval($uid));
$uid_row = $result->fetch_assoc();

if (!$uid_row) {
    header("Location: ../pages/login.php");
    exit();
}

// นับจำนวนออเดอร์ (ใช้ COUNT)
$status = "ยังไม่สั่งซื้อ";
$order_count = DBHelper::getOrderCount($uid, $status);

// จัดการ form submission
$error_message = '';
$success_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $name = trim($_POST["name"]);
    $address = trim($_POST["address"]);
    $phone = trim($_POST["phone"]);
    $email = trim($_POST["email"]);
    $old_password = $_POST["old_password"] ?? '';
    $new_password = $_POST["new_password"] ?? '';

    // Validate input
    if (empty($name) || empty($address) || empty($phone) || empty($email)) {
        $error_message = "กรุณากรอกข้อมูลให้ครบถ้วน";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "รูปแบบอีเมลไม่ถูกต้อง";
    } else {
        try {
            // ตรวจสอบการเปลี่ยนรหัสผ่าน
            if (!empty($old_password) && !empty($new_password)) {
                $result = $conn->query('SELECT password FROM "user" WHERE uid = ' . intval($uid));
                $user_data = $result->fetch_assoc();
                
                if ($user_data && password_verify($old_password, $user_data["password"])) {
                    if (strlen($new_password) < 6) {
                        $error_message = "รหัสผ่านใหม่ต้องมีอย่างน้อย 6 ตัวอักษร";
                    } else {
                        $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $sql = 'UPDATE "user" SET 
                                name = \'' . addslashes($name) . '\', 
                                address = \'' . addslashes($address) . '\', 
                                phone = \'' . addslashes($phone) . '\', 
                                email = \'' . addslashes($email) . '\', 
                                password = \'' . addslashes($hashed_new_password) . '\' 
                                WHERE uid = ' . intval($uid);
                        $conn->query($sql);
                        $success_message = 'บันทึกข้อมูลและเปลี่ยนรหัสผ่านสำเร็จ';
                        
                        // Refresh data
                        $result = $conn->query('SELECT * FROM "user" WHERE uid = ' . intval($uid));
                        $uid_row = $result->fetch_assoc();
                    }
                } else {
                    $error_message = "รหัสผ่านเดิมไม่ถูกต้อง";
                }
            } else {
                $sql = 'UPDATE "user" SET 
                        name = \'' . addslashes($name) . '\', 
                        address = \'' . addslashes($address) . '\', 
                        phone = \'' . addslashes($phone) . '\', 
                        email = \'' . addslashes($email) . '\' 
                        WHERE uid = ' . intval($uid);
                $conn->query($sql);
                $success_message = 'บันทึกข้อมูลสำเร็จ';
                
                // Refresh data
                $result = $conn->query('SELECT * FROM "user" WHERE uid = ' . intval($uid));
                $uid_row = $result->fetch_assoc();
            }
        } catch (Exception $e) {
            $error_message = "เกิดข้อผิดพลาด: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <?php 
    $pageTitle = 'Pizza_Black - Profile';
    include('../components/main-component.php'); 
    ?>
    <style>
        body {
            background: #1a1a1a;
            min-height: 100vh;
        }
        
        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }
        
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }
        
        @media (min-width: 768px) {
            .profile-grid {
                grid-template-columns: 320px 1fr;
                align-items: start;
            }
            
            .profile-card {
                position: sticky;
                top: 6rem;
            }
        }
        
        /* Profile Card - Left Side */
        .profile-card {
            background: #2a2a2a;
            border-radius: 16px;
            padding: 2rem;
            border: 2px solid #E57913;
            text-align: center;
            height: fit-content;
        }
        
        .avatar-container {
            position: relative;
            width: 140px;
            height: 140px;
            margin: 0 auto 1.5rem;
        }
        
        .profile-avatar {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #E57913;
        }
        
        .avatar-upload-btn {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 40px;
            height: 40px;
            background: #E57913;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            border: 3px solid #2a2a2a;
        }
        
        .avatar-upload-btn:hover {
            background: #ff8c1a;
        }
        
        .avatar-upload-btn i {
            color: white;
            font-size: 1rem;
        }
        
        .avatar-upload-input {
            display: none;
        }
        
        .profile-name {
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .profile-type {
            display: inline-block;
            background: #E57913;
            color: white;
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .profile-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 2px solid #3a3a3a;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-value {
            color: #E57913;
            font-size: 1.75rem;
            font-weight: 700;
            display: block;
        }
        
        .stat-label {
            color: #999;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        
        /* Info Cards - Right Side */
        .info-section {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .section-card {
            background: #2a2a2a;
            border-radius: 16px;
            padding: 2rem;
            border: 1px solid #3a3a3a;
            min-height: 418.58px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #E57913;
        }
        
        .section-title {
            color: white;
            font-size: 1.25rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .section-title i {
            color: #E57913;
        }
        
        .edit-btn {
            background: transparent;
            color: #E57913;
            border: 2px solid #E57913;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .edit-btn:hover {
            background: #E57913;
            color: white;
        }
        
        .info-grid {
            display: grid;
            gap: 1rem;
        }
        
        .info-row {
            display: grid;
            grid-template-columns: 120px 1fr;
            gap: 1rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid #3a3a3a;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            color: #999;
            font-size: 0.875rem;
            font-weight: 600;
        }
        
        .info-value {
            color: white;
            font-size: 1rem;
            font-weight: 500;
        }
        
        /* Form Styles */
        .form-group {
            margin-bottom: 1.25rem;
        }
        
        .form-label {
            display: block;
            color: #999;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            background: #1a1a1a;
            border: 2px solid #3a3a3a;
            border-radius: 8px;
            color: white;
            font-size: 1rem;
            transition: all 0.2s;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #E57913;
        }
        
        .form-input::placeholder {
            color: #666;
        }
        
        .btn-group {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .btn {
            flex: 1;
            padding: 0.875rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: #E57913;
            color: white;
        }
        
        .btn-primary:hover {
            background: #ff8c1a;
        }
        
        .btn-secondary {
            background: #3a3a3a;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #4a4a4a;
        }
        
        .alert {
            padding: 1rem 1.25rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
        }
        
        .alert-success {
            background: #10b981;
            color: white;
        }
        
        .alert-error {
            background: #ef4444;
            color: white;
        }
        
        .view-mode {
            display: block;
        }
        
        .edit-mode {
            display: none;
        }
        
        .is-editing .view-mode {
            display: none;
        }
        
        .is-editing .edit-mode {
            display: block;
        }
        
        .password-hint {
            color: #999;
            font-size: 0.875rem;
            margin-bottom: 1.25rem;
        }
    </style>
</head>
<body>
    <?php 
    $orderCount = $order_count;
    include('../components/navbar.php'); 
    ?>

    <div class="profile-container">
        <?php
        if (!empty($error_message)) {
            echo '<div class="alert alert-error">';
            echo '<i class="fas fa-exclamation-circle"></i>';
            echo htmlspecialchars($error_message);
            echo '</div>';
        }
        
        if (!empty($success_message)) {
            echo '<div class="alert alert-success">';
            echo '<i class="fas fa-check-circle"></i>';
            echo htmlspecialchars($success_message);
            echo '</div>';
        }
        ?>

        <div class="profile-grid">
            <!-- Left Side - Profile Card -->
            <div class="profile-card">
                <div class="avatar-container">
                    <img src="../img/profile.png" 
                         alt="Profile" 
                         class="profile-avatar"
                         id="profileAvatar">
                    <label class="avatar-upload-btn" title="อัพโหลดรูปภาพ (เร็วๆ นี้)">
                        <i class="fas fa-camera"></i>
                        <input type="file" class="avatar-upload-input" accept="image/*" disabled>
                    </label>
                </div>
                
                <h1 class="profile-name"><?php echo htmlspecialchars($uid_row['name']); ?></h1>
                <span class="profile-type">
                    <i class="fas fa-user-circle"></i>
                    <?php echo htmlspecialchars($uid_row['type']); ?>
                </span>

                <div class="profile-stats">
                    <div class="stat-item">
                        <span class="stat-value"><?php echo $order_count; ?></span>
                        <span class="stat-label">ออเดอร์ที่รอ</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value">
                            <?php 
                            $total_orders = $conn->query('SELECT COUNT(*) as total FROM "IOrders" WHERE uid = ' . intval($uid));
                            $total = $total_orders->fetch_assoc();
                            echo $total['total'];
                            ?>
                        </span>
                        <span class="stat-label">ออเดอร์ทั้งหมด</span>
                    </div>
                </div>
            </div>

            <!-- Right Side - Info Section -->
            <div class="info-section" id="infoSection">
                <!-- Personal Information Card -->
                <div class="section-card">
                    <div class="section-header">
                        <h2 class="section-title">
                            <i class="fas fa-user"></i>
                            ข้อมูลส่วนตัว
                        </h2>
                        <button type="button" class="edit-btn" onclick="toggleEditMode()">
                            
                            <span id="editBtnText">แก้ไข</span>
                        </button>
                    </div>

                    <!-- View Mode -->
                    <div class="view-mode">
                        <div class="info-grid">
                            <div class="info-row">
                                <div class="info-label">ชื่อ</div>
                                <div class="info-value"><?php echo htmlspecialchars($uid_row['name']); ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">อีเมล</div>
                                <div class="info-value"><?php echo htmlspecialchars($uid_row['email']); ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">เบอร์โทร</div>
                                <div class="info-value"><?php echo htmlspecialchars($uid_row['phone']); ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">ที่อยู่</div>
                                <div class="info-value"><?php echo htmlspecialchars($uid_row['address']); ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Edit Mode -->
                    <div class="edit-mode">
                        <form method="POST" action="">
                            <input type="hidden" name="email" value="<?php echo htmlspecialchars($uid_row['email']); ?>">
                            
                            <div class="form-group">
                                <label class="form-label">ชื่อ</label>
                                <input type="text" 
                                       name="name" 
                                       class="form-input" 
                                       value="<?php echo htmlspecialchars($uid_row['name']); ?>" 
                                       required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">เบอร์โทรศัพท์</label>
                                <input type="text" 
                                       name="phone" 
                                       class="form-input" 
                                       value="<?php echo htmlspecialchars($uid_row['phone']); ?>" 
                                       required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">ที่อยู่</label>
                                <input type="text" 
                                       name="address" 
                                       class="form-input" 
                                       value="<?php echo htmlspecialchars($uid_row['address']); ?>" 
                                       required>
                            </div>

                            <div class="btn-group">
                                <button type="button" class="btn btn-secondary" onclick="toggleEditMode()">
                                    
                                    ยกเลิก
                                </button>
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    
                                    บันทึก
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Security Card - แสดงเฉพาะตอนแก้ไข -->
                <div class="section-card edit-mode">
                    <div class="section-header">
                        <h2 class="section-title">
                            <i class="fas fa-shield-alt"></i>
                            ความปลอดภัย
                        </h2>
                    </div>

                    <form method="POST" action="">
                        <input type="hidden" name="name" value="<?php echo htmlspecialchars($uid_row['name']); ?>">
                        <input type="hidden" name="email" value="<?php echo htmlspecialchars($uid_row['email']); ?>">
                        <input type="hidden" name="phone" value="<?php echo htmlspecialchars($uid_row['phone']); ?>">
                        <input type="hidden" name="address" value="<?php echo htmlspecialchars($uid_row['address']); ?>">

                        <p class="password-hint">
                            <i class="fas fa-info-circle"></i>
                            หากไม่ต้องการเปลี่ยนรหัสผ่าน ให้เว้นว่างไว้
                        </p>

                        <div class="form-group">
                            <label class="form-label">รหัสผ่านเดิม</label>
                            <input type="password" 
                                   name="old_password" 
                                   class="form-input"
                                   placeholder="กรอกรหัสผ่านเดิม">
                        </div>

                        <div class="form-group">
                            <label class="form-label">รหัสผ่านใหม่</label>
                            <input type="password" 
                                   name="new_password" 
                                   class="form-input"
                                   placeholder="อย่างน้อย 6 ตัวอักษร">
                        </div>

                        <div class="btn-group">
                            <button type="button" class="btn btn-secondary" onclick="toggleEditMode()">
                                
                                ยกเลิก
                            </button>
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                
                                เปลี่ยนรหัสผ่าน
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleEditMode() {
            const section = document.getElementById('infoSection');
            const btnText = document.getElementById('editBtnText');
            
            if (section.classList.contains('is-editing')) {
                section.classList.remove('is-editing');
                btnText.textContent = 'แก้ไข';
            } else {
                section.classList.add('is-editing');
                btnText.textContent = 'ยกเลิก';
            }
        }
    </script>
</body>
</html>
