{{--
    Colourful dashboard stat cards.

    Filament paints the value text with `->color()`, which is the opposite of what
    the school asked for: the *card* should be colourful and the text neutral.
    `LibraryStats` therefore drops `->color()` and tags each card with an
    `ep-stat--<name>` class; these rules give that card its tint. Two classes beat
    Filament's single `bg-white`, so no `!important` is needed.
--}}
<style>
    .fi-wi-stats-overview-stat.ep-stat {
        background-image: linear-gradient(135deg, var(--ep-from), var(--ep-to));
        background-color: var(--ep-to);
        border-color: var(--ep-line);
        box-shadow: 0 10px 24px -18px var(--ep-glow);
    }

    .fi-wi-stats-overview-stat.ep-stat--emerald { --ep-from: #D1FAE5; --ep-to: #ECFDF5; --ep-line: #A7F3D0; --ep-glow: #059669; }
    .fi-wi-stats-overview-stat.ep-stat--sky     { --ep-from: #E0F2FE; --ep-to: #F0F9FF; --ep-line: #BAE6FD; --ep-glow: #0284C7; }
    .fi-wi-stats-overview-stat.ep-stat--amber   { --ep-from: #FEF3C7; --ep-to: #FFFBEB; --ep-line: #FDE68A; --ep-glow: #D97706; }
    .fi-wi-stats-overview-stat.ep-stat--violet  { --ep-from: #EDE9FE; --ep-to: #F5F3FF; --ep-line: #DDD6FE; --ep-glow: #7C3AED; }
    .fi-wi-stats-overview-stat.ep-stat--indigo  { --ep-from: #E0E7FF; --ep-to: #EEF2FF; --ep-line: #C7D2FE; --ep-glow: #4F46E5; }
    .fi-wi-stats-overview-stat.ep-stat--rose    { --ep-from: #FFE4E6; --ep-to: #FFF1F2; --ep-line: #FECDD3; --ep-glow: #E11D48; }

    .dark .fi-wi-stats-overview-stat.ep-stat--emerald { --ep-from: #064E3B; --ep-to: #022C22; --ep-line: #065F46; --ep-glow: #34D399; }
    .dark .fi-wi-stats-overview-stat.ep-stat--sky     { --ep-from: #075985; --ep-to: #082F49; --ep-line: #0369A1; --ep-glow: #38BDF8; }
    .dark .fi-wi-stats-overview-stat.ep-stat--amber   { --ep-from: #78350F; --ep-to: #451A03; --ep-line: #92400E; --ep-glow: #FBBF24; }
    .dark .fi-wi-stats-overview-stat.ep-stat--violet  { --ep-from: #4C1D95; --ep-to: #2E1065; --ep-line: #5B21B6; --ep-glow: #A78BFA; }
    .dark .fi-wi-stats-overview-stat.ep-stat--indigo  { --ep-from: #312E81; --ep-to: #1E1B4B; --ep-line: #3730A3; --ep-glow: #818CF8; }
    .dark .fi-wi-stats-overview-stat.ep-stat--rose    { --ep-from: #881337; --ep-to: #4C0519; --ep-line: #9F1239; --ep-glow: #FB7185; }
</style>
