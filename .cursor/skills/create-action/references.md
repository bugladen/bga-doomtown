> Part of **create-action**. Open from [SKILL.md](SKILL.md) to pick an exemplar — mirror rather than invent.

## Reference implementations

| File | What it demonstrates |
|---|---|
| `modules/php/cards/Action.php` | Card type shell (`TypeCode = action`). |
| `modules/php/cards/actions/HandAction.php` | Hand availability, Cost, `isJob` / `RequiresLeaderSelected`, Actin' props. |
| `modules/php/cards/dt2/_24216.php` | **Canonical Action card** — Mugging constructor + `IHasActions`. |
| `modules/php/cards/dt2/actions/Action_24216.php` | **Canonical Noon Job HandAction** — trigger transition, mark, boot attachments, success + ace. |
| `modules/php/States/dt2/State_highNoon24216.php` | Mark select (`4024216`). |
| `modules/php/States/dt2/State_highNoon24216Boot.php` | Pre-job multi-select boot attachments (`5024216`). |
| `modules/php/States/dt2/State_highNoon24216Ace.php` | Post-success optional ace (`6024216`). |
| `modules/php/JobTrait.php` | Leaders, marks, attachments, 4-step form, oppose, opposition check, shootout branch, discard, resolve. |
| `modules/php/FrameworkActionsTrait.php` | Actin' hand branch, chooseLeader, `payAndTriggerInHandAction`. |
| `modules/php/world/events/EventActionTriggered.php` | After pay — card listens and queues transition. |
| `modules/php/cards/dt2/_24223.php` | **Canonical non-Job / multi-ability hand Action** — Belligerence (two `HandAction`s, `RequiresLeaderSelected = false`). |
| `modules/php/cards/dt2/actions/Action_24223_1.php` | Noon wanted-dude target + `NextNoonBullets`/`NextNoonInfluence` ("until Noon next turn" via `EventHighNoonBegin`). |
| `modules/php/cards/dt2/actions/Action_24223_2.php` | Ability-level `Pay 1 Ghost Rock` via `getTotalGhostRockCost()`, `addBountyToDude` + `EventCardUnbooted`. |
| `modules/php/States/dt2/State_highNoon24223_1.php` / `_2.php` | Post-pay target-select GameStates (no `actBack`, `findAction` via `JOB_CARD_ID`/`JOB_ACTION_ID`). |
| `modules/php/cards/dt2/_24224.php` + `Action_24224.php` | **Canonical hand Cheatin' Resolution** — Coachwhip! (`isResolutionAction` + `isCheatinResolutionAction`, Gamblin' boot + Shootout ace, legal-hand chooser switch). |
| `modules/php/States/dt2/State_cheatinResolution24224.php` | Shared target-select GameState (`4024224`) returning to `SHOOTOUT_RESOLUTION_CHECK` or `GAMBLIN_CHEATIN_RESOLUTION_NEXT` (not the play states directly). |
| `modules/php/cards/dt2/_24240.php` + `Action_24240.php` | **Cheatin' Resolution that replaces draw-hand cards** — This'll Hurt in the Mornin' (`setUsed` on announce, live legality gate, owner-based discard and draw, all discards before draws, per-card pay-or-ace, reshuffle ruling, custom choice logs). |
| `modules/php/States/dt2/State_cheatinResolution24240.php` / `…Pay.php` | Multi-card pick from a revealed draw hand (`4024240`) and looping opponent follow-up (`5024240`, `'stay'`). |
| `modules/php/world/events/EventDrawHandCardsReplaced.php` | Draw-hand replacement sync; `EventHub::handleDrawHandCardsReplaced` refreshes the hand, deck counts, and owner discard piles. |
| `modules/js/OnEnteringState.dt2.js` `mount24240Panel` | Panel above the local hands for showing or picking an opponent's revealed draw-hand cards. |
| `modules/php/cards/dt2/_24257.php` + `Action_24257.php` | **Canonical hand Resolution (not Cheatin')** — Point Blank (`isResolutionAction` only; `actBack` before confirm/discard; boot non-token stud in posse; opponent aces a lower-bullet posse dude). |
| `modules/php/States/dt2/State_shootoutResolution24257.php` | Caster stud pick (`4024257`) with Back to `SHOOTOUT_RESOLUTION`. |
| `modules/php/States/dt2/State_shootoutResolution24257Ace.php` | Opponent ace pick (`5024257`); restore caster, then `advanceShootoutResolutionAfterPlay`; `'end'` on empty posse. |
| `modules/php/cards/dt2/_24226.php` + `Action_24226.php` + `State_highNoon24226.php` | **Canonical turn-long Condition hand Noon Action** — Hiding in the Shadows (`RequiresLeaderSelected = false`, `Game::HIDING_IN_THE_SHADOWS_CONDITION`, `EventHub` Nightfall sweep, `ShootoutTrait::canOpposingShootoutAbilityAffectDude`). |
| `modules/php/cards/dt2/_24235.php` + `Action_24235.php` + `State_highNoon24235.php` | **Canonical `Noon Job, Boot:` hand Action** — Kidnappin' (`bootsLeaderToStart`, `isJobLeaderPosseValid` bullet check, `onDudeJoinedLeaderJobPosse` / `onDudeLeftLeaderJobPosse` +1 bounty, `discardDudeFromPlayByEffect`). |
| `modules/php/cards/dt2/_24236.php` + `Action_24236.php` + `State_shootout24236.php` | **Canonical hand Shootout Action** — Pinned Down (`isShootoutAction`, `getAvailableShootoutActionsForPlayer`, `actBack` before commit/discard, `Dude::$ShootoutBullets` / `addShootoutBulletsToDude`, stackable `SHOOTOUT_PINNED_DOWN_DUDES`, `clearShootoutState` cleanup). |
| `modules/php/cards/dt2/_24228.php` + `Action_24228.php` + `State_shootout24228.php` | **Dual-pick hand Shootout Action** — Pistol Whip (unbooted own posse dude + opposing posse dude in one GameState, reload after `EventCardBooted` before `addShootoutBulletsToDude`, `sendOpposingDudeHomeBootedByAbility` → `'end'` on empty posse, `clearAllShootoutBullets`). |
| `modules/php/cards/dt2/_24231.php` + `Action_24231.php` + `State_shootout24231.php` | **Dual-pick hand Shootout Action (no boot)** — Faster on the Draw (`ownDudeIds` includes booted posse dudes; `+1` / `-2` `ShootoutBullets`; `hasKeyword('Deputy')` → `markDudeStudUntilShootoutEnd`; no send-home `'end'` hop). |
| `modules/php/cards/dt2/_24221.php` + `Action_24221.php` + `State_shootout24221.php` | **Hand Shootout modal (caster chooses effect)** — Sun in Yer Eyes (panel pick any dude in the shootout; `-2` or `markDudeDrawUntilShootoutEnd`; optional 1 GR Both only when both effects are legal; skip no-op modes). |
| `modules/php/cards/dt2/_24220.php` + `Action_24220.php` + `State_shootout24220.php` | **Hand Shootout join-from-outside** — The Stakes Just Rose (board-seat pick of an own in-play dude not already in the posse; `joinDudeToPosseByAbility` without Form Posses nearby/boot; `markDudeStudUntilShootoutEnd`; Ramiro `RESUME_24093_SHOOTOUT_PLAYS` hop). |
| `modules/php/ShootoutTrait.php` `joinDudeToPosseByAbility` | Ability posse join: move if needed, keep boot state, Private bounty, `EventDudeJoinedPosse`. Pinto `_24163` / La Quema `_24145` / Stakes `_24220`. |
| `modules/php/cards/dt2/_24238.php` + `Action_24238.php` + `State_highNoon24238.php` | **Canonical hand Noon card-effect callout** — Bounty Hunter (`RequiresLeaderSelected = false`, opposing wanted mark including home, `spawnGunslingerTokenAtLocation`, `CALL_OUT_*`, cannot-refuse `callOutAccept` → `SHOOTOUT_BEGIN`). |
| `modules/php/ShootoutTrait.php` `spawnGunslingerTokenAtLocation` | Noon Gunslinger enter at a play location (not posse / not job). Shootout spawn: `spawnGunslingerTokenInPosse`. Job spawn: `spawnGunslingerTokenInJobLeaderPosse`. |
| `modules/php/cards/dt2/actions/Action_24077.php` | Dude Noon callout reuse of `CALL_OUT_*` / respond vs booted accept (Bass Reeves). Hand Actions that **may** be refused should follow this hop, not `_24238`'s forced accept. |
| `tests/regression/dt2/_24216_Test.php` | Hand Job happy path, Used, discard, job shootout args. |
| `tests/regression/dt2/_24223_Test.php` | Non-Job multi-ability availability, extra GR cost, Nightfall persistence + High Noon expiry, bounty+unboot. |
| `tests/regression/dt2/_24224_Test.php` | Gamblin' legal/cheatin' chooser, Shootout ace + posse removal, one-per-cheatin'-player & skip gates. |
| `tests/regression/dt2/_24240_Test.php` | Draw-hand replacement in both windows, mixed pay/ace, 0 stash, cheatin' caster skip, invalid picks, owner-based pile sync, reshuffle cases, choice logs. |
| `tests/regression/dt2/_24257_Test.php` | Hand Resolution scanner gates, token/Draw/booted/equal-bullet rejects, Hiding does not block, Back leaves hand, confirm boot + opponent ace, empty-posse `'end'`. |
| `tests/regression/dt2/_24226_Test.php` | Own-dude target, Condition stamp + Nightfall clear, opposing Shootout ability & attached-goods protection. |
| `tests/regression/dt2/_24235_Test.php` | Hand `Noon Job, Boot:` leader boot, join/leave bounty, bullet-requirement pass/fail, discard mark + bounty award. |
| `tests/regression/dt2/_24236_Test.php` | Hand Shootout Action availability, opposing protection, `actBack`, first-casualty enforcement, stacking `-3` `ModifiedBullets` on shooter, shootout-end cleanup. |
| `tests/regression/dt2/_24228_Test.php` | Dual-pick hand Shootout Action availability (unbooted own posse + opposing protection), boot + `-1` `ShootoutBullets`, send opposing dude home booted, empty-posse `'end'` transition, `clearAllShootoutBullets`. |
| `tests/regression/dt2/_24231_Test.php` | Dual-pick Shootout Action: booted own dude still legal, opposing protection, non-Deputy `+1`/`-2` without Stud, printed Deputy Draw → Stud, granted Deputy → Stud, `-2` clamp at 0, shootout-end restore, `actionUsed` `[true, false]`. |
| `tests/regression/dt2/_24221_Test.php` | Modal Shootout Action: own + opposing targets, Hiding protection, each mode, Both pays 1 GR, Both hidden at 0 stash or when only one effect is legal, no-op modes rejected, Back leaves hand, Draw-until-end overrides Stud-until-end, shootout-end restore. |
| `tests/regression/dt2/_24220_Test.php` | Join-from-outside Shootout Action: already-in-posse / opposing excluded; booted / adjacent / far own dudes legal; adjacent and far joins move without booting; already-booted stays booted; Draw → Stud until shootout end; Back leaves hand; Ramiro 24093 window. |
| `tests/regression/dt2/_24238_Test.php` | Hand Noon callout: Cost 2 + opposing wanted availability, discard on announce, `actionUsed` true then false, home mark cannot refuse, token leader seed, shootout-end token removal. |

## Stub Action cards (Text only — wire next Jobs from here)

Many `modules/php/cards/dt2/_242xx.php` already `extends Action` with printed Noon Job text (e.g. `_24211`, `_24246`, `_24255`). Dude-printed Jobs: `_24073`, `_24090`, … — use JobTrait after mark; leader rules differ.

## Which exemplar to mirror

| You are implementing… | Start from |
|---|---|
| Noon Job from hand (mark opposing dude) | `_24216` end-to-end |
| Pre-job “boot N attachments” | `Action_24216::resolveBootAttachments` + Boot GameState |
| Post-success optional ace / send home | `resolveJobSuccess` + Ace GameState / `sendDudeHomeBooted` |
| `Noon Job, Boot:` / posse requirement / join side effects / discard mark | `_24235` (`bootsLeaderToStart`, `isJobLeaderPosseValid`, `onDudeJoinedLeaderJobPosse` / `onDudeLeftLeaderJobPosse`, `discardDudeFromPlayByEffect`) |
| Mark a deed / Town Square / location | New mark GameState; still `beginJobAfterMarkEffects` after mark locked |
| In-play Dude/Deed Job | JobTrait + in-play Actin' `CardAction` (not HandAction); forced leader if on a Dude |
| Non-Job hand Noon Action / multi-ability / extra GR cost | `_24223` (`Action_24223_1`, `Action_24223_2`, `getTotalGhostRockCost`, `NextNoon*`, `State_highNoon24223_*`) |
| Turn-long Condition / protection from a discarded hand Noon Action | `_24226` (`Action_24226`, `State_highNoon24226`, `EventHub` `EventNightfallRefresh` sweep, `condition24226Started`/`Ended`, `canOpposingShootoutAbilityAffectDude`) |
| Hand Cheatin' Resolution (Gamblin' + Shootout) | `_24224` (`Action_24224`, `State_cheatinResolution24224`, `GAMBLIN_CHEATIN_RESOLUTION`, `CHEATIN_RESOLUTION_CONTEXT`) |
| Cheatin' Resolution that discards / replaces draw-hand cards (e.g. `_24214`) | `_24240` (`Action_24240`, `EventDrawHandCardsReplaced`, `syncGamblinHandLegality`, `mount24240Panel`) |
| Per-card "pay you N ghost rock or ace the card" | `_24240` (`pendingCardIds`, `State_cheatinResolution24240Pay`, `transferPayment`, `aceCardFromPlay` with custom log) |
| Hand Resolution (Shootout only; opponent follow-up ace) | `_24257` (`Action_24257`, `State_shootoutResolution24257` + `_Ace`, `isResolutionAction` only, `actBack` before confirm, restore caster before advance) |
| Hand Shootout Action (panel target, shootout-scoped stat/condition) | `_24236` (`Action_24236`, `State_shootout24236`, `isShootoutAction`, `Dude::$ShootoutBullets`, `clearShootoutState`) |
| Hand Shootout Action (dual panel pick: own posse + opposing posse, send home booted) | `_24228` (`Action_24228`, `State_shootout24228`, `sendOpposingDudeHomeBootedByAbility`, `clearAllShootoutBullets`) |
| Hand Shootout Action (dual panel pick, no boot; your dude `+N` / opposing `-N`; Deputy becomes stud) | `_24231` (`Action_24231`, `State_shootout24231`, booted own posse dudes legal, `hasKeyword('Deputy')`, `markDudeStudUntilShootoutEnd`) |
| Hand Shootout Action (caster modal: `-N` or become a draw; optional GR for both) | `_24221` (`Action_24221`, `State_shootout24221`, `modesByDudeId`, `markDudeDrawUntilShootoutEnd`, Both only when both effects are legal) |
| Hand Shootout Action (join one of your dudes from outside the shootout; become a stud) | `_24220` (`Action_24220`, `State_shootout24220`, board seats, `joinDudeToPosseByAbility`, `markDudeStudUntilShootoutEnd`, Ramiro hop) |
| Hand Noon card-effect callout / Gunslinger token enters and calls out / cannot refuse | `_24238` (`Action_24238`, `State_highNoon24238`, `spawnGunslingerTokenAtLocation`, `CALL_OUT_*`, `callOutAccept`) |
| Hand Noon callout that **may** be refused | Stage `CALL_OUT_*` like `_24238`, but hop to `HIGH_NOON_CALL_OUT_RESPOND` unless the mark is booted (Bass `_24077`) |
| Job shootout panel / public location | `getShootoutClientState` job fields + `describePublicPlayLocation` |

## Related journals (WHYs)

| Note | Topic |
|---|---|
| `.cursor/journal/2026-12-09-03-mugging-24216-jobs.md` | Actin' merge, Job sequence, UX (Join/Next, Job Shootout, Tippy, public homes) |
| `.cursor/journal/2026-12-09-05-inhand-action-pay-state.md` | Collapsed pay seat; World/`setUsed` trap; FakeGame stash |
| `.cursor/journal/2026-12-09-04-high-noon-jobs-explore.md` | Pre-Mugging map of Noon hand plays |
| `.cursor/journal/2026-12-23-04-action-24226-hiding-in-the-shadows.md` | Turn-long Condition + Nightfall `EventHub` sweep + Shootout protection rulings |
| `.cursor/journal/2026-12-23-07-action-24235-kidnappin.md` | Hand `Noon Job, Boot:`, `isJobLeaderPosseValid`, join/leave bounty hooks, `discardDudeFromPlayByEffect` |
| `.cursor/journal/2026-12-23-13-action-24236-pinned-down.md` | First hand Shootout Action, `actBack` before commit/discard, `Dude::$ShootoutBullets`, stackable shootout globals |
| `.cursor/journal/2026-12-23-15-action-24228-pistol-whip.md` | Dual-pick hand Shootout Action, reload after `EventCardBooted`, `sendOpposingDudeHomeBootedByAbility` → `'end'`, `clearAllShootoutBullets` sweep |
| `.cursor/journal/2026-12-29-01-action-24238-bounty-hunter.md` | Hand Noon callout, Gunslinger Noon spawn, cannot-refuse skip, opposing wanted + home, Used cleared on discard |
| `.cursor/journal/2026-12-30-01-action-24231-faster-on-the-draw.md` | Dual-pick Shootout without boot; posse presence for "your dude"; Deputy `hasKeyword` + `markDudeStudUntilShootoutEnd` |
| `.cursor/journal/2026-12-30-08-action-24257-point-blank.md` | Hand Resolution (not Cheatin'); pre-commit Back; opponent must-ace state; Hiding does not apply; restore caster before Resolution advance |
| `.cursor/journal/2026-12-30-10-action-24221-sun-in-yer-eyes.md` | Hand Shootout modal; Draw-until-end last-applied vs Stud; skip no-op modes; optional GR is not card Cost; Both hidden when only one effect is legal |
| `.cursor/journal/2026-12-30-12-action-24220-stakes-just-rose.md` | First 24220 ship (nearby+boot guess — superseded) |
| `.cursor/journal/2026-12-30-13-rules-ability-posse-join-boot.md` | Ability join is Cards Rule All: no Form Posses nearby/boot; `joinDudeToPosseByAbility`; board seats until in posse |
| `.cursor/journal/2026-12-30-15-action-24240-hurt-in-the-mornin.md` | Draw-hand replacement; unclickable picker (`pointer-events`); discard pile sync; reshuffle ruling; explanatory pay/ace logs |

## 7s structure-only (do not copy recipes)

| 7s | Doomtown |
|---|---|
| Risk / In-Hand Action + Wealth pay seat | `HandAction` + atomic Stash deduct |
| Risk `ActionTriggered` → transition | `EventActionTriggered` → `EventTransition` |
| Character In-Play Action choose list | High Noon **Actin'** (hand + in-play together) |

Do **not** reintroduce a dedicated hand-pay GameState “for uniformity.”
