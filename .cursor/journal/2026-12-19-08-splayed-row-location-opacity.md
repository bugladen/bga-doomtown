# Splayed location: fade all locations on the row

## Ask
When a location splays its dudes, fade out all locations on that row the same way the splayed location itself is faded out.

## Fix (CSS only)
In `doomtown.css`, extended the splayed-anchor rule:
- `.dt-location-stack.dt-location-stack-splayed > .dt-location-anchor`
- `.street-row:has(.dt-location-stack-splayed) .dt-location-stack > .dt-location-anchor`
- `.out-of-town-deeds:has(.dt-location-stack-splayed) .dt-location-stack > .dt-location-anchor`

All set `opacity: 0.5` and inherit the existing `transition: opacity 0.25s ease, transform 0.5s ease` on `.dt-location-stack > .dt-location-anchor`.

## WHY
- Targeting `.dt-location-anchor` (not `.dt-location-stack`) keeps collapsed occupants on sibling locations at their existing `0.5` opacity instead of compounding to `0.25`, and avoids creating extra stacking contexts on sibling stacks.
- Scoping to `.street-row` and `.out-of-town-deeds` separately keeps each row independent — splaying a street deed/Outfit dims left deeds, Outfit, and right deeds on that street without dimming out-of-town deeds, and vice versa.
- No JS needed: `.dt-location-stack-splayed` is already toggled synchronously on open/close/switch.

## Follow-up: goods splay dims sibling dudes at the same location
- Extended the `.dt-goods-stack-splayed` opacity rule in `doomtown.css` to also dim sibling dudes at the same location:
  - `.dt-location-stack.dt-location-stack-splayed:has(> .dt-goods-stack-splayed) > .dt-location-occupant:not(.dt-goods-stack-splayed)`
  - `.town-square-cards:has(> .dt-goods-stack-splayed) > .dt-town-square-dude:not(.dt-goods-stack-splayed)`
  - `.dt-shootout-posse:has(> .dt-goods-stack-splayed) > .dt-goods-stack:not(.dt-goods-stack-splayed)`
- Added `opacity: 1` + `transition: opacity 0.25s ease, transform 0.5s ease` on `.town-square-cards > .dt-town-square-dude` (preserving `transform 0.5s ease` so bare Town Square dudes don't snap on boot) and `opacity: 1; transition: opacity 0.25s ease` on `.dt-shootout-posse > .dt-goods-stack.dt-shootout-goods-stack`.
- WHY dim the whole sibling `.dt-location-occupant` / `.dt-town-square-dude` / `.dt-goods-stack`: unlike collapsed location dudes (which are `0.5`), collapsed goods peeks are `opacity: 1`, so dimming the sibling wrapper dims both the dude and its tucked peeks uniformly to `0.5` without double-dimming.

## Follow-up: booted dude nudge when splaying goods
- Added `.dt-goods-stack.dt-goods-stack-splayed > .dt-goods-anchor.dt-booted { transform: translateY(-20px) rotate(90deg); }` alongside the existing `.dt-location-stack-splayed > .dt-location-anchor.dt-booted` rule so booted dudes nudge up while their goods fan is open.
- Added scaled `.dt-shootout-posse > .dt-goods-stack.dt-goods-stack-splayed > .dt-shootout-dude-booted .dt-shootout-dude-art { transform: translateY(-16px) rotate(90deg); }` for the 110px-tall Shootout panel art.

## Follow-up: splayed dude's goods — dim siblings, not the dude
- Removed `.dt-goods-stack.dt-goods-stack-splayed > .dt-goods-anchor { opacity: 0.5 }`. The splayed Dude now stays at full opacity; only sibling dudes at the same location (location occupants, Town Square dudes, Shootout posse dudes) dim to `0.5`.
- Verified Town Square selector: the goods wrapper carries `.dt-town-square-dude` and is the direct child of `.town-square-cards` (see `Utilities.js` ~823), so `.town-square-cards:has(> .dt-goods-stack-splayed) > .dt-town-square-dude:not(.dt-goods-stack-splayed)` targets the right nodes.

## Follow-up: keep the splayed location itself at full opacity
- User realized once sibling locations on the row dim, the splayed location itself no longer needs to be dim (and keeping it at `opacity: 1` makes it clearer which location owns the open fan).
- Changed the location-row rule in `doomtown.css` to target only `.dt-location-stack:not(.dt-location-stack-splayed) > .dt-location-anchor` inside `.street-row:has(.dt-location-stack-splayed)` and `.out-of-town-deeds:has(.dt-location-stack-splayed)` (removing `.dt-location-stack.dt-location-stack-splayed > .dt-location-anchor`).
- Left `.dt-goods-stack.dt-goods-stack-splayed > .dt-goods-anchor` unchanged since only location splaying was requested.
