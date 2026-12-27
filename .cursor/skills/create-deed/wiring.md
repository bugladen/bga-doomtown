> Part of **create-deed**. Open from [SKILL.md](SKILL.md) when adding states, JS, Actin' discovery, or tests.

## Street vs dude seats (read first)

| What | Where | Helper |
|---|---|---|
| Deed **card** | `StreetLeft-{pid}` / `StreetRight-{pid}` / Out of Town | `getAllInPlayDeeds()` |
| Dudes **at** the deed | `Deed-{deedInstanceId}` | `getDeedLocationName($id)` / `getAllPlayLocations()` |
| Town Square / homes | fixed / `Home-{pid}` | `getAllPlayLocations()` |

`getAllPlayLocations()` is **dude occupancy** (TS + homes + Deed seats). It deliberately does **not** list street piles.

### Actin' discovery (must include deeds)

`FrameworkActionsTrait::getInPlayCardsWithActionsForPlayer` walks:

1. Cards in `getAllPlayLocations()` (outfits at home, dudes at seats)
2. Attachments under controlled dudes
3. **`getAllInPlayDeeds()`** for `IHasActions` + matching `ControllerId`

WHY step 3: without it, Controller Noon on deeds never appears in Actin' (`_24113` first hit). Do **not** "fix" by adding streets to `getAllPlayLocations()`.

Regression: assert `actHighNoonActinChosen` → `"NNNNN"` transition with the deed on a street and a legal target.

### Hover / property array

`Deed::getPropertyArray` calls `addActionProperties` when `instanceof IHasActions` and `addReactProperties` when `instanceof IHasReacts` (same as Dude/Outfit). Tippy needs `actions[]` / `reacts[]` + `available` for Used strikethrough. Do not bypass or reimplement.

Hover `available` is `!Used` (`CardAbilityTrait::isAvailable`). It is **not** `isAvailableToPlayer`. A deed with no legal 2-CP target still ships `available: true` while unused; Actin' is what hides. First `_24111` metadata test asserted the opposite — do not repeat that.

## Backend wiring checklist

| Piece | Where |
|---|---|
| State constant | `modules/php/States.php` (`HIGH_NOON_NNNNN`, step 2 `5`+code) |
| GameState class | `modules/php/States/<expansion>/State_<name>.php` |
| Hub transition key | `states.inc.php` — `"NNNNN"` on **both** `HIGH_NOON` and `HIGH_NOON_ACTIN_CHOOSE_ACTION` |
| Actin dispatch | `FrameworkActionsTrait::transitionToChosenNoonAction` |
| Zombie | `zombie()` on the GameState class |
| Regression | `tests/regression/<expansion>/_NNNNN_Test.php` |

Printed React skips this table. It reuses `PLAY_REACT_EVENTS` / `PLAY_REACT_RESUME` / `playerReaction` already in `States.php` / `states.inc.php`. Do not add `"NNNNN"` hub keys or `State_highNoonNNNNN`.

### State ID convention

- Step 1: `4` + 5-digit code → `4024113` for `24113`
- Step 2: `5` + 5-digit code → `5024113` for mode/boot/dude
- Step 3 / 4 (when needed, e.g. Gadget inventor / Joker pull): `6` + code / `7` + code (`6024117`, `7024117`)
- `'next'` transition on High Noon card states is `States::HIGH_NOON` (never nonexistent `HIGH_NOON_NEXT_PLAYER`)
- Grep `States.php` for the literal + run `States_Integrity_Test` (which instantiates every `GameState` class to verify ids and transition targets)

### `states.inc.php` hub keys only

```php
"NNNNN" => States::HIGH_NOON_NNNNN,  // HIGH_NOON + HIGH_NOON_ACTIN_CHOOSE_ACTION
```

Step 2 is **not** a hub key — only a transition from step 1 (`'mode' => …`).

## JS expansion layers

Same `.dt2` chain as outfits:

| File | Role |
|---|---|
| `OnEnteringState.dt2.js` | Enter `highNoonNNNNN` / mode — highlights |
| `OnUpdateActionButtons.dt2.js` | Confirm / mode buttons — **refresh only** |
| `OnLeavingState.dt2.js` | Clear highlights |
| `PlayerActions.js` | `actAddBountyNNNNN` / etc. |

### Dude-picker (step 1)

Reuse Sloane/Law Dogs actinDude chrome: `actinDudeIds` → `_actinDudeSelectedId` → `actSelectActinDude`.

### Dude + destination picker (`_24141`)

Railroad Station needs both a dude and a destination in one state. Reuse Asakichi `_24015` chrome without the discard: `actinDudeIds` + `destinations` (`willBoot` false). Enter highlights dudes and `dt-move-selectable` seats. Auto-select when exactly one dude is eligible. Confirm (`actConfirm24141`) only when `_actinDudeSelectedId` **and** `_moveDudeSelectedDestination` are set. Leave clears both `clearActinDudeUi` and `clearMoveDudeUi`. Do **not** Confirm on dude click alone — that would Boot the deed before a destination exists.

### Confirm-only (`_24114` / `_24125` / `_24111`)

`showHighNoon24111` (and the Clanton / Circle M clones) clears actin highlights and paints Confirm / Back. No dude picker. Leave clears `clearActinDudeUi`. Buttons only refresh — do not re-`show*` from `onUpdateActionButtons`.

### Mode buttons (step 2 — `_24113`)

```js
// Enter: pre-select stashed target as board reminder; no second pick
// Buttons: Give 1 bounty / Remove 1 bounty / Back → actBack (GameState clears TargetDudeId)
```

Do **not** re-`show*` from `onUpdateActionButtons` — wipes selection chrome.

### Printed React (`playerReaction`) — not `.dt2`

Pattern B deed JS lives on the `.dt2` layers. A printed React on the shared hub does not. `playerReaction` enter / buttons already live on core `OnEnteringState.js` / `OnUpdateActionButtons.js`; clicks go through `onReactForState` → `actReactionForState`.

- Unwrap args with `resolvePlayerReactionArgs` — live BGA flattens `_private.active.args` via `alwaysMergePrivate`.
- Paint `descriptionmyturn` with `applyPlayerReactionTitle` → `this.bga.statusBar.setTitle`. Do not call 7s `updatePageTitle()`.
- Paint the title from `onUpdateActionButtons` as well as enter — ACTIVE_PLAYER runs buttons first.
- `states.inc.php` `playerReaction` `descriptionmyturn` stays empty; the React fills args.
- Do **not** add `showHighNoonNNNNN` / hub keys / a card GameState for a Gazette-style React.

### Notifications

| Type | When |
|---|---|
| `cardBooted` | EventHub only for Boot cost |
| `dudeBountyChanged` | After bounty mutate + `runEvents`; include full `dude` props |
| `dudeControlChanged` | After `addBonusControlToDude` / `addTurnControlToDude` + `runEvents` (`EventHub` does not notify on `EventCardControlChanged`); pass `player_id`, `card_id`, `dude` props, `control`, `influence` (`_24123`) |
| `dudeInfluenceChanged` | Hub owns this on `EventCardInfluenceChanged` (Hustings, goods, Miranda, TurnInfluence). Callers keep a `message` log. Pass target controller's `player_id`, `dude` props, `control`, `influence`. |
| `dudeBulletsChanged` | After `addTurnBulletsToDude` / Nightfall `endTurnBulletsForPlayer`; pass `dude` props; client calls `updateDudeInPlayStats` + `refreshTooltipForCard` (for Condition stamp) |
| `dudeWantedChanged` | Hub on Wanted edge (empty log) |
| `actionUsed` | From `setUsed` → EventActionUsed |
| `stash` | After `addGhostRockToStash`; pass `card_id` (deed id) so `notif_stash` flies GR from `#card-{id}` to Stash via `animateGhostRockFromCard` |
| `moveDude` | After a via-effect `moveCard` (`_24141` / `_24015` / `_24155`); pass `from_location`, `to_location`, `booted` (dude's current state), `dude` props. Then `refreshDeedControlAfterMove`. |
| `deedControlPointsChanged` | After timed or ability `ModifiedControl` change (`_24111` / Cattle Market). Empty log; pass full `deed` props so `updateDeedInPlayStats(..., { pulseChanged: true })` pulses `.dt-card-control`. Distinct from `deedControlChanged` (controller flip). |
| `deedProductionChanged` | After timed or ability `ModifiedProduction` change (`_24111` / Long Strides). Empty log; pass full `deed` props so the production badge pulses. Hub stays reserved on `EventCardProductionChanged`; callers still send this notif. |

## Boot animation (CSS)

Deeds use `.dt-location-anchor`. That rule must keep **both** opacity and transform in `transition`, or boot/unboot snaps with no rotate. Framework CSS was fixed for `_24113` playtests — if a future CSS edit drops `transform` from the anchor transition, deeds snap again. See journal `2026-12-17-01-deed-boot-rotate-transition.md`.

## Tests (minimum for a Controller Noon deed)

- Unavailable when booted / no legal targets / wrong controller / printed **If** fails (Dealer, play-hand size, empty deck+discard)
- Available for the **broad** target case the text allows (e.g. opponent Wanted at their home — `_24113`); for confirm-only draw, available at the printed hand-size cap and when only discard can reshuffle (`_24125`)
- `"your hand"`: assert `GamblingHand-{pid}` cards do **not** count toward a play-hand gate (`_24125`)
- Reject illegal target
- `actHighNoonActinChosen` → hub key (proves street Actin' discovery)
- Multi-step: stash + mode transition; Boot false until mode resolve
- Resolve: Booted, Used, effect, `dudeBountyChanged` / `stash` / private `drawCard` + public draw `message` as printed; one `cardBooted` per card actually booted (deed cost only = 1; deed + dude effect = 2 — `_24121` / `_24123`)
- Nightfall refresh clears Used
- `getPropertyArray` exposes `actions` + `available` (`available` is `!Used`, not eligibility)
- Private (if keyword): `hasKeyword` + `isPrivateLocation` on deed seat
- Turn-duration influence (if applicable): `TurnInfluence` + `EventCardInfluenceChanged` (observe via World listener spy — `runEvents(true)` drains `eventRows`), contested deed control flip, Nightfall clear + revert
- Turn-duration bullets (if applicable): `TurnBullets` + `EventCardBulletsChanged` (call `$game->world->buildWorld()` **before** `addCardToWorld($spy)` or the first `runEvents(true)` wipes the RAM-only spy), hover `Condition` stamped on resolve and cleared at Nightfall, Nightfall `EventCardBulletsChanged` + `dudeBulletsChanged`
- **`getArgs()` on every `State_highNoonNNNNN*` class** — catches undefined `Game` methods and hand-privacy leaks (`_private[$pid]['hand']`, never public `$args['hand']`)
- State ids unique (`4`+code / `5`+code / `6`+code / `7`+code) + `States_Integrity_Test`

### Pattern B nearby low-value boot (Nickel Night Inn `_24121`)

- Nearby Dude seats: this deed, Town Square, adjacent own Home. Opponent Home is not nearby.
- **"at a nearby location"** includes Town Square and homes. Do not reuse `_24118`'s `"nearby deed"` `Deed-` prefix.
- Value 3 legal, value 4+ illegal. Compare with `getValueForCardEffect($game, $deed->ControllerId)`, not printed Rank.
- Tusk on an opposing printed-1 dude makes value 6 → illegal; Tusk on the controller's own dude stays legal.
- Printed 1 at an adjacent Cattle Market seat is value 4 → illegal.
- Already-booted nearby low-value dude is illegal.
- Resolve boots deed and dude: two `cardBooted`, no duplicate generic boots `message`.

### Pattern B all-deeds CP / production until next Production (The Orphanage `_24111`)

- Confirm-only: no `actinDudeIds`. `getArgs()` ships `deedId`; no public `hand`.
- Unavailable when no in-play deed has `ModifiedControl` ≥ 2, when booted, or when not controller. Hover unused still ships `available: true`.
- Resolve: snapshot eligible ids; Boot Orphanage; stamp Condition + stacks; 2-CP deeds lose 1 CP and gain 2 production; 1-CP deeds stay. Opponent 2-CP deeds are affected.
- Assert `EventCardControlChanged` and `EventCardProductionChanged` for each affected deed. Badge notifs are empty-log; the table line is a per-deed `message`.
- Cattle Market Ranch refresh and Long Strides Horse refresh must keep the timed −1 / +2.
- Production payout still uses the raised `ModifiedProduction`. Drain `EventProductionPhaseEnd` to restore stats, clear stacks / Condition, and log each affected deed with `effect_name` + `i18n`.
- Nightfall refresh clears Used and **keeps** the Orphanage stamp.
- 3-player: Unique per owner. This set has no printed Control 3 — bump a fixture deed's Control so a second copy can stack.
- `actHighNoonActinChosen` → `"24111"`. `getArgs()` on `State_highNoon24111`.

### Pattern B via-effect move without booting (Railroad Station `_24141`)

- Your dude at `Deed-{id}` is eligible even if already booted. Opponent dude at this seat is not. Your dude elsewhere is not.
- Destinations: Town Square, own Home, opponent Home, other deed seats. Current seat is excluded. Every destination has `willBoot` false.
- Unbooted dude stays unbooted after the move. Already-booted dude stays booted.
- Reject same-seat and invalid destinations. Rejections never boot the deed.
- Resolve: one `cardBooted` (the deed), one `moveDude`, no duplicate generic boots `message`. Call `refreshDeedControlAfterMove`.
- Control flip: new controller may move *their* dude here; the former controller cannot.
- `getArgs()` ships `actinDudeIds` + `destinations`. No public `hand`.

### Pattern A Nightfall discard (Killer Bunnies `_24119`)

- Place the deed on a street (`getPlayerStreetLeftName` + `moveCard`). `createCardInLocation` alone is enough for `getNightfallDiscardAllowance` if the card is persisted on a street; the Nightfall-begin log needs the card in the World (queue/drain rebuilds from DB, or `addCardToWorld`).
- Controller allowance is 2; opponent stays 1. Booted still 2. Hand copy stays 1 and logs nothing.
- Control flip: `ControllerId` swap + persist; allowance and Nightfall-begin log follow the new controller.
- `actNightfallDiscard` allows up to the raised allowance and rejects one more. `argNightfallDiscard` exposes `allowance`.
- Drain `EventNightfallBegin` (`queueEvent` + `runEvents(true)`) and assert the `message` notify: controller `player_name`, real allowance, `card_inject_code`.
- 3-player: two casinos from distinct owners, one controller → allowance 3; each in-play copy logs that stacked total.
- No JS / GameState. Client Nightfall discard already reads `args.allowance`.

### Pattern A continuous influence (Hustings `_24110`)

- Place the deed on a street, then `refreshAllInPlayDudeAttachmentBonuses` (build path does this; `createCardInLocation` alone does not — Debug play-at-home must refresh after insert).
- Opposing unbooted Dude at home: `ModifiedInfluence` drops by 1; own / booted / Town Square Dudes stay.
- Unbooted opposing Dude at the Hustings controller's home still counts (`isHomeLocation`).
- Boot / unboot via `EventCardBooted` / `EventCardUnbooted` **or** a path that writes `Booted` itself — both must hit `persistDudeBooted`.
- Boot Hustings: the −1 still applies (trait while in play).
- Move home ↔ Town Square; discard Hustings; flip `ControllerId`.
- 3-player: two Hustings from distinct owners stack.
- Attach +influence goods after Hustings: rebuild stacks (printed 1 under −1 becomes 0; +1 goods becomes 1).
- Do not poke `ModifiedInfluence` and then `moveCard` — move rebuilds from printed + goods + Hustings.

### Pattern A location spell cost (Mount Moriah `_24120`)

- Place the deed on a street (`getPlayerStreetLeftName` + `moveCard`). Seat a matching caster at `Deed-{id}` (`getDeedLocationName`).
- `getEffectiveCostAtLocation` is printed −N at that seat and printed at home / Town Square. Cost 0 stays 0.
- Booted cemetery still discounts. Hand copy is silent.
- `actAttachLearnSpell` at the seat pays reduced; at home pays printed. `attachSpell` log `cost` is the paid amount.
- Stash = printed − N: `canLearnSpell` / `actLearnSpell` / `argHighNoon` succeed only with a caster at the seat. Select-dude omits the unaffordable home caster.
- Overlay: caster move onto the seat ships `effectiveCost`; boot or move home clears it (`array_key_exists` — `null ?? 'missing'` is a false fail).
- Control flip: learning player must control the seat (rulebook 4.4); cheapest cost follows the new controller's casters.
- 3-player: two cemeteries from distinct owners discount only their own seats.
- No JS / GameState. Learn a Spell UI already reads `learnableSpellIds` and `attachableDudeIds`.

### Printed React (Gazette `_24126`)

- Place the deed on a street. Hover `getPropertyArray` exposes `reacts[]`.
- `addBountyToDude` / `setBountyOnDude` on an opposing dude queues a reaction transition; own dude / decrease / booted / hand / Used do not.
- `openPendingReactWindow` + `stRunEvents` enters `playerReaction`. `argsForStatePrivate` ships Use + Pass and the in-play breadcrumb.
- Reload the deed from DB (`getCardObjectFromDb`) before reading `getReactDescription` / paying — FakeGame World RAM can hide a 0 Ghost Rock prompt. Assert `TRANSITION_CONTEXT_ID` is the triggering dude.
- Use: Booted, Used, stash += live `ModifiedInfluence`, `stash` + `card_id`, one `cardBooted`. Pass: neither Boot nor Used; a later increase queues again.
- `advanceHighNoonAfterPlay` jumps `PLAY_REACT_EVENTS`. Resume returns named `highNoon`, not `'next'`.
- Nightfall refresh clears Used.
- 3-player: two Gazettes from distinct owners both queue.

Harness: place deed with `createCardInLocation` on `getPlayerStreetLeftName` + `moveCard` order (see `_24113_Test` / `_24079_Test` putDeed).
