# Goods `_24162` — LeMat Revolver

Implemented LeMat Revolver (`_24162`, `Weapon`, Cost 2, 7♥, `+1` Bonus bullets) with both of its printed Resolution abilities:

1. **`Cheatin' Resolution, Boot:` (`Action_24162Cheatin` / `State_shootoutResolution24162Cheatin`, state `4024162`)**
   - Added `CardAction::isCheatinResolutionAction()` (returns `true` alongside `isResolutionAction()` so it lives on the `SHOOTOUT_RESOLUTION` hub without leaking into Noon Actin').
   - Added per-round `SHOOTOUT_CHEATIN_RESOLUTION_USED_AGAINST` global (cleared in `stShootoutReveal` alongside `clearShootoutHandRankMods`) + `hasCheatinResolutionBeenUsedAgainst` / `markCheatinResolutionUsedAgainst` / `getShootoutOpponentId` helpers in `ShootoutTrait`. WHY: DT2e rulebook restricts Cheatin' Resolutions to at most one per cheatin' opponent per round, and forbids using one on yourself.

2. **`Resolution, Boot:` (`Action_24162` / `State_shootoutResolution24162`, state `5024162`)**
   - Checks host Dude is in posse, is the player's chosen shooter (`getShootoutShooterIdForPlayer`), is effectively a `Stud` (`getEffectiveBulletType` — respects Dave `_24086` all-Draw and Jacqueline `_24103` / Stud weapon overrides), and `hasThreePairsWithTopDiscard($game, $playerId)`.
   - Added `DeckTrait::getTopCardInPlayerDiscard($playerId)` to inspect the top card of `Discard-{id}`.
   - `hasThreePairsWithTopDiscard` counts distinct ranks with count >= 2 across the 5 resolved `PokerHand::$faces` + the top discard card (with wild support if the top discard is a Joker), ensuring four-of-a-kind + pair (only 2 distinct values) does NOT falsely qualify as "three pairs *(of different values)*".

Both actions boot the LeMat via `EventCardBooted`, reload the owner before `setUsed($game, true)` + `runEvents(true)`, raise hand rank by `max(0, (int) $host->ModifiedBullets)`, emit `shootoutHandRankChanged`, and advance resolution. Both states look up by `CHOSEN_ACTION` first so two copies of LeMat Revolver in play don't collide.

## `create-good` skill update
Updated `.cursor/skills/create-good/` (`SKILL.md`, `pattern-b.md`, `wiring.md`, `references.md`, `checklist.md`) with the `Cheatin' Resolution` / `Resolution` multi-action patterns, `SHOOTOUT_CHEATIN_RESOLUTION_USED_AGAINST`, `getShootoutOpponentId` / `getShootoutShooterIdForPlayer`, `getTopCardInPlayerDiscard`, and `_24162` as the canonical exemplar.
