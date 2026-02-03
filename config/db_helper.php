<?php
/**
 * Database Helper Functions
 * ฟังก์ชันช่วยเหลือสำหรับ Database เพื่อลด Query ซ้ำซ้อน
 */

class DBHelper {
    private static $conn;
    private static $cache = [];
    
    public static function init($connection) {
        self::$conn = $connection;
    }
    
    /**
     * นับจำนวน Order ที่รอ (ใช้ COUNT แทน while loop)
     */
    public static function getOrderCount($uid, $status = "ยังไม่สั่งซื้อ") {
        $cache_key = "order_count_{$uid}_{$status}";
        
        if (isset(self::$cache[$cache_key])) {
            return self::$cache[$cache_key];
        }
        
        $result = self::$conn->query('SELECT COUNT(*) as count FROM "IOrders" WHERE uid = ' . intval($uid) . ' AND status = \'' . addslashes($status) . '\'');
        $row = $result->fetch_assoc();
        $count = $row['count'];
        
        self::$cache[$cache_key] = $count;
        return $count;
    }
    
    /**
     * ดึงข้อมูล User (มี cache)
     */
    public static function getUser($uid) {
        $cache_key = "user_{$uid}";
        
        if (isset(self::$cache[$cache_key])) {
            return self::$cache[$cache_key];
        }
        
        $result = self::$conn->query('SELECT * FROM "user" WHERE uid = ' . intval($uid));
        $user = $result->fetch_assoc();
        
        self::$cache[$cache_key] = $user;
        return $user;
    }
    
    /**
     * ดึงข้อมูล Sizes ทั้งหมด (มี cache)
     */
    public static function getAllSizes() {
        if (isset(self::$cache['all_sizes'])) {
            return self::$cache['all_sizes'];
        }
        
        $result = self::$conn->query('SELECT * FROM size ORDER BY s_price ASC');
        $sizes = [];
        while ($row = $result->fetch_assoc()) {
            $sizes[] = $row;
        }
        
        self::$cache['all_sizes'] = $sizes;
        return $sizes;
    }
    
    /**
     * ดึงข้อมูล Types ทั้งหมด (มี cache)
     */
    public static function getAllTypes() {
        if (isset(self::$cache['all_types'])) {
            return self::$cache['all_types'];
        }
        
        $result = self::$conn->query('SELECT * FROM type ORDER BY t_price ASC');
        $types = [];
        while ($row = $result->fetch_assoc()) {
            $types[] = $row;
        }
        
        self::$cache['all_types'] = $types;
        return $types;
    }
    
    /**
     * ดึงข้อมูล Size, Type, Food ด้วย JOIN (ลด Query)
     */
    public static function getCartItemsWithDetails($uid, $status = "ยังไม่สั่งซื้อ") {
        $sql = 'SELECT 
                    "IOrders"."IOid",
                    "IOrders".amount,
                    "IOrders".status,
                    food.fid,
                    food.name as food_name,
                    food.picture,
                    food.price as food_price,
                    size.sid,
                    size.s_name,
                    size.s_price,
                    type.tid,
                    type.t_name,
                    type.t_price
                FROM "IOrders"
                JOIN food ON "IOrders".fid = food.fid
                JOIN size ON "IOrders".sid = size.sid
                JOIN type ON "IOrders".tid = type.tid
                WHERE "IOrders".uid = ' . intval($uid) . '
                AND "IOrders".status = \'' . addslashes($status) . '\'
                ORDER BY size.s_price DESC, type.t_price DESC';
        
        $result = self::$conn->query($sql);
        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
        
        return $items;
    }
    
    /**
     * Clear cache
     */
    public static function clearCache($key = null) {
        if ($key) {
            unset(self::$cache[$key]);
        } else {
            self::$cache = [];
        }
    }
}
?>
