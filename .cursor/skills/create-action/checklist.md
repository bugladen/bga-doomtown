> Part of **create-action**. Run before marking an Action card done.

## When you finish

1. **Card type** — stub `extends Action`; `TypeCode` action; Code/Number/Image/Cost/Suit/Rank match art.
2. **Shape** — Noon Job → [pattern-job.md](pattern-job.md) + [pattern-hand.md](pattern-hand.md); no parallel Play-Action hub.
3. **`HandAction`** — availability: not Used, in hand, OwnerId, stash ≥ `getTotalGhostRockCost($game)` (override when ability prints extra `Pay N Ghost Rock`), leaders (if Job), legal marks/targets.
4. **`isJob()` / `RequiresLeaderSelected` / timing flags** — Jobs true (branch to chooseLeader); non-Job hand Noon Actions set `RequiresLeaderSelected = false` and enter target GameState directly from `HIGH_NOON_ACTIN_CHOOSE_ACTION` (no `actBack()` since already paid/discarded; `findAction()` reads `JOB_CARD_ID`/`JOB_ACTION_ID`). Hand Noon **callouts** reuse `CALL_OUT_*` + `announceCallOutIssued`; spawned-token callers (`_24238`) stay no-leader; "one of your dudes calls out" still needs that dude as leader. Hand Shootout Actions set `isShootoutAction() => true`, route via `transitionToChosenShootoutAction()` into `State_shootoutNNNNN` (`actBack()` allowed before commit/discard, white hand highlight, `advanceShootoutPlaysAfterPlay()`, shootout-end cleanup in `clearShootoutState()`, `Dude::$ShootoutBullets` for shootout bullet modifiers, and `markDudeStudUntilShootoutEnd()` when the text says become a stud). "Your dude" means a dude you control in your posse; include booted own-posse dudes unless the card boots them. Hand Cheatin' Resolutions set `isResolutionAction()` + `isCheatinResolutionAction()`, use `beginResolution($game, $mode)`, mark `markCheatinResolutionUsedAgainst`, and restore active player to caster if opponent chose. Hand Resolutions that are **not** Cheatin' set `isResolutionAction()` only, route via `transitionToChosenResolutionAction()` → `nextState('NNNNN')`, keep `actBack()` before confirm/discard, and stay off the Gamblin' scanner. If the opponent must choose, open a second GameState after confirm, restore the caster, then `advanceShootoutResolutionAfterPlay()`.
4b. **Card-effect callout** (if printed) — opposing mark; home legal; booted mark legal. `'callOutAccept' => SHOOTOUT_BEGIN`. If the mark may refuse, also `'callOutRespond'`. Printed "cannot refuse" skips respond even when unbooted/at home. Gunslinger at Noon: `spawnGunslingerTokenAtLocation`, not the shootout/job spawners. Post-pay zombie must not call `isAvailableToPlayer`.
5. **Pay** — Noon hand Actions: atomic via `payAndTriggerInHandAction`; no pay GameState; Confirm labels GR when Cost > 0. Hand Shootout / Resolution: deduct stash on confirm, not on hub click.
6. **World / Used** — Noon: `addCardToWorld` then `setUsed` on the World Action; `EventActionTriggered` → card `handleEvent` → `EventTransition('NNNNN')`. Hand Shootout / Resolution: same World/`setUsed` on confirm; no Noon `EventTransition`.
7. **Mark + pre-job** — printed order; eligible-set before DB load; then `beginJobAfterMarkEffects` (or equivalent).
8. **JobTrait** — do not fork posse form/oppose/resolve; fire `EventDudeJoinedPosse` with `context: 'job'` on joins.
8b. **Shootout ability on opposing dude** (if the card is or prints a Shootout ability) — filter candidates through `ShootoutTrait::canOpposingShootoutAbilityAffectDude()` (Hiding in the Shadows `_24226`). Noon Actions that create Conditions do not need the filter; only Shootout abilities do. **Resolution** abilities also skip the filter (ruling 2026-12-23) — add a regression that a protected opposing dude stays legal. `.cursor/rules/opposing-keyword.mdc`.
9. **Leader form UX** — Join always visible (disabled until pick); skip empty windows; no `(n/4)`; Next vs Done labels.
10. **Opposition / shootout** — unopposed → success; opposed → Shootout Plays with posses filled; panel **Job Shootout** + `jobCard` Tippy; public location labels.
11. **Success text** — card `resolveJobSuccess`; framework sends leader posse home booted; then `finishJobAfterSuccessEffects`.
12. **Discard** — Noon: `discardPlayedHandAction` at pay+announce (not resolve). Hand Shootout / Resolution: discard on confirm. **White hand-card highlight** (`--dt-select-context`) while choices are made before the discard.
12b. **Status bars** — Job / Noon GameState titles stay `Title: ${you}…`. Do **not** rewrite them as React breadcrumbs (`{Title} > React:`). Mugging `_24216` is a Noon Job, not a React.
13. **Used** — `setUsed(true)` at pay/trigger; Nightfall refresh via `CardAction` if the card somehow stayed in play — hand discards normally. After discard, Used is cleared; regression asserts `actionUsed` `[true, false]`. `.cursor/rules/ability-used.mdc`.
14. **State ids** — unique; integrity test green. `.cursor/rules/unique-state-ids.mdc`.
15. **i18n / inject** — `clienttranslate` / `_()`; log names via `getInjectCode`.
16. **No `__wakeup`** unless live-table migration is explicitly required.
17. **Regression** — `_NNNNN_Test.php`: Actin' lists hand Action; reject no-mark/no-leader/unaffordable; unopposed success; discard on announce; opposed job client args if relevant. Callout cards: opposing/home mark, cannot-refuse or respond hop, shootout seed, token removal if a Gunslinger entered. Hand Shootout Actions: listed by `getAvailableShootoutActionsForPlayer` (not Actin'); panel target lists; discard on confirm; shootout-end cleanup of `ShootoutBullets` / Stud-until-end; protected opposing dude excluded. Dual-pick no-boot (`_24231`): booted own dude still legal; Deputy (printed and granted) becomes Stud. Hand Resolution (not Cheatin', `_24257`): listed by `getAvailableResolutionActionsForPlayer` only; Back leaves the card in hand; Boot cost excludes booted / token / Draw dudes; opponent ace is strictly lower bullets; Hiding does not block; empty posse after ace ends the shootout. `php tests/run.php`.
18. **Journal** — WHYs (Actin' merge, EventTransition, discard timing, UX decisions).
19. **Card-number identifiers** — actions/notifs/states use `NNNNN`, not titles.
20. **Pascal Case** — framework Pascal; printed file stays `_NNNNN.php`.

## Quick smoke (manual / table)

- Actin' shows the hand Action with cost badge when legal; hidden when no mark/leader or too expensive.
- Leader → Confirm → mark UI; Action still in hand, Used on hover.
- Boot attachments (if any) → job form; empty windows skip; Join Posse visible disabled then enables.
- Unopposed → success effects → Action in discard → High Noon continues.
- Opposed → panel title Job Shootout; subtitle Tippy shows the Action card; location is “Alice's home” style, not “an opponent's home”.
- Fail shootout → Action discarded; no success text.
- Noon callout Action (`_24238`): Actin' shows Cost 2 when an opposing wanted dude exists; pick mark; Gunslinger appears at that location; mark cannot refuse; shootout starts; token leaves after the shootout.
- Hand Shootout Action (`_24231`): during Shootout Plays, pick your posse dude (booted is legal) and an opposing posse dude; your dude gets +1; a Deputy becomes Stud; opposing dude gets −2; bullets/Stud restore when the shootout ends.
- Hand Resolution (`_24257`): during Shootout Resolution, pick an unbooted non-token stud in this posse; Back returns to the Resolution hub with the card still in hand; confirm boots the stud; opponent aces a posse dude with lower bullets.
