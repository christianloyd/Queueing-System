-- =============================================
-- RESET QUEUE DATA FOR ALL STAFF
-- =============================================
-- This script deletes all visitor data and resets daily counters
-- Use this to clear test data or start fresh each day
--
-- HOW TO RUN:
-- Option 1: MySQL Command Line
--   mysql -u root -p queue_management_system < reset_queue_data.sql
--
-- Option 2: phpMyAdmin
--   1. Open phpMyAdmin (http://localhost/phpmyadmin)
--   2. Select 'queue_management_system' database
--   3. Click 'SQL' tab
--   4. Copy and paste this entire file
--   5. Click 'Go'
--
-- Option 3: From PHP script
--   Create a PHP file with:
--   $sql = file_get_contents('database/reset_queue_data.sql');
--   $db->exec($sql);
-- =============================================

-- Disable foreign key checks temporarily
SET FOREIGN_KEY_CHECKS = 0;

-- =============================================
-- 1. DELETE ALL VISITOR DATA
-- =============================================
TRUNCATE TABLE visitors;

-- =============================================
-- 2. RESET DAILY TICKET COUNTERS
-- =============================================
TRUNCATE TABLE daily_ticket_counters;

-- =============================================
-- 3. CLEAR USER ACTIVITY LOGS (OPTIONAL)
-- =============================================
-- Uncomment the line below if you want to clear activity logs too
-- TRUNCATE TABLE user_activity_logs;

-- =============================================
-- 4. RESET AUTO_INCREMENT COUNTERS
-- =============================================
ALTER TABLE visitors AUTO_INCREMENT = 1;
ALTER TABLE daily_ticket_counters AUTO_INCREMENT = 1;

-- Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;

-- =============================================
-- VERIFICATION QUERIES
-- =============================================
-- Run these to verify the reset was successful:

SELECT 'Visitors Count' as Check_Name, COUNT(*) as Result FROM visitors
UNION ALL
SELECT 'Daily Counters Count', COUNT(*) FROM daily_ticket_counters
UNION ALL
SELECT 'Activity Logs Count', COUNT(*) FROM user_activity_logs;

-- =============================================
-- SUCCESS MESSAGE
-- =============================================
SELECT '✅ Queue data reset successfully!' as Status,
       'All visitor records deleted' as Visitors,
       'Daily counters reset to 0' as Counters,
       'System ready for new day' as Ready;
