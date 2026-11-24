> Part of **create-outfit**. Run before marking an Outfit done.

## When you finish

1. **Text clauses** — each printed clause maps to exactly one pattern (constructor stats / Pattern A / Pattern B). Stats (`Wealth`, `Production`) are not a "pattern."
2. **Art check** — Title, Gang, Wealth, Production, Text match the card JPG / catalog; `Code` / `Number` / `Image` match the filename (`_NNNNN` ↔ `NNNNN`).
3. **`resetCard()`** called after setting Production (syncs `ModifiedProduction`).
4. **`GangCode`** matches faction helpers (`anarchists` / `lawdogs` / `outlaws` / …) used by starter-deck / dude filters.
5. **i18n** — Title, Text, Gang, Action `Name`, state descriptions, UserException messages, notify logs use `clienttranslate`. Log card names use `getInjectCode()` / `*_inject_code` (not Titles; not in `i18n`).
6. **Noon Actions** — `implements IHasActions` + `ActionTrait` + `Action_NNNNN` in `$this->Actions`. Boot/Pay costs gated in `isAvailableToPlayer`.
7. **`__wakeup`** — if the outfit gained Actions after games may already be serialized, restore empty Actions + `updateActionOwnerIds`.
8. **Actin' hub** — never short-circuit `actActin` into the card state; list must appear. Add `instanceof` branch in `transitionToChosenNoonAction`.
9. **Hub keys** — `"NNNNN"` on `HIGH_NOON`, `HIGH_NOON_ACTIN_CHOOSE_ACTION`, and (if Nightfall transition) `NIGHTFALL_BEGIN_EVENTS` in `states.inc.php`.
10. **GameState class** — file under `States/<expansion>/`, constant in `States.php`, `zombie()` implemented, named transitions only (no `""` + `'back'` together).
11. **JS** — `OnEnteringState.<expansion>.js`, `OnUpdateActionButtons.<expansion>.js`, `OnLeavingState.<expansion>.js` for every new state name; `PlayerActions.js` for new `act*` helpers.
12. **Permanent CP** — mutate `BonusControl` only; call `refreshDudeAttachmentBonuses`; notify `dudeControlChanged` with dude props + panel control.
13. **Pending / deferred effects** — clear on discard, ace, and failed Nightfall gate; auto-resolve when only one legal choice.
14. **Location / availability** — eligibility uses Deck-synced Location (`getCardObjectFromDb` / in-play helpers); Town Square via `isTownSquareLocation`.
15. **Regression** — `tests/regression/<expansion>/_NNNNN_Test.php` covers happy path, rejection paths, Actin list, Nightfall branches, wakeup; run `php tests/run.php`.
16. **Journal** — `.cursor/journal/YYYY-MM-DD-NN-<slug>.md` with WHYs (BonusControl, Actin list, EventTransition, state ids).
17. **Theme** — weird west only; no 7s pirate names in player-facing strings.
18. **Pascal Case** — framework classes Pascal; printed card files stay `_NNNNN.php` (DeckTrait routing exception documented in SKILL.md).

## Quick smoke (manual / table)

- Outfit at `Home-{playerId}` after deck pick / setup.
- With a legal Noon target: High Noon shows **Actin'** → action list → card state → Back returns to list.
- After Noon Boot (Sloane-shaped): outfit + dude booted; pending survives until Nightfall.
- Nightfall: choice or auto-GR; CP path bumps panel Control; GR path updates Stash animation from outfit when `outfit_id` passed.
