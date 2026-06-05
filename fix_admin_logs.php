<?php
/**
 * One-time script to create the missing admin_logs table.
 * Delete this file after running it.
 */
require_once __DIR__ . '/config/db.php';

try {
    $pdo = getDB();

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `admin_logs` (
            `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            `admin_id` int(10) UNSIGNED NOT NULL,
            `action` varchar(120) NOT NULL,
            `target_type` varchar(60) DEFAULT NULL,
            `target_id` int(10) UNSIGNED DEFAULT NULL,
            `details` text DEFAULT NULL,
            `ip_address` varchar(45) DEFAULT NULL,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_admin` (`admin_id`),
            KEY `idx_created` (`created_at`),
            CONSTRAINT `admin_logs_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    echo json_encode([
        'status'  => 'success',
        'message' => 'admin_logs table created successfully!',
    ], JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    echo json_encode([
        'status'  => 'error',
        'message' => $e->getMessage(),
    ], JSON_PRETTY_PRINT);
}
