<?php
/**
 * Import Mock Data from JSON
 * This script reads mock_pizzas.json and imports data into the database
 */

require_once __DIR__ . '/../config/config.php';

echo "=== Pizza Black Mock Data Import ===\n\n";

// Read JSON file
$jsonFile = __DIR__ . '/../database/mock_pizzas.json';
if (!file_exists($jsonFile)) {
    die("Error: JSON file not found at $jsonFile\n");
}

$jsonData = file_get_contents($jsonFile);
$data = json_decode($jsonData, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    die("Error: Invalid JSON - " . json_last_error_msg() . "\n");
}

// Clear existing data
echo "Clearing existing data...\n";
try {
    $conn->query('DELETE FROM "IOrders"');
    $conn->query("DELETE FROM receipt");
    $conn->query("DELETE FROM food");
    $conn->query("DELETE FROM size");
    $conn->query("DELETE FROM type");
    $conn->query('DELETE FROM "user"');
    echo "✓ Cleared all tables\n\n";
} catch (Exception $e) {
    echo "✗ Error clearing tables: " . $e->getMessage() . "\n\n";
}

// Import Sizes
echo "Importing sizes...\n";
$sizeCount = 0;
foreach ($data['sizes'] as $size) {
    try {
        $result = $conn->query("INSERT INTO size (s_name, s_price) VALUES ('{$size['name']}', {$size['price']})");
        $sizeCount++;
        echo "✓ Added: {$size['name']} (+฿{$size['price']})\n";
    } catch (Exception $e) {
        echo "✗ Error: " . $e->getMessage() . "\n";
    }
}
echo "Total sizes imported: $sizeCount\n\n";

// Import Types
echo "Importing crust types...\n";
$typeCount = 0;
foreach ($data['types'] as $type) {
    try {
        $result = $conn->query("INSERT INTO type (t_name, t_price) VALUES ('{$type['name']}', {$type['price']})");
        $typeCount++;
        echo "✓ Added: {$type['name']} (+฿{$type['price']})\n";
    } catch (Exception $e) {
        echo "✗ Error: " . $e->getMessage() . "\n";
    }
}
echo "Total types imported: $typeCount\n\n";

// Import Pizzas
echo "Importing pizzas...\n";
$pizzaCount = 0;

// เพิ่มคอลัมน์ stock ถ้ายังไม่มี
try {
    $conn->query("ALTER TABLE food ADD COLUMN IF NOT EXISTS stock INTEGER DEFAULT 0");
    echo "✓ Ensured stock column exists\n";
} catch (Exception $e) {
    // Column อาจมีอยู่แล้ว
}

foreach ($data['pizzas'] as $pizza) {
    try {
        $name = addslashes($pizza['name']);
        $picture = addslashes($pizza['picture']);
        $description = addslashes($pizza['description']);
        $stock = isset($pizza['stock']) ? intval($pizza['stock']) : 0;
        
        $result = $conn->query("INSERT INTO food (name, price, picture, description, stock) VALUES ('{$name}', {$pizza['price']}, '{$picture}', '{$description}', {$stock})");
        $pizzaCount++;
        echo "✓ Added: {$pizza['name']} (฿{$pizza['price']}) - {$stock} ชิ้น\n";
    } catch (Exception $e) {
        echo "✗ Error: " . $e->getMessage() . "\n";
    }
}
echo "Total pizzas imported: $pizzaCount\n\n";

// Import Users
echo "Importing users...\n";
$userCount = 0;
foreach ($data['users'] as $user) {
    try {
        // Hash password
        $hashedPassword = password_hash($user['password'], PASSWORD_DEFAULT);
        $email = addslashes($user['email']);
        $name = addslashes($user['name']);
        $phone = addslashes($user['phone']);
        $address = addslashes($user['address']);
        
        $result = $conn->query('INSERT INTO "user" (email, password, type, name, phone, address) VALUES (\'' . $email . '\', \'' . $hashedPassword . '\', \'' . $user['type'] . '\', \'' . $name . '\', \'' . $phone . '\', \'' . $address . '\')');
        $userCount++;
        echo "✓ Added: {$user['name']} ({$user['email']}) - {$user['type']}\n";
    } catch (Exception $e) {
        echo "✗ Error: " . $e->getMessage() . "\n";
    }
}
echo "Total users imported: $userCount\n\n";

echo "=== Import Complete! ===\n\n";
echo "Summary:\n";
echo "- Pizzas: $pizzaCount\n";
echo "- Sizes: $sizeCount\n";
echo "- Crust Types: $typeCount\n";
echo "- Users: $userCount\n\n";

echo "Login Credentials (password: 123456):\n";
foreach ($data['users'] as $user) {
    echo "- {$user['type']}: {$user['email']}\n";
}
echo "\n";
?>
