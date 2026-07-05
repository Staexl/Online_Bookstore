-- Fix NULL statuses in orders table
UPDATE orders SET status = 'pending' WHERE status IS NULL OR status = '';
