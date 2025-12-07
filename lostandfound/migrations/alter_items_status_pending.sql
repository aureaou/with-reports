ALTER TABLE items
  MODIFY COLUMN status ENUM('pending','lost','found','verified','claimed') NOT NULL DEFAULT 'pending';
