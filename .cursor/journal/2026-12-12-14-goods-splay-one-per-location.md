# Goods splay: one open fan per location

## Ask
When a dude has attachments splayed, unsplay all other dudes at that location.

## WHY
Attachment fans are wide. Two open goods splays at the same deed / Outfit / Town Square seat cover each other and neighboring peeks. Location splay already collapses sibling location fans on a street (`openLocationStackSplay`); goods needed the same “one focus” rule at the seat level.

## Where
`Utilities.js`:

- `closeOtherGoodsSplaysAtLocation(stack)` — container is `.dt-location-stack` or `#town-square-cards` / `.town-square-cards`; removes `dt-goods-stack-splayed` from every other goods stack in that container. TS closed stacks get their own `refreshGoodsStackMetrics`; location stacks defer to the parent refresh after open/toggle.
- `toggleGoodsStackSplay` — on open path, close siblings then add class (no longer a blind `classList.toggle`).
- `openGoodsStackSplay` — same sibling collapse (covers actor auto-splay from Buy Goods / Learn / Trade).

## Deliberate non-goals
- Shootout panel goods stacks: not a board “location”; left alone. If two posse dudes both fan open, revisit with a posse-side container.
- Do not collapse goods on other locations / other streets — only same seat.
- Closing the current stack (toggle off) does not touch siblings — they were already collapsed when this one opened.
