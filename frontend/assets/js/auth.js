document.querySelectorAll("[data-password-toggle]").forEach((toggle) => {
    if (toggle.dataset.passwordBound === "true") return;
    toggle.dataset.passwordBound = "true";
    toggle.addEventListener("click", () => {
        const input = document.getElementById(toggle.getAttribute("aria-controls"));
        if (!input) return;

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

document.querySelectorAll("[data-dialog-open]").forEach((trigger) => {
    trigger.addEventListener("click", (event) => {
        event.preventDefault();
        document.getElementById(trigger.dataset.dialogOpen)?.showModal();
    });
});

document.querySelectorAll("[data-dialog-close]").forEach((button) => {
    button.addEventListener("click", () => button.closest("dialog")?.close());
});

document.querySelectorAll(".auth-dialog").forEach((dialog) => {
    dialog.addEventListener("click", (event) => {
        if (event.target === dialog) dialog.close();
    });
});

document.querySelectorAll("form[data-loading-form]").forEach((form) => {
    form.addEventListener("submit", (event) => {
        if (event.defaultPrevented || form.dataset.submitting === "true") {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = "true";
        const button = form.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
            button.setAttribute("aria-busy", "true");
            button.classList.add("is-loading");
            button.dataset.originalText = button.textContent;
            button.textContent = button.dataset.loadingText || "Processing...";
        }
    });
});

const resendForm = document.querySelector("[data-resend-form]");
if (resendForm) {
    const status = document.querySelector(".resend-status");
    const countdown = document.querySelector(".resend-countdown");
    const button = resendForm.querySelector('button[type="submit"]');
    let timerId = null;

    const stopCountdown = () => {
        if (timerId) {
            window.clearTimeout(timerId);
            timerId = null;
        }
    };

    const setButtonDisabled = (disabled) => {
        if (button) button.disabled = disabled;
    };

    const defaultButtonText = button?.dataset.originalText || button?.textContent || "Resend verification email";

    const showCountdown = (seconds) => {
        let remaining = Math.max(0, Number(seconds) || 0);
        stopCountdown();
        if (remaining <= 0) {
            if (countdown) {
                countdown.hidden = true;
                countdown.textContent = "";
            }
            if (button) button.textContent = defaultButtonText;
            setButtonDisabled(false);
            return;
        }

        setButtonDisabled(true);
        if (countdown) {
            countdown.hidden = true;
            countdown.textContent = "";
        }

        const tick = () => {
            if (button) button.textContent = `Resend available in ${remaining}s`;
            if (remaining <= 0) {
                stopCountdown();
                if (button) button.textContent = defaultButtonText;
                setButtonDisabled(false);
                return;
            }
            remaining -= 1;
            timerId = window.setTimeout(tick, 1000);
        };
        tick();
    };

    const retryAfter = Number(countdown?.dataset.resendRetry || 0);
    showCountdown(retryAfter);

    resendForm.addEventListener("submit", (event) => {
        if (button?.disabled) {
            event.preventDefault();
            return;
        }
        if (status) {
            status.hidden = true;
            status.textContent = "";
            status.classList.remove("success", "error");
        }
    });
}

const registerForm = document.querySelector('[data-auth-form="register"]');

if (registerForm) {
    const password = registerForm.elements.password;
    const confirmPassword = registerForm.elements.confirm_password;

    const validatePasswordMatch = () => {
        confirmPassword.setCustomValidity(
            confirmPassword.value && confirmPassword.value !== password.value
                ? "Passwords do not match."
                : ""
        );
    };

    password.addEventListener("input", validatePasswordMatch);
    confirmPassword.addEventListener("input", validatePasswordMatch);
}
