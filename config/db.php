<?php
// config/db.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $conn = new PDO(
        "mysql:host=localhost;dbname=quiz_system",
        "root",
        ""
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection error: " . $e->getMessage());
}
?>