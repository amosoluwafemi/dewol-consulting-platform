<?php

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'dewol_db');

// Create Connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check Connection
if ($conn->connect_error) {
    die("
        <div style='
            font-family: Arial, sans-serif;
            background: #ff4444;
            color: white;
            padding: 20px;
            margin: 20px;
            border-radius: 8px;
        '>
            <strong>Database Connection Failed:</strong> " . $conn->connect_error . "
        </div>
    ");
}

    // Set character set to utf8mb4
    $conn->set_charset("utf8mb4");

    // Define Site Settings
    define('SITE_NAME', 'Dewol Consulting Limited');
    define('SITE_URL', 'http://localhost/dewol');
    define('SITE_EMAIL', 'info@dewolconsulting.com');
    // Global WhatsApp number formatter
    function formatWA($number) {
        if(empty($number)) return '';
        $number = trim($number);
        $number = preg_replace('/[\s\-\(\)]+/', '', $number); // remove spaces, dashes, brackets
        $number = ltrim($number, '+');                         // remove leading +

        // Already has country code 234
        if(substr($number, 0, 3) === '234') return $number;

        // Starts with 0 — Nigerian local format
        if(substr($number, 0, 1) === '0') return '234' . substr($number, 1);

        // Already international without +
        return $number;
    }
?>