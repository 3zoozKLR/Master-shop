<?php
// config/config.php

// Start session for login + language (must be first)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load config array from .env.php
$config = include __DIR__ . '/.env.php';

// Database connection (edit these to match your MySQL / HeidiSQL settings)
$dbHost = 'localhost';
$dbName = 'shop_db';
$dbUser = 'root';
$dbPass = '';

$dsn = "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (PDOException $e) {
    die('DB connection failed: ' . $e->getMessage());
}
