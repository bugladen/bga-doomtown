# Starting hand missing on live transition

## WHY

After deck pick → chooseStartingDudes, the candidate hand only appeared after a hard refresh.

## Root causes

1. `HandStock` constructed while `#starting-hand-placeholder` was `display:none` — live `addCards` failed; refresh worked once layout existed.
2. Overlap remount after `addCards` (16+ cards → denser %) could rebuild from empty `getCards()` and wipe the hand.
3. `removeCards` / remount left `deleted-*` ids; next `HandStock.unselectCard` crashed on null `classList`.
4. Empty concurrent args (`hand: []` from multi-active merge) could overwrite a notif-delivered hand.
5. ESM `notif_*` methods were never subscribed — switched to 7s5s `dojo.subscribe` + private `notifyPlayer('startingChoiceHand')`.

## Fix (kept)

- Lazy-create HandStock after showing the placeholder + rAF
- `dojo.subscribe` for notifications (incl. `startingChoiceHand`)
- `notifyPlayer` per player with hand + availableGhostRock
- `alwaysMergePrivate()` so GR/budget flatten onto client args
- `resolveStartingHandArgs` walks merged / `_private[playerId]` / gamedatas; empty lists do not wipe `gamedatas.hand`
- Coalesce concurrent `showStartingHand`; skip replace when stock already has cards
- Fixed overlap % on populate (no remount-after-addCards)

## Reverted / not kept

- Global `STARTING_CHOICE_HANDS` cache
- Debug console logs / “(N)” label
- Remount-and-retry on `addCards` failure
