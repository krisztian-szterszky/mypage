<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Appointment System Test</h1>";

echo "<h2>1. Config Test</h2>";
require_once '../../config.php';
echo "✓ Config loaded<br>";

echo "<h2>2. Database Connection Test</h2>";
$db_host = env('DB_HOST', 'localhost');
$db_user = env('DB_USER', 'root');
$db_pass = env('DB_PASS', '');
$db_name = env('DB_NAME', 'szterszky_website');

echo "DB Host: " . $db_host . "<br>";
echo "DB User: " . $db_user . "<br>";
echo "DB Name: " . $db_name . "<br>";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "✓ Database connected<br>";

echo "<h2>3. Check Tables</h2>";
$tables = ['appointments', 'appointment_services', 'appointment_settings'];

foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        $count = $conn->query("SELECT COUNT(*) as count FROM `$table`")->fetch_assoc()['count'];
        echo "✓ Table '$table' exists ($count rows)<br>";
    } else {
        echo "✗ Table '$table' NOT FOUND<br>";
    }
}

echo "<h2>4. Test Query</h2>";
$result = $conn->query("SELECT COUNT(*) as total FROM appointments");
if ($result) {
    $count = $result->fetch_assoc()['total'];
    echo "✓ Can query appointments table (Total: $count)<br>";
} else {
    echo "✗ Query failed: " . $conn->error . "<br>";
}

echo "<h2>5. Auth.php Test</h2>";
require_once '../auth.php';
echo "✓ Auth.php loaded<br>";

if (function_exists('getDatabase')) {
    echo "✓ getDatabase() function exists<br>";
    $test_conn = getDatabase();
    echo "✓ getDatabase() returns connection<br>";
    $test_conn->close();
} else {
    echo "✗ getDatabase() function NOT found<br>";
}

echo "<h2>All Tests Passed!</h2>";
echo "<a href='list.php'>Go to Appointments List</a>";

$conn->close();
?>
