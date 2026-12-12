# debug_SetControl (was AddControl / ClearControl)

User asked to collapse Add + Clear into one absolute setter; 0 clears.

## WHY Set instead of Add/Clear

Studio wants dial-up/dial-down without two verbs. `debug_SetStash` already owns the "exact value" pattern — SetControl matches. `amount=0` replaces ClearControl.

## Semantics

- `BonusControl = $amount` (absolute, not +=)
- Always `clearTurnControl()` — WHY: Set means effect-granted CP is exactly `$amount`; leftover TurnControl would make ModifiedControl / Miranda influence disagree with what Studio just set
- Printed Control + attached-goods Control untouched
- Rejects amount < 0; allows 0 even when already clear (SetStash-style no-op ok)
- Same `dudeControlChanged` payload as before (incl. influence for Miranda)

## Studio

`debug_SetControl(cardId, 2)` / `debug_SetControl(cardId, 0)`

## Supersedes

Earlier AddControl (+=) / ClearControl (reject when already 0) decisions in this same journal day — absolute set is the kept API.
