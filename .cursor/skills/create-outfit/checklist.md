> Part of **create-outfit**. Run before marking an Outfit done.

## When you finish

1. **Text clauses** — each printed clause maps to exactly one pattern (constructor stats / Pattern A / Pattern B). Stats (`Wealth`, `Production`) are not a "pattern."
2. **Art check** — Title, Gang, Wealth, Production, Text match the card JPG / catalog; `Code` / `Number` / `Image` match the filename (`_NNNNN` ↔ `NNNNN`). Do not invent "opposing" when Text omits it.
3. **`resetCard()`** called after setting Production (syncs `ModifiedProduction`).
4. **`GangCode`** matches faction helpers (`anarchists` / `lawdogs` / `outlaws` / …) used by starter-deck / dude filters.
5. **i18n** — Title, Text, Gang, Action `Name`, state descriptions, UserException messages, notify logs use `clienttranslate`. Log card names use `getInjectCode()` / `*_inject_code` (not Titles; not in `i18n`).
6. **Noon Actions** — `implements IHasActions` + `ActionTrait` + `Action_NNNNN` in `$this->Actions`. Boot/Pay costs gated in `isAvailableToPlayer` on a **real legal set**.
6b. **Reacts** (if any) — `implements IHasReacts` + `ReactTrait` + `reacts/React_NNNNN.php`. Do **not** put React logic on the Outfit class or as `Action_NNNNN`. Any-phase: shared `playerReaction` hub; `getReactDescription` uses `parent::getReactDescription` (`{Title} > React:` / `Play Hand > {Title} > React:`) ([create-deed pattern-react](../create-deed/pattern-react.md)). Client paints with `bga.statusBar.setTitle`, not 7s `updatePageTitle()`. Shootout Hex after-cast may still use Dave's confirm state; that GameState `descriptionMyTurn` still needs the `{Title} > React:` breadcrumb. Trigger payload belongs on `EventTransition::$contextId`, not React composite fields.
6c. **Used** — resolve paths call `setUsed($game, true)` + `runEvents` (not bare `$action->Used = true` when hover must update); Nightfall refresh is on `CardAction`/`CardReact`. `.cursor/rules/ability-used.mdc`.
7. **`__wakeup`** — **skip while pre-production / Studio testing** (no live tables with old serializations). Only add later if a deploy must revive Actions on in-flight BGA games: empty Actions → restore + `updateActionOwnerIds`. Do not add wakeup or wakeup tests by default.
8. **Actin' hub** — never short-circuit `actActin` into the card state; list must appear. Add `instanceof` branch in `transitionToChosenNoonAction`.
9. **Hub keys** — `"NNNNN"` on `HIGH_NOON`, `HIGH_NOON_ACTIN_CHOOSE_ACTION`, and (if Nightfall transition) `NIGHTFALL_BEGIN_EVENTS` in `states.inc.php`. Multi-step step 2 is **not** a hub key — only a GameState transition from step 1.
10. **GameState class** — file under `States/<expansion>/`, constant in `States.php` (grep uniqueness), `zombie()` implemented, named transitions only (no `""` + `'back'` together). Multi-step: `4`+code and `5`+code.
11. **JS** — `OnEnteringState.<expansion>.js` owns highlights; `OnUpdateActionButtons.<expansion>.js` **only** refreshes buttons (do not re-`show*`); `OnLeavingState.<expansion>.js` clears; `PlayerActions.js` for new `act*` helpers.
12. **Multi-select Confirm** — visible with BGA `disabled` until the threshold is met; server still rejects insufficient sets.
13. **Mid-flow Back** — step 2 clears pending and `nextState('back')` without `Game::actBack()`.
14. **Permanent CP** — mutate `BonusControl` only; call `refreshDudeAttachmentBonuses`; notify `dudeControlChanged` with dude props + panel control.
15. **Bounty / Wanted** — mutate `Dude::$Bounty`; notify `dudeBountyChanged` with full `dude` props (framework wanted strip + tippy). Use `ModifiedInfluence` when comparing influence.
16. **Pending / deferred effects** — clear on discard, ace, failed Nightfall gate, and Back; auto-resolve when only one legal choice.
17. **Conditions** — if hover must show pending Dude: stamp Condition on place; Ended on **every** clear path; clear Condition before wiping pending id.
18. **Location / availability** — eligibility uses Deck-synced Location (`getCardObjectFromDb` / in-play helpers); Town Square via `isTownSquareLocation`; filter useless picks server-side (e.g. 0-influence booters).
19. **Regression** — `tests/regression/<expansion>/_NNNNN_Test.php` covers happy path, rejection paths, Actin list, multi-step, Nightfall branches, Conditions, bounty notify, state ids; run `php tests/run.php`. (Skip wakeup coverage unless a wakeup was deliberately added for live-table migration.)
20. **Journal** — `.cursor/journal/YYYY-MM-DD-NN-<slug>.md` with WHYs (BonusControl, Actin list, EventTransition, multi-step Back, state ids, Wanted).
21. **Theme** — weird west only; no 7s pirate names in player-facing strings.
22. **Pascal Case** — framework classes Pascal; printed card files stay `_NNNNN.php` (DeckTrait routing exception documented in SKILL.md).
23. **Card-number identifiers** — JS/PHP actions, notifs, and helpers use `NNNNN`, not titles (`.cursor/rules/card-number-identifiers.mdc`).

## Quick smoke (manual / table)

- Outfit at `Home-{playerId}` after deck pick / setup.
- With a legal Noon target: High Noon shows **Actin'** → action list → card state → Back returns to list.
- Multi-step: step 1 → step 2; Back from step 2 returns to step 1 (still in Actin'); Confirm stays visible but disabled until legal.
- After Noon Boot (Sloane-shaped): outfit + dude booted; pending / Condition survives until Nightfall; hover shows the stamp.
- Nightfall: choice or auto-GR; CP path bumps panel Control; GR path updates Stash animation from outfit when `outfit_id` passed.
- Bounty path: Wanted strip appears on the Dude with GR value **on** the rock; tippy shows Wanted/Bounty.
