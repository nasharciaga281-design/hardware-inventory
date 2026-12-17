document.addEventListener("DOMContentLoaded", () => {
    const root = document.getElementById("notif");
    if (!root) return;

    const bell = document.getElementById("notifBell");
    const badge = document.getElementById("notifBadge");
    const live = document.getElementById("notifLive");
    const menu = document.getElementById("notifMenu");
    const list = document.getElementById("notifList");
    const empty = document.getElementById("notifEmpty");

    const ENDPOINT = "overdue_notifications.php";
    const POLL_MS = 60000;
    const SKELETON = `
        <li class="notif-skeleton" aria-hidden="true">
            <span class="skeleton skeleton-line w60"></span>
            <span class="skeleton skeleton-line w40"></span>
        </li>
        <li class="notif-skeleton" aria-hidden="true">
            <span class="skeleton skeleton-line w40"></span>
            <span class="skeleton skeleton-line w60"></span>
        </li>
        <li class="notif-skeleton" aria-hidden="true">
            <span class="skeleton skeleton-line w60"></span>
            <span class="skeleton skeleton-line w30"></span>
        </li>`;
    let lastCount = null;
    let skeletonTimer = null;

    function showSkeleton() {
        if (list.children.length) return;
        skeletonTimer = window.setTimeout(() => {
            list.innerHTML = SKELETON;
            empty.hidden = true;
            skeletonTimer = null;
        }, 180);
    }

    function hideSkeleton() {
        if (skeletonTimer !== null) {
            window.clearTimeout(skeletonTimer);
            skeletonTimer = null;
        }
        if (list.querySelector(".notif-skeleton")) {
            list.innerHTML = "";
            empty.hidden = false;
        }
    }

    const esc = (value) => String(value).replace(/[&<>"']/g,
        (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

    const dayLabel = (days) => `${days} ${days === 1 ? "day" : "days"} overdue`;

    function render(data) {
        const count = Number(data.count) || 0;
        const items = Array.isArray(data.items) ? data.items : [];

        badge.textContent = count > 99 ? "99+" : String(count);
        badge.hidden = count === 0;
        bell.setAttribute("aria-label", `Overdue notifications: ${count} ${count === 1 ? "item" : "items"}`);

        list.innerHTML = items.map((item) => `
            <li class="notif-item">
                <span class="notif-tag">${esc(item.tag)}</span>
                <span class="notif-assignee">${esc(item.assignee)}</span>
                <span class="notif-days">${esc(dayLabel(Number(item.days_overdue) || 0))}</span>
            </li>`).join("");
        empty.hidden = items.length !== 0;

        if (count !== lastCount) {
            live.textContent = `${count} overdue ${count === 1 ? "assignment" : "assignments"}`;
            lastCount = count;
        }
    }

    async function load() {
        showSkeleton();
        try {
            const response = await fetch(ENDPOINT, { headers: { Accept: "application/json" }, cache: "no-store" });
            if (!response.ok) return;
            const data = await response.json();
            if (data && data.success) render(data);
        } catch (error) {
            // Keep the last known state; the next poll retries.
        } finally {
            hideSkeleton();
        }
    }

    function setOpen(open) {
        menu.hidden = !open;
        bell.setAttribute("aria-expanded", open ? "true" : "false");
        if (open) load();
    }

    bell.addEventListener("click", () => setOpen(menu.hidden));

    document.addEventListener("click", (event) => {
        if (!root.contains(event.target)) setOpen(false);
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && !menu.hidden) {
            setOpen(false);
            bell.focus();
        }
    });

    load();
    window.setInterval(load, POLL_MS);
});
