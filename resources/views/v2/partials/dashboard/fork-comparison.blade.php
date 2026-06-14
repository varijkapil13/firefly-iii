<div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 mb-2"
     x-data="forkComparison" x-bind="eventListeners">
    <div class="ff-fork-card">
        <div class="ff-fork-card__header">
            <h3 class="ff-fork-card__title">This month vs. last month</h3>
            <template x-if="!loading && hasData">
                <span class="ff-fork-card__sub" style="margin: 0;" x-text="periodLabel"></span>
            </template>
        </div>

        <template x-if="loading">
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem;">
                <template x-for="i in 4" :key="i">
                    <div>
                        <div class="ff-fork-card__skeleton" style="width: 60%; height: 0.875rem;"></div>
                        <div class="ff-fork-card__skeleton" style="width: 80%; height: 1.75rem; margin-top: 0.5rem;"></div>
                    </div>
                </template>
            </div>
        </template>

        <template x-if="!loading && hasData">
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem;">
                <div>
                    <p class="ff-fork-card__title" style="font-size: 0.6875rem;">Income</p>
                    <p class="ff-fork-card__metric ff-fork-money" style="font-size: 1.25rem;" x-text="formatMoney(current.income)"></p>
                    <p class="ff-fork-card__sub" style="margin: 0.25rem 0 0 0;">
                        was <span x-text="formatMoney(previous.income)"></span>
                        <span class="ff-fork-card__delta"
                              :class="deltaClass(delta.income, false)"
                              x-text="formatPct(delta.income)"></span>
                    </p>
                </div>
                <div>
                    <p class="ff-fork-card__title" style="font-size: 0.6875rem;">Expense</p>
                    <p class="ff-fork-card__metric ff-fork-money" style="font-size: 1.25rem;" x-text="formatMoney(current.expense)"></p>
                    <p class="ff-fork-card__sub" style="margin: 0.25rem 0 0 0;">
                        was <span x-text="formatMoney(previous.expense)"></span>
                        <span class="ff-fork-card__delta"
                              :class="deltaClass(delta.expense, true)"
                              x-text="formatPct(delta.expense)"></span>
                    </p>
                </div>
                <div>
                    <p class="ff-fork-card__title" style="font-size: 0.6875rem;">Net</p>
                    <p class="ff-fork-card__metric ff-fork-money" style="font-size: 1.25rem;" x-text="formatMoney(current.net)"></p>
                    <p class="ff-fork-card__sub" style="margin: 0.25rem 0 0 0;">
                        was <span x-text="formatMoney(previous.net)"></span>
                        <span class="ff-fork-card__delta"
                              :class="deltaClass(delta.net, false)"
                              x-text="formatPct(delta.net)"></span>
                    </p>
                </div>
                <div>
                    <p class="ff-fork-card__title" style="font-size: 0.6875rem;">Savings rate</p>
                    <p class="ff-fork-card__metric ff-fork-money" style="font-size: 1.25rem;" x-text="`${current.rate.toFixed(1)}%`"></p>
                    <p class="ff-fork-card__sub" style="margin: 0.25rem 0 0 0;">
                        was <span x-text="`${previous.rate.toFixed(1)}%`"></span>
                        <span class="ff-fork-card__delta"
                              :class="deltaClass(delta.rate, false)"
                              x-text="`${delta.rate >= 0 ? '+' : ''}${delta.rate.toFixed(1)}pp`"></span>
                    </p>
                </div>
            </div>
        </template>
    </div>
</div>
