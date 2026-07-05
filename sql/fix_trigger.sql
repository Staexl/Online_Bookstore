-- Fix the auto_replenish trigger
-- Run this file to update the trigger: mysql -u root bookstore_db < fix_trigger.sql

USE bookstore_db;

-- Drop the old trigger
DROP TRIGGER IF EXISTS auto_replenish;

-- Create the corrected trigger
DELIMITER //
CREATE TRIGGER auto_replenish
AFTER UPDATE ON books
FOR EACH ROW
BEGIN
    -- Fire if stock drops below or to threshold and it wasn't already below threshold
    IF OLD.stock_qty > OLD.threshold AND NEW.stock_qty <= NEW.threshold THEN
        INSERT INTO replenishment_orders (book_id, quantity, status)
        VALUES (NEW.book_id, 10, 'pending');
    END IF;
END;
//
DELIMITER ;
