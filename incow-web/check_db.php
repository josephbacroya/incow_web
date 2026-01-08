<?php
require_once 'config/database.php';
$database = new Database();
$conn = $database->getConnection();

function showColumns($conn, $table) {
    echo "<h3>Table: $table</h3>";
    try {
        $stmt = $conn->prepare("DESCRIBE $table");
        $stmt->execute();
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr style='background: #eee;'><th>Field</th><th>Type</th></tr>";
        foreach ($columns as $col) {
            echo "<tr><td><strong>" . $col['Field'] . "</strong></td><td>" . $col['Type'] . "</td></tr>";
        }
        echo "</table>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>Table not found or error: " . $e->getMessage() . "</p>";
    }
    echo "<hr>";
}

echo "<h1>Database Inspector</h1>";
if ($conn) {
    showColumns($conn, 'users');
    showColumns($conn, 'tbl_users');
    showColumns($conn, 'tbl_staff');
} else {
    echo "Database connection failed.";
}
?>