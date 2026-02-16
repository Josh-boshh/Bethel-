-- Add payment_method to orders table to record how the customer intends to pay
-- Run this migration before deploying the updated checkout logic

ALTER TABLE orders 
ADD COLUMN payment_method VARCHAR(50) NULL AFTER pickup_location;

-- Track receipt upload path and confirmation status
ALTER TABLE orders 
ADD COLUMN payment_receipt_path VARCHAR(255) NULL AFTER payment_method,
ADD COLUMN payment_confirmed TINYINT(1) NOT NULL DEFAULT 0 AFTER payment_receipt_path;

-- Optional: track when payment is confirmed timestamp
-- ALTER TABLE orders ADD COLUMN payment_confirmed_at DATETIME NULL AFTER payment_confirmed;
