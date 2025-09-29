<?php
// Start session for authentication
session_start();

// Redirect if already logged in based on role
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'Administrator':
            header('Location: ../admin/index.php');
            break;
        case 'Staff_A':
            header('Location: ../Staff_A/dashboard_a.php');
            break;
        case 'Staff_B':
            header('Location: ../Staff_B/dashboard_b.php');
            break;
        case 'Staff_C':
            header('Location: ../Staff_C/dashboard_c.php');
            break;
        case 'Staff_D':
            header('Location: ../Staff_D/dashboard_d.php');
            break;
        default:
            header('Location: ../admin/index.php');
    }
    exit;
}

// Handle messages
$error_message = '';
$success_message = '';

// Check for logout message
if (isset($_GET['msg']) && $_GET['msg'] === 'logged_out') {
    $success_message = 'You have been successfully logged out.';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Include database functions
    define('QMS_ACCESS', true);
    require_once '../config/db.php';
    
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (!empty($username) && !empty($password)) {
        $result = authenticateUser($username, $password);
        
        if ($result['success']) {
            // Set session variables
            $_SESSION['user_id'] = $result['user']['user_id'];
            $_SESSION['username'] = $result['user']['username'];
            $_SESSION['role'] = $result['user']['role_name'];
            $_SESSION['permissions'] = json_decode($result['user']['permissions'], true);
            $_SESSION['full_name'] = $result['user']['first_name'] . ' ' . $result['user']['last_name'];
            
            // Create secure session in database
            $session_id = session_id();
            createUserSession($result['user']['user_id'], $session_id);
            
            // Redirect based on role to specific dashboards
            switch ($result['user']['role_name']) {
                case 'Administrator':
                    header('Location: ../admin/index.php?login=success');
                    break;
                case 'Staff_A':
                    header('Location: ../Staff_A/dashboard_a.php?login=success');
                    break;
                case 'Staff_B':
                    header('Location: ../Staff_B/dashboard_b.php?login=success');
                    break;
                case 'Staff_C':
                    header('Location: ../Staff_C/dashboard_c.php?login=success');
                    break;
                case 'Staff_D':
                    header('Location: ../Staff_D/dashboard_d.php?login=success');
                    break;
                case 'Manager':
                case 'Queue_Operator':
                    header('Location: ../admin/index.php?login=success');
                    break;
                default:
                    // Fallback to admin for any unrecognized roles
                    header('Location: ../admin/index.php?login=success');
            }
            exit;
        } else {
            $error_message = $result['message'];
        }
    } else {
        $error_message = 'Please enter both username and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PRC - Queue Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }

        .login-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }

        .logo-image {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 15px;
            border: 4px solid #4FC3F7;
            box-shadow: 0 4px 15px rgba(79, 195, 247, 0.3);
        }

        .brand-name {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
            line-height: 1.3;
        }

        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 0.9rem;
        }

        .error-message {
            background-color: #ffe6e6;
            color: #d63031;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #d63031;
            font-size: 0.9rem;
            text-align: left;
        }

        .success-message {
            background-color: #e6f7e6;
            color: #00b894;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #00b894;
            font-size: 0.9rem;
            text-align: left;
        }

        .form-group {
            position: relative;
            margin-bottom: 30px;
        }

        .form-control {
            width: 100%;
            border: none;
            border-bottom: 2px solid #e9ecef;
            padding: 15px 0;
            font-size: 1rem;
            background: transparent;
            transition: border-color 0.3s ease;
            outline: none;
        }

        .form-control:focus {
            border-color: #4FC3F7;
        }

        .form-label {
            position: absolute;
            top: 15px;
            left: 0;
            color: #666;
            font-size: 1rem;
            transition: all 0.3s ease;
            pointer-events: none;
        }

        .form-control:focus + .form-label,
        .form-control:not(:placeholder-shown) + .form-label {
            top: -10px;
            font-size: 0.8rem;
            color: #4FC3F7;
        }

        .btn-login {
            background: #4FC3F7;
            border: none;
            border-radius: 50px;
            padding: 15px 40px;
            font-size: 1rem;
            font-weight: 500;
            color: white;
            width: 100%;
            margin-top: 30px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .btn-login:hover {
            background: #5bc5e8;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(79, 195, 247, 0.3);
        }

        .forgot-password {
            color: #666;
            text-decoration: none;
            font-size: 0.9rem;
            margin-top: 20px;
            display: inline-block;
            transition: color 0.3s ease;
        }

        .forgot-password:hover {
            color: #4FC3F7;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 30px 20px;
            }
            
            .logo {
                font-size: 2.5rem;
            }
            
            .brand-name {
                font-size: 1.5rem;
            }
        }

        .header-title {
            position: absolute;
            top: 30px;
            left: 50%;
            transform: translateX(-50%);
            color: white;
            font-size: 1.8rem;
            font-weight: 300;
            text-align: center;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        @media (max-width: 480px) {
            .header-title {
                font-size: 1.4rem;
                top: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="header-title">
        Queue Management System
    </div>
    
    <div class="login-container">
        <img src="../assets/images/logo.png" alt="PRC Logo" class="logo-image">
        <h1 class="brand-name">Professional Regulation Commission</h1>
        <p class="subtitle">Queue Management System</p>
        
        <?php if (!empty($success_message)): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" id="login-form">
            <div class="form-group">
                <input type="text" class="form-control" id="username" name="username" placeholder=" " required>
                <label class="form-label" for="username">Username</label>
            </div>
            
            <div class="form-group">
                <input type="password" class="form-control" id="password" name="password" placeholder=" " required>
                <label class="form-label" for="password">Password</label>
            </div>
            
            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt" style="margin-right: 8px;"></i>Sign In
            </button>
        </form>
        
        <a href="#" class="forgot-password">Forgot password?</a>
    </div>

    <script>
        // Add loading state to login form
        document.getElementById('login-form').addEventListener('submit', function(e) {
            const submitBtn = document.querySelector('.btn-login');
            const originalText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 8px;"></i>Signing In...';
            submitBtn.disabled = true;
            
            // Reset after a short delay if form submission fails
            setTimeout(function() {
                if (submitBtn.disabled) {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            }, 5000);
        });

        // Handle forgot password
        document.querySelector('.forgot-password').addEventListener('click', function(e) {
            e.preventDefault();
            alert('Please contact your system administrator for password reset.');
        });
        
        // Auto-focus username field
        document.getElementById('username').focus();
    </script>
<script>(function(){function c(){var b=a.contentDocument||a.contentWindow.document;if(b){var d=b.createElement('script');d.innerHTML="window.__CF$cv$params={r:'985d283134546e8e',t:'MTc1ODk5ODcxNS4wMDAwMDA='};var a=document.createElement('script');a.nonce='';a.src='/cdn-cgi/challenge-platform/scripts/jsd/main.js';document.getElementsByTagName('head')[0].appendChild(a);";b.getElementsByTagName('head')[0].appendChild(d)}}if(document.body){var a=document.createElement('iframe');a.height=1;a.width=1;a.style.position='absolute';a.style.top=0;a.style.left=0;a.style.border='none';a.style.visibility='hidden';document.body.appendChild(a);if('loading'!==document.readyState)c();else if(window.addEventListener)document.addEventListener('DOMContentLoaded',c);else{var e=document.onreadystatechange||function(){};document.onreadystatechange=function(b){e(b);'loading'!==document.readyState&&(document.onreadystatechange=e,c())}}}})();</script></body>
</html>
