# Deck / discard icons beside Outfit

## WHY

Players need a persistent read on how many cards remain in their draw deck and discard during and after `chooseStartingDudes`. 7s5s already solved the BGA UX (sprite icons, tippy hover, click-to-browse discard); Doomtown should reuse that pattern next to the Outfit, stacked vertically.

## What landed

- Deck/discard glyphs cropped from 7s5s into `img/icons/deck.png` and `img/icons/discard.png`
- Vertical pile column left of each Outfit; shown from `chooseStartingDudes` onward
- Live deck count from `startingChoiceHand.deckCount` + public `playerDeckCount` (not state args)
- Discard tippy + click overlay (7s5s pattern); `getAllDatas` ships `discard` for refresh

## Bug that mattered

Re-applying deck counts from state args on `onEnteringState` / `onUpdateActionButtons` overwrote the staging notif (40→54). Fix: icon counts are notif-driven only; state enter only reveals the icons.

## Not yet

- Notifications that push individual cards into discard (beyond reshuffle clear) — count stays correct on refresh via `getAllDatas`
