<?php
/**
 * Database Configuration for Queue Management System
 * 
 * This file contains database connection settings and helper functions
 * for the PRC Queue Management System.
 */

// Prevent direct access
if (!defined('QMS_ACCESS')) {
    die('Direct access not permitted.');
}

// Database configuration constants
define('DB_HOST', 'localhost');
define('DB_NAME', 'queue_management_system');
define('DB_USER', 'root');        // Change this for production
define('DB_PASS', '');            // Change this for production
define('DB_CHARSET', 'utf8mb4');

// Database connection class
class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
            ];
            
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
            
        } catch (PDOException $e) {
            // Log error and show generic message
            error_log("Database connection failed: " . $e->getMessage());
            die("Database connection failed. Please check configuration.");
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    // Prevent cloning
    private function __clone() {}
    
    // Prevent unserialization
    public function __wakeup() {}
}

// Helper function to get database connection
function getDB() {
    return Database::getInstance()->getConnection();
}

/**
 * User Authentication and Management Functions
 */

/**
 * Authenticate user login
 */
function authenticateUser($username, $password) {
    try {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT u.*, ur.role_name, ur.permissions 
            FROM users u 
            JOIN user_roles ur ON u.role_id = ur.role_id 
            WHERE u.username = ? AND u.status = 'active'
        ");
        
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            // Update last login
            $updateStmt = $db->prepare("UPDATE users SET last_login = NOW(), login_attempts = 0 WHERE user_id = ?");
            $updateStmt->execute([$user['user_id']]);
            
            // Log successful login
            logUserActivity($user['user_id'], 'login', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '');
            
            return [
                'success' => true,
                'user' => $user
            ];
        } else {
            // Handle failed login
            if ($user) {
                $stmt = $db->prepare("UPDATE users SET login_attempts = login_attempts + 1 WHERE user_id = ?");
                $stmt->execute([$user['user_id']]);
                
                logUserActivity($user['user_id'], 'failed_login', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '');
            }
            
            return [
                'success' => false,
                'message' => 'Invalid username or password'
            ];
        }
        
    } catch (Exception $e) {
        error_log("Authentication error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Authentication system error'
        ];
    }
}

/**
 * Get user by ID with complete information
 */
function getUserById($userId) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM v_users_complete WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    } catch (Exception $e) {
        error_log("Error fetching user: " . $e->getMessage());
        return false;
    }
}

/**
 * Get all active staff members
 */
function getActiveStaff() {
    try {
        $db = getDB();
        $stmt = $db->query("SELECT * FROM v_active_staff WHERE status IN ('active', 'break')");
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Error fetching staff: " . $e->getMessage());
        return [];
    }
}

/**
 * Log user activity for audit purposes
 */
function logUserActivity($userId, $actionType, $ipAddress = '', $userAgent = '', $details = []) {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO user_activity_log (user_id, action_type, ip_address, user_agent, details)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $userId,
            $actionType,
            $ipAddress,
            $userAgent,
            json_encode($details)
        ]);
        
    } catch (Exception $e) {
        error_log("Error logging user activity: " . $e->getMessage());
    }
}

/**
 * Session management functions
 */
function createUserSession($userId, $sessionId) {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO user_sessions (session_id, user_id, ip_address, user_agent, expires_at)
            VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))
        ");
        
        return $stmt->execute([
            $sessionId,
            $userId,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
        
    } catch (Exception $e) {
        error_log("Error creating session: " . $e->getMessage());
        return false;
    }
}

function validateSession($sessionId) {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT us.*, u.username, u.status 
            FROM user_sessions us
            JOIN users u ON us.user_id = u.user_id
            WHERE us.session_id = ? AND us.is_active = TRUE AND us.expires_at > NOW() AND u.status = 'active'
        ");
        
        $stmt->execute([$sessionId]);
        return $stmt->fetch();
        
    } catch (Exception $e) {
        error_log("Error validating session: " . $e->getMessage());
        return false;
    }
}

function destroySession($sessionId) {
    try {
        $db = getDB();
        $stmt = $db->prepare("UPDATE user_sessions SET is_active = FALSE WHERE session_id = ?");
        return $stmt->execute([$sessionId]);
        
    } catch (Exception $e) {
        error_log("Error destroying session: " . $e->getMessage());
        return false;
    }
}

// Define access constant to prevent direct file access (only if not already defined)
if (!defined('QMS_ACCESS')) {
    define('QMS_ACCESS', true);
}

?>
