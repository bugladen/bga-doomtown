# Deed play: fly from hand → street seat

## Ask
When a deed is played/built from hand, animate it flying from the hand card to the selected street/OoT location.

## What shipped
- `Utilities.animateCardOntoBoard(card, fromRect, toEl)` — WAAPI `dt-card-move-flyer` clone; hides destination during flight (same family as `animateDudeMove`).
- `notif_playDeed` → async + dynamic duration (`null` + `releaseNotifQueue`):
  1. Capture hand rect via `getHandCardElement` while card still in HandStock
  2. Place deed on street / OoT
  3. Remove from hand with `{ fadeOut: false }` (flight owns motion)
  4. Await `animateCardOntoBoard` when fromRect exists
- No PHP change — `playDeed` already carries `deed` + side.

## WHY custom flyer, not HandStock slideTo
Destination is a location-stack anchor (`createCardHtml` + control chrome). Sliding the fan-hand card would look wrong. Opponents have no hand node; owner-only fromRect is correct ("from the hand").

## WHY fadeOut: false on remove
Without it HandStock would fade/slide the hand card while the flyer also runs — double motion. Captured rect is enough; hand collapses under the flyer.

## Core deed / setup
`actChooseCoreDeedSide` also fires `playDeed`. Flight only runs when a HandStock node exists — Core placement usually has none → instant place. Same handler, no special case.

## Follow-ups
- Recruit Dude: `notif_recruitDude` → hand→home
- Buy Goods: `notif_attachGoods` → hand→`#card-{goodsId}`
- Learn Spell: `notif_attachSpell` → hand→`#card-{spellId}` (same tuck/splay path as goods)

All reuse `animateCardOntoBoard`; dynamic notif duration; no new Utility / no PHP.

## Still not doing
- Opponent fake-origin flight from player panel
- Refactoring `animateDudeMove` onto `animateCardOntoBoard` (avoid drive-by)
- Deduplicating the four notif_* hand-play blocks into one helper (tempting; left copy-paste for now)
