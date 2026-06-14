/*
 * fork-heatmap.js
 *
 * 13-week spending heatmap (GitHub-contributions style). Click a cell to
 * jump to the transactions list filtered to that day.
 */

import formatMoneyUtil from "../../util/format-money.js";

export default () => ({
    loading: true,
    hasData: false,

    currency: { code: "USD", decimals: 2 },
    cells: [],
    max: 0,

    eventListeners: {
        ["@convert-to-primary.window"]() {
            this.load();
        },
        ["@fork-theme-changed.window"]() {
            this.cells = [...this.cells];
        },
    },

    init() {
        this.load();
    },

    formatMoney(amount) {
        return formatMoneyUtil(amount, this.currency.code);
    },

    cellColor(value) {
        const max = this.max || 1;
        const isDark = document.documentElement.getAttribute("data-bs-theme") === "dark";
        const muted = isDark ? "#2c3036" : "#eef0f3";
        if (value <= 0) return muted;
        const ratio = Math.min(1, value / max);
        const intensity = Math.ceil(ratio * 4);
        const lightSteps = ["#ffe5d4", "#ffbf9a", "#f08c5e", "#cd5029", "#8b3717"];
        const darkSteps = ["#3a1f15", "#5e2f1e", "#8b3717", "#cd5029", "#f08c5e"];
        const steps = isDark ? darkSteps : lightSteps;
        return steps[Math.max(0, intensity - 1)];
    },

    drilldown(date) {
        window.location.href = `transactions/withdrawal?start=${date}&end=${date}`;
    },

    async load() {
        this.loading = true;
        try {
            const resp = await fetch("fork/widgets/spending-heatmap?days=91", {
                headers: { Accept: "application/json" },
                credentials: "same-origin",
            });
            if (!resp.ok) throw new Error(`HTTP ${resp.status}`);
            const data = await resp.json();
            this.currency = {
                code: data.currency_code,
                decimals: data.currency_decimal_places,
            };
            this.cells = data.cells || [];
            this.max = data.max || 0;
            this.hasData = this.cells.some((c) => c.value > 0);
            this.loading = false;
        } catch (err) {
            console.warn("fork-heatmap load failed:", err);
            this.loading = false;
            this.hasData = false;
        }
    },
});
