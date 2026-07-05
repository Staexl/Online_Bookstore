-- Remove Duplicate Authors and Publishers
-- This script identifies and removes duplicate entries in the authors and publishers tables
-- keeping only the first (oldest by ID) entry for each unique name (case-insensitive)

-- First, let's see what duplicates exist (for reference)
-- Uncomment these to run diagnostics:
-- SELECT name, COUNT(*) as count FROM authors GROUP BY LOWER(name) HAVING count > 1;
-- SELECT name, COUNT(*) as count FROM publishers GROUP BY LOWER(name) HAVING count > 1;

-- Remove duplicate authors
-- Keep the record with the lowest author_id for each name
DELETE a1 FROM authors a1
INNER JOIN authors a2 
ON LOWER(a1.name) = LOWER(a2.name) 
AND a1.author_id > a2.author_id;

-- Remove duplicate publishers
-- Keep the record with the lowest publisher_id for each name
DELETE p1 FROM publishers p1
INNER JOIN publishers p2 
ON LOWER(p1.name) = LOWER(p2.name) 
AND p1.publisher_id > p2.publisher_id;

-- Verify no duplicates remain
SELECT 'Authors with duplicates (should be 0):' as check_result, COUNT(*) as count 
FROM (
    SELECT name FROM authors GROUP BY LOWER(name) HAVING COUNT(*) > 1
) as dup_authors
UNION ALL
SELECT 'Publishers with duplicates (should be 0):' as check_result, COUNT(*) as count 
FROM (
    SELECT name FROM publishers GROUP BY LOWER(name) HAVING COUNT(*) > 1
) as dup_publishers;
