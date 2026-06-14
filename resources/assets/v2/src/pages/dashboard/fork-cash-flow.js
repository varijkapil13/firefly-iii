/*
 * fork-cash-flow.js
 *
 * 60-day cash flow forecast widget. Shows projected running balance,
 * total inflow/outflow, and warns on any negative low point.
 */

import { Chart } from "chart.js";
import formatMoney from "../../util/format-money.js";

export default () => ({
    loading: true,
    hasData: false,
    chart: null,

    currency: { code: "USD", decimals: 2 },
    series: [],
    totalIn: 0,
    totalOut: 0,
    endBalance: 0,
    lowBalance: 0,
    lowBalanceDate: "",

    eventListeners: {
        ["@convert-to-primary.window"]() {
            this.load();
        },
        ["@fork-theme-changed.window"]() {
            if (this.chart) {
                this.chart.destroy();
                this.chart = null;
                this.$nextTick(() => this.renderChart());
            }
        },
    },

    get totalInFormatted() {
        return formatMoney(this.totalIn, this.currency.code);
    },
    get totalOutFormatted() {
        return formatMoney(this.totalOut, this.currency.code);
    },
    get endBalanceFormatted() {
        return formatMoney(this.endBalance, this.currency.code);
    },
    get lowBalanceFormatted() {
        return formatMoney(this.lowBalance, this.currency.code);
    },
    get endDirection() {
        if (this.endBalance > 0) return "up";
        if (this.endBalance < 0) return "down";
        return "flat";
    },

    init() {
        this.load();
    },

    async load() {
        this.loading = true;
        try {
            const resp = await fetch("fork/widgets/cash-flow-forecast?days=60", {
                headers: { Accept: "application/json" },
                credentials: "same-origin",
            });
            if (!resp.ok) throw new Error(`HTTP ${resp.status}`);
            const data = await resp.json();
            this.currency = {
                code: data.currency_code,
                decimals: data.currency_decimal_places,
            };
            this.series = data.series || [];
            this.totalIn = data.total_inflow || 0;
            this.totalOut = data.total_outflow || 0;
            this.endBalance = data.end_balance || 0;
            this.lowBalance = data.low_balance || 0;
            this.lowBalanceDate = data.low_balance_date || "";
            this.hasData = this.series.length > 0 && (this.totalIn !== 0 || this.totalOut !== 0);
            this.loading = false;
            this.$nextTick(() => this.renderChart());
        } catch (err) {
            console.warn("fork-cash-flow load failed:", err);
            this.loading = false;
            this.hasData = false;
        }
    },

    renderChart() {
        if (!this.hasData) return;
        const canvas = this.$refs.canvas;
        if (!canvas) return;

        const labels = this.series.map((p) => p.label);
        const balances = this.series.map((p) => p.balance);

        const isDark = document.documentElement.getAttribute("data-bs-theme") === "dark";
        const accent = isDark ? "#5eadcf" : "#1e6581";
        const accentSoft = isDark ? "rgba(94,173,207,0.12)" : "rgba(30,101,129,0.08)";

        if (this.chart) {
            this.chart.data.labels = labels;
            this.chart.data.datasets[0].data = balances;
            this.chart.update();
            return;
        }

        this.chart = new Chart(canvas, {
            type: "line",
            data: {
                labels,
                datasets: [
                    {
                        data: balances,
                        borderColor: accent,
                        backgroundColor: accentSoft,
                        fill: true,
                        tension: 0.25,
                        pointRadius: 0,
                        pointHoverRadius: 4,
                        borderWidth: 2,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const p = this.series[ctx.dataIndex];
                                if (!p) return "";
                                return [
                                    `Balance: ${formatMoney(p.balance, this.currency.code)}`,
                                    `In: ${formatMoney(p.inflow, this.currency.code)}`,
                                    `Out: ${formatMoney(p.outflow, this.currency.code)}`,
                                ];
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        display: true,
                        grid: { display: false },
                        ticks: {
                            maxTicksLimit: 6,
                            font: { size: 10 },
                            color: isDark ? "#9aa3ad" : "#5b6470",
                        },
                    },
                    y: {
                        display: true,
                        grid: {
                            color: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.05)",
                        },
                        ticks: {
                            font: { size: 10 },
                            color: isDark ? "#9aa3ad" : "#5b6470",
                            callback: (v) => {
                                if (Math.abs(v) >= 1000) return (v / 1000).toFixed(0) + "k";
                                return v.toFixed(0);
                            },
                        },
                    },
                },
            },
        });
    },
});
