<?php
// reset_admin.php - Run this ONCE to fix the admin password, then DELETE it
require_once 'config/database.php';

$username = 'admin';
$password = 'password123';
$hash = password_hash($password, PASSWORD_DEFAULT);

// Delete existing admin and re-insert with fresh hash
$pdo->prepare("DELETE FROM admin_users WHERE username = ?")->execute([$username]);
$pdo->prepare("INSERT INTO admin_users (username, password) VALUES (?, ?)")->execute([$username, $hash]);

echo "<h2 style='font-family:sans-serif;color:green;'>Admin reset successfully!</h2>";
echo "<p style='font-family:sans-serif;'>Username: <strong>admin</strong><br>Password: <strong>password123</strong></p>";
echo "<p style='font-family:sans-serif;color:red;'><strong>DELETE this file immediately after use!</strong></p>";
echo "<p>Hash generated: " . htmlspecialchars($hash) . "</p>";
?>
