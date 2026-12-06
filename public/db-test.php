<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../app/bootstrap.php';

echo "DATABASE CONNECTED SUCCESSFULLY!";
echo "<br>App Name: " . APP_NAME;
echo "<br>Base URL: " . BASE_URL;