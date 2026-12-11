<?php
// Starts the session so pages and form handlers can share the signed-in user's state.
session_start();

// Database connection settings for the local Bakery database.
$host = "localhost";
$user = "root";
$password = "";
$dbname = "bakery";
$dsn = "mysql:host={$host};dbname={$dbname}";
// Creates the shared PDO connection and sets the database session's time zone.
$pdo = new PDO($dsn, $user, $password);
$pdo->exec("SET time_zone = '+08:00'");

?>
