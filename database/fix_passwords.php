<?php
// Fix Password Hashes for PRC Staff Login
// This script generates proper password hashes and updates the database

// Direct database connection (standalone script)
$host = 'localhost';
$dbname = 'queue_management_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Password to hash
$password = 'prc2024';

// Generate proper password hash
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>PRC Queue Management - Password Fix</h2>";
echo "<p>Generating proper password hashes for staff authentication...</p>";

echo "<h3>Generated Hash:</h3>";
echo "<code style='background: #f4f4f4; padding: 10px; display: block; margin: 10px 0;'>";
echo htmlspecialchars($hashed_password);
echo "</code>";

try {
    // Update all staff passwords with the correct hash
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE username IN ('admin', 'staff_a', 'staff_b', 'staff_c', 'staff_d')");
    $result = $stmt->execute([$hashed_password]);

    if ($result) {
        echo "<div style='background: #d4edda; color: #155724; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 20px 0;'>";
        echo "<strong>✅ SUCCESS:</strong> Password hashes updated successfully!";
        echo "</div>";

        // Test the passwords
        echo "<h3>Testing Authentication:</h3>";

        $test_users = ['admin', 'staff_a', 'staff_b', 'staff_c', 'staff_d'];

        foreach ($test_users as $username) {
            $stmt = $pdo->prepare("SELECT username, password_hash FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {
                echo "<p style='color: green;'>✅ <strong>$username</strong> - Authentication WORKING</p>";
            } else {
                echo "<p style='color: red;'>❌ <strong>$username</strong> - Authentication FAILED</p>";
            }
        }

    } else {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 20px 0;'>";
        echo "<strong>❌ ERROR:</strong> Failed to update password hashes";
        echo "</div>";
    }

} catch (PDOException $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 20px 0;'>";
    echo "<strong>❌ DATABASE ERROR:</strong> " . htmlspecialchars($e->getMessage());
    echo "</div>";
}

echo "<h3>Staff Credentials (Updated):</h3>";
echo "<table style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
echo "<tr style='background: #f8f9fa;'>";
echo "<th style='border: 1px solid #dee2e6; padding: 12px; text-align: left;'>Username</th>";
echo "<th style='border: 1px solid #dee2e6; padding: 12px; text-align: left;'>Password</th>";
echo "<th style='border: 1px solid #dee2e6; padding: 12px; text-align: left;'>Role</th>";
echo "<th style='border: 1px solid #dee2e6; padding: 12px; text-align: left;'>Service</th>";
echo "</tr>";

$credentials = [
    ['admin', 'prc2024', 'Administrator', 'Full System Access'],
    ['staff_a', 'prc2024', 'Staff A', 'Application for Examination'],
    ['staff_b', 'prc2024', 'Staff B', 'License Renewal'],
    ['staff_c', 'prc2024', 'Staff C', 'Initial Registration'],
    ['staff_d', 'prc2024', 'Staff D', 'Certificate & Authentication']
];

foreach ($credentials as $cred) {
    echo "<tr>";
    echo "<td style='border: 1px solid #dee2e6; padding: 12px;'><strong>{$cred[0]}</strong></td>";
    echo "<td style='border: 1px solid #dee2e6; padding: 12px; font-family: monospace;'>{$cred[1]}</td>";
    echo "<td style='border: 1px solid #dee2e6; padding: 12px;'>{$cred[2]}</td>";
    echo "<td style='border: 1px solid #dee2e6; padding: 12px;'>{$cred[3]}</td>";
    echo "</tr>";
}
echo "</table>";

echo "<div style='background: #cce7ff; color: #004085; padding: 15px; border: 1px solid #b6d4fe; border-radius: 5px; margin: 20px 0;'>";
echo "<strong>📝 NOTE:</strong> You can now test login at: <a href='../Staff_A/login.php'>Staff A Login</a>";
echo "</div>";

echo "<p><em>This script can be deleted after fixing the passwords.</em></p>";
?>

<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    max-width: 800px;
    margin: 20px auto;
    padding: 20px;
    background: #f8f9fa;
}

h2 {
    color: #2196F3;
    border-bottom: 2px solid #4FC3F7;
    padding-bottom: 10px;
}

h3 {
    color: #333;
    margin-top: 30px;
}
</style>