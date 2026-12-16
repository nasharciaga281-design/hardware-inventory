document.addEventListener("DOMContentLoaded", function () {
    const setupLoginDialog = function () {
        const dialog = document.getElementById("login-dialog");

        if (!dialog || typeof dialog.showModal !== "function") {
            return;
        }

        let opener = null;

        document.querySelectorAll("[data-login-open]").forEach(function (trigger) {
            trigger.addEventListener("click", function (event) {
                event.preventDefault();
                opener = trigger;
                dialog.showModal();

                const email = dialog.querySelector("input[name='email']");
                if (email) {
                    email.focus();
                }
            });
        });

        dialog.querySelectorAll("[data-login-close]").forEach(function (button) {
            button.addEventListener("click", function () {
                dialog.close();
            });
        });

        dialog.addEventListener("click", function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });

        dialog.addEventListener("close", function () {
            if (opener) {
                opener.focus();
                opener = null;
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

    const setupReveals = function () {
        const items = document.querySelectorAll("[data-reveal]");

        if (!items.length) {
            return;
        }

        const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

        if (reduceMotion || !("IntersectionObserver" in window)) {
            items.forEach(function (item) {
                item.classList.add("is-revealed");
            });
            return;
        }

        document.documentElement.classList.add("reveal-ready");

        document.querySelectorAll("[data-reveal-group]").forEach(function (group) {
            group.querySelectorAll("[data-reveal]").forEach(function (item, index) {
                item.style.setProperty("--reveal-delay", `${Math.min(index * 70, 420)}ms`);
            });
        });

        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add("is-revealed");
                observer.unobserve(entry.target);
            });
        }, { rootMargin: "0px 0px -8% 0px", threshold: 0.12 });

        items.forEach(function (item) {
            observer.observe(item);
        });
    };

    const setupScrollProgress = function () {
        const bar = document.querySelector("[data-scroll-progress]");

        if (!bar) {
            return;
        }

        let ticking = false;

        const update = function () {
            const doc = document.documentElement;
            const max = doc.scrollHeight - window.innerHeight;
            const progress = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
            bar.style.transform = `scaleX(${progress})`;
            ticking = false;
        };

        const request = function () {
            if (ticking) return;
            ticking = true;
            window.requestAnimationFrame(update);
        };

        window.addEventListener("scroll", request, { passive: true });
        window.addEventListener("resize", request);
        update();
    };

    setupLoginDialog();
    setupPasswordToggles();
    setupReveals();
    setupScrollProgress();
});
