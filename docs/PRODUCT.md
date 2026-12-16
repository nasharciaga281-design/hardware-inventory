# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Admin** — owns account governance: approves or rejects verified registrations, assigns roles, enables or disables accounts with a reason, and reviews account events. Cannot disable self or the last enabled Admin.
- **Inventory Manager** — maintains the hardware lifecycle: hardware records, categories, locations, assignments and returns, and maintenance records. Does not manage user accounts.
- **Technician** — focused on repair work: views the dashboard and hardware inventory, and adds, updates, or completes maintenance records.
- **Staff** — reads the dashboard, hardware inventory, and assignments; has no create, edit, or delete controls.
- **Pending or unauthenticated user** — reaches the public landing, login, registration, verification, and password-reset flows. Access to the app requires a verified email, an approved account, an enabled status, and an allowed role.

## Product Purpose

HIMS is an internal system for keeping an organization's devices accountable. It records hardware from acquisition through assignment, return, and repair, then makes that record visible through a dashboard and role-appropriate views.

Success means a dependable record of the devices an organization owns and uses: reduced lost equipment, visible ownership and location, traceable repairs and costs, and enough accurate information for administrators to make confident decisions.

## Positioning

A single, role-controlled source of truth for an organization's hardware lifecycle. Neighboring tools might list assets; HIMS claims the full working record — hardware, categories, locations, assignments, maintenance, and users — with access shaped by the job each person does.

## Operating Context

- Used inside an organization by teams responsible for devices and the people who use them.
- Deployed as a browser app under XAMPP/Apache with PHP 8 and MySQL/MariaDB via PDO.
- App timezone is `Asia/Manila`; monetary values display in Philippine pesos.
- Account approval, rejection, and status changes notify users through a queued email worker run from the CLI.
- Session access depends on verified email, `Approved` account status, `Enabled` account status, and an allowed role.

## Capabilities and Constraints

- **Confirmed capabilities:** hardware inventory with search, filters, and CRUD; category and location CRUD with deletion guards; assignment creation, return, and history; maintenance records with status and cost; account approval, rejection, role assignment, enable/disable, and audit events; dashboard totals derived from database queries.
- **Confirmed terminology:** asset tag, hardware name, category, location, brand, model, serial number, purchase date and cost, condition (`New`, `Good`, `Fair`, `Poor`), status (`Available`, `Assigned`, `Under Maintenance`), maintenance status (`Ongoing`, `Completed`), expected return, and returned date.
- **Assignments target approved users**, not employees. Employee-oriented schema remnants are legacy and are not product truth.
- **Departments and Employees are active organization modules for Admin only.** Technicians, Inventory Managers, and Staff do not see them; other roles fall back to Dashboard only.
- Hardware begins `Available`; assignments require `Available` hardware; expected return cannot precede assignment; return flips hardware back to `Available`.
- Maintenance requires an issue, valid date, and bounded cost; only one ongoing repair is allowed per hardware; repair status is synchronized with hardware status.
- Unique records include asset tag, category name, location name, department name, employee number, linked user, and user email.
- Registration links expire after 24 hours; password-reset links expire after 1 hour; login, registration, reset, and verification are rate-limited.
- Mutations require POST, session-based CSRF validation, and role authorization.
- Internal `HMS` / `Hardware Management System` shell copy is inconsistent legacy naming; `HIMS` / `Hardware Inventory Management System` is canonical.
- Page-level role enforcement is not yet uniformly applied; navigation and mutations are role-gated, while some pages only require an authenticated user. Treat stricter page-level gating as an open decision.

## Brand Commitments

- Canonical product name: **HIMS — Hardware Inventory Management System**.
- System mail uses the full name `Hardware Inventory Management System` as its sender identity.
- No other voice, identity, or visual commitment has been confirmed.

## Evidence on Hand

- Product copy and positioning: `frontend/index.php`.
- Role constants and access rules: `backend/middleware/auth.php`; account workflow: `frontend/pages/users.php`.
- Workflow behavior: `frontend/pages/hardware.php`, `assignments.php`, `maintenance.php`, and `backend/controllers/*`.
- Data vocabulary and business rules: `database/schema.sql` and `database/migrations/*`.
- Dashboard evidence is query-derived from the live database in `frontend/pages/dashboard.php`.
- Account-action evidence lives in `user_account_events` (`database/schema.sql`).
- No testimonials, customer benchmarks, pricing, licensing, or third-party proof are on hand; future work must not fabricate them.

## Product Principles

- **Accountability over convenience:** asset changes and account actions should leave a reliable record.
- **Role clarity:** each role sees and does what its job requires, and nothing more by default.
- **One lifecycle record:** acquisition, assignment, return, and repair belong in the same system of record.
- **Operational truth:** reported counts, values, and history come from stored data, not decorative or invented numbers.
- **Safe access by default:** verification, approval, enabled status, CSRF validation, and role checks precede access and mutation.
