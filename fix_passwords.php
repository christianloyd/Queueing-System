<?php
/**
 * Fix Password Hashes Script
 * Run this after importing the database schema
 * Default password for all accounts: prc2024
 */

// Database configuration
$host = 'localhost';
$dbname = 'queue_management_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Default password for all accounts
    $defaultPassword = 'prc2024';
    $hashedPassword = password_hash($defaultPassword, PASSWORD_DEFAULT);

    // Update all users with temporary password hashes
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE password_hash = 'TEMP_HASH_TO_BE_UPDATED'");
    $stmt->execute([$hashedPassword]);

    $affectedRows = $stmt->rowCount();

    echo "Password fix completed successfully!\n";
    echo "Updated $affectedRows user accounts.\n";
    echo "Default password for all accounts: $defaultPassword\n";
    echo "\nUser accounts:\n";
    echo "- admin / admin@prc.gov.ph\n";
    echo "- staff_a / staff.examination@prc.gov.ph\n";
    echo "- staff_b / staff.renewal@prc.gov.ph\n";
    echo "- staff_c / staff.registration@prc.gov.ph\n";
    echo "- staff_d / staff.certificate@prc.gov.ph\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>