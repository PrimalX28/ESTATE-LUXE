import "./bootstrap";

import Alpine from "alpinejs";

window.Alpine = Alpine;

Alpine.start();

document.querySelectorAll("[data-live-search]").forEach((form) => {
    const results = document.querySelector(form.dataset.results);
    const status = form.parentElement.querySelector("[data-live-status]");
    if (!results || !status) return;

    let timer;
    let controller;
    let requestNumber = 0;

    const buildUrl = () => {
        const url = new URL(form.action, window.location.href);
        const params = new URLSearchParams();

        new FormData(form).forEach((value, key) => {
            if (typeof value === "string" && value.trim() !== "") params.set(key, value);
        });
        url.search = params.toString();
        return url;
    };

    const loadResults = async (url = buildUrl()) => {
        clearTimeout(timer);
        controller?.abort();
        controller = new AbortController();
        const currentRequest = ++requestNumber;
        results.setAttribute("aria-busy", "true");
        status.setAttribute("role", "status");
        status.classList.remove("text-rose-700");
        status.textContent = "Loading results…";

        try {
            const response = await fetch(url, {
                headers: { "X-Requested-With": "XMLHttpRequest", Accept: "text/html" },
                signal: controller.signal,
            });
            if (response.redirected || !response.ok) throw new Error(`Request failed (${response.status}).`);

            results.innerHTML = await response.text();
            window.history.replaceState({}, "", url);
            status.textContent = "Results updated.";
        } catch (error) {
            if (error.name === "AbortError" || currentRequest !== requestNumber) return;

            status.setAttribute("role", "alert");
            status.classList.add("text-rose-700");
            status.textContent = "Could not load results. Please try again.";
        } finally {
            if (currentRequest === requestNumber) results.setAttribute("aria-busy", "false");
        }
    };

    form.addEventListener("submit", (event) => {
        event.preventDefault();
        clearTimeout(timer);
        loadResults();
    });

    form.addEventListener("input", (event) => {
        if (!event.target.matches("[data-live-input]")) return;
        clearTimeout(timer);
        timer = setTimeout(() => loadResults(), 300);
    });

    form.addEventListener("change", (event) => {
        if (event.target.matches("[data-live-filter]")) loadResults();
    });

    form.addEventListener("click", (event) => {
        const clearButton = event.target.closest("[data-live-clear]");
        if (clearButton) {
            event.preventDefault();
            form.querySelectorAll('input[type="search"], select').forEach((input) => { input.value = ""; });
            form.querySelector('[name="sort"]').value = form.dataset.defaultSort;
            form.querySelector('[name="direction"]').value = form.dataset.defaultDirection;
            loadResults();
            return;
        }

        const sortButton = event.target.closest("[data-sort]");
        if (sortButton) {
            const sortInput = form.querySelector('[name="sort"]');
            const directionInput = form.querySelector('[name="direction"]');
            directionInput.value = sortInput.value === sortButton.dataset.sort
                ? (directionInput.value === "asc" ? "desc" : "asc")
                : form.dataset.defaultDirection;
            sortInput.value = sortButton.dataset.sort;
            loadResults();
        }
    });

    results.addEventListener("click", (event) => {
        const link = event.target.closest("a[href]");
        if (!link || !link.href) return;

        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin || url.pathname !== new URL(form.action).pathname || !url.searchParams.has("page")) return;

        event.preventDefault();
        loadResults(url);
    });
});

const toastContainer = document.getElementById("estate-luxe-toasts");

if (toastContainer) {
    const toastTypes = {
        success: {
            icon: '<path d="M20 6 9 17l-5-5"/>',
        },
        error: {
            icon: '<path d="M18 6 6 18M6 6l12 12"/>',
        },
        warning: {
            icon: '<path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
        },
        info: {
            icon: '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4m0-4h.01"/>',
        },
        loading: {
            icon: '<path d="M21 12a9 9 0 1 1-6.2-8.6"/>',
        },
    };

    const icon = (path) => {
        const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
        svg.setAttribute("viewBox", "0 0 24 24");
        svg.setAttribute("fill", "none");
        svg.setAttribute("stroke", "currentColor");
        svg.setAttribute("stroke-width", "2");
        svg.setAttribute("stroke-linecap", "round");
        svg.setAttribute("stroke-linejoin", "round");
        svg.setAttribute("aria-hidden", "true");
        svg.innerHTML = path;
        return svg;
    };

    const dismissToast = (element) => {
        if (element.classList.contains("is-leaving")) return;

        element.classList.add("is-leaving");
        element.addEventListener("animationend", (event) => {
            if (event.animationName === "elx-toast-out") element.remove();
        });
        window.setTimeout(() => element.remove(), 400);
    };

    const createToast = ({
        type = "info",
        title,
        message = "",
        duration = 5000,
        action,
    } = {}) => {
        if (!Object.prototype.hasOwnProperty.call(toastTypes, type)) {
            throw new TypeError(`Unsupported toast type: ${type}`);
        }

        const toastType = toastTypes[type];
        const requestedDuration = Number(duration);
        if (type !== "loading" && (!Number.isFinite(requestedDuration) || requestedDuration < 0)) {
            throw new RangeError("Toast duration must be a non-negative finite number.");
        }
        const timeout = type === "loading" ? 0 : requestedDuration;
        const element = document.createElement("div");
        element.className = "elx-toast";
        element.dataset.type = type;
        element.setAttribute("role", type === "error" ? "alert" : "status");

        const content = document.createElement("div");
        content.className = "elx-toast__content";

        const badge = document.createElement("span");
        badge.className = "elx-toast__icon";
        badge.append(icon(toastType.icon));

        const body = document.createElement("div");
        body.className = "elx-toast__body";

        const heading = document.createElement("p");
        heading.className = "elx-toast__title";
        heading.textContent = String(title || type[0].toUpperCase() + type.slice(1));

        const text = document.createElement("p");
        text.className = "elx-toast__message";
        text.textContent = String(message ?? "");
        body.append(heading, text);

        const close = document.createElement("button");
        close.type = "button";
        close.className = "elx-toast__close";
        close.setAttribute("aria-label", "Dismiss notification");
        close.append(icon('<path d="M18 6 6 18M6 6l12 12"/>'));
        close.addEventListener("click", () => dismissToast(element));

        content.append(badge, body, close);
        element.append(content);

        if (action && typeof action.label === "string") {
            const actionButton = document.createElement("button");
            actionButton.type = "button";
            actionButton.className = "elx-toast__action";
            actionButton.textContent = action.label;
            actionButton.addEventListener("click", () => {
                if (typeof action.onClick === "function") action.onClick();
                dismissToast(element);
            });
            body.append(actionButton);
        }

        if (timeout > 0) {
            const progress = document.createElement("span");
            progress.className = "elx-toast__progress";
            progress.style.animationDuration = `${timeout}ms`;
            progress.addEventListener("animationend", () => dismissToast(element), { once: true });
            element.append(progress);
        }

        toastContainer.append(element);
        const openToasts = toastContainer.querySelectorAll(".elx-toast:not(.is-leaving)");
        if (openToasts.length > 4) dismissToast(openToasts[0]);

        return element;
    };

    createToast.dismiss = dismissToast;
    window.toast = createToast;
    window.EstateLuxeToast = createToast;

    const initialToasts = JSON.parse(toastContainer.dataset.initialToasts || "[]");
    if (!Array.isArray(initialToasts)) {
        throw new TypeError("Initial toast data must be an array.");
    }
    initialToasts.forEach((initialToast) => createToast(initialToast));
}
