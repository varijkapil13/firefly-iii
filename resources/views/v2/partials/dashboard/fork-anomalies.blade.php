<div class="col-xl-6 col-lg-12 col-md-12 col-sm-12 mb-2"
     x-data="forkAnomalies" x-bind="eventListeners">
    <div class="ff-fork-card">
        <div class="ff-fork-card__header">
            <h3 class="ff-fork-card__title">Unusual spending</h3>
            <span class="ff-fork-card__delta ff-fork-card__delta--flat">
                &gt; 2σ above 90d category mean
            </span>
        </div>

        <template x-if="loading">
            <div>
                <div class="ff-fork-card__skeleton" style="width: 80%; height: 1.25rem; margin-top: 0.5rem;"></div>
                <div class="ff-fork-card__skeleton" style="width: 70%; height: 1.25rem; margin-top: 0.5rem;"></div>
                <div class="ff-fork-card__skeleton" style="width: 75%; height: 1.25rem; margin-top: 0.5rem;"></div>
            </div>
        </template>

        <template x-if="!loading && anomalies.length > 0">
            <ul class="list-unstyled" style="margin: 0;">
                <template x-for="a in anomalies.slice(0, 6)" :key="a.transaction_journal_id">
                    <li style="padding: 0.5rem 0; border-bottom: 1px solid var(--ff-fork-border); display:flex; justify-content: space-between; align-items: center;">
                        <div style="min-width:0; flex: 1;">
                            <a :href="`transactions/show/${a.transaction_group_id}`"
                               style="font-weight: 500; color: var(--ff-fork-text); text-decoration: none; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"
                               x-text="a.description"></a>
                            <span class="ff-fork-card__sub" style="margin: 0;">
                                <span x-text="a.category"></span> · <span x-text="a.date"></span>
                            </span>
                        </div>
                        <div style="text-align: right; margin-left: 1rem;">
                            <div class="ff-fork-money" style="font-weight: 600;" x-text="formatMoney(a.amount)"></div>
                            <span class="ff-fork-card__delta ff-fork-card__delta--down"
                                  style="font-size: 0.6875rem;"
                                  x-text="`${a.sigma.toFixed(1)}σ`"></span>
                        </div>
                    </li>
                </template>
            </ul>
        </template>

        <template x-if="!loading && anomalies.length === 0">
            <p class="ff-fork-card__empty">
                <em class="fa-solid fa-check-circle" style="color: var(--ff-fork-success); display:block; font-size: 1.5rem; margin-bottom: 0.5rem;"></em>
                Nothing unusual this month.
            </p>
        </template>
    </div>
</div>
