# Nightfall ability Used refresh

## Why this bug existed

`CardAction::handleEvent` already clears `Used` on `EventNightfallRefresh` (DT2e §6). `stNightfallRefresh` already queues that event. But **World only calls `$card->handleEvent`** — it never walks printed Actions.

`_24012` (Sloane) manually forwarded events to its Actions inside `handleEvent`, so its regression passed. `_24009` (Law Dogs) did not forward — after using the Noon ability, `Used` stayed true forever across days.

Journal note from 2026-11-21 said "no per-ability use counters yet" — outdated; counters exist, delivery was the gap.

## Fix

Mirror 7s `Card::handleEvent` / `eventCheck`: when the card `instanceof IHasActions`, forward to each Action. WHY in Card (not per-outfit): every future IHasActions card gets Nightfall refresh / future Action listeners without remembering to re-forward.

Removed the redundant foreach from `_24012::handleEvent` — `parent::handleEvent` now does it.

## Tests

- `_24009_Test`: `EventNightfallRefresh clears Action Used` (the card that was broken)
- Existing `_24012` refresh case still covers the outfit that already worked

## Feeling

Classic "works on the reference card, missing on the second implementation" — the create-outfit skill even had `_24012` doing the forward as if it were outfit-specific. Base Card is the right home.
