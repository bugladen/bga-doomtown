# debug_SetBounty (was AddBounty / ClearDudeWanted)

User asked to collapse Add + Clear into one absolute setter using `debug_SetControl` as exemplar; 0 clears.

## WHY Set instead of Add/Clear

Studio wants dial-up/dial-down without two verbs. `debug_SetStash` / `debug_SetControl` already own the "exact value" pattern — SetBounty matches. `amount=0` replaces ClearDudeWanted.

## Semantics

- `Bounty = $amount` (absolute, not +=)
- Always `refreshDudeAttachmentBonuses` — WHY: Miranda `_24082` cares about ≥2, and Wanted events only fire 0↔positive
- Edge events only:
  - 0 → positive → `EventDudeBecameWanted`
  - positive → 0 → `EventDudeNoLongerWanted`
  - positive → other positive → no Wanted edge (absolute replace, not stack)
- Rejects amount < 0; allows 0 even when already clear (SetControl-style no-op ok — unlike old Clear which rejected non-wanted)
- Same `dudeBountyChanged` payload shape (`amount` = set value, `bounty` = resulting)

## Studio

`debug_SetBounty(cardId, 2)` / `debug_SetBounty(cardId, 0)`

## Supersedes

`debug_AddBounty` (+= via `addBountyToDude`) / `debug_ClearDudeWanted` (reject when already 0) from `2026-12-12-07-debug-add-bounty.md` and `2026-12-10-18-debug-make-dude-wanted.md`. Production add path stays `addBountyToDude`; this is Studio-only absolute set.

## Docs touched

create-dude checklist / references / pattern-c; `EventDudeNoLongerWanted` comment; `_24082_Test` clear-path comment.
