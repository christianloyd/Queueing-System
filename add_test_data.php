<?php
// Add test data for today
session_start();
define('QMS_ACCESS', true);
require_once 'config/db.php';

try {
    $db = getDB();
    echo "<h2>Adding Test Data for Today</h2>";

    // Clear existing test data for today (if any)
    $stmt = $db->prepare("DELETE FROM visitors WHERE DATE(created_at) = CURDATE() AND ticket_number LIKE 'TEST%'");
    $stmt->execute();
    echo "<p>✓ Cleared existing test data</p>";

    // Add test visitors for examination (today) - demonstrating proper queue flow
    $testVisitors = [
        [
            'ticket_number' => 'E001',
            'full_name' => 'Maria Santos',
            'email' => 'maria.santos@email.com',
            'phone' => '+63-912-345-6789',
            'address' => '123 Rizal St, Manila',
            'profession' => 'Civil Engineer',
            'company' => 'BuildCorp Inc.',
            'service_type' => 'examination',
            'service_name' => 'Application for Examination',
            'queue_position' => 1,
            'status' => 'serving'  // Currently being served
        ],
        [
            'ticket_number' => 'E002',
            'full_name' => 'Juan Dela Cruz',
            'email' => 'juan.delacruz@email.com',
            'phone' => '+63-922-345-6789',
            'address' => '456 Bonifacio Ave, Quezon City',
            'profession' => 'Electrical Engineer',
            'company' => 'PowerTech Solutions',
            'service_type' => 'examination',
            'service_name' => 'Application for Examination',
            'queue_position' => 2,
            'status' => 'waiting'  // Next in line
        ],
        [
            'ticket_number' => 'E003',
            'full_name' => 'Ana Rodriguez',
            'email' => 'ana.rodriguez@email.com',
            'phone' => '+63-932-345-6789',
            'address' => '789 Makati Ave, Makati City',
            'profession' => 'Architect',
            'company' => 'Design Studio',
            'service_type' => 'examination',
            'service_name' => 'Application for Examination',
            'queue_position' => 3,
            'status' => 'waiting'  // After that
        ],
        [
            'ticket_number' => 'E004',
            'full_name' => 'Carlos Mendoza',
            'email' => 'carlos.mendoza@email.com',
            'phone' => '+63-942-345-6789',
            'address' => '321 Taguig Blvd, Taguig City',
            'profession' => 'Mechanical Engineer',
            'company' => 'MechCorp Ltd.',
            'service_type' => 'examination',
            'service_name' => 'Application for Examination',
            'queue_position' => 4,
            'status' => 'waiting'
        ],
        [
            'ticket_number' => 'E005',
            'full_name' => 'Lisa Garcia',
            'email' => 'lisa.garcia@email.com',
            'phone' => '+63-952-345-6789',
            'address' => '555 Pasig Blvd, Pasig City',
            'profession' => 'Chemical Engineer',
            'company' => 'ChemCorp Industries',
            'service_type' => 'examination',
            'service_name' => 'Application for Examination',
            'queue_position' => 5,
            'status' => 'waiting'
        ]
    ];

    // Insert test data
    $stmt = $db->prepare("
        INSERT INTO visitors (
            ticket_number, full_name, email, phone, address, profession, company,
            service_type, service_name, queue_position, status, estimated_wait_time, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 15, NOW())
    ");

    foreach ($testVisitors as $visitor) {
        $stmt->execute([
            $visitor['ticket_number'],
            $visitor['full_name'],
            $visitor['email'],
            $visitor['phone'],
            $visitor['address'],
            $visitor['profession'],
            $visitor['company'],
            $visitor['service_type'],
            $visitor['service_name'],
            $visitor['queue_position'],
            $visitor['status']
        ]);
    }

    echo "<p style='color: green;'>✓ Added " . count($testVisitors) . " test visitors for examination queue</p>";
    echo "<p><strong>Queue Setup:</strong> Maria Santos (Queue #1) is currently being served, Juan Dela Cruz (Queue #2) is next in line</p>";

    // Update daily counter for examination
    $stmt = $db->prepare("
        INSERT INTO daily_ticket_counters (service_type, counter_date, last_number)
        VALUES ('examination', CURDATE(), 5)
        ON DUPLICATE KEY UPDATE last_number = 5
    ");
    $stmt->execute();

    echo "<p style='color: green;'>✓ Updated daily ticket counter</p>";

    // Show summary
    $stmt = $db->query("
        SELECT COUNT(*) as total,
               COUNT(CASE WHEN status = 'waiting' THEN 1 END) as waiting,
               COUNT(CASE WHEN status = 'serving' THEN 1 END) as serving
        FROM visitors
        WHERE service_type = 'examination'
        AND DATE(created_at) = CURDATE()
    ");
    $summary = $stmt->fetch();

    echo "<h3>Summary:</h3>";
    echo "<p>Total examination visitors today: <strong>{$summary['total']}</strong></p>";
    echo "<p>Waiting: <strong>{$summary['waiting']}</strong></p>";
    echo "<p>Serving: <strong>{$summary['serving']}</strong></p>";

    // Add test visitors for renewal (today) - demonstrating proper queue flow
    $renewalVisitors = [
        [
            'ticket_number' => 'R001',
            'full_name' => 'Robert Martinez',
            'email' => 'robert.martinez@email.com',
            'phone' => '+63-913-456-7890',
            'address' => '234 Quezon Ave, Quezon City',
            'profession' => 'Registered Nurse',
            'company' => 'Metro Hospital',
            'service_type' => 'renewal',
            'service_name' => 'License Renewal',
            'queue_position' => 1,
            'status' => 'waiting'  // First in line
        ],
        [
            'ticket_number' => 'R002',
            'full_name' => 'Sarah Johnson',
            'email' => 'sarah.johnson@email.com',
            'phone' => '+63-924-456-7890',
            'address' => '567 EDSA, Mandaluyong',
            'profession' => 'Civil Engineer',
            'company' => 'Construction Plus',
            'service_type' => 'renewal',
            'service_name' => 'License Renewal',
            'queue_position' => 2,
            'status' => 'waiting'
        ],
        [
            'ticket_number' => 'R003',
            'full_name' => 'Michael Chen',
            'email' => 'michael.chen@email.com',
            'phone' => '+63-935-456-7890',
            'address' => '890 Ortigas Ave, Pasig',
            'profession' => 'Accountant',
            'company' => 'Finance Corp',
            'service_type' => 'renewal',
            'service_name' => 'License Renewal',
            'queue_position' => 3,
            'status' => 'waiting'
        ]
    ];

    // Insert renewal test data
    foreach ($renewalVisitors as $visitor) {
        $stmt->execute([
            $visitor['ticket_number'],
            $visitor['full_name'],
            $visitor['email'],
            $visitor['phone'],
            $visitor['address'],
            $visitor['profession'],
            $visitor['company'],
            $visitor['service_type'],
            $visitor['service_name'],
            $visitor['queue_position'],
            $visitor['status']
        ]);
    }

    echo "<p style='color: green;'>✓ Added " . count($renewalVisitors) . " test visitors for renewal queue</p>";

    // Update daily counter for renewal
    $stmt = $db->prepare("
        INSERT INTO daily_ticket_counters (service_type, counter_date, last_number)
        VALUES ('renewal', CURDATE(), 3)
        ON DUPLICATE KEY UPDATE last_number = 3
    ");
    $stmt->execute();

    // Add test visitors for registration (today) - demonstrating proper queue flow
    $registrationVisitors = [
        [
            'ticket_number' => 'N001',
            'full_name' => 'Patricia Lee',
            'email' => 'patricia.lee@email.com',
            'phone' => '+63-915-567-8901',
            'address' => '345 Ayala Ave, Makati City',
            'profession' => 'Physical Therapist',
            'company' => 'Rehab Center Plus',
            'service_type' => 'registration',
            'service_name' => 'Initial Registration of New Profession',
            'queue_position' => 1,
            'status' => 'waiting'
        ],
        [
            'ticket_number' => 'N002',
            'full_name' => 'David Wong',
            'email' => 'david.wong@email.com',
            'phone' => '+63-926-567-8901',
            'address' => '678 Shaw Blvd, Mandaluyong',
            'profession' => 'Nutritionist',
            'company' => 'Health First Clinic',
            'service_type' => 'registration',
            'service_name' => 'Initial Registration of New Profession',
            'queue_position' => 2,
            'status' => 'waiting'
        ]
    ];

    // Insert registration test data
    foreach ($registrationVisitors as $visitor) {
        $stmt->execute([
            $visitor['ticket_number'],
            $visitor['full_name'],
            $visitor['email'],
            $visitor['phone'],
            $visitor['address'],
            $visitor['profession'],
            $visitor['company'],
            $visitor['service_type'],
            $visitor['service_name'],
            $visitor['queue_position'],
            $visitor['status']
        ]);
    }

    echo "<p style='color: green;'>✓ Added " . count($registrationVisitors) . " test visitors for registration queue</p>";

    // Update daily counter for registration
    $stmt = $db->prepare("
        INSERT INTO daily_ticket_counters (service_type, counter_date, last_number)
        VALUES ('registration', CURDATE(), 2)
        ON DUPLICATE KEY UPDATE last_number = 2
    ");
    $stmt->execute();

    // Add test visitors for certificate (today) - demonstrating proper queue flow
    $certificateVisitors = [
        [
            'ticket_number' => 'C001',
            'full_name' => 'Jennifer Tan',
            'email' => 'jennifer.tan@email.com',
            'phone' => '+63-917-678-9012',
            'address' => '901 BGC, Taguig City',
            'profession' => 'Pharmacist',
            'company' => 'Mercury Drug',
            'service_type' => 'certificate',
            'service_name' => 'Certificate & Authentication of Documents',
            'queue_position' => 1,
            'status' => 'serving'  // Currently being served
        ],
        [
            'ticket_number' => 'C002',
            'full_name' => 'Mark Rivera',
            'email' => 'mark.rivera@email.com',
            'phone' => '+63-928-678-9012',
            'address' => '432 Alabang, Muntinlupa',
            'profession' => 'Veterinarian',
            'company' => 'Animal Care Clinic',
            'service_type' => 'certificate',
            'service_name' => 'Certificate & Authentication of Documents',
            'queue_position' => 2,
            'status' => 'waiting'  // Next in line
        ],
        [
            'ticket_number' => 'C003',
            'full_name' => 'Sofia Reyes',
            'email' => 'sofia.reyes@email.com',
            'phone' => '+63-939-678-9012',
            'address' => '765 Eastwood, Quezon City',
            'profession' => 'Dentist',
            'company' => 'Smile Dental Center',
            'service_type' => 'certificate',
            'service_name' => 'Certificate & Authentication of Documents',
            'queue_position' => 3,
            'status' => 'waiting'
        ]
    ];

    // Insert certificate test data
    foreach ($certificateVisitors as $visitor) {
        $stmt->execute([
            $visitor['ticket_number'],
            $visitor['full_name'],
            $visitor['email'],
            $visitor['phone'],
            $visitor['address'],
            $visitor['profession'],
            $visitor['company'],
            $visitor['service_type'],
            $visitor['service_name'],
            $visitor['queue_position'],
            $visitor['status']
        ]);
    }

    echo "<p style='color: green;'>✓ Added " . count($certificateVisitors) . " test visitors for certificate queue</p>";

    // Update daily counter for certificate
    $stmt = $db->prepare("
        INSERT INTO daily_ticket_counters (service_type, counter_date, last_number)
        VALUES ('certificate', CURDATE(), 3)
        ON DUPLICATE KEY UPDATE last_number = 3
    ");
    $stmt->execute();

    echo "<p style='color: blue;'>✓ Test data added successfully! You can now test all queue functions.</p>";
    echo "<h3>Dashboard Links:</h3>";
    echo "<p><a href='Staff_A/dashboard_a.php'>→ Staff A Dashboard (Application for Examination)</a></p>";
    echo "<p><a href='Staff_B/dashboard_b.php'>→ Staff B Dashboard (License Renewal)</a></p>";
    echo "<p><a href='Staff_C/dashboard_c.php'>→ Staff C Dashboard (Initial Registration)</a></p>";
    echo "<p><a href='Staff_D/dashboard_d.php'>→ Staff D Dashboard (Certificate & Authentication)</a></p>";
    echo "<p><a href='display/queue_monitor.php'>→ Queue Monitor Display</a></p>";
    echo "<p><a href='debug_queue.php'>→ Debug Queue Functions</a></p>";

} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error adding test data: " . $e->getMessage() . "</p>";
}
?>