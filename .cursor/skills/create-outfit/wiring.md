> Part of **create-outfit**. Open from [SKILL.md](SKILL.md) when adding states, JS, hub keys, or tests.

## Backend wiring checklist

For every new High Noon / Nightfall GameState:

| Piece | Where |
|---|---|
| State constant | `modules/php/States.php` (`HIGH_NOON_NNNNN`, `NIGHTFALL_BEGIN_NNNNN`, …) |
| GameState class | `modules/php/States/<expansion>/State_<name>.php` |
| Hub transition key | `states.inc.php` — **not** a full state body when using GameState classes |
| Actin dispatch | `FrameworkActionsTrait::transitionToChosenNoonAction` |
| Args (if hub state) | `ArgumentsTrait` for choose-action / shared hubs |
| Zombie | `ZombieTrait` case **or** `zombie()` on the GameState class |
| Regression | `tests/regression/<expansion>/_NNNNN_Test.php` |

### State ID convention

- High Noon card step 1: `4` + 5-digit code → `4024012` for `24012`
- Nightfall begin choice: `270` + code → `27024012`
- Actin choose hub: shared `HIGH_NOON_ACTIN_CHOOSE_ACTION` (do not mint per-card)

Do not collide with existing phase constants — `States_Integrity_Test` catches some collisions.

### `states.inc.php` hub keys only

GameState classes own description / possibleactions. Hub states only need a **named** transition into the GameState id:

```php
// HIGH_NOON and HIGH_NOON_ACTIN_CHOOSE_ACTION both need the Actin entry:
"NNNNN" => States::HIGH_NOON_NNNNN,

// NIGHTFALL_BEGIN_EVENTS for deferred Pattern A transitions:
"NNNNN" => States::NIGHTFALL_BEGIN_NNNNN,
```

WHY both High Noon **and** Actin choose list: `transitionToChosenNoonAction` can be reached from the choose state; some flows may also jump from High Noon with the same key. Mirror `_24012`.

Empty transition `""` only when it is the **sole** exit. Card pickers with Back use named `'back'` / `'next'` / `'done'`.

### Actin' choose-action hub (already shared)

Do **not** recreate this per outfit. Reuse:

- `actActin` → `HIGH_NOON_ACTIN_CHOOSE_ACTION`
- `argHighNoonActinChooseAction` / `getAvailableNoonActionPropertiesForPlayer`
- Client: `refreshHighNoonActinChooseActionButtons` in `Setup.js`

New outfits only add: Action availability + `transitionToChosenNoonAction` branch + hub key + card GameState.

## JS expansion layers (required)

7s pattern: `OnEnteringState.<expansion>.js` chained off the master. Doomtown DT2:

```
Utilities → Notifications → Setup → OnEnteringState → OnEnteringState.dt2
→ OnLeavingState → OnLeavingState.dt2 → OnUpdateActionButtons → …
```

| File | Role |
|---|---|
| `modules/js/OnEnteringState.dt2.js` | Enter `highNoonNNNNN` / `nightfallBeginNNNNN` — highlights, stash args |
| `modules/js/OnUpdateActionButtons.dt2.js` | Confirm / reward buttons; enable when selection set |
| `modules/js/OnLeavingState.dt2.js` | Clear highlights / selection flags |
| `modules/js/PlayerActions.js` | `bga.actions.performAction('act…')` helpers used by buttons |

WHY `.dt2` split: keep core High Noon UI thin; card-specific UI lives with the expansion (same as 7s `*.faf.js` / `*.cad.js`).

### Dude-picker shape (Sloane Noon)

1. Args: `actinDudeIds` (list of ints — use `array_values` / sequential map so JSON is an array).
2. Enter: mark selectable; click sets `_actinDudeSelectedId`.
3. Buttons: Confirm → `actSelectActinDude` with `{ dude_id }`; Back → `actBack`.
4. Leave: clear selectable classes + selection.

### Nightfall reward buttons

Args drive which buttons appear (`canGainControl`, `ghostRockAmount`). Each button maps 1:1 to a `#[PossibleAction]` on the GameState.

### Notifications

Reuse existing types when possible (`stash`, `dudeControlChanged`, `message`). New types need a handler in `Notifications.js`. Log card names with inject codes only.

## Regression tests

Per `.cursor/rules/regression-tests.mdc`:

```
tests/regression/<expansion>/_NNNNN_Test.php
php tests/run.php tests/regression/<expansion>/_NNNNN_Test.php
php tests/run.php
```

Cover at minimum:

- Action available / unavailable (booted outfit, dude not in TS, etc.)
- Actin choose args list the Action
- `actHighNoonActinChosen` transitions to the card state key
- Noon resolve: boots, pending stash, Used
- Nightfall: GR path, CP path (`BonusControl`), auto-GR when ModifiedControl > 0
- Pending clear on discard/ace / left TS
- `__wakeup` restores Actions when empty

Use harness hosts from `tests/harness/` (`FrameworkActionsGame`, etc.) — mirror `_24012_Test.php`.

## Journal

Before calling the outfit done: `.cursor/journal/YYYY-MM-DD-NN-<outfit-slug>.md` with WHYs (BonusControl, Actin list, EventTransition key, state ids).
