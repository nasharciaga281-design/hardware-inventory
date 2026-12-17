<?php
require_once __DIR__ . '/../../backend/middleware/auth.php';
auth_require_page('assignment.view');
$canManageAssignments = auth_has_permission('assignment.manage');
$showMyAssignments = auth_has_role(HIMS_ASSIGNABLE_ROLES);
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);

$pageTitle       = "Assignment Register";
$pageDescription = "Track issued assets, custodians, and return dates.";
$pageStyles      = ["assignments"];

$catalog = $pdo->query("SELECT asset_tag, hardware_name FROM hardware WHERE status = 'Available' ORDER BY asset_tag")
    ->fetchAll(PDO::FETCH_KEY_PAIR);

$availableHardware = array_map(static function (array $row): array {
    $row['id'] = (int) $row['id'];
    return $row;
}, $pdo->query(
    "SELECT h.hardware_id AS id, h.asset_tag AS tag, h.hardware_name AS name,
            c.category_name AS category, l.location_name AS location
     FROM hardware h
     INNER JOIN categories c ON c.category_id = h.category_id
     INNER JOIN locations l ON l.location_id = h.location_id
     WHERE h.status = 'Available'
     ORDER BY h.asset_tag"
)->fetchAll(PDO::FETCH_ASSOC));
$availableCategories = array_values(array_unique(array_column($availableHardware, 'category')));
$availableLocations = array_values(array_unique(array_column($availableHardware, 'location')));

$users = array_map(static function (array $row): array {
    $row['id'] = (int) $row['id'];
    return $row;
}, $pdo->query(
    "SELECT u.user_id AS id, CONCAT(u.first_name, ' ', u.last_name) AS name, u.email, r.role_name
     FROM users u
     INNER JOIN roles r ON r.role_id = u.role_id
     WHERE u.approval_status = 'Approved' AND u.account_status = 'Enabled'
     ORDER BY FIELD(r.role_name, 'Inventory Manager', 'Technician', 'Staff'), u.first_name, u.last_name"
)->fetchAll(PDO::FETCH_ASSOC));

$users = array_values(array_filter(
    $users,
    static fn(array $user): bool => in_array($user['role_name'], HIMS_ASSIGNABLE_ROLES, true)
));

$assignments = array_map(static function (array $row): array {
    $row['id'] = (int) $row['id'];
    $row['hardware_id'] = (int) $row['hardware_id'];
    $row['user_id'] = (int) $row['user_id'];
    $row['days_overdue'] = (int) $row['days_overdue'];
    return $row;
}, $pdo->query(
    "SELECT a.assignment_id AS id, a.hardware_id AS hardware_id, a.user_id AS user_id,
            h.asset_tag AS tag, h.hardware_name AS hardware,
            CONCAT(u.first_name, ' ', u.last_name) AS user, u.email AS email,
            a.assigned_date AS assigned, a.expected_return AS expected, a.returned_date AS returned,
            CASE WHEN a.returned_date IS NULL
                 THEN GREATEST(DATEDIFF(CURDATE(), a.expected_return), 0)
                 ELSE 0 END AS days_overdue
     FROM assignments a
     INNER JOIN hardware h ON h.hardware_id = a.hardware_id
     INNER JOIN users u ON u.user_id = a.user_id
     ORDER BY a.assigned_date DESC, a.assignment_id DESC"
)->fetchAll(PDO::FETCH_ASSOC));

function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, "UTF-8"); }

function options(array $values): string {
    return implode("", array_map(fn($v) => sprintf('<option value="%1$s">%1$s</option>', e($v)), $values));
}

$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include "../includes/head.php"; ?>
    <meta name="csrf-token" content="<?= htmlspecialchars(auth_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="dashboard-page">

    <?php include "../includes/sidebar.php"; ?>

    <main class="main-content">
        <?php include "../includes/topbar.php"; ?>

        <section class="content-area">

            
            <div class="stat-grid">
                <article class="stat-card">
                    <div class="stat-top">
                        <span>Active Assignments</span>
                        <span class="stat-icon blue"><i class="bi bi-person-check"></i></span>
                    </div>
                    <h3 id="statActive">0</h3>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Returned</span>
                        <span class="stat-icon gray"><i class="bi bi-arrow-return-left"></i></span>
                    </div>
                    <h3 id="statReturned">0</h3>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Overdue</span>
                        <span class="stat-icon red"><i class="bi bi-clipboard-x"></i></span>
                    </div>
                    <h3 id="statOverdue">0</h3>
                </article>
            </div>

            <div class="table-card">

                <div class="table-toolbar" id="toolbar">
                    <label class="search-field">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" data-filter="search" placeholder="Search asset tag, hardware or user" aria-label="Search assignments">
                    </label>

                    <select class="filter-select" data-filter="status" aria-label="Filter by status">
                        <option value="">All statuses</option>
                        <option value="active">Active</option>
                        <option value="overdue">Overdue only</option>
                        <option value="returned">Returned</option>
                    </select>

                    <?php if ($showMyAssignments): ?>
                    <label class="filter-check">
                        <input type="checkbox" data-filter="mine" id="myAssignmentsFilter">
                        <span>My assignments</span>
                    </label>
                    <?php endif; ?>

                    <?php if ($canManageAssignments): ?>
                    <button type="button" class="primary-button" id="addButton">
                        <i class="bi bi-plus-lg"></i> New Assignment
                    </button>
                    <button type="button" class="secondary-button" id="bulkReturnButton">
                        <i class="bi bi-box-arrow-in-left"></i> Bulk Return
                    </button>
                    <?php endif; ?>
                </div>

                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col" data-sort-header="tag" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="tag">Asset Tag <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="hardware" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="hardware">Hardware <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="user" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="user">Assigned To <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="assigned" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="assigned">Assigned <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="expected" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="expected">Expected Return <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="returned" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="returned">Actual Return <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="status" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="status">Status <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th class="align-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="assignmentBody"></tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <p id="summary">Showing 0 of 0</p>

                    <div class="pagination">
                        <select class="page-size" id="pageSize" aria-label="Rows per page">
                            <option value="10">10 / page</option>
                            <option value="20">20 / page</option>
                            <option value="50">50 / page</option>
                        </select>
                        <button type="button" class="page-button" id="prevPage" aria-label="Previous page">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <span class="page-label" id="pageLabel">1 / 1</span>
                        <button type="button" class="page-button" id="nextPage" aria-label="Next page">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                </div>

            </div>
        </section>
    </main>

    
    <dialog class="modal" id="formDialog" aria-labelledby="formTitle">
        <form id="assignmentForm" class="modal-body">
            <div class="modal-header">
                <h2 id="formTitle">Add assignment</h2>
                <button type="button" class="close-button" data-close aria-label="Close">&times;</button>
            </div>

            <div class="assignment-mode-switch" role="group" aria-label="Assignment mode" data-mode="single">
                <button type="button" class="mode-button is-active" data-assignment-mode="single" aria-pressed="true">
                    <i class="bi bi-plus-circle" aria-hidden="true"></i> Single
                </button>
                <button type="button" class="mode-button" data-assignment-mode="bulk" aria-pressed="false">
                    <i class="bi bi-collection" aria-hidden="true"></i> Bulk
                </button>
            </div>

            <div class="form-grid" id="singleAssignmentFields">
                <label class="field full">Hardware
                    <select name="tag" id="hardwareSelect" required></select>
                </label>
                <label class="field full">Assigned To
                    <select name="user_id" id="employeeSelect" required>
                        <option value="">Select user</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?= (int) $user["id"] ?>"><?= e($user["name"]) ?> &middot; <?= e($user["role_name"]) ?> &middot; <?= e($user["email"]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field">Assigned Date
                    <input type="date" name="assigned" id="singleAssigned" required>
                </label>
                <label class="field">Expected Return
                    <input type="date" name="expected" id="singleExpected" required>
                </label>
            </div>

            <div id="bulkAssignFields" hidden>
                <div class="form-grid">
                    <label class="field full">Assigned To
                        <select name="user_id" id="bulkAssignee" required disabled>
                            <option value="">Select user</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?= (int) $user['id'] ?>"><?= e($user['name']) ?> &middot; <?= e($user['role_name']) ?> &middot; <?= e($user['email']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">Assigned Date
                        <input type="date" name="assigned" id="bulkAssigned" required disabled>
                    </label>
                    <label class="field">Expected Return
                        <input type="date" name="expected" id="bulkExpected" required disabled>
                    </label>
                </div>

                <section class="bulk-picker bulk-picker-assign" aria-labelledby="bulkAssignPickerTitle">
                    <div class="bulk-picker-heading">
                        <div>
                            <h3 id="bulkAssignPickerTitle">Available hardware</h3>
                        </div>
                        <div class="bulk-picker-meta">
                            <span class="bulk-picker-count" id="bulkAssignCount">0 selected</span>
                            <button type="button" class="text-button" id="bulkAssignSelectAll" disabled>Select all shown</button>
                            <button type="button" class="text-button" id="bulkAssignClear" disabled>Clear</button>
                        </div>
                    </div>

                    <div class="bulk-picker-filters">
                        <label class="bulk-filter-search">
                            <span>Search</span>
                            <input type="search" id="bulkAssignSearch" placeholder="Asset tag, hardware, category or location" aria-label="Search available hardware" disabled>
                        </label>
                        <label>
                            <span>Category</span>
                            <select id="bulkAssignCategory" aria-label="Filter available hardware by category" disabled>
                                <option value="">All categories</option>
                                <?php foreach ($availableCategories as $category): ?><option value="<?= e($category) ?>"><?= e($category) ?></option><?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>Location</span>
                            <select id="bulkAssignLocation" aria-label="Filter available hardware by location" disabled>
                                <option value="">All locations</option>
                                <?php foreach ($availableLocations as $location): ?><option value="<?= e($location) ?>"><?= e($location) ?></option><?php endforeach; ?>
                            </select>
                        </label>
                    </div>

                    <div class="bulk-picker-table-wrap">
                        <table class="bulk-picker-table">
                            <thead>
                                <tr>
                                    <th scope="col" class="bulk-select-col">
                                        <span class="visually-hidden">Select</span>
                                    </th>
                                    <th scope="col">Asset tag</th>
                                    <th scope="col">Hardware</th>
                                    <th scope="col">Category</th>
                                    <th scope="col">Location</th>
                                </tr>
                            </thead>
                            <tbody id="bulkAssignList"></tbody>
                        </table>
                    </div>
                    <p class="bulk-picker-hint">Up to 100 items per assignment.</p>
                </section>

                <p class="form-error" id="bulkAssignError" role="alert" hidden></p>
            </div>

            <p class="form-error" id="formError" role="alert" hidden></p>

            <div class="modal-actions">
                <button type="button" class="secondary-button" data-close>Cancel</button>
                <button type="submit" class="primary-button">Create Assignment</button>
            </div>
        </form>
    </dialog>

    
    <dialog class="modal modal-small" id="viewDialog" aria-labelledby="viewTitle">
        <div class="modal-body">
            <div class="modal-header">
                <h2 id="viewTitle">Assignment details</h2>
                <button type="button" class="close-button" data-close aria-label="Close">&times;</button>
            </div>
            <dl class="detail-list" id="detailList"></dl>
            <div class="modal-actions">
                <button type="button" class="secondary-button" data-close>Close</button>
            </div>
        </div>
    </dialog>

    
    <dialog class="modal modal-small" id="historyDialog" aria-labelledby="historyTitle">
        <div class="modal-body">
            <div class="modal-header">
                <h2 id="historyTitle">Assignment history</h2>
                <button type="button" class="close-button" data-close aria-label="Close">&times;</button>
            </div>
            <ol class="history-list" id="historyList"></ol>
            <div class="modal-actions">
                <button type="button" class="secondary-button" data-close>Close</button>
            </div>
        </div>
    </dialog>

    
    <dialog class="modal modal-small" id="returnDialog" aria-labelledby="returnTitle">
        <form id="returnForm" class="modal-body">
            <div class="modal-header">
                <h2 id="returnTitle">Return hardware</h2>
                <button type="button" class="close-button" data-close aria-label="Close">&times;</button>
            </div>
            <p class="dialog-text" id="returnText"></p>
            <label class="field">Return Date
                <input type="date" name="returned" id="returnDate" required>
            </label>
            <div class="modal-actions">
                <button type="button" class="secondary-button" data-close>Cancel</button>
                <button type="submit" class="primary-button">Confirm Return</button>
            </div>
        </form>
    </dialog>

    <?php if ($canManageAssignments): ?>
    <dialog class="modal modal-small" id="bulkAssignConfirmDialog" aria-labelledby="bulkAssignConfirmTitle">
        <form id="bulkAssignConfirmForm" class="modal-body">
            <div class="modal-header">
                <h2 id="bulkAssignConfirmTitle">Confirm bulk assignment</h2>
                <button type="button" class="close-button" data-close aria-label="Close">&times;</button>
            </div>
            <p class="dialog-text" id="bulkAssignPreview"></p>
            <ul class="bulk-preview-list" id="bulkAssignPreviewList"></ul>
            <p class="form-error" id="bulkAssignConfirmError" role="alert" hidden></p>
            <div class="modal-actions">
                <button type="button" class="secondary-button" data-close>Back to selection</button>
                <button type="submit" class="primary-button">Confirm assignment</button>
            </div>
        </form>
    </dialog>

    <dialog class="modal bulk-assignment-dialog" id="bulkReturnDialog" aria-labelledby="bulkReturnTitle">
        <form id="bulkReturnForm" class="modal-body">
            <div class="modal-header">
                <h2 id="bulkReturnTitle">Bulk return hardware</h2>
                <button type="button" class="close-button" data-close aria-label="Close">&times;</button>
            </div>
            <div class="form-grid">
                <label class="field full">Filter by assignee
                    <select id="bulkReturnAssignee">
                        <option value="">All assignees</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?= (int) $user['id'] ?>"><?= e($user['name']) ?> &middot; <?= e($user['email']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field">Return Date
                    <input type="date" name="returned" id="bulkReturnDate" required>
                </label>
            </div>
            <fieldset class="bulk-picker">
                <legend>Active assignments <span id="bulkReturnCount">0 selected</span></legend>
                <label class="bulk-select-visible"><input type="checkbox" id="bulkReturnAll"> Select all shown</label>
                <div class="bulk-picker-list" id="bulkReturnList"></div>
            </fieldset>
            <p class="form-error" id="bulkReturnError" role="alert" hidden></p>
            <div class="modal-actions">
                <button type="button" class="secondary-button" data-close>Cancel</button>
                <button type="submit" class="primary-button">Review return</button>
            </div>
        </form>
    </dialog>

    <dialog class="modal modal-small" id="bulkReturnConfirmDialog" aria-labelledby="bulkReturnConfirmTitle">
        <form id="bulkReturnConfirmForm" class="modal-body">
            <div class="modal-header">
                <h2 id="bulkReturnConfirmTitle">Confirm bulk return</h2>
                <button type="button" class="close-button" data-close aria-label="Close">&times;</button>
            </div>
            <p class="dialog-text" id="bulkReturnPreview"></p>
            <ul class="bulk-preview-list" id="bulkReturnPreviewList"></ul>
            <p class="form-error" id="bulkReturnConfirmError" role="alert" hidden></p>
            <div class="modal-actions">
                <button type="button" class="secondary-button" data-close>Back to selection</button>
                <button type="submit" class="primary-button">Confirm return</button>
            </div>
        </form>
    </dialog>
    <?php endif; ?>

    <script>
    (() => {
        
        const canManage = <?= json_encode($canManageAssignments) ?>;
        const currentUserId = <?= (int) $currentUserId ?>;
        const items = <?= json_encode($assignments, $jsonFlags) ?>;
        const CATALOG = <?= json_encode($catalog, $jsonFlags | JSON_FORCE_OBJECT) ?>;
        const BULK_HARDWARE = <?= json_encode($availableHardware, $jsonFlags) ?>;

        const csrf = () => document.querySelector('meta[name="csrf-token"]').content;

        async function send(url, data) {
            const response = await fetch(url, {
                method: "POST",
                headers: { "X-CSRF-Token": csrf() },
                body: data
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                const error = new Error(result.message || "Something went wrong.");
                error.failures = Array.isArray(result.failures) ? result.failures : [];
                throw error;
            }
            return result;
        }

        const state = {
            search: "", status: "", mine: false, page: 1, perPage: 10, targetId: null, assignMode: "single",
            bulkAssign: new Set(), bulkReturn: new Set(), bulkAssignPayload: null, bulkReturnPayload: null
        };

        
        const $ = (id) => document.getElementById(id);
        const body = $("assignmentBody");
        const form = $("assignmentForm");
        const dialogs = {
            form: $("formDialog"), view: $("viewDialog"),
            history: $("historyDialog"), return: $("returnDialog")
        };

        const esc = (value) => String(value).replace(/[&<>"']/g,
            (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

        const today = () => new Date().toLocaleDateString("en-CA"); // YYYY-MM-DD, local time
        const formatDate = (iso) => iso
            ? new Date(`${iso}T00:00:00`).toLocaleDateString("en-US", { month: "short", day: "numeric", year: "numeric" })
            : "-";

        const statusOf = (item) =>
            item.returned ? "returned" : (item.days_overdue > 0 ? "overdue" : "active");
        const STATUS_LABEL = { active: "Active", overdue: "Overdue", returned: "Returned" };
        const badge = (item) => {
            const status = statusOf(item);
            const label = status === "overdue"
                ? `Overdue - ${item.days_overdue} ${item.days_overdue === 1 ? "day" : "days"}`
                : STATUS_LABEL[status];
            return `<span class="badge ${status}">${label}</span>`;
        };

        const byId = (id) => items.find((item) => item.id === Number(id));

        const SORT_READERS = {
            tag: (item) => item.tag,
            hardware: (item) => item.hardware,
            user: (item) => item.user,
            assigned: (item) => item.assigned,
            expected: (item) => item.expected,
            returned: (item) => item.returned || "",
            status: (item) => STATUS_LABEL[statusOf(item)],
        };
        const sortRows = himsTableSort(document.querySelector(".data-table"), () => render());

        const matches = (item) => {
            const query = state.search.trim().toLowerCase();
            const haystack = [item.tag, item.hardware, item.user, item.email].join(" ").toLowerCase();

            return (!query || haystack.includes(query))
                && (!state.status || statusOf(item) === state.status)
                && (!state.mine || item.user_id === currentUserId);
        };

        
        const actionButton = (action, id, icon, label) =>
            `<button type="button" class="icon-button" data-action="${action}" data-id="${id}" aria-label="${label}"><i class="bi ${icon}"></i></button>`;

        const rowHtml = (item) => `
            <tr class="${statusOf(item) === "overdue" ? "row-overdue" : ""}">
                <td class="asset-tag">${esc(item.tag)}</td>
                <td class="primary-cell">${esc(item.hardware)}</td>
                <td><div class="two-line"><span class="line-main">${esc(item.user)}</span><span class="line-sub">${esc(item.email)}</span></div></td>
                <td>${formatDate(item.assigned)}</td>
                <td>${formatDate(item.expected)}</td>
                <td>${formatDate(item.returned)}</td>
                <td>${badge(item)}</td>
                <td>
                    <div class="row-actions">
                        ${actionButton("view", item.id, "bi-eye", `View ${esc(item.tag)}`)}
                        ${actionButton("history", item.id, "bi-clock-history", `History of ${esc(item.tag)}`)}
                        ${canManage && !item.returned ? actionButton("return", item.id, "bi-arrow-return-left", `Mark ${esc(item.tag)} returned`) : ""}
                    </div>
                </td>
            </tr>`;

        function renderStats() {
            const count = (status) => items.filter((item) => statusOf(item) === status).length;

            $("statActive").textContent = count("active") + count("overdue"); // overdue items are still out
            $("statReturned").textContent = count("returned");
            $("statOverdue").textContent = count("overdue");
        }

        function render() {
            const rows = sortRows(items.filter(matches), SORT_READERS);
            const pages = Math.max(1, Math.ceil(rows.length / state.perPage));
            state.page = Math.min(state.page, pages);

            const start = (state.page - 1) * state.perPage;
            const visible = rows.slice(start, start + state.perPage);

            body.innerHTML = visible.length
                ? visible.map(rowHtml).join("")
                : `<tr><td colspan="8" class="empty-message">No matching assignments found.</td></tr>`;

            $("summary").textContent = rows.length
                ? `Showing ${start + 1}-${start + visible.length} of ${rows.length}`
                : "Showing 0 of 0";
            $("pageLabel").textContent = `${state.page} / ${pages}`;
            $("prevPage").disabled = state.page <= 1;
            $("nextPage").disabled = state.page >= pages;

            renderStats();
        }

        
        $("toolbar").addEventListener("input", (event) => {
            const key = event.target.dataset.filter;
            if (!key) return;
            state[key] = event.target.type === "checkbox" ? event.target.checked : event.target.value;
            state.page = 1;
            render();
        });

        $("pageSize").addEventListener("change", (event) => {
            state.perPage = Number(event.target.value);
            state.page = 1;
            render();
        });

        $("prevPage").addEventListener("click", () => { state.page--; render(); });
        $("nextPage").addEventListener("click", () => { state.page++; render(); });

        const initialStatus = new URLSearchParams(window.location.search).get("status");
        if (["active", "overdue", "returned"].includes(initialStatus)) {
            state.status = initialStatus;
            document.querySelector('[data-filter="status"]').value = initialStatus;
        }

        
        body.addEventListener("click", (event) => {
            const button = event.target.closest("[data-action]");
            if (!button) return;

            const { action, id } = button.dataset;
            if (action === "view")    openView(id);
            if (action === "history") openHistory(id);
            if (action === "return")  openReturn(id);
        });

        
        function openForm() {
            const inUse = new Set(items.filter((item) => !item.returned).map((item) => item.tag));
            const free = Object.entries(CATALOG).filter(([tag]) => !inUse.has(tag));

            $("hardwareSelect").innerHTML = free.length
                ? `<option value="">Select available hardware</option>` +
                  free.map(([tag, name]) => `<option value="${esc(tag)}">${esc(tag)} - ${esc(name)}</option>`).join("")
                : `<option value="">No hardware available</option>`;

            form.reset();
            $("singleAssigned").value = today();
            $("bulkAssigned").value = today();
            state.bulkAssign.clear();
            $("formError").hidden = true;
            $("bulkAssignError").hidden = true;
            setAssignmentMode("single");
            dialogs.form.showModal();
        }

        if ($("addButton")) { $("addButton").addEventListener("click", openForm); }

        function showFormError(message) {
            $("formError").textContent = message;
            $("formError").hidden = false;
        }

        form.addEventListener("submit", async (event) => {
            event.preventDefault();
            $("formError").hidden = true;

            if (state.assignMode === "bulk") {
                openBulkAssignConfirm();
                return;
            }

            const tag = $("hardwareSelect").value;
            const userId = $("employeeSelect").value;
            const assigned = $("singleAssigned").value;
            const expected = $("singleExpected").value;

            if (!tag || !userId || !assigned || !expected) {
                showFormError("Choose hardware, an assignee and both dates.");
                return;
            }
            if (expected < assigned) {
                showFormError("Expected return can't be before the assigned date.");
                return;
            }

            const data = new FormData();
            data.append("tag", tag);
            data.append("user_id", userId);
            data.append("assigned", assigned);
            data.append("expected", expected);

            try {
                await send("save_assignment.php", data);
                dialogs.form.close();
                window.location.reload();
            } catch (error) {
                showFormError(error.message);
            }
        });

        
        function openView(id) {
            const item = byId(id);

            const fields = [
                ["Asset tag", esc(item.tag)],
                ["Hardware", esc(item.hardware)],
                ["Assigned to", esc(item.user)],
                ["Email", esc(item.email)],
                ["Assigned", formatDate(item.assigned)],
                ["Expected return", formatDate(item.expected)],
                ["Actual return", formatDate(item.returned)],
                ["Status", badge(item)]
            ];

            $("detailList").innerHTML = fields
                .map(([label, value]) => `<div><dt>${label}</dt><dd>${value}</dd></div>`)
                .join("");

            dialogs.view.showModal();
        }

        
        function openHistory(id) {
            const { tag, hardware } = byId(id);
            const records = items
                .filter((item) => item.tag === tag)
                .sort((a, b) => b.assigned.localeCompare(a.assigned));

            $("historyTitle").textContent = `${tag} - ${hardware}`;
            $("historyList").innerHTML = records.map((item) => `
                <li>
                    <div>
                        <strong>${esc(item.user)}</strong>
                        <span class="period">${formatDate(item.assigned)} -> ${formatDate(item.returned || item.expected)}</span>
                    </div>
                    ${badge(item)}
                </li>`).join("");

            dialogs.history.showModal();
        }

        
        function openReturn(id) {
            const item = byId(id);
            state.targetId = item.id;

            $("returnText").textContent = `${item.hardware} (${item.tag}) is currently with ${item.user}.`;
            $("returnDate").value = today();
            $("returnDate").min = item.assigned;
            $("returnDate").max = today();

            dialogs.return.showModal();
        }

        $("returnForm").addEventListener("submit", async (event) => {
            event.preventDefault();

            const data = new FormData(event.target);
            data.append("id", state.targetId);

            try {
                await send("return_assignment.php", data);
                dialogs.return.close();
                window.location.reload();
            } catch (error) {
                $("returnText").textContent = error.message;
            }
        });

        function setBulkError(id, error) {
            const box = $(id);
            const failures = error && Array.isArray(error.failures) ? error.failures : [];
            const details = failures.map((failure) => `${failure.item}: ${failure.reason}`).join("\n");
            box.textContent = [error && error.message, details].filter(Boolean).join("\n");
            box.hidden = false;
        }

        function clearBulkError(id) {
            $(id).textContent = "";
            $(id).hidden = true;
        }

        function limitSelection(selected, checkbox, errorId, limit = 50) {
            if (checkbox.checked && !selected.has(Number(checkbox.value)) && selected.size >= limit) {
                checkbox.checked = false;
                setBulkError(errorId, new Error(`You can select up to ${limit} items at once.`));
                return false;
            }
            checkbox.checked ? selected.add(Number(checkbox.value)) : selected.delete(Number(checkbox.value));
            return true;
        }

        function setAssignmentMode(mode) {
            state.assignMode = mode;
            const switcher = document.querySelector(".assignment-mode-switch");
            switcher.dataset.mode = mode;
            switcher.querySelectorAll("[data-assignment-mode]").forEach((button) => {
                const active = button.dataset.assignmentMode === mode;
                button.classList.toggle("is-active", active);
                button.setAttribute("aria-pressed", active ? "true" : "false");
            });

            const bulk = mode === "bulk";
            $("singleAssignmentFields").hidden = bulk;
            $("bulkAssignFields").hidden = !bulk;
            $("singleAssignmentFields").querySelectorAll("input, select, textarea").forEach((field) => { field.disabled = bulk; });
            $("bulkAssignFields").querySelectorAll("input, select, textarea").forEach((field) => { field.disabled = !bulk; });
            form.querySelector('[type="submit"]').textContent = bulk ? "Review assignment" : "Create Assignment";

            if (bulk) renderBulkAssign();
        }

        document.querySelectorAll("[data-assignment-mode]").forEach((button) => {
            button.addEventListener("click", () => setAssignmentMode(button.dataset.assignmentMode));
        });

        function assignVisible() {
            const query = $("bulkAssignSearch").value.trim().toLowerCase();
            const category = $("bulkAssignCategory").value;
            const location = $("bulkAssignLocation").value;
            return BULK_HARDWARE.filter((item) =>
                (!query || [item.tag, item.name, item.category, item.location].join(" ").toLowerCase().includes(query))
                && (!category || item.category === category)
                && (!location || item.location === location)
            );
        }

        function renderBulkAssign() {
            const visible = assignVisible();
            $("bulkAssignList").innerHTML = visible.length ? visible.map((item) => {
                const checked = state.bulkAssign.has(item.id);
                return `
                <tr class="${checked ? "is-selected" : ""}">
                    <td class="bulk-select-col">
                        <input type="checkbox" id="bulk-item-${item.id}" value="${item.id}" ${checked ? "checked" : ""}>
                    </td>
                    <td class="asset-tag"><label for="bulk-item-${item.id}">${esc(item.tag)}</label></td>
                    <td class="primary-cell"><label for="bulk-item-${item.id}">${esc(item.name)}</label></td>
                    <td>${esc(item.category)}</td>
                    <td>${esc(item.location)}</td>
                </tr>`;
            }).join("") : `<tr><td colspan="5" class="bulk-picker-empty">No available hardware matches these filters.</td></tr>`;

            const shownSelected = visible.filter((item) => state.bulkAssign.has(item.id)).length;
            const allShownSelected = visible.length > 0 && shownSelected === visible.length;
            const selectAll = $("bulkAssignSelectAll");
            selectAll.textContent = allShownSelected ? "Deselect all shown" : "Select all shown";
            selectAll.disabled = visible.length === 0;
            $("bulkAssignCount").textContent = `${state.bulkAssign.size} selected · ${visible.length} shown`;
            $("bulkAssignClear").disabled = state.bulkAssign.size === 0;
        }

        function openBulkAssignConfirm() {
            const userId = Number($("bulkAssignee").value);
            const assigned = $("bulkAssigned").value;
            const expected = $("bulkExpected").value;

            if (!userId || !assigned || !expected || state.bulkAssign.size === 0) {
                showFormError("Choose an assignee, both dates, and at least one hardware item.");
                return;
            }
            if (expected < assigned) {
                showFormError("Expected return can't be before the assigned date.");
                return;
            }

            state.bulkAssignPayload = { userId, assigned, expected, ids: [...state.bulkAssign] };
            const assignee = $("bulkAssignee").selectedOptions[0].text.split("·")[0].trim();
            const selected = BULK_HARDWARE.filter((item) => state.bulkAssign.has(item.id));
            $("bulkAssignPreview").textContent = `Assign ${selected.length} item${selected.length === 1 ? "" : "s"} to ${assignee}.`;
            $("bulkAssignPreviewList").innerHTML = selected
                .map((item) => `<li>${esc(item.tag)} &middot; ${esc(item.name)}</li>`)
                .join("");
            clearBulkError("bulkAssignConfirmError");
            dialogs.form.close();
            $("bulkAssignConfirmDialog").showModal();
        }

        function setupBulkActions() {
            const selectedLabels = (ids, source, idKey = "id") => source
                .filter((item) => ids.has(Number(item[idKey])));

            ["bulkAssignSearch", "bulkAssignCategory", "bulkAssignLocation"].forEach((id) => {
                $(id).addEventListener("input", renderBulkAssign);
                $(id).addEventListener("change", renderBulkAssign);
            });
            $("bulkAssignList").addEventListener("change", (event) => {
                if (!event.target.matches('input[type="checkbox"]')) return;
                clearBulkError("bulkAssignError");
                limitSelection(state.bulkAssign, event.target, "bulkAssignError", 100);
                renderBulkAssign();
            });
            $("bulkAssignSelectAll").addEventListener("click", () => {
                const visible = assignVisible();
                if (!visible.length) return;

                const allShownSelected = visible.every((item) => state.bulkAssign.has(item.id));
                if (allShownSelected) {
                    visible.forEach((item) => state.bulkAssign.delete(item.id));
                } else {
                    const toAdd = visible.filter((item) => !state.bulkAssign.has(item.id));
                    if (state.bulkAssign.size + toAdd.length > 100) {
                        setBulkError("bulkAssignError", new Error("Select 100 or fewer items at once."));
                        return;
                    }
                    toAdd.forEach((item) => state.bulkAssign.add(item.id));
                }

                clearBulkError("bulkAssignError");
                renderBulkAssign();
            });
            $("bulkAssignClear").addEventListener("click", () => {
                state.bulkAssign.clear();
                clearBulkError("bulkAssignError");
                renderBulkAssign();
            });
            $("bulkAssignConfirmForm").addEventListener("submit", async (event) => {
                event.preventDefault();
                const payload = state.bulkAssignPayload;
                if (!payload) return;
                const data = new FormData();
                data.append("user_id", payload.userId);
                data.append("assigned", payload.assigned);
                data.append("expected", payload.expected);
                payload.ids.forEach((id) => data.append("hardware_ids[]", id));
                try {
                    await send("save_assignment_bulk.php", data);
                    window.location.reload();
                } catch (error) {
                    setBulkError("bulkAssignConfirmError", error);
                }
            });
            $("bulkAssignConfirmDialog").addEventListener("close", () => {
                dialogs.form.showModal();
            });

            const activeAssignments = () => items.filter((item) => !item.returned);
            const renderBulkReturn = () => {
                const assigneeId = Number($("bulkReturnAssignee").value || 0);
                const visible = activeAssignments().filter((item) => !assigneeId || item.user_id === assigneeId);
                $("bulkReturnList").innerHTML = visible.length ? visible.map((item) => `
                    <label class="bulk-picker-item">
                        <input type="checkbox" value="${item.id}" ${state.bulkReturn.has(item.id) ? "checked" : ""}>
                        <span><strong>${esc(item.tag)} &middot; ${esc(item.hardware)}</strong><small>${esc(item.user)} &middot; expected ${formatDate(item.expected)}</small></span>
                    </label>`).join("") : '<p class="bulk-picker-empty">No active assignments match this assignee.</p>';
                const shownSelected = visible.filter((item) => state.bulkReturn.has(item.id)).length;
                const all = $("bulkReturnAll");
                all.checked = visible.length > 0 && shownSelected === visible.length;
                all.indeterminate = shownSelected > 0 && shownSelected < visible.length;
                all.disabled = visible.length === 0;
                $("bulkReturnCount").textContent = `${state.bulkReturn.size} selected`;
            };
            $("bulkReturnAssignee").addEventListener("change", renderBulkReturn);
            $("bulkReturnList").addEventListener("change", (event) => {
                if (!event.target.matches('input[type="checkbox"]')) return;
                clearBulkError("bulkReturnError");
                limitSelection(state.bulkReturn, event.target, "bulkReturnError");
                renderBulkReturn();
            });
            $("bulkReturnAll").addEventListener("change", (event) => {
                const assigneeId = Number($("bulkReturnAssignee").value || 0);
                const visible = activeAssignments().filter((item) => !assigneeId || item.user_id === assigneeId);
                if (event.target.checked && state.bulkReturn.size + visible.filter((item) => !state.bulkReturn.has(item.id)).length > 50) {
                    event.target.checked = false;
                    setBulkError("bulkReturnError", new Error("Select 50 or fewer items before choosing all shown."));
                    return;
                }
                visible.forEach((item) => event.target.checked ? state.bulkReturn.add(item.id) : state.bulkReturn.delete(item.id));
                clearBulkError("bulkReturnError");
                renderBulkReturn();
            });
            $("bulkReturnButton").addEventListener("click", () => {
                $("bulkReturnForm").reset();
                $("bulkReturnDate").value = today();
                $("bulkReturnDate").max = today();
                state.bulkReturn.clear();
                clearBulkError("bulkReturnError");
                renderBulkReturn();
                $("bulkReturnDialog").showModal();
            });
            $("bulkReturnForm").addEventListener("submit", (event) => {
                event.preventDefault();
                const returned = $("bulkReturnDate").value;
                if (!returned || state.bulkReturn.size === 0) {
                    setBulkError("bulkReturnError", new Error("Choose a return date and at least one active assignment."));
                    return;
                }
                state.bulkReturnPayload = { returned, ids: [...state.bulkReturn] };
                const selected = selectedLabels(state.bulkReturn, items);
                $("bulkReturnPreview").textContent = `Return ${selected.length} item${selected.length === 1 ? "" : "s"} on ${formatDate(returned)}.`;
                $("bulkReturnPreviewList").innerHTML = selected.map((item) => `<li>${esc(item.tag)} &middot; ${esc(item.hardware)} &mdash; ${esc(item.user)}</li>`).join("");
                clearBulkError("bulkReturnConfirmError");
                $("bulkReturnDialog").close();
                $("bulkReturnConfirmDialog").showModal();
            });
            $("bulkReturnConfirmForm").addEventListener("submit", async (event) => {
                event.preventDefault();
                const payload = state.bulkReturnPayload;
                if (!payload) return;
                const data = new FormData();
                data.append("returned", payload.returned);
                payload.ids.forEach((id) => data.append("assignment_ids[]", id));
                try {
                    await send("return_assignment_bulk.php", data);
                    window.location.reload();
                } catch (error) {
                    setBulkError("bulkReturnConfirmError", error);
                }
            });
            $("bulkReturnConfirmDialog").addEventListener("close", () => {
                $("bulkReturnDialog").showModal();
            });
        }

        if (canManage) setupBulkActions();

        
        document.addEventListener("click", (event) => {
            const closer = event.target.closest("[data-close]");
            if (closer) closer.closest("dialog").close();
            if (event.target instanceof HTMLDialogElement) event.target.close();
        });

        render();
    })();
    </script>

</body>
</html>
