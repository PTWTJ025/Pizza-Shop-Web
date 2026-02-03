<?php
// Load environment variables from .env file (only if not in Docker)
function loadEnv($path) {
    if (!file_exists($path)) {
        return false; // ไม่มีไฟล์ก็ไม่เป็นไร (อาจอยู่ใน Docker)
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        // Parse KEY=VALUE
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Remove quotes if present
            $value = trim($value, '"\'');
            
            // Set environment variable if not already set
            if (!getenv($key)) {
                putenv("$key=$value");
            }
        }
    }
    return true;
}

// Load .env file (ถ้าไม่ได้อยู่ใน Docker)
$envPath = __DIR__ . '/../.env';
loadEnv($envPath);

// Get Supabase configuration from environment variables
// ลำดับความสำคัญ: getenv() > $_SERVER > default
$supabase_host = getenv('SUPABASE_HOST') ?: ($_SERVER['SUPABASE_HOST'] ?? '');
$supabase_database = getenv('SUPABASE_DATABASE') ?: ($_SERVER['SUPABASE_DATABASE'] ?? 'postgres');
$supabase_user = getenv('SUPABASE_USER') ?: ($_SERVER['SUPABASE_USER'] ?? 'postgres');
$supabase_password = getenv('SUPABASE_PASSWORD') ?: ($_SERVER['SUPABASE_PASSWORD'] ?? '');
$supabase_port = getenv('SUPABASE_PORT') ?: ($_SERVER['SUPABASE_PORT'] ?? 5432);

// Validate required configuration
if (empty($supabase_host) || empty($supabase_password)) {
    die("Error: Missing required database configuration in .env file.\nPlease set SUPABASE_HOST and SUPABASE_PASSWORD.");
}

// Include Supabase client
require_once __DIR__ . '/supabase_client.php';

// สร้าง connection
try {
    $conn = new SupabaseClient(
        $supabase_host,
        $supabase_database,
        $supabase_user,
        $supabase_password,
        $supabase_port
    );
} catch (Exception $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
