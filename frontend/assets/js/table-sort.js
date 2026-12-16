// Shared sortable table headers: click a column to sort, click again to reverse.
function himsTableSort(table, onChange) {
    const collator = new Intl.Collator(undefined, { numeric: true, sensitivity: "base" });
    const state = { key: null, dir: "asc" };

    function sync() {
        table.querySelectorAll("th[data-sort-header]").forEach((th) => {
            const button = th.querySelector("[data-sort]");
            const icon = button ? button.querySelector("i") : null;
            const active = th.dataset.sortHeader === state.key;

            th.setAttribute("aria-sort", active ? (state.dir === "asc" ? "ascending" : "descending") : "none");
            if (button) button.classList.toggle("is-active", active);
            if (icon) {
                icon.className = active
                    ? (state.dir === "asc" ? "bi bi-arrow-up" : "bi bi-arrow-down")
                    : "bi bi-arrow-down-up";
            }
        });
    }

    table.addEventListener("click", (event) => {
        const button = event.target.closest("[data-sort]");
        if (!button) return;

        const key = button.dataset.sort;
        if (state.key === key) {
            state.dir = state.dir === "asc" ? "desc" : "asc";
        } else {
            state.key = key;
            state.dir = "asc";
        }

        sync();
        onChange();
    });

    return function sortRows(rows, readers) {
        if (!state.key || !readers[state.key]) return rows;
        const read = readers[state.key];
        const factor = state.dir === "asc" ? 1 : -1;

        return [...rows].sort((a, b) =>
            collator.compare(String(read(a) ?? ""), String(read(b) ?? "")) * factor);
    };
}
