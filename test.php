<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>PHP Version: " . phpversion() . "</h2>";

// Test 1: PDO available?
if (extension_loaded('pdo')) {
    echo "<p style='color:green'>✓ PDO loaded</p>";
} else {
    echo "<p style='color:red'>✗ PDO NOT loaded</p>";
}

if (extension_loaded('pdo_mysql')) {
    echo "<p style='color:green'>✓ PDO MySQL loaded</p>";
} else {
    echo "<p style='color:red'>✗ PDO MySQL NOT loaded</p>";
}

// Test 2: DB connection
$host   = "sql205.infinityfree.com";
$dbname = "if0_38069225_magaza_rapor_db";
$user   = "if0_38069225";
$pass   = "BSweCvlos2opcpS";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET NAMES utf8mb4");
    echo "<p style='color:green'>✓ Database connected OK</p>";
} catch (PDOException $e) {
    echo "<p style='color:red'>✗ DB Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Test 3: Short tags / syntax
echo "<p style='color:green'>✓ PHP syntax OK</p>";

// Test 4: Array syntax
$arr = array('a' => 1, 'b' => 2);
echo "<p style='color:green'>✓ Array syntax OK</p>";

// Test 5: Can we create a table?
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `test_sfbb` (`id` INT AUTO_INCREMENT PRIMARY KEY, `val` VARCHAR(50)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "<p style='color:green'>✓ Can create tables</p>";
    $pdo->exec("DROP TABLE IF EXISTS `test_sfbb`");
} catch (PDOException $e) {
    echo "<p style='color:red'>✗ Cannot create table: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr><p>All tests done.</p>";
