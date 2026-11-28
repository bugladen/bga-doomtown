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

- High Noon card step 1: `4` + 5-digit code → `4024012` for `24012`, `4024009` for `24009`
- High Noon card step 2 (multi-step Actin'): `5` + 5-digit code → `5024009` for Law Dogs booters
- Nightfall begin choice: `270` + code → `27024012`
- Actin choose hub: shared `HIGH_NOON_ACTIN_CHOOSE_ACTION` (do not mint per-card)

Do not collide with existing phase constants — grep `States.php` for the literal **and** run `States_Integrity_Test` (see `.cursor/rules/unique-state-ids.mdc`).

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

### Dude-picker shape (Sloane Noon — single select)

1. Args: `actinDudeIds` (list of ints — use `array_values` / sequential map so JSON is an array).
2. Enter (`OnEnteringState.dt2`): mark selectable; click sets `_actinDudeSelectedId`.
3. Buttons (`OnUpdateActionButtons.dt2`): Confirm → `actSelectActinDude` with `{ dude_id }`; Back → `actBack`.
4. Leave: clear selectable classes + selection.

### Multi-step / multi-select shape (Law Dogs — `_24009`)

1. Step 1: same single-select as Sloane (`actinDudeIds` → stash `TargetDudeId` → `nextState('boot')`).
2. Step 2 args: `targetDudeId`, `targetInfluence`, `booterIds`, `booterInfluence` map (string keys for JSON object).
3. Enter: multi-toggle `_lawDogsSelectedBooterIds`; optional reminder class on the **target** (different color from selected booters — do not reuse `dt-actin-selected` for the mark).
4. Confirm: **always visible**; add BGA `disabled` until `sum(selected influence) > targetInfluence`. WHY visible-but-disabled vs hide: player sees the next step and that more picks are required.
5. Submit: `dude_ids` comma-separated string (same as upkeep discard / flee).
6. Back from step 2: `actBack` on the GameState clears pending and `nextState('back')` → step 1 — **not** `Game::actBack()`.

### JS pitfall: do not re-`show*` from button updates

```js
// onUpdateActionButtons.dt2 — refresh buttons ONLY
case 'highNoon24009Boot':
    this.refreshHighNoon24009BootButtons();
    break;

// onEnteringState.dt2 — owns highlights / selection init
case 'highNoon24009Boot':
    this.showHighNoon24009Boot(stateArgs);
    break;
```

WHY: calling `show*` from `onUpdateActionButtons` rebuilds listeners and **wipes** multi-select / single-select every time Confirm is painted. Enter handlers own setup; button handlers only add/enable/disable.

### Nightfall reward buttons

Args drive which buttons appear (`canGainControl`, `ghostRockAmount`). Each button maps 1:1 to a `#[PossibleAction]` on the GameState.

### Notifications

Reuse existing types when possible (`stash`, `dudeControlChanged`, `dudeBountyChanged`, `message`). New types need a handler in `Notifications.js`. Log card names with inject codes only.

`dudeBountyChanged` must pass full `dude` props; client calls `updateDudeInPlayStats` so the Wanted strip repaints (do not only mutate `cardProperties.bounty`).

### Wanted / bounty visual (framework — reuse, do not reinvent)

Rulebook: bounty > 0 ⇒ Wanted. Board overlay already exists:

| Piece | Where |
|---|---|
| Base strip | `img/tokens/wanted_base.png` (WANTED left, empty parchment right) |
| HTML | `Utilities.createDudeWantedBadgeHtml` — shown when `bounty > 0` |
| GR + value | `.dt-card-wanted-gr` — Ghost Rock icon with the **digit centered on the rock** (same idiom as `.dt-card-upkeep` / `.ghostrock-counter`; white text + dark shadow because the rock is dark) |
| Paint / refresh | `createCardHtml`, `paintDudeStatBadges`, shootout art in `Setup.js` |
| Hover | Dude tippy row `Wanted` / `Bounty: N` when bounty > 0 |
| CSS | `doomtown.css` (`.dt-card-wanted`, shootout + mobile overrides) |

Outfit Actions that add bounty only need the PHP mutate + `dudeBountyChanged` notify — do not duplicate badge HTML per card.

## Regression tests

Per `.cursor/rules/regression-tests.mdc`:

```
tests/regression/<expansion>/_NNNNN_Test.php
php tests/run.php tests/regression/<expansion>/_NNNNN_Test.php
php tests/run.php
```

Cover at minimum:

- Action available / unavailable (booted outfit, no legal set, etc.)
- Actin choose args list the Action
- `actHighNoonActinChosen` transitions to the card state key
- Noon resolve: boots, pending stash, Used
- Multi-step: step-1 stashes pending + `boot` transition; step-2 rejects insufficient influence / empty set
- Nightfall (if any): GR path, CP path (`BonusControl`), auto-GR when ModifiedControl > 0
- Pending clear on discard/ace / left TS / Back
- Conditions Started on Noon / Ended on every clear path (if used)
- Bounty path: `dudeBountyChanged` args include `dude.bounty`
- State id uniqueness for new constants (`4024…` / `5024…` / `270…`)
- Skip `__wakeup` / wakeup tests unless deliberately adding live-table migration

Use harness hosts from `tests/harness/` (`FrameworkActionsGame`, etc.) — mirror `_24012_Test.php` / `_24009_Test.php`.

## Journal

Before calling the outfit done: `.cursor/journal/YYYY-MM-DD-NN-<outfit-slug>.md` with WHYs (BonusControl, Actin list, EventTransition key, multi-step Back, state ids, Wanted visual).
