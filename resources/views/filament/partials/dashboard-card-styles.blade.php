{{--
    Colourful dashboard stat cards.

    Filament paints the value text with `->color()`, which is the opposite of what
    the school asked for: the *card* should be colourful and the text neutral.
    `LibraryStats` therefore drops `->color()` and tags each card with an
    `ep-stat--<name>` class; these rules give that card its colour. Two classes beat
    Filament's single `bg-white`, so no `!important` is needed.
--}}
<style>
    .fi-wi-stats-overview-stat.ep-stat {
        background-color: var(--ep-surface);
        border-color: transparent;
    }

    .fi-wi-stats-overview-stat.ep-stat :is(.fi-wi-stats-overview-stat-label, .fi-wi-stats-overview-stat-description, .fi-icon) { color: rgb(15 42 40 / 0.8); }

    /* The spine colours of the student area (resources/css/tokens.css). */
    .fi-wi-stats-overview-stat.ep-stat--emerald { --ep-surface: var(--color-spine-mint); }
    .fi-wi-stats-overview-stat.ep-stat--sky     { --ep-surface: var(--color-spine-sky); }
    .fi-wi-stats-overview-stat.ep-stat--amber   { --ep-surface: var(--color-spine-mustard); }
    .fi-wi-stats-overview-stat.ep-stat--violet  { --ep-surface: var(--color-spine-lilac); }
    .fi-wi-stats-overview-stat.ep-stat--indigo  { --ep-surface: var(--color-spine-cream); }
    .fi-wi-stats-overview-stat.ep-stat--rose    { --ep-surface: var(--color-blush); }

    .dark .fi-wi-stats-overview-stat.ep-stat :is(.fi-wi-stats-overview-stat-label, .fi-wi-stats-overview-stat-description, .fi-icon) { color: rgb(255 255 255 / 0.8); }

    /* At night the same spine colours, as a tint on the near-black card. */
    .dark .fi-wi-stats-overview-stat.ep-stat { background-color: color-mix(in oklab, var(--ep-surface) 20%, #101817); }
</style>
