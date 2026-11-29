---
version: 1
slug: "frontend-pages-dashboard-php"
primary_target: "frontend/pages/dashboard.php"
related_targets: ["frontend/pages/hardware.php","frontend/pages/categories.php","frontend/pages/locations.php","frontend/pages/assignments.php","frontend/pages/maintenance.php","frontend/pages/users.php","frontend/pages/employees.php","frontend/pages/departments.php","frontend/includes/sidebar.php","frontend/includes/topbar.php","frontend/includes/head.php"]
---

Scope: Operate. The authenticated HIMS shell and every inventory, operations, organization, and administration screen.

Visitor: administrators, inventory managers, technicians, and staff. Job: find, record, assign, maintain, and audit hardware. Proof: real records, conditions, custodians, and exceptions. Constraints: preserve PHP routes, roles, CSRF, PDO logic, and existing IDs/hooks.

## Direction contract
THESIS: HIMS is a living accession register, not a generic dashboard; records carry condition, custody, and a visible last-stamped state instead of floating cards.
OWN-WORLD: Warm rag paper #F2EDE3, ink #20211D, oxblood #7A2E2E, brass #9A7B3F; hairline rules, accession numbers, stamp bands, dense tabular rows, and one grotesk with tabular mono numerals.
STORY: The visitor sees where the register stands, what needs attention, and which action closes the record; every change feels entered and signed, not silently mutated.
FIRST VIEWPORT: A dark grouped rail; a topbar with route, search, date, and user; an accession band with count, condition, custody, and last stamp; a dense ledger table with filters; and a right-side exceptions panel with a real primary action.
FORM: Accession Register, position 1 of the grounded list, seed:1e73c055eba196f3.
FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance.
