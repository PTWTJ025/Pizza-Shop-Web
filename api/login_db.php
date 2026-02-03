<?php
/**
 * Login API with JWT Authentication
 * รับ email + password → คืน JWT Token
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/jwt_helper.php';

// ตั้งค่า header สำหรับ JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// ตรวจสอบว่าเป็น POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// รับข้อมูลจาก POST
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

// Validate input
if (empty($email)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'กรุณากรอกอีเมล']);
    exit();
}

if (empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'กรุณากรอกรหัสผ่าน']);
    exit();
}

try {
    // ค้นหา user จาก database
    $result = $conn->query('SELECT uid, email, password, type, name FROM "user" WHERE email = \'' . addslashes($email) . '\'');
    $user = $result->fetch_assoc();
    
    if (!$user) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'ไม่พบผู้ใช้ที่มีอีเมลนี้']);
        exit();
    }
    
    // ตรวจสอบรหัสผ่าน
    if (!password_verify($password, $user['password'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'รหัสผ่านไม่ถูกต้อง']);
        exit();
    }
    
    // สร้าง JWT Token
    $token = JWTHelper::generateToken([
        'uid' => $user['uid'],
        'email' => $user['email'],
        'type' => $user['type'],
        'name' => $user['name']
    ]);
    
    // ตั้งค่า Cookie (HttpOnly เพื่อความปลอดภัย)
    setcookie(
        'auth_token',           // ชื่อ cookie
        $token,                 // ค่า token
        time() + 86400,         // หมดอายุ 24 ชั่วโมง
        '/',                    // path
        '',                     // domain
        false,                  // secure (ใช้ true ถ้าเป็น HTTPS)
        true                    // httpOnly (ป้องกัน JavaScript เข้าถึง)
    );
    
    // คืนค่า response
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'เข้าสู่ระบบสำเร็จ',
        'token' => $token,
        'user' => [
            'uid' => $user['uid'],
            'email' => $user['email'],
            'type' => $user['type'],
            'name' => $user['name']
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()
    ]);
}
?>
