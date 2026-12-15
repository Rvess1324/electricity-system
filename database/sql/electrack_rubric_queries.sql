-- ============================================================================
-- ElecTrack - SQL Queries, Views, Transactions & Security Demo Script
-- Run individual sections in MySQL Workbench during live defense
-- ============================================================================

USE electricity_system;

-- ----------------------------------------------------------------------------
-- 1. CRUD OPERATIONS (INSERT, SELECT, UPDATE, DELETE)
-- ----------------------------------------------------------------------------

-- INSERT: Add a new energy-saving tip
INSERT INTO energy_tips (admin_id, title, description, category, created_at, updated_at)
VALUES (1, 'Use LED lighting', 'Replace incandescent bulbs with LED bulbs to cut lighting power use.', 'Lighting', NOW(), NOW());

-- UPDATE: Update the tip category/description
UPDATE energy_tips
SET description = 'Replace incandescent bulbs with LED bulbs to save up to 75% on lighting energy.',
    updated_at = NOW()
WHERE title = 'Use LED lighting';

-- DELETE: Remove the test tip
DELETE FROM energy_tips
WHERE title = 'Use LED lighting';

-- ----------------------------------------------------------------------------
-- 2. MULTI-TABLE JOINS + GROUP BY + HAVING (Reports & Summaries)
-- ----------------------------------------------------------------------------

-- Household usage summary across 4 tables (households -> users -> meters -> usage_records)
SELECT
    h.id AS household_id,
    u.name AS household_name,
    h.address,
    COUNT(ur.id) AS readings_count,
    ROUND(SUM(ur.kwh_used), 2) AS total_kwh,
    ROUND(SUM(ur.estimated_cost), 2) AS total_cost
FROM households h
INNER JOIN users u ON u.id = h.user_id
INNER JOIN meters m ON m.household_id = h.id
INNER JOIN usage_records ur ON ur.meter_id = m.id
GROUP BY h.id, u.name, h.address
HAVING SUM(ur.kwh_used) > 0
ORDER BY total_kwh DESC;

-- Electrician performance with rating count filter (HAVING)
SELECT
    e.id AS electrician_id,
    u.name AS electrician_name,
    e.license_no,
    COUNT(sr.id) AS total_requests,
    SUM(CASE WHEN sr.status = 'resolved' THEN 1 ELSE 0 END) AS resolved_jobs,
    ROUND(AVG(r.rating), 2) AS avg_rating
FROM electricians e
INNER JOIN users u ON u.id = e.user_id
LEFT JOIN service_requests sr ON sr.electrician_id = e.id
LEFT JOIN service_ratings r ON r.service_request_id = sr.id
GROUP BY e.id, u.name, e.license_no
HAVING COUNT(sr.id) >= 1
ORDER BY resolved_jobs DESC, avg_rating DESC;

-- ----------------------------------------------------------------------------
-- 3. QUERYING THE DATABASE VIEWS
-- ----------------------------------------------------------------------------

SELECT * FROM vw_electrician_performance;
SELECT * FROM vw_household_usage_summary;
SELECT * FROM vw_service_request_details;

-- ----------------------------------------------------------------------------
-- 4. TRANSACTIONS (COMMIT AND ROLLBACK)
-- ----------------------------------------------------------------------------

-- Example A: Atomic status transition + audit log (COMMIT)
START TRANSACTION;

UPDATE service_requests
SET electrician_id = 1,
    status = 'assigned',
    updated_at = NOW()
WHERE id = 2 AND status = 'pending';

INSERT INTO service_request_events (service_request_id, user_id, status, note, created_at, updated_at)
VALUES (2, 1, 'assigned', 'Assigned via transaction demo.', NOW(), NOW());

COMMIT;

-- Example B: Rolled-back transaction (ROLLBACK leaves database unchanged)
START TRANSACTION;

INSERT INTO usage_records (meter_id, usage_date, kwh_used, estimated_cost, created_at, updated_at)
VALUES (1, '2026-12-31', 999.99, 11999.88, NOW(), NOW());

ROLLBACK;

-- Confirm '2026-12-31' was NOT saved:
SELECT * FROM usage_records WHERE usage_date = '2026-12-31';

-- ----------------------------------------------------------------------------
-- 5. CHECK CONSTRAINTS & SECURITY VERIFICATION
-- ----------------------------------------------------------------------------

-- Verify least-privilege grants for the application user:
SHOW GRANTS FOR 'electrack_app'@'localhost';

-- Verify CHECK constraints exist in INFORMATION_SCHEMA:
SELECT TABLE_NAME, CONSTRAINT_NAME
FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = 'electricity_system'
  AND CONSTRAINT_TYPE = 'CHECK'
ORDER BY TABLE_NAME, CONSTRAINT_NAME;
