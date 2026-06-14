/*
 * fork-savings-rate.js
 *
 * Alpine.js component for the fork-only "savings rate" dashboard widget.
 * Renders a 12-month bar chart of monthly savings rate %.
 */

import { Chart } from "chart.js";

export default () => ({
    loading: true,
    hasData: false,
    chart: null,

    points: [],
    latest: 0,
    average: 0,
    trend: "flat",

    eventListeners: {
        ["@convert-to-primary.window"]() {
            this.load();
        },
    },

    get latestFormatted() {
        return `${this.latest.toFixed(1)}%`;
    },

    get averageFormatted() {
        return `${this.average.toFixed(1)}%`;
    },

    init() {
        this.load();
    },

    async load() {
        this.loading = true;
        try {
            const resp = await fetch("fork/widgets/savings-rate?months=12", {
                headers: { Accept: "application/json" },
                credentials: "same-origin",
            });
            if (!resp.ok) {
                throw new Error(`HTTP ${resp.status}`);
            }
            const data = await resp.json();
            this.points = data.points || [];
            this.latest = parseFloat(data.latest) || 0;
            this.average = parseFloat(data.average) || 0;
            this.hasData = this.points.some(
                (p) => parseFloat(p.income) !== 0 || parseFloat(p.expense) !== 0,
            );
            const diff = this.latest - this.average;
            this.trend =
                Math.abs(diff) < 0.5 ? "flat" : diff > 0 ? "up" : "down";
            this.loading = false;
            this.$nextTick(() => this.renderChart());
        } catch (err) {
            console.warn("fork-savings-rate load failed:", err);
            this.loading = false;
            this.hasData = false;
        }
    },

    renderChart() {
        if (!this.hasData) return;
        const canvas = this.$refs.canvas;
        if (!canvas) return;

        const labels = this.points.map((p) => p.label);
        const rates = this.points.map((p) => parseFloat(p.rate) || 0);

        const colors = rates.map((r) =>
            r >= 0 ? "rgba(100,182,36,0.85)" : "rgba(205,80,41,0.85)",
        );

        if (this.chart) {
            this.chart.data.labels = labels;
            this.chart.data.datasets[0].data = rates;
            this.chart.data.datasets[0].backgroundColor = colors;
            this.chart.update();
            return;
        }

        this.chart = new Chart(canvas, {
            type: "bar",
            data: {
                labels,
                datasets: [
                    {
                        data: rates,
                        backgroundColor: colors,
                        borderRadius: 4,
                        borderSkipped: false,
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
                            label: (ctx) => `${ctx.parsed.y.toFixed(1)}%`,
                        },
                    },
                },
                scales: {
                    x: { display: false, grid: { display: false } },
                    y: {
                        display: false,
                        grid: { display: false },
                        suggestedMin: -10,
                        suggestedMax: 50,
                    },
                },
            },
        });
    },
});
