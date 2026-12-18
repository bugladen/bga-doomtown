# Outfit player-control marker

## Context
User requested that player Outfits display the same colored player-control marker (`.dt-card-player-color`) as other in-play cards (Dudes and Deeds).

## Decision (WHY)
- `Utilities.createCardHtml()` already attaches `createControlMarkerHtml(card)` to `dude` and `deed` cards, using `card.controllerId || card.ownerId` to resolve the player color into `--player-color` on `#card-{id}-player-color`.
- Outfits are always rendered through `placeOutfitOnStreet` → `ensureLocationStack` → `createCardHtml` with `ownerId`/`controllerId` populated, and only had `createProductionBadgeHtml(card)` (bottom-right).
- Adding `createControlMarkerHtml(card)` to the `card.type === 'outfit'` branch puts the chip in the bottom-left (`left: 0px; bottom: -2px;`), with no overlap against `.dt-card-production` (`right: -3px; bottom: -3px;`) and no CSS layout changes needed.

## Changed
- `modules/js/Utilities.js`: added `this.createControlMarkerHtml(card)` to the `outfit` branch of `createCardHtml()` and updated the `createControlMarkerHtml` JSDoc.
- `doomtown.css`: updated `.dt-card-player-color` comment to include Outfit.
