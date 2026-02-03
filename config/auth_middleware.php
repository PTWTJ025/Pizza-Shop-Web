<?php
/**
 * Auth Middleware
 * ตรวจสอบ JWT Token และดึงข้อมูล user
 */

require_once __DIR__ . '/jwt_helper.php';

class AuthMiddleware {
    /**
     * ตรวจสอบว่า user login แล้วหรือยัง
     * @return object|null คืนค่า user data หรือ null ถ้ายังไม่ login
     */
    public static function check() {
        // ดึง token จาก cookie
        $token = JWTHelper::getTokenFromCookie('auth_token');
        
        if (!$token) {
            return null;
        }
        
        // Validate token
        $userData = JWTHelper::validateToken($token);
        
        return $userData;
    }
    
    /**
     * บังคับให้ต้อง login (ถ้าไม่ login จะ redirect ไป login.php)
     * @param string $redirectUrl URL ที่จะ redirect ถ้าไม่ได้ login
     * @return object คืนค่า user data
     */
    public static function require($redirectUrl = '../pages/login.php') {
        $user = self::check();
        
        if (!$user) {
            header("Location: $redirectUrl");
            exit();
        }
        
        return $user;
    }
    
    /**
     * บังคับให้ต้องเป็น user type ที่กำหนด
     * @param string|array $allowedTypes user type ที่อนุญาต (เช่น 'owner' หรือ ['owner', 'customer'])
     * @param string $redirectUrl URL ที่จะ redirect ถ้าไม่มีสิทธิ์
     * @return object คืนค่า user data
     */
    public static function requireType($allowedTypes, $redirectUrl = '../pages/login.php') {
        $user = self::require($redirectUrl);
        
        // แปลง string เป็น array
        if (!is_array($allowedTypes)) {
            $allowedTypes = [$allowedTypes];
        }
        
        // ตรวจสอบว่า user type ตรงกับที่อนุญาตหรือไม่
        if (!in_array($user->type, $allowedTypes)) {
            header("Location: $redirectUrl");
            exit();
        }
        
        return $user;
    }
    
    /**
     * Logout - ลบ cookie
     */
    public static function logout() {
        setcookie('auth_token', '', time() - 3600, '/');
    }
}

// Helper functions สำหรับใช้งานง่ายๆ

/**
 * ตรวจสอบว่า login แล้วหรือยัง
 */
function isLoggedIn() {
    return AuthMiddleware::check() !== null;
}

/**
 * ดึงข้อมูล user ที่ login อยู่
 */
function currentUser() {
    return AuthMiddleware::check();
}

/**
 * บังคับให้ต้อง login
 */
function requireLogin($redirectUrl = '../pages/login.php') {
    return AuthMiddleware::require($redirectUrl);
}

/**
 * บังคับให้ต้องเป็น owner
 */
function requireOwner($redirectUrl = '../pages/login.php') {
    return AuthMiddleware::requireType('owner', $redirectUrl);
}

/**
 * บังคับให้ต้องเป็น customer
 */
function requireCustomer($redirectUrl = '../pages/login.php') {
    return AuthMiddleware::requireType('customer', $redirectUrl);
}
?>
