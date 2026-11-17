# Tippy.js hover for outfit (faction) cards

## WHY

Players need to read full card art and printed properties without enlarging the in-play 100×140 face. 7s5s already solved this with Tippy (image left, property table right); Doomtown adopts the same pattern for outfits.

## What landed

- Vendor: `modules/js/vendor/{popper,tippy}.js` (+ update script) copied from 7s5s (AMD-stripped UMD)
- `modules/js/Tippy.js` — ES-module loader/wrapper (inject Popper→Tippy; queue until ready; theme `dt`)
- `Game.js` — `createTooltipForCard` / `createTextTooltipForOutfit` on `placeOutfitOnStreet`; full DTDB image + title/type/gang/production/wealth/keywords/text
- `doomtown.css` — Tippy base CSS + leather/brass `dt` theme; flex row desktop, column on narrow screens

## Deploy note

`.vscode/sftp.json` had `"vendor"` in ignore, which blocked `modules/js/vendor/*` from upload (404 on Studio CDN). Changed to `"/vendor"` (root composer only) and force-uploaded `popper.js` / `tippy.js`.

## Not yet

- User preference for image-only vs image+text (7s5s pref 100)
- Deck-picker outfit preview tooltips

## Follow-up

Dude/Deed tippies now use the same image-left + properties-table layout as Outfit (`createTextTooltipForDude` / `createTextTooltipForDeed`). PHP `getPropertyArray` on Dude/Deed ships bullets/influence/upkeep/shooter and control/production to the client.

Goods / spell / action / joker tippies landed in `2026-11-17-03-tippy-remaining-card-types.md`.
