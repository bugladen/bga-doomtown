# Auto-skip empty Shootout plays, Shootout Resolution, and Gamblin' Cheatin' Resolution windows

## Status

- Regression suite passes (`php tests/run.php`).
- User confirmed in BGA Studio: Shootout Cheatin' Resolution works after the change (the last attempt, which put callbacks on the activeplayer states, had failed).
- Rule added: `.cursor/rules/shootout-state-entry.mdc` (alwaysApply). Skill doc corrected: `create-action/pattern-hand.md` and `create-action/references.md` now route to the check states.

## What changed

Three `"type" => "game"` gate states skip players with no available actions before BGA enters the `activeplayer` window:

- `States::SHOOTOUT_PLAYS_CHECK` (`263`) → `ShootoutTrait::stShootoutPlaysCheck()` → `play` (`SHOOTOUT_PLAYS`) or `done` (`SHOOTOUT_CHOOSE_SHOOTER`)
- `States::SHOOTOUT_RESOLUTION_CHECK` (`264`) → `ShootoutTrait::stShootoutResolutionCheck()` → `play` (`SHOOTOUT_RESOLUTION`) or `done` (`SHOOTOUT_COMPARE`)
- `States::GAMBLIN_CHEATIN_RESOLUTION_NEXT` (`127`) → `StatesTrait::stGamblinCheatinResolutionNext()` → `play` (`GAMBLIN_CHEATIN_RESOLUTION`) or `done` (`GAMBLIN_PHASE_END`)

Every forward/`next` entry into those windows was re-pointed at the gate: `states.inc.php` (`shootoutPlays`, `plays`, `round`, window `next`, `""` from reveal), `State_*` GameStates (`next` / `next_gamblin`), and the `GAMBLIN_CHEATIN_RESOLUTION_CHECK` `play` transition. `back` transitions stay direct.

## WHY the gate, not an action callback

- **Failed first attempt:** `"action" => "stShootoutPlays"` on the `activeplayer` window. Calling `activeNextPlayer()` inside that callback updated the DB active player, but BGA's client `gameStateChange` still showed the previous player. The player who had only Pass saw the wrong hub until a hard refresh.
- **Fix:** A `"type" => "game"` gate settles the active player (`activeNextPlayer()` loop) before calling `nextState('play')` or `nextState('done')`. The client gets one state change with the right active player. This follows the 7s5s pattern (`HIGH_DRAMA_CHALLENGE_ACTION_TECHNIQUE_AVAILABLE`).
- The gate loops in PHP rather than self-transitioning, so several passers in a row produce one state change.
- Each auto-pass still increments the matching `*_PASS_COUNT`, so a manual Pass still ends the window after everyone passes in a row.
- Playing an action still resets `*_PASS_COUNT` to 0, so the window re-checks all players after an action.

## Why back stays direct

`back` returns the same active player to the window they just acted from. They had plays a moment ago, so skipping them would be wrong and would also bump the pass count.

## Caveats

- Verified by the regression suite and by one Studio check (Shootout Cheatin' Resolution). The explanation of the BGA client behaviour is inferred from the reported symptom and the 7s5s pattern. It has not been traced in BGA internals.
- `GAMBLIN_CHEATIN_RESOLUTION_CHECK` (`125`) still goes `play` → `GAMBLIN_CHEATIN_RESOLUTION_NEXT`, so the initial Dealer setup stays separate from the per-turn skip. Test `stGamblinResolution honors forced cheatin'` covers this path.

## Tests

- `tests/regression/framework/ShootoutRound_Test.php`: `stShootoutPlaysCheck` and `stShootoutResolutionCheck` (skip-all and skip-then-stop).
- `tests/regression/framework/StatesTrait_Test.php`: `stGamblinCheatinResolutionNext` (skip-all and skip-then-stop).
- `tests/regression/framework/States_Integrity_Test.php`: all transition targets resolve.
