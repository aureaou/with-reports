-- Add new columns to users table
ALTER TABLE users ADD COLUMN contact_number VARCHAR(20) AFTER phone;
ALTER TABLE users ADD COLUMN suffix VARCHAR(30) AFTER gender;
ALTER TABLE users ADD COLUMN user_type ENUM('student', 'faculty', 'guest') DEFAULT 'guest' AFTER role_id;
