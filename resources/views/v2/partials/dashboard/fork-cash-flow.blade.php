<div class="col-xl-8 col-lg-12 col-md-12 col-sm-12 mb-2"
     x-data="forkCashFlow" x-bind="eventListeners">
    <div class="ff-fork-card">
        <div class="ff-fork-card__header">
            <h3 class="ff-fork-card__title">Cash flow forecast (60 days)</h3>
            <template x-if="!loading && hasData">
                <span class="ff-fork-card__delta"
                      :class="{
                          'ff-fork-card__delta--up': endDirection === 'up',
                          'ff-fork-card__delta--down': endDirection === 'down',
                          'ff-fork-card__delta--flat': endDirection === 'flat'
                      }">
                    <em class="fa-solid fa-flag-checkered"></em>
                    end <span x-text="endBalanceFormatted"></span>
                </span>
            </template>
        </div>

        <template x-if="loading">
            <div>
                <div class="ff-fork-card__skeleton" style="width: 60%; height: 2.25rem;"></div>
                <div class="ff-fork-card__skeleton" style="width: 40%; height: 0.875rem; margin-top: 0.5rem;"></div>
            </div>
        </template>

        <template x-if="!loading && hasData">
            <div>
                <p class="ff-fork-card__metric ff-fork-money">
                    <span x-text="totalInFormatted"></span>
                    <span style="color: var(--ff-fork-text-muted); font-size: 1rem; margin: 0 0.5rem;">in &nbsp;·&nbsp;</span>
                    <span x-text="totalOutFormatted"></span>
                    <span style="color: var(--ff-fork-text-muted); font-size: 1rem; margin-left: 0.5rem;">out</span>
                </p>
                <p class="ff-fork-card__sub">
                    <template x-if="lowBalance < 0">
                        <span style="color: var(--ff-fork-danger);">
                            <em class="fa-solid fa-triangle-exclamation"></em>
                            Projected low of <span x-text="lowBalanceFormatted"></span> on <span x-text="lowBalanceDate"></span>
                        </span>
                    </template>
                    <template x-if="lowBalance >= 0">
                        <span>Lowest projected balance <span x-text="lowBalanceFormatted"></span> on <span x-text="lowBalanceDate"></span></span>
                    </template>
                </p>
            </div>
        </template>

        <template x-if="!loading && !hasData">
            <p class="ff-fork-card__empty">Add bills or recurring transactions to enable forecasting.</p>
        </template>

        <div class="ff-fork-card__chart" style="height: 180px;" x-show="hasData">
            <canvas x-ref="canvas"></canvas>
        </div>
    </div>
</div>
