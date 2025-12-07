ALTER TABLE users
  ADD COLUMN student_id VARCHAR(12) NULL AFTER phone,
  ADD COLUMN first_name VARCHAR(80) NULL AFTER student_id,
  ADD COLUMN last_name VARCHAR(80) NULL AFTER first_name,
  ADD COLUMN middle_name VARCHAR(80) NULL AFTER last_name,
  ADD COLUMN birthday DATE NULL AFTER middle_name,
  ADD COLUMN suffix VARCHAR(20) NULL AFTER birthday,
  ADD COLUMN gender ENUM('male','female','other') NULL AFTER suffix;
