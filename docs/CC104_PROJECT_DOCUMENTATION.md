# ElecTrack — CC104 Information Management Project Documentation

**System Title:** ElecTrack (Electricity Consumption & Electrician Service Management System)  
**Technology Stack:** Laravel 13 (PHP 8.3+), Inertia.js, React 19 + TypeScript, Tailwind CSS v4, MySQL / MariaDB / PostgreSQL / SQLite

---

## 1. System Overview

**ElecTrack** is a web-based information management system designed to help households monitor their electricity consumption, plan monthly kWh and budget targets, discover appliance-matched energy-saving tips, and request qualified electricians for electrical inspection and repair. Administrators oversee electrician credential verification, service request dispatch, system electricity rates, and analytical reporting.

### User Roles

1. **Administrator (`admin`)**: Reviews electrician applications and supporting documents, approves/rejects/suspends electricians, manages households, assigns/cancels service requests, curates energy-saving tips, sets the peso-per-kWh rate, and views system-wide reports.
2. **Household (`household`)**: Registers electricity meters, records daily kWh readings, logs appliances, creates energy-saving plans, saves energy tips, submits service requests, and rates resolved services.
3. **Electrician (`electrician`)**: Submits license/qualification details and verification documents, tracks approval status, accepts assigned jobs, updates job progress (`in_progress` → `resolved`), and views performance ratings.

---

## 2. Business Rules

1. **User & Role Specialization (Supertype/Subtype)**
    - Every account in `users` has a `role` (`admin`, `household`, or `electrician`) and a corresponding subtype record in `admins`, `households`, or `electricians`.
    - Each user email address is unique across the system, and passwords are stored using secure one-way hashing (`bcrypt`).
2. **Meters & Daily Usage Records**
    - Every meter belongs to one household and has a unique `meter_no`.
    - A meter can have at most **one** usage reading per `usage_date` (`UNIQUE(meter_id, usage_date)`).
    - `kwh_used` and `estimated_cost` must be non-negative (`>= 0`).
3. **Appliances & Energy Plans**
    - Each appliance belongs to a household and must have `wattage > 0`, `quantity >= 1`, and `0 <= hours_per_day <= 24`.
    - Each energy plan defines a `start_date`, `end_date` (`end_date >= start_date`), `monthly_kwh_target >= 0`, and `monthly_budget >= 0`.
    - `plan_items` resolves the many-to-many relationship between `energy_plans` and `appliances`, storing `planned_hours_per_day` (`0..24`) and `priority` (`low`, `medium`, `high`).
4. **Energy Tips & Saved Tips**
    - Energy tips are created by admins (`admin_id` uses `ON DELETE SET NULL` so tips remain available even if an admin record is removed).
    - A household may save a specific energy tip only once (`UNIQUE(household_id, energy_tip_id)`).
5. **Electrician Application & Verification**
    - Electricians have an approval lifecycle: `pending` → `approved` / `rejected` / `suspended`.
    - Only `approved` electricians (enforced by `EnsureElectricianApproved` middleware) can access the electrician dashboard and accept/resolve service requests.
    - Uploaded credentials are stored privately in `electrician_documents` (either on disk or in the database `contents` column) and are accessible only to the owning electrician and admins.
6. **Service Request Lifecycle & Audit History**
    - A household submits a service request tied to one of its meters (`status = 'pending'`).
    - Status transitions follow a strict state machine enforced inside a database transaction (`DB::transaction`):
        - `pending` → `assigned` | `cancelled`
        - `assigned` → `assigned` (reassignment) | `accepted` | `cancelled`
        - `accepted` → `assigned` | `in_progress` | `cancelled`
        - `in_progress` → `resolved` | `cancelled`
    - Every transition atomically updates `service_requests` and inserts an audit row into `service_request_events`.
7. **Service Ratings**
    - Only a `resolved` service request can be rated, and each service request can have at most **one** rating (`UNIQUE(service_request_id)`).
    - Rating values must fall within `1` to `5` (`CHECK (rating >= 1 AND rating <= 5)`).

---

## 3. Conceptual Data Model (EERD)

The system uses a **Supertype/Subtype** pattern centered on `USERS` (`ADMINS`, `HOUSEHOLDS`, `ELECTRICIANS`), paired with associative entities `SAVED_TIPS` and `PLAN_ITEMS`.

```mermaid
erDiagram
    USERS ||--o| ADMINS : "is_a (1:0..1)"
    USERS ||--o| HOUSEHOLDS : "is_a (1:0..1)"
    USERS ||--o| ELECTRICIANS : "is_a (1:0..1)"
    USERS ||--o{ SERVICE_REQUEST_EVENTS : "logs"
    USERS ||--o{ ELECTRICIANS : "reviews (reviewed_by)"

    ADMINS ||--o{ ENERGY_TIPS : "creates"
    HOUSEHOLDS ||--o{ METERS : "owns"
    HOUSEHOLDS ||--o{ APPLIANCES : "registers"
    HOUSEHOLDS ||--o{ ENERGY_PLANS : "creates"
    HOUSEHOLDS ||--o{ SAVED_TIPS : "saves"
    ENERGY_TIPS ||--o{ SAVED_TIPS : "saved_by"

    METERS ||--o{ USAGE_RECORDS : "records"
    METERS ||--o{ SERVICE_REQUESTS : "subject_of"
    HOUSEHOLDS ||--o{ SERVICE_REQUESTS : "submits"
    ELECTRICIANS ||--o{ SERVICE_REQUESTS : "assigned_to"
    ELECTRICIANS ||--o{ ELECTRICIAN_DOCUMENTS : "uploads"

    ENERGY_PLANS ||--o{ PLAN_ITEMS : "contains"
    APPLIANCES ||--o{ PLAN_ITEMS : "scheduled_in"

    SERVICE_REQUESTS ||--o{ SERVICE_REQUEST_EVENTS : "tracks"
    SERVICE_REQUESTS ||--o| SERVICE_RATINGS : "receives"
    HOUSEHOLDS ||--o{ SERVICE_RATINGS : "writes"
    ELECTRICIANS ||--o{ SERVICE_RATINGS : "rated_in"
```

---

## 4. Logical Design & Normalization (3NF)

Every relation in the ElecTrack schema satisfies **First, Second, and Third Normal Form (3NF)**:

1. **1NF (Atomic Values & No Repeating Groups):**
    - Multi-valued user names are decomposed into `first_name`, `middle_name`, and `last_name` (with `name` maintained by the application for Laravel authentication display compatibility).
    - Daily meter readings (`usage_records`), status transition logs (`service_request_events`), and uploaded verification files (`electrician_documents`) are separated into their own child tables rather than stored as lists inside parent tables.
2. **2NF (No Partial Dependencies):**
    - All tables use single-column primary keys (`id`, `uuid`, or `key`), eliminating partial key dependencies.
    - Composite business keys are enforced with `UNIQUE` constraints (`(meter_id, usage_date)`, `(household_id, energy_tip_id)`).
3. **3NF (No Transitive Dependencies):**
    - Role-specific attributes live strictly in their subtype tables (`admins.permissions`, `households.address`, `electricians.license_no`), not in `users`.
    - Many-to-many relationships are decomposed into associative tables (`saved_tips` and `plan_items` with junction-specific attributes `saved_at`, `planned_hours_per_day`, and `priority`).
    - System-wide configuration (`electricity_rate`) is stored in `settings` rather than duplicated on unrelated records.

---

## 5. Physical Database Design & Data Dictionary

### Summary of Constraints & Optimization

- **Primary Keys:** Surrogate `BIGINT UNSIGNED AUTO_INCREMENT` (`id`) on domain tables; `CHAR(36)` UUID on `notifications`; `VARCHAR(100)` (`key`) on `settings`.
- **Foreign Keys:** Enforced on all relationships with explicit `ON DELETE CASCADE` (owned child records) or `ON DELETE SET NULL` (historical attribution such as `energy_tips.admin_id`, `service_requests.electrician_id`, `electricians.reviewed_by`, `service_request_events.user_id`).
- **Unique Constraints:** `users(email)`, `meters(meter_no)`, `usage_records(meter_id, usage_date)`, `saved_tips(household_id, energy_tip_id)`, `service_ratings(service_request_id)`, `teams(slug)`, `team_members(team_id, user_id)`, `team_invitations(code)`, `passkeys(credential_id)`.
- **Check Constraints:** Enforced at the DB level (MySQL 8+/MariaDB 10.2+/PostgreSQL) for rating range (`1..5`), non-negative kWh/cost/targets, valid appliance wattage/quantity/hours (`0..24`), valid plan date range (`end_date >= start_date`), and valid status enums.
- **Indexes:** `service_requests(status)`, `service_requests(electrician_id, status)`, `service_request_events(service_request_id, id)`, `service_ratings(electrician_id)`, `notifications(notifiable_type, notifiable_id)`.
- **Views:** `vw_electrician_performance`, `vw_household_usage_summary`, `vw_service_request_details`.

### Data Dictionary (Business Tables)

#### `users`

| Column                      | Type              | Constraints                            | Description                            |
| :-------------------------- | :---------------- | :------------------------------------- | :------------------------------------- |
| `id`                        | `BIGINT UNSIGNED` | PK, NOT NULL, AUTO_INCREMENT           | Unique user identifier                 |
| `name`                      | `VARCHAR(255)`    | NOT NULL                               | Full display name                      |
| `first_name`                | `VARCHAR(100)`    | NULL                                   | Given name                             |
| `middle_name`               | `VARCHAR(100)`    | NULL                                   | Middle name                            |
| `last_name`                 | `VARCHAR(100)`    | NULL                                   | Family name                            |
| `email`                     | `VARCHAR(255)`    | UNIQUE, NOT NULL                       | Login email address                    |
| `email_verified_at`         | `TIMESTAMP`       | NULL                                   | Verification timestamp                 |
| `password`                  | `VARCHAR(255)`    | NOT NULL                               | Bcrypt password hash                   |
| `current_team_id`           | `BIGINT UNSIGNED` | FK → `teams.id` (SET NULL), NULL       | Active starter-kit team                |
| `role`                      | `VARCHAR(20)`     | NOT NULL, DEFAULT `'household'`, CHECK | `admin`, `household`, or `electrician` |
| `created_at` / `updated_at` | `TIMESTAMP`       | NULL                                   | Record audit timestamps                |

#### `admins`

| Column        | Type              | Constraints                         | Description            |
| :------------ | :---------------- | :---------------------------------- | :--------------------- |
| `id`          | `BIGINT UNSIGNED` | PK, NOT NULL, AUTO_INCREMENT        | Admin profile ID       |
| `user_id`     | `BIGINT UNSIGNED` | FK → `users.id` (CASCADE), NOT NULL | Linked user account    |
| `permissions` | `VARCHAR(255)`    | NULL                                | Admin permission scope |

#### `households`

| Column     | Type              | Constraints                         | Description                     |
| :--------- | :---------------- | :---------------------------------- | :------------------------------ |
| `id`       | `BIGINT UNSIGNED` | PK, NOT NULL, AUTO_INCREMENT        | Household profile ID            |
| `user_id`  | `BIGINT UNSIGNED` | FK → `users.id` (CASCADE), NOT NULL | Linked user account             |
| `address`  | `VARCHAR(255)`    | NOT NULL                            | Service street/barangay address |
| `phone_no` | `VARCHAR(20)`     | NULL                                | Contact phone number            |

#### `electricians`

| Column               | Type                | Constraints                           | Description                                    |
| :------------------- | :------------------ | :------------------------------------ | :--------------------------------------------- |
| `id`                 | `BIGINT UNSIGNED`   | PK, NOT NULL, AUTO_INCREMENT          | Electrician profile ID                         |
| `user_id`            | `BIGINT UNSIGNED`   | FK → `users.id` (CASCADE), NOT NULL   | Linked user account                            |
| `license_no`         | `VARCHAR(50)`       | NOT NULL                              | PRC / TESDA license number                     |
| `specialization`     | `VARCHAR(100)`      | NULL                                  | Area of electrical work                        |
| `phone_no`           | `VARCHAR(20)`       | NULL                                  | Contact phone number                           |
| `address`            | `VARCHAR(255)`      | NULL                                  | Electrician address                            |
| `qualification_type` | `VARCHAR(20)`       | NULL                                  | Credential category (`prc`, `tesda`)           |
| `years_experience`   | `SMALLINT UNSIGNED` | NULL                                  | Years of field experience                      |
| `service_area`       | `VARCHAR(255)`      | NULL                                  | Coverage area                                  |
| `previous_work`      | `TEXT`              | NULL                                  | Prior work summary                             |
| `status`             | `VARCHAR(20)`       | NOT NULL, DEFAULT `'approved'`, CHECK | `pending`, `approved`, `rejected`, `suspended` |
| `status_reason`      | `TEXT`              | NULL                                  | Reason for rejection/suspension                |
| `reviewed_at`        | `TIMESTAMP`         | NULL                                  | Review timestamp                               |
| `reviewed_by`        | `BIGINT UNSIGNED`   | FK → `users.id` (SET NULL), NULL      | Reviewing administrator                        |

#### `electrician_documents`

| Column           | Type              | Constraints                                | Description                           |
| :--------------- | :---------------- | :----------------------------------------- | :------------------------------------ |
| `id`             | `BIGINT UNSIGNED` | PK, NOT NULL, AUTO_INCREMENT               | Document ID                           |
| `electrician_id` | `BIGINT UNSIGNED` | FK → `electricians.id` (CASCADE), NOT NULL | Owning electrician                    |
| `type`           | `VARCHAR(20)`     | NOT NULL                                   | Document type (`license`, `id`, etc.) |
| `path`           | `VARCHAR(255)`    | NULL                                       | Disk storage path (if file-backed)    |
| `original_name`  | `VARCHAR(255)`    | NOT NULL                                   | Original uploaded filename            |
| `mime`           | `VARCHAR(100)`    | NOT NULL                                   | MIME content type                     |
| `size`           | `INT UNSIGNED`    | NOT NULL                                   | File size in bytes                    |
| `contents`       | `LONGTEXT`        | NULL                                       | Base64 payload (if DB-backed)         |

#### `meters`

| Column              | Type              | Constraints                              | Description                         |
| :------------------ | :---------------- | :--------------------------------------- | :---------------------------------- |
| `id`                | `BIGINT UNSIGNED` | PK, NOT NULL, AUTO_INCREMENT             | Meter ID                            |
| `household_id`      | `BIGINT UNSIGNED` | FK → `households.id` (CASCADE), NOT NULL | Owning household                    |
| `meter_no`          | `VARCHAR(50)`     | UNIQUE, NOT NULL                         | Electric meter serial/number        |
| `meter_type`        | `VARCHAR(20)`     | NOT NULL                                 | e.g., `Single-phase`, `Three-phase` |
| `installation_date` | `DATE`            | NOT NULL                                 | Date installed                      |

#### `usage_records`

| Column           | Type              | Constraints                          | Description             |
| :--------------- | :---------------- | :----------------------------------- | :---------------------- |
| `id`             | `BIGINT UNSIGNED` | PK, NOT NULL, AUTO_INCREMENT         | Reading ID              |
| `meter_id`       | `BIGINT UNSIGNED` | FK → `meters.id` (CASCADE), NOT NULL | Associated meter        |
| `usage_date`     | `DATE`            | NOT NULL, UNIQUE with `meter_id`     | Reading date            |
| `kwh_used`       | `DECIMAL(10,2)`   | NOT NULL, CHECK (`>= 0`)             | Recorded kilowatt-hours |
| `estimated_cost` | `DECIMAL(10,2)`   | NOT NULL, CHECK (`>= 0`)             | Estimated cost in PHP   |

#### `appliances`

| Column           | Type              | Constraints                              | Description               |
| :--------------- | :---------------- | :--------------------------------------- | :------------------------ |
| `id`             | `BIGINT UNSIGNED` | PK, NOT NULL, AUTO_INCREMENT             | Appliance ID              |
| `household_id`   | `BIGINT UNSIGNED` | FK → `households.id` (CASCADE), NOT NULL | Owning household          |
| `appliance_name` | `VARCHAR(100)`    | NOT NULL                                 | Name of appliance         |
| `wattage`        | `INT UNSIGNED`    | NOT NULL, CHECK (`> 0`)                  | Power rating in watts     |
| `quantity`       | `INT UNSIGNED`    | NOT NULL, DEFAULT `1`, CHECK (`>= 1`)    | Number of units           |
| `hours_per_day`  | `DECIMAL(4,2)`    | NOT NULL, CHECK (`0..24`)                | Daily usage hours         |
| `category`       | `VARCHAR(50)`     | NULL                                     | Category for tip matching |

#### `energy_plans` & `plan_items`

| Table          | Column                    | Type              | Constraints                                | Description             |
| :------------- | :------------------------ | :---------------- | :----------------------------------------- | :---------------------- |
| `energy_plans` | `id`                      | `BIGINT UNSIGNED` | PK, NOT NULL                               | Plan ID                 |
| `energy_plans` | `household_id`            | `BIGINT UNSIGNED` | FK → `households.id` (CASCADE), NOT NULL   | Owning household        |
| `energy_plans` | `plan_name`               | `VARCHAR(100)`    | NOT NULL                                   | Plan title              |
| `energy_plans` | `monthly_kwh_target`      | `DECIMAL(10,2)`   | NOT NULL, CHECK (`>= 0`)                   | Target monthly kWh      |
| `energy_plans` | `monthly_budget`          | `DECIMAL(10,2)`   | NOT NULL, CHECK (`>= 0`)                   | Target monthly budget   |
| `energy_plans` | `start_date` / `end_date` | `DATE`            | NOT NULL, CHECK (`end >= start`)           | Plan active window      |
| `plan_items`   | `id`                      | `BIGINT UNSIGNED` | PK, NOT NULL                               | Plan item ID            |
| `plan_items`   | `energy_plan_id`          | `BIGINT UNSIGNED` | FK → `energy_plans.id` (CASCADE), NOT NULL | Parent energy plan      |
| `plan_items`   | `appliance_id`            | `BIGINT UNSIGNED` | FK → `appliances.id` (CASCADE), NOT NULL   | Target appliance        |
| `plan_items`   | `planned_hours_per_day`   | `DECIMAL(4,2)`    | NOT NULL, CHECK (`0..24`)                  | Planned daily hours     |
| `plan_items`   | `priority`                | `VARCHAR(10)`     | NOT NULL, DEFAULT `'medium'`               | `low`, `medium`, `high` |

#### `energy_tips` & `saved_tips`

| Table         | Column          | Type              | Constraints                               | Description                 |
| :------------ | :-------------- | :---------------- | :---------------------------------------- | :-------------------------- |
| `energy_tips` | `id`            | `BIGINT UNSIGNED` | PK, NOT NULL                              | Tip ID                      |
| `energy_tips` | `admin_id`      | `BIGINT UNSIGNED` | FK → `admins.id` (SET NULL), NULL         | Authoring admin             |
| `energy_tips` | `title`         | `VARCHAR(100)`    | NOT NULL                                  | Tip headline                |
| `energy_tips` | `description`   | `TEXT`            | NOT NULL                                  | Tip guidance                |
| `energy_tips` | `category`      | `VARCHAR(50)`     | NULL                                      | Matching appliance category |
| `saved_tips`  | `id`            | `BIGINT UNSIGNED` | PK, NOT NULL                              | Bookmark ID                 |
| `saved_tips`  | `household_id`  | `BIGINT UNSIGNED` | FK → `households.id` (CASCADE), NOT NULL  | Saving household            |
| `saved_tips`  | `energy_tip_id` | `BIGINT UNSIGNED` | FK → `energy_tips.id` (CASCADE), NOT NULL | Saved tip                   |
| `saved_tips`  | `saved_at`      | `TIMESTAMP`       | NOT NULL, DEFAULT `CURRENT_TIMESTAMP`     | When bookmarked             |

#### `service_requests`, `service_request_events`, `service_ratings`, `settings`, `notifications`

| Table                    | Column                                                              | Type                        | Constraints                                            | Description                             |
| :----------------------- | :------------------------------------------------------------------ | :-------------------------- | :----------------------------------------------------- | :-------------------------------------- |
| `service_requests`       | `id`                                                                | `BIGINT UNSIGNED`           | PK, NOT NULL                                           | Request ID                              |
| `service_requests`       | `household_id`                                                      | `BIGINT UNSIGNED`           | FK → `households.id` (CASCADE), NOT NULL               | Requesting household                    |
| `service_requests`       | `meter_id`                                                          | `BIGINT UNSIGNED`           | FK → `meters.id` (CASCADE), NOT NULL                   | Related meter                           |
| `service_requests`       | `electrician_id`                                                    | `BIGINT UNSIGNED`           | FK → `electricians.id` (SET NULL), NULL                | Assigned electrician                    |
| `service_requests`       | `issue_description`                                                 | `TEXT`                      | NOT NULL                                               | Problem description                     |
| `service_requests`       | `status`                                                            | `VARCHAR(20)`               | NOT NULL, INDEX, DEFAULT `'pending'`, CHECK            | Workflow status                         |
| `service_requests`       | `requested_date` / `resolved_date`                                  | `DATE`                      | `requested_date` NOT NULL; `resolved_date` NULL        | Submission & completion dates           |
| `service_requests`       | `scheduled_at`                                                      | `TIMESTAMP`                 | NULL                                                   | Appointment timestamp                   |
| `service_requests`       | `completion_notes` / `cancel_reason`                                | `TEXT` / `VARCHAR(255)`     | NULL                                                   | Resolution notes or cancellation reason |
| `service_request_events` | `id`                                                                | `BIGINT UNSIGNED`           | PK, NOT NULL                                           | Event ID                                |
| `service_request_events` | `service_request_id`                                                | `BIGINT UNSIGNED`           | FK → `service_requests.id` (CASCADE), NOT NULL         | Parent service request                  |
| `service_request_events` | `user_id`                                                           | `BIGINT UNSIGNED`           | FK → `users.id` (SET NULL), NULL                       | Acting user                             |
| `service_request_events` | `status` / `note`                                                   | `VARCHAR(20)` / `TEXT`      | `status` NOT NULL                                      | Recorded status & note                  |
| `service_ratings`        | `id`                                                                | `BIGINT UNSIGNED`           | PK, NOT NULL                                           | Rating ID                               |
| `service_ratings`        | `service_request_id`                                                | `BIGINT UNSIGNED`           | FK → `service_requests.id` (CASCADE), UNIQUE, NOT NULL | Rated request                           |
| `service_ratings`        | `household_id`                                                      | `BIGINT UNSIGNED`           | FK → `households.id` (CASCADE), NOT NULL               | Rating household                        |
| `service_ratings`        | `electrician_id`                                                    | `BIGINT UNSIGNED`           | FK → `electricians.id` (SET NULL), INDEX, NULL         | Rated electrician                       |
| `service_ratings`        | `rating` / `comment`                                                | `TINYINT UNSIGNED` / `TEXT` | `rating` NOT NULL, CHECK (`1..5`)                      | 1–5 star score & feedback               |
| `settings`               | `key` / `value`                                                     | `VARCHAR(100)` / `TEXT`     | `key` PK, NOT NULL                                     | Key-value rate configuration            |
| `notifications`          | `id`, `type`, `notifiable_type`, `notifiable_id`, `data`, `read_at` | `CHAR(36)` PK, polymorphic  | INDEX (`notifiable_type`, `notifiable_id`)             | In-app notifications                    |

---

## 6. Database Security & Access Control

1. **Application Layer Security**
    - **Role-Based Access Control (RBAC):** Every route prefix (`/admin/*`, `/household/*`, `/electrician/*`) is guarded by `auth`, `verified`, and `EnsureUserHasRole` (`role:admin`, `role:household`, `role:electrician`), plus `EnsureElectricianApproved` for electrician job actions.
    - **Password & Multi-Factor Security:** Passwords are hashed using bcrypt (`Hash::make`); Two-Factor Authentication (TOTP) and WebAuthn Passkeys are supported via Laravel Fortify.
    - **SQL Injection Prevention:** All application queries use Eloquent ORM and parameterized query bindings (`?`), never string-concatenated SQL.
2. **Database Layer Security (`GRANT` / `REVOKE`)**
    - [`database/sql/electrack_mysql_workbench.sql`](../database/sql/electrack_mysql_workbench.sql) provisions a dedicated least-privilege MySQL user (`'electrack_app'@'localhost'`):
        - Granted only `SELECT, INSERT, UPDATE, DELETE, SHOW VIEW` on `electricity_system.*`.
        - Explicitly revoked `CREATE, DROP, ALTER, INDEX, REFERENCES, CREATE VIEW, TRIGGER, GRANT OPTION` so the runtime web application cannot alter or drop database structures.

---

## 7. User Manual & Live Defense Demo Guide

### Application Walkthrough

1. **Household Flow:** Sign in as `household@example.com` (`password`) → add/view a Meter → record daily Usage (auto-calculates estimated cost using the admin electricity rate) → add Appliances → create an Energy Plan → view matched Energy Tips → submit a Service Request → rate a `resolved` service request.
2. **Admin Flow:** Sign in as `admin@example.com` (`password`) → review pending Electricians & documents → assign a pending Service Request to an approved electrician → inspect **Reports** (`/admin/reports`, powered by `GROUP BY`, `HAVING`, and multi-table `JOIN`s) → adjust Electricity Rate in Settings.
3. **Electrician Flow:** Sign in as `electrician@example.com` (`password`) → view assigned jobs → `Accept` → `Start Work` (`in_progress`) → `Resolve` with completion notes.

### MySQL Workbench Defense Checklist

1. Open **MySQL Workbench** and connect to your local MySQL/MariaDB server (e.g., XAMPP MySQL on port `3306`).
2. Run [`database/sql/electrack_mysql_workbench.sql`](../database/sql/electrack_mysql_workbench.sql) to build the schema, `CHECK` constraints, `VIEW`s, least-privilege user, and sample data.
3. Click **Database → Reverse Engineer** in MySQL Workbench to display the live generated **EER Diagram** matching the `.drawio` diagrams.
4. Open [`database/sql/electrack_rubric_queries.sql`](../database/sql/electrack_rubric_queries.sql) to demonstrate:
    - `INSERT`, `UPDATE`, `DELETE`
    - Multi-table `JOIN` + `GROUP BY` + `HAVING`
    - `SELECT * FROM vw_electrician_performance` / `vw_household_usage_summary` / `vw_service_request_details`
    - `START TRANSACTION ... COMMIT` and `START TRANSACTION ... ROLLBACK`
    - `SHOW GRANTS FOR 'electrack_app'@'localhost'` and `INFORMATION_SCHEMA.TABLE_CONSTRAINTS` (`CHECK` constraints).
