document.addEventListener("DOMContentLoaded", function () {
    const setupMenu = function () {
        const header = document.querySelector("[data-landing-header]");
        const toggle = header ? header.querySelector("[data-menu-toggle]") : null;

        if (!header || !toggle) {
            return;
        }

        const icon = toggle.querySelector("[data-menu-icon]");
        const iconPath = icon ? icon.querySelector("path") : null;

        const setMenu = function (open) {
            header.classList.toggle("nav-open", open);
            toggle.setAttribute("aria-expanded", open ? "true" : "false");
            toggle.setAttribute("aria-label", open ? "Close navigation menu" : "Open navigation menu");

            if (iconPath && icon) {
                iconPath.setAttribute("d", open ? icon.dataset.iconOpen : icon.dataset.iconClosed);
            }
        };

        toggle.addEventListener("click", function () {
            setMenu(toggle.getAttribute("aria-expanded") !== "true");
        });

        header.querySelectorAll("a").forEach(function (link) {
            link.addEventListener("click", function () {
                setMenu(false);
            });
        });

        document.addEventListener("click", function (event) {
            if (header.classList.contains("nav-open") && !header.contains(event.target)) {
                setMenu(false);
            }
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && header.classList.contains("nav-open")) {
                setMenu(false);
                toggle.focus();
            }
        });

        window.addEventListener("resize", function () {
            if (window.innerWidth > 860) {
                setMenu(false);
            }
        });
    };

    const setupPasswordToggles = function () {
        document.querySelectorAll("[data-password-toggle]").forEach((toggle) => {
            if (toggle.dataset.passwordBound === "true") return;
            toggle.dataset.passwordBound = "true";
            toggle.addEventListener("click", () => {
                const input = document.getElementById(toggle.getAttribute("aria-controls"));

                if (!input) {
                    return;
                }

                const visibleIcon = toggle.querySelector('[data-password-icon="visible"]');
                const hiddenIcon = toggle.querySelector('[data-password-icon="hidden"]');
                const showPassword = input.type === "password";

                input.type = showPassword ? "text" : "password";

                if (visibleIcon) {
                    if (showPassword) visibleIcon.setAttribute("hidden", "");
                    else visibleIcon.removeAttribute("hidden");
                }

                if (hiddenIcon) {
                    if (showPassword) hiddenIcon.removeAttribute("hidden");
                    else hiddenIcon.setAttribute("hidden", "");
                }

                toggle.setAttribute("aria-label", `${showPassword ? "Hide" : "Show"} password`);
                toggle.setAttribute("aria-pressed", showPassword ? "true" : "false");
            });
        });
    };

    setupMenu();
    setupPasswordToggles();
});
