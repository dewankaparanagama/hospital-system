<?php
/**
 * testdb.php — DATABASE CONNECTION TEST
 *
 * ⚠️  WARNING: THIS FILE MUST BE DELETED BEFORE GOING LIVE.
 * Leaving this file on a production server publicly exposes
 * whether your database is reachable, which is a security risk.
 *
 * Usage: Access this file only in your LOCAL development environment.
 */

// FIX: Block access entirely if not running on localhost
$allowed_hosts = ['127.0.0.1', '::1', 'localhost'];
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', $allowed_hosts, true)) {
    http_response_code(403);
    die("Access denied. This file is for local development only.");
}

require_once __DIR__ . "/config/database.php";

if ($conn && !$conn->connect_error) {
    echo "<p style='color:green; font-family:sans-serif;'>✅ Database connected successfully.</p>";
    echo "<p style='color:orange; font-family:sans-serif;'><strong>Remember:</strong> Delete this file before deploying to production!</p>";
} else {
    echo "<p style='color:red; font-family:sans-serif;'>❌ Connection failed: " . htmlspecialchars($conn->connect_error) . "</p>";
}
?>
