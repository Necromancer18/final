<?php

$host = "localhost";      // Server (XAMPP uses localhost)
$dbname = "login_system"; // Your database name
$user = "root";           // Default XAMPP username
$pass = "";               // Default XAMPP password is empty

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

?>
