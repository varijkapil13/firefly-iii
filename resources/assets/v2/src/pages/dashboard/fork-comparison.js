/*
 * fork-comparison.js
 *
 * This-period-vs-previous-period comparison strip. Defaults to the current
 * calendar month and the previous full month.
 */

import formatMoneyUtil from "../../util/format-money.js";

export default () => ({
    loading: true,
    hasData: false,

    currency: { code: "USD", decimals: 2 },
    current: { income: 0, expense: 0, net: 0, rate: 0, start: "", end: "" },
    previous: { income: 0, expense: 0, net: 0, rate: 0, start: "", end: "" },
    delta: { income: 0, expense: 0, net: 0, rate: 0 },

    eventListeners: {
        ["@convert-to-primary.window"]() {
            this.load();
        },
    },

    get periodLabel() {
        if (!this.current.start) return "";
        return `${this.current.start} → ${this.current.end}`;
    },

    init() {
        this.load();
    },

    formatMoney(amount) {
        return formatMoneyUtil(amount, this.currency.code);
    },

    formatPct(value) {
        const sign = value >= 0 ? "+" : "";
        return `${sign}${value.toFixed(1)}%`;
    },

    // expenseIsBad: true means "up = bad" (red). For income/net/rate, up = good.
    deltaClass(value, expenseIsBad) {
        if (Math.abs(value) < 0.5) {
            return "ff-fork-card__delta--flat";
        }
        const isGood = expenseIsBad ? value < 0 : value > 0;
        return isGood
            ? "ff-fork-card__delta--up"
            : "ff-fork-card__delta--down";
    },

    async load() {
        this.loading = true;
        try {
            const resp = await fetch("fork/widgets/period-comparison", {
                headers: { Accept: "application/json" },
                credentials: "same-origin",
            });
            if (!resp.ok) throw new Error(`HTTP ${resp.status}`);
            const data = await resp.json();
            this.currency = {
                code: data.currency_code,
                decimals: data.currency_decimal_places,
            };
            this.current = data.current || this.current;
            this.previous = data.previous || this.previous;
            this.delta = data.delta || this.delta;
            this.hasData =
                (this.current.income || 0) > 0 ||
                (this.current.expense || 0) > 0 ||
                (this.previous.income || 0) > 0 ||
                (this.previous.expense || 0) > 0;
            this.loading = false;
        } catch (err) {
            console.warn("fork-comparison load failed:", err);
            this.loading = false;
            this.hasData = false;
        }
    },
});
