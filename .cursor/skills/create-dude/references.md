> Part of **create-dude**. Open from [SKILL.md](SKILL.md) to pick an exemplar — mirror rather than invent.

## Reference implementations

| File | What it demonstrates |
|---|---|
| `modules/php/cards/Dude.php` | Base dude: Bullets/Influence/Control/`BonusControl`/Upkeep/Shooter/`Bounty`; `getInPlayValue`; `canBeInStartingGang` (Gadget). |
| `modules/php/cards/Card.php` | `hasKeyword`, `getKeywordRating` (printed + `GrantedKeywords`), `Conditions`, `handleEvent` → Actions, `getInjectCode`. |
| `modules/php/cards/dt2/_24082.php` | **Canonical continuous While on durable stats.** `getAbilityInfluenceBonus(Game $game)` / `getAbilityBulletBonus` folded into `refreshDudeAttachmentBonuses`; bounty refresh in `setBountyOnDude`; CP via `commitCardControlChange` / TurnControl helpers (`EventCardControlChanged`); `dudeControlChanged` carries `influence`. |
| `modules/php/cards/dt2/_24070.php` | **Canonical attachment-keyed While.** Mystical goods → `getAbilityInfluenceBonus` +1; Melee+Weapon → `getAbilityShooterOverride` Stud. Blessed 0 attaches Miracles. Spells on `Dude-{id}` are not goods. |
| `modules/php/cards/Dude.php` (`getAbilityShooterOverride`) + `LocationTrait.php` (`getDudeAttachmentBulletType`) | Dude Stud/Draw While folded **after** goods Stud/Draw; board/hover read the helper. |
| `modules/php/world/EventHub.php` (`handleCardDiscardedFromPlay`) + `Notifications.js` (`notif_cardDiscardedFromPlay`) | Attachment discard refreshes still-in-play host and ships `dude` props so Inf / Stud badges drop. |
| `tests/regression/dt2/_24070_Test.php` | Mystical +1 once, Miracle ignored, Melee Stud, Shotgun Draw, discard/trade revert, all-Draw round board stays Stud, Blessed 0 attach. |
| `modules/php/cards/dt2/_24045.php` | **Canonical board-reading bullet bonus.** `getAbilityBulletBonus(Game $game)` = highest Huckster rating in play; `moveCard` refreshes on in-play edges; `handleEvent` on `EventDudeKeywordChanged` for mid-play grants. Abomination = targeting-only. |
| `modules/php/LocationTrait.php` (`getHighestSkillRatingInPlay`, `refreshInPlayAbilityBulletBonuses`) + `DeckTrait.php` (`grantKeywordToDude`, `removeGrantedKeywordFromDude`) | Board scan, dirty-checked refresh, keyword-grant choke point. |
| `modules/php/world/events/EventDudeKeywordChanged.php` | Keyword rating change (`null` = absent). Hub sends `dudeBulletsChanged` from `EventCardBulletsChanged`. |
| `tests/regression/dt2/_24045_Test.php` | Highest not sum, opponent Huckster, enter/leave notify, grant only after drain, hover props `modifiedBullets`. |
| `modules/php/cards/dt2/_24094.php` | **Per-dude deed-control metric + confirm-only Shootout Stud.** `contributesBulletsToDeedControl` in contest totals (not Rowdy); props flag for client reminder. |
| `modules/php/cards/dt2/actions/Action_24094.php` | Confirm-only Shootout: opposing posse size === 1 at use; `markDudeStudUntilShootoutEnd`; `addCardToWorld` before `setUsed`. |
| `modules/php/States/dt2/State_shootout24094.php` | Confirm / Back from Shootout Plays (`4024094`). |
| `modules/php/cards/dt2/_24071.php` + `Action_24071.php` + `State_shootout24071.php` | **Canonical `Shootout Repeat` (once per shootout) + shootout bullet bonus.** `isRepeat` + `isOncePerShootout` + `markResolvedAbilityUsed`; read-only wanted-opposing scan (`Bounty > 0`, no protection check); `addShootoutBulletsToDude($owner, max(0, $owner->ModifiedInfluence))` (hub sends `dudeBulletsChanged`); `markDudeStudUntilShootoutEnd`; confirm-only (`4024071`). |
| `modules/php/cards/dt2/_24076.php` + `Action_24076.php` + `State_shootout24076.php` | **Canonical Shootout pick of an opposing wanted dude + −N bullets.** `getOpposingTargetIds` = opposing posse + `Bounty > 0` + `canOpposingShootoutAbilityAffectDude`; `addShootoutBulletsToDude($target, -3)`; no Boot gate; panel pick (`4024076`). |
| `modules/js/OnEnteringState.dt2.js` (`showShootout24076`) + `OnUpdateActionButtons.dt2.js` (`refreshShootout24076Buttons`) + `PlayerActions.js` (`onConfirm24076`) | Panel-only opposing pick via `applyShootout24181Highlights`; Confirm only after `_actinDudeSelectedId`; `actConfirm24076({ dude_id })`. |
| `tests/regression/dt2/_24076_Test.php` | Wanted / unwanted / own wanted / off-shootout wanted, booted owner, protection + Nightfall restore, −3 + clamp 0, shootout-end restore, reject paths, Used + Nightfall, hub dispatch. |
| `modules/php/cards/actions/CardAction.php` (`isRepeat`, `isOncePerShootout`, `markResolvedAbilityUsed`) + `ShootoutTrait.php` (`markShootoutRepeatSpent`, `isShootoutRepeatSpent`, `clearShootoutRepeatSpent`) | Base `Repeat` gate (skips turn `Used`) and `Game::SHOOTOUT_REPEAT_SPENT` spend list reset + hover un-strike at `clearShootoutState()`. |
| `tests/regression/dt2/_24071_Test.php` | Wanted opposing / own wanted ignored, bullets = influence + stud + `dudeBulletsChanged`, once-per-shootout block, Repeat ignores turn `Used`, shootout-end reset + `actionUsed(false)`, next-shootout reuse, unlimited Repeat. |
| `modules/php/DeckTrait.php` (`moveCard`) + `LocationTrait.php` (`notifyDudeBulletsForControlIfChanged`) | Edge-only enter/leave deed sync for bullets-for-control UI. |
| `modules/js/Utilities.js` (`isDudeUsingBulletsForDeedControl`, `createDudeBulletsForControlBadgeHtml`, `createDudeInfluenceBadgeHtml`, `getShootoutPanelBulletTypeChanges`) | Location-gated reminder + influence-as-bullets chip; pulse only changed panel badges. |
| `modules/js/Notifications.js` (`notif_dudeBulletsForControlChanged`, `notif_moveDude` repaint, `notif_shootoutPanelBulletTypes`) | Move activate/deactivate + post-place stats; filtered bullet-type pulse. |
| `tests/regression/dt2/_24094_Test.php` | Contest metric, props, move notifs (enter/leave/deed→deed quiet), Shootout availability + Used + Stud flag. |
| `modules/php/cards/dt2/_24042.php` | **Casualty-ace remaining reduction (Pattern A hook, not handleEvent).** `getCasualtyAceRemainingReduction` → Take Your Lumps only; Abomination = targeting-only. |
| `modules/php/cards/Dude.php` (`getCasualtyAceRemainingReduction`) | Default 0; WHY comment — legality before click, not `EventDudeAced`. |
| `modules/php/ShootoutTrait.php` (`applyShootoutCasualty`, `getCasualtyCoverageModel`, `maxCasualtyCoverage`, `getCasualtyAllowedModes`) | Brute hook: base excess gate; bonus partial-fill; leftover-reduce notify only when leftover shrank. |
| `tests/regression/dt2/_24042_Test.php` | Lone Brute vs 4/3/2/1; non-Brute no bonus (second posse dude so remaining stays visible); coverage unit including partial-fill. |
| `modules/php/cards/dt2/_24095.php` | **Canonical Dude Pattern A.** Posse-join mill; Kung Fu 1; Corncob-shaped announce + `discardTopCardsFromPlayerDeck`. |
| `modules/php/world/events/EventDudeJoinedPosse.php` | Shared join trigger (`dudeId`, `playerId`, `side`, `context`). |
| `modules/php/EventFactory.php` (`createDudeJoinedPosseEvent`) | Typed constructor. |
| `modules/php/ShootoutTrait.php` (`fireDudeJoinedPosse`, `stShootoutBegin`, `actJoinPosse`, `joinDudeToPosseByAbility`) | Fire sites for shootout joins, including ability joins. |
| `modules/php/DeckTrait.php` (`discardTopCardsFromPlayerDeck`) | Top-N deck mill + reshuffle + notifs. |
| `modules/js/Notifications.js` (`notif_cardDiscardedFromDeck`) | Discard chrome for mills (not hand discard). |
| `tests/regression/dt2/_24095_Test.php` | Event mill, wrong-dude no-op, auto-join, `actJoinPosse`. |
| `modules/php/cards/dt2/_24086.php` | **Canonical Dude with shootout Hex after-cast React.** `IHasReacts` + `ReactTrait`; thin card shell — logic in `React_24086`. |
| `modules/php/cards/dt2/reacts/React_24086.php` | **Canonical Hex after-cast React.** `handleEvent` on `EventHexCastResolved` → confirm/decline `State_shootout24086` (`4024086`); discard Hex; `SHOOTOUT_ALL_DRAW_ROUND` via `getEffectiveBulletType` + `notifyShootoutPanelBulletTypes` (panel Draw badges only). GameState / `getReactDescription` breadcrumb `{Title} > React:`. |
| `modules/php/cards/dt2/_24126.php` + `reacts/React_24126.php` | **Canonical any-phase React.** Shared `playerReaction` hub — do not clone Dave. See [`create-deed` pattern-react](../create-deed/pattern-react.md). |
| `modules/php/world/events/EventHexCastResolved.php` | Shared after-cast trigger (`playerId`, `dudeId`, `hexId`, `success`, `margin`). |
| `modules/php/ShootoutTrait.php` (`finishShootoutHexCast`, `notifyShootoutPanelBulletTypes`, `getEffectiveBulletType`) | Hex-cast React offer + round Draw flag + panel badge push. |
| `modules/php/States/dt2/State_shootout24086.php` | Confirm (Discard Hex) / Decline; zombie declines. |
| `tests/regression/dt2/_24086_Test.php` | React offer, wrong caster, confirm/decline, fail still offers, emptied posse skips. |
| `modules/php/cards/dt2/_24078.php` | **Canonical Dude Pattern B (Noon).** Noon Boot self-target → permanent CP (`BonusControl`). |
| `modules/php/cards/dt2/actions/Action_24078.php` | Confirm-only Actin'; availability = unbooted + Town Square; stackable CP. |
| `modules/php/States/dt2/State_highNoon24078.php` | Confirm / Back GameState (`4024078`). |
| `modules/php/cards/dt2/_24015.php` + `Action_24015.php` + `State_highNoon24015.php` | **Canonical No-Boot Noon + discard-a-card cost + move another dude (without booting, even if booted).** Single-state 3-region pick (`startingHand` single select + `actinDudeIds` + `dt-move-selectable` destinations, `4024015`); `cardDiscardedFromHand` + `moveDude` + `refreshDeedControlAfterMove`. |
| `tests/regression/dt2/_24015_Test.php` | In-play / empty-hand / no-other-dude-here gates, booted Asakichi moving booted dude, rejections, Nightfall `Used` refresh, state wiring. |
| `modules/php/cards/dt2/_24077.php` + `Action_24077.php` + `State_highNoon24077.php` | **Canonical Noon card-effect call-out / multi-mode pick + shootout-reveal `EventCheatinHand` + Law Dogs opposing-wanted cost.** `CALL_OUT_MOVE_LEADER_SOURCE_ID` consumed in `stShootoutBegin` (`applyCardEffectCallOutLeaderMove`) + cleared in `clearCallOutStaging`; `announceCallOutIssued`; `stShootoutReveal` fires `EventCheatinHand` *after* `clearShootoutHandRankMods()`. |
| `tests/regression/dt2/_24077_Test.php` | Law Dogs opposing-wanted cost + floor, nearby/booted/self gates, boot vs call-out (unbooted respond, booted auto-accept, adjacent move on accept, same-location no move, refuse clears flag), reveal hand-rank raise (legal vs cheatin / not in posse). |
| `modules/php/cards/dt2/_24067.php` | **Canonical shootout-reveal hand-rank raise with amount upgrade.** Same Bass `EventCheatinHand` posse / opponent gates; own cheatin' still +1; own legal → +2 **instead**. Trigger is `$event->playerId` (opponent), not the controller's hand. |
| `tests/regression/dt2/_24067_Test.php` | +2 instead of +3, own cheatin' still +1, own cheatin' + legal opponent = 0 (leader and mark), synthetic event player-id trigger, Lowball no raise. |
| `modules/php/cards/dt2/_24066.php` + `State_24066.php` | **Canonical optional cheatin'-reveal trait.** `EventCheatinHand` on Lowball **and** shootout; no posse gate; enqueue `queueCheatinRevealTraitOffer`; play-hand discard + draw; not Used. |
| `modules/php/ShootoutTrait.php` (`queueCheatinRevealTraitOffer`, `stCheatinRevealTraitsCheck`, `isGamblinHandLegal`) + `StatesTrait.php` (`GAMBLIN_HAND_LEGAL`, `GAMBLIN_TRAIT_DEALER`) | Shared optional-trait queue, Lowball legality snapshot, previous-Dealer order. Check state `128`; choice `4024066`. |
| `modules/js/OnEnteringState.dt2.js` (`showCheatinReveal24066`) | Undim + single-select **acting player's** play hand only; poker row unselectable. |
| `tests/regression/dt2/_24066_Test.php` | Out-of-posse offer, own-cheatin / empty-hand / in-hand skips, confirm/decline, reject draw-hand id, Gamblin' snapshot + drain. |
| `modules/php/cards/dt2/_24081.php` | **Dude Pattern B + temporary control.** Noon Boot at a deed you do not own (`OwnerId`) → `TurnControl` +1 bound to the deed seat. |
| `modules/php/cards/dt2/actions/Action_24081.php` | Confirm-only Actin' (Allie clone); sets `TurnControl` / `TurnControlLocation` (never `BonusControl`). |
| `modules/php/States/dt2/State_highNoon24081.php` | Confirm / Back GameState (`4024081`). |
| `modules/php/DeckTrait.php` (`moveCard`) + `LocationTrait.php` (`endTurnControlForPlayer`, `notifyDudeTurnControlEnded`) + `EventHub` (`EventNightfallRefresh`) | Framework expiry for temporary control: leaving the bound location (single move choke point) and Nightfall sweep. Reuse for any "until he leaves X / end of turn" CP. |
| `tests/regression/dt2/_24081_Test.php` | Own/foreign/controlled deeds, resolve, move/discard/ace/Nightfall expiry, stale World copy, Used refresh. |
| `modules/php/cards/dt2/_24079.php` | **Dude Pattern B + deed target.** Noon Boot → temporary Condition `Rowdy` until after next Production. |
| `modules/php/cards/dt2/actions/Action_24079.php` | Deed pick; Condition + board icon; `addCardToWorld` before `setUsed`; Production-end clear via EventHub. |
| `modules/php/States/dt2/State_highNoon24079.php` | Select deed / Back GameState (`4024079`). |
| `modules/php/LocationTrait.php` (`isDeedRowdy`, `getControlContestTotalsAtDeed`) | Rowdy control = bullets; shared keyword OR Condition. |
| `modules/php/world/EventHub.php` (`EventProductionPhaseEnd`) | Framework sweep for temporary Rowdy Conditions. |
| `img/tokens/rowdy.png` + `.dt-card-rowdy` | Board badge for Rowdy deeds (Condition or printed keyword). |
| `tests/regression/dt2/_24079_Test.php` | Deed Actin', bullets contest, Production clear, keyword preserved. |
| `modules/php/cards/dt2/_24085.php` | **Canonical Dude Pattern B (Resolution).** Cheatin' hand → bounty + raise hand rank. |
| `modules/php/cards/dt2/actions/Action_24085.php` | `isResolutionAction()`; posse + cheatin' gates; hand-rank delta globals. |
| `modules/php/States/dt2/State_shootoutResolution24085.php` | Confirm / Back from Resolution hub (`4024085`). |
| `modules/php/cards/dt2/_24090.php` | **Canonical Dude-printed Noon Job + cost reduction.** `getEffectiveCost` override ("reduce cost by wanted dudes", Outlaws gate); Job Action on the Dude. |
| `modules/php/cards/dt2/actions/Action_24090.php` | In-play Job on `CardAction`: `isJob` / `bootsLeaderToStart` / `beginJob` (auto-mark single candidate, tie → `State_highNoon24090`) / `resolveJobSuccess` (ace mark via `aceDudeFromPlayByEffect`). Started by `FrameworkActionsTrait::startInPlayJob`. |
| `modules/php/States/dt2/State_highNoon24090.php` | Tie-break mark pick (`4024090`); exits = job-form transitions. |
| `tests/regression/dt2/_24090_Test.php` | Availability, auto vs tie mark, success ace + bounty + attachments, fail, cost floor, recruit pays reduced cost. |
| `modules/php/FrameworkActionsTrait.php` (`startInPlayJob`) | Synchronous in-play Job entry: announce → leader = Dude → Boot cost (reload + `addCardToWorld` before `setUsed`) → `beginJob`. |
| `modules/php/JobTrait.php` (`aceDudeFromPlayByEffect`, `awardBountyToPlayer`, `announceJobSuccess`, `stJobResolve`) | Card-effect ace (actor claims bounty), `EventJobSucceeded` before posse goes home. |
| `modules/php/cards/Card.php` (`getEffectiveCost`, `getHandPropertyArray`) | Cost modifiers + hand-only `effectiveCost` payload. |
| `modules/php/ShootoutTrait.php` (`setBountyOnDude` / `addBountyToDude`) + `world/events/EventDudeBountyChanged.php` / `EventDudeBecameWanted.php` / `EventDudeNoLongerWanted.php` + `EventHub` (`handleDudeWantedChanged`, `captureWantedBeforeLeavingPlay`) | Bounty amount + Wanted edge events; sole path for changing bounty. |
| `modules/php/LocationTrait.php` (`commitCardControlChange` / Dude Bonus|Turn helpers) + `world/events/EventCardControlChanged.php` | ModifiedControl amount events (Dude + Deed); sole path for changing effect-granted CP. |
| `modules/php/DebugTrait.php` (`debug_SetBounty`) | Studio helper that proves Wanted events fire / absolute bounty set (0 clears). |
| `modules/js/Setup.js` (`applyHandCostOverlay`, `syncHandCostOverlays`) + `Notifications.js` (`notif_handCostsChanged`, `notif_cardAced`) | Hand cost badge, live updates, ace-to-Boot-Hill with splay refresh. |
| `tests/regression/framework/DudeWanted_Test.php` | Wanted events: 0→positive edge, loss on ace/discard, hub notifs. |
| `modules/php/cards/dt2/_24026.php` | Stub — *When Irving joins a posse, gain 1 GR* (same event; Pattern A next). |
| `modules/php/cards/dt2/_24093.php` + `States/dt2/State_24093.php` | **Canonical posse-join pay-or-discard.** Enqueue when stash can pay; 0 GR auto-discards; `openPending24093Window` after every join drain; resume hub `5024093`. JPG flavor (Jessica), not classic dtdb. |
| `modules/php/ShootoutTrait.php` (`queueJoinPossePay24093`, `openPending24093Window`, `st24093Resume`, `endShootoutIfAnyPosseEmpty`, `removeDudeFromJobPosseIfPresent`) | Pending offer, jumpToState hop, resume tokens, empty-posse end. |
| `modules/js/OnEnteringState.dt2.js` (`showJoinPosse24093`) + `OnUpdateActionButtons.dt2.js` (`refreshJoinPosse24093Buttons`) + `PlayerActions.js` (`onPay24093` / `onDiscard24093`) | Pay only when `canPay`; Discard always; panel highlight in a shootout. |
| `modules/php/cards/dt2/actions/Action_24163.php` / `Action_24145.php` | Ability-join callers: `setUsed` **then** `openPending24093Window(RESUME_24093_SHOOTOUT_PLAYS)`. |
| `tests/regression/dt2/_24093_Test.php` | Offer vs 0 GR, Pay/Discard, leader auto-join before panel, empty leader posse ends shootout, job begin waits, zombie pays. |
| `modules/php/cards/dt2/_24103.php` | **Canonical side-gated join + shootout-lifetime Stud.** `side === 'mark'` only; `markDudeStudUntilShootoutEnd`; static `placeCondition24103` / `clearCondition24103(+ByDudeId)` (hover Condition + board icon). |
| `modules/php/ShootoutTrait.php` (`markDude…` / `unmarkDude…` / `clearStudUntilShootoutEnd`, `getEffectiveBulletType`, `getShootoutPanelBulletTypeOverrides`) | Per-dude Stud-until-end source of truth + panel merge. |
| `modules/php/JobTrait.php` (`actLeaveJobPosse`, `clearJobState`, `stJobCheckOpposition` payload) | Unjoin undo (mark side, after unboot refund), no-shootout leak guard, override in `shootoutStarted`. |
| `modules/js/Utilities.js` (`createDudeBulletsBadgeHtml`, `withShootoutPanelBulletType`) + `Notifications.js` (`notif_condition24103*`, `repaintDudeBulletsAfterStudCondition`) | Condition-driven board icon; `_bulletTypeOverridden` precedence. |
| `tests/regression/dt2/_24103_Test.php` | Both sides × shootout/job, real `actJoinJobPosse`/`actLeaveJobPosse`, payload assertions, Condition lifecycle. |
| `modules/php/cards/dt2/_24001.php` … | Constructor-only dude field layout when Text is not wired. |

## Outfit exemplars (Action / Nightfall / Conditions)

When Pattern B or Conditions are needed, mirror create-outfit — do not reinvent:

| Need | Start from |
|---|---|
| Noon Boot Actin' + Nightfall | `_24012` + `Action_24012` |
| Multi-step Noon | `_24009` + `State_highNoon24009*` |
| Bounty / Wanted | `Action_24009` + Utilities wanted badge |
| Hover pending stamp | `_24012` Conditions |
| Temporary Condition + board icon + Production clear | `_24079` Ike (Rowdy) |
| Temporary CP until leave location / end of turn | `_24081` Lawrence (`TurnControl`) |

## Which exemplar to mirror

| You are implementing… | Start from |
|---|---|
| "While has a CP / bounty ≥ N → +stat" | `_24082` + `getAbility*Bonus($game)` in refresh ([pattern-a.md](pattern-a.md) § Miranda) |
| "While has a Mystical goods → +influence" / "While has a Melee Weapon, he is a stud" | `_24070` + `getAbilityInfluenceBonus` / `getAbilityShooterOverride` ([pattern-a.md](pattern-a.md) § Erik) |
| "bullet bonus equal to the highest skill rating in play" | `_24045` + `getAbilityBulletBonus($game)` + `moveCard` refresh + `EventDudeKeywordChanged` ([pattern-a.md](pattern-a.md) § Bobo) |
| Whenever/When joins a posse (mill / GR / stud) | `_24095` + `EventDudeJoinedPosse` |
| Whenever joins a posse, pay N or discard him | `_24093` + pending offer / resume hub — [pattern-a.md](pattern-a.md) § Ramiro. **Not** Nightfall `EventTransition`. |
| Join with side/context gate ("mark's posse", "opposing a job") | `_24103` (`side === 'mark'`) — [pattern-a.md](pattern-a.md) § Jacqueline |
| Noon Job printed on a Dude / "ace the mark" | `_24090` + `Action_24090` + [pattern-c.md](pattern-c.md) (hand Jobs: `create-action` `_24216`) |
| "Costs N less …" | `_24090` `getEffectiveCost` + hand overlay ([pattern-c.md](pattern-c.md)) |
| Anything keyed to Wanted dudes / bounty amount | `setBountyOnDude` + `EventDudeBountyChanged` / `BecameWanted` / `NoLongerWanted` |
| "Becomes a stud/draw until the end of the shootout" | `_24103` + `SHOOTOUT_STUD_UNTIL_END` (vs Dave: this round only) |
| Join-granted state that must undo when the Dude leaves a forming job posse | `_24103` + `actLeaveJobPosse` (after unboot refund) |
| Deck mill / look at top N | `discardTopCardsFromPlayerDeck` (+ Arnold `_24027` text later) |
| Kung Fu / typed keyword rating | `getKeywordRating` → folded into `ModifiedValue` at `Dude::resetCard`; `getInPlayValue` / grit read that |
| Stats-only / stub Text | Any `_24xxx` constructor; Keywords via [keywords.md](keywords.md) |
| Noon / Shootout player choice | `_24078` (confirm self) + `_24015` (no-Boot Noon discard-card + move other dude, single-state multi-region pick) + `_24077` (card-effect call-out / multi-mode dude pick + move on adjacent accept) + create-outfit `_24012` / `_24009` (pick / multi-step) |
| Shootout reveal forced trigger ("opponent reveals a cheatin' hand") | `_24077` `handleEvent` on `EventCheatinHand` (fired in `stShootoutReveal` after `clearShootoutHandRankMods()`). If the text still raises when own hand is cheatin', and "instead" upgrades the amount → `_24067` |
| Shootout reveal raise whose own-hand legality only upgrades the amount | `_24067` — [pattern-a.md](pattern-a.md) § Tommy. **Not** Bass's legal-hand early-return. **Not** Philip Lowball / play-hand discard. |
| Optional trait ("Whenever an opponent reveals a cheatin' hand … you may discard from your play hand") | `_24066` + `EventCheatinHand` + trait queue / check `128` — [pattern-a.md](pattern-a.md) § Philip. **Not** Bass posse gates. **Not** a React. |
| Noon Boot that targets a **deed** | `_24079` + `actinDeedIds` / `actSelectActinDeed` |
| Temporary stamp until after next Production | `_24079` Condition + EventHub `EventProductionPhaseEnd` sweep |
| Give / check **Rowdy** (bullets for deed control) | `isDeedRowdy` + board `.dt-card-rowdy` ([keywords.md](keywords.md)) |
| "Ace to cover casualties → reduce remaining by N" | `_24042` `getCasualtyAceRemainingReduction` + ShootoutTrait `aceBonus` (base exact / bonus partial-fill; not `EventDudeAced`) — [pattern-a.md](pattern-a.md) + [wiring.md](wiring.md) |
| One Dude contests deed control with **his** bullets (deed not Rowdy) | `_24094` `contributesBulletsToDeedControl` in `getControlContestTotalsAtDeed` |
| Board reminder for bullets-for-control (no Condition) | `_24094` props + location gate + `dudeBulletsForControlChanged` via `moveCard` ([wiring.md](wiring.md)) |
| Confirm-only Shootout → Stud until shootout end | `_24094` + `Action_24094` + `markDudeStudUntilShootoutEnd` (gate opposing posse size at use; no Jacqueline Condition) |
| Shootout ability that **counts** wanted opposing dudes (no target) | `_24071` `hasWantedOpposingDude` — **no** protection check |
| Shootout ability that **affects** an opposing dude | `_24076` / `_24181` — **yes** `canOpposingShootoutAbilityAffectDude` |
| `Shootout Repeat` / "once per shootout" + shootout bullet bonus | `_24071` + `Action_24071` (`isRepeat`, `isOncePerShootout`, `markResolvedAbilityUsed`, `SHOOTOUT_REPEAT_SPENT`, `addShootoutBulletsToDude`; hub `dudeBulletsChanged`, caller `message` log) |
| Shootout "give one opposing wanted dude −N bullets" | `_24076` + `Action_24076` + panel pick (`getOpposingTargetIds`, `canOpposingShootoutAbilityAffectDude`, `addShootoutBulletsToDude(..., -N)`) — [pattern-b.md](pattern-b.md) § Hattie |
| Panel bullet pulse for **per-dude** Stud/Draw | `getShootoutPanelBulletTypeChanges` — pulse only changed ids (not every badge) |
| Temporary CP "until he leaves … / end of the turn" | `_24081` + `TurnControl` / `TurnControlLocation` ([pattern-b.md](pattern-b.md)) |
| "A deed you own / do not own" | Gate on `Deed::OwnerId` (not `ControllerId`) — `_24081` |
| Permanent CP on a Dude | `_24078` / Sloane `_24012` → `BonusControl` (never TurnControl) |
| Resolution (cheatin' / hand rank) | `_24085` + Resolution hub `actShootoutResolutionChosen` + `PokerHand` modified-rank compare |
| Shootout Hex / skill-test cast (on a Spell) | [`create-spell`](../create-spell/SKILL.md) `_24181` — not a Dude Action |
| React after casting a Shootout Hex | `_24086` + `React_24086` + `EventHexCastResolved` + `finishShootoutHexCast` |
| Any-phase printed React | `_24126` + `playerReaction` hub — [`create-deed` pattern-react](../create-deed/pattern-react.md); do not clone Dave |
| Shootout ability changes Stud/Draw | `_24086` + `notifyShootoutPanelBulletTypes` (panel only; see wiring) |
| Continuous "he is a stud" from attached goods (not shootout-only) | `_24070` `getAbilityShooterOverride` + board `getDudeAttachmentBulletType` (same visibility as revolver `_24156`) |

## 7s structure-only exemplars (do not copy lore / recipes)

| 7s area | Doomtown analogue |
|---|---|
| Corncob end-of-Planning mill in `handleEvent` | `_24095` posse-join mill |
| `create-character` Pattern A progressive disclosure | This skill's pattern-a / keywords / wiring / checklist |
| Character Action + expansion JS | Dude Pattern B → Outfit Actin' / `.dt2` layers |
| Conditions / Soline–Tomoe | `Card::$Conditions` (create-outfit) |

Do **not** use 7s `create-character` ability shape tables as Doomtown rules — only skill *layout* and BGA wiring habits.
