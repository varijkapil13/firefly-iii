<div class="col-xl-4 col-lg-12 col-md-12 col-sm-12 mb-2"
     x-data="forkHeatmap" x-bind="eventListeners">
    <div class="ff-fork-card">
        <div class="ff-fork-card__header">
            <h3 class="ff-fork-card__title">Spending heatmap (13 weeks)</h3>
        </div>

        <template x-if="loading">
            <div class="ff-fork-heatmap__grid" style="display:grid; grid-template-columns: repeat(13, 1fr); gap: 3px;">
                <template x-for="i in 91" :key="i">
                    <div class="ff-fork-card__skeleton" style="height: 16px;"></div>
                </template>
            </div>
        </template>

        <template x-if="!loading && hasData">
            <div>
                <div class="ff-fork-heatmap" :style="`display:grid; grid-template-rows: repeat(7, 1fr); grid-auto-flow: column; grid-auto-columns: minmax(0, 1fr); gap: 3px; height: 130px;`">
                    <template x-for="cell in cells" :key="cell.date">
                        <div
                            class="ff-fork-heatmap__cell"
                            :title="`${cell.date}: ${formatMoney(cell.value)} (${cell.count} txn)`"
                            :style="`background: ${cellColor(cell.value)}; border-radius: 2px; cursor: ${cell.count > 0 ? 'pointer' : 'default'};`"
                            @click="cell.count > 0 && drilldown(cell.date)">
                        </div>
                    </template>
                </div>
                <p class="ff-fork-card__sub" style="margin-top: 0.75rem; display: flex; justify-content: space-between; align-items: center;">
                    <span>less</span>
                    <span style="display:inline-flex; gap: 2px;">
                        <template x-for="step in 5" :key="step">
                            <span :style="`background: ${cellColor((step-1) * (max/4)) }; width: 12px; height: 12px; border-radius: 2px; display:inline-block;`"></span>
                        </template>
                    </span>
                    <span>more</span>
                </p>
            </div>
        </template>

        <template x-if="!loading && !hasData">
            <p class="ff-fork-card__empty">No spending recorded in the last 13 weeks.</p>
        </template>
    </div>
</div>
