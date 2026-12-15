# ElecTrack — Electricity Consumption & Electrician Service Management System

ElecTrack is a full-stack web application built with **Laravel 13**, **Inertia.js**, **React 19 (TypeScript)**, and **Tailwind CSS v4** for households, licensed electricians, and system administrators.

## Core Modules

- **Household Portal**: Manage electricity meters, record daily kWh usage and estimated costs, track household appliances, build monthly energy plans and prioritized plan items, browse/save energy-saving tips matched to appliance categories, submit/track electrician service requests, and rate completed jobs.
- **Electrician Portal**: Submit electrician registration applications with credential documents (PRC/TESDA), track review status (`pending`, `approved`, `rejected`, `suspended`), and manage assigned service requests (`accept` → `in_progress` → `resolved` with completion notes).
- **Admin Portal**: Review and approve/reject/suspend electricians, manage households and manual email verification, assign/cancel service requests, manage energy tips, configure the system electricity rate (`₱/kWh`), and view real-time analytics reports.

## Documentation & Database Deliverables

- Full CC104 Final Defense Documentation (Overview, Business Rules, EERD, 3NF Normalization, Data Dictionary, Security, User Manual): [`docs/CC104_PROJECT_DOCUMENTATION.md`](docs/CC104_PROJECT_DOCUMENTATION.md)
- Complete MySQL / MariaDB Script for **MySQL Workbench** (Tables, Constraints, Views, `GRANT`/`REVOKE` Least-Privilege User, Sample Data): [`database/sql/electrack_mysql_workbench.sql`](database/sql/electrack_mysql_workbench.sql)
- MySQL Workbench Live Defense Queries & Transaction Demo: [`database/sql/electrack_rubric_queries.sql`](database/sql/electrack_rubric_queries.sql)

## Setup on a New Machine

1. Clone the repository:
    ```bash
    git clone https://github.com/Rvess1324/electricity-system.git
    cd electricity-system
    ```
2. Install dependencies, configure `.env`, run migrations, and build assets:
    ```bash
    composer run setup
    ```
3. _(Optional)_ To use **MySQL / MariaDB** (e.g., XAMPP + MySQL Workbench):
    - Update `.env` with `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=electricity_system`, `DB_USERNAME=electrack_app` (or `root`), and `DB_PASSWORD=...`.
    - Import [`database/sql/electrack_mysql_workbench.sql`](database/sql/electrack_mysql_workbench.sql) in MySQL Workbench **or** run `php artisan migrate --force`.
4. _(Optional)_ Seed local demo accounts (`admin@example.com`, `household@example.com`, `electrician@example.com`, password: `password`):
    - Set `SEED_DEMO_DATA=true` in `.env` and run `php artisan db:seed`.
5. Start the development server:
    ```bash
    composer run dev
    ```
