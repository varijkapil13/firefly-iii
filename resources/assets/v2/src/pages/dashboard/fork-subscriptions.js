/*
 * fork-subscriptions.js
 *
 * Surfaces subscription burn rate, upcoming renewals, and dormant bills.
 */

import formatMoneyUtil from "../../util/format-money.js";

export default () => ({
    loading: true,
    hasData: false,

    currency: { code: "USD", decimals: 2 },
    monthlyBurn: 0,
    annualBurn: 0,
    countActive: 0,
    upcoming: [],
    topExpensive: [],
    dormant: [],

    eventListeners: {
        ["@convert-to-primary.window"]() {
            this.load();
        },
    },

    get monthlyBurnFormatted() {
        return formatMoneyUtil(this.monthlyBurn, this.currency.code);
    },

    get annualBurnFormatted() {
        return formatMoneyUtil(this.annualBurn, this.currency.code);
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
            const resp = await fetch("fork/widgets/subscriptions-audit", {
                headers: { Accept: "application/json" },
                credentials: "same-origin",
            });
            if (!resp.ok) throw new Error(`HTTP ${resp.status}`);
            const data = await resp.json();
            this.currency = {
                code: data.currency_code,
                decimals: data.currency_decimal_places,
            };
            this.monthlyBurn = data.monthly_burn || 0;
            this.annualBurn = data.annual_burn || 0;
            this.countActive = data.count_active || 0;
            this.upcoming = data.upcoming || [];
            this.topExpensive = data.top_expensive || [];
            this.dormant = data.dormant || [];
            this.hasData = this.countActive > 0;
            this.loading = false;
        } catch (err) {
            console.warn("fork-subscriptions load failed:", err);
            this.loading = false;
            this.hasData = false;
        }
    },
});
