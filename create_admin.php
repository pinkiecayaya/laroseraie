<?php
require_once 'config.php';

// Generate new password hash
$username = 'admin';
$password = 'admin123';
$email = 'admin@laroseraie.com';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Delete existing admin
$delete_sql = "DELETE FROM admin WHERE username = ?";
$delete_stmt = $conn->prepare($delete_sql);
$delete_stmt->bind_param("s", $username);
$delete_stmt->execute();
$delete_stmt->close();

// Insert new admin
$insert_sql = "INSERT INTO admin (username, password, email) VALUES (?, ?, ?)";
$insert_stmt = $conn->prepare($insert_sql);
$insert_stmt->bind_param("sss", $username, $hashed_password, $email);

if ($insert_stmt->execute()) {
    echo "<h2>✅ Admin created successfully!</h2>";
    echo "<p><strong>Username:</strong> admin</p>";
    echo "<p><strong>Password:</strong> admin123</p>";
    echo "<p><strong>Password Hash:</strong> " . $hashed_password . "</p>";
    echo "<hr>";
    echo "<p><strong>Now try to login at: <a href='admin/login.php'>admin/login.php</a></strong></p>";
} else {
    echo "<h2>❌ Error:</h2>";
    echo "<p>" . $insert_stmt->error . "</p>";
}

$insert_stmt->close();
$conn->close();
?>