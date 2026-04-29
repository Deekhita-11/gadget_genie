<?php
$host = "localhost";
$user = "root";
$pass = "";

// Connect without selecting a database first
$conn = mysqli_connect($host, $user, $pass);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Create Database
$sql = "CREATE DATABASE IF NOT EXISTS stranger_gadgets";
if (mysqli_query($conn, $sql)) {
    echo "<div style='color:lime;'>Database 'stranger_gadgets' created successfully or already exists.</div>";
} else {
    die("<div style='color:red;'>Error creating database: " . mysqli_error($conn) . "</div>");
}

mysqli_select_db($conn, "stranger_gadgets");

// Create Users Table
$sql_table = "CREATE TABLE IF NOT EXISTS users (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql_table)) {
    echo "<div style='color:lime;'>Table 'users' created successfully or already exists.</div>";
    echo "<h3><a href='register.php' style='color:#ff0a16; text-decoration:none;'>Click here to proceed to standard Registration</a></h3>";
} else {
    echo "<div style='color:red;'>Error creating table: " . mysqli_error($conn) . "</div>";
}

mysqli_close($conn);
?>
