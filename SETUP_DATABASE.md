# Database Setup Instructions - Queue Management System

## 📋 **Prerequisites**

1. **XAMPP** should be running with:
   - Apache server
   - MySQL server

2. **phpMyAdmin** accessible at: `http://localhost/phpmyadmin`

## 🗄️ **Database Installation Steps**

### Step 1: Create the Database
1. Open phpMyAdmin in your browser
2. Click "New" in the left sidebar
3. Or execute the SQL file directly

### Step 2: Run the Schema
Execute the SQL schema file located at: `config/queue_management_schema.sql`

**Option A: Using phpMyAdmin**
1. Select your database
2. Go to "Import" tab
3. Choose the `queue_management_schema.sql` file
4. Click "Go"

**Option B: Using MySQL Command Line**
```bash
mysql -u root -p < "C:\xampp\htdocs\Queue Managemen System\config\queue_management_schema.sql"
```

## 👥 **Default User Accounts Created**

After running the schema, you'll have these test accounts:

| Username | Password | Role | Access Level |
|----------|----------|------|-------------|
| `admin` | `admin123` | Administrator | Full system access |
| `manager` | `manager123` | Manager | Supervisory access |
| `alice.johnson` | `staff123` | Staff Member | Teller operations |
| `bob.wilson` | `staff123` | Staff Member | Teller operations |
| `carol.davis` | `staff123` | Staff Member | Support specialist |
| `operator` | `operator123` | Queue Operator | Queue & display management |

## 🏗️ **Database Structure Overview**

### **Core Tables Created:**

1. **`user_roles`** - Role definitions with JSON permissions
2. **`users`** - Main user accounts with authentication
3. **`service_types`** - Service categories (General, Premium, Support)
4. **`teller_stations`** - Physical service stations
5. **`staff_profiles`** - Extended profile information for staff
6. **`staff_services`** - Many-to-many relationship for service specializations
7. **`user_sessions`** - Session management for security
8. **`user_activity_log`** - Audit trail for all user activities

### **Useful Views Created:**

- **`v_users_complete`** - Complete user information with roles and assignments
- **`v_active_staff`** - Active staff with station and service information

## 🔧 **Configuration**

The database configuration is in `config/db.php` with these settings:
- **Host:** localhost
- **Database:** queue_management_system
- **User:** root (change for production)
- **Password:** empty (change for production)

## 🔒 **Security Features Implemented**

1. **Password Hashing**: Uses PHP's `password_hash()` function
2. **Session Management**: Secure session tracking with expiration
3. **Audit Logging**: All login attempts and user activities logged
4. **Failed Login Tracking**: Monitors login attempts per user
5. **Role-based Permissions**: JSON-based permission system
6. **SQL Injection Protection**: Prepared statements throughout

## 📊 **Sample Data**

The schema includes sample data matching your current UI:

**Staff Members:**
- **Alice Johnson** - Senior Teller (Station 1) - General + Premium services
- **Bob Wilson** - Teller (Station 2) - General service (currently on break)
- **Carol Davis** - Support Specialist (Station 10) - Customer Support

**Service Types:**
- **General Service** (Code: A) - Standard operations
- **Premium Service** (Code: P) - Priority customers
- **Customer Support** (Code: C) - Technical support

## 🚀 **Next Steps After Database Setup**

1. **Update Login System**: Modify `auth/login.php` to use database authentication
2. **Implement Session Management**: Add PHP session handling
3. **Connect Admin Interface**: Link the admin pages to database functions
4. **Add User Management**: Implement CRUD operations for user accounts
5. **Role-based Access Control**: Restrict pages based on user permissions

## 🔍 **Testing the Database**

Run these queries to verify the setup:

```sql
-- Check if all tables were created
SHOW TABLES;

-- View sample users
SELECT * FROM v_users_complete;

-- Check active staff
SELECT * FROM v_active_staff;

-- View role permissions
SELECT role_name, permissions FROM user_roles;
```

## ⚠️ **Important Security Notes**

1. **Change default passwords** in production
2. **Update database credentials** in `config/db.php`
3. **Enable HTTPS** for login pages
4. **Regular backup** of user data
5. **Monitor audit logs** for suspicious activity

## 📞 **Support**

If you encounter issues:
1. Check XAMPP services are running
2. Verify MySQL connection in phpMyAdmin
3. Check error logs in XAMPP control panel
4. Ensure proper file permissions

The database is now ready to support your Queue Management System with proper user authentication and role-based access control!