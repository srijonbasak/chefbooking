<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "cooking_platform";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Set charset to ensure proper encoding
$conn->set_charset("utf8mb4");
?> 