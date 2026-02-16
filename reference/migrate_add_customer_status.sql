-- Migration to add status column to customers table
-- Run this to add proper status tracking for customers

ALTER TABLE customers 
ADD COLUMN status ENUM('active', 'inactive') NOT NULL DEFAULT 'active' 
AFTER password_hash;

-- Update any existing customers to have active status
UPDATE customers SET status = 'active' WHERE status IS NULL;

-- Add index for faster status-based queries
CREATE INDEX idx_customers_status ON customers(status);