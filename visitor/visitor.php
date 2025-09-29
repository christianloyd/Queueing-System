<?php
// Start session and include necessary files
session_start();
define('QMS_ACCESS', true);
require_once '../config/db.php';
require_once '../includes/visitor_functions.php';

$success = false;
$error = '';
$registrationData = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize input data
    $data = [
        'fullName' => trim($_POST['fullName'] ?? ''),
        'email' => filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL),
        'phone' => preg_replace('/[^0-9+()-]/', '', $_POST['phone'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'profession' => $_POST['profession'] ?? '',
        'company' => trim($_POST['company'] ?? ''),
        'service' => $_POST['service'] ?? ''
    ];
    
    // Validate required fields
    if (empty($data['fullName']) || !$data['email'] || empty($data['phone']) || 
        empty($data['profession']) || empty($data['service'])) {
        $error = 'Please fill in all required fields with valid information.';
    } else {
        // Register visitor
        $result = registerVisitor($data);
        
        if ($result['success']) {
            $success = true;
            $registrationData = $result;
        } else {
            $error = $result['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PRC - Visitor Registration</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            margin: 0;
            padding: 0;
            overflow: hidden;
            display: flex;
            align-items: center; /* Center vertically */
            justify-content: center; /* Center horizontally */
        }

        .container {
            width: 95vw; /* Use 95% of viewport width */
            height: 95vh; /* Use 95% of viewport height */
            max-width: 1400px; /* Maximum width for very large screens */
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .header {
            background: linear-gradient(135deg, #4FC3F7 0%, #81E6D9 100%);
            color: white;
            padding: 20px 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px; /* Space between logo and text */
            flex-shrink: 0;
        }
        
        .header-logo {
            flex-shrink: 0; /* Don't shrink logo */
        }
        
        .logo-img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid rgba(255,255,255,0.3);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        .header-text {
            text-align: left; /* Align text to left for better hierarchy */
        }
        
        .org-name {
            font-size: 0.9rem;
            font-weight: 400;
            opacity: 0.9;
            margin: 0 0 2px 0;
            letter-spacing: 2px;
        }

        .main-title {
            margin: 0;
            font-size: 1.8rem; /* Main title - bigger */
            font-weight: 600;
            line-height: 1.2;
        }

        .form-container {
            padding: 25px 60px; /* Reduced padding for no-scroll view */
            flex: 1; /* Fill remaining space */
            overflow: hidden; /* Prevent internal scrolling */
            display: flex;
            flex-direction: column;
        }
        
        .form-columns {
            display: grid;
            grid-template-columns: 1fr 1fr; /* Equal columns now */
            gap: 60px;
            align-items: start;
            flex: 1;
            min-height: 0;
        }
        
        .form-column-left {
            /* Personal and Professional Info */
        }
        
        .form-column-right {
            /* Service Selection and Submit Button */
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        

        .form-section {
            margin-bottom: 20px; /* Compact spacing */
        }

        .section-title {
            color: #333;
            font-size: 1.2rem; /* Slightly smaller for landscape */
            font-weight: 500;
            margin-bottom: 18px;
            padding-bottom: 8px;
            border-bottom: 2px solid #f0f0f0;
        }

        .form-group {
            margin-bottom: 18px; /* Compact spacing */
        }

        .form-label {
            display: block;
            color: #555;
            font-weight: 500;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px; /* Compact padding */
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #fafafa;
        }

        .form-control:focus {
            outline: none;
            border-color: #4FC3F7;
            background: white;
            box-shadow: 0 0 0 3px rgba(79, 195, 247, 0.1);
        }

        .form-select {
            width: 100%;
            padding: 12px 16px; /* Match compact form-control */
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 1rem;
            background: #fafafa;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .form-select:focus {
            outline: none;
            border-color: #4FC3F7;
            background: white;
            box-shadow: 0 0 0 3px rgba(79, 195, 247, 0.1);
        }

        .btn-register {
            background: linear-gradient(135deg, #4FC3F7 0%, #81E6D9 100%);
            border: none;
            border-radius: 50px;
            padding: 16px 40px; /* Compact but prominent */
            font-size: 1.1rem;
            font-weight: 600;
            color: white;
            width: 100%;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px; /* Reduced margin */
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(79, 195, 247, 0.3);
        }

        .btn-register:active {
            transform: translateY(0);
        }

        .service-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-top: 10px;
        }

        .service-option {
            position: relative;
        }

        .service-option input[type="radio"] {
            display: none;
        }

        .service-card {
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #fafafa;
            text-align: center;
        }

        .service-card:hover {
            border-color: #4FC3F7;
            background: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .service-option input[type="radio"]:checked + .service-card {
            border-color: #4FC3F7;
            background: linear-gradient(135deg, #4FC3F7 0%, #81E6D9 100%);
            color: white;
        }

        .service-icon {
            font-size: 2rem;
            margin-bottom: 10px;
            color: #4FC3F7;
        }

        .service-option input[type="radio"]:checked + .service-card .service-icon {
            color: white;
        }

        .service-name {
            font-weight: 500;
            font-size: 1.1rem;
            margin-bottom: 5px;
        }

        .service-description {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .required {
            color: #e74c3c;
        }

        /* Landscape Laptop Optimization */
        @media (min-width: 1200px) and (min-height: 700px) {
            .container {
                max-width: 1600px; /* Even wider on large laptops */
                width: 90%;
                min-height: 80vh;
            }
            
            .form-columns {
                gap: 100px; /* Even more space on large screens */
            }
            
            .form-container {
                padding: 40px 100px; /* More horizontal padding */
            }
        }
        
        /* Standard Laptop Landscape */
        @media (min-width: 1024px) and (max-width: 1199px) {
            .container {
                width: 95%;
                max-width: 1200px;
            }
            
            .form-columns {
                gap: 70px;
            }
        }
        
        /* Tablet Landscape */
        @media (min-width: 769px) and (max-width: 1023px) {
            .container {
                width: 90%;
                margin: 15px auto;
            }
            
            .form-columns {
                grid-template-columns: 1fr 1fr; /* Equal columns on tablet */
                gap: 40px;
            }
            
            .form-container {
                padding: 35px 50px;
            }
        }
        
        /* Mobile Portrait */
        @media (max-width: 768px) {
            .container {
                margin: 10px;
                border-radius: 15px;
                width: 95%;
                min-height: auto;
            }
            
            .header {
                padding: 15px 20px;
                flex-direction: column; /* Stack logo and text on mobile */
                gap: 10px;
            }
            
            .header-text {
                text-align: center; /* Center text on mobile */
            }
            
            .logo-img {
                width: 50px;
                height: 50px;
            }
            
            .main-title {
                font-size: 1.5rem;
            }
            
            .org-name {
                font-size: 0.8rem;
            }
            
            .form-container {
                padding: 25px 20px;
            }
            
            .form-section {
                margin-bottom: 25px;
            }
            
            .form-group {
                margin-bottom: 20px;
            }
            
            .form-control, .form-select {
                padding: 15px 18px;
                font-size: 1rem;
            }
            
            .btn-register {
                padding: 18px 40px;
                font-size: 1.1rem;
                margin-top: 25px;
            }
            
            .form-columns {
                grid-template-columns: 1fr;
                gap: 25px;
            }
            
            .form-column-right {
                justify-content: flex-start;
            }
        }

        .success-message {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            color: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            margin: 0 auto 20px auto;
            max-width: 500px;
            display: none;
        }

        .ticket-info {
            background: rgba(255,255,255,0.2);
            padding: 20px;
            border-radius: 10px;
            margin: 15px auto;
            max-width: 400px;
        }

        .ticket-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
            letter-spacing: 2px;
        }
        
        .error-message {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 20px;
            display: none;
        }
        
        .error-message h3 {
            margin: 10px 0;
        }
        
        @media print {
            /* Reset page for printing */
            * {
                -webkit-print-color-adjust: exact !important;
                color-adjust: exact !important;
            }

            /* Hide everything by default */
            body * {
                visibility: hidden;
            }

            /* Reset body styles for print */
            body {
                margin: 0;
                padding: 0;
                background: white !important;
                font-family: Arial, sans-serif;
                font-size: 12pt !important;
            }

            /* Show only success message and its children */
            .success-message, .success-message * {
                visibility: visible;
            }

            /* Position and style the success message for print - compact ticket size */
            .success-message {
                position: absolute;
                left: 50%;
                top: 50%;
                transform: translate(-50%, -50%);
                width: 4in !important; /* Standard receipt width */
                height: auto !important; /* Auto height for content */
                max-height: 6in !important; /* Maximum height */
                margin: 0 !important;
                padding: 0.3in !important;
                page-break-inside: avoid;
                background: white !important;
                color: black !important;
                box-shadow: none !important;
                border: 2px solid #333 !important;
                border-radius: 8px !important;
                display: block !important;
                text-align: center;
            }

            /* Hide all buttons during print */
            .success-message button {
                display: none !important;
            }

            /* Hide success message title for print */
            .success-message h3 {
                display: none !important;
            }

            /* Hide the large icon for print */
            .success-message .fas {
                display: none !important;
            }

            /* Ticket info container for print - no boxes, clean layout */
            .ticket-info {
                background: white !important;
                border: none !important;
                border-radius: 0 !important;
                padding: 0.1in !important;
                margin: 0 !important;
                text-align: center !important;
                box-shadow: none !important;
            }

            /* Ticket number styling for print - BIGGEST element */
            .ticket-number {
                font-size: 36pt !important;
                font-weight: bold !important;
                color: black !important;
                margin: 0.2in 0 !important;
                letter-spacing: 4px !important;
                border: none !important;
                padding: 0 !important;
                background: none !important;
                text-decoration: none !important;
            }

            /* Other ticket details - compact */
            .ticket-info div {
                color: black !important;
                font-size: 10pt !important;
                margin: 0.05in 0 !important;
                line-height: 1.2 !important;
            }

            /* Service name */
            .ticket-info div:nth-child(2) {
                font-size: 11pt !important;
                font-weight: bold !important;
                margin: 0.08in 0 !important;
            }

            /* Queue Position - make it BIG and prominent for visibility */
            .ticket-info div:nth-child(3) {
                font-size: 24pt !important;
                font-weight: bold !important;
                color: black !important;
                margin: 0.15in 0 !important;
                letter-spacing: 2px !important;
            }

            /* Small print note - clean, no borders */
            .ticket-info div:last-child {
                font-size: 8pt !important;
                margin-top: 0.15in !important;
                font-style: italic !important;
                border-top: none !important;
                padding-top: 0.08in !important;
            }

            /* Add organization header for print - compact */
            .success-message::before {
                content: "PRC - QUEUE MANAGEMENT SYSTEM";
                display: block;
                font-size: 9pt !important;
                font-weight: bold !important;
                color: black !important;
                margin-bottom: 0.15in !important;
                text-align: center;
                letter-spacing: 0.5px;
                line-height: 1.2;
                border-bottom: 1px solid #ccc;
                padding-bottom: 0.05in;
            }

            /* Add timestamp for print - compact */
            .success-message::after {
                content: "Printed: " attr(data-print-time);
                display: block;
                margin-top: 0.1in;
                font-size: 7pt !important;
                color: #666 !important;
                text-align: center;
            }
        }
        
        /* Fullscreen toggle button styles */
        .fullscreen-toggle {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: linear-gradient(135deg, #4FC3F7 0%, #81E6D9 100%);
            border: none;
            border-radius: 50px;
            padding: 15px 20px;
            color: white;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(79, 195, 247, 0.3);
            transition: all 0.3s ease;
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .fullscreen-toggle:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(79, 195, 247, 0.4);
        }
        
        .fullscreen-toggle:active {
            transform: translateY(0);
        }
        
        /* Fullscreen mode styles */
        .fullscreen-mode {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            max-width: none !important;
            max-height: none !important;
            z-index: 9999 !important;
            border-radius: 0 !important;
        }
        
        .fullscreen-mode body {
            overflow: hidden !important;
        }
        
        /* Hide fullscreen button during print */
        @media print {
            .fullscreen-toggle {
                display: none !important;
            }
        }
        
        /* Mobile adjustments for fullscreen button */
        @media (max-width: 768px) {
            .fullscreen-toggle {
                bottom: 15px;
                right: 15px;
                padding: 12px 16px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-logo">
                <img src="../assets/images/logo.png" alt="PRC Logo" class="logo-img">
            </div>
            <div class="header-text">
                <div class="org-name">Professional Regulation Commission</div>
                <h1 class="main-title">Visitor Registration Portal</h1>
            </div>
        </div>

        <div class="form-container">
            <?php if ($success && $registrationData): ?>
            <div class="success-message" style="display: block;">
                <i class="fas fa-check-circle fa-2x mb-3"></i>
                <h3>Registration Successful!</h3>
                <div class="ticket-info">
                    <div class="ticket-number">Ticket #<?php echo htmlspecialchars($registrationData['ticket_number']); ?></div>
                    <div><strong><?php echo htmlspecialchars($registrationData['service_name']); ?></strong></div>
                    <div>Queue Position: #<?php echo $registrationData['queue_position']; ?></div>
                    <div>Estimated Wait Time: <?php echo $registrationData['estimated_wait']; ?> minutes</div>
                    <div style="margin-top: 10px; font-size: 0.9rem;">Please keep this ticket number for reference</div>
                    <button onclick="printAndRedirect()" class="btn-register" style="margin-top: 15px; padding: 15px 30px; font-size: 1rem;">
                        <i class="fas fa-print"></i> Print Ticket
                    </button>
                    <button onclick="goBackToForm()" class="btn btn-secondary" style="margin-top: 10px; padding: 12px 25px; font-size: 0.9rem; background: #6c757d; border: none; border-radius: 25px; width: 100%; color: white;">
                        <i class="fas fa-arrow-left"></i> Register Another Visitor
                    </button>
                </div>
            </div>
            <?php elseif (!empty($error)): ?>
            <div class="error-message" style="display: block;">
                <i class="fas fa-exclamation-triangle fa-2x mb-3"></i>
                <h3>Registration Failed</h3>
                <p><?php echo htmlspecialchars($error); ?></p>
            </div>
            <?php endif; ?>

            <?php if (!$success): ?>
            <form method="POST" action="">
                <div class="form-columns">
                    <!-- Left Column: Personal Information Only -->
                    <div class="form-column-left">
                        <!-- Personal Information Section -->
                        <div class="form-section">
                            <h2 class="section-title">
                                <i class="fas fa-user"></i> Personal Information
                            </h2>
                            
                            <div class="form-group">
                                <label class="form-label" for="fullName">
                                    Full Name <span class="required">*</span>
                                </label>
                                <input type="text" class="form-control" name="fullName" id="fullName" value="<?php echo htmlspecialchars($_POST['fullName'] ?? ''); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="email">
                                    Email Address <span class="required">*</span>
                                </label>
                                <input type="email" class="form-control" name="email" id="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="phone">
                                    Phone Number <span class="required">*</span>
                                </label>
                                <input type="tel" class="form-control" name="phone" id="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="address">
                                    Address
                                </label>
                                <textarea class="form-control" name="address" id="address" rows="3" placeholder="Enter your complete address"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Professional + Service Selection -->
                    <div class="form-column-right">
                        <!-- Professional Information Section (moved here) -->
                        <div class="form-section">
                            <h2 class="section-title">
                                <i class="fas fa-briefcase"></i> Professional Information
                            </h2>
                            
                            <div class="form-group">
                                <label class="form-label" for="profession">
                                    Profession/Occupation <span class="required">*</span>
                                </label>
                                <select class="form-select" name="profession" id="profession" required>
                                    <option value="">Select your profession</option>
                                    <option value="engineer" <?php echo (($_POST['profession'] ?? '') === 'engineer') ? 'selected' : ''; ?>>Engineer</option>
                                    <option value="architect" <?php echo (($_POST['profession'] ?? '') === 'architect') ? 'selected' : ''; ?>>Architect</option>
                                    <option value="doctor" <?php echo (($_POST['profession'] ?? '') === 'doctor') ? 'selected' : ''; ?>>Doctor</option>
                                    <option value="nurse" <?php echo (($_POST['profession'] ?? '') === 'nurse') ? 'selected' : ''; ?>>Nurse</option>
                                    <option value="lawyer" <?php echo (($_POST['profession'] ?? '') === 'lawyer') ? 'selected' : ''; ?>>Lawyer</option>
                                    <option value="accountant" <?php echo (($_POST['profession'] ?? '') === 'accountant') ? 'selected' : ''; ?>>Accountant</option>
                                    <option value="teacher" <?php echo (($_POST['profession'] ?? '') === 'teacher') ? 'selected' : ''; ?>>Teacher</option>
                                    <option value="pharmacist" <?php echo (($_POST['profession'] ?? '') === 'pharmacist') ? 'selected' : ''; ?>>Pharmacist</option>
                                    <option value="dentist" <?php echo (($_POST['profession'] ?? '') === 'dentist') ? 'selected' : ''; ?>>Dentist</option>
                                    <option value="veterinarian" <?php echo (($_POST['profession'] ?? '') === 'veterinarian') ? 'selected' : ''; ?>>Veterinarian</option>
                                    <option value="surveyor" <?php echo (($_POST['profession'] ?? '') === 'surveyor') ? 'selected' : ''; ?>>Surveyor</option>
                                    <option value="real-estate-broker" <?php echo (($_POST['profession'] ?? '') === 'real-estate-broker') ? 'selected' : ''; ?>>Real Estate Broker</option>
                                    <option value="social-worker" <?php echo (($_POST['profession'] ?? '') === 'social-worker') ? 'selected' : ''; ?>>Social Worker</option>
                                    <option value="psychologist" <?php echo (($_POST['profession'] ?? '') === 'psychologist') ? 'selected' : ''; ?>>Psychologist</option>
                                    <option value="other" <?php echo (($_POST['profession'] ?? '') === 'other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="company">
                                    Company/Organization
                                </label>
                                <input type="text" class="form-control" name="company" id="company" value="<?php echo htmlspecialchars($_POST['company'] ?? ''); ?>" placeholder="Enter your company or organization name">
                            </div>
                        </div>

                        <!-- Service Selection Section -->
                        <div class="form-section">
                            <h2 class="section-title">
                                <i class="fas fa-cogs"></i> Service Selection
                            </h2>
                            
                            <div class="form-group">
                                <label class="form-label" for="service">
                                    Select Service <span class="required">*</span>
                                </label>
                                <select class="form-select" name="service" id="service" required>
                                    <option value="">Choose the service you need</option>
                                    <option value="examination" <?php echo (($_POST['service'] ?? '') === 'examination') ? 'selected' : ''; ?>>Application for Examination</option>
                                    <option value="renewal" <?php echo (($_POST['service'] ?? '') === 'renewal') ? 'selected' : ''; ?>>License Renewal</option>
                                    <option value="registration" <?php echo (($_POST['service'] ?? '') === 'registration') ? 'selected' : ''; ?>>Initial Registration of New Profession</option>
                                    <option value="certificate" <?php echo (($_POST['service'] ?? '') === 'certificate') ? 'selected' : ''; ?>>Certificate & Authentication of Documents</option>
                                </select>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-register">
                            <i class="fas fa-user-check"></i> Register & Get Ticket
                        </button>
                    </div>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Fullscreen Toggle Button -->
    <button class="fullscreen-toggle" onclick="toggleFullscreen()" id="fullscreenBtn">
        <i class="fas fa-expand" id="fullscreenIcon"></i>
        <span id="fullscreenText">Fullscreen</span>
    </button>

    <script>
        // Add smooth animations to form elements
        document.addEventListener('DOMContentLoaded', function() {
            const formControls = document.querySelectorAll('.form-control, .form-select');
            
            formControls.forEach(control => {
                control.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'scale(1.02)';
                });
                
                control.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'scale(1)';
                });
            });
            
            // Auto-scroll to success or error messages
            const successMsg = document.querySelector('.success-message[style*="block"]');
            const errorMsg = document.querySelector('.error-message[style*="block"]');
            
            if (successMsg || errorMsg) {
                (successMsg || errorMsg).scrollIntoView({ behavior: 'smooth' });
            }
        });
        
        // Print and redirect function
        function printAndRedirect() {
            // Add current timestamp to success message for print
            const successMessage = document.querySelector('.success-message');
            if (successMessage) {
                const currentTime = new Date().toLocaleString();
                successMessage.setAttribute('data-print-time', currentTime);
            }
            
            // Trigger print
            window.print();
            
            // Wait for print dialog to close, then redirect
            setTimeout(() => {
                if (confirm('Print completed? Click OK to register another visitor or Cancel to stay on this page.')) {
                    goBackToForm();
                }
            }, 2000); // 2-second delay to allow print dialog to appear
        }
        
        // Function to go back to form
        function goBackToForm() {
            window.location.href = window.location.pathname; // Reload the page to clear form
        }
        
        // Fullscreen toggle functionality
        let isFullscreen = false;
        
        function toggleFullscreen() {
            const container = document.querySelector('.container');
            const fullscreenBtn = document.getElementById('fullscreenBtn');
            const fullscreenIcon = document.getElementById('fullscreenIcon');
            const fullscreenText = document.getElementById('fullscreenText');
            
            if (!isFullscreen) {
                // Enter fullscreen mode
                container.classList.add('fullscreen-mode');
                document.body.style.overflow = 'hidden';
                fullscreenIcon.className = 'fas fa-compress';
                fullscreenText.textContent = 'Exit Fullscreen';
                isFullscreen = true;
                
                // Try to use browser's native fullscreen API if available
                if (container.requestFullscreen) {
                    container.requestFullscreen().catch(err => {
                        console.log('Native fullscreen not available, using CSS fullscreen');
                    });
                } else if (container.mozRequestFullScreen) {
                    container.mozRequestFullScreen().catch(err => {
                        console.log('Mozilla fullscreen not available, using CSS fullscreen');
                    });
                } else if (container.webkitRequestFullscreen) {
                    container.webkitRequestFullscreen().catch(err => {
                        console.log('Webkit fullscreen not available, using CSS fullscreen');
                    });
                } else if (container.msRequestFullscreen) {
                    container.msRequestFullscreen().catch(err => {
                        console.log('MS fullscreen not available, using CSS fullscreen');
                    });
                }
            } else {
                // Exit fullscreen mode
                container.classList.remove('fullscreen-mode');
                document.body.style.overflow = '';
                fullscreenIcon.className = 'fas fa-expand';
                fullscreenText.textContent = 'Fullscreen';
                isFullscreen = false;
                
                // Exit browser's native fullscreen if active
                if (document.exitFullscreen) {
                    document.exitFullscreen().catch(err => {
                        console.log('Native fullscreen exit not available');
                    });
                } else if (document.mozCancelFullScreen) {
                    document.mozCancelFullScreen().catch(err => {
                        console.log('Mozilla fullscreen exit not available');
                    });
                } else if (document.webkitExitFullscreen) {
                    document.webkitExitFullscreen().catch(err => {
                        console.log('Webkit fullscreen exit not available');
                    });
                } else if (document.msExitFullscreen) {
                    document.msExitFullscreen().catch(err => {
                        console.log('MS fullscreen exit not available');
                    });
                }
            }
        }
        
        // Listen for native fullscreen changes (ESC key, etc.)
        document.addEventListener('fullscreenchange', handleFullscreenChange);
        document.addEventListener('mozfullscreenchange', handleFullscreenChange);
        document.addEventListener('webkitfullscreenchange', handleFullscreenChange);
        document.addEventListener('MSFullscreenChange', handleFullscreenChange);
        
        function handleFullscreenChange() {
            const container = document.querySelector('.container');
            const fullscreenIcon = document.getElementById('fullscreenIcon');
            const fullscreenText = document.getElementById('fullscreenText');
            
            // Check if we're still in native fullscreen
            const isNativeFullscreen = !!(document.fullscreenElement || 
                                         document.mozFullScreenElement || 
                                         document.webkitFullscreenElement || 
                                         document.msFullscreenElement);
            
            if (!isNativeFullscreen && isFullscreen) {
                // User exited fullscreen via ESC or other means
                container.classList.remove('fullscreen-mode');
                document.body.style.overflow = '';
                fullscreenIcon.className = 'fas fa-expand';
                fullscreenText.textContent = 'Fullscreen';
                isFullscreen = false;
            }
        }
        
        // Keyboard shortcut for fullscreen (F11 alternative)
        document.addEventListener('keydown', function(event) {
            if (event.key === 'F11') {
                event.preventDefault();
                toggleFullscreen();
            }
        });
    </script>
</body>
</html>
