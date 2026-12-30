> Part of **create-dude**. Open from [SKILL.md](SKILL.md) when adding events, helpers, JS notifs, or tests.

## Posse-join event pipeline

```
ShootoutTrait (setPosseIds)
  → fireDudeJoinedPosse(dudeId, playerId, side, context='shootout')
  → EventFactory::createDudeJoinedPosseEvent
  → World::queueEvent → runEvents(true)
  → Card::handleEvent on in-world cards
```

| Piece | Path |
|---|---|
| Constant | `modules/php/world/Events.php` → `DudeJoinedPosse` |
| Event class | `modules/php/world/events/EventDudeJoinedPosse.php` |
| Factory | `EventFactory::createDudeJoinedPosseEvent` |
| Fire helper | `ShootoutTrait::fireDudeJoinedPosse` |
| Auto-join | `stShootoutBegin` (leader, then mark — sequential so a hop after the leader does not skip the mark) |
| Voluntary join | `actJoinPosse` (after posse list + `posseJoined` notif) |
| Ability join | `joinDudeToPosseByAbility` (event only; Pinto / La Quema hop after `setUsed`) |
| Gunslinger token | `spawnGunslingerTokenInPosse` / `spawnGunslingerTokenInJobLeaderPosse` (event; no 24093 hop today) |

**Job posse formation (live):** `JobTrait` calls the same helper with `context: 'job'` (`beginJobAfterMarkEffects` leader, `joinLeaderJobPosse` → `leader`, `joinMarkJobPosse` → `mark` = opposing posse). Mahogany ignores `context`; Jacqueline gates on `side === 'mark'`. Removing a Dude from a forming job posse is `actLeaveJobPosse` — no event fires, so join-granted state needs an explicit undo there ([pattern-a.md](pattern-a.md) § Jacqueline).

**Ability joins:** `joinDudeToPosseByAbility` (Pinto `_24163`, La Quema `_24145`) fires the same event. After the play is Used, hop if a join-choice offer is pending (`RESUME_24093_SHOOTOUT_PLAYS`). Do not hop inside the helper.

**After every join drain:** if a pay-or-discard offer is pending, `openPending24093Window($resume)` **before** `openPendingReactWindow`. Call-out begin is split so a hop after the leader join still fires the mark join on resume.

### Adding a *new* trigger event

1. `Events.php` constant + `world/events/Event*.php` fields.
2. `EventFactory::create…` (+ `EventFactory_Test` case).
3. Fire from **every** rules site that matches the printed trigger (grep for the mutating code).
4. Prefer `runEventHubAfterCards = false` when the card owns the effect; hub-after only when EventHub must mutate board after cards react.
5. Journal WHY the event exists (shared triggers beat one-off branches).

## Hex-cast React pipeline (Dave `_24086` / `React_24086`)

**File layout:** `IHasReacts` + `ReactTrait` on `_24086`; logic in `modules/php/cards/dt2/reacts/React_24086.php`. State / tests call `$react->resolveConfirm` / `resolveDecline` — not methods on the Dude.

```
Spell Action::finishCast (effects + Used)
  → ShootoutTrait::finishShootoutHexCast(...)
  → EventFactory::createHexCastResolvedEvent
  → World::queueEvent → runEvents(true)
  → React_24086::handleEvent may set SHOOTOUT_HEX_CAST_REACT_* globals
  → nextState('NNNNN') OR advanceShootoutPlaysAfterPlay($ended)
```

| Piece | Path |
|---|---|
| Constant | `Events.php` → `HexCastResolved` |
| Event class | `world/events/EventHexCastResolved.php` (`playerId`, `dudeId`, `hexId`, `success`, `margin`) |
| Factory | `EventFactory::createHexCastResolvedEvent` |
| Fire helper | `ShootoutTrait::finishShootoutHexCast` |
| Fire site today | `Action_24181::finishCast` (every future Shootout Hex finishCast must call the helper) |
| Pending globals | `SHOOTOUT_HEX_CAST_REACT_DUDE_ID`, `SHOOTOUT_HEX_CAST_REACT_HEX_ID` |
| Round Draw flag | `SHOOTOUT_ALL_DRAW_ROUND` → `getEffectiveBulletType` |
| React class | `cards/dt2/reacts/React_24086.php` (`IHasReacts` on `_24086`) |
| Card GameState | `States/dt2/State_shootout24086.php` (`4024086`); Hex states need `'24086'` transition |
| JS | `.dt2` enter / leave / buttons: Discard Hex + Decline (not Back) |
| Clear flag | Chamber next round + `clearShootoutState`; re-notify panel |

**Coupled Hex tests:** if the Hex suite hosts on a React Dude (Soul Blast uses Dave), decline the React before asserting `['next']`, or assert `['24086']` then resolve.

## Casualty-ace remaining reduction (`_24042`)

Printed "when you ace … to cover casualties, reduce remaining by N" — **not** an event listener. Hook into Take Your Lumps cover math so legality ("suffer all you can") sees the bonus before the click. Full WHY + test matrix: [pattern-a.md](pattern-a.md) § Casualty-ace.

| Piece | Where |
|---|---|
| Dude hook | `Dude::getCasualtyAceRemainingReduction()` default 0; card override returns N |
| Coverage model | `getCasualtyCoverageModel` → each entry `aceBonus` |
| Max / modes | `maxCasualtyCoverage` / `getCasualtyAllowedModes` — base ace exact; bonus may partial-fill |
| Apply | `applyShootoutCasualty` mode `ace` — subtract base, then `max(0, remaining - bonus)`; leftover-reduce `message` notify only when leftover shrank |
| Scope | Take Your Lumps ace **only** — not Soul Blast / Job / other ability aces |
| Excess | Gate on **base** cover only (cannot ace for 1 just because bonus exists) |
| Keyword | Abomination (if present) is targeting-only — not the casualty rule |

**Do not:** `EventDudeAced` handleEvent for this text; hardcode a card id in ShootoutTrait; treat `2+bonus` as a single fixed leave option that must fit the limit entirely.

## Deck mill helper

`DeckTrait::discardTopCardsFromPlayerDeck(int $playerId, int $count): array`

Client: `Notifications.js` → `notif_cardDiscardedFromDeck` updates discard chrome; deck size via existing `playerDeckCount`.

## Regression layout

| Path | Role |
|---|---|
| `tests/regression/<expansion>/_NNNNN_Test.php` | Card behavior (join → mill, join → pay/discard choice, Hex-cast React, wrong dude, auto-join, actJoin) |
| `tests/regression/framework/EventFactory_Test.php` | New factory methods |
| `tests/regression/framework/DeckTrait_Draw_Test.php` | Mill / reshuffle helpers |
| `tests/regression/framework/Card_Base_Test.php` | Keyword rating / `inPlayValue` when changing Dude/Card |

Harness: `FrameworkActionsGame` + `world->addCardToWorld` for event delivery; seed deck with `createCardInLocation` into `Deck-{id}`. Mirror new `Game::` shootout globals on `FakeGame`. Pay-or-discard tests must seed stash (`seedPlayers` starts at 0 GR).

Run:

```
php tests/run.php tests/regression/dt2/_NNNNN_Test.php
php tests/run.php
```

## Pattern B wiring

When a Dude gains Noon Actions, follow [`../create-outfit/wiring.md`](../create-outfit/wiring.md) (states, Actin hub, `.dt2` JS). Shootout Hex/Miracle/Spirit casts live on **Spells** — see [`../create-spell/wiring.md`](../create-spell/wiring.md). Post-cast Dude Reacts: Pattern A + `React_NNNNN` + section above (not Pattern B / not on the Dude class).

### Card-effect Noon call-out & shootout-reveal `EventCheatinHand` (`_24077` Bass Reeves)

| Piece | Where |
|---|---|
| Call-out globals | `Game::CALL_OUT_LEADER_ID`, `CALL_OUT_MARK_ID`, `CALL_OUT_MOVE_LEADER_SOURCE_ID` (+ `FakeGame` mirror) |
| Announce helper | `ShootoutTrait::announceCallOutIssued($leader, $mark, $playerId)` — emits `callOutIssued` + booted-mark log |
| Card state transitions | `'callOutRespond' => States::HIGH_NOON_CALL_OUT_RESPOND`, `'callOutAccept' => States::SHOOTOUT_BEGIN` (plus `'back'`, `'next'`, `'done'`) |
| Deferred adjacent move | `stShootoutBegin` calls `applyCardEffectCallOutLeaderMove($leader, $mark)` (boots + `moveCard` + `moveDude` + `refreshDeedControlAfterMove`) and reloads `$leader` before posse seeding; `clearCallOutStaging()` resets the flag on refuse/end |
| Multi-mode JS | `showHighNoon24077` highlights `actinDudeIds` (union) and stores `_24077CallOutIds` / `_24077BootIds`; `refreshHighNoon24077Buttons` shows only legal mode button(s) → `actConfirm24077(dudeId, mode)` |
| Reveal cheatin' event | `ShootoutTrait::stShootoutReveal()` queues `EventFactory::createCheatinHandEvent($revealedPlayerId, …)` per cheatin' hand **after** `clearShootoutHandRankMods()` and `clearShootoutCheatinResolutions()`, then `runEvents(true)`, then always `'traits'` → `CHEATIN_REVEAL_TRAITS_CHECK`. `$revealedPlayerId` is the cheater, not the Dude's controller. |
| Hand-rank raise | `raiseShootoutHandRank($playerId, $delta, $sourceCardId)` — hub `shootoutHandRankChanged`. Tommy `_24067`: `$delta` 1 or 2 from the controller's legality **after** opponent-trigger gates. |

### Posse-join pay-or-discard (`_24093` Ramiro Mendoza)

| Piece | Where |
|---|---|
| Event | Same `EventDudeJoinedPosse` as Mahogany / Jacqueline |
| Enqueue | `_24093::handleEvent` → `queueJoinPossePay24093` when stash can pay; 0 GR → `resolveDiscard` immediately |
| Hop | `openPending24093Window($resume)` after **every** join fire site, before Reacts |
| Choice state | `State_24093` (`4024093`) `actPay24093` / `actDiscard24093`; `'resume'` → `5024093` |
| Resume | `st24093Resume` continues begin / form / job / plays from `JOIN_POSSE_24093_RESUME` |
| Pay | `removeGhostRockFromPlayerStash` |
| Discard | `removeDudeFromShootoutPosseIfPresent` + `removeDudeFromJobPosseIfPresent`, then `discardDudeFromPlayByEffect` |
| Empty posse | `endShootoutIfAnyPosseEmpty` — resume hubs `'shootoutEnd'`; do not open Choose Shooters |
| Job leader gone | `continueJobBeginAfterLeaderJoin` → `failJobAndAdvance` |
| Globals | `JOIN_POSSE_PAY_24093`, `JOIN_POSSE_24093_RESUME` (+ `FakeGame` mirror); cleared in `clearShootoutState` |
| JS | `joinPosse24093`: `showJoinPosse24093` / `refreshJoinPosse24093Buttons` / `onPay24093` / `onDiscard24093`. Pay only when `canPay`. Highlight the panel node in a shootout; board seat during job form. |

### Optional cheatin'-reveal trait (`_24066` Philip Swinford)

| Piece | Where |
|---|---|
| Event | Same `EventCheatinHand` as Bass / Gamblin' Lowball |
| Lowball legality | `finishGamblinResolution` snapshots `GAMBLIN_HAND_LEGAL` **before** discarding Lowball hands; saves `GAMBLIN_TRAIT_DEALER` before the new Dealer |
| Queue | `queueCheatinRevealTraitOffer` / `sortCheatinRevealTraitQueue` / `peek` / `pop` |
| After Gamblin' events | `GAMBLIN_RESOLUTION_EVENTS` `endOfEvents` → check `128` (was Cheatin' Resolution check) |
| After shootout reveal | `stShootoutReveal` → `'traits'` → check `128` → empty queue resumes `SHOOTOUT_RESOLUTION_CHECK` |
| Choice state | `State_24066` (`4024066`) `actConfirm24066(discardCardId)` / `actDecline24066`; `'next'` back to `128` |
| JS | `showCheatinReveal24066`: acting player only — `setPlayHandBlurred(false)`, `startingHand` single select; opponent returns immediately |
| Globals | `CHEATIN_REVEAL_TRAIT_QUEUE`, `CHEATIN_REVEAL_TRAIT_CONTEXT`, `GAMBLIN_HAND_LEGAL`, `GAMBLIN_TRAIT_DEALER` (+ `FakeGame` mirror) |

### Noon deed-target Actin' (`_24079` Ike)

| Piece | Where |
|---|---|
| Availability | Unbooted dude + `getAllInPlayDeeds() !== []` |
| Args | `actinDeedIds` (+ `dudeId` for chrome if useful) |
| State | `State_highNoon24079` — `actSelectActinDeed(int $deed_id)` / `actBack` |
| Hub | `transitionToChosenNoonAction` → `'24079'`; `states.inc.php` HIGH_NOON + ACTIN_CHOOSE |
| JS enter | `showHighNoon24079` → highlight `#card-{id}` with `dt-actin-deed-selectable` |
| JS buttons | Confirm only when selected → `actSelectActinDeed`; Back → `actBack` |
| Resolve | Boot via `EventCardBooted` → `addCardToWorld` → `setUsed` → place Condition → `applyDeedControlCheck` → `advanceHighNoonAfterPlay` |

### Temporary Conditions + board icons

| Piece | Habit |
|---|---|
| Constant | `Game::ROWDY_CONDITION = 'Rowdy'` (+ `FakeGame` + `Game.js` mirror) |
| Place / clear | `Action_NNNNN::place…` / `clear…` — DB + World + empty-log Started/Ended notifs |
| Hover | props `conditions` → Tippy `appendConditionsRow` |
| Board | `createDeedRowdyBadgeHtml` / `updateDeedRowdyBadge` on createCard + Started/Ended |
| Expiry | `EventHub` case `EventProductionPhaseEnd` → sweep helpers (not Dude-local `handleEvent`) |
| Control | `isDeedRowdy` in `resolveDeedControllerId` path; recheck after place/clear |

Sloane `_24012` remains the hover-only Condition exemplar (no board token). Ike `_24079` is the exemplar when the stamp must be visible on the board.

### Resolution Actions (first: `_24085`)

| Piece | Where |
|---|---|
| `CardAction::isResolutionAction()` | Return true; Noon Actin scanner skips these |
| Hub | `shootoutResolution` — `actShootoutResolutionChosen` + `actions` args |
| Transition | `states.inc.php` key `"NNNNN"` → `States::SHOOTOUT_RESOLUTION_NNNNN` |
| Dispatch | `FrameworkActionsTrait::transitionToChosenResolutionAction` |
| Advance | `advanceShootoutResolutionAfterPlay` (clears pass streak) |
| Hand rank | `raiseShootoutHandRank` + `evaluateGamblingHandWithMods` in compare |

### Shootout Plays Actions (first spell: `_24181`; confirm-only Dude: `_24094`; Shootout Repeat + bullets: `_24071`; opposing-wanted −bullets pick: `_24076`)

| Piece | Where |
|---|---|
| `CardAction::isShootoutAction()` | Return true; Noon + Resolution scanners skip |
| `Repeat` / once-per-shootout | Override `CardAction::isRepeat()` (+ `isOncePerShootout()`); resolve via `$action->markResolvedAbilityUsed($game)`. Spend lives in `Game::SHOOTOUT_REPEAT_SPENT` (+ `FakeGame` mirror), cleared by `ShootoutTrait::clearShootoutRepeatSpent()` inside `clearShootoutState()` (resets `Used` + emits `actionUsed` `used: false`) |
| Shootout bullets | `LocationTrait::addShootoutBulletsToDude($dude, $amount, $sourceId)` (`Dude::$ShootoutBullets`, auto-cleared by `clearAllShootoutBullets()`). Refresh drains `EventCardBulletsChanged`; EventHub sends `dudeBulletsChanged` with full `dude` props. Caller logs with a `message` notify and does not emit a second `dudeBulletsChanged`. |
| Hub | `shootoutPlays` — `actShootoutPlayChosen` + `actions` args |
| Dispatch | `transitionToChosenShootoutAction` (`instanceof` branch + `"NNNNN"` in `states.inc.php`) |
| Advance | `advanceShootoutPlaysAfterPlay` (empty posse → end, no flee) |
| Full cast / skill test | [`../create-spell/`](../create-spell/SKILL.md) |
| Dude pick UI | Overlay posse only — `.cursor/rules/shootout-panel-select.mdc`; mirror `applyShootout24181Highlights` |
| Confirm-only Dude (no pick) | `_24094` / `_24071` — Confirm/Back only; no board actin seats; Stud via `markDudeStudUntilShootoutEnd`; gate prerequisites at use; `buildWorld` + `addCardToWorld` before `setUsed` / `markResolvedAbilityUsed` |
| Opposing-wanted −bullets pick | `_24076` — `opposingDudeIds` from `getOpposingTargetIds` (posse + `Bounty > 0` + protection); `showShootout24076` reuses `applyShootout24181Highlights`; Confirm after select → `actConfirm24076(dude_id)`; `addShootoutBulletsToDude($target, -3)`; no Boot gate |
| State id | `States::SHOOTOUT_NNNNN` = `402NNNN` pattern (`4024094`, `4024071`, `4024076`); uniqueness checklist + integrity test |

### Per-dude bullets-for-control board reminder (`_24094`)

Location-gated UI for "this Dude contests deed control with bullets" — **not** a Condition, **not** deed Rowdy. Rules still live in `contributesBulletsToDeedControl` + contest totals ([pattern-a.md](pattern-a.md) § Rattler).

| Piece | Where |
|---|---|
| Props | `Dude::getPropertyArray` → `contributesBulletsToDeedControl` |
| Client gate | `Utilities.isDudeUsingBulletsForDeedControl` = flag && `/^Deed-\d+$/` |
| Reminder token | `createDudeBulletsForControlBadgeHtml` → `.dt-card-bullets-for-control` (reuses `rowdy.png`; distinct title) |
| Influence chip | `createDudeInfluenceBadgeHtml` — digit = `modifiedBullets` while active; class `dt-card-influence-uses-bullets`; real ModifiedInfluence unchanged |
| Move choke | `DeckTrait::moveCard` → `LocationTrait::notifyDudeBulletsForControlIfChanged` (edge-only; skip leave-play) |
| Notif | Empty-log `dudeBulletsForControlChanged` + full `dude` props → `notif_dudeBulletsForControlChanged` → `updateDudeInPlayStats` |
| After place | `notif_moveDude` always repaints stats from final props (activate notif can race mid-flight) |
| CSS | `.dt-card-bullets-for-control` / `.dt-card-influence-uses-bullets` in `doomtown.css` |
| Register | Add notif name to Notifications.js `notifs` list |

### Attachment-keyed While (`_24070` Erik)

Continuous "While this Dude has [goods trait]" — **not** a shootout-only Stud and **not** a panel-only badge change.

| Piece | Where |
|---|---|
| Influence While | `Dude::getAbilityInfluenceBonus(Game $game)` scans `getGoodsAttachedToDude`; folded in `refreshDudeAttachmentBonuses` |
| Stud/Draw While | `Dude::getAbilityShooterOverride(Game $game)` → `'Stud'` / `'Draw'` / `null`; `getDudeAttachmentBulletType` applies it **after** goods Stud/Draw |
| Board / hover | `Dude::getPropertyArray` already ships `shooter` from `getDudeAttachmentBulletType` — board seats **do** update (same as revolver `_24156`) |
| Attach / trade | `attachGoodsToDude` / `moveAttachedGoodsToDude` already refresh; attach/trade notifs already carry `dude` props |
| Discard | EventHub `handleCardDiscardedFromPlay` refreshes a still-in-play host and adds `dude` / influence / control to the notif; client `notif_cardDiscardedFromPlay` calls `updateDudeInPlayStats(..., { pulseChanged: true })` |
| World RAM | `buildWorld()` skips `Dude-{id}` — `addCardToWorld` the goods (and host) before queueing discard, or the hub no-ops |
| Shootout | `getEffectiveBulletType` reads `getDudeAttachmentBulletType` after Dave all-Draw / Jacqueline Stud-until-end. Continuous board Stud still loses to all-Draw for the round |
| Studio | `debug_DiscardAttachedGoods(goodsId)` discards via the same hub path |

**Do not:** rewrite printed `Shooter`; use `SHOOTOUT_STUD_UNTIL_END` for a goods While; count attached spells as Mystical goods; refresh the host from `moveCard` (stale caller object).

### Shootout bullet-type changes (panel reminder — `_24086` / per-dude `_24094` / `_24103`)

Any ability that changes Stud/Draw for dudes **in the shootout** must refresh the Shootout panel badges so players see the effective type. Board street/home seats stay printed (same rule as `.cursor/rules/shootout-panel-select.mdc` § Bullet type reminders).

| Piece | Where |
|---|---|
| Rules choke point | Prefer `getEffectiveBulletType` / round globals (Dave: `SHOOTOUT_ALL_DRAW_ROUND`) — do not rewrite every Dude's `Shooter` |
| Client push | `ShootoutTrait::notifyShootoutPanelBulletTypes()` after the effect starts **and** when it ends |
| Overrides map | `getShootoutPanelBulletTypeOverrides()` — extend for per-dude future effects; blanket uses `allDrawRound` |
| Client state | `getShootoutClientState()` → `allDrawRound` + `panelBulletTypes` |
| Notif / paint | `notif_shootoutPanelBulletTypes` → `applyShootoutPanelBulletTypes`; render via `withShootoutPanelBulletType` |
| Swap anim | Pulse **old** icon first (`beginShootoutPanelBulletTypeTransition`), then apply overrides — do not snap-swap. Pulse **only** dudes whose visual type changed (`getShootoutPanelBulletTypeChanges`) — not every panel badge. WHY: Dave all-Draw pulses everyone (correct); Rattler/Jacqueline per-dude Stud must not false-pulse the lone opposing dude |
| Empty change set | Apply overrides without anim (still hold the panel during rebuild-safe transitions) |
| Do not | `updateDudeInPlayStats` / mutate board `cardProperties.shooter` for temporary shootout-only type changes |
| Per-dude, shootout lifetime | `SHOOTOUT_STUD_UNTIL_END` list + `markDude…` / `unmarkDude…` / `clearStudUntilShootoutEnd` (Jacqueline `_24103`, Rattler `_24094` Confirm); panel map merges Stud per dude, blanket Draw on top |
| Set before the panel exists (job form) | Hover Condition + **board-seat** icon via `STUD_UNTIL_END_CONDITION` (`createDudeBulletsBadgeHtml`; `_bulletTypeOverridden` makes panel overrides win) — the one sanctioned exception to "board seats stay printed". Shootout-play grants (`_24094`) skip the Condition — panel already open |
| Panel state set before it opens | Also put `all_draw_round` / `bullet_types` in the **`shootoutStarted`** payload (call-out + job); `notif_shootoutStarted` rebuilds `gamedatas.shootout` and drops anything that arrived earlier |

**Test the payload the client rebuilds from** (`shootoutStarted` args), not only server globals — the first Jacqueline pass had green tests and an invisible badge because only globals were asserted.

## i18n / log

- Ability announce + mill lines: `clienttranslate` + `getInjectCode()` for the Dude / milled cards.
- Do not put `*_inject_code` in `'i18n' => […]`.
- Exception messages that reach players: wrap in `clienttranslate`.
