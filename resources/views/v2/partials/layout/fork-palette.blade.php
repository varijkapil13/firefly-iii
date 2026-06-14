<div x-data="forkPalette" x-cloak class="ff-fork-palette" x-show="open" @keydown.window.escape="close()" @fork-open-palette.window="open = true; $nextTick(() => $refs.input.focus())">
    <div class="ff-fork-palette__backdrop" @click="close()"></div>
    <div class="ff-fork-palette__dialog" role="dialog" aria-modal="true" aria-label="Quick search">
        <div class="ff-fork-palette__search">
            <em class="fa-solid fa-magnifying-glass"></em>
            <input
                x-ref="input"
                x-model="query"
                @input.debounce.150ms="search()"
                @keydown.arrow-down.prevent="move(1)"
                @keydown.arrow-up.prevent="move(-1)"
                @keydown.enter.prevent="activate()"
                type="text"
                placeholder="Search transactions, accounts, categories..."
                class="ff-fork-palette__input"
            />
            <kbd class="ff-fork-palette__kbd">esc</kbd>
        </div>
        <div class="ff-fork-palette__results" x-show="results.length > 0">
            <template x-for="(item, idx) in results" :key="item.type + ':' + item.id">
                <a
                    :href="item.url"
                    class="ff-fork-palette__item"
                    :class="{ 'ff-fork-palette__item--active': idx === selected }"
                    @mouseenter="selected = idx"
                >
                    <em class="ff-fork-palette__icon" :class="item.icon"></em>
                    <span class="ff-fork-palette__label" x-text="item.label"></span>
                    <span class="ff-fork-palette__meta" x-text="item.meta"></span>
                </a>
            </template>
        </div>
        <div class="ff-fork-palette__hint" x-show="query.length === 0">
            Type to search · <kbd>↑↓</kbd> navigate · <kbd>enter</kbd> open
        </div>
        <div class="ff-fork-palette__hint" x-show="query.length > 0 && results.length === 0 && !loading">
            No matches.
        </div>
    </div>
</div>
