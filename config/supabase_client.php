<?php
/**
 * Supabase Database Client
 * ใช้ PostgreSQL PDO เพื่อเชื่อมต่อกับ Supabase
 */

class SupabaseClient {
    private $pdo;
    private $host;
    private $database;
    private $user;
    private $password;
    private $port;
    
    public function __construct($host, $database, $user, $password, $port) {
        $this->host = $host;
        $this->database = $database;
        $this->user = $user;
        $this->password = $password;
        $this->port = $port;
        
        try {
            $dsn = "pgsql:host={$host};port={$port};dbname={$database};sslmode=require";
            $this->pdo = new PDO($dsn, $user, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            throw new Exception("Connection failed: " . $e->getMessage());
        }
    }
    
    /**
     * Execute SQL query
     */
    public function query($sql, $params = []) {
        try {
            if (empty($params)) {
                $stmt = $this->pdo->query($sql);
                return new SupabaseResult($stmt);
            } else {
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);
                return new SupabaseResult($stmt);
            }
        } catch (PDOException $e) {
            throw new Exception("Query error: " . $e->getMessage() . "\nSQL: " . $sql);
        }
    }
    
    /**
     * Prepare statement (compatibility with mysqli)
     */
    public function prepare($sql) {
        return new SupabaseStatement($this->pdo, $sql);
    }
    
    /**
     * Get last insert ID
     */
    public function lastInsertId($name = null) {
        return $this->pdo->lastInsertId($name);
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        return $this->pdo->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        return $this->pdo->rollBack();
    }
    
    /**
     * Compatibility methods
     */
    public function connect_error() {
        return null;
    }
    
    public function close() {
        $this->pdo = null;
    }
}

/**
 * Supabase Statement (compatibility with mysqli_stmt)
 */
class SupabaseStatement {
    private $pdo;
    private $sql;
    private $stmt;
    private $params = [];
    private $boundVars = [];
    
    public function __construct($pdo, $sql) {
        $this->pdo = $pdo;
        // แปลง ? placeholders เป็น $1, $2, ... สำหรับ PostgreSQL
        $this->sql = $this->convertPlaceholders($sql);
    }
    
    private function convertPlaceholders($sql) {
        // แปลง ? เป็น $1, $2, $3, ... สำหรับ PostgreSQL
        $count = 0;
        return preg_replace_callback('/\?/', function($matches) use (&$count) {
            $count++;
            return '$' . $count;
        }, $sql);
    }
    
    public function bind_param($types, ...$params) {
        $this->params = $params;
        return true;
    }
    
    public function execute() {
        try {
            $this->stmt = $this->pdo->prepare($this->sql);
            $this->stmt->execute($this->params);
            return new SupabaseResult($this->stmt);
        } catch (PDOException $e) {
            throw new Exception("Execute error: " . $e->getMessage());
        }
    }
    
    public function get_result() {
        if ($this->stmt === null) {
            $this->execute();
        }
        return new SupabaseResult($this->stmt);
    }
    
    public function bind_result(&...$vars) {
        $this->boundVars = $vars;
        return true;
    }
    
    public function fetch() {
        if ($this->stmt === null) {
            $this->execute();
        }
        
        $row = $this->stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return false;
        }
        
        // Assign values to bound variables
        if (!empty($this->boundVars)) {
            $values = array_values($row);
            foreach ($this->boundVars as $i => &$var) {
                if (isset($values[$i])) {
                    $var = $values[$i];
                }
            }
        }
        
        return true;
    }
    
    public function close() {
        $this->stmt = null;
    }
}

/**
 * Supabase Result (compatibility with mysqli_result)
 */
class SupabaseResult {
    private $stmt;
    private $rows = null;
    private $currentIndex = 0;
    
    public function __construct($stmt) {
        $this->stmt = $stmt;
    }
    
    public function __get($name) {
        if ($name === 'num_rows') {
            return $this->num_rows();
        }
        return null;
    }
    
    public function fetch_assoc() {
        // ถ้ามีการเรียก num_rows() ก่อนหน้านี้ จะใช้ข้อมูลจาก $this->rows แทน
        if ($this->rows !== null) {
            if ($this->currentIndex < count($this->rows)) {
                return $this->rows[$this->currentIndex++];
            }
            return null;
        }
        
        if ($this->stmt) {
            $row = $this->stmt->fetch(PDO::FETCH_ASSOC);
            return $row === false ? null : $row;
        }
        return null;
    }
    
    public function num_rows() {
        if ($this->rows === null) {
            $this->rows = $this->stmt->fetchAll(PDO::FETCH_ASSOC);
            $this->currentIndex = 0;
        }
        return count($this->rows);
    }
    
    public function fetch() {
        return $this->fetch_assoc();
    }
}

// Helper functions for compatibility
if (!function_exists('mysqli_num_rows')) {
    function mysqli_num_rows($result) {
        if ($result instanceof SupabaseResult) {
            return $result->num_rows();
        }
        return 0;
    }
}

if (!function_exists('mysqli_query')) {
    function mysqli_query($conn, $sql) {
        if ($conn instanceof SupabaseClient) {
            return $conn->query($sql);
        }
        return false;
    }
}

if (!function_exists('mysqli_fetch_assoc')) {
    function mysqli_fetch_assoc($result) {
        if ($result instanceof SupabaseResult) {
            return $result->fetch_assoc();
        }
        return null;
    }
}

if (!function_exists('mysqli_fetch_all')) {
    function mysqli_fetch_all($result, $result_type = MYSQLI_ASSOC) {
        if ($result instanceof SupabaseResult) {
            $allRows = [];
            while ($row = $result->fetch_assoc()) {
                if ($result_type === MYSQLI_NUM) {
                    $allRows[] = array_values($row);
                } else {
                    $allRows[] = $row;
                }
            }
            return $allRows;
        }
        return [];
    }
}

if (!function_exists('mysqli_fetch_array')) {
    function mysqli_fetch_array($result, $result_type = MYSQLI_BOTH) {
        if ($result instanceof SupabaseResult) {
            $row = $result->fetch_assoc();
            if ($row === null) {
                return null;
            }
            
            if ($result_type === MYSQLI_ASSOC) {
                return $row;
            } elseif ($result_type === MYSQLI_NUM) {
                return array_values($row);
            } else {
                $both = $row;
                foreach (array_values($row) as $i => $value) {
                    $both[$i] = $value;
                }
                return $both;
            }
        }
        return null;
    }
}

if (!function_exists('mysqli_fetch_row')) {
    function mysqli_fetch_row($result) {
        if ($result instanceof SupabaseResult) {
            $row = $result->fetch_assoc();
            if ($row === null) {
                return null;
            }
            return array_values($row);
        }
        return null;
    }
}
