-- Test Data Insertion Script
-- Run this via: c:\xampp\mysql\bin\mysql.exe -u root bookstore_db < c:\xampp\htdocs\project\sql\insert_test_data.sql

USE bookstore_db;

-- 1. Insert Users (Password: password123)
-- Hash: $2y$10$mDjR5P7x8JJe.R/qZKID/uvoZsjW.SHqFBGnY.nbN8pxjG6cHakV6
INSERT INTO users (username, email, password_hash, role, fname, lname, phone, address) VALUES
('john_doe', 'john@example.com', '$2y$10$mDjR5P7x8JJe.R/qZKID/uvoZsjW.SHqFBGnY.nbN8pxjG6cHakV6', 'customer', 'John', 'Doe', '555-0101', '123 Maple St, Springfield'),
('jane_read', 'jane@example.com', '$2y$10$mDjR5P7x8JJe.R/qZKID/uvoZsjW.SHqFBGnY.nbN8pxjG6cHakV6', 'customer', 'Jane', 'Reader', '555-0102', '456 Oak Ln, Booktown'),
('biblio_bob', 'bob@example.com', '$2y$10$mDjR5P7x8JJe.R/qZKID/uvoZsjW.SHqFBGnY.nbN8pxjG6cHakV6', 'customer', 'Bob', 'Smith', '555-0103', '789 Pine Rd, Readington'),
('admin_test', 'admin@example.com', '$2y$10$mDjR5P7x8JJe.R/qZKID/uvoZsjW.SHqFBGnY.nbN8pxjG6cHakV6', 'admin', 'Admin', 'User', '555-9999', 'Admin HQ');

-- 2. Insert Publishers (if not exist)
INSERT IGNORE INTO publishers (name, address, phone) VALUES
('Tor Books', '175 Fifth Ave, NY', '212-388-0100'),
('HarperCollins', '195 Broadway, NY', '212-207-7000'),
('Penguin', '375 Hudson St, NY', '212-366-2000'),
('Random House', '1745 Broadway, NY', '212-782-9000');

-- 3. Insert Authors
INSERT INTO authors (name) VALUES
('Hannu Rajaniemi'),
('Neil Gaiman'),
('Terry Pratchett'),
('Yuval Noah Harari'),
('Sun Tzu'),
('Carl Sagan');

-- 4. Insert Books and Link Authors
-- Note: We use subqueries to get IDs to make the script robust

-- Book 1: The Quantum Thief
INSERT INTO books (title, isbn, publisher_id, year, price, stock_qty, threshold, category, description) 
VALUES ('The Quantum Thief', '978-0765329493', (SELECT publisher_id FROM publishers WHERE name='Tor Books' LIMIT 1), 2010, 15.99, 50, 5, 'Science', 'Hard sci-fi post-human thief.');
SET @book_id = LAST_INSERT_ID();
INSERT INTO book_authors (book_id, author_id) VALUES (@book_id, (SELECT author_id FROM authors WHERE name='Hannu Rajaniemi' LIMIT 1));

-- Book 2: Good Omens
INSERT INTO books (title, isbn, publisher_id, year, price, stock_qty, threshold, category, description) 
VALUES ('Good Omens', '978-0060853983', (SELECT publisher_id FROM publishers WHERE name='HarperCollins' LIMIT 1), 1990, 12.50, 30, 5, 'Religion', 'The nice and accurate prophecies of Agnes Nutter.');
SET @book_id = LAST_INSERT_ID();
INSERT INTO book_authors (book_id, author_id) VALUES 
(@book_id, (SELECT author_id FROM authors WHERE name='Neil Gaiman' LIMIT 1)),
(@book_id, (SELECT author_id FROM authors WHERE name='Terry Pratchett' LIMIT 1));

-- Book 3: Sapiens
INSERT INTO books (title, isbn, publisher_id, year, price, stock_qty, threshold, category, description) 
VALUES ('Sapiens: A Brief History of Humankind', '978-0062316097', (SELECT publisher_id FROM publishers WHERE name='HarperCollins' LIMIT 1), 2011, 22.00, 100, 10, 'History', 'A brief history of humankind.');
SET @book_id = LAST_INSERT_ID();
INSERT INTO book_authors (book_id, author_id) VALUES (@book_id, (SELECT author_id FROM authors WHERE name='Yuval Noah Harari' LIMIT 1));

-- Book 4: The Art of War
INSERT INTO books (title, isbn, publisher_id, year, price, stock_qty, threshold, category, description) 
VALUES ('The Art of War', '978-1590302255', (SELECT publisher_id FROM publishers WHERE name='Penguin' LIMIT 1), -500, 8.99, 200, 20, 'History', 'Ancient Chinese military treatise.');
SET @book_id = LAST_INSERT_ID();
INSERT INTO book_authors (book_id, author_id) VALUES (@book_id, (SELECT author_id FROM authors WHERE name='Sun Tzu' LIMIT 1));

-- Book 5: Cosmos
INSERT INTO books (title, isbn, publisher_id, year, price, stock_qty, threshold, category, description) 
VALUES ('Cosmos', '978-0345331359', (SELECT publisher_id FROM publishers WHERE name='Random House' LIMIT 1), 1980, 18.00, 40, 5, 'Science', 'The story of cosmic evolution.');
SET @book_id = LAST_INSERT_ID();
INSERT INTO book_authors (book_id, author_id) VALUES (@book_id, (SELECT author_id FROM authors WHERE name='Carl Sagan' LIMIT 1));
