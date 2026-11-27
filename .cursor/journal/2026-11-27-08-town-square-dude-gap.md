# Town Square dude gap

## Ask

Space characters out more when in town-square.

## Change

`.town-square-cards` flex `gap`: **10px → 24px**.

## WHY 24

TS is an open row (no location-stack tuck). Previous 10px made a packed strip next to street deed columns that already use 24–30px. 24px matches the street-row/deed feel without jumping all the way to 30px (TS can hold more dudes and still scrolls horizontally via the existing overflow-x work).

If it still feels tight in play, nudge toward 28–30; if too sparse with 2–3 dudes, try 18–20.

## Follow-up: booted needs more gap

Ask: gap has to be wider when a dude is booted.

**Cause:** `.dt-booted` is `rotate(90deg)` only. Flex still sizes the item to `--dt-card-width` (100), but the visual AABB is `--dt-card-height` (140). With a 24px gap, neighbors overlap into the sideways card (~4px visual clearance).

**Fix:** on TS flex children that are booted (card itself or goods-stack wrapping a booted anchor):

```css
margin-inline: calc((var(--dt-card-height) - var(--dt-card-width)) / 2);
```

WHY margin not width: changing `.dt-card` width would stretch the face before rotate. Margin keeps art aspect and expands the flex footprint to match the rotated AABB so the 24px gap is real again. Same pattern as location/goods splay JS using `bootedW = card-height`.
