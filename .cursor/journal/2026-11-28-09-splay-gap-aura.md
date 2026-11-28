# Splay gap: selection aura cut off

## Ask

Cards that are splayed need a bit more gap — selection aura is cut off between neighbors.

## Cause

Location / goods fan spacing was hardcoded `gap = 8` in `refreshLocationStackMetrics` / `refreshGoodsStackMetrics` (and nested goods fan in `getLocationOccupantSplayMetrics`). Selection rim is `outline: 3px` + `outline-offset: 4px` (~7px outside the face) plus glow. With only 8px between faces, each aura sits under the adjacent card (splayed z-index paints later occupants on top) — reads as clipped vertical edges. Screenshot: Outfit splay with cyan available + orange chosen on nearly flush dudes.

## Fix

- `:root { --splay-gap: 16px; }` — one knob
- JS reads the var (fallback 16) in all three gap sites

WHY 16: 7+7=14 clears both rims; +2 breathing room. Soft glow can still blend across the gap (fine). Not jumping to TS's 24px — fans sit over the street and wide multi-dude splays already float past the column.

## Not doing

- Shrinking outline-offset — aura visibility on map was just fixed (cyan contrast); don't trade that away
- Overflow/z-index hacks — gap is the real fix; outlines shouldn't need to paint under neighbors
