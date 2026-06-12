<?php
// php/test_db.php
require_once 'config.php';

if (isset($conn) && !$conn->connect_error) {
    echo "<h1>🎉 Success!</h1>";
    echo "<p>Your UBuddy website successfully connected to the <strong>" . DB_NAME . "</strong> database.</p>";
} else {
    echo "<h1>❌ Connection Failed</h1>";
}
?>