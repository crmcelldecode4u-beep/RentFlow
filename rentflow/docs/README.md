# RentFlow – Rental Property Management

RentFlow is a PHP/MySQL web application for managing rental properties, units, tenants, rent, electricity bills, and payments from a single dashboard.[file:21]

---

## Table of Contents

- [Tech Stack](#tech-stack)
- [Project Structure](#project-structure)
- [Implemented Functionality](#implemented-functionality)
- [Missing Functionality](#missing-functionality)
- [Partially Completed Functionality](#partially-completed-functionality)
- [Refactor Plan](#refactor-plan)
- [How to Run Locally](#how-to-run-locally)
- [How to Continue Work in a New Perplexity Thread](#how-to-continue-work-in-a-new-perplexity-thread)

---

## Tech Stack

- Backend: PHP (procedural, mysqli prepared statements).[file:21]
- Frontend: HTML, CSS, vanilla JS (per-module CSS/JS files such as `dashboard.css`, `tenants.css`, `buildings.js`).[file:21]
- Database: MySQL schema defined in `rentflow_db.sql`.[file:6aedb235-362a-4879-97af-da25d6ae54b9]
- Config/DB Access: `config.php`, `database.php`, `constants.php`, `functions.php` for shared helpers and configuration.[file:3419ae31-bdd2-4e93-a11d-e8cab3d1ccb4][file:e2c37f38-d7f9-4f37-b476-1ac628747310]

---

## Project Structure

Key files and their roles:[file:21]

- `login.php`, `auth.php`, `logout.php`: Authentication and session handling.
- `dashboard.php`: Owner overview, KPIs, and analytics cards.
- `buildings.php`, `units.php`, `tenants.php`: CRUD management screens for properties, units, and tenants.
- `bills.php`, `payments.php`, `quick_assign.php`, `tenant_profile.php`: Operational flows for billing, rent assignments, and payments.
- `header.php`, `footer.php`: Layout and navigation shell.
- `*.css` files: Page-specific styling (dashboard, tenants, buildings, bills, payments, login, quick assignment, etc.).
- `rentflow_db.sql`: All database tables (buildings, units, tenants, assignments, rent items, bills, payments, allocations, etc.).

---

## Implemented Functionality

These features exist end‑to‑end (UI + DB queries) and are largely working, though some polishing may still be needed.[file:21][file:23][file:24]

- **Authentication & Layout**
  - Login form, session-based auth (`login.php`, `auth.php`, `logout.php`).[file:ffdd9679-0612-4233-b703-68d47e3ebd85][file:a7d7c237-3435-42b2-bd1e-8052a18e5712]
  - Shared header/footer, navigation shell via `header.php` / `footer.php` and `main.css` / `dashboard.css`.[file:b5877ee2-687f-412d-8a42-36f1edf58b91]

- **Dashboard Analytics**
  - Counts: total buildings, total units (occupied vs vacant), active tenants.[file:21]
  - Financial KPIs: current-month revenue, total rent due, total bill due, total rent collected, total bill collected.[file:21]
  - Risk metrics: pending payments count, overdue payment count + amount, tenants with most/least due, upcoming dues (next 7 days), recent payments table.[file:21]

- **Buildings & Units Management**
  - CRUD for buildings and units, linked by owner and building IDs (via `buildings.php`, `units.php`, `buildings.js`).[file:ac2f706c-7d78-4c70-8cd9-4525fa3a3e84][file:260c4f2e-d9dc-4613-8296-c8046b83b8d2][file:6ea43b36-ee47-4969-b99c-bab607a4b247]
  - Unit occupancy status tracking (Occupied/Vacant) and linkage to dashboard statistics.[file:21]

- **Tenant Management**
  - Tenants list with basic stats: total tenants, active tenants, assigned vs unassigned.[file:23]
  - Forms to add/edit tenants and assign them via `quick_assign.php` / `tenants.php` (backed by `unit_assignments` table).[file:a959df5f-e790-42f7-b424-20ca714a5216][file:b97f577b-63ba-49d7-80e1-75c7a9b745fa]

- **Rent & Bill Tracking**
  - `rent_items` and `bills` tables used to compute dues, statuses (Pending, Overdue, Partially Paid, Paid) and aggregated KPIs in `dashboard.php`.[file:21][file:6aedb235-362a-4879-97af-da25d6ae54b9]
  - Electricity billing UI in `bills.php` with total bills, pending, paid, total collected, and per-tenant bill details.[file:24]

- **Payments & Allocations**
  - `payments.php` uses `payments` and `payment_allocations` to show:
    - Total outstanding, total collected (all time).[file:22]
    - Active tenants / current assignments for recording payments.
    - Recent payments section and starter UX (“Record your first payment…” when empty).[file:22]

---

## Missing Functionality

The code and schema hint at capabilities that are not yet fully implemented or exposed in the current UI.[file:21][file:22][file:24]

- **Robust Validation & Error Handling**
  - Limited input validation and user-friendly error messages across forms (buildings, units, tenants, bills, payments).
  - No global mechanism for form-level error summaries or consistent flash messages.

- **Role Management & Multi-user Support**
  - Only owner-centric flows are visible; no separate roles (admin vs staff vs accountant) or permissions layers are set up.

- **Advanced Reporting & Exports**
  - No CSV/PDF export for payments, bills, tenant statements, or building-wise performance.
  - No period-based reports (e.g., month-on-month revenue, collection efficiency charts).

- **Maintenance & Tickets**
  - Dashboard mentions “Maintenance Tracking System” but there is no maintenance table or pages in the current file set.[file:21]

- **Automated Notifications**
  - No email/SMS reminders for upcoming/overdue payments even though due-date and overdue logic exists in queries.[file:21]

---

## Partially Completed Functionality

Some modules exist and have UI scaffolding and queries but are not completely polished or consistent.[file:21][file:22][file:23][file:24]

- **Tenants Module**
  - Summary tiles (Total/Active/Assigned/Unassigned) and list UI, but edge states like “No Tenants Found” show placeholder text without full filter/search UX wired consistently.[file:23]
  - Tenant profile (`tenant_profile.php`) present but needs a full overview of rent, bills, allocations, and timeline wiring across all related tables.

- **Bills Module**
  - Electricity bills list, totals, and per-tenant details exist, but:
    - Some status badges and counts (Pending/Overdue/Paid) appear as partially embedded PHP, suggesting formatting issues on the frontend.[file:24]
    - No unified “tenant account statement” combining rent + electricity dues.

- **Payments Module**
  - Aggregates outstanding vs collected and lists recent payments, but:
    - Allocation logic (splitting payment across rent_items and bills) is only fully surfaced in SQL/logic and not clearly explained or guided in the UI.[file:22][file:21]
    - Some placeholders like “num_rows; ?>” in headings indicate mixed PHP/HTML that needs cleanup.[file:22]

- **Dashboard Insights**
  - Many useful backend queries (most due, least due, upcoming dues, repeated late payers, buildings with low collection) exist, but the displayed cards and tables are partly placeholder-style and need standardised components.[file:21]

---

## Refactor Plan

High-level approach to refactoring this codebase while preserving all working features.[file:21][file:e2c37f38-d7f9-4f37-b476-1ac628747310]

1. **Modularize Business Logic**
   - Move raw SQL and repeated patterns from each `*.php` page into `functions.php` or dedicated service files (e.g., `BillingService`, `PaymentService`, `TenantService`), keeping controllers thin.[file:e2c37f38-d7f9-4f37-b476-1ac628747310]
   - Centralize status constants (Pending/Overdue/Partially Paid/Paid) in `constants.php` to avoid string duplication.[file:60f37d6f-8ebb-4548-8166-369b40a317bc]

2. **Standardize Layout & Components**
   - Introduce reusable partials for:
     - Summary tiles (KPIs).
     - Tables (consistent headers, empty-state messaging).
     - Filters/search bars and pagination.
   - Align all pages to a single design system using `main.css` and reduce duplication in per-module CSS.[file:d367cc2a-7976-4791-8374-978626df3e72]

3. **Improve Data Access Layer**
   - Wrap all DB access via `database.php` with helper functions for running queries and handling errors.[file:244e2991-23ce-4fe7-a0f3-16564541d355]
   - Ensure all queries use prepared statements and shared connection management.

4. **Clarify Domain Model**
   - Document relationships in `rentflow_db.sql` (buildings → units → assignments → rent_items/bills → payments/payment_allocations) in code comments and in this README for future contributors.[file:6aedb235-362a-4879-97af-da25d6ae54b9]
   - Add explicit helper functions for:
     - Getting a tenant account statement (rent + bills + allocations).
     - Calculating outstanding vs collected at different levels (tenant, building, global).

5. **Tighten Forms & Validation**
   - Introduce a small validation layer (server-side first, optional client-side JS later) for all create/update forms.
   - Standardize success/error messages and redirect patterns after POST requests.

6. **Progressive Enhancements**
   - After stabilizing and cleaning the code, add:
     - Reports (per-building, per-tenant, per-period).
     - Export endpoints (CSV).
     - Maintenance tickets module based on the existing dashboard placeholder.

---

## How to Run Locally

1. **Clone the repository**  

2. **Create and configure the database**  
- Create a new MySQL database (e.g., `rentflow`).  
- Import `rentflow_db.sql` into this database using your preferred tool (CLI or phpMyAdmin).[file:6aedb235-362a-4879-97af-da25d6ae54b9]

3. **Configure PHP application**  
- Update DB credentials in `config.php` / `database.php` (host, username, password, database name).[file:3419ae31-bdd2-4e93-a11d-e8cab3d1ccb4][file:244e2991-23ce-4fe7-a0f3-16564541d355]
- Ensure `constants.php` has correct base URLs and environment settings.[file:60f37d6f-8ebb-4548-8166-369b40a317bc]

4. **Run the app**  
- Place the project in your local web server root (e.g., XAMPP/htdocs or Nginx/Apache vhost).  
- Visit the `login.php` page in your browser, log in with a seeded test account (or create one as per the seed data / your own insert statements).[file:ffdd9679-0612-4233-b703-68d47e3ebd85]

---

## How to Continue Work in a New Perplexity Thread

To continue this project’s design and refactor work without losing the context of this thread:

1. **Start a new thread**
- Open Perplexity and create a new conversation (new thread) from the home screen.

2. **Give it a descriptive title**
- Use a name like:  
  `RentFlow – Continuation of README & Refactor Plan (Thread 2)`

3. **Paste essential context**
- In the first message of the new thread:
  - Paste a link to this repository (if public/private link is available).
  - Paste this README (or at least the sections: *Implemented Functionality*, *Missing Functionality*, *Partially Completed Functionality*, and *Refactor Plan*).
  - Mention that this is a continuation of a previous Perplexity thread about RentFlow and that the current README is the canonical source of truth.

4. **Be explicit about the next task**
- Clearly state what should happen next, for example:
  - “Help extract all queries related to tenant account statements from `dashboard.php` and refactor them into a service file.”
  - “Design the Maintenance module DB schema consistent with existing tables in `rentflow_db.sql`.”
  - “Review `payments.php` and `bills.php` and propose a unified allocation flow.”

5. **Keep a stable backbone**
- In each new continuation thread, always:
  - Reference this README file.
  - Re-attach key files if needed (`dashboard.php`, `tenants.php`, `bills.php`, `payments.php`, `rentflow_db.sql`) so the assistant can see the latest version.
  - Briefly restate any major decisions from earlier threads (e.g., chosen refactor architecture or naming conventions).

By following these steps, each new Perplexity thread will have enough context to pick up work seamlessly from this point, even if the original conversation is no longer open.
