# Town Square + player streets + outfit cards

## WHY

Board needs a shared Town Square at the top and a street per player underneath (DT2e: home in the middle of the street, deeds grow left/right). Outfit cards from BUILD_TABLE must appear on the street home slot.

## What landed

- `Game.js` — `#town-square` + `#player-streets` with left deeds / home / right deeds; current player street last
- `placeOutfitOnStreet` on setup (`homeCards`) and `notif_playOutfit`
- Card art: `Game.CARD_IMAGE_URL` (`https://dtdb.co/images/cards/en/`) + `card.image` filename from PHP card classes (same pattern as 7s5s CDN prepend)
- `doomtown.css` — location/street/card layout
- `getAllDatas` players now alias `id` / `no` / `color` / `name`

## Not yet

- Deeds into left/right slots
- Dudes at Town Square / home
- Out-of-Town deed area
