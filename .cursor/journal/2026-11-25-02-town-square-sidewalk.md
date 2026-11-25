# Town Square sidewalk tile

## Ask

Tile `img/backgrounds/sidewalk_ts2.png` horizontally across the Town Square background.

## Asset

- 50×168 PNG, vertical strip: tan curb / speckled walk / tan curb
- Meant to repeat on X as a continuous sidewalk path

## CSS

On `.town-square`:

- `background-image: url('img/backgrounds/sidewalk_ts2.png')`
- `background-repeat: repeat-x` (horizontal only — vertical is one strip)
- `background-size: auto 100%` so height fills the TS box and width scales with aspect, then tiles
- `#8a5a3c` fallback near the walk mid-tone while the image loads
- Replaced the previous sand gradient wash

## WHY stretch height

Native 168px is shorter than TS (header + 140px card row + padding). Leaving natural height would leave map/sand showing above/below the strip. Stretching keeps the curb/walk/curb reading as the full TS surface.

## Follow-up: player streets

Initially put the tile on `.player-street`, but that also painted behind Out-of-town (nested inside the same panel). User asked to remove it from OOT.

**Fix:** sidewalk on `.street-row` only; `.player-street` background transparent so the board map shows behind the label + Out-of-town. Player-color border stays on the outer panel.

## Opacity 50%

User asked to halve sidewalk opacity. Moved tile off `background-image` onto `.town-square::before` / `.street-row::before` with `opacity: 0.5`. WHY pseudo: you can't opacity a background without fading descendants. `isolation: isolate` + `z-index: -1` keeps the faded strip behind cards while still compositing over the board map. Dropped the solid `#8a5a3c` fill so it doesn't punch through at full opacity.
