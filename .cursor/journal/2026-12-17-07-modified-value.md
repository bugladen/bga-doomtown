# Card::$ModifiedValue

## Ask
After rulebook / tracking Q&A: every card should have `ModifiedValue` for current in-play value, initialized from printed value in the constructor path.

## WHY on Card (not Dude-only)
Rulebook: every deck card has a poker value. In-play uses hit dudes most (grit, KF, +/− value), but goods/deeds/etc. still have a value Faithful Hound–style text can read. Parallel to shipping `rank` on every card.

## WHY init from Rank, not `$Value`
`$Value` is the composite face string (`Diams7`). Gameplay "value" is numeric A=1…K=13 = `$Rank`. `resetCard()` (called at end of every concrete constructor) sets `ModifiedValue = Rank ?? 0`. Outfits/jokers with null Rank → 0.

## What shipped
- `Card::$ModifiedValue` + reset + `modifiedValue` in `getPropertyArray`
- `Card_Base_Test` construct/reset/props (dude, deed, outfit-null)

## Follow-up: grit from ModifiedValue
`getGrit` now clamps `ModifiedValue` then adds ModifiedBullets / ModifiedInfluence.

Soul Blast cast log now passes `$game` into `getGrit` (was bare — missed location).

## Follow-up: Kung Fu via ModifiedValue
KF is folded only in `Dude::resetCard` (`Rank + getKeywordRating('Kung Fu')`). `getInPlayValue` no longer re-parses the keyword.

Location (Cattle Market) uses `AppliedLocationValueBonus` — swap deed bonus in/out of `ModifiedValue` without double-add and without wiping Rank+KF / other durable bumps. `getGrit($game)` still refreshes via `getInPlayValue` first.

## Follow-up: move refresh (2026-12-17 Cattle Market ask)
`LocationTrait::refreshDudeLocationValue` + `Dude::applyLocationValueBonus`; `moveCard` calls refresh for in-play Dude moves. Persists ModifiedValue so grit/reconnect do not need a prior getInPlayValue hover.

## Follow-up: EventCardValueChanged + hover notify
- `EventCardValueChanged` + factory + Events const
- `commitCardValueChange` queues + `runEvents(true)`; EventHub `handleCardValueChanged` → empty-log `cardValueChanged` with full `card` props
- Client: merge props + `refreshTooltipForCard`
- Tippy: `appendValueRows` → Printed Value (Rank) + Current Value (modifiedValue) on dude/deed/goods/spell/action
  - 2026-12-17: label renamed Value → Printed Value (matches Current Value wording; Rank is the printed face)

WHY drain inside commit: moveCard does not always hit a later runEvents; hover must update before next paint.
WHY hub owns notify (unlike Control/Influence today): value hover is the primary UI consumer and every path should share one sync.
WHY log message (not empty): value folds are often silent (location enter/leave); players need a log line that grit/hover moved.
WHY name the source: bare from→to is opaque — hub uses sourceId for `gets +N value at ${source}` / `no longer gets +N value from ${source}`. `AppliedLocationValueSourceId` survives the seat change so leave can still credit Cattle Market.

## Feel
User course-corrected the Cattle Market "no BonusValue field" instinct into the standard Modified* pattern. Grit + KF both living on ModifiedValue is the right shape; location Applied* mirrors Miranda's ability-bonus edge tracking. Move-time persist + ValueChanged event closes the lazy-reader and stale-hover gaps.
