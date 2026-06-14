<div class="col-xl-6 col-lg-12 col-md-12 col-sm-12 mb-2"
     x-data="forkNetWorth" x-bind="eventListeners">
    <div class="ff-fork-card">
        <div class="ff-fork-card__header">
            <h3 class="ff-fork-card__title">Net worth (12 months)</h3>
            <template x-if="!loading && hasData">
                <span class="ff-fork-card__delta"
                      :class="{
                          'ff-fork-card__delta--up': deltaDirection === 'up',
                          'ff-fork-card__delta--down': deltaDirection === 'down',
                          'ff-fork-card__delta--flat': deltaDirection === 'flat'
                      }">
                    <em :class="{
                        'fa-solid fa-arrow-up': deltaDirection === 'up',
                        'fa-solid fa-arrow-down': deltaDirection === 'down',
                        'fa-solid fa-minus': deltaDirection === 'flat'
                    }"></em>
                    <span x-text="deltaPctFormatted"></span>
                </span>
            </template>
        </div>

        <template x-if="loading">
            <div>
                <div class="ff-fork-card__skeleton" style="width: 55%; height: 2.25rem;"></div>
                <div class="ff-fork-card__skeleton" style="width: 30%; height: 0.875rem; margin-top: 0.5rem;"></div>
            </div>
        </template>

        <template x-if="!loading && hasData">
            <div>
                <p class="ff-fork-card__metric ff-fork-money" x-text="currentFormatted"></p>
                <p class="ff-fork-card__sub">
                    <span x-text="deltaFormatted"></span> vs. last month
                </p>
            </div>
        </template>

        <template x-if="!loading && !hasData">
            <p class="ff-fork-card__empty">No data yet &mdash; add transactions to see your net worth trend.</p>
        </template>

        <div class="ff-fork-card__chart" x-show="hasData">
            <canvas x-ref="canvas"></canvas>
        </div>
    </div>
</div>
