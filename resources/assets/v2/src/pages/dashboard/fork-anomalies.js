/*
 * fork-anomalies.js
 *
 * Flags this month's withdrawals that exceed 2σ above their category's
 * 90-day mean.
 */

import formatMoneyUtil from "../../util/format-money.js";

export default () => ({
    loading: true,
    hasData: false,

    currency: { code: "USD", decimals: 2 },
    anomalies: [],

    eventListeners: {
        ["@convert-to-primary.window"]() {
            this.load();
        },
    },

    init() {
        this.load();
    },

    formatMoney(amount) {
        return formatMoneyUtil(amount, this.currency.code);
    },

    async load() {
        this.loading = true;
        try {
            const resp = await fetch("fork/widgets/anomalies", {
                headers: { Accept: "application/json" },
                credentials: "same-origin",
            });
            if (!resp.ok) throw new Error(`HTTP ${resp.status}`);
            const data = await resp.json();
            this.currency = {
                code: data.currency_code,
                decimals: data.currency_decimal_places,
            };
            this.anomalies = data.anomalies || [];
            this.hasData = this.anomalies.length > 0;
            this.loading = false;
        } catch (err) {
            console.warn("fork-anomalies load failed:", err);
            this.loading = false;
            this.hasData = false;
        }
    },
});
