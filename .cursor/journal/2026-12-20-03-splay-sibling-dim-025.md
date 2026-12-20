# Splay sibling dim: 0.5 -> 0.25

## Ask
User wants non-splayed locations and non-splayed dudes on an open splay dimmed to opacity 0.25 (was 0.5).

## Change (CSS only, doomtown.css)
- Sibling locations on `.street-row` / `.out-of-town-deeds` while another location is splayed: `opacity: 0.25`.
- Sibling dudes (location occupants, Town Square dudes, Shootout posse goods stacks) while a dude's goods are splayed: `opacity: 0.25`.

- Collapsed occupants under an unsplayed location (`.dt-location-stack > .dt-location-occupant`): `opacity: 0.25` (was 0.5). User asked to include these in a follow-up.

## WHY
User wants a consistent 0.25 for non-splayed dudes and locations. Note this also changes the resting tuck look on every board, not just during a splay.
