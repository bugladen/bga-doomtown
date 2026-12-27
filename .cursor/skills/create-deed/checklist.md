> Part of **create-deed**. Run before marking a Deed done.

## When you finish

1. **Text clauses** — each printed clause maps to exactly one pattern (constructor stats / Pattern A / Pattern B). Cost / Control / Production are not a "pattern."
2. **Art check** — Title, Cost, Control, Production, Keywords, Text match the card JPG / DTDB; `Code` / `Number` / `Image` match the filename. Watch Cost↔Production OCR swaps, Cost↔Control swaps (`_24141` first glance said Cost 1 / Control 3; printed is Cost 3 / Control 1), **and** Control chip ↔ Production skull (`_24122`). Layout: top circle Control, bottom-left Cost, bottom-right Production skull. Stub Text can disagree with art (`_24110` "booted" vs printed "unbooted"). Do not invent "nearby" or "opposing" when Text omits them.
3. **`resetCard()`** after setting Control / Production (syncs ModifiedControl / ModifiedProduction / ModifiedValue).
4. **Keywords** — Private / Public / Out of Town / Rowdy / trait tags (Ranch, …) per [keywords.md](keywords.md); prefer `hasKeyword` / `countOtherInPlayDeedsWithKeyword` over custom parsers.
5. **i18n** — Title, Text, Keywords, Action `Name`, state descriptions, UserException messages, notify logs use `clienttranslate`. Log card names use `getInjectCode()` / `*_inject_code` (not Titles; not in `i18n`).
6. **Controller Noon** — `implements IHasActions` + `ActionTrait` + `Action_NNNNN` in `$this->Actions`. Boot/Pay gated in `isAvailableToPlayer` on a **real legal set**.
6b. **Reacts** (if any) — `IHasReacts` + `React_NNNNN`; not methods on the Deed class.
6d. **Controller Shootout** (if printed) — `isShootoutAction() === true`, gate on `SHOOTOUT_ACTIVE` + `getShootoutSideForPlayer`, `"NNNNN"` under `SHOOTOUT_PLAYS` in `states.inc.php`, dispatch in `transitionToChosenShootoutAction`, finish with `advanceShootoutPlaysAfterPlay()`. For "nearby deed", require `str_starts_with($shootoutLocation, 'Deed-')` + self or `areLocationsAdjacent` (excludes Town Square/Homes). For Gunslinger tokens, reuse `spawnGunslingerTokenInPosse()` (cleanup in `stShootoutEnd` + `EventHub` Token→`'removed'`). Exemplar: `_24118`.
6c. **Used** — `setUsed($game, true)` + `runEvents` (not bare `$action->Used = true`); if `$owner` was reloaded from DB after `EventCardBooted`, resolve the matching `$candidate->Id === $this->Id` on the reloaded `$owner` before calling `setUsed` (`_24114` stale-`$this` trap); Nightfall refresh on `CardAction`. `.cursor/rules/ability-used.mdc`.
7. **`__wakeup`** — skip while pre-production / Studio testing.
8. **Actin' hub** — never short-circuit `actActin`; add `instanceof` in `transitionToChosenNoonAction`.
9. **Street Actin' discovery** — deed Actions must appear via `getInPlayCardsWithActionsForPlayer` → `getAllInPlayDeeds()` (already framework — regression proves it). Do not move streets into `getAllPlayLocations()`.
10. **Hover** — `Deed::getPropertyArray` exposes Actions when `IHasActions` (keep base Deed behavior).
11. **Hub keys** — `"NNNNN"` on `HIGH_NOON` **and** `HIGH_NOON_ACTIN_CHOOSE_ACTION`. Multi-step step 2 is **not** a hub key.
12. **GameState** — under `States/<expansion>/`, unique ids (`4`+code / `5`+code / `6`+code / `7`+code), `zombie()`, named transitions (`'next' => States::HIGH_NOON`). `findAction()` matches `Game::CHOSEN_ACTION` first for multi-copy deeds (`_24114`). Hand args go in `'_private' => [$pid => ['hand' => $game->getCardPropertiesInPlayerHand($pid), ...]]`, never public `$args['hand']` (`_24117`). Grep + `States_Integrity_Test`.
13. **JS** — enter owns highlights; button updates **only** refresh; leave clears; `PlayerActions.js` for new `act*`.
14. **Mid-flow Back** — step 2 clears pending + `nextState('back')` without `Game::actBack()`.
15. **Boot cost** — `EventCardBooted` only for the generic boots log (no duplicate message notify). Flavor messages OK if they are different sentences. If the printed effect also boots a Dude (`_24121` / `_24123`), queue both events and expect two `cardBooted`. Eligible boot-effect targets must be unbooted.
16. **Bounty / Wanted / Permanent CP / Ghost Rock** — `addBountyToDude` / `setBountyOnDude`; `dudeBountyChanged` with full `dude` props; drain Wanted edges before advancing. For permanent CP on a dude (`_24123`), use `addBonusControlToDude` + explicit `dudeControlChanged` (`EventHub` does not notify on `EventCardControlChanged`), reload between chained event drains, and assert `BonusControl` survives Nightfall. For GR gain from a deed, use `addGhostRockToStash` + `stash` notify with `card_id` (`_24114`) so `notif_stash` animates GR flight from `#card-{id}` to Stash.
16c. **Play hand + draw a card** (if printed) — `"your hand"` counts `Hand-{pid}` only, not `GamblingHand`. Gate the printed hand-size **If** and "can draw" (deck or discard nonempty) in `isAvailableToPlayer` before offering Boot (`_24125`). Draw with `playerDrawCard`; private `drawCard` + public `message` + `notifyPlayerDeckCount`. Assert gambling-hand cards do not trip the gate, and discard-only still draws after reshuffle.
16b. **Noon duration, TurnInfluence & TurnBullets** — Cardinal rule: Noon abilities last until end of turn (Nightfall), Shootout until end of shootout, Reacts/Resolutions specify.
- ±influence: `addTurnInfluenceToDude` (`TurnInfluence` → `EventCardInfluenceChanged` + `applyDeedControlCheck`). EventHub sends `dudeInfluenceChanged` (target controller's `player_id`, `dude` props, `control`, `influence`); the Action logs a `message`. Zero `TurnInfluence` without pre-mutating `ModifiedInfluence` in `clearTurnInfluenceOnDude` so Nightfall expiry emits `EventCardInfluenceChanged`. Exemplar: `_24112`.
- ±bullets: `addTurnBulletsToDude` (`TurnBullets` → `EventCardBulletsChanged` + `applyDeedControlCheck` + `dudeBulletsChanged` with `refreshTooltipForCard`). Zero `TurnBullets` without pre-mutating `ModifiedBullets` in `clearTurnBulletsOnDude` so Nightfall expiry emits `EventCardBulletsChanged`. Stamp a hover `Condition` (`Game::*_CONDITION`, mirrored on `FakeGame`) and clear it at Nightfall. In World-spy tests, call `buildWorld()` before `addCardToWorld($spy)`. Exemplar: `_24116`.
17. **Owner vs Controller & Unique** — Controller Noon uses `ControllerId`; "own" / "do not own" uses `OwnerId`. Deeds are Unique by default **per owner** (plus own Boot Hill) via `isUniqueTitleAlreadyInPlay($title, $id, $playerId)` — test multi-copy stacking in a 3-player game with distinct owners, never two Unique copies under one player (`_24124`).
18. **Pattern A continuous CP / production / cost modifier** (if printed) — `getAbilityControlBonus` (refresh on deed enter/leave; `playDeed` uses `ModifiedControl` for `control_gained`; skip duplicate notify on the new deed; `deedControlPointsChanged` ≠ `deedControlChanged`), `getAbilityProductionBonus` (`refreshDeedAbilityProduction` on build, control flip, goods attach/discard; `notif_deedProductionChanged` reuses `updateDeedInPlayStats` — `_24117`), or `getOtherPlayerDeedCostIncrease` (`Deed::getEffectiveCost` + `getCostIncreaseSources` for the `playDeed` log + `notifyAllPlayersHandCostsChanged` on build/discard/boot/unboot/control-flip + `getHandPropertyArray` on all draw sites — `_24124`). For "When a shootout starts", listen to `EventShootoutStarted` (`$event->world->queueEvent(...)`, guard `$this->isInPlay() && !$this->Booted`).
18b. **Gadget inventing via card effect & skill pulls** (if printed) — `getEligibleMadScientistsForPlayer($pid, false)` (DT2e p. 29: inventor can be at any location allowed by the card and does not need to control it; Gadget goods need not attach to inventor); `DeckTrait::startSkillPull()` + `completeSkillPull()` so `needed_pull` is logged before `cardPulled`; `discardGadgetFromHandOnFailedInvention()` on fail; reuse `renderJokerPullValueButtons()` in JS (`_24117`).
19. **Pattern A location value** (if printed) — `getValueBonusForDudesHere`; fold via `refreshDudeLocationValue` / `EventCardValueChanged`; hub log names source (`at` / `from` inject); Tippy Current Value updates on `cardValueChanged`. Do not invent Dude `BonusValue`.
19b. **Pattern A continuous influence on Dudes** (if printed) — `getInfluenceBonusForDude`; fold in `refreshDudeAttachmentBonuses` via `AppliedDeedInfluenceBonus` (keep it out of `Dude::getAbilityInfluenceBonus`). Chokes: `placeBuiltDeed` / Core, deed discard, `applyDeedControlCheck`, in-play `moveCard`, `persistDudeBooted`. **"at home"** = any `Home-*`. Deed booted still applies. Floor `ModifiedInfluence` at 0 after stacking. A later +influence goods attach must rebuild from printed + goods + deed bonus (do not flag ±N on the Dude). Canonical: `_24110`.
19c. **Pattern A Nightfall discard allowance** (if printed) — override `Card::getNightfallDiscardAllowanceBonus`; `getNightfallDiscardAllowance` already sums in-play deeds/dudes/home outfits on top of 1. No Actin' / Boot / Used / GameState. Controller = `ControllerId`. Trait while in play (booted still applies; hand copy silent). Do not cache the allowance. Announce from `handleEvent(EventNightfallBegin)` with inject code and the real `getNightfallDiscardAllowance` (stacked copies print the stacked total). Nightfall client already reads `args.allowance`. Canonical: `_24119`.
19d. **Pattern A location spell-cost reduction** (if printed) — override `Deed::getSpellCostReductionAtThisLocation`; fold via `getSpellCostReductionAtLocation` + `Spell::getEffectiveCostAtLocation` (floor 0). No Actin' / Boot / Used / GameState. **"Played"** = Learn a Spell at the caster's `Deed-{id}` seat. `canLearnSpell` / High Noon learnable ids use `Spell::getEffectiveCost` (cheapest attachable seat). `actAttachLearnSpell` pays the chosen dude's location. Select-dude uses `getAffordableSpellAttachableDudesForPlayer`. Overlay chokes: deed enter/leave/flip (already) plus Dude `moveCard` and `persistDudeBooted`. Trait while in play (booted still applies; hand copy silent). Do not change cast difficulty. Canonical: `_24120`.
19e. **Pattern B nearby low-value boot** (if printed) — single-step picker. **"at a nearby location"** = this Dude seat or `areLocationsAdjacent` (Town Square and homes included; not the Shootout `"nearby deed"` prefix). Any controller. Unbooted only. Value via `getValueForCardEffect($game, $deed->ControllerId)` so Cattle Market and Tusk count. Boot deed + dude via `EventCardBooted`. Canonical: `_24121`.
19f. **Pattern B via-effect move without booting** (if printed) — one GameState, dude + destination. **"your dude from this location"** = acting player's `ControllerId` at `Deed-{id}` only. Include already-booted dudes (p. 21 Example 1). **"another location"** = every other play location; `willBoot` false. Do not apply §4.6 boot-as-move-cost or the Boot-as-effect unbooted gate. Boot the deed only. `moveCard` + `moveDude` + `refreshDeedControlAfterMove`. Canonical: `_24141`.
20. **Regression** — `tests/regression/<expansion>/_NNNNN_Test.php` covers happy path, rejection, Actin transition (street discovery), multi-step, `getArgs()` on every `State_highNoonNNNNN*` class, Nightfall Used, hover actions, Private seat if keyword; Pattern A: alone vs another keyword, two-of-self, value enter/leave + cause log; Hustings-style: own vs opposing, booted Dude, booted deed still applies, away from home, opponent home, boot/unboot, move, leave play, control flip, 3-player stack, 0-inf floor, Miranda While log silent; Killer Bunnies-style: controller vs opponent allowance, booted still applies, hand silent, control flip, leave play, 3-player stack, `argNightfallDiscard` / `actNightfallDiscard` 0..allowance, Nightfall-begin log names controller + real allowance + inject; Mount Moriah-style: seat −N vs home/TS printed, min zero, booted deed still discounts, hand silent, learn at seat pays reduced / home pays printed, stash below printed still learns at seat, select-dude lists only affordable casters, overlay follows caster move/boot, control flip, 3-player seats independent; Nickel Night Inn-style: nearby TS / own Home vs opponent Home, value cap via `getValueForCardEffect`, Tusk opposing vs own, Cattle Market seat +3, skip already-booted, two `cardBooted`; Railroad Station-style: your dude here including booted, opponent here / yours elsewhere rejected, any other play location with `willBoot` false, unbooted stays unbooted, already-booted stays booted, one `cardBooted` + `moveDude`, control flip; run `php tests/run.php`.
21. **Journal** — `.cursor/journal/YYYY-MM-DD-NN-<slug>.md` with WHYs (nearby-or-not, nearby location vs nearby deed, value-for-card-effect, Boot-as-effect unbooted gate, via-effect move vs §4.6 / booted dude legal, "from this location" vs nearby, Boot timing, street Actin', duplicate log, "another Keyword", ModifiedValue source, Nightfall allowance query-not-cache, location spell cost cheapest-seat overlay).
22. **Pascal Case** — framework Pascal; printed files stay `_NNNNN.php`.
23. **Card-number identifiers** — JS/PHP actions and notifs use `NNNNN`, not titles.

## Quick smoke (manual / table)

### Pattern B (Controller Noon)
- Build / place deed on street; controller sees **Actin'** when legal.
- Actin' → action list → card state → Back returns to list.
- Multi-step: step 1 → step 2; Back from step 2 returns to step 1 (still in Actin'); deed still unbooted until mode Confirm.
- Resolve: one boots log line per booted card; Wanted strip / bounty updates; hover shows Used; Nightfall refreshes Used.
- Nickel Night Inn: Actin' only when an unbooted value-≤3 dude stands nearby (this seat, Town Square, adjacent Home). Confirm boots the Inn and that dude. A value-4 dude, a booted value-1 dude, or a dude at the opponent's Home does not light Actin'. Tusk on an opposing value-1 dude hides that target.
- Railroad Station: Actin' when you have a dude at this seat, even if that dude is booted. Confirm boots the Station and moves the dude to the chosen location without changing the dude's boot state. An opponent's dude here, or your dude elsewhere, does not light Actin'. Destinations include Town Square, homes, and other deeds.

### Pattern A (continuous — Cattle Market shape)
- Alone: ability CP stays at printed Control.
- Second Ranch (or second copy) in play: +N CP on board + panel; log / `deedControlPointsChanged`.
- Dude moves onto deed: log `${dude} gets +N value at ${deed}`; Tippy Current Value updates.
- Dude leaves: log `no longer gets +N value from ${deed}`; ModifiedValue / grit drop.

### Pattern A (continuous — Hustings shape)
- Build Hustings: opposing unbooted Dude at home loses 1 influence; badge pulses; panel Influence drops.
- Controller's own Dude at home stays at printed influence.
- Boot the opposing Dude, or move them off home: influence restores.
- Nightfall unboot at home: penalty returns.
- Hustings leaves play or flips controller: affected Dudes swap.

### Pattern A (Nightfall discard — Killer Bunnies shape)
- Without the deed: Nightfall discard allowance stays 1.
- Controller of an in-play Casino: allowance 2; opponent stays 1. Booted Casino still grants 2.
- Nightfall begin log names the controller and says they may discard up to the real allowance, with the deed inject badge.
- Flip control: the new controller gets the extra discard and the log names them.
- Casino in hand or after leaving play: no extra discard, no Nightfall-begin log.
- Controller may discard 0, 1, or 2 cards; 3 is rejected.

### Pattern A (location spell cost — Mount Moriah shape)
- Caster at the cemetery seat: Learn a Spell pays printed −1 (min 0). Home / other deeds pay printed.
- Stash below printed but enough for the discount: Learn button appears only when a matching caster stands at the seat.
- Select-dude hides a home caster the player cannot afford; attaching that home caster is rejected.
- Hand overlay shows the discounted price while an unbooted caster is at the seat; move or boot that caster restores printed.
- Booted cemetery still discounts. Cemetery in hand does not.
- Flip control: the new controller can learn there at the discount.

### Shared
- Private deed: foreign dude joining a posse there gains bounty (framework).
- Deed boot/unboot rotates smoothly (location-anchor CSS includes transform).
