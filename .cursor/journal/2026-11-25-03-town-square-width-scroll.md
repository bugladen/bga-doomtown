# Town Square: shrink-wrap + horizontal scroll

## Ask

TS shouldn't stretch full-width when empty; expand with cards; horizontal scrollbar when cards exceed screen width.

## CSS

`.town-square`:
- `width: fit-content; max-width: 100%; margin-inline: auto`
- `min-width: min(100%, 280px)` — absolute "Town Square" label doesn't contribute to fit-content, so without a min the chrome (day/phase) alone is too narrow and the title overflows

`.town-square-cards`:
- `flex-wrap: nowrap` (was wrap — wrapping fought the "scroll when too many" ask)
- `overflow-x: auto` + thin leather scrollbar (same pattern as mobile `.street-deeds`)
- `justify-content: flex-start` then `safe center` — WHY: plain `center` + overflow hides the leftmost cards off-scroll; `safe` falls back to start when overflowing

## WHY not full-width always

Empty/early-game TS as a full sidewalk band across the map looked oversized. Shrink-wrap keeps the shared location readable without dominating; sidewalk tile still repeats across whatever width the box actually is.
