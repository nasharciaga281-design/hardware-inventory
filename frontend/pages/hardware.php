<?php
require_once __DIR__ . '/../../backend/middleware/auth.php';
auth_require_page('hardware.view');
$canManageHardware = auth_has_permission('hardware.manage');
$pageTitle       = "Asset Register";
$pageDescription = "Browse, record, and maintain hardware assets.";
$pageStyles      = ["hardware"];

$categories = $pdo->query("SELECT category_name FROM categories ORDER BY category_name")->fetchAll(PDO::FETCH_COLUMN);
$locations  = $pdo->query("SELECT location_name FROM locations ORDER BY location_name")->fetchAll(PDO::FETCH_COLUMN);
$brands     = $pdo->query("SELECT brand_name FROM brands ORDER BY brand_name")->fetchAll(PDO::FETCH_COLUMN);
$conditions = ["New", "Good", "Fair", "Poor"];


$statuses = [
    "Available"         => "available",
    "Assigned"          => "assigned",
    "Under Maintenance" => "maintenance",
];


$sql = "SELECT
            h.asset_tag AS tag,
            h.hardware_name AS name,
            c.category_name AS category,
            COALESCE(b.brand_name, '') AS brand,
            h.model,
            l.location_name AS location,
            h.condition_status AS `condition`,
            h.status,
            h.serial_number AS serial,
            h.purchase_date AS purchaseDate,
            h.purchase_cost AS purchaseCost,
            h.description
        FROM hardware h
        INNER JOIN categories c
            ON h.category_id = c.category_id
        INNER JOIN locations l
            ON h.location_id = l.location_id
        LEFT JOIN brands b
            ON b.brand_id = h.brand_id";

$stmt = $pdo->query($sql);

$hardware = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Audit trail for the History block in the asset dialog (Admin and Inventory Manager only).
$historyByTag = [];
if ($canManageHardware) {
    $historyRows = $pdo->query(
        "SELECT hh.asset_tag, hh.action, hh.old_values, hh.new_values, hh.created_at,
                COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))), ''), 'System') AS user_name
         FROM hardware_history hh
         LEFT JOIN users u ON u.user_id = hh.user_id
         ORDER BY hh.created_at DESC, hh.history_id DESC"
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($historyRows as $row) {
        $historyByTag[$row['asset_tag']][] = [
            'action' => $row['action'],
            'user' => $row['user_name'],
            'date' => $row['created_at'],
            'old' => $row['old_values'] !== null ? json_decode($row['old_values'], true) : null,
            'new' => $row['new_values'] !== null ? json_decode($row['new_values'], true) : null,
        ];
    }
}

function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, "UTF-8"); }

function options(array $values, string $selected = ""): string {
    $html = "";
    foreach ($values as $value) {
        $html .= sprintf('<option value="%1$s"%2$s>%1$s</option>', e($value), $value === $selected ? " selected" : "");
    }
    return $html;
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
            <div class="inventory-card">

                
                <div class="inventory-toolbar" id="toolbar">
                    <label class="search-field">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" data-filter="search" placeholder="Search tag, name, brand or model" aria-label="Search hardware">
                    </label>

                    <select class="filter-select" data-filter="category" aria-label="Filter by category">
                        <option value="">All categories</option>
                        <?= options($categories) ?>
                    </select>

                    <select class="filter-select" data-filter="location" aria-label="Filter by location">
                        <option value="">All locations</option>
                        <?= options($locations) ?>
                    </select>

                    <select class="filter-select" data-filter="condition" aria-label="Filter by condition">
                        <option value="">All conditions</option>
                        <?= options($conditions) ?>
                    </select>

                    <select class="filter-select" data-filter="status" aria-label="Filter by status">
                        <option value="">All statuses</option>
                        <?= options(array_keys($statuses)) ?>
                    </select>

                    <?php if ($canManageHardware): ?>
                    <button type="button" class="secondary-button select-button" id="selectButton" aria-pressed="false">
                        <i class="bi bi-check2-square"></i> Select
                    </button>
                    <button type="button" class="primary-button add-button" id="addButton">
                        <i class="bi bi-plus-lg"></i> Add Asset
                    </button>
                    <?php endif; ?>
                </div>

                <?php if ($canManageHardware): ?>
                <div class="bulk-bar" id="bulkBar" hidden>
                    <div class="bulk-selection">
                        <label class="bulk-select-all">
                            <input type="checkbox" id="bulkSelectAll"> <span>Select all</span>
                        </label>
                        <p class="bulk-count"><strong id="selectedCount">0</strong> selected</p>
                    </div>
                    <div class="bulk-actions">
                        <button type="button" class="secondary-button" id="clearSelection">Clear</button>
                        <button type="button" class="danger-button" id="bulkDeleteButton" disabled>
                            <i class="bi bi-trash"></i> Delete selected
                        </button>
                        <button type="button" class="secondary-button" id="doneSelection">Done</button>
                    </div>
                </div>
                <?php endif; ?>

                
                <div class="table-container">
                    <table class="hardware-table" id="hardwareTable">
                        <thead>
                            <tr>
                                <?php if ($canManageHardware): ?>
                                <th class="select-column" id="selectHeader" scope="col" hidden></th>
                                <?php endif; ?>
                                <th scope="col" data-sort-header="tag" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="tag">Asset Tag <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="name" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="name">Asset Name <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="category" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="category">Category <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="brand" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="brand">Brand / Model <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="location" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="location">Location <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="condition" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="condition">Condition <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="status" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="status">Status <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th class="align-right" scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="hardwareBody"></tbody>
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
        <form id="hardwareForm" class="modal-body">
            <div class="modal-header">
                <h2 id="formTitle">Add asset</h2>
                <button type="button" class="close-button" data-close aria-label="Close">&times;</button>
            </div>

            <div class="form-mode" id="formMode" role="group" aria-label="Add mode" data-mode="single">
                <button type="button" class="mode-button is-active" data-mode="single" aria-pressed="true">
                    <i class="bi bi-plus-circle" aria-hidden="true"></i> Single
                </button>
                <button type="button" class="mode-button" data-mode="bulk" aria-pressed="false">
                    <i class="bi bi-collection" aria-hidden="true"></i> Bulk add
                </button>
            </div>

            <div class="modal-form-grid" id="singleFields">
                <label>Asset Tag
                    <input name="tag" required placeholder="e.g. LAP-0006">
                </label>
                <label>Hardware Name
                    <input name="name" required placeholder="e.g. Dell Latitude 5440">
                </label>
                <label>Category
                    <select name="category" required>
                        <option value="">Select category</option>
                        <?= options($categories) ?>
                    </select>
                </label>
                <label>Location
                    <select name="location" required>
                        <option value="">Select location</option>
                        <?= options($locations) ?>
                    </select>
                </label>
                <label>Brand
                    <input name="brand" list="brandOptions" placeholder="e.g. Dell">
                    <datalist id="brandOptions"><?= options($brands) ?></datalist>
                </label>
                <label>Model
                    <input name="model" placeholder="e.g. Latitude 5440">
                </label>
                <label>Serial Number
                    <input name="serial" placeholder="Enter serial number">
                </label>
                <label>Purchase Date
                    <input type="date" name="purchaseDate">
                </label>
                <label>Purchase Cost (PHP)
                    <input type="number" name="purchaseCost" min="0" step="0.01" placeholder="0.00">
                </label>
                <label>Condition
                    <select name="condition" required><?= options($conditions, "Good") ?></select>
                </label>
                <label class="full-field">Description
                    <textarea name="description" rows="3" placeholder="Additional hardware details"></textarea>
                </label>
                <input type="hidden" name="status" value="Available">
            </div>

            <div class="modal-form-grid" id="bulkFields" hidden>
                <div class="bulk-tag-group full-field">
                    <p class="group-label">Asset tags</p>
                    <div class="bulk-tag-grid">
                        <label class="prefix-field">Asset Tag Prefix
                            <input name="bulk_prefix" placeholder="e.g. LAP-2026" required>
                        </label>
                        <label class="quantity-field">Quantity
                            <input type="number" name="bulk_quantity" min="2" max="100" value="2" required>
                        </label>
                        <input type="hidden" name="bulk_start" value="">
                    </div>
                    <p class="bulk-preview" id="bulkPreview" aria-live="polite"></p>
                </div>

                <label>Hardware Name
                    <input name="bulk_name" required placeholder="e.g. Dell Latitude 5440">
                </label>
                <label>Category
                    <select name="bulk_category" required>
                        <option value="">Select category</option>
                        <?= options($categories) ?>
                    </select>
                </label>
                <label>Location
                    <select name="bulk_location" required>
                        <option value="">Select location</option>
                        <?= options($locations) ?>
                    </select>
                </label>
                <label>Brand
                    <input name="bulk_brand" list="brandOptions" placeholder="e.g. Dell">
                </label>
                <label>Model
                    <input name="bulk_model" placeholder="e.g. Latitude 5440">
                </label>

                <div class="bulk-details-row full-field">
                    <div class="serial-block">
                        <div class="serial-head">
                            <span>Serial Numbers <span class="field-hint">(optional)</span></span>
                            <span class="serial-count" id="serialCount"></span>
                        </div>
                        <div class="serial-list" id="bulkSerialList"></div>
                    </div>

                    <div class="bulk-side-fields">
                        <label>Purchase Date
                            <input type="date" name="bulk_purchaseDate">
                        </label>
                        <label>Purchase Cost (PHP)
                            <input type="number" name="bulk_purchaseCost" min="0" step="0.01" placeholder="0.00">
                        </label>
                        <label>Condition
                            <select name="bulk_condition"><?= options($conditions, "Good") ?></select>
                        </label>
                    </div>
                </div>

                <label class="full-field">Description
                    <textarea name="bulk_description" rows="3" placeholder="Additional hardware details"></textarea>
                </label>
            </div>

            <p class="form-error" id="formError" role="alert" hidden></p>

            <div class="modal-actions">
                <button type="button" class="secondary-button" data-close>Cancel</button>
                <button type="submit" class="primary-button" id="formSubmit">Add to List</button>
                <button type="button" class="primary-button" id="bulkDone" hidden>Done</button>
            </div>
        </form>
    </dialog>

    
    <dialog class="modal modal-small" id="viewDialog" aria-labelledby="viewTitle">
        <div class="modal-body">
            <div class="modal-header">
                <h2 id="viewTitle">Asset details</h2>
                <button type="button" class="close-button" data-close aria-label="Close">&times;</button>
            </div>
            <dl class="detail-list" id="detailList"></dl>
            <?php if ($canManageHardware): ?>
            <div class="history-block">
                <h3 class="history-title">History</h3>
                <ol class="history-list" id="historyList"></ol>
            </div>
            <?php endif; ?>
            <div class="modal-actions">
                <button type="button" class="secondary-button" data-close>Close</button>
                <?php if ($canManageHardware): ?>
                <button type="button" class="primary-button" id="viewEdit">
                    <i class="bi bi-pencil"></i> Edit
                </button>
                <?php endif; ?>
            </div>
        </div>
    </dialog>

    
    <dialog class="modal modal-small" id="deleteDialog" aria-labelledby="deleteTitle">
        <div class="modal-body">
            <div class="modal-header">
                <div class="confirm-heading">
                    <span class="confirm-icon danger" aria-hidden="true"><i class="bi bi-trash3"></i></span>
                    <h2 id="deleteTitle">Delete asset</h2>
                </div>
                <button type="button" class="close-button" data-close aria-label="Close">&times;</button>
            </div>
            <p class="delete-text" id="deleteText"></p>
            <ul class="delete-list" id="deleteList"></ul>
            <p class="form-error" id="deleteError" role="alert" hidden></p>
            <div class="modal-actions">
                <button type="button" class="secondary-button" id="deleteCancel" data-close>Cancel</button>
                <button type="button" class="danger-button" id="deleteConfirm">Delete</button>
            </div>
        </div>
    </dialog>

    <script>
    (() => {
        
        const canManage = <?= json_encode($canManageHardware) ?>;
        const items = <?= json_encode($hardware, $jsonFlags) ?>;
        const HISTORY = <?= json_encode($historyByTag, $jsonFlags) ?>;
        const STATUS_CLASS = <?= json_encode($statuses, $jsonFlags) ?>;

        const state = {
            search: "", category: "", location: "", condition: "", status: "",
            page: 1, perPage: 10,
            sortKey: null, sortDir: "asc",
            editingTag: null,  // tag being edited, or null when adding
            targetTag: null,   // tag shown in the view dialog
            formMode: "single",
            selectMode: false,
            selected: new Set(),
            filteredTags: [],
            deleteTags: []
        };

        
        const $ = (id) => document.getElementById(id);
        const body = $("hardwareBody");
        const table = $("hardwareTable");
        const form = $("hardwareForm");
        const formDialog = $("formDialog");
        const viewDialog = $("viewDialog");
        const deleteDialog = $("deleteDialog");
        const collator = new Intl.Collator(undefined, { numeric: true, sensitivity: "base" });

        
        const esc = (value) => String(value).replace(/[&<>"']/g,
            (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

        const badge = (label, modifier) => `<span class="status-badge ${modifier}">${esc(label)}</span>`;
        const conditionBadge = (item) => badge(item.condition, item.condition.toLowerCase());
        const statusBadge = (item) => badge(item.status, STATUS_CLASS[item.status]);
        const brandModel = (item) => [item.brand, item.model].filter(Boolean).join(" - ") || "-";
        const find = (tag) => items.find((item) => item.tag === tag);

        const SORT_KEYS = {
            tag: (item) => item.tag,
            name: (item) => item.name,
            category: (item) => item.category,
            brand: (item) => brandModel(item),
            location: (item) => item.location,
            condition: (item) => item.condition,
            status: (item) => item.status,
        };

        
        const HISTORY_ACTIONS = {
            created: "Created", updated: "Updated", assigned: "Assigned", returned: "Returned",
            maintenance_created: "Maintenance opened", maintenance_updated: "Maintenance updated",
            maintenance_completed: "Maintenance completed", deleted: "Deleted"
        };

        const historyDayKey = (value) => String(value || "").slice(0, 10);
        const historyTime = (value) => String(value || "").slice(11, 16);
        const historyDayLabel = (key) => {
            const date = new Date(`${key}T00:00:00`);
            return Number.isNaN(date.getTime())
                ? key
                : date.toLocaleDateString("en-PH", { year: "numeric", month: "short", day: "numeric" });
        };

        const historyHtml = (entries) => entries.length
            ? entries.map((entry) => `
                <li class="history-row">
                    <time class="history-when">${esc(historyDayLabel(historyDayKey(entry.date)))} · ${esc(historyTime(entry.date))}</time>
                    <span class="history-action">${esc(HISTORY_ACTIONS[entry.action] || entry.action)}</span>
                    <span class="history-user">${esc(entry.user)}</span>
                </li>`).join("")
            : `<li class="history-empty">No history recorded for this asset.</li>`;

        const matches = (item) => {
            const query = state.search.trim().toLowerCase();
            const haystack = [item.tag, item.name, item.brand, item.model].join(" ").toLowerCase();

            return (!query || haystack.includes(query))
                && (!state.category  || item.category  === state.category)
                && (!state.location  || item.location  === state.location)
                && (!state.condition || item.condition === state.condition)
                && (!state.status    || item.status    === state.status);
        };

        
        const rowHtml = (item) => `
            <tr class="${state.selected.has(item.tag) ? "is-selected" : ""}">
                ${canManage && state.selectMode ? `<td class="select-cell">
                    <input type="checkbox" class="row-select" data-tag="${esc(item.tag)}"${state.selected.has(item.tag) ? " checked" : ""} aria-label="Select ${esc(item.tag)}">
                </td>` : ""}
                <td class="asset-tag">${esc(item.tag)}</td>
                <td class="hardware-name">${esc(item.name)}</td>
                <td>${esc(item.category)}</td>
                <td>${esc(brandModel(item))}</td>
                <td>${esc(item.location)}</td>
                <td>${conditionBadge(item)}</td>
                <td>${statusBadge(item)}</td>
                <td>
                    <div class="row-actions">
                        <button type="button" class="icon-button" data-action="view" data-tag="${esc(item.tag)}" aria-label="View ${esc(item.name)}"><i class="bi bi-eye"></i></button>
                        ${canManage ? `<button type="button" class="icon-button" data-action="edit" data-tag="${esc(item.tag)}" aria-label="Edit ${esc(item.name)}"><i class="bi bi-pencil"></i></button>
                        <button type="button" class="icon-button danger" data-action="delete" data-tag="${esc(item.tag)}" aria-label="Delete ${esc(item.name)}"><i class="bi bi-trash"></i></button>` : ""}
                    </div>
                </td>
            </tr>`;

        function filteredRows() {
            const rows = items.filter(matches);
            if (state.sortKey) {
                const read = SORT_KEYS[state.sortKey];
                const factor = state.sortDir === "asc" ? 1 : -1;
                rows.sort((a, b) => collator.compare(read(a), read(b)) * factor);
            }
            return rows;
        }

        function render() {
            const rows = filteredRows();
            const pages = Math.max(1, Math.ceil(rows.length / state.perPage));
            state.page = Math.min(state.page, pages);

            const start = (state.page - 1) * state.perPage;
            const visible = rows.slice(start, start + state.perPage);
            state.filteredTags = rows.map((item) => item.tag);

            body.innerHTML = visible.length
                ? visible.map(rowHtml).join("")
                : `<tr><td colspan="${canManage && state.selectMode ? 9 : 8}" class="empty-message">No matching hardware found.</td></tr>`;

            $("summary").textContent = rows.length
                ? `Showing ${start + 1}-${start + visible.length} of ${rows.length}`
                : "Showing 0 of 0";
            $("pageLabel").textContent = `${state.page} / ${pages}`;
            $("prevPage").disabled = state.page <= 1;
            $("nextPage").disabled = state.page >= pages;

            syncSelectionUi();
            syncSortHeaders();
        }

        function syncSelectionUi() {
            if (!canManage) return;

            $("selectHeader").hidden = !state.selectMode;
            $("bulkBar").hidden = !state.selectMode;

            const filtered = state.filteredTags;
            const filteredChosen = filtered.filter((tag) => state.selected.has(tag)).length;
            const bulkSelectAll = $("bulkSelectAll");
            bulkSelectAll.checked = filtered.length > 0 && filteredChosen === filtered.length;
            bulkSelectAll.indeterminate = filteredChosen > 0 && filteredChosen < filtered.length;
            bulkSelectAll.disabled = filtered.length === 0;

            $("selectedCount").textContent = state.selected.size;
            $("bulkDeleteButton").disabled = state.selected.size === 0;
        }

        function syncSortHeaders() {
            table.querySelectorAll("th[data-sort-header]").forEach((th) => {
                const button = th.querySelector("[data-sort]");
                const icon = button.querySelector("i");
                const active = th.dataset.sortHeader === state.sortKey;

                th.setAttribute("aria-sort", active ? (state.sortDir === "asc" ? "ascending" : "descending") : "none");
                button.classList.toggle("is-active", active);
                icon.className = active
                    ? (state.sortDir === "asc" ? "bi bi-arrow-up" : "bi bi-arrow-down")
                    : "bi bi-arrow-down-up";
            });
        }

        
        $("toolbar").addEventListener("input", (event) => {
            const key = event.target.dataset.filter;
            if (!key) return;
            state[key] = event.target.value;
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

        table.addEventListener("click", (event) => {
            const button = event.target.closest("[data-sort]");
            if (!button) return;
            const key = button.dataset.sort;

            if (state.sortKey === key) {
                state.sortDir = state.sortDir === "asc" ? "desc" : "asc";
            } else {
                state.sortKey = key;
                state.sortDir = "asc";
            }
            render();
        });

        if (canManage) {
            function toggleSelectionMode() {
                state.selectMode = !state.selectMode;
                if (!state.selectMode) state.selected.clear();

                const button = $("selectButton");
                button.classList.toggle("is-active", state.selectMode);
                button.setAttribute("aria-pressed", state.selectMode ? "true" : "false");
                button.innerHTML = state.selectMode
                    ? '<i class="bi bi-x-lg"></i> Cancel'
                    : '<i class="bi bi-check2-square"></i> Select';

                render();
            }

            $("selectButton").addEventListener("click", () => toggleSelectionMode());

            $("bulkSelectAll").addEventListener("change", () => {
                state.filteredTags.forEach((tag) => {
                    if ($("bulkSelectAll").checked) state.selected.add(tag);
                    else state.selected.delete(tag);
                });
                render();
            });

            body.addEventListener("change", (event) => {
                const checkbox = event.target.closest(".row-select");
                if (!checkbox) return;
                if (checkbox.checked) state.selected.add(checkbox.dataset.tag);
                else state.selected.delete(checkbox.dataset.tag);
                checkbox.closest("tr").classList.toggle("is-selected", checkbox.checked);
                syncSelectionUi();
            });

            $("clearSelection").addEventListener("click", () => {
                state.selected.clear();
                render();
            });

            $("doneSelection").addEventListener("click", () => toggleSelectionMode());

            $("bulkDeleteButton").addEventListener("click", () => {
                if (!state.selected.size) return;
                openDelete([...state.selected]);
            });
        }

        
        body.addEventListener("click", (event) => {
            const button = event.target.closest("[data-action]");
            if (!button) return;

            const { action, tag } = button.dataset;
            if (action === "view")   openView(tag);
            if (action === "edit")   openForm(tag);
            if (action === "delete") openDelete([tag]);
        });

        
        function openForm(tag = null) {
            state.editingTag = tag;
            form.reset();
            $("formError").hidden = true;
            $("formMode").hidden = Boolean(tag);
            $("bulkDone").hidden = true;
            $("formSubmit").hidden = false;
            $("bulkPreview").textContent = "";
            $("bulkPreview").classList.remove("is-ready", "is-success");
            setFormMode("single");
            form.elements.tag.readOnly = Boolean(tag);
            $("formTitle").textContent = tag ? "Edit asset" : "Add asset";
            $("formSubmit").textContent = tag ? "Save Changes" : "Add to List";

            if (tag) {
                const item = find(tag);
                Object.entries(item).forEach(([key, value]) => { form.elements[key].value = value; });
            }

            viewDialog.close();
            formDialog.showModal();
        }

        if ($("addButton")) { $("addButton").addEventListener("click", () => openForm()); }

        
        function setFormMode(mode) {
            state.formMode = mode;
            $("formMode").dataset.mode = mode;
            $("formMode").querySelectorAll("[data-mode]").forEach((button) => {
                const active = button.dataset.mode === mode;
                button.classList.toggle("is-active", active);
                button.setAttribute("aria-pressed", active ? "true" : "false");
            });

            const bulk = mode === "bulk";
            $("singleFields").hidden = bulk;
            $("bulkFields").hidden = !bulk;
            $("singleFields").querySelectorAll("input, select, textarea").forEach((field) => { field.disabled = bulk; });
            $("bulkFields").querySelectorAll("input, select, textarea").forEach((field) => { field.disabled = !bulk; });
            $("formSubmit").textContent = bulk ? "Create units" : (state.editingTag ? "Save Changes" : "Add to List");

            if (bulk) {
                syncBulkStart();
                renderSerialInputs();
                updateBulkPreview();
            }
        }

        const pad4 = (value) => String(value).padStart(4, "0");
        const escapeRegExp = (value) => value.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
        const bulkField = (name) => $("bulkFields").querySelector(`[name="bulk_${name}"]`);
        const bulkPrefix = () => bulkField("prefix").value.trim().replace(/-+$/, "");

        function nextStartNumber(prefix) {
            const pattern = new RegExp(`^${escapeRegExp(prefix)}-(\\d+)$`);
            let highest = 0;

            items.forEach((item) => {
                const match = String(item.tag).match(pattern);
                if (match) highest = Math.max(highest, parseInt(match[1], 10));
            });

            return highest + 1;
        }

        function syncBulkStart() {
            const prefix = bulkPrefix();
            bulkField("start").value = prefix ? nextStartNumber(prefix) : "";
        }

        function updateSerialCount() {
            const inputs = [...$("bulkSerialList").querySelectorAll("input")];
            const filled = inputs.filter((input) => input.value.trim() !== "").length;
            $("serialCount").textContent = inputs.length ? `${filled} / ${inputs.length} filled` : "";
        }

        function renderSerialInputs() {
            const list = $("bulkSerialList");
            const prefix = bulkPrefix();
            const start = parseInt(bulkField("start").value, 10) || 1;
            const quantity = parseInt(bulkField("quantity").value, 10);
            const previous = [...list.querySelectorAll("input")].map((input) => input.value);
            list.innerHTML = "";

            if (!Number.isInteger(quantity) || quantity < 2) {
                $("serialCount").textContent = "";
                return;
            }

            const count = Math.min(quantity, 100);
            for (let index = 0; index < count; index++) {
                const tag = prefix ? `${prefix}-${pad4(start + index)}` : "";
                const labelText = tag || `Unit ${index + 1}`;
                const row = document.createElement("label");
                row.className = "serial-row";

                const label = document.createElement("span");
                label.className = "serial-tag";
                label.textContent = labelText;

                const input = document.createElement("input");
                input.type = "text";
                input.name = "bulk_serials[]";
                input.placeholder = "Serial number";
                input.value = previous[index] || "";
                input.setAttribute("aria-label", `Serial number for ${labelText}`);

                row.append(label, input);
                list.append(row);
            }

            updateSerialCount();
        }

        function updateBulkPreview() {
            const preview = $("bulkPreview");
            const prefix = bulkPrefix();
            const start = parseInt(bulkField("start").value, 10);
            const quantity = parseInt(bulkField("quantity").value, 10);

            preview.classList.remove("is-success");

            if (!prefix || !Number.isInteger(start) || start < 1 || !Number.isInteger(quantity) || quantity < 2 || quantity > 100) {
                preview.textContent = "";
                preview.classList.remove("is-ready");
                return;
            }

            const first = `${prefix}-${pad4(start)}`;
            const last = `${prefix}-${pad4(start + quantity - 1)}`;
            preview.textContent = `Will create ${first} to ${last} · ${quantity} units`;
            preview.classList.add("is-ready");
        }

        $("formMode").addEventListener("click", (event) => {
            const button = event.target.closest("[data-mode]");
            if (button) setFormMode(button.dataset.mode);
        });

        $("bulkFields").addEventListener("input", (event) => {
            const name = event.target.name;

            if (name === "bulk_prefix") {
                syncBulkStart();
                renderSerialInputs();
            } else if (name === "bulk_quantity") {
                renderSerialInputs();
            } else if (name === "bulk_serials[]") {
                updateSerialCount();
            }

            updateBulkPreview();
        });

        async function submitBulk() {
            const payload = new URLSearchParams();
            $("bulkFields").querySelectorAll("[name]").forEach((field) => {
                payload.append(field.name.replace(/^bulk_/, ""), field.value);
            });

            try {
                const response = await fetch("save_hardware_bulk.php", {
                    method: "POST",
                    headers: { "X-CSRF-Token": document.querySelector('meta[name="csrf-token"]').content },
                    body: payload
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || "Unable to create the hardware units.");
                }

                $("formError").hidden = true;
                const preview = $("bulkPreview");
                preview.textContent = result.message;
                preview.classList.add("is-success");
                $("formSubmit").hidden = true;
                $("bulkDone").hidden = false;
            } catch (error) {
                $("formError").textContent = error.message;
                $("formError").hidden = false;
            }
        }

        $("bulkDone").addEventListener("click", () => window.location.reload());

        form.addEventListener("submit", async (event) => {
            event.preventDefault();

            if (state.formMode === "bulk" && !state.editingTag) {
                await submitBulk();
                return;
            }

            const formData = new FormData(form);
            const endpoint = state.editingTag ? "update_hardware.php" : "save_hardware.php";

            try {
                const response = await fetch(endpoint, {
                    method: "POST",
                    headers: { "X-CSRF-Token": document.querySelector('meta[name="csrf-token"]').content },
                    body: formData
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || "Unable to save hardware.");
                }

                // Close the form and reload database records
                formDialog.close();
                window.location.reload();

            } catch (error) {
                $("formError").textContent = error.message;
                $("formError").hidden = false;
            }
        });

        
        function openView(tag) {
            const item = find(tag);
            state.targetTag = tag;

            const fields = [
                ["Asset tag", esc(item.tag)],
                ["Hardware name", esc(item.name)],
                ["Category", esc(item.category)],
                ["Brand / Model", esc(brandModel(item))],
                ["Location", esc(item.location)],
                ["Serial number", esc(item.serial || "-")],
                ["Purchase date", esc(item.purchaseDate || "-")],
                ["Purchase cost", esc(item.purchaseCost ? `PHP ${Number(item.purchaseCost).toLocaleString("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}` : "-")],
                ["Condition", conditionBadge(item)],
                ["Status", statusBadge(item)],
                ["Description", esc(item.description || "-")]
            ];

            $("detailList").innerHTML = fields
                .map(([label, value]) => `<div><dt>${label}</dt><dd>${value}</dd></div>`)
                .join("");

            if (canManage && $("historyList")) {
                $("historyList").innerHTML = historyHtml(HISTORY[tag] || []);
            }

            viewDialog.showModal();
        }

        if ($("viewEdit")) { $("viewEdit").addEventListener("click", () => openForm(state.targetTag)); }

        
        function openDelete(tags) {
            const entries = [...new Set(tags)]
                .map(find)
                .filter(Boolean)
                .sort((a, b) => collator.compare(a.tag, b.tag));

            if (!entries.length) {
                state.deleteTags = [];
                $("deleteTitle").textContent = "Nothing to delete";
                $("deleteText").textContent = "No assets are selected. Select at least one asset and try again.";
                $("deleteList").innerHTML = "";
                $("deleteError").hidden = true;
                $("deleteConfirm").hidden = true;
                $("deleteCancel").textContent = "Close";
                deleteDialog.showModal();
                return;
            }

            state.deleteTags = entries.map((item) => item.tag);
            const many = entries.length > 1;

            $("deleteTitle").textContent = many ? `Delete ${entries.length} assets` : "Delete asset";
            $("deleteText").textContent = many
                ? "These assets will be removed from the register. Assets with assignment or maintenance records will be skipped."
                : `${entries[0].name} (${entries[0].tag}) will be removed from the register.`;
            $("deleteList").innerHTML = entries
                .map((item) => `<li><span class="delete-tag">${esc(item.tag)}</span><span class="delete-name">${esc(item.name)}</span></li>`)
                .join("");
            $("deleteError").hidden = true;
            $("deleteConfirm").hidden = false;
            $("deleteConfirm").textContent = many ? `Delete ${entries.length}` : "Delete";
            $("deleteCancel").textContent = "Cancel";
            deleteDialog.showModal();
        }

        $("deleteConfirm").addEventListener("click", async () => {
            const tags = state.deleteTags;
            if (!tags.length) return;

            const payload = new URLSearchParams();
            tags.forEach((tag) => payload.append("tags[]", tag));

            try {
                const response = await fetch("delete_hardware.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded",
                        "X-CSRF-Token": document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: payload
                });
                const result = await response.json();
                const deleted = Array.isArray(result.deleted) ? result.deleted : [];
                const failed = Array.isArray(result.failed) ? result.failed : [];

                if (!deleted.length && !failed.length) {
                    throw new Error(result.message || "Unable to delete hardware.");
                }

                deleted.forEach((tag) => {
                    const index = items.findIndex((item) => item.tag === tag);
                    if (index >= 0) items.splice(index, 1);
                    state.selected.delete(tag);
                });
                render();

                if (failed.length) {
                    $("deleteText").textContent = `${deleted.length} asset${deleted.length === 1 ? "" : "s"} deleted. These could not be deleted:`;
                    $("deleteList").innerHTML = failed
                        .map((entry) => `<li><span class="delete-tag">${esc(entry.tag)}</span><span class="delete-name">${esc(entry.message)}</span></li>`)
                        .join("");
                    $("deleteError").hidden = true;
                    $("deleteConfirm").hidden = true;
                    $("deleteCancel").textContent = "Close";
                } else {
                    deleteDialog.close();
                }
            } catch (error) {
                $("deleteError").textContent = error.message;
                $("deleteError").hidden = false;
            }
        });

        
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
