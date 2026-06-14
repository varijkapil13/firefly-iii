/*
 * fork-net-worth.js
 *
 * Alpine.js component for the fork-only "net worth trend" dashboard widget.
 * Calls /fork/widgets/net-worth-trend and renders a sparkline-style line
 * chart on a 12-month window.
 */

import { Chart } from "chart.js";
import formatMoney from "../../util/format-money.js";

export default () => ({
    loading: true,
    hasData: false,
    chart: null,

    currency: { code: "USD", symbol: "$", decimals: 2 },
    current: 0,
    delta: 0,
    deltaPct: 0,
    deltaDirection: "flat",
    points: [],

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

    get currentFormatted() {
        return formatMoney(this.current, this.currency.code);
    },

    get deltaFormatted() {
        const sign = this.delta >= 0 ? "+" : "";
        return sign + formatMoney(this.delta, this.currency.code);
    },

    get deltaPctFormatted() {
        const sign = this.deltaPct >= 0 ? "+" : "";
        return `${sign}${this.deltaPct.toFixed(1)}%`;
    },

    init() {
        this.load();
    },

    async load() {
        this.loading = true;
        try {
            const resp = await fetch("fork/widgets/net-worth-trend?months=12", {
                headers: { Accept: "application/json" },
                credentials: "same-origin",
            });
            if (!resp.ok) {
                throw new Error(`HTTP ${resp.status}`);
            }
            const data = await resp.json();
            this.currency = {
                code: data.currency_code,
                symbol: data.currency_symbol,
                decimals: data.currency_decimal_places,
            };
            this.points = data.points || [];
            this.current = parseFloat(data.current) || 0;
            this.delta = parseFloat(data.delta) || 0;
            this.deltaPct = parseFloat(data.delta_pct) || 0;
            this.hasData = this.points.some((p) => parseFloat(p.value) !== 0);
            this.deltaDirection =
                Math.abs(this.deltaPct) < 0.05
                    ? "flat"
                    : this.deltaPct > 0
                      ? "up"
                      : "down";
            this.loading = false;
            this.$nextTick(() => this.renderChart());
        } catch (err) {
            console.warn("fork-net-worth load failed:", err);
            this.loading = false;
            this.hasData = false;
        }
    },

    renderChart() {
        if (!this.hasData) return;
        const canvas = this.$refs.canvas;
        if (!canvas) return;

        const labels = this.points.map((p) => p.label);
        const values = this.points.map((p) => parseFloat(p.value) || 0);

        if (this.chart) {
            this.chart.data.labels = labels;
            this.chart.data.datasets[0].data = values;
            this.chart.update();
            return;
        }

        const isDark = document.documentElement.getAttribute("data-bs-theme") === "dark";
        const accent = isDark ? "#5eadcf" : "#1e6581";
        const accentSoft = isDark ? "rgba(94,173,207,0.18)" : "rgba(30,101,129,0.12)";

        this.chart = new Chart(canvas, {
            type: "line",
            data: {
                labels,
                datasets: [
                    {
                        data: values,
                        borderColor: accent,
                        backgroundColor: accentSoft,
                        fill: true,
                        tension: 0.3,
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
                            label: (ctx) =>
                                formatMoney(ctx.parsed.y, this.currency.code),
                        },
                    },
                },
                scales: {
                    x: { display: false },
                    y: { display: false },
                },
            },
        });
    },
});
