<?php
session_start();

$host = "localhost";
$user = "root";
$password = '';
$db_name = "inventorymanagement";

$con = mysqli_connect($host, $user, $password, $db_name);
if (mysqli_connect_errno()) {
    die("Failed to connect with MySQL: " . mysqli_connect_error());
}

// Check if product table has created_at column, if not add it
$check_column = mysqli_query($con, "SHOW COLUMNS FROM product LIKE 'created_at'");
if(mysqli_num_rows($check_column) == 0) {
    mysqli_query($con, "ALTER TABLE product ADD created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
}
?>