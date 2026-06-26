<?php
// config/database.php

// ── Session first, before anything else ──────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
mb_internal_encoding('UTF-8');

// ── Detect environment ────────────────────────────
$is_local = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1']);

// ── Database credentials ──────────────────────────
if ($is_local) {
    $db_host = 'localhost';
    $db_name = 'hotel_food';
    $db_user = 'root';
    $db_pass = '';
} else {
    // InfinityFree / production
    $db_host = 'sql111.infinityfree.com';
    $db_name = 'if0_41692352_hotel_food';
    $db_user = 'if0_41692352';
    $db_pass = 'uAu7eNF9LmcORO';
}

// ── Chapa keys ────────────────────────────────────
if (!defined('CHAPA_SECRET_KEY')) {
    define('CHAPA_SECRET_KEY', 'CHASECK_TEST-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
    define('CHAPA_PUBLIC_KEY',  'CHAPUBK_TEST-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
    define('CHAPA_API_URL',     'https://api.chapa.co/v1');
}

// ── PDO connection ────────────────────────────────
try {
    $pdo = new PDO(
        "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("Database Connection failed: " . $e->getMessage());
}

// ── Paths ─────────────────────────────────────────
if (!defined('UPLOAD_DIR')) {
    define('UPLOAD_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);
}

// ── Base URL ──────────────────────────────────────
if (!defined('BASE_URL')) {
    if ($is_local) {
        define('BASE_URL', 'http://localhost/hotel_food_order');
    } else {
        define('BASE_URL', 'https://foodordering.wuaze.com');
    }
}

// ── Language ──────────────────────────────────────
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = ($_GET['lang'] === 'am') ? 'am' : 'en';
}
$current_lang = $_SESSION['lang'] ?? 'en';

$lang_file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'lang' . DIRECTORY_SEPARATOR . $current_lang . '.php';
if (file_exists($lang_file)) {
    require_once $lang_file;
} else {
    $lang = [];
}
