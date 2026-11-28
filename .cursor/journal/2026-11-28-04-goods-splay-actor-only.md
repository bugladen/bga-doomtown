# Goods/spell attach: auto-splay actor only

## WHY

`placeGoodsOnDude` always called `openGoodsStackSplay` so the buyer could see the new attachment without an extra click. Side effect: **every** client's board fanned open — including opponents watching Buy Goods / Learn a Spell / Trade on the other side. That covers neighboring dudes and is noisy.

User: when attached on an opposing player's view, initially do **not** splay. Splaying for the active (attaching) player is fine.

## Approach

- `placeGoodsOnDude(..., options = { openSplay })` — default **false** (tucked)
- Live notifs (`attachGoods`, `attachSpell`, `tradeGoods`) pass `openSplay: true` only when `args.player_id === getCurrentPlayerId()`
- Setup / `placeAttachmentsForDude` stay tucked — removed the open-then-collapse hack that existed only because place always opened

## Do not "fix"

Don't go back to always-open for "immediate visibility" — that was deliberate for the actor only. Opponents click the Dude if they want to inspect.
