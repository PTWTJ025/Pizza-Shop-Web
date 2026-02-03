<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth_middleware.php';

// ใช้ JWT middleware - บังคับให้ต้อง login
$user = requireLogin('login.php');
$uid = $user->uid;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["name"]);
    $address = trim($_POST["address"]);
    $phone = trim($_POST["tel"]);
    $email = trim($_POST["email"]);
    $picture = trim($_POST["picture"]);
    $old_password = $_POST["old_password"] ?? '';
    $new_password = $_POST["new_password"] ?? '';

    // Validate input
    if (empty($name) || empty($address) || empty($phone) || empty($email)) {
        header("Location: edit_profile.php?error=" . urlencode("กรุณากรอกข้อมูลให้ครบถ้วน"));
        exit();
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: edit_profile.php?error=" . urlencode("รูปแบบอีเมลไม่ถูกต้อง"));
        exit();
    }

    try {
        // ตรวจสอบว่ามีการเปลี่ยนรหัสผ่านหรือไม่
        if (!empty($old_password) && !empty($new_password)) {
            // ดึงรหัสผ่านเดิมจากฐานข้อมูล (Supabase/PostgreSQL style)
            $result = $conn->query('SELECT password FROM "user" WHERE uid = ' . intval($uid));
            $user_data = $result->fetch_assoc();
            
            if ($user_data) {
                $stored_password_hash = $user_data["password"];
        
                // ตรวจสอบรหัสผ่านเดิม
                if (password_verify($old_password, $stored_password_hash)) {
                    // Validate new password strength
                    if (strlen($new_password) < 6) {
                        header("Location: edit_profile.php?error=" . urlencode("รหัสผ่านใหม่ต้องมีอย่างน้อย 6 ตัวอักษร"));
                        exit();
                    }

                    $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT); 
                    
                    // อัพเดทข้อมูลพร้อมรหัสผ่านใหม่
                    $sql = 'UPDATE "user" SET 
                            name = \'' . addslashes($name) . '\', 
                            address = \'' . addslashes($address) . '\', 
                            phone = \'' . addslashes($phone) . '\', 
                            url = \'' . addslashes($picture) . '\', 
                            email = \'' . addslashes($email) . '\', 
                            password = \'' . addslashes($hashed_new_password) . '\' 
                            WHERE uid = ' . intval($uid);
                    
                    $conn->query($sql);
                    header("Location: edit_profile.php?success=" . urlencode("บันทึกข้อมูลและเปลี่ยนรหัสผ่านสำเร็จ"));
                    exit();
                } else {
                    header("Location: edit_profile.php?error=" . urlencode("รหัสผ่านเดิมไม่ถูกต้อง"));
                    exit();
                }
            } else {
                header("Location: edit_profile.php?error=" . urlencode("ไม่พบข้อมูลผู้ใช้"));
                exit();
            }
        } else {
            // อัพเดทข้อมูลทั่วไปโดยไม่เปลี่ยนรหัสผ่าน
            $sql = 'UPDATE "user" SET 
                    name = \'' . addslashes($name) . '\', 
                    address = \'' . addslashes($address) . '\', 
                    phone = \'' . addslashes($phone) . '\', 
                    url = \'' . addslashes($picture) . '\', 
                    email = \'' . addslashes($email) . '\' 
                    WHERE uid = ' . intval($uid);
            
            $conn->query($sql);
            header("Location: edit_profile.php?success=" . urlencode("บันทึกข้อมูลสำเร็จ"));
            exit();
        }
    } catch (Exception $e) {
        header("Location: edit_profile.php?error=" . urlencode("เกิดข้อผิดพลาด: " . $e->getMessage()));
        exit();
    }
} else {
    header("Location: edit_profile.php");
    exit();
}
