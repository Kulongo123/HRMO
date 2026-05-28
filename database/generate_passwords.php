<?php
/**
 * Password Setup Script
 * Generates bcrypt hashes and updates the users table directly.
 *
 * Usage (run AFTER importing schema.sql and seed.sql):
 *   php database/generate_passwords.php
 *
 * This script connects to the database and sets the correct passwords.
 */

define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/app/Database.php';

$accounts = [
    ['username' => 'admin', 'password' => 'admin123'],
    ['username' => 'staff', 'password' => 'staff123'],
];

echo "Setting up user passwords...\n\n";

foreach ($accounts as $acc) {
    $hash = password_hash($acc['password'], PASSWORD_BCRYPT, ['cost' => 12]);
    $rows = Database::execute(
        'UPDATE users SET password = ? WHERE username = ?',
        [$hash, $acc['username']]
    );
    if ($rows > 0) {
        echo "✓ Password set for '{$acc['username']}' (password: {$acc['password']})\n";
    } else {
        echo "✗ User '{$acc['username']}' not found — make sure seed.sql was imported first.\n";
    }
}

echo "\nDone. You can now log in at: " . APP_URL . "/login.php\n";
echo "  admin / admin123  (hr_admin)\n";
echo "  staff / staff123  (hr_staff)\n";
echo "\nChange these passwords before any real deployment.\n";
