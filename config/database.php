<?php
// Database connection settings
$host = "localhost"; // Your database host
$dbname = "phpblog"; // Your database name
$username = "root"; // Your database username
$password = ""; // Your database password (usually empty for localhost)
try {
  // Create PDO connection
  $pdo = new PDO(
    "mysql:host=$host;dbname=$dbname",
    $username,
    $password
  );
  // Set error mode to throw exceptions
  $pdo->setAttribute(
    PDO::ATTR_ERRMODE,
    PDO::ERRMODE_EXCEPTION
  );
  // Set character encoding to UTF8
  $pdo->exec("SET NAMES utf8");
  // Optional: Uncomment to test connection
  // echo "Connected successfully!";
} catch (PDOException $e) {
  // If connection fails, show error
  die("Connection failed: " . $e->getMessage());
}
