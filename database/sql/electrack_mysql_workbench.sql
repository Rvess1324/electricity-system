-- ============================================================================
-- ElecTrack (Electricity Consumption & Electrician Service System)
-- Complete MySQL / MariaDB Physical Database Script for MySQL Workbench
-- Includes: Database, Tables (PK, FK, UNIQUE, NOT NULL, DEFAULT, CHECK, INDEX),
--           Views, Least-Privilege Security (GRANT / REVOKE), and Sample Data
-- ============================================================================

CREATE DATABASE IF NOT EXISTS electricity_system
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE electricity_system;

-- ----------------------------------------------------------------------------
-- 1. CORE TABLES (Teams, Users, Auth & Subtypes)
-- ----------------------------------------------------------------------------

DROP VIEW IF EXISTS vw_service_request_details;
DROP VIEW IF EXISTS vw_household_usage_summary;
DROP VIEW IF EXISTS vw_electrician_performance;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS service_ratings;
DROP TABLE IF EXISTS service_request_events;
DROP TABLE IF EXISTS service_requests;
DROP TABLE IF EXISTS saved_tips;
DROP TABLE IF EXISTS energy_tips;
DROP TABLE IF EXISTS plan_items;
DROP TABLE IF EXISTS energy_plans;
DROP TABLE IF EXISTS appliances;
DROP TABLE IF EXISTS usage_records;
DROP TABLE IF EXISTS meters;
DROP TABLE IF EXISTS electrician_documents;
DROP TABLE IF EXISTS electricians;
DROP TABLE IF EXISTS households;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS passkeys;
DROP TABLE IF EXISTS team_invitations;
DROP TABLE IF EXISTS team_members;
DROP TABLE IF EXISTS sessions;
DROP TABLE IF EXISTS password_reset_tokens;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS teams;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE teams (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    is_personal TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY teams_slug_unique (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NULL DEFAULT NULL,
    middle_name VARCHAR(100) NULL DEFAULT NULL,
    last_name VARCHAR(100) NULL DEFAULT NULL,
    email VARCHAR(255) NOT NULL,
    email_verified_at TIMESTAMP NULL DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    two_factor_secret TEXT NULL DEFAULT NULL,
    two_factor_recovery_codes TEXT NULL DEFAULT NULL,
    two_factor_confirmed_at TIMESTAMP NULL DEFAULT NULL,
    current_team_id BIGINT UNSIGNED NULL DEFAULT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'household',
    remember_token VARCHAR(100) NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY users_email_unique (email),
    CONSTRAINT users_current_team_id_foreign
        FOREIGN KEY (current_team_id) REFERENCES teams (id) ON DELETE SET NULL,
    CONSTRAINT chk_users_role
        CHECK (role IN ('admin', 'household', 'electrician'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_reset_tokens (
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sessions (
    id VARCHAR(255) NOT NULL,
    user_id BIGINT UNSIGNED NULL DEFAULT NULL,
    ip_address VARCHAR(45) NULL DEFAULT NULL,
    user_agent TEXT NULL DEFAULT NULL,
    payload LONGTEXT NOT NULL,
    last_activity INT NOT NULL,
    PRIMARY KEY (id),
    KEY sessions_user_id_index (user_id),
    KEY sessions_last_activity_index (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE team_members (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    team_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    role VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY team_members_team_id_user_id_unique (team_id, user_id),
    CONSTRAINT team_members_team_id_foreign
        FOREIGN KEY (team_id) REFERENCES teams (id) ON DELETE CASCADE,
    CONSTRAINT team_members_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE team_invitations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(64) NOT NULL,
    team_id BIGINT UNSIGNED NOT NULL,
    email VARCHAR(255) NOT NULL,
    role VARCHAR(255) NOT NULL,
    invited_by BIGINT UNSIGNED NOT NULL,
    expires_at TIMESTAMP NULL DEFAULT NULL,
    accepted_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY team_invitations_code_unique (code),
    CONSTRAINT team_invitations_team_id_foreign
        FOREIGN KEY (team_id) REFERENCES teams (id) ON DELETE CASCADE,
    CONSTRAINT team_invitations_invited_by_foreign
        FOREIGN KEY (invited_by) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE passkeys (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    credential_id VARCHAR(255) NOT NULL,
    credential JSON NOT NULL,
    last_used_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY passkeys_credential_id_unique (credential_id),
    KEY passkeys_user_id_index (user_id),
    CONSTRAINT passkeys_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admins (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    permissions VARCHAR(255) NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT admins_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE households (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    address VARCHAR(255) NOT NULL,
    phone_no VARCHAR(20) NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT households_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE electricians (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    license_no VARCHAR(50) NOT NULL,
    specialization VARCHAR(100) NULL DEFAULT NULL,
    phone_no VARCHAR(20) NULL DEFAULT NULL,
    address VARCHAR(255) NULL DEFAULT NULL,
    qualification_type VARCHAR(20) NULL DEFAULT NULL,
    years_experience SMALLINT UNSIGNED NULL DEFAULT NULL,
    service_area VARCHAR(255) NULL DEFAULT NULL,
    previous_work TEXT NULL DEFAULT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'approved',
    status_reason TEXT NULL DEFAULT NULL,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    reviewed_by BIGINT UNSIGNED NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT electricians_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT electricians_reviewed_by_foreign
        FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_electricians_status
        CHECK (status IN ('pending', 'approved', 'rejected', 'suspended'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE electrician_documents (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    electrician_id BIGINT UNSIGNED NOT NULL,
    type VARCHAR(20) NOT NULL,
    path VARCHAR(255) NULL DEFAULT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime VARCHAR(100) NOT NULL,
    size INT UNSIGNED NOT NULL,
    contents LONGTEXT NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT electrician_documents_electrician_id_foreign
        FOREIGN KEY (electrician_id) REFERENCES electricians (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. DOMAIN TABLES (Meters, Usage, Appliances, Plans, Tips, Service Requests)
-- ----------------------------------------------------------------------------

CREATE TABLE meters (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    household_id BIGINT UNSIGNED NOT NULL,
    meter_no VARCHAR(50) NOT NULL,
    meter_type VARCHAR(20) NOT NULL,
    installation_date DATE NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY meters_meter_no_unique (meter_no),
    CONSTRAINT meters_household_id_foreign
        FOREIGN KEY (household_id) REFERENCES households (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usage_records (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    meter_id BIGINT UNSIGNED NOT NULL,
    usage_date DATE NOT NULL,
    kwh_used DECIMAL(10, 2) NOT NULL,
    estimated_cost DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY usage_records_meter_id_usage_date_unique (meter_id, usage_date),
    CONSTRAINT usage_records_meter_id_foreign
        FOREIGN KEY (meter_id) REFERENCES meters (id) ON DELETE CASCADE,
    CONSTRAINT chk_usage_records_non_negative
        CHECK (kwh_used >= 0 AND estimated_cost >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE appliances (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    household_id BIGINT UNSIGNED NOT NULL,
    appliance_name VARCHAR(100) NOT NULL,
    wattage INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    hours_per_day DECIMAL(4, 2) NOT NULL,
    category VARCHAR(50) NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT appliances_household_id_foreign
        FOREIGN KEY (household_id) REFERENCES households (id) ON DELETE CASCADE,
    CONSTRAINT chk_appliances_valid
        CHECK (wattage > 0 AND quantity >= 1 AND hours_per_day >= 0 AND hours_per_day <= 24)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE energy_plans (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    household_id BIGINT UNSIGNED NOT NULL,
    plan_name VARCHAR(100) NOT NULL,
    monthly_kwh_target DECIMAL(10, 2) NOT NULL,
    monthly_budget DECIMAL(10, 2) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT energy_plans_household_id_foreign
        FOREIGN KEY (household_id) REFERENCES households (id) ON DELETE CASCADE,
    CONSTRAINT chk_energy_plans_valid
        CHECK (monthly_kwh_target >= 0 AND monthly_budget >= 0 AND end_date >= start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE plan_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    energy_plan_id BIGINT UNSIGNED NOT NULL,
    appliance_id BIGINT UNSIGNED NOT NULL,
    planned_hours_per_day DECIMAL(4, 2) NOT NULL,
    priority VARCHAR(10) NOT NULL DEFAULT 'medium',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT plan_items_energy_plan_id_foreign
        FOREIGN KEY (energy_plan_id) REFERENCES energy_plans (id) ON DELETE CASCADE,
    CONSTRAINT plan_items_appliance_id_foreign
        FOREIGN KEY (appliance_id) REFERENCES appliances (id) ON DELETE CASCADE,
    CONSTRAINT chk_plan_items_hours
        CHECK (planned_hours_per_day >= 0 AND planned_hours_per_day <= 24)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE energy_tips (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id BIGINT UNSIGNED NULL DEFAULT NULL,
    title VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(50) NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT energy_tips_admin_id_foreign
        FOREIGN KEY (admin_id) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE saved_tips (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    household_id BIGINT UNSIGNED NOT NULL,
    energy_tip_id BIGINT UNSIGNED NOT NULL,
    saved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY saved_tips_household_id_energy_tip_id_unique (household_id, energy_tip_id),
    CONSTRAINT saved_tips_household_id_foreign
        FOREIGN KEY (household_id) REFERENCES households (id) ON DELETE CASCADE,
    CONSTRAINT saved_tips_energy_tip_id_foreign
        FOREIGN KEY (energy_tip_id) REFERENCES energy_tips (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE service_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    household_id BIGINT UNSIGNED NOT NULL,
    meter_id BIGINT UNSIGNED NOT NULL,
    electrician_id BIGINT UNSIGNED NULL DEFAULT NULL,
    issue_description TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    requested_date DATE NOT NULL,
    resolved_date DATE NULL DEFAULT NULL,
    scheduled_at TIMESTAMP NULL DEFAULT NULL,
    completion_notes TEXT NULL DEFAULT NULL,
    cancel_reason VARCHAR(255) NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY service_requests_status_index (status),
    KEY service_requests_electrician_id_status_index (electrician_id, status),
    CONSTRAINT service_requests_household_id_foreign
        FOREIGN KEY (household_id) REFERENCES households (id) ON DELETE CASCADE,
    CONSTRAINT service_requests_meter_id_foreign
        FOREIGN KEY (meter_id) REFERENCES meters (id) ON DELETE CASCADE,
    CONSTRAINT service_requests_electrician_id_foreign
        FOREIGN KEY (electrician_id) REFERENCES electricians (id) ON DELETE SET NULL,
    CONSTRAINT chk_service_requests_status
        CHECK (status IN ('pending', 'assigned', 'accepted', 'in_progress', 'resolved', 'cancelled'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE service_request_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    service_request_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL DEFAULT NULL,
    status VARCHAR(20) NOT NULL,
    note TEXT NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY service_request_events_service_request_id_id_index (service_request_id, id),
    CONSTRAINT service_request_events_service_request_id_foreign
        FOREIGN KEY (service_request_id) REFERENCES service_requests (id) ON DELETE CASCADE,
    CONSTRAINT service_request_events_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE service_ratings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    service_request_id BIGINT UNSIGNED NOT NULL,
    household_id BIGINT UNSIGNED NOT NULL,
    electrician_id BIGINT UNSIGNED NULL DEFAULT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY service_ratings_service_request_id_unique (service_request_id),
    KEY service_ratings_electrician_id_index (electrician_id),
    CONSTRAINT service_ratings_service_request_id_foreign
        FOREIGN KEY (service_request_id) REFERENCES service_requests (id) ON DELETE CASCADE,
    CONSTRAINT service_ratings_household_id_foreign
        FOREIGN KEY (household_id) REFERENCES households (id) ON DELETE CASCADE,
    CONSTRAINT service_ratings_electrician_id_foreign
        FOREIGN KEY (electrician_id) REFERENCES electricians (id) ON DELETE SET NULL,
    CONSTRAINT chk_service_ratings_range
        CHECK (rating >= 1 AND rating <= 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
    id CHAR(36) NOT NULL,
    type VARCHAR(255) NOT NULL,
    notifiable_type VARCHAR(255) NOT NULL,
    notifiable_id BIGINT UNSIGNED NOT NULL,
    data TEXT NOT NULL,
    read_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY notifications_notifiable_type_notifiable_id_index (notifiable_type, notifiable_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
    `key` VARCHAR(100) NOT NULL,
    value TEXT NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. DATABASE VIEWS (Reporting & Summaries)
-- ----------------------------------------------------------------------------

CREATE VIEW vw_electrician_performance AS
SELECT
    e.id AS electrician_id,
    u.name AS electrician_name,
    e.license_no,
    e.status AS approval_status,
    COUNT(DISTINCT CASE WHEN sr.status = 'resolved' THEN sr.id END) AS resolved_jobs,
    COUNT(DISTINCT CASE WHEN sr.status IN ('assigned', 'accepted', 'in_progress') THEN sr.id END) AS active_jobs,
    COUNT(r.id) AS rating_count,
    ROUND(AVG(r.rating), 2) AS avg_rating
FROM electricians e
INNER JOIN users u ON u.id = e.user_id
LEFT JOIN service_requests sr ON sr.electrician_id = e.id
LEFT JOIN service_ratings r ON r.service_request_id = sr.id
GROUP BY e.id, u.name, e.license_no, e.status;

CREATE VIEW vw_household_usage_summary AS
SELECT
    h.id AS household_id,
    u.name AS household_name,
    h.address,
    COUNT(DISTINCT m.id) AS meter_count,
    COUNT(ur.id) AS reading_count,
    COALESCE(SUM(ur.kwh_used), 0) AS total_kwh,
    COALESCE(SUM(ur.estimated_cost), 0) AS total_estimated_cost
FROM households h
INNER JOIN users u ON u.id = h.user_id
LEFT JOIN meters m ON m.household_id = h.id
LEFT JOIN usage_records ur ON ur.meter_id = m.id
GROUP BY h.id, u.name, h.address;

CREATE VIEW vw_service_request_details AS
SELECT
    sr.id AS service_request_id,
    hu.name AS household_name,
    h.address AS household_address,
    m.meter_no,
    eu.name AS electrician_name,
    sr.status,
    sr.requested_date,
    sr.resolved_date,
    sr.scheduled_at,
    sr.issue_description
FROM service_requests sr
INNER JOIN households h ON h.id = sr.household_id
INNER JOIN users hu ON hu.id = h.user_id
INNER JOIN meters m ON m.id = sr.meter_id
LEFT JOIN electricians e ON e.id = sr.electrician_id
LEFT JOIN users eu ON eu.id = e.user_id;

-- ----------------------------------------------------------------------------
-- 4. DATABASE SECURITY & LEAST-PRIVILEGE ACCESS CONTROL (GRANT / REVOKE)
-- ----------------------------------------------------------------------------
-- Creates a dedicated application database account with ONLY DML + VIEW read
-- rights (SELECT, INSERT, UPDATE, DELETE, SHOW VIEW) and revokes schema/admin
-- privileges (DROP, ALTER, CREATE, REFERENCES, INDEX, TRIGGER, etc.).

CREATE USER IF NOT EXISTS 'electrack_app'@'localhost' IDENTIFIED BY 'ElecTrackApp#2026';
CREATE USER IF NOT EXISTS 'electrack_app'@'127.0.0.1' IDENTIFIED BY 'ElecTrackApp#2026';

GRANT ALL PRIVILEGES ON electricity_system.* TO 'electrack_app'@'localhost';
GRANT ALL PRIVILEGES ON electricity_system.* TO 'electrack_app'@'127.0.0.1';

REVOKE CREATE, DROP, ALTER, INDEX, REFERENCES, CREATE VIEW, CREATE ROUTINE, ALTER ROUTINE, EVENT, TRIGGER, GRANT OPTION
    ON electricity_system.* FROM 'electrack_app'@'localhost';
REVOKE CREATE, DROP, ALTER, INDEX, REFERENCES, CREATE VIEW, CREATE ROUTINE, ALTER ROUTINE, EVENT, TRIGGER, GRANT OPTION
    ON electricity_system.* FROM 'electrack_app'@'127.0.0.1';

GRANT SELECT, INSERT, UPDATE, DELETE, SHOW VIEW ON electricity_system.* TO 'electrack_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE, SHOW VIEW ON electricity_system.* TO 'electrack_app'@'127.0.0.1';

FLUSH PRIVILEGES;

-- ----------------------------------------------------------------------------
-- 5. SAMPLE RELATIONAL DATA (Transaction-wrapped)
-- ----------------------------------------------------------------------------

START TRANSACTION;

INSERT INTO teams (id, name, slug, is_personal, created_at, updated_at) VALUES
(1, 'Admin User''s Team', 'admin-users-team', 1, NOW(), NOW()),
(2, 'Juan Dela Cruz''s Team', 'juan-dela-cruzs-team', 1, NOW(), NOW()),
(3, 'Pedro Santos''s Team', 'pedro-santoss-team', 1, NOW(), NOW());

-- Password for sample users below is: password
INSERT INTO users (id, name, first_name, middle_name, last_name, email, email_verified_at, password, current_team_id, role, created_at, updated_at) VALUES
(1, 'Admin User', 'Admin', NULL, 'User', 'admin@example.com', NOW(), '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 'admin', NOW(), NOW()),
(2, 'Juan Dela Cruz', 'Juan', NULL, 'Dela Cruz', 'household@example.com', NOW(), '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'household', NOW(), NOW()),
(3, 'Pedro Santos', 'Pedro', NULL, 'Santos', 'electrician@example.com', NOW(), '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, 'electrician', NOW(), NOW());

INSERT INTO team_members (team_id, user_id, role, created_at, updated_at) VALUES
(1, 1, 'owner', NOW(), NOW()),
(2, 2, 'owner', NOW(), NOW()),
(3, 3, 'owner', NOW(), NOW());

INSERT INTO admins (id, user_id, permissions, created_at, updated_at) VALUES
(1, 1, 'all', NOW(), NOW());

INSERT INTO households (id, user_id, address, phone_no, created_at, updated_at) VALUES
(1, 2, 'Zamboanga City', '09123456789', NOW(), NOW());

INSERT INTO electricians (id, user_id, license_no, specialization, qualification_type, years_experience, status, reviewed_at, reviewed_by, created_at, updated_at) VALUES
(1, 3, 'EL-2024-001', 'Residential wiring', 'prc', 5, 'approved', NOW(), 1, NOW(), NOW());

INSERT INTO meters (id, household_id, meter_no, meter_type, installation_date, created_at, updated_at) VALUES
(1, 1, 'MTR-1001', 'Single-phase', '2024-01-15', NOW(), NOW());

INSERT INTO usage_records (meter_id, usage_date, kwh_used, estimated_cost, created_at, updated_at) VALUES
(1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 8.50, 102.00, NOW(), NOW()),
(1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 9.20, 110.40, NOW(), NOW()),
(1, CURDATE(), 7.80, 93.60, NOW(), NOW());

INSERT INTO appliances (id, household_id, appliance_name, wattage, quantity, hours_per_day, category, created_at, updated_at) VALUES
(1, 1, 'Refrigerator', 150, 1, 24.00, 'Kitchen', NOW(), NOW()),
(2, 1, 'Electric Fan', 60, 2, 10.00, 'Cooling', NOW(), NOW());

INSERT INTO energy_plans (id, household_id, plan_name, monthly_kwh_target, monthly_budget, start_date, end_date, created_at, updated_at) VALUES
(1, 1, 'Monthly Saving Plan', 300.00, 3600.00, DATE_FORMAT(CURDATE(), '%Y-%m-01'), LAST_DAY(CURDATE()), NOW(), NOW());

INSERT INTO plan_items (energy_plan_id, appliance_id, planned_hours_per_day, priority, created_at, updated_at) VALUES
(1, 1, 24.00, 'high', NOW(), NOW()),
(1, 2, 8.00, 'medium', NOW(), NOW());

INSERT INTO energy_tips (id, admin_id, title, description, category, created_at, updated_at) VALUES
(1, 1, 'Unplug idle devices', 'Devices on standby still use power. Unplug chargers and TVs when not in use.', 'Other', NOW(), NOW()),
(2, 1, 'Clean AC and fan blades', 'Dust makes cooling motors work harder and draw more electricity.', 'Cooling', NOW(), NOW());

INSERT INTO saved_tips (household_id, energy_tip_id, saved_at, created_at, updated_at) VALUES
(1, 1, NOW(), NOW(), NOW());

INSERT INTO service_requests (id, household_id, meter_id, electrician_id, issue_description, status, requested_date, resolved_date, completion_notes, created_at, updated_at) VALUES
(1, 1, 1, 1, 'Main breaker trips intermittently when aircon starts.', 'resolved', DATE_SUB(CURDATE(), INTERVAL 3 DAY), CURDATE(), 'Replaced worn 30A breaker and tightened terminal lugs.', NOW(), NOW()),
(2, 1, 1, NULL, 'Bedroom outlet sparks when plugging in fan.', 'pending', CURDATE(), NULL, NULL, NOW(), NOW());

INSERT INTO service_request_events (service_request_id, user_id, status, note, created_at, updated_at) VALUES
(1, 2, 'pending', 'Service request submitted by household.', NOW(), NOW()),
(1, 1, 'assigned', 'Assigned to Pedro Santos.', NOW(), NOW()),
(1, 3, 'in_progress', 'Inspecting main panel.', NOW(), NOW()),
(1, 3, 'resolved', 'Replaced worn 30A breaker and tightened terminal lugs.', NOW(), NOW()),
(2, 2, 'pending', 'Service request submitted by household.', NOW(), NOW());

INSERT INTO service_ratings (service_request_id, household_id, electrician_id, rating, comment, created_at, updated_at) VALUES
(1, 1, 1, 5, 'Fast and professional repair.', NOW(), NOW());

INSERT INTO settings (`key`, value, created_at, updated_at) VALUES
('electricity_rate', '12.00', NOW(), NOW());

COMMIT;
