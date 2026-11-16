# Location stack: tuck under + click-to-splay

## WHY

Starting gang was always fanned across the Outfit. They should sit **under** the Outfit (collapsed peek), and only fully fan out when the player clicks the Outfit. Same pattern will apply when dudes sit at deeds.

## What landed

- Reusable `.dt-location-stack` in `Utilities.js`:
  - `ensureLocationStack(boardSlot, anchorCard)` — outfit/deed as anchor
  - `placeOccupantInLocationStack(card, stack, index)` — tuck under
  - click anchor → `toggleLocationStackSplay`
- Outfit (`placeOutfitOnStreet` / `placeDudeOnOutfit`) and deeds (`placeDeedOnStreet`) both use stacks
- Middle street slot: `street-outfit` (not `street-home`); deck location remains `Home-{id}`
- CSS: collapsed peeks below the anchor; splayed fans horizontally with room for Tippy on occupants

## Refresh order

`setupOutfitCards` places outfits before dudes so the anchor exists; orphan stacks still handle the reverse if needed.

## Layout

Occupants are absolute and the stack is fixed to card size — no padding/min-width growth — so tucked/splayed dudes float over the street without shifting deed columns.
