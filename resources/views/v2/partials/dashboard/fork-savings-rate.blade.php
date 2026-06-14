<div class="col-xl-6 col-lg-12 col-md-12 col-sm-12 mb-2"
     x-data="forkSavingsRate" x-bind="eventListeners">
    <div class="ff-fork-card">
        <div class="ff-fork-card__header">
            <h3 class="ff-fork-card__title">Savings rate (12 months)</h3>
            <template x-if="!loading && hasData">
                <span class="ff-fork-card__delta"
                      :class="{
                          'ff-fork-card__delta--up': trend === 'up',
                          'ff-fork-card__delta--down': trend === 'down',
                          'ff-fork-card__delta--flat': trend === 'flat'
                      }">
                    <em :class="{
                        'fa-solid fa-arrow-up': trend === 'up',
                        'fa-solid fa-arrow-down': trend === 'down',
                        'fa-solid fa-minus': trend === 'flat'
                    }"></em>
                    <span>avg <span x-text="averageFormatted"></span></span>
                </span>
            </template>
        </div>

        <template x-if="loading">
            <div>
                <div class="ff-fork-card__skeleton" style="width: 40%; height: 2.25rem;"></div>
                <div class="ff-fork-card__skeleton" style="width: 50%; height: 0.875rem; margin-top: 0.5rem;"></div>
            </div>
        </template>

        <template x-if="!loading && hasData">
            <div>
                <p class="ff-fork-card__metric ff-fork-money" x-text="latestFormatted"></p>
                <p class="ff-fork-card__sub">
                    Latest month &mdash; rolling 12-month average <span x-text="averageFormatted"></span>
                </p>
            </div>
        </template>

        <template x-if="!loading && !hasData">
            <p class="ff-fork-card__empty">No income recorded yet &mdash; savings rate will appear once deposits exist.</p>
        </template>

        <div class="ff-fork-card__chart" x-show="hasData">
            <canvas x-ref="canvas"></canvas>
        </div>
    </div>
</div>
