> Part of **create-deed**. Open from [SKILL.md](SKILL.md) to pick an exemplar — mirror rather than invent.

## Reference implementations

| File | What it demonstrates |
|---|---|
| `modules/php/cards/Deed.php` | Base deed: Control / Production / Modified*; `getAbilityControlBonus` / `getAbilityProductionBonus` / `getValueBonusForDudesHere` / `getInfluenceBonusForDude` / `getSpellCostReductionAtThisLocation`; `OrphanageStacks` + `getTimedControlModifier` / `getTimedProductionModifier`; `resetCard` clears stacks + `ORPHANAGE_CONDITION`; `getPropertyArray` + `IHasActions` / `IHasReacts` hover. Nightfall discard uses `Card::getNightfallDiscardAllowanceBonus` (default 0). |
| `modules/php/cards/dt2/_24122.php` | **Canonical Pattern A deed.** Private Ranch; +1 CP if another Ranch; +3 value at seat; ability-CP notify. |
| `modules/php/LocationTrait.php` | `refreshDeedAbilityControl` / `refreshAllDeedAbilityControl` (folds timed CP); `refreshDeedAbilityProduction` / `commitCardProductionChange` (folds timed production, queues `EventCardProductionChanged`); `refreshDudeLocationValue` / `commitCardValueChange`; `countOtherInPlayDeedsWithKeyword`; `getLocationValueBonusForDude`; `getDeedInfluenceBonusForDude` / `refreshAllInPlayDudeAttachmentBonuses` / `persistDudeBooted`. |
| `modules/php/world/events/EventCardValueChanged.php` | ModifiedValue amount-delta event. |
| `modules/php/world/EventHub.php` (`handleCardValueChanged`) | `cardValueChanged` log with cause (`at` / `from` source) + Tippy props. |
| `modules/php/DeckTrait.php` (`moveCard`) | In-play Dude moves call `refreshDudeLocationValue` and `refreshDudeAttachmentBonuses` (Hustings home edge). |
| `modules/js/Notifications.js` (`notif_cardValueChanged`, `notif_deedControlPointsChanged`, `notif_deedProductionChanged`) | Value hover sync; deed CP amount (≠ controller flip); deed production badge pulse. Callers ship full `deed` props; empty-log badge notifs are intentional. |
| `modules/php/world/events/EventCardProductionChanged.php` | ModifiedProduction amount-delta event. Queued by `refreshDeedAbilityProduction` on every delta. |
| `modules/php/world/EventHub.php` (`handleCardProductionChanged`, `EventProductionPhaseEnd`) | Hub reserved for production UI. Production-end sweep: Ike Rowdy + `Action_24111::clearExpiredOrphanageEffects`. |
| `tests/regression/framework/CardProduction_Test.php` | EventCardProductionChanged + no-op + Long Strides ability edges. |
| `modules/js/Utilities.js` (`appendValueRows`, `updateDeedInPlayStats`) | Tippy Printed / Current Value; deed CP badge refresh. |
| `tests/regression/dt2/_24122_Test.php` | Pattern A regression (Ranch CP, two Markets, build ModifiedControl, value move/clear, Private). |
| `tests/regression/framework/CardValue_Test.php` | EventCardValueChanged + cause log + no-op. |
| `modules/php/cards/dt2/_24110.php` | **Canonical Pattern A continuous-influence deed.** Public Government; Cost 4 / Control 1 / Production 2; `getInfluenceBonusForDude` (−1 while opposing Dude is unbooted at any `Home-*`). |
| `modules/php/world/EventHub.php` (`handleCardInfluenceChanged`) | Hub owns `dudeInfluenceChanged` on every ModifiedInfluence delta (same split as bullets). |
| `tests/regression/dt2/_24110_Test.php` | Pattern A regression (Public/Government, own vs opposing, booted Dude / booted deed, Town Square vs home, opponent home, 0-inf floor, boot/unboot, move, leave play, control flip, 3-player stack, Miranda While log silent). |
| `modules/php/cards/dt2/_24119.php` | **Canonical Pattern A Nightfall-discard deed.** Public Saloon Casino; Cost 3 / Control 1 / Production 2; `getNightfallDiscardAllowanceBonus` (+1 for controller while in play); `handleEvent(EventNightfallBegin)` logs controller + real allowance + inject. |
| `modules/php/cards/Card.php` (`getNightfallDiscardAllowanceBonus`) | Default 0. WHY on Card: outfits and dudes print the same Nightfall-discard shape. |
| `modules/php/NightfallTrait.php` (`getNightfallDiscardAllowance`) | Base 1 + sum of in-play deeds, dudes, and home outfits. Recompute from the board each Nightfall. |
| `tests/regression/dt2/_24119_Test.php` | Pattern A regression (allowance 1 vs 2, booted still applies, hand silent, control flip, leave play, 3-player stack to 3, discard 2 ok / 3 reject, Nightfall-begin log). |
| `modules/php/cards/dt2/_24120.php` | **Canonical Pattern A location spell-cost deed.** Private Holy Ground; Cost 2 / Control 1 / Production 1; `getSpellCostReductionAtThisLocation` (−1 while in play). |
| `modules/php/cards/Spell.php` (`getEffectiveCost` / `getEffectiveCostAtLocation`) | Cheapest attachable-seat cost for overlay / `canLearnSpell`; location cost for Learn pay. Floor 0. |
| `modules/php/LocationTrait.php` (`getSpellCostReductionAtLocation`, `getAffordableSpellAttachableDudesForPlayer`) | Discount only at `Deed-{id}` seats; payable caster list for select-dude. |
| `modules/php/FrameworkActionsTrait.php` (`canLearnSpell`, `actAttachLearnSpell`) | Learn path uses effective / location cost, never raw `$spell->Cost`. |
| `tests/regression/dt2/_24120_Test.php` | Pattern A regression (seat vs home/TS, min zero, booted deed, hand silent, learn pay, stash below printed, select-dude affordability, overlay move/boot, control flip, 3-player seats). |
| `tests/regression/framework/World_Test.php` | Nested `runEvents` must not steal the next queued event. |
| `modules/php/cards/dt2/_24105.php` | **Canonical nearby modal ±influence Controller Noon Boot deed.** Private Government; Cost 4 / Control 2 / Production 2; `TargetDudeId`; `IHasActions`. |
| `modules/php/cards/dt2/actions/Action_24105.php` | Nearby targeting (`$dude->Location === $seat \|\| $game->areLocationsAdjacent($seat, $dude->Location)` — includes Town Square for in-town deeds, any controller); two-step `+1`/`-1` `TurnInfluence` via `addTurnInfluenceToDude` until Nightfall; play log is a `message` (hub sends `dudeInfluenceChanged`). |
| `modules/php/States/dt2/State_highNoon24105*.php` | Two-step modal (`4024105` pick nearby dude → `5024105` `+1`/`-1` influence) with `CHOSEN_ACTION`-aware `findAction()`; step-2 Back clears `TargetDudeId` without booting. |
| `tests/regression/dt2/_24105_Test.php` | Full regression (Private/Government metadata, nearby incl. Town Square & own Home vs opponent Home, street Actin' transition, `getArgs()` on both states, Back-without-boot, `+1`/`-1` `TurnInfluence`, `EventCardInfluenceChanged`, Nightfall refresh). |
| `modules/php/cards/dt2/_24112.php` | **Canonical single-step Controller Noon Boot deed.** Private; Cost 3 / Control 2 / Production 1; `IHasActions`. |
| `modules/php/cards/dt2/actions/Action_24112.php` | Any in-play dude target ("a dude"); `addTurnInfluenceToDude` (`TurnInfluence` until Nightfall); deed control re-check; play log is a `message` (hub sends `dudeInfluenceChanged`). |
| `modules/php/States/dt2/State_highNoon24112.php` | Single-step dude picker (`4024112`) — resolves immediately on Confirm; Back → Actin list. |
| `tests/regression/dt2/_24112_Test.php` | Full regression (stats/Private, opponent dude at home, street Actin' transition, Boot/Used/TurnInfluence, World spy for `EventCardInfluenceChanged`, deed control flip + Nightfall revert). |
| `modules/php/cards/dt2/_24113.php` | **Canonical multi-step/modal Controller Noon Boot deed.** Private; `TargetDudeId`; `IHasActions`. |
| `modules/php/cards/dt2/actions/Action_24113.php` | Wanted-any-location eligibility; multi-step stash; mode add/remove via `addBountyToDude` / `setBountyOnDude`; Boot via EventCardBooted only (no duplicate log); setUsed wipe trap. |
| `modules/php/States/dt2/State_highNoon24113.php` | Step 1 wanted-dude picker; `'mode'` → step 2; Back → Actin list. |
| `modules/php/States/dt2/State_highNoon24113Mode.php` | Step 2 Give/Remove; Back clears pending without `Game::actBack`; zombie prefers add. |
| `modules/php/FrameworkActionsTrait.php` (`getInPlayCardsWithActionsForPlayer`, `transitionToChosenNoonAction`, `placeBuiltDeed`) | Street-deed Actin' scan; build path refreshes ability CP / production and `refreshAllInPlayDudeAttachmentBonuses` (Hustings). |
| `modules/php/ShootoutTrait.php` (`isPrivateLocation`, `setBountyOnDude`, `addBountyToDude`) | Private keyword → bounty on join; bounty mutate + Wanted events. |
| `modules/php/LocationTrait.php` (`getAllInPlayDeeds`, `getDeedLocationName`, `isDeedRowdy`) | Street deeds vs dude seats; Rowdy contest. |
| `states.inc.php` / `States.php` | Hub keys `"24113"`; `HIGH_NOON_24113` / `HIGH_NOON_24113_MODE`. |
| `modules/js/OnEnteringState.dt2.js` | `showHighNoon24113` / `showHighNoon24113Mode`. |
| `modules/js/OnUpdateActionButtons.dt2.js` | Confirm + Give/Remove/Back refresh-only. |
| `modules/js/PlayerActions.js` | `onAddBounty24113` / `onRemoveBounty24113` / `onCancel24113Mode`. |
| `doomtown.css` (`.dt-location-anchor`) | Boot rotate needs `transform` in transition. |
| `tests/regression/dt2/_24113_Test.php` | Full Pattern B regression (availability, elsewhere Wanted, Actin transition, mode, Wanted clear, Nightfall Used, Private seat, hover). |
| `modules/php/cards/dt2/_24114.php` | **Canonical confirm-only Controller Noon Boot deed.** Private Ranch Out of Town; Cost 2 / Control 0 / Production 1; `IHasActions`. |
| `modules/php/cards/dt2/actions/Action_24114.php` | Non-Dealer gate (`Game::DEALER`); reloaded-card `setUsed` lookup; `addGhostRockToStash` + `stash` notify with `card_id` for card-to-stash GR flight. |
| `modules/php/States/dt2/State_highNoon24114.php` | Confirm-only single-step GameState (`4024114`); `findAction()` honors `Game::CHOSEN_ACTION` for multi-copy deeds. |
| `tests/regression/dt2/_24114_Test.php` | Full regression (Private/Ranch/Out of Town, Dealer/booted/controller gates, street Actin' transition, boot/Used/`stash`+`card_id`/Nightfall refresh, Dealer rejection). |
| `modules/php/cards/dt2/_24125.php` | **Canonical confirm-only play-hand + draw Controller Noon Boot deed.** Private Ranch in-town; Cost 3 / Control 1 / Production 2; `IHasActions`. |
| `modules/php/cards/dt2/actions/Action_24125.php` | Play-hand size gate (`Hand-{pid}` ≤ 3, not `GamblingHand`); can-draw gate (deck or discard nonempty); `playerDrawCard` + private `drawCard` / public `message` / `notifyPlayerDeckCount`; reloaded-card `setUsed`. |
| `modules/php/States/dt2/State_highNoon24125.php` | Confirm-only single-step GameState (`4024125`); `findAction()` honors `Game::CHOSEN_ACTION`. |
| `tests/regression/dt2/_24125_Test.php` | Full regression (Private/Ranch in-town, 3-vs-4 play hand, gambling hand ignored, empty piles, discard reshuffle, street Actin', boot/Used/draw notifies, Nightfall Used, `getArgs()`). |
| `modules/php/cards/dt2/_24116.php` | **Canonical location-scoped modal Controller Noon Boot deed.** Public Saloon; `TargetDudeId`; `IHasActions`. |
| `modules/php/cards/dt2/actions/Action_24116.php` | Any dude at `Deed-{id}` (any controller); two-step `+2`/`-2` `TurnBullets` until Nightfall + hover `Condition` stamp (`Game::CHARLIES_PLACE_*_CONDITION`) + `EventCardBulletsChanged` + `dudeBulletsChanged`. |
| `modules/php/world/events/EventCardBulletsChanged.php` | `ModifiedBullets` amount-delta world event (queued by `refreshDudeAttachmentBonuses`). |
| `tests/regression/dt2/_24116_Test.php` | Full regression (Public/Saloon metadata, location-only gate, street Actin' transition, Back-without-boot, `+2`/`-2` `TurnBullets`, Condition stamp/clear, World spy for `EventCardBulletsChanged` on resolve + Nightfall). |
| `modules/php/cards/dt2/_24117.php` | **Canonical hybrid Pattern A (continuous production) + Pattern B (hand attach + Gadget inventing) deed.** Private Ranch Out of Town; `getAbilityProductionBonus` (+2 production with 2+ controlled Horses); `SelectedHorseId` / `TargetDudeId`. |
| `modules/php/cards/dt2/actions/Action_24117.php` | `_private` hand args (`getCardPropertiesInPlayerHand`), attach Horse from hand (-2 cost) to any controlled dude, Gadget Horse inventing via `getEligibleMadScientistsForPlayer($pid, false)`, `startSkillPull` / `completeSkillPull`, `discardGadgetFromHandOnFailedInvention`. |
| `modules/php/States/dt2/State_highNoon24117*.php` | 4-step flow (`4024117` Horse → `5024117` Dude → `6024117` Inventor → `7024117` Joker); shared JS `renderJokerPullValueButtons()`. |
| `tests/regression/dt2/_24117_Test.php` | Full regression (2+ Horses production + control flip + discard, normal & Gadget Horse attach, uncontrolled Mad Scientist inventor, `needed_pull` pre-pull log + Joker pull, `getArgs()` on all 4 states). |
| `modules/php/cards/dt2/_24118.php` | **Canonical Controller Shootout Boot deed + Gunslinger token.** Private; Cost 2 / Control 1 / Production 1; `IHasActions`. |
| `modules/php/cards/dt2/actions/Action_24118.php` | `isShootoutAction()`; nearby-deed check (`Deed-` prefix + self or `areLocationsAdjacent`); boots deed via `EventCardBooted`; `ShootoutTrait::spawnGunslingerTokenInPosse()`; `advanceShootoutPlaysAfterPlay()`. |
| `modules/php/States/dt2/State_shootout24118.php` | Confirm-only Shootout GameState (`4024118`); `actConfirm24118` / `actBack` → `SHOOTOUT_PLAYS`. |
| `tests/regression/dt2/_24118_Test.php` | Full regression (self/adjacent deed vs non-adjacent/Town Square/Home/booted/non-controller, boot + token spawn + posse sync + Used + Nightfall, `stShootoutEnd` token removal, Token casualty → `'removed'`). |
| `modules/php/cards/dt2/_24123.php` | **Canonical "boot a CP-less dude here" Controller Noon deed.** Private; Cost 3 / Control 1 / Production 1; `IHasActions`. |
| `modules/php/cards/dt2/actions/Action_24123.php` | Single-step dude picker: unbooted controller dude at `Deed-{id}` with `ModifiedControl <= 0`; boots deed + dude via `EventCardBooted`; `addBountyToDude(+2)` + `addBonusControlToDude(+1)` (permanent); `dudeBountyChanged` + `dudeControlChanged`. |
| `modules/php/States/dt2/State_highNoon24123.php` | Single-step picker (`4024123`) with `CHOSEN_ACTION`-aware `findAction()` (Quantity 2). |
| `tests/regression/dt2/_24123_Test.php` | Gates (CP / opponent / booted / elsewhere rejected), street Actin' transition, double boot + Used + bounty + permanent CP, Nightfall keeps CP. |
| `modules/php/cards/dt2/_24121.php` | **Canonical "boot a nearby low-value dude" Controller Noon deed.** Private Saloon; Cost 4 / Control 1 / Production 2; `IHasActions`. |
| `modules/php/cards/dt2/actions/Action_24121.php` | Single-step nearby picker (`seat` or `areLocationsAdjacent`); any controller; unbooted; `getValueForCardEffect(...) <= 3`; boots deed + dude via `EventCardBooted`. |
| `modules/php/States/dt2/State_highNoon24121.php` | Single-step picker (`4024121`) with `CHOSEN_ACTION`-aware `findAction()` (Quantity 2). |
| `tests/regression/dt2/_24121_Test.php` | Nearby TS / own Home vs opponent Home, value 4+ / booted / Tusk opposing / Cattle Market +3 excluded, street Actin', two `cardBooted`, Nightfall Used, `getArgs()`. |
| `modules/php/cards/dt2/_24141.php` | **Canonical "move your dude here without booting" Controller Noon deed.** Private; Cost 3 / Control 1 / Production 2; `IHasActions`. |
| `modules/php/cards/dt2/actions/Action_24141.php` | Your dude at `Deed-{id}` including already-booted (p. 21 Example 1); destinations = every other play location with `willBoot` false; boot deed only; `moveCard` without writing Booted; `moveDude` + `refreshDeedControlAfterMove`. |
| `modules/php/States/dt2/State_highNoon24141.php` | Single-state dude + destination (`4024141`); `actConfirm24141(dudeId, location)`; `CHOSEN_ACTION`-aware `findAction()` (Quantity 2). |
| `tests/regression/dt2/_24141_Test.php` | Your dude here including booted; opponent here / yours elsewhere rejected; destinations TS/homes/other deeds; unbooted stays unbooted; already-booted stays booted; one `cardBooted` + `moveDude`; control flip; street Actin'; `getArgs()`. |
| `modules/php/cards/dt2/_24124.php` | **Canonical shootout-start trigger + continuous deed cost modifier.** Public; Cost 2 / Control 1 / Production 1; `handleEvent(EventShootoutStarted)` boots via `EventCardBooted`; `getOtherPlayerDeedCostIncrease` (+1 per 4 `OwnerId` deeds for other players while unbooted). |
| `modules/php/world/events/EventShootoutStarted.php` | Typed shootout-start World event raised in both `ShootoutTrait::stShootoutBegin` and `JobTrait::beginJobShootout`. |
| `tests/regression/dt2/_24124_Test.php` | Full regression (shootout-start boot + no double-boot + hand guard, 0–8 `OwnerId` scaling, 3-player stacking from distinct owners, per-owner Unique + Boot Hill check, `actBuildDeed` cost enforcement + `playDeed` source log, live `handCostsChanged` on build/discard/boot/unboot/flip/Nightfall draw). |
| `modules/php/cards/dt2/_24111.php` | **Canonical confirm-only all-deeds CP/production deed.** Private Government; Cost 2 / Control 1 / Production 1; `IHasActions`. |
| `modules/php/cards/dt2/actions/Action_24111.php` | Snapshot `ModifiedControl` ≥ 2 (any controller); Boot + reloaded `setUsed`; stamp Condition + `OrphanageStacks`; refresh CP/production with `notify: false`; empty-log badge notifs; per-deed apply log; Production-end sweep restores stats and logs each deed with translated `effect_name`. |
| `modules/php/States/dt2/State_highNoon24111.php` | Confirm-only GameState (`4024111`); `CHOSEN_ACTION`-aware `findAction()`. |
| `tests/regression/dt2/_24111_Test.php` | 2+ vs 1 CP, opponent deed, Condition + stacks, both stat events, Cattle Market / Long Strides refresh, Production payout + expiry, Nightfall keeps effect, 3-player stack, per-deed apply/expiry logs, street Actin', `getArgs()`. |
| `modules/php/cards/dt2/_24126.php` | **Canonical printed React deed.** Private; Cost 3 / Control 1 / Production 1; `IHasReacts`. Logic in `React_24126`, not on the Deed and not as `Action_24126`. |
| `modules/php/cards/dt2/reacts/React_24126.php` | `handleEvent(EventDudeBountyChanged)` increase + `createReactionTransitionEvent(..., $dude->Id)`. Description / payout read `TRANSITION_CONTEXT_ID` and live `ModifiedInfluence`. Boot + `setUsed` on Use; Pass leaves both. |
| `modules/php/cards/reacts/CardReact.php` | In-play / `ControllerId` / unused gate; Nightfall Used refresh; breadcrumb `{Title} > React: ` / `Play Hand > {Title} > React: `. |
| `modules/php/EventFactory.php` (`createReactionTransitionEvent`) | 7s `EventTransition` `reaction` with `contextId`. World drain writes `TRANSITION_CONTEXT_ID`. |
| `modules/php/FrameworkActionsTrait.php` (`openPendingReactWindow`, `actReactionForState`) | Mid-play jump to `PLAY_REACT_EVENTS`; shared Use/Pass dispatch. |
| `modules/php/world/World.php` (skipTransitions) | Leaves only `transition === 'reaction'` queued during `runEvents(true)`. |
| `modules/php/ArgumentsTrait.php` (`argsForStatePrivate`) | 7s `_private.active.args`. Live client is flattened by `alwaysMergePrivate`. |
| `modules/js/Setup.js` (`resolvePlayerReactionArgs`, `applyPlayerReactionTitle`) | Merged and unmerged args; `bga.statusBar.setTitle`, not 7s `updatePageTitle()`. |
| `modules/js/OnEnteringState.js` / `OnUpdateActionButtons.js` | Core `playerReaction` (not `.dt2`). Title paint from both — buttons run before enter. |
| `tests/regression/dt2/_24126_Test.php` | React regression (opposing vs own, decrease, Use/Pass, DB-reload Miranda 1 GR, Noon hub + named resume, 3-player both queue, hover `reacts[]`). |

### Related (not deed Actions — still useful)

| File | What it demonstrates |
|---|---|
| `modules/php/cards/dt2/_24082.php` | Dude continuous While → ability bonuses in refresh (Miranda) — Pattern A mindset. |
| `modules/php/cards/dt2/actions/Action_24079.php` | Dude Noon that **targets a deed** (Rowdy Condition) — create-dude Pattern B. |
| `modules/php/cards/dt2/_24115.php` | Printed Rowdy + Private + Saloon Keywords (constructor-only until abilities). |
| `modules/php/cards/dt2/actions/Action_24015.php` | Dude Noon move: pick another of your dudes at this location + destination; via-effect never boots (even if already booted). Combined dude + destination UX Railroad Station reuses. |
| `modules/php/cards/dt2/actions/Action_24155.php` | Goods Noon, Boot: move host dude without booting; destination list + `willBoot` false; Boot cost on the goods. |
| create-outfit `_24009` / `_24012` | Multi-step Actin' / Nightfall habits to reuse for richer deed Actions. |

## Which exemplar to mirror

| You are implementing… | Start from |
|---|---|
| Continuous "if another Keyword / dudes at this deed get +value" | `_24122` + [pattern-a.md](pattern-a.md) |
| Continuous "−N influence while unbooted at home" / board-wide Dude stat trait | `_24110` + [pattern-a.md](pattern-a.md) |
| Nightfall "controller may discard one additional card" / extra play-hand discard | `_24119` + [pattern-a.md](pattern-a.md) |
| Location "spells played here cost −N" / Learn a Spell discount | `_24120` + [pattern-a.md](pattern-a.md) |
| Shootout-start trigger + continuous deed cost modifier / hand overlay | `_24124` + [pattern-a.md](pattern-a.md) |
| Continuous production bonus + hand-card attach / Gadget inventing | `_24117` + [pattern-a.md](pattern-a.md) + [pattern-b.md](pattern-b.md) |
| Controller Noon Boot + single confirm / self effect / GR gain | `_24114` + `State_highNoon24114` |
| Controller Noon Boot + confirm / play-hand size / draw a card | `_24125` + `State_highNoon24125` |
| Controller Noon Boot + all deeds with N+ CP / timed CP and production until next Production | `_24111` + `State_highNoon24111` + [pattern-b.md](pattern-b.md) (snapshot, Condition + stacks, timed fold, both stat events, Production-end sweep, per-deed apply/expiry logs). Related duration: Ike `_24079`. |
| Controller Noon Boot + pick dude + single effect | `_24112` + `State_highNoon24112` |
| Controller Noon Boot + boot a nearby dude of value ≤ N | `_24121` + `State_highNoon24121` (nearby Dude seats, `getValueForCardEffect`, unbooted, two `cardBooted`) |
| Controller Noon Boot + move your dude here to another location without booting | `_24141` + `State_highNoon24141` (your dude at this seat including booted, any other play location, `willBoot` false, one `cardBooted`). Related UX: `_24015` / `_24155`. |
| Controller Noon Boot + pick dude + modal effect | `_24113` (bounty), `_24105` (nearby `±1` `TurnInfluence` incl. Town Square), or `_24116` (at-location `TurnBullets` + Condition) |
| Controller Shootout Boot + nearby deed / Gunslinger token | `_24118` + `State_shootout24118` + `spawnGunslingerTokenInPosse` |
| Printed React / `playerReaction` hub / opposing bounty increase → GR | `_24126` + `React_24126` + [pattern-react.md](pattern-react.md) |
| Constructor / Keywords only (no ability yet) | Any stub deed (`_24115`) + [keywords.md](keywords.md) |
| Temporary Rowdy **from a Dude** | Ike `_24079` (create-dude) — not a deed Action |
| Multi-step influence / Nightfall like an Outfit | create-outfit `_24009` / `_24012`, then port onto Deed + street Actin' scan |
