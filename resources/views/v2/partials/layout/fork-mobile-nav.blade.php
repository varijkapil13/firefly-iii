<nav class="ff-fork-bottom-nav d-md-none" aria-label="Mobile primary navigation">
    <a href="{{ route('index') }}" class="ff-fork-bottom-nav__item">
        <em class="fa-solid fa-gauge-high"></em>
        <span>Home</span>
    </a>
    <a href="{{ route('transactions.index', ['all']) }}" class="ff-fork-bottom-nav__item">
        <em class="fa-solid fa-list"></em>
        <span>Activity</span>
    </a>
    <a href="{{ route('transactions.create', ['withdrawal']) }}" class="ff-fork-bottom-nav__item ff-fork-bottom-nav__item--primary" aria-label="Add transaction">
        <em class="fa-solid fa-plus"></em>
    </a>
    <a href="{{ route('budgets.index') }}" class="ff-fork-bottom-nav__item">
        <em class="fa-solid fa-chart-pie"></em>
        <span>Budgets</span>
    </a>
    <a href="#"
       class="ff-fork-bottom-nav__item"
       @click.prevent="$dispatch('fork-open-palette')"
       aria-label="Search">
        <em class="fa-solid fa-magnifying-glass"></em>
        <span>Search</span>
    </a>
</nav>
