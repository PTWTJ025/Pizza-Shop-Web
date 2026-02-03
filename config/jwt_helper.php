<?php
/**
 * JWT Helper Class
 * สำหรับสร้างและตรวจสอบ JWT Token
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JWTHelper {
    // Secret Key สำหรับเซ็น JWT (ควรเก็บใน .env)
    private static $secret_key = null;
    
    // Algorithm ที่ใช้
    private static $algorithm = 'HS256';
    
    // Token expiration time (24 ชั่วโมง)
    private static $expiration_time = 86400; // 24 * 60 * 60
    
    /**
     * ดึง Secret Key จาก environment variable
     */
    private static function getSecretKey() {
        if (self::$secret_key === null) {
            self::$secret_key = getenv('JWT_SECRET') ?: ($_SERVER['JWT_SECRET'] ?? 'your-secret-key-change-this-in-production');
        }
        return self::$secret_key;
    }
    
    /**
     * สร้าง JWT Token
     * 
     * @param array $data ข้อมูลที่ต้องการเก็บใน token (เช่น uid, email, type)
     * @return string JWT Token
     */
    public static function generateToken($data) {
        $issued_at = time();
        $expiration = $issued_at + self::$expiration_time;
        
        $payload = [
            'iat' => $issued_at,           // Issued at: เวลาที่สร้าง token
            'exp' => $expiration,          // Expiration: เวลาที่ token หมดอายุ
            'data' => $data                // ข้อมูลที่ต้องการเก็บ
        ];
        
        return JWT::encode($payload, self::getSecretKey(), self::$algorithm);
    }
    
    /**
     * ตรวจสอบและ decode JWT Token
     * 
     * @param string $token JWT Token
     * @return object|null คืนค่า decoded data หรือ null ถ้า token ไม่ถูกต้อง
     */
    public static function validateToken($token) {
        try {
            $decoded = JWT::decode($token, new Key(self::getSecretKey(), self::$algorithm));
            return $decoded->data;
        } catch (Exception $e) {
            // Token ไม่ถูกต้องหรือหมดอายุ
            return null;
        }
    }
    
    /**
     * ดึง token จาก HTTP Header (Authorization: Bearer <token>)
     * 
     * @return string|null JWT Token หรือ null ถ้าไม่มี
     */
    public static function getBearerToken() {
        $headers = getallheaders();
        
        if (isset($headers['Authorization'])) {
            $matches = [];
            if (preg_match('/Bearer\s+(.*)$/i', $headers['Authorization'], $matches)) {
                return $matches[1];
            }
        }
        
        return null;
    }
    
    /**
     * ดึง token จาก Cookie
     * 
     * @param string $cookie_name ชื่อ cookie (default: 'auth_token')
     * @return string|null JWT Token หรือ null ถ้าไม่มี
     */
    public static function getTokenFromCookie($cookie_name = 'auth_token') {
        return $_COOKIE[$cookie_name] ?? null;
    }
}
?>
