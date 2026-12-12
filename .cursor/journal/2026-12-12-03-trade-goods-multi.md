# Trade Goods 4.3 — align with full rules

## Context
Nov 19 impl was two Dudes → move ONE goods → Noon play ends. Tests passed, but under-implemented DT2e 4.3.

## Rulebook (why we changed)
> move goods between two **or more** of your dudes… move **any number** of attached goods between **any number** of your dudes
> same restrictions as buying (unbooted receiver, controlled location); booted may give; goods once-per-turn via this play

## What shipped
1. Select Dude → locks **location**; all your Dudes there participate (dropped select-second state).
2. `actTradeMoveGoods` moves one goods, then `continue` self-transition; `actDoneTradeGoods` ends play (≥1 move required).
3. Auto-finish when no legal transfers remain after a move (avoids empty Done).
4. Cancel only before first move; after a move, Done only (`actBack` throws if moves>0).
5. `getMovableTradeTransfersAtLocation` — every legal (goods→receiver) among the pool.
6. Client: multi-destination pick (goods → highlight receivers when >1); Done button after first move.
7. State id **219** reserved as `HIGH_NOON_TRADE_SELECT_SECOND_DUDE_UNUSED` (no silent reuse).
8. Globals: `TRADE_LOCATION`, `TRADE_MOVES_THIS_PLAY`; removed `TRADE_DUDE_B_ID`.

## WHY location-lock via one Dude (not multi-select)
Picking any Dude at a tradeable seat is enough to identify the location. Selecting every participant would be extra clicks with no rules benefit — "any number of your dudes" at that seat are automatically in.

## WHY auto-Done when empty
After the last legal move, forcing Done is busywork. Auto-advance still counts as completing the Noon play (pass reset etc.). Early Done while moves remain is still available.

## Left out (same as Buy Goods)
Attire/Horse/Weapon keep-one discard when attaching a duplicate keyword — general attach rule, not Trade-specific; Buy Goods doesn't do it yet.

## Tests
`TradeGoods_Test.php` — 18 cases including multi-goods + Done, three-Dude pool, Done-with-zero reject. Full suite 635 passed.

## Follow-up: duplicate Cancel/Confirm on select-first

User screenshot: status bar showed Cancel, Confirm, Cancel, Confirm after choosing Trade Goods.

WHY it happened: `onUpdateActionButtons` and `onEnteringState` both called `showHighNoonTradeSelectFirstDude` → each `refresh*` did `getElementById(id)?.remove()` then `addActionButton`. Same id added twice leaves two nodes (invalid HTML); `getElementById` only removes the first, so the pair stacks. Click binding could also double-fire if `_dtTradeClick` was overwritten without `removeEventListener`.

WHY this fix (not “dedupe by id harder”):
1. Match dt2 Actin' pattern (`24009` etc.): update = buttons only; enter = show/highlights.
2. `statusBar.removeActionButtons()` before re-add — clears leftovers even when ids collided.
3. Replace-before-bind on trade click handlers.

Client-only; no PHP regression change.

## Follow-up: select-location (not first Dude)

User: `HIGH_NOON_TRADE_SELECT_FIRST_DUDE` is really choosing a location.

Renamed state **218** → `HIGH_NOON_TRADE_SELECT_LOCATION` / `highNoonTradeSelectLocation`. Descriptions: "choose a location to trade goods". Action `actSelectTradeLocation(string $location)`; args `tradeLocations[{location,label}]`. Client highlights seats via `getPlayLocationElement` (move-destination outline CSS on trade location classes). High Noon hub uses `tradeLocations` instead of `tradeDudeIds`. Stopped writing vestigial `TRADE_DUDE_A_ID` on lock (still cleared in staging).

WHY full rename + location click (not just description text): UX now matches the rules model — one seat lock, all your Dudes there trade — instead of pretending the first click picks a participant.
