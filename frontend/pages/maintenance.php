<?php
require_once __DIR__ . '/../../backend/middleware/auth.php';
require_once __DIR__ . '/../../backend/helpers/maintenance_sync.php';
auth_require_page('maintenance.view');
$canManageMaintenance = auth_has_permission('maintenance.manage');
$isTechnician = maintenance_actor_is_technician();
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$technicians = $canManageMaintenance ? maintenance_eligible_technicians($pdo) : [];

$pageTitle       = "Maintenance Log";
$pageDescription = "Record repairs, service, and costs.";
$pageStyles      = ["maintenance"];


$catalog = $pdo->query('SELECT asset_tag, hardware_name FROM hardware ORDER BY asset_tag')
    ->fetchAll(PDO::FETCH_KEY_PAIR);

$records = array_map(static function (array $row): array {
    $row['id'] = (int) $row['id'];
    $row['technician_id'] = (int) $row['technician_id'];
    $row['cost'] = (float) $row['cost'];
    return $row;
}, $pdo->query(
    "SELECT m.maintenance_id AS id, h.asset_tag AS tag,
            m.technician_id, CONCAT(u.first_name, ' ', u.last_name) AS technician_name,
            m.issue_description AS issue, m.maintenance_date AS `date`,
            m.repair_cost AS cost, m.status,
            COALESCE(m.action_taken, '') AS `action`
     FROM maintenance m
     INNER JOIN hardware h ON h.hardware_id = m.hardware_id
     INNER JOIN users u ON u.user_id = m.technician_id
     ORDER BY m.maintenance_date DESC, m.maintenance_id DESC"
)->fetchAll(PDO::FETCH_ASSOC));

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
                        <span>Total Records</span>
                        <span class="stat-icon blue"><i class="bi bi-clipboard-data"></i></span>
                    </div>
                    <h3 id="statTotal">0</h3>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Ongoing Repairs</span>
                        <span class="stat-icon amber"><i class="bi bi-wrench"></i></span>
                    </div>
                    <h3 id="statOngoing">0</h3>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Completed Repairs</span>
                        <span class="stat-icon green"><i class="bi bi-check-circle"></i></span>
                    </div>
                    <h3 id="statCompleted">0</h3>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Total Repair Costs</span>
                        <span class="stat-icon gray"><i class="bi bi-cash-coin"></i></span>
                    </div>
                    <h3 id="statCost">&#8369;0.00</h3>
                </article>
            </div>

            <div class="table-card">

                <div class="table-toolbar" id="toolbar">
                    <label class="search-field">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" data-filter="search" placeholder="Search asset tag, hardware, technician or issue" aria-label="Search maintenance records">
                    </label>

                    <select class="filter-select" data-filter="status" aria-label="Filter by status">
                        <option value="">All statuses</option>
                        <option value="Ongoing">Ongoing</option>
                        <option value="Completed">Completed</option>
                    </select>

                    <?php if ($isTechnician): ?>
                    <label class="filter-check">
                        <input type="checkbox" data-filter="mine" id="myRepairsFilter">
                        <span>My repairs</span>
                    </label>
                    <?php endif; ?>

                    <?php if ($canManageMaintenance): ?>
                    <button type="button" class="primary-button" id="addButton">
                        <i class="bi bi-plus-lg"></i> Add Record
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
                                <th scope="col" data-sort-header="technician" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="technician">Technician <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="issue" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="issue">Issue Description <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="date" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="date">Date <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="cost" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="cost">Repair Cost <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th scope="col" data-sort-header="status" aria-sort="none">
                                    <button type="button" class="sort-button" data-sort="status">Status <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button>
                                </th>
                                <th class="align-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="recordBody"></tbody>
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
        <form id="recordForm" class="modal-body">
            <div class="modal-header">
                <h2 id="formTitle">Add maintenance record</h2>
                <button type="button" class="close-button" data-close aria-label="Close">&times;</button>
            </div>

            <div class="form-grid">
                <label class="field full">Hardware
                    <select name="tag" id="hardwareSelect" required></select>
                </label>
                <label class="field full">Assigned Technician
                    <select name="technician_id" id="technicianSelect" required>
                        <option value="">Select technician</option>
                        <?php foreach ($technicians as $technician): ?>
                        <option value="<?= (int) $technician['user_id'] ?>"><?= htmlspecialchars($technician['technician_name'], ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars($technician['role_name'], ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars($technician['email'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field">Maintenance Date
                    <input type="date" name="date" required>
                </label>
                <label class="field">Repair Cost (&#8369;)
                    <input type="number" name="cost" min="0" step="0.01" value="0" required>
                </label>
                <label class="field full">Status
                    <select name="status" required>
                        <option value="Ongoing">Ongoing</option>
                        <option value="Completed">Completed</option>
                    </select>
                </label>
                <label class="field full">Issue Description
                    <textarea name="issue" rows="2" required placeholder="Describe the hardware problem"></textarea>
                </label>
                <label class="field full">Action Taken
                    <textarea name="action" rows="2" placeholder="Describe the repair performed"></textarea>
                </label>
            </div>

            <p class="form-error" id="formError" role="alert" hidden></p>

            <div class="modal-actions">
                <button type="button" class="secondary-button" data-close>Cancel</button>
                <button type="submit" class="primary-button" id="formSubmit">Save Record</button>
            </div>
        </form>
    </dialog>

    
    <dialog class="modal modal-small" id="viewDialog" aria-labelledby="viewTitle">
        <div class="modal-body">
            <div class="modal-header">
                <h2 id="viewTitle">Maintenance details</h2>
                <button type="button" class="close-button" data-close aria-label="Close">&times;</button>
            </div>
            <dl class="detail-list" id="detailList"></dl>
            <div class="modal-actions">
                <button type="button" class="secondary-button" data-close>Close</button>
                <?php if ($canManageMaintenance): ?>
                <button type="button" class="primary-button" id="viewEdit">
                    <i class="bi bi-pencil"></i> Edit
                </button>
                <?php endif; ?>
            </div>
        </div>
    </dialog>

    
    <dialog class="modal modal-small" id="historyDialog" aria-labelledby="historyTitle">
        <div class="modal-body">
            <div class="modal-header">
                <h2 id="historyTitle">Maintenance history</h2>
                <button type="button" class="close-button" data-close aria-label="Close">&times;</button>
            </div>
            <ol class="history-list" id="historyList"></ol>
            <div class="modal-actions">
                <button type="button" class="secondary-button" data-close>Close</button>
            </div>
        </div>
    </dialog>

    
    <dialog class="modal modal-small" id="completeDialog" aria-labelledby="completeTitle">
        <form id="completeForm" class="modal-body">
            <div class="modal-header">
                <h2 id="completeTitle">Complete maintenance</h2>
                <button type="button" class="close-button" data-close aria-label="Close">&times;</button>
            </div>
            <p class="dialog-text" id="completeText"></p>
            <div class="form-grid">
                <label class="field full">Final Repair Cost (&#8369;)
                    <input type="number" name="cost" min="0" step="0.01" required>
                </label>
                <label class="field full">Action Taken
                    <textarea name="action" rows="3" placeholder="Describe the repair performed"></textarea>
                </label>
            </div>
            <div class="modal-actions">
                <button type="button" class="secondary-button" data-close>Cancel</button>
                <button type="submit" class="primary-button">Mark Completed</button>
            </div>
        </form>
    </dialog>

    <script>
    (() => {
        
        const canManage = <?= json_encode($canManageMaintenance) ?>;
        const isTechnician = <?= json_encode($isTechnician) ?>;
        const currentUserId = <?= (int) $currentUserId ?>;
        const items = <?= json_encode($records, $jsonFlags) ?>;
        const CATALOG = <?= json_encode($catalog, $jsonFlags | JSON_FORCE_OBJECT) ?>;

        const csrf = () => document.querySelector('meta[name="csrf-token"]').content;

        async function send(url, data) {
            const response = await fetch(url, {
                method: "POST",
                headers: { "X-CSRF-Token": csrf() },
                body: data
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || "Something went wrong.");
            }
        }

        const state = {
            search: "", status: "", mine: false, page: 1, perPage: 10,
            editingId: null, // record being edited, or null when adding
            targetId: null   // record shown in the view / complete dialogs
        };

        
        const $ = (id) => document.getElementById(id);
        const body = $("recordBody");
        const form = $("recordForm");
        const dialogs = {
            form: $("formDialog"), view: $("viewDialog"),
            history: $("historyDialog"), complete: $("completeDialog")
        };

        const esc = (value) => String(value).replace(/[&<>"']/g,
            (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

        const today = () => new Date().toLocaleDateString("en-CA"); // YYYY-MM-DD, local time
        const formatDate = (iso) => new Date(`${iso}T00:00:00`)
            .toLocaleDateString("en-US", { month: "short", day: "numeric", year: "numeric" });
        const peso = (amount) => Number(amount)
            .toLocaleString("en-PH", { style: "currency", currency: "PHP" });

        const byId = (id) => items.find((item) => item.id === Number(id));
        const badge = (item) => `<span class="badge ${item.status.toLowerCase()}">${esc(item.status)}</span>`;

        const matches = (item) => {
            const query = state.search.trim().toLowerCase();
            const haystack = [item.tag, CATALOG[item.tag], item.technician_name, item.issue].join(" ").toLowerCase();

            return (!query || haystack.includes(query))
                && (!state.status || item.status === state.status)
                && (!state.mine || item.technician_id === currentUserId);
        };

        const SORT_READERS = {
            tag: (item) => item.tag,
            hardware: (item) => CATALOG[item.tag] || "",
            technician: (item) => item.technician_name || "",
            issue: (item) => item.issue,
            date: (item) => item.date,
            cost: (item) => item.cost,
            status: (item) => item.status,
        };
        const sortRows = himsTableSort(document.querySelector(".data-table"), () => render());

        
        const actionButton = (action, id, icon, label) =>
            `<button type="button" class="icon-button" data-action="${action}" data-id="${id}" aria-label="${label}"><i class="bi ${icon}"></i></button>`;

        const canActOn = (item) => canManage && (!isTechnician || item.technician_id === currentUserId);

        const rowHtml = (item) => `
            <tr>
                <td class="asset-tag">${esc(item.tag)}</td>
                <td class="primary-cell">${esc(CATALOG[item.tag])}</td>
                <td>${esc(item.technician_name)}</td>
                <td>${esc(item.issue)}</td>
                <td>${formatDate(item.date)}</td>
                <td class="cost-cell">${peso(item.cost)}</td>
                <td>${badge(item)}</td>
                <td>
                    <div class="row-actions">
                        ${actionButton("view", item.id, "bi-eye", `View ${esc(item.tag)}`)}
                        ${actionButton("history", item.id, "bi-clock-history", `History of ${esc(item.tag)}`)}
                        ${canActOn(item) ? actionButton("edit", item.id, "bi-pencil", `Edit ${esc(item.tag)}`) : ""}
                        ${canActOn(item) && item.status === "Ongoing" ? actionButton("complete", item.id, "bi-check-circle", `Complete ${esc(item.tag)}`) : ""}
                    </div>
                </td>
            </tr>`;

        function renderStats() {
            const ongoing = items.filter((item) => item.status === "Ongoing").length;

            $("statTotal").textContent = items.length;
            $("statOngoing").textContent = ongoing;
            $("statCompleted").textContent = items.length - ongoing;
            $("statCost").textContent = peso(items.reduce((sum, item) => sum + item.cost, 0));
        }

        function render() {
            const rows = sortRows(items.filter(matches), SORT_READERS);
            const pages = Math.max(1, Math.ceil(rows.length / state.perPage));
            state.page = Math.min(state.page, pages);

            const start = (state.page - 1) * state.perPage;
            const visible = rows.slice(start, start + state.perPage);

            body.innerHTML = visible.length
                ? visible.map(rowHtml).join("")
                : `<tr><td colspan="8" class="empty-message">No maintenance records found.</td></tr>`;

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

        
        body.addEventListener("click", (event) => {
            const button = event.target.closest("[data-action]");
            if (!button) return;

            const { action, id } = button.dataset;
            if (action === "view")     openView(id);
            if (action === "history")  openHistory(id);
            if (action === "edit")     openForm(id);
            if (action === "complete") openComplete(id);
        });

        
        function openForm(id = null) {
            state.editingId = id ? Number(id) : null;
            const select = $("hardwareSelect");
            const techSelect = $("technicianSelect");
            form.reset();
            techSelect.disabled = isTechnician;
            $("formError").hidden = true;
            $("formTitle").textContent = id ? "Edit maintenance record" : "Add maintenance record";
            $("formSubmit").textContent = id ? "Save Changes" : "Save Record";

            if (id) {

                const item = byId(id);
                select.innerHTML = `<option value="${esc(item.tag)}">${esc(item.tag)} - ${esc(CATALOG[item.tag])}</option>`;
                select.disabled = true;
                techSelect.value = String(item.technician_id);
                form.elements.date.value = item.date;
                form.elements.cost.value = item.cost;
                form.elements.status.value = item.status;
                form.elements.issue.value = item.issue;
                form.elements.action.value = item.action;
            } else {

                const busy = new Set(items.filter((item) => item.status === "Ongoing").map((item) => item.tag));
                select.innerHTML = `<option value="">Select hardware</option>` +
                    Object.entries(CATALOG)
                        .filter(([tag]) => !busy.has(tag))
                        .map(([tag, name]) => `<option value="${esc(tag)}">${esc(tag)} - ${esc(name)}</option>`)
                        .join("");
                select.disabled = false;
                if (isTechnician) techSelect.value = String(currentUserId);
                form.elements.date.value = today();
            }

            dialogs.view.close();
            dialogs.form.showModal();
        }

        if ($("addButton")) { $("addButton").addEventListener("click", () => openForm()); }

        form.addEventListener("submit", async (event) => {
            event.preventDefault();

            const data = new FormData(form);
            if (state.editingId) data.append("id", state.editingId);

            try {
                await send(state.editingId ? "update_maintenance.php" : "save_maintenance.php", data);
                dialogs.form.close();
                window.location.reload();
            } catch (error) {
                $("formError").textContent = error.message;
                $("formError").hidden = false;
            }
        });

        
        function openView(id) {
            const item = byId(id);
            state.targetId = item.id;

            const fields = [
                ["Asset tag", esc(item.tag)],
                ["Hardware", esc(CATALOG[item.tag])],
                ["Technician", esc(item.technician_name)],
                ["Date", formatDate(item.date)],
                ["Repair cost", peso(item.cost)],
                ["Issue", esc(item.issue)],
                ["Status", badge(item)],
                ["Action taken", esc(item.action || "-")]
            ];

            $("detailList").innerHTML = fields
                .map(([label, value]) => `<div><dt>${label}</dt><dd>${value}</dd></div>`)
                .join("");

            dialogs.view.showModal();
        }

        if ($("viewEdit")) { $("viewEdit").addEventListener("click", () => openForm(state.targetId)); }

        
        function openHistory(id) {
            const { tag } = byId(id);
            const records = items
                .filter((item) => item.tag === tag)
                .sort((a, b) => b.date.localeCompare(a.date));

            $("historyTitle").textContent = `${tag} - ${CATALOG[tag]}`;
            $("historyList").innerHTML = records.map((item) => `
                <li>
                    <div>
                        <strong>${esc(item.issue)}</strong>
                        <span class="period">${formatDate(item.date)} - ${peso(item.cost)}</span>
                        <span class="period">${esc(item.technician_name)}</span>
                    </div>
                    ${badge(item)}
                </li>`).join("");

            dialogs.history.showModal();
        }

        
        function openComplete(id) {
            const item = byId(id);
            state.targetId = item.id;

            $("completeText").textContent = `${CATALOG[item.tag]} (${item.tag}) - ${item.issue}.`;
            $("completeForm").elements.cost.value = item.cost;
            $("completeForm").elements.action.value = item.action;

            dialogs.complete.showModal();
        }

        $("completeForm").addEventListener("submit", async (event) => {
            event.preventDefault();

            const data = new FormData(event.target);
            data.append("id", state.targetId);

            try {
                await send("complete_maintenance.php", data);
                dialogs.complete.close();
                window.location.reload();
            } catch (error) {
                $("completeText").textContent = error.message;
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
