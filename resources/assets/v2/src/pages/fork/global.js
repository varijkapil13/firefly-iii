/*
 * fork/global.js
 *
 * Fork-only global UI layer. Loaded on every V2 page via @vite. Registers:
 *   - forkPalette: Cmd/Ctrl-K command palette Alpine component
 *   - keyboard shortcut handler (Cmd+K / Ctrl+K opens palette)
 *   - PWA service worker registration (no-op if not served from same origin)
 */

import Alpine from "alpinejs";

window.Alpine = window.Alpine || Alpine;

const forkPalette = () => ({
    open: false,
    query: "",
    results: [],
    selected: 0,
    loading: false,
    _abort: null,

    init() {
        window.addEventListener("keydown", (ev) => {
            const isMac = navigator.platform.toLowerCase().includes("mac");
            const mod = isMac ? ev.metaKey : ev.ctrlKey;
            if (mod && (ev.key === "k" || ev.key === "K")) {
                ev.preventDefault();
                this.open = !this.open;
                if (this.open) {
                    this.$nextTick(() => this.$refs.input?.focus());
                }
            }
        });
    },

    close() {
        this.open = false;
        this.query = "";
        this.results = [];
        this.selected = 0;
    },

    move(delta) {
        if (this.results.length === 0) return;
        this.selected =
            (this.selected + delta + this.results.length) % this.results.length;
    },

    activate() {
        const item = this.results[this.selected];
        if (item?.url) {
            window.location.href = item.url;
        }
    },

    async search() {
        if (this._abort) this._abort.abort();
        const q = this.query.trim();
        if (q.length === 0) {
            this.results = [];
            this.selected = 0;
            return;
        }
        this._abort = new AbortController();
        this.loading = true;
        try {
            const resp = await fetch(
                `fork/palette/search?q=${encodeURIComponent(q)}`,
                {
                    headers: { Accept: "application/json" },
                    credentials: "same-origin",
                    signal: this._abort.signal,
                },
            );
            if (!resp.ok) throw new Error(`HTTP ${resp.status}`);
            const data = await resp.json();
            this.results = data.results || [];
            this.selected = 0;
        } catch (err) {
            if (err.name !== "AbortError") {
                console.warn("fork-palette search failed:", err);
            }
        } finally {
            this.loading = false;
        }
    },
});

document.addEventListener("alpine:init", () => {
    window.Alpine.data("forkPalette", forkPalette);
});

// Register PWA service worker if available. Same-origin only.
if ("serviceWorker" in navigator && window.isSecureContext) {
    window.addEventListener("load", () => {
        navigator.serviceWorker.register("fork-sw.js").catch((err) => {
            console.debug("fork PWA SW registration skipped:", err.message);
        });
    });
}

// Re-render fork charts when the user toggles dark/light mode so the palette
// stays coherent. We dispatch a custom event the widgets listen for.
const themeObserver = new MutationObserver((mutations) => {
    for (const m of mutations) {
        if (m.attributeName === "data-bs-theme") {
            window.dispatchEvent(new CustomEvent("fork-theme-changed"));
            return;
        }
    }
});
themeObserver.observe(document.documentElement, {
    attributes: true,
    attributeFilter: ["data-bs-theme"],
});
