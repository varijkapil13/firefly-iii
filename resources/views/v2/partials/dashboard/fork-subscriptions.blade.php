<div class="col-xl-6 col-lg-12 col-md-12 col-sm-12 mb-2"
     x-data="forkSubscriptions" x-bind="eventListeners">
    <div class="ff-fork-card">
        <div class="ff-fork-card__header">
            <h3 class="ff-fork-card__title">Subscriptions audit</h3>
            <a class="ff-fork-card__delta ff-fork-card__delta--flat"
               style="text-decoration: none;"
               href="{{ route('subscriptions.index') }}">
                <em class="fa-solid fa-arrow-up-right-from-square"></em>
                manage
            </a>
        </div>

        <template x-if="loading">
            <div>
                <div class="ff-fork-card__skeleton" style="width: 60%; height: 2.25rem;"></div>
                <div class="ff-fork-card__skeleton" style="width: 40%; height: 0.875rem; margin-top: 0.5rem;"></div>
            </div>
        </template>

        <template x-if="!loading && hasData">
            <div>
                <p class="ff-fork-card__metric ff-fork-money" x-text="monthlyBurnFormatted"></p>
                <p class="ff-fork-card__sub">
                    Monthly &mdash; <span x-text="annualBurnFormatted"></span> per year across <span x-text="countActive"></span> active subscriptions
                </p>

                <template x-if="upcoming.length > 0">
                    <div style="margin-top: 1rem;">
                        <p class="ff-fork-card__title" style="font-size: 0.75rem; margin-bottom: 0.5rem;">Upcoming (30d)</p>
                        <ul class="list-unstyled" style="margin: 0;">
                            <template x-for="bill in upcoming.slice(0,5)" :key="bill.bill_id + bill.date">
                                <li style="display:flex; justify-content: space-between; padding: 0.25rem 0; font-size: 0.875rem; border-bottom: 1px solid var(--ff-fork-border);">
                                    <span x-text="bill.name" style="overflow:hidden; text-overflow: ellipsis; white-space: nowrap;"></span>
                                    <span style="display: flex; gap: 0.75rem; align-items: center;">
                                        <span class="ff-fork-money" x-text="formatMoney(bill.amount)"></span>
                                        <span class="ff-fork-card__sub" style="margin: 0;" x-text="bill.in_days === 0 ? 'today' : `in ${bill.in_days}d`"></span>
                                    </span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>

                <template x-if="dormant.length > 0">
                    <div style="margin-top: 1rem; padding: 0.75rem; background: var(--ff-fork-surface-muted); border-radius: var(--ff-fork-radius-sm);">
                        <p style="margin: 0; font-size: 0.8125rem; color: var(--ff-fork-text-muted);">
                            <em class="fa-solid fa-circle-question" style="color: var(--ff-fork-danger);"></em>
                            <strong x-text="dormant.length"></strong> active but unused (no payment in 60d) &mdash;
                            potential <span x-text="formatMoney(dormant.reduce((s,d) => s+d.monthly_value, 0))"></span>/mo saved
                        </p>
                    </div>
                </template>
            </div>
        </template>

        <template x-if="!loading && !hasData">
            <p class="ff-fork-card__empty">No active bills/subscriptions configured.</p>
        </template>
    </div>
</div>
