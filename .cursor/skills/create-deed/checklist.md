> Part of **create-deed**. Run before marking a Deed done.

## When you finish

1. **Text clauses** — each printed clause maps to exactly one pattern (constructor stats / Pattern A / Pattern B). Cost / Control / Production are not a "pattern."
2. **Art check** — Title, Cost, Control, Production, Keywords, Text match the card JPG / catalog; `Code` / `Number` / `Image` match the filename. Watch Cost↔Production OCR swaps. Do not invent "nearby" or "opposing" when Text omits them.
3. **`resetCard()`** after setting Control / Production (syncs Modified*).
4. **Keywords** — Private / Public / Out of Town / Rowdy per [keywords.md](keywords.md); prefer `hasKeyword` over custom parsers.
5. **i18n** — Title, Text, Keywords, Action `Name`, state descriptions, UserException messages, notify logs use `clienttranslate`. Log card names use `getInjectCode()` / `*_inject_code` (not Titles; not in `i18n`).
6. **Controller Noon** — `implements IHasActions` + `ActionTrait` + `Action_NNNNN` in `$this->Actions`. Boot/Pay gated in `isAvailableToPlayer` on a **real legal set**.
6b. **Reacts** (if any) — `IHasReacts` + `React_NNNNN`; not methods on the Deed class.
6c. **Used** — `setUsed($game, true)` + `runEvents` (not bare `$action->Used = true`); Nightfall refresh on `CardAction`. `.cursor/rules/ability-used.mdc`.
7. **`__wakeup`** — skip while pre-production / Studio testing.
8. **Actin' hub** — never short-circuit `actActin`; add `instanceof` in `transitionToChosenNoonAction`.
9. **Street Actin' discovery** — deed Actions must appear via `getInPlayCardsWithActionsForPlayer` → `getAllInPlayDeeds()` (already framework — regression proves it). Do not move streets into `getAllPlayLocations()`.
10. **Hover** — `Deed::getPropertyArray` exposes Actions when `IHasActions` (keep base Deed behavior).
11. **Hub keys** — `"NNNNN"` on `HIGH_NOON` **and** `HIGH_NOON_ACTIN_CHOOSE_ACTION`. Multi-step step 2 is **not** a hub key.
12. **GameState** — under `States/<expansion>/`, unique ids (`4`+code / `5`+code), `zombie()`, named transitions. Grep + `States_Integrity_Test`.
13. **JS** — enter owns highlights; button updates **only** refresh; leave clears; `PlayerActions.js` for new `act*`.
14. **Mid-flow Back** — step 2 clears pending + `nextState('back')` without `Game::actBack()`.
15. **Boot cost** — `EventCardBooted` only for the generic boots log (no duplicate message notify). Flavor messages OK if they are different sentences.
16. **Bounty / Wanted** — `addBountyToDude` / `setBountyOnDude`; `dudeBountyChanged` with full `dude` props; drain Wanted edges before advancing.
17. **Owner vs Controller** — Controller Noon uses `ControllerId`; "own" / "do not own" uses `OwnerId`.
18. **Regression** — `tests/regression/<expansion>/_NNNNN_Test.php` covers happy path, rejection, Actin transition (street discovery), multi-step, Nightfall Used, hover actions, Private seat if keyword; run `php tests/run.php`.
19. **Journal** — `.cursor/journal/YYYY-MM-DD-NN-<slug>.md` with WHYs (nearby-or-not, Boot timing, street Actin', duplicate log).
20. **Pascal Case** — framework Pascal; printed files stay `_NNNNN.php`.
21. **Card-number identifiers** — JS/PHP actions and notifs use `NNNNN`, not titles.

## Quick smoke (manual / table)

- Build / place deed on street; controller sees **Actin'** when legal.
- Actin' → action list → card state → Back returns to list.
- Multi-step: step 1 → step 2; Back from step 2 returns to step 1 (still in Actin'); deed still unbooted until mode Confirm.
- Resolve: one boots log line; Wanted strip / bounty updates; hover shows Used; Nightfall refreshes Used.
- Private deed: foreign dude joining a posse there gains bounty (framework).
- Deed boot/unboot rotates smoothly (location-anchor CSS includes transform).
