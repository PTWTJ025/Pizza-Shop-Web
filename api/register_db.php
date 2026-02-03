<?php
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if(!$data){
    // Fallback to POST data
    $data = $_POST;
}

$name = $data['name'] ?? '';
$email = $data['email'] ?? '';
$phone = $data['phone'] ?? '';
$address = $data['address'] ?? '';
$password = $data['password'] ?? '';
$confirm_password = $data['confirm_password'] ?? '';

// Validation
if(empty($name)){
    echo json_encode(['success' => false, 'message' => 'กรุณากรอกชื่อ-นามสกุล']);
    exit();
}

if(empty($email)){
    echo json_encode(['success' => false, 'message' => 'กรุณากรอกอีเมล']);
    exit();
}

if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    echo json_encode(['success' => false, 'message' => 'รูปแบบอีเมลไม่ถูกต้อง']);
    exit();
}

if(empty($phone)){
    echo json_encode(['success' => false, 'message' => 'กรุณากรอกเบอร์โทรศัพท์']);
    exit();
}

if(empty($address)){
    echo json_encode(['success' => false, 'message' => 'กรุณากรอกที่อยู่']);
    exit();
}

if(empty($password)){
    echo json_encode(['success' => false, 'message' => 'กรุณากรอกรหัสผ่าน']);
    exit();
}

if(strlen($password) < 6){
    echo json_encode(['success' => false, 'message' => 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร']);
    exit();
}

if($password !== $confirm_password){
    echo json_encode(['success' => false, 'message' => 'รหัสผ่านไม่ตรงกัน']);
    exit();
}

try {
    // Check if email already exists
    $result = $conn->query('SELECT * FROM "user" WHERE email = \'' . addslashes($email) . '\'');
    
    if($result->fetch_assoc()){
        echo json_encode(['success' => false, 'message' => 'อีเมลนี้ถูกใช้งานแล้ว']);
        exit();
    }
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert new user (default type is customer)
    $type = 'customer';
    $sql = 'INSERT INTO "user" (email, password, type, name, phone, address) VALUES (\'' . addslashes($email) . '\', \'' . addslashes($hashed_password) . '\', \'' . addslashes($type) . '\', \'' . addslashes($name) . '\', \'' . addslashes($phone) . '\', \'' . addslashes($address) . '\')';
    
    if($conn->query($sql)){
        echo json_encode(['success' => true, 'message' => 'สมัครสมาชิกสำเร็จ! กรุณาเข้าสู่ระบบ']);
        exit();
    } else {
        echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด กรุณาลองใหม่อีกครั้ง']);
        exit();
    }
} catch(Exception $e) {
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
    exit();
}
?>
