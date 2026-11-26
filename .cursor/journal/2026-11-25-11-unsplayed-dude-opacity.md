# Unplayed location: dim tucked dudes

## WHY

When a location (Outfit / deed) is collapsed, occupants only peek as a strip under the anchor. Full-opacity peeks competed with the location card for attention. User asked for 50% opacity on dudes while not splayed so the location stays the focus until click-to-splay.

## What

CSS only in `doomtown.css`:

- `.dt-location-stack > .dt-location-occupant` → `opacity: 0.5`
- `.dt-location-stack.dt-location-stack-splayed > .dt-location-occupant` → `opacity: 1`
- Added `opacity` to the existing splay transitions so open/close doesn't pop.

No JS: the `dt-location-stack-splayed` class already drives the layout toggle.

## Scope notes

- Applies to goods-wrapped dudes too (occupant is the `.dt-goods-stack`) — whole unit dims, which is correct.
- Town Square dudes are not in location stacks → stay full opacity.
- Goods-under-dude splay is independent; collapsed goods peeks under a splayed dude stay full opacity (parent occupant is already at 1).
