-- Messages and Notifications schema

-- Messages store customer <-> staff conversations. Replies are rows with parent_id referencing the root (or previous) message.
CREATE TABLE IF NOT EXISTS messages (
  message_id INT AUTO_INCREMENT PRIMARY KEY,
  parent_id INT NULL,
  customer_id INT NULL,
  staff_id INT NULL,
  sender_type ENUM('customer','staff','guest') NOT NULL,
  subject VARCHAR(255) NULL,
  body TEXT NOT NULL,
  guest_name VARCHAR(255) NULL,
  guest_email VARCHAR(255) NULL,
  guest_phone VARCHAR(50) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  read_at TIMESTAMP NULL DEFAULT NULL,
  INDEX (parent_id),
  INDEX (customer_id),
  INDEX (staff_id),
  CONSTRAINT fk_messages_parent FOREIGN KEY (parent_id) REFERENCES messages(message_id) ON DELETE SET NULL,
  CONSTRAINT fk_messages_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE SET NULL,
  CONSTRAINT fk_messages_staff FOREIGN KEY (staff_id) REFERENCES staff(staff_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Notifications for customers or staff
CREATE TABLE IF NOT EXISTS notifications (
  notification_id INT AUTO_INCREMENT PRIMARY KEY,
  user_type ENUM('customer','staff') NOT NULL,
  user_id INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  body TEXT NULL,
  link VARCHAR(255) NULL,
  read_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_type, user_id, read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
