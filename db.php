<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "smart_gadget_db";

// First connect without DB to ensure DB exists
$conn = mysqli_connect($host, $user, $pass);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$sql = "CREATE DATABASE IF NOT EXISTS `$dbname`";
mysqli_query($conn, $sql);
mysqli_select_db($conn, $dbname);

// Auto-initialize Users Table
$sql_table = "CREATE TABLE IF NOT EXISTS users (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
mysqli_query($conn, $sql_table);

// Auto-initialize Preferences Table (tracks user searches for analytics)
$sql_prefs = "CREATE TABLE IF NOT EXISTS preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) UNSIGNED NOT NULL,
    category VARCHAR(50),
    purpose VARCHAR(100),
    budget VARCHAR(50),
    performance VARCHAR(50),
    brand VARCHAR(100),
    searched_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
mysqli_query($conn, $sql_prefs);
?>
