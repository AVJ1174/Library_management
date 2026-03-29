<?php
/**
 * db.php
 * Database connection using MySQLi
 * Update the password before running.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '3Roses@3'); // <-- Replace with your MySQL password
define('DB_NAME', 'library_db');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
