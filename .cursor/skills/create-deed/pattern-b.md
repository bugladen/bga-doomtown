> Part of **create-deed**. Open from [SKILL.md](SKILL.md) only when the shape table routes here — keep WHYs intact.

## Pattern B — Controller Noon Actin' (`IHasActions` + `Action_NNNNN` + GameState)

Printed **`<b>Controller Noon…</b>`** / **`<b>Controller Noon, Boot:</b>`** on a Deed is a High Noon **Actin'** Action — same hub as outfits/dudes.

7s analogue: In-Play Action choose list → card-specific state. Doomtown: `actActin` → `HIGH_NOON_ACTIN_CHOOSE_ACTION` → `transitionToChosenNoonAction` → `State_highNoonNNNNN`.

**Controller** is already gated by `CardAction::isAvailableToPlayer` (`ControllerId === $playerId`). Still re-check the owning card is this deed, unbooted (if Boot cost), and a **non-empty eligible set**.

### Card class

```php
class _NNNNN extends Deed implements IHasActions
{
    use ActionTrait;

    /** Mid-flow stash when multi-step (optional). */
    public int $TargetDudeId = 0;

    public function __construct()
    {
        parent::__construct();
        // … fields …
        $this->Actions = [
            new Action_NNNNN(),
        ];
        $this->resetCard();
    }
}
```

**`__wakeup` — skip while developing / Studio testing.** Add only for live-table Action revival after deploy (empty `Actions` → restore + `updateActionOwnerIds`).

### Action class

Path: `modules/php/cards/<expansion>/actions/Action_NNNNN.php`  
Extends `CardAction`. Set `$this->Name` with `clienttranslate` — that string is the Actin' list button.

Required overrides:

| Method | Role |
|---|---|
| `isAvailableToPlayer` | parent + deed unbooted (if Boot) + eligible targets exist |
| `getArgsFromAction` | selectable ids / mode args per GameState id |
| `actFromActionWithId` / resolve helpers | validate, events, notify, advance High Noon |

```php
public function isAvailableToPlayer(int $playerId, Game $game): bool
{
    if (!parent::isAvailableToPlayer($playerId, $game)) {
        return false;
    }
    $owner = $this->getOwningCard($game);
    if (!$owner instanceof _NNNNN || $owner->Booted) {
        return false;
    }
    return $this->getEligibleTargets($game) !== [];
}
```

WHY gate on real targets: Actin' only appears when `getAvailableNoonActionsForPlayer` is non-empty. An Action that is "available" with zero picks opens a dead-end state.

### Targeting — read the card, do not invent filters

| Text says | Eligible set |
|---|---|
| "a dude" (no nearby/opposing/your) | Any in-play dude (`getAllInPlayDudes()`), any controller — `_24112` |
| "a wanted dude" (no nearby/opposing) | Any in-play dude with `Bounty > 0` (`getAllInPlayDudes`) — `_24113` |
| "a nearby dude" / "a dude … at a nearby location" | Dudes at this deed seat **or** adjacent locations (`$dude->Location === $seat \|\| $game->areLocationsAdjacent($seat, $dude->Location)` — for in-town deeds, includes Town Square, adjacent street deeds/home, and this deed; Out of Town is adjacent to nothing) — `_24105` / `_24121`. **"at a nearby location"** is this Dude-seat filter. Do **not** copy the Shootout `"nearby deed"` `Deed-` prefix check (`_24118`) — that excludes Town Square and homes. |
| "a dude at this location" | Dudes at `Deed-{this->Id}` only |
| "your dude from this location" | `Location === Deed-{id}` **and** `ControllerId ===` acting player. Opponent dudes standing here are illegal. Your dudes elsewhere are illegal. Do not invent nearby. For a **Move** effect, include already-booted dudes — `_24141`. |
| "your dude without a control point at this location" | `Location === Deed-{id}`, `ControllerId === deed->ControllerId`, `!$dude->Booted`, `(int) $dude->ModifiedControl <= 0` (current CP, not printed `Control`) — `_24123` |
| "Boot a dude …" (effect, not just cost) | Also require `!$dude->Booted`. Boot cannot turn a card that is already sideways. Offering a booted target would Boot the deed and then fail the effect — `_24121` / `_24123`. Mayor's Office `_24105` may still target booted dudes because it changes influence, not boot state. A **Move** effect (`_24141`) also keeps booted dudes legal — do **not** copy this unbooted gate onto Move. |
| "Move … to another location (without booting)" | Via card effect (DT2e p. 21), not Noon §4.6. Destinations = every other `getAllPlayLocations()` seat; `willBoot` always false. Canonical: `_24141`. |
| "value of N or less" / any dude value comparison in a card effect | `$dude->getValueForCardEffect($game, $deed->ControllerId)` — not printed `Rank` or raw `ModifiedValue`. Location bonuses (Cattle Market +3 at that seat) and Tusk `_24154` +5 (only when this controller is opposing the host) change eligibility. See `.cursor/rules/dude-value-for-card-effects.mdc`. Canonical: `_24121`. |
| "opposing …" outside shootout | Opponent-controlled (`.cursor/rules/opposing-keyword.mdc`) |
| "opposing …" in shootout | Opposing posse only |
| "All deeds with N or more control points" | Every **in-play** deed, **any controller**, current `ModifiedControl` ≥ N — not printed `Control`. Snapshot ids **before** any −X so a 2-CP deed becoming 1 stays in this activation. Homes / Town Square are not deeds. Canonical: `_24111`. |

### Boot as cost

Prefer `EventFactory::createCardBootedEvent` + `world->runEvents(true)` so EventHub mutates `Booted`, notifies `cardBooted` (client rotate), and keeps one log line.

```php
// WHY: Do NOT also notifyAllPlayers('message', … boots …) — EventHub already logs
// "${player_name} boots ${card_inject_code}". Duplicate generic lines = `_24113` bug.
$game->world->queueEvent(
    EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
);
$game->world->runEvents(true);
```

Flavor messages that are **different** sentences ("boots X in Town Square") still exist on some Dude Actions — only avoid duplicating the **same** generic boots line.

**Booting both deed (cost) and chosen dude (effect) (`_24123`, `_24121`):** Queue both `EventFactory::createCardBootedEvent(...)` calls before a single `runEvents(true)` so EventHub logs one boots line per card. Expect **two** `cardBooted` notifies. When chaining further event drains (`setUsed` → `addBountyToDude` → `addBonusControlToDude`), reload the owner/target from DB between drains so a stale instance never overwrites an earlier mutation.

Call `$usedAction->setUsed($game, true)` (not bare `$action->Used = true`), sync World (`addCardToWorld` before setUsed — wipe trap), `runEvents(true)`, then `$game->advanceHighNoonAfterPlay()`. See `.cursor/rules/ability-used.mdc`.

**Reloaded-card `setUsed` trap (`_24114`):** After `EventCardBooted` + `runEvents(true)`, calling `$owner = $game->getCardObjectFromDb($owner->Id)` returns a **fresh** `Action_NNNNN` object inside `$owner->getActions()`. Calling `$this->setUsed($game, true)` mutates the stale `$this` while World/DB keeps the fresh action with `Used = false`. Look up the matching `$candidate->Id === $this->Id` on the reloaded `$owner` and call `$usedAction->setUsed($game, true)`.

### Nearby low-value boot (canonical — Nickel Night Inn `_24121`)

Printed: *Controller Noon, Boot: Boot a dude with a value of 3 or less at a nearby location.* Same single-step picker as Hunter Protections `_24123`; nearby filter from Mayor's Office `_24105`; extra value gate.

- **"a dude"** — no your / opposing. Any controller at a nearby Dude seat.
- **"at a nearby location"** — `$dude->Location === $seat || $game->areLocationsAdjacent($seat, $dude->Location)`. In-town: this seat, Town Square, adjacent street Home/deeds. Opponent Home is not nearby. Do **not** require `str_starts_with($location, 'Deed-')`.
- **Value** — `getValueForCardEffect($game, (int) $owner->ControllerId) <= 3`. Printed rank 1 at Cattle Market is 4 and illegal. Opposing Tusk host printed 1 is 6 and illegal; own Tusk host stays printed.
- **Unbooted** — skip `$dude->Booted`. Gate availability on a real remaining target so Actin' is not a dead-end Boot.
- **Resolve** — queue deed + dude `EventCardBooted`, reload, `setUsed` on the reloaded Action, `advanceHighNoonAfterPlay`. No extra boots `message`. No `TargetDudeId` stash.
- **Tests:** nearby TS / own Home included, opponent Home excluded; value 4+ excluded; already-booted excluded; Tusk opposing excluded / own Tusk still legal; Cattle Market seat +3 excludes printed 1; two `cardBooted`; `getArgs()`; Nightfall Used.

### Via-effect move without booting (canonical — Railroad Station `_24141`)

Printed: *Controller Noon, Boot: Move your dude from this location to another location (without booting).* Rulebook p. 21 Example 1 is this ability almost verbatim.

- **Via card effect, not Noon §4.6.** Disregard the normal move boot cost and the home / Town Square free-move exceptions. The card already says without booting.
- **Booted dudes stay legal.** Example 1: you can choose to move your dude even if they are booted, and if they were unbooted they do not boot. Do **not** copy `_24121` / `_24123`'s `!$dude->Booted` gate — that gate is for Boot-as-effect.
- **"your dude"** — acting player's `ControllerId`. Opponent dudes at this seat are illegal.
- **"from this location"** — `Deed-{id}` only. Do not invent nearby. Do not reuse `_24105` / `_24121` adjacency.
- **"another location"** — every other `getAllPlayLocations()` seat (Town Square, homes, other deeds, including Out of Town). Adjacency does not matter. Current seat is not a destination. Ship `willBoot: false` on every destination.
- **UX:** one GameState (`4`+code). Highlight eligible dudes **and** destinations. Confirm only when both a dude and a destination are chosen. Auto-select when exactly one dude is eligible. Mirror Asakichi `_24015` (dude + destination) without the discard, or Mustang `_24155` (destination only, host known). Do **not** split into `_24113`-style two-step unless a later mode needs a stash. Boot on Confirm, not on dude pick.
- **Availability:** deed unbooted, at least one of your dudes at the seat (booted OK), at least one destination.
- **Resolve:** validate dude + destination first → `EventCardBooted` on the deed only → `moveCard` without writing `Booted` → `moveDude` notify (`booted` flag is the dude's current state) → `refreshDeedControlAfterMove($from, $to)` → reload + `setUsed` on the reloaded Action → `advanceHighNoonAfterPlay`. One `cardBooted`. No extra boots `message`. Do not invent `EventDudeMoved` — `_24015` / `_24155` already use this notify path.
- **Tests:** your unbooted dude here available; already-booted dude here still available and stays booted after the move; opponent dude here excluded; your dude elsewhere excluded; destinations include TS / own Home / opponent Home / other deeds and exclude the current seat; `willBoot` false; reject same-seat / invalid destination; street Actin'; one `cardBooted` + `moveDude`; control flip lets the new controller move *their* dude; `getArgs()`; Nightfall Used.

### Confirm-only / no target (canonical UX — Clanton Ranch `_24114`)

- **No-target confirm state:** Single GameState (`4`+code) with `actConfirmNNNNN` + `actBack`; JS `showHighNoonNNNNN` clears actin highlights and shows `Confirm` / `Back` (no dude selection needed).
- **Printed "If …" is an availability gate:** Put the condition in `isAvailableToPlayer` **and** re-check it on resolve (`resolveNoonBoot` already calls `isAvailableToPlayer`). WHY: Actin' only appears when the Action is available; a confirm that cannot finish after Boot is a dead-end (and Boot would already have rotated the deed).
- **Multiple copies in play (`Quantity = 2`):** In `State_highNoonNNNNN::findAction()`, match `(string) $this->game->globals->get(Game::CHOSEN_ACTION, '')` against `$action->Id` first before falling back to the first matching `Action_NNNNN`, so choosing copy #2 resolves copy #2.
- **Dealer gate (`_24114`):** For `"If you are not the Dealer, …"`, gate with `(int) $game->globals->get(Game::DEALER, 0) !== $playerId`.
- **Ghost Rock gain + flight animation (`_24114`):** Use `$stash = $game->addGhostRockToStash($playerId, $amount)` and emit `notifyAllPlayers('stash', …)` with `'card_id' => $owner->Id`, `'deed_inject_code' => $owner->getInjectCode()`, `'amount' => $amount`, `'stash' => $stash`. Client `notif_stash` flies Ghost Rock from `#card-{card_id}` into `#ghostrock-{playerId}` via `Utilities.animateGhostRockFromCard`.

### Play-hand size gate + draw a card (canonical — Circle M Ranch `_24125`)

Printed: *If you have 3 or fewer cards in your hand, draw a card.* Same confirm-only UX as `_24114`; different gates and effect.

- **"Your hand" = play hand.** Rulebook: each player has a play hand of cards (usually referred to as `your hand`). Count `$game->cards->countCardsInLocation($game->getPlayerHandName($playerId))` (`Hand-{pid}`). Do **not** count `GamblingHand-{pid}` / draw-hand piles. Regression: five gambling-hand cards + empty play hand is still available.
- **Hand-size gate:** Unavailable when play-hand count is greater than the printed N (Circle M: `> 3`). Zero cards is legal.
- **Draw must be possible before Boot:** `$game->playerDrawCard($playerId)` reshuffles `Discard-{pid}` when `Deck-{pid}` is empty. If **both** piles are empty, the printed effect cannot happen — gate `isAvailableToPlayer` on deck count **or** discard count `> 0`. WHY: resolve re-checks availability before Boot; offering Confirm and then throwing after Boot would leave the deed rotated.
- **Draw + notifies** (same shape as Tusk `_24154` / create-good pattern-a): after Boot + reloaded `setUsed`, call `$game->playerDrawCard($playerId)` (catch `SystemException` → `UserException`). Private `drawCard` to the controller (`Private: You drew ${card_inject_code} because of ${source_inject_code}.` + `getHandPropertyArray`); public `message` (`${player_name} drew a card because of ${deed_inject_code}.`); `$game->notifyPlayerDeckCount($playerId)`. Drawing is immediate — no Nightfall duration.
- **Tests:** 3 play-hand cards available / 4 unavailable; gambling hand ignored; empty deck+discard unavailable; discard-only reshuffles then draws; resolve leaves Booted + Used + hand size +1; exactly one `cardBooted`.

### All deeds CP / production until next Production (canonical — The Orphanage `_24111`)

Printed: *Controller Noon, Boot: All deeds with 2 or more control points get -1 control points and +2 production until after the next Production phase.* Same confirm-only UX as `_24114` / `_24125`; no picker.

- **Confirm-only:** one GameState (`4`+code). JS `showHighNoon24111` clears actin highlights and shows Confirm / Back. `findAction()` matches `Game::CHOSEN_ACTION` first (Quantity 2).
- **"All deeds"** — `getAllInPlayDeeds()`, any controller, current `ModifiedControl` ≥ 2. Opponent deeds are legal. A 1-CP deed (usually this Orphanage unless something else raised it) stays unstamped. Gate Actin' on a real eligible set **and** re-check on resolve so Confirm cannot Boot for a no-op.
- **Snapshot first.** Collect eligible ids **before** any −1. WHY: a 2-CP deed becoming 1 must still receive this activation; re-querying after the first stamp would skip later 2-CP deeds that just became 1, or re-hit a deed that is still 2+ after a partial apply.
- **Condition + stacks.** Stamp `Game::ORPHANAGE_CONDITION` on each affected deed (hover reminder; mirror the constant on `FakeGame`). `Card::Conditions` is a unique set, so a second copy cannot stamp twice. Persist `Deed::$OrphanageStacks`. A 3-CP deed still has 2+ after the first −1 and must take another −1 / +2. `resetCard()` clears stacks + Condition. This set has no printed Control 3 — a 3-player stack test bumps Control on a fixture deed.
- **Fold timed ± into refresh. Do not one-shot `Modified*`.** Increment stacks, stamp Condition, then `refreshDeedAbilityControl` / `refreshDeedAbilityProduction` with `notify: false`. Those chokes rebuild `ModifiedControl` / `ModifiedProduction` from printed + ability bonus + `getTimedControlModifier()` / `getTimedProductionModifier()`. A later Ranch enter/leave or Horse attach would wipe `$deed->ModifiedControl -= 1`. Keep the timed fold **separate** from `AppliedAbilityControlBonus` / `AppliedAbilityProductionBonus` so Cattle Market / Long Strides do not log a Ranch/Horse edge when Orphanage applies.
- **Events.** `refreshDeedAbilityControl` already queues `EventCardControlChanged`. `refreshDeedAbilityProduction` queues `EventCardProductionChanged` on every `ModifiedProduction` delta (Long Strides too). Hub reserved for both; callers still send `deedControlPointsChanged` / `deedProductionChanged` with full `deed` props and **empty** log so badges pulse (`pulseChanged`) without double-logging.
- **Printed duration overrides the Noon Nightfall default.** Day order is Gamblin' → Production → … → High Noon, so a Noon use lasts through Sundown (reduced CP still scores) and the *next* day's Production payout, then EventHub `EventProductionPhaseEnd` calls `Action_24111::clearExpiredOrphanageEffects`. Same Ike `_24079` habit: the source Orphanage may have left play. Nightfall must **not** clear stacks or the Condition. Production payout reads `ModifiedProduction`, so +2 must still be on the deed **during** `stProductionPhase`; sweep **after**.
- **Per-deed log on apply and expiry.** One `message` per affected deed on apply, naming that deed + the source Orphanage via inject codes. One `message` per deed on expiry, naming that deed + translated `effect_name` (`The Orphanage`, listed in `i18n`). Do **not** join every deed into one line. Do **not** put the log on the badge notifs (two stats × N deeds). Do **not** guess a source inject on expiry — the source may have left play, and two copies may have stacked. Unaffected 1-CP deeds stay unnamed. Replace a generic "all deeds" activation sentence — the log is the actual list.
- **Hover `available` is `!Used`, not eligibility.** `getPropertyArray` `actions[].available` comes from `CardAbilityTrait`. Actin' visibility is `isAvailableToPlayer`. A metadata test that expects hover `available` false because no deed has 2 CP is wrong.
- **Boot / Used:** `EventCardBooted` only (no duplicate boots `message`). Reload after Boot; `setUsed` on the matching reloaded Action (`_24114` trap). `advanceHighNoonAfterPlay`.
- **Tests:** 2+ vs 1 CP; opponent deed affected; Orphanage itself unstamped at printed 1; Condition + stacks; `EventCardControlChanged` + `EventCardProductionChanged`; Cattle Market / Long Strides refresh does not wipe timed ±; Production payout still sees +2, then `EventProductionPhaseEnd` restores; Nightfall keeps the effect; 3-player second copy stacks on a bumped 3-CP deed; reject with no 2-CP deed; street Actin'; per-deed apply + expiry logs; hover unused stays `available`; `getArgs()`; Nightfall Used.

### Multi-step / modal (canonical — B & B `_24113`)

When the player picks a target **then** chooses a mode (give vs remove bounty):

| Step | Constant | UX |
|---|---|---|
| 1 | `HIGH_NOON_NNNNN` = `4` + code | actinDude picker → stash `TargetDudeId` → `nextState('mode')` |
| 2 | `HIGH_NOON_NNNNN_MODE` = `5` + code | Add / Remove (or other mode) buttons + Back |

WHY multi-step vs one mega-action: reuses actinDude UX; Back from mode re-picks target without dumping the Actin list (same WHY as Law Dogs `_24009` boot step).

**Boot timing:** Boot (and `setUsed`) on **mode resolve**, not on target stash — so Back from step 2 does not leave the deed booted.

**Back semantics:**

| From | Back should | How |
|---|---|---|
| Step 1 | Actin' choose list | `Game::actBack()` |
| Step 2 | Re-pick step 1 inside Actin' | `clearTargetDude`; `$game->gamestate->nextState('back')` only — **not** `Game::actBack()` |

Hub keys: only step 1 needs `"NNNNN"` on `HIGH_NOON` / `HIGH_NOON_ACTIN_CHOOSE_ACTION`. Step 2 is reached via the step-1 GameState transition map (`'mode' => …`).

### Bounty / Wanted

Rulebook: while a dude has bounty they are Wanted. Prefer production helpers:

```php
$game->addBountyToDude($dude, 1, $owner->Id);           // +N
$game->setBountyOnDude($dude, (int) $dude->Bounty - 1, $owner->Id); // −N (0 clears Wanted)
$game->world->runEvents(true); // drain BountyChanged / Wanted edges (Jessica hand costs)
$game->notifyAllPlayers(
    'dudeBountyChanged',
    clienttranslate('${deed_inject_code}: ${dude_inject_code} … (bounty: ${bounty})'),
    [
        'deed_inject_code' => $owner->getInjectCode(),
        'dude_inject_code' => $dude->getInjectCode(),
        'card_id' => $dude->Id,
        'bounty' => $dude->Bounty,
        'dude' => $dude->getPropertyArray($game), // required for badge refresh
    ]
);
```

Removing the last bounty (1 → 0) must fire NoLongerWanted / `dudeWantedChanged` via `setBountyOnDude` — assert in regression.

### Cardinal Duration Rule & TurnInfluence (canonical — Yan Li's Tailoring `_24112`)

DT2e duration defaults when card text omits a duration:

| Timing | Default duration |
|---|---|
| **Noon** (incl. Controller Noon) | **Until end of turn (Nightfall)** (`TurnInfluence` / `TurnControl`) |
| **Shootout** | **Until end of shootout** |
| **React / Resolution** | Card text specifies |

Only make a stat bonus **permanent** (`BonusControl`, etc.) when the card text says "permanent" (or equivalent).

**Printed duration overrides the Noon Nightfall default.** `"until after the next Production phase"` lasts through Sundown and the next Production payout. Stamp the affected cards, fold timed modifiers into the deed refresh chokes, and sweep on EventHub `EventProductionPhaseEnd` so expiry never depends on the source deed still being in play. Do **not** clear at Nightfall. Canonical: The Orphanage `_24111` (deed CP / production). Ike `_24079` is the Dude-side Rowdy stamp on the same event.

**Permanent CP on a dude (`_24123`):** Use `$game->addBonusControlToDude($target, $amount, $owner->Id)` + `runEvents(true)`. `EventHub` does **not** send a client notify on `EventCardControlChanged`, so emit `dudeControlChanged` (with `player_id`, `card_id`, `dude`, `control`, `influence`) for the CP badge and panel totals. Permanent `BonusControl` survives Nightfall.

For Noon ±influence (`_24112` single-step `+1` picker; `_24105` two-step nearby modal `+1` / `-1` using `addTurnInfluenceToDude($target, $delta, $owner->Id)` with positive or negative `$delta` and `CHOSEN_ACTION`-aware `findAction()`):

```php
// WHY addTurnInfluenceToDude (never $dude->ModifiedInfluence += 1):
// 1) Folds TurnInfluence in refreshDudeAttachmentBonuses so goods/CP rebuilds keep it
// 2) Automatically queues EventCardInfluenceChanged with $owner->Id as source
// 3) Re-runs applyDeedControlCheck if the Dude stands at a Deed-{id} seat
$game->addTurnInfluenceToDude($target, 1, $owner->Id);
$game->world->runEvents(true);

// WHY message: addTurnInfluenceToDude drains EventCardInfluenceChanged and
// EventHub sends dudeInfluenceChanged (empty log) for the badge. This line is the play log.
// WHY $targetControllerId (not $playerId): boosting an opponent's dude changes
// THEIR panel influence total, not the actor's.
$targetControllerId = (int) $target->ControllerId;
$game->notifyAllPlayers(
    'message',
    clienttranslate('${deed_inject_code}: ${dude_inject_code} gets +1 influence until Nightfall'),
    [
        'player_id' => $targetControllerId,
        'player_name' => $game->getPlayerNameById($targetControllerId),
        'deed_inject_code' => $owner->getInjectCode(),
        'dude_inject_code' => $target->getInjectCode(),
        'card_id' => $target->Id,
        'dude' => $target->getPropertyArray($game),
    ]
);
```

Nightfall cleanup is already wired in `EventHub` (`EventNightfallRefresh` → `endTurnInfluenceForPlayer`), so expiry never depends on the source deed still being in play. Zero `TurnInfluence` without pre-mutating `ModifiedInfluence` so refresh still queues `EventCardInfluenceChanged`; EventHub then notifies `dudeInfluenceChanged`.

### TurnBullets, `EventCardBulletsChanged` & Hover Conditions (canonical — Charlie's Place `_24116`)

For Noon ±bullets (`_24116` two-step modal — `4024116` pick dude at `Deed-{id}` → `5024116` `+2` / `-2` bullets):

- **Helpers:** `addTurnBulletsToDude($target, $delta, $owner->Id)` folds `Dude::$TurnBullets` inside `LocationTrait::refreshDudeAttachmentBonuses()` (before goods and continuous bonuses), auto-queues `EventCardBulletsChanged` on any `ModifiedBullets` delta (skipping discard/Boot Hill), syncs World RAM, and re-runs `applyDeedControlCheck` (Rowdy / bullets-for-control seats).
- **Algebraic sum:** `ModifiedBullets` can go negative (e.g. 1-bullet dude getting -2 → -1); `Dude::getGrit()` and `ShootoutTrait` already clamp with `max(0, $dude->ModifiedBullets)`.
- **Pre-clear delta trap:** `clearTurnBulletsOnDude()` zeroes `$dude->TurnBullets` **without** pre-mutating `ModifiedBullets` before `refreshDudeAttachmentBonuses()`, so Nightfall expiry sees `$previousBullets !== $bullets` and emits `EventCardBulletsChanged` (swept by `EventHub` on `EventNightfallRefresh` → `endTurnBulletsForPlayer`).
- **Hover Condition stamp:** Temporary stat modifiers on a dude should stamp a `Condition` (`Game::CHARLIES_PLACE_*_CONDITION`, mirrored on `tests/harness/FakeGame.php`) so hovering explains *why* the stat changed. Clear the condition in `clearTurnBulletsOnDude()`, and call `refreshTooltipForCard()` in `notif_dudeBulletsChanged` so Tippy updates immediately.

### Hand-card attach & Inventing via Card Effect (canonical — Long Strides Ranch `_24117`)

When a Controller Noon deed plays/attaches a Goods (or Dude/Deed) from hand — e.g. `_24117` (`4024117` pick Horse from hand → `5024117` pick your dude → `6024117` pick Mad Scientist if Gadget → `7024117` Joker value if Joker pulled):

- **Hand privacy in `getArgsFromAction()`:** Never put the active player's hand into public `$args['hand']` (leaks hand to opponents via `showPlayHand`) and never call nonexistent `getCardPropertiesAtLocation()`. Use `$game->getCardPropertiesInPlayerHand($pid)` inside `'_private' => [$pid => ['hand' => ..., ...]]` (matching `ArgumentsTrait::argHighNoon()`), and read from `_private` in JS.
- **"your dude" ≠ controlled location:** Unlike `4.2 Buy a Goods`, "to your dude" allows any in-play dude controlled by `$playerId` (including Town Square or opposing deeds).
- **Inventing via Card Effect (DT2e p. 29):** Gadgets still require booting a Mad Scientist and passing a skill pull, **but** *"the inventor can be at any location (allowed by the card), and does not need to control that location!"* — `(allowed by the card)` is a *narrowing* qualifier, not a requirement for an exemption. Use `LocationTrait::getEligibleMadScientistsForPlayer($playerId, $requireControlledLocation = false, ?array $allowedLocations = null, bool $requireUnbooted = true)`. A Gadget goods does **not** need to attach to the inventor. On failed pull, call `FrameworkActionsTrait::discardGadgetFromHandOnFailedInvention()`.
- **Skill pull + pre-pull needed-value log:** Always use `DeckTrait::startSkillPull($playerId, $inventor, 'Mad Scientist', $difficulty)` + `DeckTrait::completeSkillPull()` so the needed pull value (`max(0, difficulty - rating)`) is logged **before** `cardPulled` (crucial when a Joker pauses in the 1–13 picker). Reuse `renderJokerPullValueButtons()` / `clearJokerPullValueButtons()` in `OnUpdateActionButtons.dt2.js`.
- **Defer boot + `setUsed`:** Stash `SelectedHorseId` (step 1) and `TargetDudeId` (step 2 for Gadgets) without booting; boot deed (and inventor) + `setUsed` only when resolving, so Back never leaves cards booted.

### Controller Shootout, Nearby Deed & Gunslinger Tokens (canonical — Shane & Graves Security `_24118`)

For **`<b>Controller Shootout, Boot:</b>`** on a Deed:

- **Action & routing:** Override `isShootoutAction(): bool { return true; }` on `Action_NNNNN`. Gate `isAvailableToPlayer()` on `(int) $game->globals->get(Game::SHOOTOUT_ACTIVE, 0) === 1` and `$game->getShootoutSideForPlayer($playerId) !== null` (controller is a participant in the shootout). Register `States::SHOOTOUT_NNNNN` (`4`+code), add `"NNNNN" => States::SHOOTOUT_NNNNN` under `States::SHOOTOUT_PLAYS` in `states.inc.php`, dispatch in `FrameworkActionsTrait::transitionToChosenShootoutAction()`, and finish `resolveConfirm()` with `$game->advanceShootoutPlaysAfterPlay()` (not `advanceHighNoonAfterPlay()`).
- **Nearby deed gate ("at a nearby deed"):** Check `str_starts_with($shootoutLocation, 'Deed-')` **and** (`$shootoutLocation === 'Deed-' . $owner->Id || $game->areLocationsAdjacent('Deed-' . $owner->Id, $shootoutLocation)`). Town Square and Homes are adjacent to in-town deeds but are **not** deeds — the `Deed-` prefix check excludes them.
- **Gunslinger tokens (`_24261`):** Reuse `ShootoutTrait::spawnGunslingerTokenInPosse($playerId, $shootoutLocation)` — creates `_24261`, adds to posse, emits `tokenEnteredPlay` (`placeDudeAtLocation`) + `posseFormed` (`notifyPosseSync`), and fires `EventDudeJoinedPosse`. `ShootoutTrait::stShootoutEnd()` removes any in-play `_24261` tokens (`Location = 'removed'`, `tokenRemovedFromGame`), and `EventHub` routes discarded/aced `Token` dudes to `'removed'` instead of Discard or Boot Hill.

### Actin' choose list (do not short-circuit)

`actActin` **always** enters `HIGH_NOON_ACTIN_CHOOSE_ACTION` when any Action is available. Wire:

```php
if ($action instanceof Action_NNNNN) {
    $this->gamestate->nextState('NNNNN');
    return;
}
```

### GameState class

Path: `modules/php/States/<expansion>/State_highNoonNNNNN.php`

- `id`: `States::HIGH_NOON_NNNNN` (`4` + 5-digit code)
- Step 2: `5` + code — grep uniqueness (`.cursor/rules/unique-state-ids.mdc`)
- Transitions: `'back'`, `'next'`, `'done'`, plus `'mode'` / `'boot'` as needed
- `#[PossibleAction]` → Action methods; implement `zombie()`

### Availability traps (deed-specific)

| Symptom | Cause | Fix |
|---|---|---|
| Actin' missing though deed unbooted + legal targets | Deed not in `getInPlayCardsWithActionsForPlayer` | Must walk `getAllInPlayDeeds()` — streets are not in `getAllPlayLocations()`. **Do not** stuff streets into play-location seats. |
| Hover missing Used / actions | `Deed::getPropertyArray` skipped Actions | Base `Deed` already calls `addActionProperties` when `IHasActions` — keep it. |
| Hover `available` false with no legal target | Assumed `available` means eligibility | Hover `available` is `!Used`. Eligibility is `isAvailableToPlayer` / Actin'. Assert unused `available` true even when Actin' is hidden (`_24111`). |
| Actin' missing after deploy (live only) | Serialized `Actions === []` | `__wakeup` — N/A in Studio; restart table |
| Step-2 Back dumps to High Noon | Called `Game::actBack()` mid-flow | `nextState('back')` + clear pending |
| Duplicate "boots" log lines | Manual message + `EventCardBooted` | Drop the manual generic boots notify |
| Deed boot snaps (no rotate) | `.dt-location-anchor` opacity-only `transition` | Include `transform` in the CSS transition (framework CSS — already fixed once; do not re-break) |

### Log / i18n

- Card names in logs: `${deed_inject_code}` / `${dude_inject_code}` via `getInjectCode()` — not Titles; not in `'i18n'`.
- Exception messages: `clienttranslate(...)`.
- Action `Name` and state descriptions: `clienttranslate(...)`.
