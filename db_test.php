<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "Test started<br>";

require_once __DIR__ . '/core/core.php';

echo "Core loaded successfully<br>";

$db = new Database();

echo "Database connection successful!";