# Splayed location: dim the anchor

## Ask
When a location is splayed, make the location dimmed/transparent (complement to collapsed-dude dimming).

## Prior art
`2026-11-25-11-unsplayed-dude-opacity.md` — collapsed occupants at `opacity: 0.5`, splayed occupants at `1`, so the Outfit/deed stayed the focus until click-to-splay.

## Fix (CSS only)
`doomtown.css`:

- `.dt-location-stack > .dt-location-anchor` — explicit `opacity: 1` + `transition: opacity 0.25s ease` (match occupant open/close)
- `.dt-location-stack.dt-location-stack-splayed > .dt-location-anchor` — `opacity: 0.5`

WHY same 0.5 as tucked dudes: one visual language for “background layer while the other layer is in focus.” Collapsed → location solid, peeks dim. Splayed → fan solid, location steps back.

No JS — `dt-location-stack-splayed` already toggles the fan.

## Follow-up: goods splay
User asked to do the same when Dudes are splayed (goods fan open).

- `.dt-goods-stack > .dt-goods-anchor` — `opacity: 1` + transition
- `.dt-goods-stack.dt-goods-stack-splayed > .dt-goods-anchor` — `opacity: 0.5`

WHY: same focus-swap language. Collapsed goods peeks were left full opacity (never dimmed historically; only the splayed-anchor half was requested).

Town Square goods stacks covered by the same `.dt-goods-stack-splayed` rule.
